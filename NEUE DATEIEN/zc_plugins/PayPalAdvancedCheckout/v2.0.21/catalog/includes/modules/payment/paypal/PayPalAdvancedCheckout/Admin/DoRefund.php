<?php
/**
 * PayPal Advanced Checkout for Zen Cart German 1.5.7k
 * Zen Cart German Specific (zencartpro adaptations) 
 * Zen Cart German Version - www.zen-cart-pro.at
 * @copyright Copyright 2026 Numinix (www.numinix.com)
 * @copyright Copyright 2026 PayPal Advanced Checkout contributors
 * @copyright Copyright 2003-2026 Zen Cart Development Team 
 * @license https://www.zen-cart-pro.at/license/3_0.txt GNU General Public License V3.0
 * @version $Id: DoRefund.php 2026-12-20 17:15:14Z webchills $
 */
/**
 * A class that provides the actions needed to refund a payment for an order placed with
 * the PayPal Advanced Checkout payment module. 
 */
namespace PayPalAdvancedCheckout\Admin;

use PayPalAdvancedCheckout\Admin\GetPayPalOrderTransactions;
use PayPalAdvancedCheckout\Api\PayPalAdvancedCheckoutApi;
use PayPalAdvancedCheckout\Zc2Pp\Amount;

class DoRefund extends AdminTransactionAction
{
    /**
     * Refunds one of the order's captures, in full or for the amount the admin entered.
     * See https://developer.paypal.com/docs/api/payments/v2/#captures_refund
     */
    public function __construct(int $oID, PayPalAdvancedCheckoutApi $ppr, string $module_name, string $module_version)
    {
        global $messageStack;

        if (!$this->formIsForOrder($oID, 'doRefundOid', ['ppr-amount', 'capture_txn_id', 'ppr-refund-note'])) {
            $messageStack->add_session(sprintf(MODULE_PAYMENT_PAYPALAC_REFUND_PARAM_ERROR, 1), 'error');
            return;
        }
        $capture_txn_id = (string)$_POST['capture_txn_id'];

        $transactions = new GetPayPalOrderTransactions($module_name, $module_version, $oID, $ppr);
        $captures = $transactions->getDatabaseTxns('CAPTURE');
        if (empty($captures)) {
            $messageStack->add_session(sprintf(MODULE_PAYMENT_PAYPALAC_NO_RECORDS, 'CAPTURE', $oID), 'error');
            return;
        }
        $capture = $this->findTxn($captures, $capture_txn_id);
        if ($capture === null) {
            $messageStack->add_session(sprintf(MODULE_PAYMENT_PAYPALAC_REFUND_PARAM_ERROR, 2), 'error');
            return;
        }
        // Everything captured on the order, used below to tell whether it's now fully refunded.
        $total_captured = array_sum(array_map(static fn($txn) => (float)$txn['mc_gross'], $captures));

        $capture_currency = $capture['mc_currency'];
        $note_to_payer = $_POST['ppr-refund-note'];
        $invoice_id = $transactions->getInvoiceId();

        // -----
        // Payments from a PayPal-managed subscription cycle (PAYMENT.SALE.* webhooks) are
        // recorded with the subscription id ("I-...") as their parent.  Those are v1 sales,
        // refunded through /v1/payments/sale/{id}/refund; the v2 captures endpoint doesn't
        // know their ids.
        //
        $is_subscription_cycle = stripos((string)($capture['parent_txn_id'] ?? ''), 'I-') === 0;

        $full_refund = isset($_POST['ppr-refund-full']);
        $amount = new Amount($capture_currency);
        $refund_amount = $full_refund ? null : $amount->getValueFromString($_POST['ppr-amount']);
        if ($is_subscription_cycle) {
            $refund = ($refund_amount === null)
                ? $ppr->refundSaleFull($capture_txn_id, $invoice_id, $note_to_payer)
                : $ppr->refundSalePartial($capture_txn_id, $capture_currency, $refund_amount, $invoice_id, $note_to_payer);
        } else {
            $refund = ($refund_amount === null)
                ? $ppr->refundCaptureFull($capture_txn_id, $invoice_id, $note_to_payer)
                : $ppr->refundCapturePartial($capture_txn_id, $capture_currency, $refund_amount, $invoice_id, $note_to_payer);
        }
        if ($refund === false) {
            $messageStack->add_session($this->apiFailureMessage(MODULE_PAYMENT_PAYPALAC_REFUND_ERROR, $ppr), 'error');
            return;
        }

        $transactions->addDbTransaction('REFUND', $refund);

        // -----
        // Refresh the refunded payment's own record, using the status lookup that matches
        // its kind (v1 sale or v2 capture); both return the same v2-style fields.
        //
        $capture_now = $is_subscription_cycle ? $ppr->getSaleStatus($capture_txn_id) : $ppr->getCaptureStatus($capture_txn_id);
        if ($capture_now === false) {
            $messageStack->add_session("Error retrieving capture status:\n" . json_encode($ppr->getErrorInfo()), 'warning');
        } else {
            $transactions->updateParentTxnDateAndStatus($capture_now);
        }
        $transactions->updateMainTransaction($refund);

        // -----
        // The order moves to the configured "refunded" status once its refunds add up to
        // everything captured.  The REFUND rows read here were loaded before this refund was
        // recorded, so this refund's amount is added separately.
        //
        $total_refunded = (float)$refund['amount']['value'];
        foreach ($transactions->getDatabaseTxns('REFUND') as $earlier_refund) {
            $total_refunded += (float)$earlier_refund['mc_gross'];
        }
        $fully_refunded = $amount->getValueFromFloat($total_refunded) === $amount->getValueFromFloat($total_captured);
        $new_status = $fully_refunded ? $this->configuredStatus(MODULE_PAYMENT_PAYPALAC_REFUNDED_STATUS_ID, 1) : -1;

        $refunded = "{$refund['amount']['value']} {$refund['amount']['currency_code']}";
        zen_update_orders_history($oID, "REFUNDED. Trans ID: {$refund['id']}\nAmount: $refunded\n\n$note_to_payer", null, $new_status, 0);

        // -----
        // Integrations (e.g. TaxJar) get the amount PayPal actually refunded, which can differ
        // from what was typed into the form or implied by the "full refund" box.
        //
        $this->announce('NOTIFY_PAYPALAC_ADMIN_REFUND_COMPLETE', [
            'orders_id' => $oID,
            'capture_txn_id' => $capture_txn_id,
            'refund_txn_id' => (string)($refund['id'] ?? ''),
            'refund_amount' => (float)($refund['amount']['value'] ?? 0),
            'currency_code' => (string)($refund['amount']['currency_code'] ?? $capture_currency),
            'full_refund_requested' => $full_refund,
            'is_subscription_cycle' => $is_subscription_cycle,
            'refund_response' => $refund,
        ]);

        $messageStack->add_session(sprintf(MODULE_PAYMENT_PAYPALAC_REFUND_COMPLETE, $refunded), 'success');
    }
}
