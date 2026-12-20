<?php
/**
 * PayPal Advanced Checkout for Zen Cart German 1.5.7k
 * Zen Cart German Specific (zencartpro adaptations) 
 * Zen Cart German Version - www.zen-cart-pro.at
 * @copyright Copyright 2026 Numinix (www.numinix.com)
 * @copyright Copyright 2026 PayPal Advanced Checkout contributors
 * @copyright Copyright 2003-2026 Zen Cart Development Team 
 * @license https://www.zen-cart-pro.at/license/3_0.txt GNU General Public License V3.0
 * @version $Id: DoCapture.php 2026-12-20 15:05:14Z webchills $
 */
/**
 * A class that provides the actions needed to capture an order placed with
 * the PayPal Advanced Checkout payment module. 
 */
namespace PayPalAdvancedCheckout\Admin;

use PayPalAdvancedCheckout\Admin\GetPayPalOrderTransactions;
use PayPalAdvancedCheckout\Api\PayPalAdvancedCheckoutApi;
use PayPalAdvancedCheckout\Zc2Pp\Amount;

class DoCapture extends AdminTransactionAction
{
    /**
     * Captures funds from one of the order's authorizations: either the amount the admin
     * entered or everything that remains.
     * See https://developer.paypal.com/docs/api/payments/v2/#authorizations_capture
     */
    public function __construct(int $oID, PayPalAdvancedCheckoutApi $ppr, string $module_name, string $module_version)
    {
        global $messageStack;

        if (!$this->formIsForOrder($oID, 'doCaptOid', ['ppr-amount', 'auth_txn_id', 'ppr-capt-note'])) {
            $messageStack->add_session(sprintf(MODULE_PAYMENT_PAYPALAC_CAPTURE_PARAM_ERROR, 1), 'error');
            return;
        }
        $auth_txn_id = (string)$_POST['auth_txn_id'];
        $capture_all_remaining = isset($_POST['ppr-capt-remaining']);
        $final_capture = isset($_POST['ppr-capt-final']);
        $note_to_payer = $_POST['ppr-capt-note'];

        // A specific amount must be non-zero.
        if (!$capture_all_remaining && (float)$_POST['ppr-amount'] == 0) {
            $messageStack->add_session(MODULE_PAYMENT_PAYPALAC_CAPTURE_AMOUNT, 'error');
            return;
        }

        $transactions = new GetPayPalOrderTransactions($module_name, $module_version, $oID, $ppr);
        $authorizations = $transactions->getDatabaseTxns('AUTHORIZE');
        if (empty($authorizations)) {
            $messageStack->add_session(sprintf(MODULE_PAYMENT_PAYPALAC_NO_RECORDS, 'AUTHORIZE', $oID), 'error');
            return;
        }
        $authorization = $this->findTxn($authorizations, $auth_txn_id);
        if ($authorization === null) {
            $messageStack->add_session(sprintf(MODULE_PAYMENT_PAYPALAC_REAUTH_PARAM_ERROR, 2), 'error');
            return;
        }

        $invoice_id = $transactions->getInvoiceId();
        if ($capture_all_remaining) {
            $capture = $ppr->capturePaymentRemaining($auth_txn_id, $invoice_id, $note_to_payer, $final_capture);
        } else {
            $currency = $authorization['mc_currency'];
            $requested_amount = (new Amount($currency))->getValueFromString($_POST['ppr-amount']);
            $capture = $ppr->capturePaymentAmount($auth_txn_id, $currency, $requested_amount, $invoice_id, $note_to_payer, $final_capture);
        }
        if ($capture === false) {
            $messageStack->add_session($this->apiFailureMessage(MODULE_PAYMENT_PAYPALAC_CAPTURE_ERROR, $ppr), 'error');
            return;
        }

        $transactions->addDbTransaction('CAPTURE', $capture);

        // -----
        // Refresh the authorization's own record; PayPal sets its status to CAPTURED once
        // its whole amount has been captured.
        //
        $authorization_now = $ppr->getAuthorizationStatus($auth_txn_id);
        if ($authorization_now === false) {
            $messageStack->add_session("Error retrieving authorization status:\n" . json_encode($ppr->getErrorInfo()), 'warning');
        } else {
            $transactions->updateParentTxnDateAndStatus($authorization_now);
        }
        $transactions->updateMainTransaction($capture);

        // -----
        // The order moves to the configured "captured" status on a final capture, or when
        // the authorization has nothing left to capture even if "final" wasn't ticked.
        // Otherwise the status is unchanged (-1).
        //
        $fully_captured = is_array($authorization_now) && strtoupper((string)($authorization_now['status'] ?? '')) === 'CAPTURED';
        $order_complete = $final_capture || $fully_captured;
        $new_status = $order_complete ? $this->configuredStatus(MODULE_PAYMENT_PAYPALAC_ORDER_STATUS_ID, 2) : -1;

        $captured = "{$capture['amount']['value']} {$capture['amount']['currency_code']}";
        zen_update_orders_history($oID, "FUNDS CAPTURED. Trans ID: {$capture['id']}\nAmount: $captured\n\n$note_to_payer", null, $new_status, 0);
        zen_update_orders_history($oID, $order_complete ? MODULE_PAYMENT_PAYPALAC_FINAL_CAPTURE : MODULE_PAYMENT_PAYPALAC_PARTIAL_CAPTURE);

        // -----
        // Observers (such as the subscription observer, which may have deferred activating a
        // subscription on an authorize-only order) act once the funds are settled.
        //
        if ($fully_captured) {
            $this->announce('NOTIFY_PAYPALAC_AUTHORIZATION_FULLY_CAPTURED', [
                'orders_id' => $oID,
                'auth_txn_id' => $auth_txn_id,
                'capture_response' => $capture,
                'parent_auth_status' => $authorization_now,
            ]);
        }

        $messageStack->add_session(sprintf(MODULE_PAYMENT_PAYPALAC_CAPTURE_COMPLETE, $oID), 'success');
    }
}
