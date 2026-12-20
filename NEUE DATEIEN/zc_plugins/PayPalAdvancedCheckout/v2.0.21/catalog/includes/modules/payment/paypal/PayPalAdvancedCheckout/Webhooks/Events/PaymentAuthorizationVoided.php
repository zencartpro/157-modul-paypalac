<?php
/**
 * PayPal Advanced Checkout for Zen Cart German 1.5.7k
 * Zen Cart German Specific (zencartpro adaptations) 
 * Zen Cart German Version - www.zen-cart-pro.at
 * @copyright Copyright 2026 Numinix (www.numinix.com)
 * @copyright Copyright 2026 PayPal Advanced Checkout contributors
 * @copyright Copyright 2003-2026 Zen Cart Development Team 
 * @license https://www.zen-cart-pro.at/license/3_0.txt GNU General Public License V3.0
 * @version $Id: PaymentAuthorizationVoided.php 2026-12-20 17:15:14Z webchills $
 */

namespace PayPalAdvancedCheckout\Webhooks\Events;

use PayPalAdvancedCheckout\Admin\GetPayPalOrderTransactions;
use PayPalAdvancedCheckout\Common\PaymentLanguage as LanguageCompatibility;
use PayPalAdvancedCheckout\Webhooks\WebhookHandlerContract;

class PaymentAuthorizationVoided extends WebhookHandlerContract
{
    /** @var array */
    protected $eventsHandled = [
        'PAYMENT.AUTHORIZATION.VOIDED',
    ];
    public function action(): void
    {
        // A payment authorization is voided either due to authorization
        // reaching its 30-day validity period or authorization was
        // manually voided using the Void Authorized Payment API.
        // https://developer.paypal.com/docs/api/payments/v2/#authorizations_get

        $this->log->write('PAYMENT.AUTHORIZATION.VOIDED - action() triggered');

        // ACTION: Add an order-status record indicating that the prior auth has expired or been voided.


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
            "Notice: VOIDED. Trans ID: $txnID \n" .
            "Amount: $amount\n$summary\n";

        $status = (int)MODULE_PAYMENT_PAYPALAC_VOIDED_STATUS_ID;
        $status = ($status > 0) ? $status : 1;

        // Save update without notifying customer
        zen_update_orders_history($oID, $comments, 'webhook', $status, 0);

        // Notify merchant via email
        $this->paymentModule->sendAlertEmail(
            LanguageCompatibility::text('MODULE_PAYMENT_PAYPALAC_ALERT_SUBJECT_ORDER_ATTN', 'Order Requires Attention'),
            sprintf(
                LanguageCompatibility::text(
                    'MODULE_PAYMENT_PAYPALAC_ALERT_EXTERNAL_TXNS',
                    "Check the status of order #%u.  PayPal transactions were added outside of the payment-module's processing."
                ),
                $oID
            )
        );

        $this->log->write("PAYMENT.AUTHORIZATION.VOIDED - order #$oID updated to status $status.");
    }
}
