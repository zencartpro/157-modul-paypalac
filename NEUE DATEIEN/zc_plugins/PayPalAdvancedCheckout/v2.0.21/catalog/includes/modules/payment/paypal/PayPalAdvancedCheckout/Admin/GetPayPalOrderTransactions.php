<?php
/**
 * PayPal Advanced Checkout for Zen Cart German 1.5.7k
 * Zen Cart German Specific (zencartpro adaptations) 
 * Zen Cart German Version - www.zen-cart-pro.at
 * @copyright Copyright 2026 Numinix (www.numinix.com)
 * @copyright Copyright 2026 PayPal Advanced Checkout contributors
 * @copyright Copyright 2003-2026 Zen Cart Development Team 
 * @license https://www.zen-cart-pro.at/license/3_0.txt GNU General Public License V3.0
 * @version $Id: GetPayPalOrderTransactions.php 2026-12-20 17:15:14Z webchills $
 */
/**
 * A class that returns an array of 'current' transactions for a specified order for
 * cart processing for the PayPal Advanced Checkout payment module's admin_notifications processing.
 */
namespace PayPalAdvancedCheckout\Admin;

use PayPalAdvancedCheckout\Admin\Formatters\Messages;
use PayPalAdvancedCheckout\Api\PayPalAdvancedCheckoutApi;
use PayPalAdvancedCheckout\Common\Helpers;
use PayPalAdvancedCheckout\Common\Logger;

class GetPayPalOrderTransactions
{
    /** @var string */
    protected $moduleName;
    /** @var string */
    protected $moduleVersion;
    /** @var int */
    protected $oID;
    /** @var PayPalAdvancedCheckoutApi */
    protected $ppr;
    /** @var Logger */
    protected $log;
    /** @var array */
    protected $databaseTxns = [];
    /** @var Messages */
    protected $messages;
    /** @var string */
    protected $paymentType;
    /** @var array */
    protected $paypalTransactions = [];
    /** @var bool */
    protected $externalTxnAdded = false;
    public function __construct(string $module_name, string $module_version, int $oID, PayPalAdvancedCheckoutApi $ppr)
    {
        $this->moduleName = $module_name;
        $this->moduleVersion = $module_version;
        $this->oID = $oID;
        $this->ppr = $ppr;

        $this->log = new Logger();
        $this->messages = new Messages();

        $this->getPayPalDatabaseTransactionsForOrder();
    }

    /**
     * Returns the Zen Cart order id that a PayPal order, authorization, capture
     * or refund id belongs to, or 0 when the id is not recorded.
     */
    public static function getOrderIdFromPayPalTxnId(?string $txn_id): int
    {
        global $db;

        $txn_id = trim((string)$txn_id);
        if ($txn_id === '' || !defined('TABLE_PAYPAL')) {
            return 0;
        }

        $lookup = $db->Execute(
            "SELECT order_id
               FROM " . TABLE_PAYPAL . "
              WHERE txn_id = '" . zen_db_input($txn_id) . "'
                AND module_name LIKE 'paypalac%'
              ORDER BY paypal_ipn_id ASC
              LIMIT 1"
        );
        return ($lookup->EOF) ? 0 : (int)$lookup->fields['order_id'];
    }

    /**
     * Returns the recorded transactions for the order, optionally only those of
     * one txn_type (CREATE, AUTHORIZE, CAPTURE or REFUND).
     */
    public function getDatabaseTxns(string $txn_type = ''): array
    {
        if ($txn_type === '') {
            return $this->databaseTxns;
        }
        return array_values(array_filter($this->databaseTxns, static function (array $txn) use ($txn_type): bool {
            return ($txn['txn_type'] ?? '') === $txn_type;
        }));
    }

    public function externalTxnAdded(): bool
    {
        return $this->externalTxnAdded;
    }

    /**
     * The invoice id sent to PayPal when the order was created, used again
     * for captures and refunds so they share the order's reference.
     */
    public function getInvoiceId(): string
    {
        foreach ($this->databaseTxns as $next_txn) {
            if (($next_txn['txn_type'] ?? '') === 'CREATE') {
                return (string)($next_txn['invoice'] ?? '');
            }
        }
        return '';
    }

    /**
     * Brings the database in line with PayPal: any authorization, capture or
     * refund made outside this module (e.g. in the PayPal account) is recorded,
     * and the admin is warned that the order's status may need review.
     */
    public function syncPaypalTxns(): void
    {
        $this->getPayPalUpdates();

        if ($this->externalTxnAdded === true) {
            $this->messages->add(MODULE_PAYMENT_PAYPALAC_EXTERNAL_ADDITION, 'warning');
        }

        if (!\property_exists($this->messages, 'size') || $this->messages->size !== 0) {
            $this->getPayPalDatabaseTransactionsForOrder();
        }
    }

    public function getMessages(): string
    {
        return $this->messages->output();
    }

    protected function getPayPalDatabaseTransactionsForOrder()
    {
        global $db;

        // -----
        // Grab the transactions for the current order from the database.  The
        // original order (with a txn_type of "CREATE") is always displayed first;
        // the remaining ones are included in txn_type/parent_txn_id order.
        //
        $txns = $db->ExecuteNoCache(
            "SELECT *
               FROM " . TABLE_PAYPAL . "
              WHERE order_id = {$this->oID}
                AND module_name = '{$this->moduleName}'
              ORDER BY CASE txn_type
                           WHEN 'CREATE' THEN 0
                           WHEN 'AUTHORIZE' THEN 1
                           WHEN 'CAPTURE' THEN 2
                           ELSE 3
                       END,
                       date_added ASC, paypal_ipn_id ASC"
        );

        $this->databaseTxns = [];
        foreach ($txns as $next_txn) {
            $this->databaseTxns[] = $next_txn;
        }
    }

    /**
     * True when $txn_id is already recorded for this order.
     */
    protected function transactionExists(string $txn_id): bool
    {
        global $db;

        $check = $db->ExecuteNoCache(
            "SELECT paypal_ipn_id
               FROM " . TABLE_PAYPAL . "
              WHERE order_id = {$this->oID}
                AND txn_id = '" . zen_db_input($txn_id) . "'
              LIMIT 1"
        );
        return !$check->EOF;
    }

    protected function getPayPalUpdates()
    {
        // -----
        // If no database transactions were found for the current order, nothing
        // further to be done here.
        //
        if (empty($this->databaseTxns[0]['txn_id'])) {
            return;
        }

        // -----
        // Retrieve the current status information for the primary/order transaction
        // from PayPal.
        //
        $primary_txn_id = $this->databaseTxns[0]['txn_id'];
        $txns = $this->ppr->getOrderStatus($primary_txn_id);
        if ($txns === false) {
            $error_info = $this->ppr->getErrorInfo();
            if ($error_info['name'] !== 'RESOURCE_NOT_FOUND') {
                $this->messages->add(MODULE_PAYMENT_PAYPALAC_TEXT_GETDETAILS_ERROR . "\n" . Logger::logJSON($error_info), 'error');
            }
            return;
        }
        $this->paypalTransactions = $txns;

        // -----
        // Determine the type of payment, e.g. 'paypal' vs. 'card', associated with this order.
        //
        $this->paymentType = array_key_first($txns['payment_source']);

        // -----
        // The primary (initially-created) transaction has already been recorded in the
        // database.  Loop through the 'payments' applied to this transaction, updating
        // the database with any that are missing as an order might have been updated in
        // the store's PayPal Management Console.
        //
        $authorizations = [];
        $captures = [];
        foreach ($txns['purchase_units'][0]['payments'] as $record_type => $child_txns) {
            switch ($record_type) {
                case 'authorizations':
                    $authorizations = $child_txns;
                    $this->updateAuthorizations($authorizations, $primary_txn_id);
                    break;
                case 'captures':
                    $captures = $child_txns;
                    $this->updateCaptures($captures, $authorizations);
                    break;
                case 'refunds':
                    $this->updateRefunds($child_txns, $captures);
                    break;
                default:
                    $this->messages->add("Unknown payment record ($record_type) provided by PayPal.\n" . Logger::logJSON($child_txns, true), 'error');
                    break;
            }
        }
    }

    protected function updateAuthorizations(array $authorizations, string $primary_txn_id = '')
    {
        foreach ($authorizations as $next_authorization) {
            $authorization_txn_id = $next_authorization['id'];
            if ($this->transactionExists($authorization_txn_id) === true) {
                continue;
            }

            $this->externalTxnAdded = true;
            // Use the primary order ID (CREATE's txn_id) as the parent for AUTHORIZE transactions
            $parent_txn_id = ($primary_txn_id !== '') ? $primary_txn_id : $authorization_txn_id;
            $this->addDbTransaction('AUTHORIZE', $next_authorization, 'Externally added.', true, $parent_txn_id);
            $this->updateMainTransaction($next_authorization);
        }
    }

    protected function updateCaptures(array $captures, array $authorizations)
    {
        foreach ($captures as $next_capture) {
            $capture_txn_id = $next_capture['id'];
            if ($this->transactionExists($capture_txn_id) === true) {
                continue;
            }

            $this->externalTxnAdded = true;
            // Direct capture (e.g. createOrder + CAPTURE with no AUTHORIZE row) has no authorization
            // parent; pass '' so addDbTransaction resolves parent from capture HATEOAS links.
            $parent_txn_id = (isset($authorizations[0]['id']) && $authorizations[0]['id'] !== null && $authorizations[0]['id'] !== '')
                ? (string)$authorizations[0]['id']
                : '';
            $resolved_parent_txn_id = $this->addDbTransaction('CAPTURE', $next_capture, 'Externally added.', true, $parent_txn_id);
            $parent_txn_response = $this->getParentTxnStatus($resolved_parent_txn_id, $authorizations);
            if (!empty($parent_txn_response)) {
                $this->updateParentTxnDateAndStatus($parent_txn_response);
            }
            $this->updateMainTransaction($next_capture);

            // -----
            // The CAPTURE we just synced was placed outside of the Zen Cart admin
            // (e.g. from PayPal's merchant console) so DoCapture never ran. Without
            // intervention, the order would stay in its pending/unpaid status even
            // though PayPal has actually settled the funds. When the parent
            // authorization is now reported as fully CAPTURED, transition the
            // order's status to the configured "captured" status, write a status
            // history entry, and fire a notification so subscription observers can
            // react to the funds being settled.
            //
            $this->finalizeOrderForExternalCapture($next_capture, $parent_txn_response);
        }
    }

    /**
     * When syncPaypalTxns brings in a CAPTURE that was added outside of the Zen
     * Cart admin and the parent authorization is now reported as fully captured
     * by PayPal, advance the order's status to the configured "captured" status
     * and write an order-status-history entry describing the external settlement.
     *
     * @param array<string,mixed> $capture_response
     * @param array<string,mixed> $parent_auth_response
     */
    protected function finalizeOrderForExternalCapture(array $capture_response, array $parent_auth_response): void
    {
        $auth_fully_captured = (
            isset($parent_auth_response['status'])
            && strtoupper((string)$parent_auth_response['status']) === 'CAPTURED'
        );

        if ($auth_fully_captured !== true) {
            return;
        }

        if (!function_exists('zen_update_orders_history')) {
            return;
        }

        $captured_status = defined('MODULE_PAYMENT_PAYPALAC_ORDER_STATUS_ID') ? (int)MODULE_PAYMENT_PAYPALAC_ORDER_STATUS_ID : 0;
        if ($captured_status <= 0) {
            $captured_status = 2;
        }

        $amount = (string)($capture_response['amount']['value'] ?? '');
        $currency = (string)($capture_response['amount']['currency_code'] ?? '');
        $txn_id = (string)($capture_response['id'] ?? '');

        $comments =
            'FUNDS CAPTURED externally (PayPal Merchant Console).' . "\n" .
            'Trans ID: ' . $txn_id . "\n" .
            'Amount: ' . trim($amount . ' ' . $currency);

        zen_update_orders_history($this->oID, $comments, null, $captured_status, 0);

        global $zco_notifier;
        if (isset($zco_notifier) && is_object($zco_notifier) && method_exists($zco_notifier, 'notify')) {
            $zco_notifier->notify(
                'NOTIFY_PAYPALAC_AUTHORIZATION_FULLY_CAPTURED',
                [
                    'orders_id' => $this->oID,
                    'auth_txn_id' => (string)($parent_auth_response['id'] ?? ''),
                    'capture_response' => $capture_response,
                    'parent_auth_status' => $parent_auth_response,
                    'externally_added' => true,
                ]
            );
        }
    }

    protected function updateRefunds(array $refunds, array $captures)
    {
        foreach ($refunds as $next_refund) {
            $refund_txn_id = (string)($next_refund['id'] ?? '');
            if ($refund_txn_id === '' || $this->transactionExists($refund_txn_id) === true) {
                continue;
            }

            $this->externalTxnAdded = true;

            // A refund's 'up' link names the capture it was taken from; fall back to
            // the order's first capture when PayPal omits the link.
            $parent_txn_id = $this->getParentTxnFromResponse($next_refund['links'] ?? []);
            if ($parent_txn_id === '') {
                $parent_txn_id = (string)($captures[0]['id'] ?? '');
            }
            $parent_txn_id = $this->addDbTransaction('REFUND', $next_refund, 'Externally added.', true, $parent_txn_id);

            if ($parent_txn_id !== '') {
                $capture_status = $this->ppr->getCaptureStatus($parent_txn_id);
                if (is_array($capture_status)) {
                    $this->updateParentTxnDateAndStatus($capture_status);
                }
            }
            $this->updateMainTransaction($next_refund);
        }
    }

    /**
     * The current PayPal record of a capture's parent authorization: taken from
     * the order's authorizations when present, otherwise fetched. Returns []
     * when there is no parent (a direct capture) or it cannot be retrieved.
     */
    protected function getParentTxnStatus(string $parent_txn_id, array $authorizations): array
    {
        if ($parent_txn_id === '') {
            return [];
        }
        foreach ($authorizations as $next_authorization) {
            if (($next_authorization['id'] ?? '') === $parent_txn_id) {
                return $next_authorization;
            }
        }
        if ($parent_txn_id === ($this->databaseTxns[0]['txn_id'] ?? '')) {
            // The parent is the PayPal order itself, not an authorization.
            return [];
        }

        $response = $this->ppr->getAuthorizationStatus($parent_txn_id);
        return is_array($response) ? $response : [];
    }

    /**
     * Records an AUTHORIZE, CAPTURE or REFUND response from PayPal in the paypal
     * table and returns the parent transaction id that was recorded with it.
     *
     * Payer, invoice and payment-type details are copied from the order's CREATE
     * record. The in-memory list of transactions is deliberately not updated;
     * callers that need the new row re-read the database.
     */
    public function addDbTransaction(string $txn_type, array $paypal_response, string $memo_comment = '', bool $externally_added = false, string $parent_txn_id = ''): string
    {
        global $zco_notifier;

        if ($parent_txn_id === '') {
            $parent_txn_id = $this->getParentTxnFromResponse($paypal_response['links'] ?? []);
        }
        $main_txn = $this->getDatabaseTxns('CREATE')[0] ?? [];
        if ($parent_txn_id === '' && $txn_type === 'AUTHORIZE') {
            $parent_txn_id = (string)($main_txn['txn_id'] ?? '');
        }

        // -----
        // Captures report what the merchant receives; refunds report what the
        // merchant pays back. Both breakdowns share the same field names.
        //
        $breakdown = $paypal_response['seller_receivable_breakdown'] ?? ($paypal_response['seller_payable_breakdown'] ?? []);
        $payment_info = [];
        if (!empty($breakdown)) {
            $net = $breakdown['receivable_amount'] ?? ($breakdown['net_amount'] ?? []);
            $payment_info = [
                'payment_date' => Helpers::convertPayPalDatePay2Db($paypal_response['create_time'] ?? null),
                'payment_gross' => $breakdown['gross_amount']['value'] ?? ($paypal_response['amount']['value'] ?? 0),
                'payment_fee' => $breakdown['paypal_fee']['value'] ?? 0,
                'settle_amount' => $net['value'] ?? 0,
                'settle_currency' => $net['currency_code'] ?? ($paypal_response['amount']['currency_code'] ?? ''),
            ];
            if (isset($breakdown['exchange_rate']['value'])) {
                $payment_info['exchange_rate'] = $breakdown['exchange_rate']['value'];
            }
        } elseif ($txn_type === 'REFUND' || $txn_type === 'CAPTURE') {
            $payment_info = [
                'payment_date' => Helpers::convertPayPalDatePay2Db($paypal_response['create_time'] ?? null),
                'payment_gross' => $paypal_response['amount']['value'] ?? 0,
                'payment_fee' => 0,
                'settle_amount' => $paypal_response['amount']['value'] ?? 0,
                'settle_currency' => $paypal_response['amount']['currency_code'] ?? '',
            ];
        }

        $memo = [];
        if ($memo_comment !== '') {
            $memo['comment'] = $memo_comment;
        }
        if ($externally_added === true) {
            $memo['externally_added'] = true;
        }
        if (!empty($paypal_response['note_to_payer'])) {
            $memo['note_to_payer'] = $paypal_response['note_to_payer'];
        }

        $sql_data_array = [
            'order_id' => $this->oID,
            'txn_type' => $txn_type,
            'final_capture' => (int)(!empty($paypal_response['final_capture'])),
            'module_name' => $this->moduleName,
            'module_mode' => '',
            'reason_code' => (string)($paypal_response['status_details']['reason'] ?? ''),
            'payment_type' => (string)($this->paymentType ?? ($main_txn['payment_type'] ?? '')),
            'payment_status' => (string)($paypal_response['status'] ?? ''),
            'invoice' => (string)($paypal_response['invoice_id'] ?? ($main_txn['invoice'] ?? '')),
            'mc_currency' => (string)($paypal_response['amount']['currency_code'] ?? ($main_txn['mc_currency'] ?? '')),
            'first_name' => (string)($main_txn['first_name'] ?? ''),
            'last_name' => (string)($main_txn['last_name'] ?? ''),
            'payer_email' => (string)($main_txn['payer_email'] ?? ''),
            'payer_id' => (string)($main_txn['payer_id'] ?? ''),
            'txn_id' => (string)($paypal_response['id'] ?? ''),
            'parent_txn_id' => $parent_txn_id,
            'mc_gross' => $paypal_response['amount']['value'] ?? 0,
            'notify_version' => $this->moduleVersion,
            'date_added' => Helpers::convertPayPalDatePay2Db($paypal_response['create_time'] ?? null),
            'last_modified' => Helpers::convertPayPalDatePay2Db($paypal_response['update_time'] ?? null),
            'expiration_time' => isset($paypal_response['expiration_time']) ? Helpers::convertPayPalDatePay2Db($paypal_response['expiration_time']) : 'null',
            'memo' => json_encode($memo),
        ];
        $sql_data_array = array_merge($sql_data_array, $payment_info);
        zen_db_perform(TABLE_PAYPAL, $sql_data_array);

        $this->log->write("GetPayPalOrderTransactions: recorded $txn_type {$sql_data_array['txn_id']} for order #{$this->oID} (parent $parent_txn_id).");

        // -----
        // Let other plugins (e.g. accounting or tax integrations) know that money
        // moved in (CAPTURE) or out (REFUND) for this order.
        //
        if (in_array($txn_type, ['CAPTURE', 'REFUND'], true) && isset($zco_notifier) && is_object($zco_notifier)) {
            $zco_notifier->notify('NOTIFY_PAYPALAC_ADMIN_FUNDS_IN_OUT', $sql_data_array);
        }

        return $parent_txn_id;
    }

    protected function getParentTxnFromResponse(array $links): string
    {
        $parent_txn_id = '';
        foreach ($links as $next_link) {
            if ($next_link['rel'] === 'up') {
                $pieces = explode('/', $next_link['href']);
                $parent_txn_id = end($pieces);
                break;
            }
        }
        return $parent_txn_id;
    }

    public function updateParentTxnDateAndStatus(array $paypal_response)
    {
        // -----
        // Refreshes the recorded status (and, for authorizations, the expiry) of an
        // authorization or capture after a child capture/refund changed it, e.g.
        // an authorization becoming CAPTURED or a capture becoming PARTIALLY_REFUNDED.
        //
        $txn_id = (string)($paypal_response['id'] ?? '');
        $status = (string)($paypal_response['status'] ?? '');
        if ($txn_id === '' || $status === '') {
            return;
        }

        $sql_data_array = [
            'payment_status' => $status,
            'last_modified' => Helpers::convertPayPalDatePay2Db($paypal_response['update_time'] ?? null),
        ];
        if (isset($paypal_response['expiration_time'])) {
            $sql_data_array['expiration_time'] = Helpers::convertPayPalDatePay2Db($paypal_response['expiration_time']);
        }
        zen_db_perform(
            TABLE_PAYPAL,
            $sql_data_array,
            'update',
            "order_id = {$this->oID} AND txn_id = '" . zen_db_input($txn_id) . "' LIMIT 1"
        );
    }

    public function updateMainTransaction(array $paypal_response)
    {
        // -----
        // Keeps the order's CREATE record showing the outcome of the latest payment
        // action. The kind of action is read from the response's own 'self' link:
        // a completed capture is shown as CAPTURED and a completed refund as REFUNDED;
        // any other status (CREATED, VOIDED, PENDING, ...) is shown as returned.
        //
        $status = strtoupper((string)($paypal_response['status'] ?? ''));
        if ($status === '') {
            return;
        }

        $self_link = '';
        foreach ($paypal_response['links'] ?? [] as $next_link) {
            if (($next_link['rel'] ?? '') === 'self') {
                $self_link = (string)($next_link['href'] ?? '');
                break;
            }
        }
        if ($status === 'COMPLETED') {
            if (strpos($self_link, '/refunds/') !== false) {
                $status = 'REFUNDED';
            } elseif (strpos($self_link, '/captures/') !== false) {
                $status = 'CAPTURED';
            }
        }

        $main_txn = $this->getDatabaseTxns('CREATE')[0] ?? [];
        if (empty($main_txn['txn_id'])) {
            return;
        }

        zen_db_perform(
            TABLE_PAYPAL,
            [
                'payment_status' => $status,
                'last_modified' => Helpers::convertPayPalDatePay2Db($paypal_response['update_time'] ?? null),
            ],
            'update',
            "order_id = {$this->oID} AND txn_type = 'CREATE' AND txn_id = '" . zen_db_input((string)$main_txn['txn_id']) . "' LIMIT 1"
        );
    }
}