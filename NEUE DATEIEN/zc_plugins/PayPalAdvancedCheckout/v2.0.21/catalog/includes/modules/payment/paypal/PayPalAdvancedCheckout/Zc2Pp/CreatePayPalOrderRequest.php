<?php
/**
 * PayPal Advanced Checkout for Zen Cart German 1.5.7k
 * Zen Cart German Specific (zencartpro adaptations) 
 * Zen Cart German Version - www.zen-cart-pro.at
 * @copyright Copyright 2026 Numinix (www.numinix.com)
 * @copyright Copyright 2026 PayPal Advanced Checkout contributors
 * @copyright Copyright 2003-2026 Zen Cart Development Team 
 * @license https://www.zen-cart-pro.at/license/3_0.txt GNU General Public License V3.0
 * @version $Id: CreatePayPalOrderRequest.php 2026-12-20 15:05:14Z webchills $
 */
namespace PayPalAdvancedCheckout\Zc2Pp;

use PayPalAdvancedCheckout\Common\ErrorInfo;
use PayPalAdvancedCheckout\Common\Helpers;
use PayPalAdvancedCheckout\Common\Logger;
use PayPalAdvancedCheckout\Zc2Pp\Address;
use PayPalAdvancedCheckout\Zc2Pp\Amount;
use PayPalAdvancedCheckout\Zc2Pp\Name;

// -----
// Create a PayPal order request, as documented here: https://developer.paypal.com/docs/api/orders/v2/#orders_create
//
class CreatePayPalOrderRequest extends ErrorInfo
{
    /**
     * Debug interface, shared with the PayPalAdvancedCheckoutApi class.
     */
    /** @var Logger */
    protected $log; //- An instance of the Logger class, logs debug tracing information.

    /**
     * Local "Amount" class; it's got the to-be-used currency for the PayPal order
     * stashed in a static variable!
     */
    /** @var Amount */
    protected $amount;
    /**
     * The currency-code in which the PayPal order is to be 'built'.
     */
    /** @var string */
    protected $paypalCurrencyCode;
    /**
     * The request to be submitted to a v2/orders/create PayPal endpoint.
     */
    /** @var array */
    protected $request;
    /**
     * The items' pricing 'breakdown' elements, gathered by getItems
     * and subsequently used by getOrderTotals.
     */
    /** @var array */
    protected $itemBreakdown = [
        'item_onetime_charges' => 0.0,
        'item_total' => 0,
        'item_tax_total' => 0,
        'all_products_virtual' => true,
        'breakdown_mismatch' => [],  //- NOTE, only has values if a breakdown-mismatch was found!
    ];
    /**
     * The overall discount applied to the order (both shipping and items).
     * Set by getOrderAmountAndBreakdown and used by buildLevel2Level3Data for
     * the level-3 data.
     */
    /** @var float */
    protected $overallDiscount = 0.0; // -----
    // Constructor.  "Converts" a Zen Cart order into an PayPal /orders/create object.
    //
    // Note: The $order_info and $ot_diffs arrays are created by the payment-module's auto.paypaladvcheckout.php observer.
    //
    // $ppac_type is the payment type (card, paypal, apple_pay, google_pay, paylater);
    // $cc_info holds the card details for 'card' payments.
    //
    public function __construct(string $ppac_type, \order $order, $cc_info, array $order_info, array $ot_diffs)
    {
        parent::__construct();

        $this->log = new Logger();
        $cc_info = is_array($cc_info) ? $cc_info : [];

        // -----
        // Build the order in the order's own currency when PayPal supports it; otherwise
        // Amount falls back to the store's default or the configured back-up currency.
        //
        $this->amount = new Amount((string)($order->info['currency'] ?? ''));
        $this->paypalCurrencyCode = $this->amount->getDefaultCurrencyCode();
        $this->log->write("CreatePayPalOrderRequest::__construct($ppac_type, ...) starts; PayPal currency {$this->paypalCurrencyCode}.");

        // -----
        // The payment intent: CAPTURE takes the funds when the order is placed, AUTHORIZE
        // only reserves them for a later capture from the admin.  'Auth Only (Card-Only)'
        // authorizes card payments and captures every other payment type.
        // See https://developer.paypal.com/docs/api/orders/v2/#orders_create
        //
        if (MODULE_PAYMENT_PAYPALAC_TRANSACTION_MODE === 'Final Sale' || ($ppac_type !== 'card' && MODULE_PAYMENT_PAYPALAC_TRANSACTION_MODE === 'Auth Only (Card-Only)')) {
            $intent = 'CAPTURE';
        } else {
            $intent = 'AUTHORIZE';
        }

        // Override intent to AUTHORIZE when a subscription product with a future start date
        // is in the order. This prevents charging the customer before the subscription begins.
        if (!empty($_SESSION['PayPalAdvancedCheckout']['force_authorize'])) {
            $intent = 'AUTHORIZE';
        }
        $this->request = [
            'intent' => $intent,
            'purchase_units' => [
                [
                    'invoice_id' =>
                        'PPR-' .
                        date('YmdHis') . '-' .
                        $_SESSION['customer_id'] . '-' .
                        Helpers::getCustomerNameSuffix() . '-' .
                        bin2hex(random_bytes(4)),
                ],
            ],
        ];
        $this->request['purchase_units'][0]['items'] = $this->getItems($order->products);
        $this->request['purchase_units'][0]['amount'] = $this->getOrderAmountAndBreakdown($order, $order_info, $ot_diffs);

        // -----
        // Set soft-descriptor override if defined. Else it will use the branding details already in the PayPal account.
        if (defined('MODULE_PAYMENT_PAYPALAC_SOFT_DESCRIPTOR') && MODULE_PAYMENT_PAYPALAC_SOFT_DESCRIPTOR !== '') {
            $this->request['purchase_units'][0]['soft_descriptor'] = substr(MODULE_PAYMENT_PAYPALAC_SOFT_DESCRIPTOR, 0, 22);
        }

        // -----
        // The 'shipping' element is included *only if* the order's got one or more
        // physical items to be shipped.
        //
        if ($this->itemBreakdown['all_products_virtual'] === false) {
            $shipping_address_info = $this->getShippingAddressInfo($order);
            if (count($shipping_address_info) !== 0) {
                $this->request['purchase_units'][0]['shipping'] = $this->getShippingAddressInfo($order);
            }
        }

        if ($this->countItems() === 0) {
            unset($this->request['purchase_units'][0]['items']);
        }

        // -----
        // Validate that the order's amount-breakdown actually adds up (it might not for
        // various tax situations and/or if a coupon is present). If the breakdown doesn't
        // match the order's total, the order will be submitted *without the breakdown* which
        // (unfortunately) could result in the order not being protected by PayPal.
        //
        $this->validateOrderAmounts();

        // -----
        // Add payment source to the order-creation request based on payment type.
        // 
        // Payment source handling varies by type:
        // - 'card': Include full card details in payment_source
        // - 'paypal': Include PayPal-specific fields
        // - 'apple_pay': Include empty payment_source to indicate Apple Pay will be confirmed later
        // - 'google_pay': Include empty payment_source to signal Google Pay wallet usage        
        //
        if ($ppac_type === 'card') {
            $this->request['payment_source']['card'] = $this->buildCardPaymentSource($order, $cc_info);

            // -----
            // See if there's information that could be added as level 2/3 data
            // for the card purchase, adding that information if so.
            //
            $supplementary_data = $this->buildLevel2Level3Data($this->request['purchase_units'][0]);

            // -----
            // Give PayPal's risk model the shopper's IP address; card details are posted
            // from the store's server, so PayPal does not see the shopper's connection.
            //
            $customer_ip = $this->getCustomerIpAddress();
            if ($customer_ip !== '') {
                $supplementary_data['risk']['customer']['ip_address'] = $customer_ip;
            }
            if (count($supplementary_data) !== 0) {
                $this->request['purchase_units'][0]['supplementary_data'] = $supplementary_data;
            }
        } elseif ($ppac_type === 'paypal') {
            $this->request['payment_source']['paypal'] = $this->buildPayPalPaymentSource($order);
        } elseif ($ppac_type === 'apple_pay') {
            // Apple Pay:
            // - When the Apple Pay token is already available in the session
            //   (server-side confirmation flow), attach it as the payment source.
            // - Otherwise (initial wallet order from JS), omit payment_source.apple_pay
            //   entirely; PayPal rejects an empty apple_pay object with
            //   MALFORMED_REQUEST_JSON.
            $appleWalletPayload = $_SESSION['PayPalAdvancedCheckout']['WalletPayload']['apple_pay'] ?? null;

            if (is_array($appleWalletPayload)
                && isset($appleWalletPayload['token'])
                && $appleWalletPayload['token'] !== ''
            ) {
                $token = $appleWalletPayload['token'];

                // PayPal expects token to be a JSON STRING, not an array/object.
                // Normally, normalizeWalletPayload() handles this, but we also
                // handle the edge case where token might still be an array
                // (e.g., if session was populated directly in tests or debugging).
                if (is_array($token)) {
                    $this->log->write("Apple Pay: Token is an array (expected JSON string from normalizeWalletPayload); converting to JSON string.", true, 'after');
                    
                    if (isset($token['paymentData']) && is_array($token['paymentData'])) {
                        $token = $token['paymentData'];
                    }

                    if (isset($token['data'], $token['signature'], $token['header'], $token['version'])) {
                        $encoded = json_encode($token);
                        if ($encoded !== false && $encoded !== '') {
                            $token = $encoded;
                        } else {
                            $token = '';
                        }
                    } else {
                        $token = '';
                    }
                }

                // If token is a string, it should already be JSON from normalizeWalletPayload().
                if (is_string($token) && $token !== '') {
                    $this->request['payment_source']['apple_pay'] = [
                        'token' => $token,
                    ];
                } else {
                    $this->log->write("Apple Pay: Token could not be normalized to JSON string; omitting payment_source.apple_pay.", true, 'after');
                }
            }
        } elseif ($ppac_type === 'google_pay') {
            $this->request['payment_source']['google_pay'] = new \stdClass();
        } elseif ($ppac_type === 'paylater' && !empty($_SESSION['PayPalAdvancedCheckout']['PayLaterRedirectApproval'])) {
            // Confirm Order path: Orders v2 does not accept payment_source.paylater
            // (returns NO_PAYMENT_SOURCE_PROVIDED). Use payment_source.paypal with
            // experience_context so PayPal returns a payer-action / approve URL; the
            // approve URL is then opened with fundingSource=paylater. The Buttons()
            // popup path omits payment_source and lets the JS SDK attach Pay Later.
            $this->request['payment_source']['paypal'] = $this->buildPayLaterRedirectPaymentSource($order);
        }

        $payment_source_types = isset($this->request['payment_source']) ? implode(', ', array_keys($this->request['payment_source'])) : 'none';
        $this->log->write("Payment source type: {$payment_source_types}");

        // For paylater Buttons() popup - same (omit payment_source unless PayLaterRedirectApproval is set)

        // Ensure the outbound create-order payload is JSON-safe (invalid UTF-8 in personalisation
        // previously caused json_encode to fail and PayPal to see an empty body / MISSING_REQUIRED_PARAMETER).
        $this->request = Helpers::sanitizeForJson($this->request);

        $this->log->write("\nCreatePayPalOrderRequest::__construct($ppac_type, ...) finished, request:\n" . Logger::logJSON($this->request, true, true));
    }
    protected function validateOrderAmounts()
    {
        $purchase_amount = $this->request['purchase_units'][0]['amount'];
        if (!isset($purchase_amount['breakdown'])) {
            return;
        }

        $summed_amount = 0;
        foreach ($purchase_amount['breakdown'] as $name => $amount) {
            if (in_array($name, ['discount', 'shipping_discount'], true)) {
                $summed_amount -= $amount['value'];
            } else {
                $summed_amount += $amount['value'];
            }
        }
        if (number_format((float)$summed_amount, $this->amount->getCurrencyDecimals(), '.', '') !== $purchase_amount['value']) {
            $this->log->write("\n***--> CreatePayPalOrderRequest, amount mismatch ($summed_amount vs. {$purchase_amount['value']}). No items or cost breakdown included in the submission to PayPal. Error amount:\n" . Logger::logJSON($purchase_amount));
            $this->itemBreakdown['breakdown_mismatch'] = $purchase_amount;
            unset(
                $this->request['purchase_units'][0]['amount']['breakdown'],
                $this->request['purchase_units'][0]['items']
            );
            return;
        }

        if ($this->taxTotalMismatchesItems($purchase_amount)) {
            $this->log->write("\n***--> CreatePayPalOrderRequest, tax_total mismatch with item taxes. No items or cost breakdown included in the submission to PayPal. Error amount:\n" . Logger::logJSON($purchase_amount));
            $this->itemBreakdown['breakdown_mismatch'] = $purchase_amount;
            unset(
                $this->request['purchase_units'][0]['amount']['breakdown'],
                $this->request['purchase_units'][0]['items']
            );
        }
    }

    protected function taxTotalMismatchesItems(array $purchase_amount): bool
    {
        if (
            !isset($purchase_amount['breakdown']['tax_total']['value']) ||
            empty($this->request['purchase_units'][0]['items']) ||
            !is_array($this->request['purchase_units'][0]['items'])
        ) {
            return false;
        }

        $item_tax_total = 0.0;
        foreach ($this->request['purchase_units'][0]['items'] as $next_item) {
            $item_tax_total += (float)$next_item['quantity'] * (float)$next_item['tax']['value'];
        }

        return number_format($item_tax_total, $this->amount->getCurrencyDecimals(), '.', '') !== $purchase_amount['breakdown']['tax_total']['value'];
    }

    /**
     * The Orders v2 create-order request body built by the constructor.
     */
    public function get()
    {
        return $this->request;
    }

    /**
     * Details of a mismatch between the computed amount breakdown and the order's total;
     * an empty array when they agreed.
     */
    public function getBreakdownMismatch(): array
    {
        return $this->itemBreakdown['breakdown_mismatch'];
    }

    /**
     * Builds the purchase unit's 'items' list from the order's products.
     * See https://developer.paypal.com/docs/api/orders/v2/#definition-item
     * Returns an empty list when any product can't be represented, since PayPal needs
     * either every item or none.
     */
    protected function getItems(array $order_products): array
    {
        $item_errors = false;
        $items = [];
        foreach ($order_products as $next_product) {
            $products_id = $next_product['id'];

            // -----
            // An item's name is limited to 127 characters, so only the attributes' values
            // (not their option names) are appended to the product name.
            //
            $option_values = array_map(
                static fn($attribute) => Helpers::toUtf8($attribute['value'] ?? ''),
                $next_product['attributes'] ?? []
            );
            $name = Helpers::toUtf8($next_product['name'] . (empty($option_values) ? '' : ': ' . implode('|', $option_values)));

            // -----
            // An item's quantity must be a whole number; products sold in fractional
            // quantities (fabric by the metre, cheese by weight) can't be listed.
            //
            $quantity = (string)$next_product['qty'];
            if (!ctype_digit($quantity)) {
                $item_errors = true;
                $this->log->write("!**-> getItems: Product #$products_id ($name) has a non-integer quantity ($quantity); item details cannot be included.");
                continue;
            }

            // -----
            // For the item list to be included, all items must have names that are at least
            // 1-character long.
            //
            if ($name === '') {
                $item_errors = true;
                $this->log->write("!**-> getItems: Product #$products_id ($name) is empty; item details cannot be included.");
                continue;
            }

            // -----
            // Determine the product's tax-rate as a percentage value.
            //
            $tax_rate = $next_product['tax'] / 100;
            $products_price = $this->getRateConvertedValue($next_product['final_price']);
            $product_is_physical = $this->isProductPhysical($next_product);
            $item = [
                'name' => Helpers::truncateUtf8($name, 127),
                'quantity' => $quantity,
                'unit_amount' => $this->amount->setValue($products_price),
                'tax' => $this->amount->setValue(round($products_price * $tax_rate, $this->amount->getCurrencyDecimals())),
                'category' => ($product_is_physical === true) ? 'PHYSICAL_GOODS' : 'DIGITAL_GOODS',
            ];
            if (!empty($next_product['model'])) {
                $item['sku'] = Helpers::truncateUtf8(Helpers::toUtf8($next_product['model']), 127);
            }
            $items[] = $item;

            // -----
            // Keep running totals for the amount breakdown.  One-time charges are not part of
            // an item's unit price; they're reported to PayPal as handling.
            //
            $this->itemBreakdown['item_total'] += (int)$quantity * (float)$item['unit_amount']['value'];
            $this->itemBreakdown['item_tax_total'] += (int)$quantity * (float)$item['tax']['value'];
            $onetime_charge = (float)($next_product['onetime_charges'] ?? 0);
            if ($onetime_charge != 0.0) {
                $this->itemBreakdown['item_onetime_charges'] += $onetime_charge * (1 + $tax_rate);
            }
            if ($product_is_physical === true) {
                $this->itemBreakdown['all_products_virtual'] = false;
            }
        }

        // -----
        // PayPal needs every item listed or none.  Skipped products can't be checked for
        // physical goods, so assume shipping may be needed.
        //
        if ($item_errors === true) {
            $this->log->write('getItems: item details are omitted from the PayPal request.');
            $this->itemBreakdown['all_products_virtual'] = false;
            return [];
        }

        return $items;
    }

    // -----
    // Builds the purchase unit's 'amount': the order total in the PayPal currency and, when
    // the order's items are listed, the breakdown (item_total, tax_total, shipping, handling,
    // insurance, shipping_discount, discount) that PayPal requires to add up to that total.
    // See https://developer.paypal.com/docs/api/orders/v2/#definition-amount_breakdown
    //
    protected function getOrderAmountAndBreakdown(\order $order, array $order_info, array $ot_diffs): array
    {
        $effective_order_total = $this->getEffectiveOrderTotal($order, $order_info);
        $amount = $this->setRateConvertedValue($effective_order_total);

        // A breakdown is only sent along with an item list.
        if ($this->countItems() === 0) {
            return $amount;
        }

        // -----
        // item_total and tax_total must equal the sums over the items already in the request
        // (their unit_amount/tax are already in the PayPal currency).  Shipping includes its tax.
        //
        $item_total = 0;
        $item_tax_total = 0;
        foreach ($this->request['purchase_units'][0]['items'] as $item) {
            $item_total += $item['quantity'] * $item['unit_amount']['value'];
            $item_tax_total += $item['quantity'] * $item['tax']['value'];
        }
        $shipping_total = (float)($order->info['shipping_cost'] + $order_info['shipping_tax']);

        $breakdown = [
            'item_total' => $this->amount->setValue($item_total),
            'shipping' => $this->setRateConvertedValue($shipping_total),
            'tax_total' => $this->amount->setValue($item_tax_total),
        ];

        // -----
        // Optional breakdown elements, from the order-total modules' contributions; each is
        // included only when positive.  Handling also carries one-time charges and any local
        // sales tax that PayPal has no separate field for.
        //
        $local_sales_tax_total = $this->getLocalSalesTaxTotal($order, $ot_diffs);
        $handling_total = $this->calculateHandling($ot_diffs) + $local_sales_tax_total;
        $insurance_total = $this->calculateInsurance($ot_diffs);
        $shipping_discount_total = $this->calculateShippingDiscount($ot_diffs);
        $optional_elements = [
            'handling' => $handling_total,
            'insurance' => $insurance_total,
            'shipping_discount' => $shipping_discount_total,
        ];
        foreach ($optional_elements as $element => $element_total) {
            if ($element_total > 0) {
                $breakdown[$element] = $this->setRateConvertedValue($element_total);
            }
        }

        // -----
        // Calculate any discounts (e.g. coupons, gift-vouchers or group-pricing) associated
        // with the order and, if non-zero, include that value in the breakdown.
        //
        $discount_total = max(0.0, $this->calculateDiscount($ot_diffs) - $shipping_discount_total);

        // -----
        // Some checkout flows provide incomplete $ot_diffs data when the customer uses
        // store credit/reward points. If no explicit discount was found, inspect
        // $order->totals to recover discount values (e.g. ot_sc output lines).
        //
        if ($discount_total < 0.01) {
            $discount_total = max(0.0, $this->getDiscountFromOrderTotals($order) - $shipping_discount_total);
        }

        // -----
        // Fallback for one-page checkout flows where ot_sc's deduction isn't reflected in
        // $order_info/$ot_diffs at PayPal order-creation time (even though it's applied for
        // non-PayPal methods). If that happens, use the customer's redeemed store-credit
        // session value as a discount, but only when no other discount is present and the
        // current order-total equals the non-discounted sum.
        //
        $session_store_credit = $this->getSessionStoreCreditAmount();
        if (
            $session_store_credit > 0
            && !isset($ot_diffs['ot_sc'])
            && $discount_total < 0.01
            && $shipping_discount_total < 0.01
        ) {
            $non_discount_total = (float)($item_total + $item_tax_total + $shipping_total + $handling_total + $insurance_total);
            if (abs($effective_order_total - $non_discount_total) < 0.01) {
                $fallback_discount = min($session_store_credit, $non_discount_total);
                if ($fallback_discount > 0) {
                    $discount_total = $fallback_discount;
                    $effective_order_total = max(0.0, $effective_order_total - $fallback_discount);
                    $amount = $this->setRateConvertedValue($effective_order_total);
                    $this->log->write(
                        sprintf(
                            'CreatePayPalOrderRequest: applied fallback store-credit discount %.2f from session.',
                            $fallback_discount
                        )
                    );
                }
            }
        }

        if ($discount_total > 0) {
            $breakdown['discount'] = $this->setRateConvertedValue($discount_total);
        }

        // -----
        // Keep the amount-breakdown sum aligned with the order-total value. PayPal
        // requires tax_total to equal the sum of item-level taxes, so small deltas
        // are carried by handling or discount instead.
        //
        $breakdown_delta = (float)$amount['value'];
        foreach ($breakdown as $name => $next_amount) {
            $next_value = (float)$next_amount['value'];
            if (in_array($name, ['discount', 'shipping_discount'], true)) {
                $breakdown_delta += $next_value;
            } else {
                $breakdown_delta -= $next_value;
            }
        }

        $currency_decimals = $this->amount->getCurrencyDecimals();
        $epsilon = 1 / pow(10, $currency_decimals);
        $breakdown_delta = round($breakdown_delta, $currency_decimals);
        if (abs($breakdown_delta) <= $epsilon) {
            if ($breakdown_delta > 0) {
                $breakdown['handling'] = $this->amount->setValue(
                    (float)($breakdown['handling']['value'] ?? 0.0) + $breakdown_delta
                );
            } elseif ($breakdown_delta < 0) {
                $discount_delta = abs($breakdown_delta);
                $breakdown['discount'] = $this->amount->setValue(
                    (float)($breakdown['discount']['value'] ?? 0.0) + $discount_delta
                );
                $discount_total += $discount_delta;
            }
        }

        if ($local_sales_tax_total > 0) {
            $this->log->write(
                sprintf(
                    'CreatePayPalOrderRequest: included local sales tax %.2f in handling to keep PayPal item tax validation aligned.',
                    $local_sales_tax_total
                )
            );
        }

        if (isset($breakdown['handling']) && (float)$breakdown['handling']['value'] === 0.0) {
            unset($breakdown['handling']);
        }
        if (isset($breakdown['discount']) && (float)$breakdown['discount']['value'] === 0.0) {
            unset($breakdown['discount']);
        }

        if (isset($breakdown['tax_total'])) {
            $breakdown['tax_total']['value'] = number_format(
                (float)$breakdown['tax_total']['value'],
                $currency_decimals,
                '.',
                ''
            );
        }

        $amount['breakdown'] = $breakdown;

        // -----
        // Sum up the overall order-discount for possible use in providing the Level 2/3
        // information for credit-card payments.
        //
        $this->overallDiscount = (float)($shipping_discount_total + $discount_total);

        return $amount;
    }

    protected function getSessionStoreCreditAmount(): float
    {
        if (!isset($_SESSION['storecredit']) || !is_numeric($_SESSION['storecredit'])) {
            return 0.0;
        }

        return max(0.0, (float)$_SESSION['storecredit']);
    }

    protected function getDiscountFromOrderTotals(\order $order): float
    {
        if (empty($order->totals) || !is_array($order->totals)) {
            return 0.0;
        }

        $discount_modules = trim(MODULE_PAYMENT_PAYPALAC_DISCOUNT_OT);
        $discount_modules = ($discount_modules === '') ? '' : $discount_modules . ',';
        $eligible_modules = array_filter(explode(',', str_replace(' ', '', $discount_modules . 'ot_coupon,ot_gv,ot_group_pricing,ot_sc')));

        $discount_total = 0.0;
        foreach ($order->totals as $order_total) {
            if (!is_array($order_total)) {
                continue;
            }

            // process() returns 'code'; some callers populate 'class' instead.
            $class_name = (string)($order_total['class'] ?? $order_total['code'] ?? '');
            if ($class_name === '' || !in_array($class_name, $eligible_modules, true)) {
                continue;
            }

            if (!isset($order_total['value']) || !is_numeric($order_total['value'])) {
                continue;
            }

            $discount_total += abs((float)$order_total['value']);
        }

        return $discount_total;
    }

    protected function getLocalSalesTaxTotal(\order $order, array $ot_diffs): float
    {
        if (!$this->localSalesTaxPluginEnabled()) {
            return 0.0;
        }

        // Preferred source: observer-captured diffs from order-total processing.
        if (isset($ot_diffs['ot_local_sales_taxes']['diff']) && is_array($ot_diffs['ot_local_sales_taxes']['diff'])) {
            $local_diff = $ot_diffs['ot_local_sales_taxes']['diff'];
            if (isset($local_diff['tax']) && is_numeric($local_diff['tax']) && (float)$local_diff['tax'] > 0.0) {
                return (float)$local_diff['tax'];
            }
            if (isset($local_diff['total']) && is_numeric($local_diff['total']) && (float)$local_diff['total'] > 0.0) {
                return (float)$local_diff['total'];
            }
        }

        // Fallback source: order totals line produced by the local sales tax module.
        if (!isset($order->totals) || !is_array($order->totals)) {
            return 0.0;
        }

        foreach ($order->totals as $order_total) {
            if (!is_array($order_total)) {
                continue;
            }
            if (($order_total['class'] ?? $order_total['code'] ?? '') !== 'ot_local_sales_taxes') {
                continue;
            }
            if (!isset($order_total['value']) || !is_numeric($order_total['value'])) {
                continue;
            }
            $value = (float)$order_total['value'];
            if ($value > 0.0) {
                return $value;
            }
        }

        return 0.0;
    }

    protected function localSalesTaxPluginEnabled(): bool
    {
        return (
            defined('MODULE_ORDER_TOTAL_COUNTY_LOCAL_TAX_STATUS') &&
            strtolower((string)MODULE_ORDER_TOTAL_COUNTY_LOCAL_TAX_STATUS) === 'true'
        );
    }

    // -----
    // Some one-page checkout flows can leave $order->info['total'] and the observer's
    // captured $order_info['total'] unchanged even though order-total modules (e.g.
    // store-credit) have reduced the final total. In those cases, prefer the
    // ot_total value recorded in $order->totals when available.
    //
    protected function getEffectiveOrderTotal(\order $order, array $order_info): float
    {
        $order_info_total = isset($order_info['total']) ? (float)$order_info['total'] : 0.0;
        if (empty($order->totals) || !is_array($order->totals)) {
            return $order_info_total;
        }

        foreach ($order->totals as $order_total) {
            if (!is_array($order_total)) {
                continue;
            }
            // process() returns 'code'; some callers populate 'class' instead.
            $class_name = (string)($order_total['class'] ?? $order_total['code'] ?? '');
            if ($class_name !== 'ot_total') {
                continue;
            }

            if (!isset($order_total['value']) || !is_numeric($order_total['value'])) {
                return $order_info_total;
            }

            $ot_total_value = (float)$order_total['value'];
            if (abs($ot_total_value - $order_info_total) >= 0.01) {
                $this->log->write(
                    "CreatePayPalOrderRequest: using ot_total value {$ot_total_value} instead of order_info total {$order_info_total}."
                );
            }
            return $ot_total_value;
        }

        return $order_info_total;
    }

    // -----
    // Separate 'calculators' for the 'handling', 'insurance' and 'discount' amounts
    // for the order.
    //
    protected function calculateHandling(array $ot_diffs): float
    {
        return $this->itemBreakdown['item_onetime_charges'] + $this->calculateOrderElementValue(MODULE_PAYMENT_PAYPALAC_HANDLING_OT . ', ot_loworderfee', $ot_diffs);
    }
    protected function calculateInsurance(array $ot_diffs): float
    {
        return $this->calculateOrderElementValue(MODULE_PAYMENT_PAYPALAC_INSURANCE_OT, $ot_diffs);
    }
    protected function calculateDiscount(array $ot_diffs): float
    {
        return abs($this->calculateOrderElementValue(implode(',', $this->getDiscountModules($ot_diffs)), $ot_diffs));
    }
    protected function calculateShippingDiscount(array $ot_diffs): float
    {
        $shipping_discount_total = 0.0;
        foreach ($this->getDiscountModules($ot_diffs) as $next_module) {
            if (!isset($ot_diffs[$next_module]['diff'])) {
                continue;
            }
            $diff = $ot_diffs[$next_module]['diff'];
            foreach (['shipping_cost', 'shipping_tax'] as $shipping_key) {
                if (!isset($diff[$shipping_key]) || $diff[$shipping_key] >= 0) {
                    continue;
                }
                $shipping_discount_total += abs((float)$diff[$shipping_key]);
            }
        }

        return $shipping_discount_total;
    }

    protected function getDiscountModules(array $ot_diffs): array
    {
        $discount_modules = trim(MODULE_PAYMENT_PAYPALAC_DISCOUNT_OT);
        $discount_modules = ($discount_modules === '') ? '' : $discount_modules . ',';
        $eligible_modules = array_filter(explode(',', str_replace(' ', '', $discount_modules . 'ot_coupon,ot_gv,ot_group_pricing,ot_sc')));

        // Include any order-total module that lowers the order total, so unknown
        // discount modules are handled without adding them to module config.
        foreach ($ot_diffs as $class_name => $changes) {
            if (!isset($changes['diff']['total']) || (float)$changes['diff']['total'] >= 0) {
                continue;
            }
            $eligible_modules[] = $class_name;
        }

        return array_values(array_unique($eligible_modules));
    }

    // -----
    // Sums the change each listed order-total module (comma-separated class names) made to
    // the order's total, as recorded in $ot_diffs by the payment module's observer.
    //
    protected function calculateOrderElementValue(string $module_list, array $ot_diffs): float
    {
        $value = 0.0;
        $modules = array_unique(array_filter(explode(',', str_replace(' ', '', $module_list))));
        foreach ($modules as $class_name) {
            $total_change = $ot_diffs[$class_name]['diff']['total'] ?? null;
            if (is_numeric($total_change)) {
                $value += (float)$total_change;
            }
        }
        return $value;
    }

    // -----
    // Order values are held in the store's default currency; convert one to the PayPal
    // order's currency using the store's exchange rate, rounded to that currency's decimals.
    //
    protected function getRateConvertedValue($value): float
    {
        global $currencies;

        $rate = 1.0;
        if (isset($currencies) && is_object($currencies) && isset($currencies->currencies[$this->paypalCurrencyCode]['value'])) {
            $rate = (float)$currencies->currencies[$this->paypalCurrencyCode]['value'];
        }
        return round((float)$value * $rate, $this->amount->getCurrencyDecimals());
    }

    // -----
    // As getRateConvertedValue, returned as a PayPal amount (currency_code and value).
    //
    protected function setRateConvertedValue($value): array
    {
        return $this->amount->setValue($this->getRateConvertedValue($value));
    }

    // -----
    // A product is non-physical if flagged virtual, a gift certificate (model prefix GIFT),
    // or carrying a downloadable attribute; otherwise it is physical.
    //
    protected function isProductPhysical(array $product): bool
    {
        if ((int)($product['products_virtual'] ?? 0) === 1) {
            return false;
        }
        if (str_starts_with((string)($product['model'] ?? ''), 'GIFT')) {
            return false;
        }
        if (!empty($product['attributes']) && is_array($product['attributes']) && defined('TABLE_PRODUCTS_ATTRIBUTES') && defined('TABLE_PRODUCTS_ATTRIBUTES_DOWNLOAD')) {
            global $db;
            if (is_object($db)) {
                $prid = (int)($product['id'] ?? 0);
                foreach ($product['attributes'] as $attr) {
                    $opt_id = (int)($attr['option_id'] ?? 0);
                    $val_id = (int)($attr['value_id'] ?? 0);
                    if ($opt_id <= 0) {
                        continue;
                    }
                    $dl = $db->Execute(
                        "SELECT pad.products_attributes_filename" .
                        " FROM " . TABLE_PRODUCTS_ATTRIBUTES . " pa" .
                        " INNER JOIN " . TABLE_PRODUCTS_ATTRIBUTES_DOWNLOAD . " pad ON pad.products_attributes_id = pa.products_attributes_id" .
                        " WHERE pa.products_id = $prid AND pa.options_id = $opt_id AND pa.options_values_id = $val_id" .
                        " LIMIT 1"
                    );
                    if (!$dl->EOF && trim((string)$dl->fields['products_attributes_filename']) !== '') {
                        return false;
                    }
                }
            }
        }
        if (!isset($product['products_virtual']) && function_exists('zen_get_products_virtual') && zen_get_products_virtual((int)($product['id'] ?? 0))) {
            return false;
        }
        return true;
    }

    // -----
    // The purchase unit's 'shipping' element: the name and address the order ships to.
    //
    protected function getShippingAddressInfo(\order $order): array
    {
        // -----
        // For wallet payments (Google Pay, Apple Pay, etc.), the delivery address
        // might not be populated yet when the order is initially created. Return an
        // empty array if the country code is missing, which will prevent the shipping
        // element from being added to the PayPal order request.
        //
        if (empty($order->delivery['country']['iso_code_2'])) {
            return [];
        }

        return [
            'type' => 'SHIPPING',
            'name' => Name::get($order->delivery),
            'address' => Address::get($order->delivery),
        ];
    }

    protected function countItems(): int
    {
        return count($this->request['purchase_units'][0]['items']);
    }

    protected function buildPayPalPaymentSource(\order $order): array
    {
        $payment_source = [
            'name' => [
                'given_name' => Helpers::toUtf8($order->billing['firstname'] ?? ''),
                'surname' => Helpers::toUtf8($order->billing['lastname'] ?? ''),
            ],
            'email_address' => Helpers::toUtf8($order->customer['email_address'] ?? ''),
            'address' => Address::get($order->billing),
        ];
        return $payment_source;
    }

    public static function cardShouldBeVaulted(bool $vaultEnabled, bool $vaultAllCards, bool $customerSavedCard): bool
    {
        return $vaultEnabled && ($vaultAllCards || $customerSavedCard);
    }

    protected function shouldStoreCardInVault(array $cc_info): bool
    {
        $vaultEnabled = defined('MODULE_PAYMENT_PAYPALAC_ENABLE_VAULT') && MODULE_PAYMENT_PAYPALAC_ENABLE_VAULT === 'True';
        $vaultAllCards = defined('MODULE_PAYMENT_PAYPALAC_VAULT_ALL_CARDS') && MODULE_PAYMENT_PAYPALAC_VAULT_ALL_CARDS === 'True';

        return self::cardShouldBeVaulted($vaultEnabled, $vaultAllCards, !empty($cc_info['store_card']));
    }

    /**
     * Customer-present vault checkout may request 3DS when the admin setting is on.
     * Merchant-initiated rebills and EMP admin-on-behalf checkouts never challenge.
     */
    protected function shouldRequestVaultCheckoutSca(array $cc_info): bool
    {
        $initiator = strtoupper((string)($cc_info['stored_credential']['payment_initiator'] ?? 'CUSTOMER'));
        if ($initiator === 'MERCHANT') {
            $this->log->write('buildCardPaymentSource: skipping vault checkout SCA (merchant-initiated).');
            return false;
        }

        if ($this->isAdminPlacingOrderOnBehalf() === true) {
            $this->log->write('buildCardPaymentSource: skipping vault checkout SCA (admin EMP / on-behalf checkout).');
            return false;
        }

        if (!defined('MODULE_PAYMENT_PAYPALAC_VAULT_CHECKOUT_SCA') || MODULE_PAYMENT_PAYPALAC_VAULT_CHECKOUT_SCA !== 'true') {
            return false;
        }

        return true;
    }

    /**
     * Zen Cart EMP (admin login as customer) — order is being placed by staff.
     */
    protected function isAdminPlacingOrderOnBehalf(): bool
    {
        return !empty($_SESSION['emp_admin_id']) || !empty($_SESSION['emp_admin_login']);
    }

    protected function buildCardPaymentSource(\order $order, array $cc_info): array
    {
        $listener_endpoint = $this->resolveListenerEndpoint($cc_info['redirect'] ?? '');

        // Log the incoming cc_info for debugging (mask sensitive data)
        $cc_info_debug = [
            'has_vault_id' => !empty($cc_info['vault_id']),
            'type' => $cc_info['type'] ?? null,
            'last_digits' => $cc_info['last_digits'] ?? null,
            'has_number' => !empty($cc_info['number']),
            'has_security_code' => !empty($cc_info['security_code']),
            'has_expiry' => !empty($cc_info['expiry']),
            'has_expiry_month' => !empty($cc_info['expiry_month']),
            'has_expiry_year' => !empty($cc_info['expiry_year']),
            'use_vault' => $cc_info['use_vault'] ?? false,
            'store_card' => $cc_info['store_card'] ?? false,
        ];
        $this->log->write("buildCardPaymentSource: Input cc_info:\n" . Logger::logJSON($cc_info_debug));

        if (!empty($cc_info['vault_id'])) {
            // When using a vault_id, PayPal already has the card details stored.
            // Sending additional fields like expiry, last_digits, or billing_address
            // causes an INCOMPATIBLE_PARAMETER_VALUE error from PayPal.
            // Only vault_id, optional stored_credential, and optional SCA fields should be sent.
            $payment_source = [
                'vault_id' => $cc_info['vault_id'],
            ];
            if (!empty($cc_info['stored_credential'])) {
                $payment_source['stored_credential'] = $cc_info['stored_credential'];
            }

            $requestVaultSca = $this->shouldRequestVaultCheckoutSca($cc_info);
            if ($requestVaultSca === true) {
                $payment_source['experience_context'] = [
                    'return_url' => $this->buildScaUrl($listener_endpoint, '3ds_return'),
                    'cancel_url' => $this->buildScaUrl($listener_endpoint, '3ds_cancel'),
                ];
                // SCA_WHEN_REQUIRED is PayPal's default; SCA_ALWAYS follows the new-card admin toggle.
                $verificationMethod = 'SCA_WHEN_REQUIRED';
                if (isset($_POST['ppac_cc_sca_always']) || (defined('MODULE_PAYMENT_PAYPALAC_SCA_ALWAYS') && MODULE_PAYMENT_PAYPALAC_SCA_ALWAYS === 'true')) {
                    $verificationMethod = 'SCA_ALWAYS';
                }
                $payment_source['attributes']['verification']['method'] = $verificationMethod;
            }

            $this->log->write(
                "buildCardPaymentSource: Using VAULT payment source.\n" .
                "  Vault ID: " . $cc_info['vault_id'] . "\n" .
                "  Has stored_credential: " . (!empty($cc_info['stored_credential']) ? 'yes' : 'no') . "\n" .
                "  Vault checkout SCA: " . ($requestVaultSca ? 'yes' : 'no')
            );

            return $payment_source;
        }

        $this->log->write("buildCardPaymentSource: Using NEW CARD payment source (no vault_id provided).");

        // Build expiry field - ensure both month and year are present
        $expiry_month = $cc_info['expiry_month'] ?? '';
        $expiry_year = $cc_info['expiry_year'] ?? '';

        // If the payment module didn't forward the expiry values (e.g. due to a missing
        // ccInfo population), fall back to the POSTed checkout fields so the confirmation
        // page can still build the PayPal request without fatally erroring.
        if ($expiry_month === '' || $expiry_year === '') {
            $expiry_month = $_POST['paypalac_cc_expires_month'] ?? ($_POST['ppac_cc_expires_month'] ?? $expiry_month);
            $expiry_year = $_POST['paypalac_cc_expires_year'] ?? ($_POST['ppac_cc_expires_year'] ?? $expiry_year);
            $expiry_month = str_pad((string)$expiry_month, 2, '0', STR_PAD_LEFT);
        }

        // Validate expiry data before building the string
        if (empty($expiry_month) || empty($expiry_year)) {
            $this->log->write("ERROR: Missing credit card expiry data");
            throw new \Exception('Credit card expiry information is required');
        }
        
        // Validate other required fields (with POST fallbacks for confirmation page)
        if (empty($cc_info['name'])) {
            $cc_info['name'] = $_POST['paypalac_cc_owner'] ?? ($_POST['ppac_cc_owner'] ?? '');
        }
        if (empty($cc_info['name'])) {
            $this->log->write("ERROR: Missing card holder name");
            throw new \Exception('Card holder name is required');
        }
        if (empty($cc_info['number'])) {
            $posted_number = $_POST['paypalac_cc_number'] ?? ($_POST['ppac_cc_number'] ?? '');
            $cc_info['number'] = preg_replace('/[^0-9]/', '', $posted_number);
        }
        if (empty($cc_info['number'])) {
            $this->log->write("ERROR: Missing card number");
            throw new \Exception('Card number is required');
        }
        if (empty($cc_info['security_code'])) {
            $cc_info['security_code'] = $_POST['paypalac_cc_cvv'] ?? ($_POST['ppac_cc_cvv'] ?? '');
        }
        if (empty($cc_info['security_code'])) {
            $this->log->write("ERROR: Missing card security code");
            throw new \Exception('Card security code (CVV) is required');
        }
        
        $payment_source = [
            'name' => $cc_info['name'],
            'number' => $cc_info['number'],
            'security_code' => $cc_info['security_code'],
            'expiry' => $expiry_year . '-' . $expiry_month,
            'billing_address' => Address::get($order->billing),
            'experience_context' => [
                'return_url' => $this->buildScaUrl($listener_endpoint, '3ds_return'),
                'cancel_url' => $this->buildScaUrl($listener_endpoint, '3ds_cancel'),
            ],
        ];
        if ($this->shouldStoreCardInVault($cc_info)) {
            $payment_source['attributes']['vault'] = [
                'store_in_vault' => 'ON_SUCCESS',
            ];
        }
        if (isset($_POST['ppac_cc_sca_always']) || (defined('MODULE_PAYMENT_PAYPALAC_SCA_ALWAYS') && MODULE_PAYMENT_PAYPALAC_SCA_ALWAYS === 'true')) {
            $payment_source['attributes']['verification']['method'] = 'SCA_ALWAYS'; //- Defaults to 'SCA_WHEN_REQUIRED' for live environment
        }
        return $payment_source;
    }

    protected function buildGooglePayPaymentSource(\order $order): array
    {
        $payment_source = [
            'name' => [
                'given_name' => $order->billing['firstname'],
                'surname' => $order->billing['lastname'],
            ],
            'email_address' => $order->customer['email_address'],
            'billing_address' => Address::get($order->billing),
        ];

        $phone = $order->customer['telephone'] ?? '';
        if ($phone !== '') {
            $payment_source['phone_number'] = [
                'national_number' => preg_replace('/[^0-9]/', '', (string)$phone),
            ];
        }

        return $payment_source;
    }

    protected function buildApplePayPaymentSource(\order $order): array
    {
        $payment_source = [
            'name' => [
                'given_name' => $order->billing['firstname'],
                'surname' => $order->billing['lastname'],
            ],
            'email_address' => $order->customer['email_address'],
            'billing_address' => Address::get($order->billing),
            'attributes' => [
                'vault' => [
                    'store_in_vault' => 'ON_SUCCESS',
                    'usage_type' => 'MERCHANT',
                    'customer_type' => 'CONSUMER',
                ],
            ],
        ];

        $phone = $order->customer['telephone'] ?? '';
        if ($phone !== '') {
            $payment_source['phone_number'] = [
                'national_number' => preg_replace('/[^0-9]/', '', (string)$phone),
            ];
        }

        return $payment_source;
    }


    /**
     * Pay Later Confirm Order redirect: Orders v2 payment_source.paypal shape
     * (paylater is not a valid create-order payment_source key) plus return/cancel URLs.
     */
    protected function buildPayLaterRedirectPaymentSource(\order $order): array
    {
        $shipping_preference = ($order->content_type === 'virtual') ? 'NO_SHIPPING' : 'SET_PROVIDED_ADDRESS';
        $brand_name = (defined('MODULE_PAYMENT_PAYPALAC_BRANDNAME') && MODULE_PAYMENT_PAYPALAC_BRANDNAME !== '')
            ? MODULE_PAYMENT_PAYPALAC_BRANDNAME
            : STORE_NAME;
        $listener_endpoint = $this->resolveListenerEndpoint(null);

        return [
            'name' => [
                'given_name' => $order->billing['firstname'],
                'surname' => $order->billing['lastname'],
            ],
            'email_address' => $order->customer['email_address'],
            'experience_context' => [
                'brand_name' => $brand_name,
                'shipping_preference' => $shipping_preference,
                'user_action' => 'PAY_NOW',
                'return_url' => \PayPalAdvancedCheckout\Common\PluginPaths::appendQueryParams($listener_endpoint, ['op' => 'return']),
                'cancel_url' => \PayPalAdvancedCheckout\Common\PluginPaths::appendQueryParams($listener_endpoint, ['op' => 'cancel']),
            ],
        ];
    }

    protected function resolveListenerEndpoint(?string $listener_endpoint): string
    {
        $listener_endpoint = trim((string)($listener_endpoint ?? ''));

        if ($listener_endpoint === '') {
            if (defined('REDIRECT_LISTENER')) {
                $listener_endpoint = (string)constant('REDIRECT_LISTENER');
            } else {
                $listener_endpoint = \PayPalAdvancedCheckout\Common\PluginPaths::catalogPageUrl('ppac_listener');
            }
        }

        if (filter_var($listener_endpoint, FILTER_VALIDATE_URL) === false) {
            $catalog_base = rtrim(HTTP_SERVER, '/') . '/' . ltrim(DIR_WS_CATALOG, '/');
            $listener_endpoint = rtrim($catalog_base, '/') . '/' . ltrim($listener_endpoint, '/');
        }

        return $listener_endpoint;
    }

    protected function buildScaUrl(string $listener_endpoint, string $operation): string
    {
        $separator = (strpos($listener_endpoint, '?') === false) ? '?' : '&';
        return $listener_endpoint . $separator . 'op=' . $operation;
    }

    // -----
    // The shopper's public IP address for supplementary_data.risk.customer.ip_address, or
    // an empty string when none can be trusted. Client-supplied headers can be forged, so
    // CF-Connecting-IP is used only when the connecting peer is a Cloudflare edge address;
    // otherwise the peer itself is used. Private and reserved addresses (e.g. behind another
    // proxy) are omitted. The peer is read with getenv(), since init_sessions.php replaces
    // $_SERVER['REMOTE_ADDR'] with zen_get_ip_address(), which trusts X-Forwarded-For.
    //
    protected const CLOUDFLARE_RANGES = [
        '173.245.48.0/20', '103.21.244.0/22', '103.22.200.0/22', '103.31.4.0/22', '141.101.64.0/18',
        '108.162.192.0/18', '190.93.240.0/20', '188.114.96.0/20', '197.234.240.0/22', '198.41.128.0/17',
        '162.158.0.0/15', '104.16.0.0/13', '104.24.0.0/14', '172.64.0.0/13', '131.0.72.0/22',
        '2400:cb00::/32', '2606:4700::/32', '2803:f800::/32', '2405:b500::/32', '2405:8100::/32',
        '2a06:98c0::/29', '2c0f:f248::/32',
    ];

    protected function getCustomerIpAddress(): string
    {
        $peer = getenv('REMOTE_ADDR');
        $peer = trim(is_string($peer) ? $peer : (string)($_SERVER['REMOTE_ADDR'] ?? ''));
        $ip = $peer;
        if ($this->ipInRanges($peer, self::CLOUDFLARE_RANGES)) {
            $ip = trim((string)($_SERVER['HTTP_CF_CONNECTING_IP'] ?? ''));
        }
        if ($ip !== '' && filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) !== false) {
            return $ip;
        }
        return '';
    }

    protected function ipInRanges(string $ip, array $cidrs): bool
    {
        $packed = @inet_pton($ip);
        if ($packed === false) {
            return false;
        }
        foreach ($cidrs as $cidr) {
            [$network, $bits] = explode('/', $cidr);
            $net = inet_pton($network);
            if (strlen($net) !== strlen($packed)) {
                continue;
            }
            $bytes = intdiv((int)$bits, 8);
            $remainder = (int)$bits % 8;
            if (substr($packed, 0, $bytes) !== substr($net, 0, $bytes)) {
                continue;
            }
            if ($remainder === 0) {
                return true;
            }
            $mask = (0xff << (8 - $remainder)) & 0xff;
            if ((ord($packed[$bytes]) & $mask) === (ord($net[$bytes]) & $mask)) {
                return true;
            }
        }
        return false;
    }

    // -----
    // Level 2/3 card data (purchase_units[].supplementary_data.card), which can lower card
    // processing rates for commercial cards.  Level 2 carries the invoice and tax total;
    // level 3 adds shipping, discount, the ship-to address and the line items.  Nothing is
    // returned when the amount breakdown was dropped, since the values could not be trusted.
    // See https://developer.paypal.com/docs/api/orders/v2/#definition-supplementary_data
    //
    protected function buildLevel2Level3Data(array $purchase_unit): array
    {
        $breakdown = $purchase_unit['amount']['breakdown'] ?? null;
        if (!is_array($breakdown)) {
            return [];
        }

        $card = [
            'level_2' => [
                'invoice_id' => Helpers::truncate((string)($purchase_unit['invoice_id'] ?? ''), 127),
            ],
        ];
        if (isset($breakdown['tax_total'])) {
            $card['level_2']['tax_total'] = $breakdown['tax_total'];
        }

        $level_3 = [];
        if (isset($breakdown['shipping'])) {
            $level_3['shipping_amount'] = $breakdown['shipping'];
        }
        if ($this->overallDiscount > 0) {
            $level_3['discount_amount'] = $this->setRateConvertedValue($this->overallDiscount);
        }
        if (isset($purchase_unit['shipping']['address'])) {
            $level_3['shipping_address'] = $purchase_unit['shipping']['address'];
        }

        $line_items = [];
        foreach ($purchase_unit['items'] ?? [] as $item) {
            $line_total = (float)$item['quantity'] * ((float)$item['unit_amount']['value'] + (float)$item['tax']['value']);
            $line_item = [
                'name' => $item['name'],
                'quantity' => $item['quantity'],
                'unit_amount' => $item['unit_amount'],
                'tax' => $item['tax'],
                'total_amount' => $this->amount->setValue($line_total),
            ];
            if (isset($item['sku'])) {
                $line_item['commodity_code'] = Helpers::truncate($item['sku'], 12);
            }
            $line_items[] = $line_item;
        }
        if (count($line_items) !== 0) {
            $level_3['line_items'] = $line_items;
        }
        if (count($level_3) !== 0) {
            $card['level_3'] = $level_3;
        }

        return ['card' => $card];
    }
}
