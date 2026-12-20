<?php
/**
 * PayPal Advanced Checkout for Zen Cart German 1.5.7k
 * Zen Cart German Specific (zencartpro adaptations) 
 * Zen Cart German Version - www.zen-cart-pro.at
 * @copyright Copyright 2026 Numinix (www.numinix.com)
 * @copyright Copyright 2026 PayPal Advanced Checkout contributors
 * @copyright Copyright 2003-2026 Zen Cart Development Team 
 * @license https://www.zen-cart-pro.at/license/3_0.txt GNU General Public License V3.0
 * @version $Id: PaymentCaptureRefunded.php 2026-12-20 17:15:14Z webchills $
 */

namespace PayPalAdvancedCheckout\Webhooks\Events;

use PayPalAdvancedCheckout\Webhooks\WebhookHandlerContract;

class PaymentCaptureRefunded extends WebhookHandlerContract
{
    /** @var array */
    protected $eventsHandled = [
        'PAYMENT.CAPTURE.REFUNDED',
    ];

    /**
     * The merchant refunded a capture (possibly from PayPal's own dashboard; see
     * https://developer.paypal.com/docs/api/payments/v2/#captures_refund).  The order moves
     * to the "refunded" status and the customer is notified.
     */
    public function action(): void
    {
        $this->log->write("{$this->eventType}: received.");
        $this->loadCorePaymentModuleAndLanguageStrings();

        $this->recordCaptureEvent(
            $this->data['resource']['id'] ?? null,
            'REFUNDED/REVERSED',
            $this->configuredStatus(MODULE_PAYMENT_PAYPALAC_REFUNDED_STATUS_ID, 1),
            1,
            sprintf(MODULE_PAYMENT_PAYPALAC_REFUND_COMPLETE, $this->data['resource']['amount']['value'])
        );
    }
}
