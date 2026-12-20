<?php
/**
 * PayPal Advanced Checkout for Zen Cart German 1.5.7k
 * Zen Cart German Specific (zencartpro adaptations) 
 * Zen Cart German Version - www.zen-cart-pro.at
 * @copyright Copyright 2026 Numinix (www.numinix.com)
 * @copyright Copyright 2026 PayPal Advanced Checkout contributors
 * @copyright Copyright 2003-2026 Zen Cart Development Team 
 * @license https://www.zen-cart-pro.at/license/3_0.txt GNU General Public License V3.0
 * @version $Id: PaymentCaptureDeclined.php 2026-12-20 17:15:14Z webchills $
 */

namespace PayPalAdvancedCheckout\Webhooks\Events;

use PayPalAdvancedCheckout\Webhooks\WebhookHandlerContract;

class PaymentCaptureDeclined extends WebhookHandlerContract
{
    /** @var array */
    protected $eventsHandled = [
        'PAYMENT.CAPTURE.DECLINED',
    ];

    /**
     * PayPal declined a capture (the capture's status is DECLINED; see
     * https://developer.paypal.com/docs/api/payments/v2/#authorizations_capture).
     * The event's resource is the capture, so the order is found through the PayPal order id
     * in supplementary_data.  The order moves to the "voided" status; the customer isn't told.
     */
    public function action(): void
    {
        $this->log->write("{$this->eventType}: received.");
        $this->loadCorePaymentModuleAndLanguageStrings();

        $this->recordCaptureEvent(
            $this->data['resource']['supplementary_data']['related_ids']['order_id'] ?? null,
            'CAPTURE DECLINED',
            $this->configuredStatus(MODULE_PAYMENT_PAYPALAC_VOIDED_STATUS_ID, 1),
            0,
            MODULE_PAYMENT_PAYPALAC_CAPTURE_ERROR
        );
    }
}
