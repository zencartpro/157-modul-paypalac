<?php
/**
 * PayPal Advanced Checkout for Zen Cart German 1.5.7k
 * Zen Cart German Specific (zencartpro adaptations) 
 * Zen Cart German Version - www.zen-cart-pro.at
 * @copyright Copyright 2026 Numinix (www.numinix.com)
 * @copyright Copyright 2026 PayPal Advanced Checkout contributors
 * @copyright Copyright 2003-2026 Zen Cart Development Team 
 * @license https://www.zen-cart-pro.at/license/3_0.txt GNU General Public License V3.0
 * @version $Id: CheckoutPaymentApprovalReversed.php 2026-12-20 17:15:14Z webchills $
 */

namespace PayPalAdvancedCheckout\Webhooks\Events;

use PayPalAdvancedCheckout\Admin\GetPayPalOrderTransactions;
use PayPalAdvancedCheckout\Api\PayPalAdvancedCheckoutApi;
use PayPalAdvancedCheckout\Common\PaymentLanguage as LanguageCompatibility;
use PayPalAdvancedCheckout\Webhooks\WebhookHandlerContract;

class CheckoutPaymentApprovalReversed extends WebhookHandlerContract
{
    /** @var array */
    protected $eventsHandled = [
        'CHECKOUT.PAYMENT-APPROVAL.REVERSED',
    ];
    public function action(): void
    {
        // A problem occurred after the buyer approved the order but before you captured the payment.
        // https://developer.paypal.com/docs/api/orders/v2/

        $this->log->write('CHECKOUT.PAYMENT-APPROVAL.REVERSED - action() triggered');


        // Refer to Handle uncaptured payments for what to do when this event occurs
        // https://developer.paypal.com/docs/checkout/apm/reference/handle-uncaptured-payments/

        // When a transaction is not captured within a specified amount of time
        // after the buyer approves it through the payment method, PayPal sends
        // CHECKOUT.PAYMENT-APPROVAL.REVERSED webhook event, initiates a cancellation of the order,
        // and refunds the buyer's account. The time window for capturing the payment is
        // controlled by the merchant, but the default is 3 hours.
        // Send a notification to your buyer that provides them with possible next steps, like contacting customer support. And cancel/downgrade the order to unpaid status.


        // Instantiate paypalac module to load its language strings for status messages
        $this->loadCorePaymentModuleAndLanguageStrings();

        $oID = GetPayPalOrderTransactions::getOrderIdFromPayPalTxnId($this->data['resource']['order_id'] ?? null);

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
        $comments = "Notice: PAYMENT REVERSAL. Order ID: $oID \n$summary\n";
        $admin_message = MODULE_PAYMENT_PAYPALAC_CAPTURE_ERROR;
        // downgrade order status to payment-pending
        $status = (int)MODULE_PAYMENT_PAYPALAC_VOIDED_STATUS_ID;
        $status = ($status > 0) ? $status : 1;
        // Save update and notify customer
        zen_update_orders_history($oID, $comments, 'webhook', $status, 1);

        // Notify merchant via email
        zen_update_orders_history($oID, $admin_message . "\n" . $comments, 'webhook', -1, -2);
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

        // Alert any listeners
        global $zco_notifier;
        $zco_notifier->notify('NOTIFY_PAYPALAC_ADMIN_FUNDS_IN_OUT', ['webhook' => $this->data]);

        $this->log->write("CHECKOUT.PAYMENT-APPROVAL.REVERSED - order #$oID updated to status $status.");
    }
}
