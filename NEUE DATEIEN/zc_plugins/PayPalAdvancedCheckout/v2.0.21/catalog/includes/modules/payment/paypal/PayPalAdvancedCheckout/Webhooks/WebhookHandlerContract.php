<?php
/**
 * PayPal Advanced Checkout for Zen Cart German 1.5.7k
 * Zen Cart German Specific (zencartpro adaptations) 
 * Zen Cart German Version - www.zen-cart-pro.at
 * @copyright Copyright 2026 Numinix (www.numinix.com)
 * @copyright Copyright 2026 PayPal Advanced Checkout contributors
 * @copyright Copyright 2003-2026 Zen Cart Development Team 
 * @license https://www.zen-cart-pro.at/license/3_0.txt GNU General Public License V3.0
 * @version $Id: WebhookHandlerContract.php 2026-12-20 17:15:14Z webchills $
 */
/**
 * PayPal Advanced Checkout Webhook Contract
 * This abstract class is the base for all configured webhook handler classes.
 *  
 */

namespace PayPalAdvancedCheckout\Webhooks;

use PayPalAdvancedCheckout\Admin\GetPayPalOrderTransactions;
use PayPalAdvancedCheckout\Api\PayPalAdvancedCheckoutApi;
use PayPalAdvancedCheckout\Common\Logger;
use PayPalAdvancedCheckout\Common\PaymentLanguage as LanguageCompatibility;

abstract class WebhookHandlerContract
{
    /** @var array */
    protected $eventsHandled = [];
    /** @var WebhookObject */
    protected $webhook;
    /** @var array */
    protected $data;
    /** @var string */
    protected $eventType;
    /** @var Logger */
    protected $log;
    /** @var PayPalAdvancedCheckoutApi */
    protected $ppr;
    /** @var \paypalac */
    protected $paymentModule;
    public function __construct(WebhookObject $webhook)
    {
        $this->webhook = $webhook;
        $this->data = $this->webhook->getJsonBody();
        $this->eventType = $this->data['event_type'];

        $this->log = new Logger();
    }

    abstract public function action(): void;

    /**
     * Makes the paypalac payment module (and, through Zen Cart's payment class, its
     * language constants) available as $this->paymentModule.
     */
    protected function loadCorePaymentModuleAndLanguageStrings(): void
    {
        if (!class_exists('payment', false)) {
            require DIR_WS_CLASSES . 'payment.php';
        }
        // Zen Cart's payment class instantiates the named module as a global of that name.
        $payment = new \payment('paypalac');
        $this->paymentModule = $GLOBALS[$payment->selected_module];
    }

    /**
     * Creates the API client from the store's credentials for the configured environment,
     * for handlers that need to call PayPal.  Returns false when no credentials are set.
     */
    protected function getApiAndCredentials(): bool
    {
        if (empty($this->ppr)) {
            [$client_id, $secret] = \paypalac::getEnvironmentInfo();
            if ($client_id === '' || $secret === '') {
                return false;
            }
            $this->ppr = new PayPalAdvancedCheckoutApi(MODULE_PAYMENT_PAYPALAC_SERVER, $client_id, $secret);
        }
        return true;
    }

    /**
     * Whether this handler takes the incoming event: its type must be one listed in
     * $eventsHandled.  Handlers may override this to add conditions.
     */
    public function eventTypeIsSupported(): bool
    {
        $supported = in_array($this->eventType, $this->eventsHandled, true);
        if (!$supported) {
            $this->log->write('WARNING: ' . static::class . " does not handle event type [{$this->eventType}].");
        }
        return $supported;
    }

    /**
     * Common handling for capture events (declined, refunded, reversed) that change an
     * order's payment.  The order is found from $paypal_txn_id, its PayPal records are
     * re-synced from PayPal, and two status-history entries are written: one with the event's
     * details (moving the order to $order_status, and e-mailing the customer when
     * $customer_notified is 1) and one admin-only entry with $admin_message.  The store's
     * alert address is e-mailed as well.
     *
     * Call loadCorePaymentModuleAndLanguageStrings() first, so the module's language
     * constants are available to build $admin_message.
     */
    protected function recordCaptureEvent(?string $paypal_txn_id, string $notice, int $order_status, int $customer_notified, string $admin_message): void
    {
        $oID = GetPayPalOrderTransactions::getOrderIdFromPayPalTxnId($paypal_txn_id);
        if (empty($oID)) {
            $this->log->write("{$this->eventType}: no order found for PayPal transaction " . ($paypal_txn_id ?? '(none)') . '.');
            return;
        }

        $this->getApiAndCredentials();
        (new GetPayPalOrderTransactions($this->paymentModule->code, $this->paymentModule->getCurrentVersion(), $oID, $this->ppr))->syncPaypalTxns();

        $resource = $this->data['resource'];
        $details = "Notice: $notice. Trans ID: $paypal_txn_id \nAmount: {$resource['amount']['value']}\n{$this->data['summary']}\n";

        zen_update_orders_history($oID, $details, 'webhook', $order_status, $customer_notified);
        zen_update_orders_history($oID, $admin_message, 'webhook', -1, -2);
        LanguageCompatibility::load('paypalac');
        $this->paymentModule->sendAlertEmail(
            LanguageCompatibility::text('MODULE_PAYMENT_PAYPALAC_ALERT_SUBJECT_ORDER_ATTN', 'Order Requires Attention'),
            $details . "\n" . sprintf(
                LanguageCompatibility::text(
                    'MODULE_PAYMENT_PAYPALAC_ALERT_ORDER_CREATION',
                    'Order %d created with status %s'
                ),
                $oID,
                $resource['status']
            )
        );

        $this->log->write("{$this->eventType}: order #$oID updated to status $order_status.");
    }

    /**
     * An order-status id from the module's configuration, or $default when it isn't set.
     */
    protected function configuredStatus($configured, int $default): int
    {
        return ((int)$configured > 0) ? (int)$configured : $default;
    }

    public function getEventType(): string
    {
        return $this->eventType;
    }
}
