<?php
/**
 * PayPal Advanced Checkout for Zen Cart German 1.5.7k
 * Zen Cart German Specific (zencartpro adaptations) 
 * Zen Cart German Version - www.zen-cart-pro.at
 * @copyright Copyright 2026 Numinix (www.numinix.com)
 * @copyright Copyright 2026 PayPal Advanced Checkout contributors
 * @copyright Copyright 2003-2026 Zen Cart Development Team 
 * @license https://www.zen-cart-pro.at/license/3_0.txt GNU General Public License V3.0
 * @version $Id: MainDisplay.php 2026-12-20 15:05:14Z webchills $
 */
/**
 * A class that provides the main PayPal request history table for a given order
 * in the Zen Cart admin placed with the PayPal Advanced Checkout payment module.
 */
namespace PayPalAdvancedCheckout\Admin\Formatters;

use PayPalAdvancedCheckout\Common\Helpers;
use PayPalAdvancedCheckout\Zc2Pp\Amount;

class MainDisplay
{
    /** @var string */
    protected $mainDisplay = '';
    /** @var array */
    protected $settledFunds = [
        'currency' => '',
        'value' => 0,
        'fee' => 0,
        'exchange_rate' => 0,
    ];
    /** @var string */
    protected $modals = '';
    /** @var Amount */
    protected $amount;
    /** @var string */
    protected $currencyCode;
    /** @var array */
    protected $paypalDbTxns;
    /** @var bool */
    protected $jQueryLoadRequired = false;
    /** @var array */
    protected static $txnTableFields = [
        ['name' => MODULE_PAYMENT_PAYPALAC_TXN_TYPE, 'field' => 'txn_type', 'align' => 'center'],
        ['name' => MODULE_PAYMENT_PAYPALAC_TXN_PARENT_TXN_ID, 'field' => 'txn_id', 'align' => 'center'],
        ['name' => MODULE_PAYMENT_PAYPALAC_DATE_CREATED, 'field' => 'date_added', 'align' => 'center'],
        ['name' => MODULE_PAYMENT_PAYPALAC_PAYMENT_TYPE, 'field' => 'payment_type'],
        ['name' => MODULE_PAYMENT_PAYPALAC_TXN_STATUS, 'field' => 'payment_status'],
        ['name' => MODULE_PAYMENT_PAYPALAC_NAME_EMAIL_ID, 'field' => 'payer_email'],
        ['name' => MODULE_PAYMENT_PAYPALAC_GROSS_AMOUNT, 'field' => 'mc_gross', 'align' => 'right', 'is_amount' => true],
        ['name' => MODULE_PAYMENT_PAYPALAC_PAYMENT_FEE, 'field' => 'payment_fee', 'align' => 'right', 'is_amount' => true],
    ];
    /** @var array */
    protected static $paymentTableFields = [
        ['name' => MODULE_PAYMENT_PAYPALAC_TXN_TYPE, 'field' => 'txn_type', 'align' => 'center'],
        ['name' => MODULE_PAYMENT_PAYPALAC_TXN_ID, 'field' => 'txn_id', 'align' => 'center'],
        ['name' => MODULE_PAYMENT_PAYPALAC_DATE_CREATED, 'field' => 'date_added', 'align' => 'center'],
        ['name' => MODULE_PAYMENT_PAYPALAC_TXN_STATUS, 'field' => 'payment_status'],
        ['name' => MODULE_PAYMENT_PAYPALAC_EXCHANGE_RATE, 'field' => 'exchange_rate', 'align' => 'right'],
        ['name' => MODULE_PAYMENT_PAYPALAC_GROSS_AMOUNT, 'field' => 'payment_gross', 'align' => 'right', 'is_amount' => true],
        ['name' => MODULE_PAYMENT_PAYPALAC_PAYMENT_FEE, 'field' => 'payment_fee', 'align' => 'right', 'is_amount' => true],
        ['name' => MODULE_PAYMENT_PAYPALAC_SETTLE_AMOUNT, 'field' => 'settle_amount', 'align' => 'right', 'is_amount' => true],
    ];
    public function __construct(array $paypal_db_txns)
    {
        $this->paypalDbTxns = $paypal_db_txns;

        $this->currencyCode = (string)($paypal_db_txns[0]['mc_currency'] ?? '');
        $this->amount = new Amount($this->currencyCode);

        $this->mainDisplay =
            '<style>' . file_get_contents(dirname(__DIR__, 2) . '/paypalac.admin.css') . '</style>' .
            $this->buildTxnTable() .
            $this->buildPaymentsTable();

        // -----
        // Done here instead of in the concatenation above, since the modals element is
        // created during the buildTxnTable call!
        //
        $this->mainDisplay .=
            $this->modals .
            $this->loadJQuery();
    }

    public function get(): string
    {
        return $this->mainDisplay;
    }

    protected function buildTxnTable(): string
    {
        $include_action_column = true;
        return
            "<table class=\"table ppr-table\">\n" .
            '  <caption class="lead text-center">' . MODULE_PAYMENT_PAYPALAC_TXN_TABLE_CAPTION . "</caption>\n" .
            "  <tbody>\n" .
                $this->buildTableHeader(self::$txnTableFields, $include_action_column) .
                $this->buildTxnTableData() .
            "  </tbody>\n" .
            "</table>\n";
    }

    protected function buildPaymentsTable(): string
    {
        $include_action_column = false;
        return
            "<table class=\"table ppr-table\">\n" .
            '  <caption class="lead text-center">' .
                '<span id="pt-caption">' . MODULE_PAYMENT_PAYPALAC_PAYMENTS_TABLE_CAPTION . '</span>' .
                '<small><sup>1</sup>' . MODULE_PAYMENT_PAYPALAC_PAYMENTS_TABLE_NOTE . '</sup></small>' .
            "</caption>\n" .
            "  <tbody>\n" .
                $this->buildTableHeader(self::$paymentTableFields, $include_action_column) .
                $this->buildPaymentTableData() .
            "  </tbody>\n" .
            "</table><hr>\n";
    }

    protected function buildTableHeader(array $table_fields, bool $include_action_column): string
    {
        $header =
            "<tr class=\"dataTableHeadingRow\">\n";

        foreach ($table_fields as $next_field) {
            $align_class = (isset($next_field['align'])) ? " text-{$next_field['align']}" : '';
            $header .=
                "  <th class=\"dataTableHeadingContent$align_class\">" . rtrim($next_field['name'], ':') . "</th>\n";
        }

        if ($include_action_column === true) {
            $header .=
                '  <th class="dataTableHeadingContent text-right">' . MODULE_PAYMENT_PAYPALAC_ACTION . "</th>\n";
        }

        return $header . "</tr>\n";
    }

    protected function buildTxnTableData(): string
    {
        $data = '';
        $main_txn_id = '';
        $days_to_settle = '';
        foreach ($this->paypalDbTxns as $txn_index => $next_txn) {
            $row_currency = (string)($next_txn['mc_currency'] ?? $this->currencyCode);
            $data .= "<tr class=\"dataTableRow\">\n";

            foreach (self::$txnTableFields as $next_field) {
                $field_name = $next_field['field'];
                $align_class = (isset($next_field['align'])) ? " text-{$next_field['align']}" : '';
                switch ($field_name) {
                    case 'txn_id':
                        if ($next_txn['txn_type'] === 'CREATE') {
                        $value = $this->formatTransactionIdsForDisplay($txn_index, $next_txn);
                        } else {
                            $value =
                                zen_output_string_protected((string)($next_txn['parent_txn_id'] ?? '')) .
                                '<br>' .
                                zen_output_string_protected((string)($next_txn['txn_id'] ?? ''));
                        }
                        break;

                    case 'payer_email':
                        $value = $this->formatPayerDetails($next_txn);
                        break;

                    default:
                        $raw_value = $next_txn[$field_name] ?? null;
                        if ($raw_value === null || $raw_value === '') {
                            $value = '&mdash;';
                        } elseif (!empty($next_field['is_amount'])) {
                            $value = $this->amount->getValueFromString((string)$raw_value) . ' ' . zen_output_string_protected($row_currency);
                        } else {
                            $value = zen_output_string_protected((string)$raw_value);
                        }
                        break;
                }

                $data .= "  <td class=\"dataTableContent$align_class\">$value</td>\n";
            }

            $action_buttons = '';
            $modals = '';
            switch ($next_txn['txn_type']) {
                case 'CREATE':
                    $action_buttons = $this->createActionButton('details', MODULE_PAYMENT_PAYPALAC_ACTION_DETAILS, 'primary');
                    $days_to_settle = '';
                    if ($next_txn['expiration_time'] !== null) {
                        $days_to_settle = Helpers::getDaysTo($next_txn['expiration_time']);
                    }
                    $modals = $this->createDetailsModal($next_txn, $days_to_settle);
                    $main_txn_id = $next_txn['txn_id'];
                    break;

                case 'AUTHORIZE':
                    [$action_buttons, $modals] = $this->createAuthButtonsAndModals($txn_index, $main_txn_id, $days_to_settle);
                    break;

                case 'CAPTURE':
                    [$action_buttons, $modals] = $this->createCaptureButtonsAndModals($txn_index);
                    break;

                case 'REFUND':
                    $action_buttons = '';
                    $modals = '';
                    break;

                default:
                    break;
            }

            $this->modals .= $modals;

            $data .=
                '  <td class="dataTableContent text-right">' . (($action_buttons === '') ? '&mdash;' : $action_buttons) . "</td>\n";
                "</tr>\n";
        }

        return $data;
    }

    protected function formatTransactionIdsForDisplay(int $txn_index, array $txn): string
    {
        $memo = json_decode($txn['memo'] ?? '', true);
        if (!is_array($memo)) {
            $memo = [];
        }

        $paypal_ids = $this->getPayPalIds($txn, $memo, $txn_index);
        return
            MODULE_PAYMENT_PAYPALAC_TXN_PAYPAL_ORDER_ID . ' ' . $paypal_ids['paypal_order_id'] .
            '<br>' .
            MODULE_PAYMENT_PAYPALAC_TXN_PAYMENT_ID . ' ' . $paypal_ids['paypal_payment_id'];
    }

    protected function getPayPalIds(array $txn, array $memo = [], ?int $txn_index = null): array
    {
        $paypal_order_id = $memo['paypal_order_id'] ?? '';
        $paypal_payment_id = $memo['paypal_payment_id'] ?? '';

        if ($paypal_order_id === '' || $paypal_payment_id === '') {
            [$derived_order_id, $derived_payment_id] = $this->derivePayPalIdsFromTxnLinks($txn_index ?? $this->findTxnIndex($txn));
            $paypal_order_id = ($paypal_order_id === '') ? $derived_order_id : $paypal_order_id;
            $paypal_payment_id = ($paypal_payment_id === '') ? $derived_payment_id : $paypal_payment_id;
        }

        return [
            'paypal_order_id' => ($paypal_order_id === '') ? 'n/a' : $paypal_order_id,
            'paypal_payment_id' => ($paypal_payment_id === '') ? 'n/a' : $paypal_payment_id,
        ];
    }

    protected function derivePayPalIdsFromTxnLinks(?int $txn_index): array
    {
        if ($txn_index === null || !isset($this->paypalDbTxns[$txn_index])) {
            return ['', ''];
        }

        $transaction = $this->paypalDbTxns[$txn_index];
        $paypal_payment_id = (string)($transaction['txn_id'] ?? '');
        $search_parent_id = (string)($transaction['parent_txn_id'] ?? '');
        $paypal_order_id = '';

        if (($transaction['txn_type'] ?? '') === 'CREATE') {
            $paypal_order_id = $paypal_payment_id;
            $paypal_payment_id = '';
            foreach ($this->paypalDbTxns as $next_txn) {
                if (!empty($next_txn['parent_txn_id']) && $next_txn['parent_txn_id'] === $paypal_order_id) {
                    $paypal_payment_id = (string)$next_txn['txn_id'];
                    break;
                }
            }
        } else {
            // stop on a parent_txn_id loop (e.g. a row whose parent is itself, as left by a
            // forged IPN); otherwise the admin order page hangs until the time limit
            $visited_txn_ids = [];
            while ($search_parent_id !== '' && !isset($visited_txn_ids[$search_parent_id])) {
                $visited_txn_ids[$search_parent_id] = true;
                $parent_txn = $this->findTxnByTxnId($search_parent_id);
                if ($parent_txn === null) {
                    break;
                }

                if (($parent_txn['txn_type'] ?? '') === 'CREATE') {
                    $paypal_order_id = (string)$parent_txn['txn_id'];
                    break;
                }

                $search_parent_id = (string)($parent_txn['parent_txn_id'] ?? '');
            }

            if ($paypal_order_id === '' && !empty($transaction['parent_txn_id'])) {
                $paypal_order_id = (string)$transaction['parent_txn_id'];
            }
        }

        return [$paypal_order_id, $paypal_payment_id];
    }

    protected function findTxnByTxnId(string $txn_id): ?array
    {
        foreach ($this->paypalDbTxns as $next_txn) {
            if (($next_txn['txn_id'] ?? '') === $txn_id) {
                return $next_txn;
            }
        }

        return null;
    }

    protected function findTxnIndex(array $txn): ?int
    {
        foreach ($this->paypalDbTxns as $index => $next_txn) {
            if (($next_txn['txn_type'] ?? '') === ($txn['txn_type'] ?? '') && ($next_txn['txn_id'] ?? '') === ($txn['txn_id'] ?? '')) {
                return $index;
            }
        }

        return null;
    }

    protected function createActionButton(string $modal_name, string $button_name, string $button_color): string
    {
        return '<button type="button" class="btn btn-' . $button_color . ' btn-sm" data-toggle="modal" data-target="#' . $modal_name . 'Modal">' . $button_name . '</button>';
    }

    protected function createDetailsModal(array $create_fields, string $days_to_settle): string
    {
        // -----
        // The 'memo' field of the PayPal table contains JSON-encoded "interesting bits" from the order's creation.
        //
        $memo = json_decode($create_fields['memo'] ?? '', true);
        if (!is_array($memo)) {
            $memo = [];
        }

        $amount_mismatch_panel = '';
        $card_info = [];
        if ($memo !== []) {
            // -----
            // If the amount_mismatch array isn't empty, there was a discrepancy between
            // the order's total calculation by the payment-module and that calculated
            // by the base Zen Cart handling.
            //
            if (!empty($memo['amount_mismatch'])) {
                $amount_mismatch_panel = $this->createAmountMismatchPanel($memo['amount_mismatch']);
            }

            // -----
            // Grab the 'card_info' element, if present, for the credit-card payment display.
            //
            if (!empty($memo['card_info'])) {
                $card_info = $memo['card_info'];
            }
        }

        $modal_body =
            '<div class="row">' .
                $amount_mismatch_panel . '
                <div class="col-md-6 ppr-pr-0">
                    <h5>' . MODULE_PAYMENT_PAYPALAC_BUYER_INFO . '</h5>
                    <div class="form-horizontal">' .
                        $this->createStaticFormGroup(3, MODULE_PAYMENT_PAYPALAC_PAYER_NAME, $create_fields['first_name'] . ' ' . $create_fields['last_name']);

        if ($create_fields['payment_type'] === 'paypal') {
            $modal_body .=
                $this->createStaticFormGroup(3, MODULE_PAYMENT_PAYPALAC_PAYER_ID, $create_fields['payer_id']) .
                $this->createStaticFormGroup(3, MODULE_PAYMENT_PAYPALAC_PAYER_EMAIL, $create_fields['payer_email']) .
                $this->createStaticFormGroup(3, MODULE_PAYMENT_PAYPALAC_PAYER_STATUS, $create_fields['payer_status']);
        } elseif (count($card_info) !== 0) {
            $modal_body .=
                $this->createStaticFormGroup(3, MODULE_PAYMENT_PAYPALAC_CC_TYPE, $card_info['brand'] ?? '') .
                $this->createStaticFormGroup(3, MODULE_PAYMENT_PAYPALAC_CC_NUMBER, $card_info['last_digits'] ?? '') .
                $this->createStaticFormGroup(3, MODULE_PAYMENT_PAYPALAC_CC_EXPIRES, $card_info['expiry'] ?? '');
        }

        if (!empty($create_fields['address_name'])) {
            $address_elements = [
                'address_name' => MODULE_PAYMENT_PAYPALAC_ADDRESS_NAME,
                'address_street' => MODULE_PAYMENT_PAYPALAC_ADDRESS_STREET,
                'address_city' => MODULE_PAYMENT_PAYPALAC_ADDRESS_CITY,
                'address_state' => MODULE_PAYMENT_PAYPALAC_ADDRESS_STATE,
                'address_zip' => MODULE_PAYMENT_PAYPALAC_ADDRESS_ZIP,
                'address_country' => MODULE_PAYMENT_PAYPALAC_ADDRESS_COUNTRY,
            ];
            foreach ($address_elements as $field_name => $label) {
                $value = $create_fields[$field_name];
                $modal_body .= $this->createStaticFormGroup(3, $label, $value);
            }
        }

        $modal_body .=
                    '</div>
                </div>
                <div class="col-md-6 ppr-pr-0">
                    <h5>' . MODULE_PAYMENT_PAYPALAC_SELLER_INFO . '</h5>
                    <div class="form-horizontal">';

        $seller_elements = [
            'invoice' => MODULE_PAYMENT_PAYPALAC_INVOICE_NUMBER,
            'business' => MODULE_PAYMENT_PAYPALAC_MERCHANT_NAME,
            'receiver_email' => MODULE_PAYMENT_PAYPALAC_MERCHANT_EMAIL,
            'receiver_id' => MODULE_PAYMENT_PAYPALAC_MERCHANT_ID,
        ];
        $paypal_ids = $this->getPayPalIds($create_fields, $memo);
        $modal_body .=
            $this->createStaticFormGroup(3, MODULE_PAYMENT_PAYPALAC_TXN_PAYPAL_ORDER_ID, $paypal_ids['paypal_order_id']) .
            $this->createStaticFormGroup(3, MODULE_PAYMENT_PAYPALAC_TXN_PAYMENT_ID, $paypal_ids['paypal_payment_id']);
        foreach ($seller_elements as $field_name => $label) {
            if (!empty($create_fields[$field_name])) {
                $modal_body .= $this->createStaticFormGroup(3, $label, $create_fields[$field_name]);
            }
        }

        if (!empty($memo['seller_protection'])) {
            $modal_body .= $this->createStaticFormGroup(3, MODULE_PAYMENT_PAYPALAC_SELLER_PROTECTION, $memo['seller_protection']['status']);
        }

        // -----
        // Card details PayPal returned with the payment: the processor's AVS/CVV/response
        // codes and the 3D Secure outcome.  See
        // https://developer.paypal.com/docs/api/orders/v2/#definition-processor_response and
        // https://developer.paypal.com/docs/api/orders/v2/#definition-authentication_response
        //
        $processor = $memo['processor_response'] ?? [];
        if (!empty($processor)) {
            $codes = sprintf(MODULE_PAYMENT_PAYPALAC_AVS_CODE, $processor['avs_code']) . ', ' . sprintf(MODULE_PAYMENT_PAYPALAC_RESPONSE_CODE, $processor['response_code']);
            if (isset($processor['cvv_code'])) {
                $codes .= ', ' . sprintf(MODULE_PAYMENT_PAYPALAC_CVV_CODE, $processor['cvv_code']);
            }
            $modal_body .= $this->createStaticFormGroup(3, MODULE_PAYMENT_PAYPALAC_PROCESSOR_RESPONSE, $codes);
        }

        $authentication = $memo['authentication_result'] ?? [];
        $authentication_parts = [];
        $authentication_fields = [
            [MODULE_PAYMENT_PAYPALAC_LIABILITY, $authentication['liability_shift'] ?? null],
            [MODULE_PAYMENT_PAYPALAC_AUTH_STATUS, $authentication['three_d_secure']['authentication_status'] ?? null],
            [MODULE_PAYMENT_PAYPALAC_ENROLL_STATUS, $authentication['three_d_secure']['enrollment_status'] ?? null],
        ];
        foreach ($authentication_fields as [$format, $value]) {
            if ($value !== null) {
                $authentication_parts[] = sprintf($format, $value);
            }
        }
        if (!empty($authentication_parts)) {
            $modal_body .= $this->createStaticFormGroup(3, MODULE_PAYMENT_PAYPALAC_AUTH_RESULT, implode(', ', $authentication_parts));
        }

        $gross = $this->amount->getValueFromString($create_fields['mc_gross']) . ' ' . $create_fields['mc_currency'];
        $modal_body .= $this->createStaticFormGroup(3, MODULE_PAYMENT_PAYPALAC_GROSS_AMOUNT, $gross);
        if ($days_to_settle !== '') {
            $modal_body .= $this->createStaticFormGroup(3, MODULE_PAYMENT_PAYPALAC_DAYSTOSETTLE, $days_to_settle);
        }

        $modal_body .=
                    '</div>
                </div>
            </div>';

        $modal_title_type = ($create_fields['payment_type'] === 'paypal') ? MODULE_PAYMENT_PAYPALAC_DETAILS_TYPE_PAYPAL : MODULE_PAYMENT_PAYPALAC_DETAILS_TYPE_CARD;
        return $this->createModal('details', sprintf(MODULE_PAYMENT_PAYPALAC_DETAILS_TITLE, $modal_title_type), $modal_body, 'lg');
    }
    protected function createAmountMismatchPanel(array $amount_mismatch): string
    {
        $order_amount = $amount_mismatch['value'] . ' ' . $amount_mismatch['currency_code'];
        $panel =
            '<div class="panel-group">
                <div class="panel panel-warning">
                    <div class="panel-heading">
                        <h4 class="panel-title text-center">
                            <a data-toggle="collapse" href="#details-mismatch">' . sprintf(MODULE_PAYMENT_PAYPALAC_AMOUNT_MISMATCH, $order_amount) . '</a>
                        </h4>
                    </div>
                    <div id="details-mismatch" class="panel-collapse collapse">
                        <div class="panel-body">';

        // -----
        // One row per breakdown element (item_total, shipping, tax_total, ...), then the sum of
        // those elements, which is what didn't match the order's amount.
        //
        $breakdown_sum = 0;
        $rows = '';
        foreach ($amount_mismatch['breakdown'] as $element => $element_value) {
            $breakdown_sum += $element_value['value'];
            $rows .=
                '<div class="row">' .
                    '<div class="col-md-6 text-right">' . $element . ':</div>' .
                    '<div class="col-md-2 text-right">' . $element_value['value'] . ' ' . $element_value['currency_code'] . '</div>' .
                '</div>';
        }
        $rows .=
            '<div class="row">' .
                '<div class="col-md-6 text-right"><b>' . MODULE_PAYMENT_PAYPALAC_CALCULATED_AMOUNT . '</b></div>' .
                '<div class="col-md-2 text-right">' . $this->amount->getValueFromFloat($breakdown_sum) . ' ' . $amount_mismatch['currency_code'] . '</div>' .
            '</div>';

        return $panel . $rows . '</div></div></div></div>';
    }

    /**
     * Re-authorize, void and capture buttons (with their modals) for an authorization.
     * They're offered only for the order's original authorization (the one whose parent is
     * the order's main transaction), only while it isn't voided, and only within PayPal's
     * 29-day authorization period plus a day's grace.
     * See https://developer.paypal.com/docs/checkout/standard/customize/authorization/
     */
    protected function createAuthButtonsAndModals(int $auth_index, string $main_txn_id, string $days_to_settle): array
    {
        $authorization = $this->paypalDbTxns[$auth_index];
        $actionable = $days_to_settle <= 30
            && $authorization['parent_txn_id'] === $main_txn_id
            && $authorization['payment_status'] !== 'VOIDED';
        if (!$actionable) {
            return ['', ''];
        }

        $buttons = [
            $this->createActionButton("reauth-$auth_index", MODULE_PAYMENT_PAYPALAC_ACTION_REAUTH, 'primary'),
            $this->createActionButton("void-$auth_index", MODULE_PAYMENT_PAYPALAC_ACTION_VOID, 'danger'),
            $this->createActionButton("capture-$auth_index", MODULE_PAYMENT_PAYPALAC_ACTION_CAPTURE, 'warning'),
        ];
        $modals = $this->createReauthModal($auth_index, (string)$days_to_settle)
            . $this->createVoidModal($auth_index)
            . $this->createCaptureModal($auth_index);

        return [implode(' ', $buttons), $modals];
    }

    protected function createReauthModal(int $auth_index, string $days_to_settle): string
    {
        // -----
        // The original authorization is the one being re-authorized; any earlier
        // re-authorizations are recorded with it as their parent. The most recent
        // of those (or the original itself) sets the honor-period clock.
        //
        $first_authorization = $this->paypalDbTxns[$auth_index];
        $last_authorization = $first_authorization;
        foreach ($this->paypalDbTxns as $next_txn) {
            if ($next_txn['txn_type'] !== 'AUTHORIZE' || $next_txn['parent_txn_id'] !== $first_authorization['txn_id']) {
                continue;
            }
            if (strtotime((string)$next_txn['date_added']) >= strtotime((string)$last_authorization['date_added'])) {
                $last_authorization = $next_txn;
            }
        }

        $original_auth_value = $this->amount->getValueFromString((string)$first_authorization['mc_gross']);
        $amount_authorized = $this->amount->getValueFromString((string)$last_authorization['mc_gross']);

        // -----
        // PayPal allows a re-authorization of up to 115% of the original amount;
        // for USD the increase is also limited to 75.00.
        //
        $maximum = (float)$original_auth_value * 1.15;
        if ($this->currencyCode === 'USD') {
            $maximum = min($maximum, (float)$original_auth_value + 75);
        }
        $maximum_auth_value = $this->amount->getValueFromFloat(floor($maximum * 100) / 100);

        $min_and_step = ($this->amount->getCurrencyDecimals() === 0) ? '1' : '.01';
        $amount_input_params = 'type="number" min="' . $min_and_step . '" max="' . $maximum_auth_value . '" step="' . $min_and_step . '"';
        $amount_help_text = sprintf(MODULE_PAYMENT_PAYPALAC_AMOUNT_RANGE, $this->currencyCode, $maximum_auth_value);

        $days_since_last_auth = Helpers::getDaysFrom($last_authorization['date_added']);

        $submit_button_id = "ppr-reauth-submit-$auth_index";

        $modal_body =
            zen_draw_form("auth-form-$auth_index", FILENAME_ORDERS, zen_get_all_get_params(['action']) . '&action=doAuth', 'post', 'class="form-horizontal"') .
                zen_draw_hidden_field('doAuthOid', $first_authorization['order_id']) .
                zen_draw_hidden_field('auth_txn_id', $this->paypalDbTxns[$auth_index]['txn_id']) .
                '<p>' . MODULE_PAYMENT_PAYPALAC_REAUTH_INSTRUCTIONS . '</p>' .
                '<p><b>' . MODULE_PAYMENT_PAYPALAC_NOTES . '</b></p>' .
                '<ol>
                    <li>' . MODULE_PAYMENT_PAYPALAC_REAUTH_NOTE1 . '</li>
                    <li>' . MODULE_PAYMENT_PAYPALAC_REAUTH_NOTE2 . '</li>
                    <li>' . MODULE_PAYMENT_PAYPALAC_REAUTH_NOTE3 . '</li>
                    <li>' . sprintf(MODULE_PAYMENT_PAYPALAC_REAUTH_NOTE4, $maximum_auth_value . ' ' . $this->currencyCode) . '</li>
                </ol>' .
                $this->createStaticFormGroup(6, MODULE_PAYMENT_PAYPALAC_REAUTH_ORIGINAL, $original_auth_value . ' ' . $this->currencyCode) .
                $this->createStaticFormGroup(6, MODULE_PAYMENT_PAYPALAC_REAUTH_NEW_AMOUNT, $amount_authorized . ' ' . $this->currencyCode) .
                $this->createStaticFormGroup(6, MODULE_PAYMENT_PAYPALAC_DAYSTOSETTLE, $days_to_settle) .
                $this->createStaticFormGroup(6, MODULE_PAYMENT_PAYPALAC_REAUTH_DAYS_FROM_LAST, $days_since_last_auth);

        if ($days_since_last_auth > 3) {
            $modal_body .=
                $this->createModalInput(6, MODULE_PAYMENT_PAYPALAC_AMOUNT, $amount_authorized, "auth-amt-$auth_index", 'ppr-amount', $amount_input_params, $amount_help_text) .
                $this->createModalButtons("ppr-reauth-submit-$auth_index", MODULE_PAYMENT_PAYPALAC_ACTION_REAUTH, MODULE_PAYMENT_PAYPALAC_CONFIRM);
        } else {
            $modal_body .=
                '<div class="form-group">' .
                    '<p class="col-sm-12 text-center form-control-static text-warning">' .
                        '<b>' . MODULE_PAYMENT_PAYPALAC_REAUTH_NOT_POSSIBLE . '</b>' .
                    '</p>' .
                '</div>';
        }
        $modal_body .=
            '</form>';

        return $this->createModal("reauth-$auth_index", MODULE_PAYMENT_PAYPALAC_REAUTH_TITLE, $modal_body);
    }
    /**
     * Capture modal for an authorization.  The amount still available is the latest
     * authorized amount (a re-authorization may have changed it) less the captures already
     * taken against this authorization.
     */
    protected function createCaptureModal(int $auth_index): string
    {
        $authorization = $this->paypalDbTxns[$auth_index];
        $auth_txn_id = $authorization['txn_id'];
        $first_amount = $authorization['mc_gross'];

        $current_amount = $first_amount;
        $captured = 0;
        foreach ($this->paypalDbTxns as $txn) {
            if ($txn['txn_type'] === 'AUTHORIZE' && $txn['mc_gross'] !== $first_amount) {
                $current_amount = $txn['mc_gross'];
            } elseif ($txn['txn_type'] === 'CAPTURE' && $txn['parent_txn_id'] === $auth_txn_id) {
                $captured += $txn['payment_gross'];
            }
        }
        $first_amount = $this->amount->getValueFromString($first_amount);
        $current_amount = $this->amount->getValueFromString($current_amount);
        $uncaptured = $current_amount - $captured;
        $uncaptured_display = $this->amount->getValueFromFloat((float)$uncaptured);
        $currency = ' ' . $this->currencyCode;

        $modal_body =
            zen_draw_form("capt-form-$auth_index", FILENAME_ORDERS, zen_get_all_get_params(['action']) . '&action=doCapture', 'post', 'class="form-horizontal"') .
            zen_draw_hidden_field('doCaptOid', $authorization['order_id']) .
            zen_draw_hidden_field('auth_txn_id', $auth_txn_id) .
            '<p>' . MODULE_PAYMENT_PAYPALAC_CAPTURE_INSTRUCTIONS . '</p>' .
            $this->createStaticFormGroup(4, MODULE_PAYMENT_PAYPALAC_REAUTH_ORIGINAL, $first_amount . $currency) .
            $this->createStaticFormGroup(4, MODULE_PAYMENT_PAYPALAC_REAUTH_NEW_AMOUNT, $current_amount . $currency) .
            $this->createStaticFormGroup(4, MODULE_PAYMENT_PAYPALAC_CAPTURED_SO_FAR, $this->amount->getValueFromFloat((float)$captured) . $currency) .
            $this->createStaticFormGroup(4, MODULE_PAYMENT_PAYPALAC_REMAINING_TO_CAPTURE, $uncaptured_display . $currency);

        if ($uncaptured <= 0) {
            $modal_body .= $this->createModalNotice(MODULE_PAYMENT_PAYPALAC_CAPTURE_NO_REMAINING);
        } else {
            $modal_body .=
                $this->createModalInput(4, MODULE_PAYMENT_PAYPALAC_AMOUNT, $uncaptured_display, "capt-amt-$auth_index", 'ppr-amount', $this->amountInputParams($uncaptured_display), sprintf(MODULE_PAYMENT_PAYPALAC_AMOUNT_RANGE, $this->currencyCode, $uncaptured_display)) .
                $this->createModalCheckbox(4, MODULE_PAYMENT_PAYPALAC_CAPTURE_REMAINING, 'ppr-capt-remaining') .
                $this->createModalTextArea(4, MODULE_PAYMENT_PAYPALAC_CUSTOMER_NOTE, MODULE_PAYMENT_PAYPALAC_CAPTURE_DEFAULT_MESSAGE, "capt-note-$auth_index", 'ppr-capt-note') .
                $this->createModalCheckbox(4, MODULE_PAYMENT_PAYPALAC_CAPTURE_FINAL_TEXT, 'ppr-capt-final') .
                $this->createModalButtons("ppr-capt-submit-$auth_index", MODULE_PAYMENT_PAYPALAC_ACTION_CAPTURE, MODULE_PAYMENT_PAYPALAC_CONFIRM);
        }
        $modal_body .= '</form>';

        return $this->createModal("capture-$auth_index", MODULE_PAYMENT_PAYPALAC_CAPTURE_TITLE, $modal_body);
    }

    /**
     * Attributes for a currency amount input: whole units for zero-decimal currencies
     * (e.g. JPY), cents otherwise, capped at $maximum.
     */
    protected function amountInputParams(string $maximum): string
    {
        $step = ($this->amount->getCurrencyDecimals() === 0) ? '1' : '.01';
        return "type=\"number\" min=\"$step\" max=\"$maximum\" step=\"$step\"";
    }

    /**
     * A centred warning line inside a modal's form, used when the action isn't available.
     */
    protected function createModalNotice(string $message): string
    {
        return
            '<div class="form-group">' .
                '<p class="col-sm-12 text-center form-control-static text-warning"><b>' . $message . '</b></p>' .
            '</div>';
    }
    protected function createVoidModal(int $auth_index): string
    {
        $auth_db_txn = $this->paypalDbTxns[$auth_index];

        $modal_body =
            zen_draw_form("void-form-$auth_index", FILENAME_ORDERS, zen_get_all_get_params(['action']) . '&action=doVoid', 'post', 'class="form-horizontal"') .
                zen_draw_hidden_field('doVoidOid', $auth_db_txn['order_id']) .
                $this->createStaticFormGroup(4, MODULE_PAYMENT_PAYPALAC_VOID_AUTH_ID, $auth_db_txn['txn_id']) .
                $this->createStaticFormGroup(4, MODULE_PAYMENT_PAYPALAC_AMOUNT, $this->amount->getValueFromString($auth_db_txn['mc_gross']) . ' ' . $this->currencyCode) .
                '<p>' . MODULE_PAYMENT_PAYPALAC_VOID_INSTRUCTIONS . '</p>' .
                $this->createModalInput(4, MODULE_PAYMENT_PAYPALAC_VOID_AUTH_ID, '', "void-id-$auth_index", 'ppr-void-id', 'type="text" pattern="[A-Za-z0-9]{17}" required') .
                $this->createModalTextArea(4, MODULE_PAYMENT_PAYPALAC_CUSTOMER_NOTE, MODULE_PAYMENT_PAYPALAC_VOID_DEFAULT_MESSAGE, "void-note-$auth_index", 'ppr-void-note') .
                $this->createModalButtons("ppr-void-submit-$auth_index", MODULE_PAYMENT_PAYPALAC_ACTION_VOID, MODULE_PAYMENT_PAYPALAC_CONFIRM) .
            '</form>';
        return $this->createModal("void-$auth_index", MODULE_PAYMENT_PAYPALAC_VOID_TITLE, $modal_body);
    }

    /**
     * What's left to refund on a capture: its amount less the refunds recorded against it.
     */
    protected function getRefundableAmount(array $capture): float
    {
        $refunded = 0;
        foreach ($this->paypalDbTxns as $txn) {
            if ($txn['txn_type'] === 'REFUND' && $txn['parent_txn_id'] === $capture['txn_id']) {
                $refunded += $txn['payment_gross'];
            }
        }
        return (float)($this->amount->getValueFromString($capture['mc_gross']) - $refunded);
    }

    /**
     * Refund button and modal for a capture, offered until it's fully refunded.
     */
    protected function createCaptureButtonsAndModals(int $capture_index): array
    {
        $refundable = $this->getRefundableAmount($this->paypalDbTxns[$capture_index]);
        if ($refundable <= 0) {
            return ['', ''];
        }
        return [
            $this->createActionButton("refund-$capture_index", MODULE_PAYMENT_PAYPALAC_ACTION_REFUND, 'warning'),
            $this->createRefundModal($capture_index, $this->amount->getValueFromFloat($refundable)),
        ];
    }
    protected function createRefundModal(int $capture_index, string $maximum_refund_value): string
    {
        $capture = $this->paypalDbTxns[$capture_index];
        $refundable = $this->amount->getValueFromFloat($this->getRefundableAmount($capture));
        $currency = ' ' . $this->currencyCode;

        $modal_body =
            zen_draw_form("refund-form-$capture_index", FILENAME_ORDERS, zen_get_all_get_params(['action']) . '&action=doRefund', 'post', 'class="form-horizontal"') .
            zen_draw_hidden_field('doRefundOid', $capture['order_id']) .
            zen_draw_hidden_field('capture_txn_id', $capture['txn_id']) .
            $this->createStaticFormGroup(4, MODULE_PAYMENT_PAYPALAC_REFUND_CAPTURE_ID, $capture['txn_id']) .
            $this->createStaticFormGroup(4, MODULE_PAYMENT_PAYPALAC_AMOUNT, $this->amount->getValueFromString($capture['mc_gross']) . $currency) .
            $this->createStaticFormGroup(4, MODULE_PAYMENT_PAYPALAC_REMAINING_TO_REFUND, $refundable . $currency) .
            '<p>' . MODULE_PAYMENT_PAYPALAC_REFUND_INSTRUCTIONS . '</p>' .
            '<ol><li>' . implode('</li><li>', [MODULE_PAYMENT_PAYPALAC_REFUND_NOTE1, MODULE_PAYMENT_PAYPALAC_REFUND_NOTE2, MODULE_PAYMENT_PAYPALAC_REFUND_NOTE3]) . '</li></ol>' .
            $this->createModalInput(4, MODULE_PAYMENT_PAYPALAC_REFUND_AMOUNT, $refundable, "refund-amt-$capture_index", 'ppr-amount', $this->amountInputParams($refundable), sprintf(MODULE_PAYMENT_PAYPALAC_AMOUNT_RANGE, $this->currencyCode, $refundable)) .
            $this->createModalCheckbox(4, MODULE_PAYMENT_PAYPALAC_REFUND_FULL, 'ppr-refund-full') .
            $this->createModalTextArea(4, MODULE_PAYMENT_PAYPALAC_CUSTOMER_NOTE, MODULE_PAYMENT_PAYPALAC_REFUND_DEFAULT_MESSAGE, "refund-note-$capture_index", 'ppr-refund-note') .
            $this->createModalButtons("ppr-refund-submit-$capture_index", MODULE_PAYMENT_PAYPALAC_ACTION_REFUND, MODULE_PAYMENT_PAYPALAC_CONFIRM) .
            '</form>';

        return $this->createModal("refund-$capture_index", MODULE_PAYMENT_PAYPALAC_REFUND_TITLE, $modal_body);
    }

    protected function createStaticFormGroup(int $label_width, string $label_text, ?string $value_text): string
    {
        $value_width = 12 - $label_width;
        return
            '<div class="form-group">
                <label class="control-label col-sm-' . $label_width . '  ppr-pr-0">' . $label_text . '</label>
                <div class="col-sm-' . $value_width . '">
                    <p class="form-control-static">' . zen_output_string_protected((string)($value_text ?? '')) . '</p>
                </div>
            </div>';
    }

    protected function createModalInput(int $label_width, string $label_text, string $value, string $input_id, string $input_name, string $input_params, string $help_text = ''): string
    {
        $value_width = 12 - $label_width;
        $help_id = $input_id . '-help';
        $help = ($help_text === '') ? '' : '<span id="' . $help_id . '" class="help-block">' . $help_text . '</span>';
        $described_by = ($help_text === '') ? '' : ' aria-describedby="' . $help_id . '"';
        return
            '<div class="form-group">
                <label class="control-label col-sm-' . $label_width . ' ppr-pr-0" for="' . $input_id . '">' . $label_text . '</label>
                <div class="col-sm-' . $value_width . '">
                    <input id="' . $input_id . '" name="' . $input_name . '" class="form-control" value="' . zen_output_string_protected($value) . '" ' . $input_params . $described_by . '>' .
                    $help . '
                </div>
            </div>';
    }

    protected function createModalCheckbox(int $label_width, string $label_text, string $input_name): string
    {
        $value_width = 12 - $label_width;
        return
            '<div class="form-group">
                <div class="col-sm-offset-' . $label_width . ' col-sm-' . $value_width . '">
                    <div class="checkbox">
                        <label><input type="checkbox" name="' . $input_name . '" value="on"> ' . $label_text . '</label>
                    </div>
                </div>
            </div>';
    }

    protected function createModalTextArea(int $label_width, string $label_text, string $default_text, string $textarea_id, string $textarea_name): string
    {
        $value_width = 12 - $label_width;
        return
            '<div class="form-group">
                <label class="control-label col-sm-' . $label_width . ' ppr-pr-0" for="' . $textarea_id . '">' . $label_text . '</label>
                <div class="col-sm-' . $value_width . '">
                    <textarea id="' . $textarea_id . '" name="' . $textarea_name . '" class="form-control" rows="3" maxlength="255">' . zen_output_string_protected($default_text) . '</textarea>
                </div>
            </div>';
    }

    /**
     * A Bootstrap 3 modal (the Zen Cart admin's framework); $size is '' or 'lg'/'sm'.
     */
    protected function createModal(string $modal_name, string $title, string $body, string $size = ''): string
    {
        $size_class = ($size === '') ? '' : " modal-$size";
        $modal_id = $modal_name . 'Modal';
        return
            '<div class="modal fade" id="' . $modal_id . '" tabindex="-1" role="dialog" aria-labelledby="' . $modal_id . 'Label">
                <div class="modal-dialog' . $size_class . '" role="document">
                    <div class="modal-content">
                        <div class="modal-header">
                            <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                            <h4 class="modal-title" id="' . $modal_id . 'Label">' . $title . '</h4>
                        </div>
                        <div class="modal-body">' . $body . '</div>
                    </div>
                </div>
            </div>';
    }

    /**
     * Payer column of the transactions table: name, email and PayPal payer id,
     * each on its own line and only when present.
     */
    protected function formatPayerDetails(array $txn): string
    {
        $parts = [];
        $name = trim(($txn['first_name'] ?? '') . ' ' . ($txn['last_name'] ?? ''));
        foreach ([$name, (string)($txn['payer_email'] ?? ''), (string)($txn['payer_id'] ?? '')] as $part) {
            if ($part !== '') {
                $parts[] = zen_output_string_protected($part);
            }
        }
        return ($parts === []) ? '&mdash;' : implode('<br>', $parts);
    }

    /**
     * Two-step submit: the first button reveals the (initially collapsed) submit
     * button, which is disabled once clicked so the form cannot post twice.
     */
    protected function createModalButtons(string $submit_button_id, string $toggle_button_name, string $submit_button_name): string
    {
        if (function_exists('zen_define_default')) {
            \zen_define_default('TEXT_PLEASE_WAIT', 'Please wait ...');
        } elseif (!defined('TEXT_PLEASE_WAIT')) {
            define('TEXT_PLEASE_WAIT', 'Please wait ...');
        }
        return
            '<div class="btn-group btn-group-justified ppr-button-row">
                <div class="btn-group">
                    <button type="button" class="btn btn-info" data-toggle="collapse" data-target="#' . $submit_button_id . '">' . $toggle_button_name . '</button>
                </div>
                <div class="btn-group">
                    <button type="submit" class="btn btn-danger collapse" id="' . $submit_button_id . '" data-original-text="' . $submit_button_name . '">' . $submit_button_name . '</button>
                    <script>
                    (function() {
                        var btn = document.getElementById("' . $submit_button_id . '");
                        btn.addEventListener("click", function(event) {
                            setTimeout(function() {
                                if (event.target.form.checkValidity()) {
                                    event.target.disabled = true;
                                    event.target.innerHTML = "' . TEXT_PLEASE_WAIT . '";
                                }
                            }, 0);
                        });
                        var modal = btn.closest(".modal");
                        if (modal) {
                            $(modal).on("show.bs.modal", function() {
                                btn.disabled = false;
                                btn.innerHTML = btn.getAttribute("data-original-text");
                                btn.classList.remove("in");
                                btn.setAttribute("aria-expanded", "false");
                            });
                        }
                    })();
                    </script>
                </div>
            </div>';
    }

    /**
     * Rows for the "settled payments" table: every CAPTURE (money in) and
     * REFUND (money out, shown and totalled as negative values), followed by
     * a totals row.
     */
    protected function buildPaymentTableData(): string
    {
        $data = '';
        $column_count = count(self::$paymentTableFields);
        $paypal_gross_total = 0.0;
        $paypal_fees_total = 0.0;
        $settled_total = 0.0;
        $mc_currency = $this->currencyCode;
        $settle_currency = $this->currencyCode;
        $payment_count = 0;

        foreach ($this->paypalDbTxns as $next_txn) {
            $txn_type = $next_txn['txn_type'] ?? '';
            if ($txn_type !== 'CAPTURE' && $txn_type !== 'REFUND') {
                continue;
            }
            $payment_count++;

            $sign = ($txn_type === 'REFUND') ? -1 : 1;
            $gross = $sign * abs((float)($next_txn['payment_gross'] ?? $next_txn['mc_gross'] ?? 0));
            $fee = $sign * abs((float)($next_txn['payment_fee'] ?? 0));
            $settled = $sign * abs((float)($next_txn['settle_amount'] ?? 0));
            $paypal_gross_total += $gross;
            $paypal_fees_total += $fee;
            $settled_total += $settled;

            $mc_currency = (string)($next_txn['mc_currency'] ?? $mc_currency);
            if (!empty($next_txn['settle_currency'])) {
                $settle_currency = (string)$next_txn['settle_currency'];
            }

            $row_values = [
                'payment_gross' => $this->amount->getValueFromFloat($gross) . ' ' . $mc_currency,
                'payment_fee' => $this->amount->getValueFromFloat($fee) . ' ' . $mc_currency,
                'settle_amount' => $this->amount->getValueFromFloat($settled) . ' ' . $settle_currency,
            ];

            $data .= "<tr class=\"dataTableRow ppr-payments\">\n";
            foreach (self::$paymentTableFields as $next_field) {
                $field_name = $next_field['field'];
                $align_class = (isset($next_field['align'])) ? " text-{$next_field['align']}" : '';
                if (isset($row_values[$field_name])) {
                    $value = zen_output_string_protected($row_values[$field_name]);
                } else {
                    $raw_value = $next_txn[$field_name] ?? null;
                    $value = ($raw_value === null || $raw_value === '') ? '&mdash;' : zen_output_string_protected((string)$raw_value);
                }
                $data .= "  <td class=\"dataTableContent$align_class\">$value</td>\n";
            }
            $data .= "</tr>\n";
        }

        $this->settledFunds = [
            'currency' => $settle_currency,
            'value' => $settled_total,
            'fee' => $paypal_fees_total,
            'exchange_rate' => 0,
        ];

        // -----
        // No captures or refunds yet: a single explanatory row.
        //
        if ($payment_count === 0) {
            return $data .
                "<tr class=\"dataTableRow\">\n" .
                    "<td class=\"dataTableContents text-center\" colspan=\"$column_count\">" . MODULE_PAYMENT_PAYPALAC_PAYMENTS_NONE . "</td>\n" .
                "</tr>\n";
        }

        // -----
        // Otherwise, add a table-entry for the current payments' totals.
        //
        $paypal_gross_total = $this->amount->getValueFromString((string)$paypal_gross_total);
        $paypal_fees_total = $this->amount->getValueFromString((string)$paypal_fees_total);
        $settled_total = $this->amount->getValueFromString((string)$settled_total);
        $column_count -= 3;
        $data .=
            "<tr class=\"dataTableHeadingRow text-right ppr-payments\">\n" .
                "<td class=\"dataTableHeadingContent\" colspan=\"$column_count\">" . MODULE_PAYMENT_PAYPALAC_PAYMENTS_TOTAL . "</td>\n" .
                "<td class=\"dataTableHeadingContent\">" . $paypal_gross_total . ' ' . $mc_currency . "</td>\n" .
                "<td class=\"dataTableHeadingContent\">" . $paypal_fees_total . ' ' . $mc_currency . "</td>\n" .
                "<td class=\"dataTableHeadingContent\">" . $settled_total . ' ' . $settle_currency . "</td>\n" .
            "</tr>\n";

        return $data;
    }

    protected function loadJQuery(): string
    {
        $jquery = '';
        if ($this->jQueryLoadRequired === true) {
        }
        return $jquery;
    }
}
