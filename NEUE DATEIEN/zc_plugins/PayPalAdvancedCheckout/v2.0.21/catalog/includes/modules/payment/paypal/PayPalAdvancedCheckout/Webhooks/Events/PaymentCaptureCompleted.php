<?php
/**
 * PayPal Advanced Checkout for Zen Cart German 1.5.7k
 * Zen Cart German Specific (zencartpro adaptations) 
 * Zen Cart German Version - www.zen-cart-pro.at
 * @copyright Copyright 2026 Numinix (www.numinix.com)
 * @copyright Copyright 2026 PayPal Advanced Checkout contributors
 * @copyright Copyright 2003-2026 Zen Cart Development Team 
 * @license https://www.zen-cart-pro.at/license/3_0.txt GNU General Public License V3.0
 * @version $Id: PaymentCaptureCompleted.php 2026-12-20 17:15:14Z webchills $
 */

namespace PayPalAdvancedCheckout\Webhooks\Events;

use PayPalAdvancedCheckout\Admin\GetPayPalOrderTransactions;
use PayPalAdvancedCheckout\Common\PaymentLanguage as LanguageCompatibility;
use PayPalAdvancedCheckout\Webhooks\WebhookHandlerContract;

class PaymentCaptureCompleted extends WebhookHandlerContract
{
    /** @var array */
    protected $eventsHandled = [
        'PAYMENT.CAPTURE.COMPLETED',
    ];

    /**
     * Check if a capture transaction already exists in the database
     *
     * @param string $txnID The PayPal transaction ID
     * @param int $oID The order ID
     * @return bool True if the capture exists, false otherwise
     */
    protected function checkCaptureExists(string $txnID, int $oID): bool
    {
        global $db;

        $txnID = $db->prepare_input($txnID);

        $result = $db->ExecuteNoCache(
            "SELECT txn_id
               FROM " . TABLE_PAYPAL . "
              WHERE txn_id = '$txnID'
                AND order_id = $oID
                AND txn_type = 'CAPTURE'
              LIMIT 1"
        );

        return !$result->EOF;
    }

    public function action(): void
    {
        // A payment capture completes
        // https://developer.paypal.com/docs/api/payments/v2/#authorizations_capture - with response `status` of `completed`

        $this->log->write('PAYMENT.CAPTURE.COMPLETED - action() triggered');

        // A payment capture can be triggered via the Store's Admin Orders page, or via the PayPal portal.
        // And it could complete "later", out-of-band, and not in-real-time.
        // Therefore we use the webhook to listen for when PayPal completes the capture, so we can update the order accordingly, if needed.

        // Ensure order's status is updated to reflect that payment has been captured
        // - look up order
        // - ensure it was paid via paypalac
        // - CHECK WHETHER WAS ALREADY CAPTURED, so we're not duplicating status records and notifier calls
        // - update payment status, including a note with any safe-to-share info from webhook


        // Instantiate paypalac module to load its language strings for status messages
        $this->loadCorePaymentModuleAndLanguageStrings();

        $txnID = $this->data['resource']['id'] ?? null;
        $oID = GetPayPalOrderTransactions::getOrderIdFromPayPalTxnId($txnID);

        if (empty($oID)) {
            $this->log->write("\n\n---\nNOTICE: Order ID lookup returned no results.\n\n");
            return;
        }

        // Check if this capture transaction already exists before syncing
        // This prevents duplicate status updates when PayPal sends multiple capture notifications
        $captureAlreadyExists = $this->checkCaptureExists($txnID, $oID);

        // Sync our database with all updates from PayPal
        $this->getApiAndCredentials();
        $ppac_txns = new GetPayPalOrderTransactions($this->paymentModule->code, $this->paymentModule->getCurrentVersion(), $oID, $this->ppr);
        $ppac_txns->syncPaypalTxns();

        // If this capture was already recorded previously, don't update order status
        // to prevent orders from being moved back to "paid" status after they've been shipped
        if ($captureAlreadyExists) {
            $this->log->write("PAYMENT.CAPTURE.COMPLETED - Capture transaction $txnID already exists. Skipping order status update to prevent duplication.");
            return;
        }

        // Update order-status records noting what's happened
        $summary = $this->data['summary'];

        $amount = $this->data['resource']['amount']['value'];
        $comments =
            "Notice: FUNDS CAPTURED. Trans ID: $txnID \n" .
            "Amount: $amount\n$summary\n";

        if ($this->data['resource']['final_capture'] === false) {
            $admin_message = MODULE_PAYMENT_PAYPALAC_PARTIAL_CAPTURE;
            $status = -1;
        } else {
            $admin_message = MODULE_PAYMENT_PAYPALAC_FINAL_CAPTURE;
            $status = (int)MODULE_PAYMENT_PAYPALAC_ORDER_STATUS_ID;
            $status = ($status > 0) ? $status : 2;
        }

        // Save update without notifying customer
        zen_update_orders_history($oID, $comments, 'webhook', $status, 0);

        // Notify merchant via email
        zen_update_orders_history($oID, $admin_message, 'webhook', -1, -2);
        $this->paymentModule->sendAlertEmail(
            LanguageCompatibility::text('MODULE_PAYMENT_PAYPALAC_ALERT_SUBJECT_ORDER_ATTN', 'Order Requires Attention'),
            $comments . "\n" . sprintf(
                LanguageCompatibility::text(
                    'MODULE_PAYMENT_PAYPALAC_ALERT_ORDER_CREATION',
                    'Order %d created with status %s'
                ),
                $oID,
                $this->data['resource']['status']
            )
        );

        // If funds have been captured, fire a notification so that sites that
        // manage payments are aware of the incoming funds.
        //
        global $zco_notifier;
        $zco_notifier->notify('NOTIFY_PAYPALAC_FUNDS_CAPTURED', ['webhook' => $this->data]);

        $this->log->write("PAYMENT.CAPTURE.COMPLETED - capture $txnID recorded for order #$oID (status $status).");
    }
}
