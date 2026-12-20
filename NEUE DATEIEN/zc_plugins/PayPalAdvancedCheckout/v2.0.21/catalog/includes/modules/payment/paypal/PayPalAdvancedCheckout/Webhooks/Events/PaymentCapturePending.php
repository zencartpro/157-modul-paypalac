<?php
/**
 * PayPal Advanced Checkout for Zen Cart German 1.5.7k
 * Zen Cart German Specific (zencartpro adaptations) 
 * Zen Cart German Version - www.zen-cart-pro.at
 * @copyright Copyright 2026 Numinix (www.numinix.com)
 * @copyright Copyright 2026 PayPal Advanced Checkout contributors
 * @copyright Copyright 2003-2026 Zen Cart Development Team 
 * @license https://www.zen-cart-pro.at/license/3_0.txt GNU General Public License V3.0
 * @version $Id: PaymentCapturePending.php 2026-12-20 17:15:14Z webchills $
 */

namespace PayPalAdvancedCheckout\Webhooks\Events;

use PayPalAdvancedCheckout\Admin\GetPayPalOrderTransactions;
use PayPalAdvancedCheckout\Common\PaymentLanguage as LanguageCompatibility;
use PayPalAdvancedCheckout\Webhooks\WebhookHandlerContract;

class PaymentCapturePending extends WebhookHandlerContract
{
    /** @var array */
    protected $eventsHandled = [
        'PAYMENT.CAPTURE.PENDING',
    ];
    public function action(): void
    {
        // The state of a payment capture changes to pending
        // https://developer.paypal.com/docs/api/payments/v2/#authorizations_get - Show details for authorized payment with response `status` of `pending`.
        // Add an order-status record saying that PayPal has marked the capture as "pending" (which means they're waiting for the payment to be approved)

        $this->log->write('PAYMENT.CAPTURE.PENDING - action() triggered');

        // Instantiate paypalac module to load its language strings for status messages
        $this->loadCorePaymentModuleAndLanguageStrings();

        $txnID = $this->data['resource']['id'] ?? null;
        $oID = GetPayPalOrderTransactions::getOrderIdFromPayPalTxnId($txnID);

        if (empty($oID)) {
            $this->log->write("\n\n---\nNOTICE: Order ID lookup returned no results.\n\n");
            return;
        }

        // Sync our database with all updates from PayPal
        $this->getApiAndCredentials();
        $ppac_txns = new GetPayPalOrderTransactions($this->paymentModule->code, $this->paymentModule->getCurrentVersion(), $oID, $this->ppr);
        $ppac_txns->syncPaypalTxns();

        // Update order-status records noting what's happened
        $summary = $this->data['summary'];
        $amount = $this->data['resource']['amount']['value'];
        $comments =
            "Notice: CAPTURE PENDING. Trans ID: $txnID \n" .
            "Amount: $amount\n$summary\n";

        // Save update without notifying customer, and without updating actual status
        zen_update_orders_history($oID, $comments, 'webhook', -1, 0);

        // Notify merchant via email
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

        $this->log->write("PAYMENT.CAPTURE.PENDING - order #$oID noted; status unchanged.");
    }
}
