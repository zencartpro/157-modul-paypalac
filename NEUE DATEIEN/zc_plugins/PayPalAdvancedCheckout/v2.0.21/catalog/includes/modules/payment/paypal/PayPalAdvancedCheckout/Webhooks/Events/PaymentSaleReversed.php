<?php
/**
 * PayPal Advanced Checkout for Zen Cart German 1.5.7k
 * Zen Cart German Specific (zencartpro adaptations) 
 * Zen Cart German Version - www.zen-cart-pro.at
 * @copyright Copyright 2026 Numinix (www.numinix.com)
 * @copyright Copyright 2026 PayPal Advanced Checkout contributors
 * @copyright Copyright 2003-2026 Zen Cart Development Team 
 * @license https://www.zen-cart-pro.at/license/3_0.txt GNU General Public License V3.0
 * @version $Id: PaymentSaleReversed.php 2026-12-20 17:15:14Z webchills $
 */
/**
 * PayPal Advanced Checkout Webhooks: subscription cycle reversal event.
 *
 * Fires on chargebacks and other PayPal-initiated reversals of a previously
 * completed sale. The semantics for our local bookkeeping are the same as
 * a refund -- the merchant no longer holds the funds for that sale -- so
 * we delegate to the same handler. The orders status comment will note
 * the reversal so the admin can take any necessary follow-up action
 * (e.g. fulfillment hold, customer outreach).
 *
 * WebhookController dispatches by class name; this thin subclass exists
 * solely so PAYMENT.SALE.REVERSED resolves to a registered handler. The
 * actual logic lives in PaymentSaleRefunded.
 * 
 */

namespace PayPalAdvancedCheckout\Webhooks\Events;

class PaymentSaleReversed extends PaymentSaleRefunded
{
    /** @var array */
    protected $eventsHandled = [
        'PAYMENT.SALE.REVERSED',
    ];
}
