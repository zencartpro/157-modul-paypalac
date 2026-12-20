<?php
/**
 * PayPal Advanced Checkout for Zen Cart German 1.5.7k
 * Zen Cart German Specific (zencartpro adaptations) 
 * Zen Cart German Version - www.zen-cart-pro.at
 * @copyright Copyright 2026 Numinix (www.numinix.com)
 * @copyright Copyright 2026 PayPal Advanced Checkout contributors
 * @copyright Copyright 2003-2026 Zen Cart Development Team 
 * @license https://www.zen-cart-pro.at/license/3_0.txt GNU General Public License V3.0
 * @version $Id: ConfirmPayPalPaymentChoiceRequest.php 2026-12-20 15:05:14Z webchills $
 */
namespace PayPalAdvancedCheckout\Zc2Pp;

use PayPalAdvancedCheckout\Common\Logger;
use PayPalAdvancedCheckout\Zc2Pp\Address;

class ConfirmPayPalPaymentChoiceRequest
{
    /**
     * The request to be submitted to a v2/orders/{id}/confirm-payment-choice PayPal endpoint.
     */
    /** @var array */
    protected $request;
    /**
     * The resolved user-action to be supplied in the experience-context.
     */
    /** @var string */
    protected $userAction; // -----
    // Constructor.  Creates the payload for a PayPal payment-choice confirmation request.
    //
    public function __construct(string $listener_endpoint, \order $order)
    {
        // -----
        // Determine the shipping-preference, one of:
        //
        // - GET_FROM_FILE .......... The customer can choose one of their PayPal-registered addresses for the shipping.
        // - NO_SHIPPING ............ Indicates that the order is 'digital' (aka 'virtual') and no shipping is required.
        // - SET_PROVIDED_ADDRESS ... PayPal uses the address the customer has chosen, no modification is allowed.
        //
        $shipping_preference = ($order->content_type === 'virtual') ? 'NO_SHIPPING' : 'SET_PROVIDED_ADDRESS';

        // -----
        // The brand-name supplied to PayPal (appears on PayPal-sent invoices to the
        // customer) is either the configured value or the store's defined name.
        //
        $brand_name = (MODULE_PAYMENT_PAYPALAC_BRANDNAME !== '') ? MODULE_PAYMENT_PAYPALAC_BRANDNAME : STORE_NAME;

        // -----
        // Determine the post-choice action for the customer. If we're running the 'standard' 3-page
        // checkout or OPC where this payment module is in the 'confirmation-required' list, then
        // the customer can review their order prior to order-confirmation.
        //
        // Otherwise, the customer confirms their order on the PayPal payment selection.
        //
        $this->userAction = 'CONTINUE';
        global $current_page_base;
        // For OPRC One-Page mode the customer returns from PayPal directly to the order-processing
        // page with no confirmation/review step, so "Pay Now" accurately reflects what clicking will do.
        if (defined('FILENAME_OPRC_CHECKOUT_PROCESS') && $current_page_base === FILENAME_OPRC_CHECKOUT_PROCESS) {
            $this->userAction = 'PAY_NOW';
        } elseif (defined('FILENAME_CHECKOUT_ONE_CONFIRMATION') && defined('CHECKOUT_ONE_CONFIRMATION_REQUIRED') && $current_page_base === FILENAME_CHECKOUT_ONE_CONFIRMATION) {
            if (!in_array('paypalac', explode(',', str_replace(' ', '', CHECKOUT_ONE_CONFIRMATION_REQUIRED)))) {
                $this->userAction = 'PAY_NOW';
            }
        }

        // -----
        // The 'paypal' payment source for Orders v2 confirm-payment-source; the API class wraps
        // this in 'payment_source'.  The customer's name, email and billing address prefill the
        // PayPal sign-in/guest pages.
        // See https://developer.paypal.com/docs/api/orders/v2/#orders_confirm
        //
        $paypal_source = [
            'name' => [
                'given_name' => \PayPalAdvancedCheckout\Common\Helpers::truncateUtf8($order->billing['firstname'] ?? $order->customer['firstname'] ?? '', 140),
                'surname' => \PayPalAdvancedCheckout\Common\Helpers::truncateUtf8($order->billing['lastname'] ?? $order->customer['lastname'] ?? '', 140),
            ],
            'email_address' => (string)($order->customer['email_address'] ?? ''),
        ];
        if ($paypal_source['email_address'] === '') {
            unset($paypal_source['email_address']);
        }
        $billing_address = Address::get($order->billing ?? []);
        if ($billing_address['country_code'] !== '') {
            $paypal_source['address'] = $billing_address;
        }

        $this->request = [
            'paypal' => $paypal_source + [
                'experience_context' => [
                    'brand_name' => \PayPalAdvancedCheckout\Common\Helpers::truncateUtf8($brand_name, 127),
                    'shipping_preference' => $shipping_preference,
                    'landing_page' => 'NO_PREFERENCE',
                    'user_action' => $this->userAction,  //- PAY_NOW or CONTINUE
                    'return_url' => \PayPalAdvancedCheckout\Common\PluginPaths::appendQueryParams($listener_endpoint, ['op' => 'return']),
                    'cancel_url' => \PayPalAdvancedCheckout\Common\PluginPaths::appendQueryParams($listener_endpoint, ['op' => 'cancel']),
                ],
            ],
        ];

        $logger = new Logger();
        $logger->write("\ConfirmPayPalPaymentChoiceRequest::__construct(...) finished, request:\n" . Logger::logJSON($this->request));
    }

    public function get(): array
    {
        return $this->request;
    }

    public function getUserAction(): string
    {
        return $this->userAction;
    }
}
