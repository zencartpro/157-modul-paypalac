<?php
/**
 * PayPal Advanced Checkout for Zen Cart German 1.5.7k
 * Zen Cart German Specific (zencartpro adaptations) 
 * Zen Cart German Version - www.zen-cart-pro.at
 * @copyright Copyright 2026 Numinix (www.numinix.com)
 * @copyright Copyright 2026 PayPal Advanced Checkout contributors
 * @copyright Copyright 2003-2026 Zen Cart Development Team 
 * @license https://www.zen-cart-pro.at/license/3_0.txt GNU General Public License V3.0
 * @version $Id: PaymentCaptureReversed.php 2026-12-20 17:15:14Z webchills $
 */

namespace PayPalAdvancedCheckout\Webhooks\Events;

use PayPalAdvancedCheckout\Webhooks\WebhookHandlerContract;

class PaymentCaptureReversed extends WebhookHandlerContract
{
    /** @var array */
    protected $eventsHandled = [
        'PAYMENT.CAPTURE.REVERSED',
    ];

    /**
     * PayPal itself (not the merchant) reversed a capture, for example after a chargeback
     * (https://developer.paypal.com/api/rest/webhooks/event-names/#payments-v2).  The order moves
     * to the "refunded" status, the customer is notified, and the admin entry carries
     * PayPal's summary so the merchant learns why.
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
            trim(($this->data['summary'] ?? '') . "\n" . ($this->data['note_to_payer'] ?? ''))
        );
    }
}
