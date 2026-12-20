<?php
/**
 * PayPal Advanced Checkout for Zen Cart German 1.5.7k
 * Zen Cart German Specific (zencartpro adaptations) 
 * Zen Cart German Version - www.zen-cart-pro.at
 * @copyright Copyright 2026 Numinix (www.numinix.com)
 * @copyright Copyright 2026 PayPal Advanced Checkout contributors
 * @copyright Copyright 2003-2026 Zen Cart Development Team 
 * @license https://www.zen-cart-pro.at/license/3_0.txt GNU General Public License V3.0
 * @version $Id: BillingSubscriptionCancelled.php 2026-12-20 17:15:14Z webchills $
 */
/**
 * PayPal Advanced Checkout Webhooks: subscription cancellation event.
 *
 * Fires when a subscription is cancelled at PayPal, either by the customer
 * from inside their PayPal account or by the store admin via the
 * Subscription Manager. Either way we mirror the status into our local
 * record so the admin UI and the recurring cron stay in sync.
 *
 */

namespace PayPalAdvancedCheckout\Webhooks\Events;

use PayPalAdvancedCheckout\Common\SubscriptionManager;
use PayPalAdvancedCheckout\Webhooks\WebhookHandlerContract;

class BillingSubscriptionCancelled extends WebhookHandlerContract
{
    /** @var array */
    protected $eventsHandled = [
        'BILLING.SUBSCRIPTION.CANCELLED',
    ];

    public function action(): void
    {
        $remoteId = (string)($this->data['resource']['id'] ?? '');
        if ($remoteId === '') {
            $this->log->write('BILLING.SUBSCRIPTION.CANCELLED: missing resource.id; nothing to do.');
            return;
        }

        $existing = SubscriptionManager::findByRemoteId($remoteId);
        if ($existing === null) {
            $this->log->write("BILLING.SUBSCRIPTION.CANCELLED: no local subscription row for $remoteId; ignoring.");
            return;
        }

        $updated = SubscriptionManager::updateStatusByRemoteId($remoteId, 'cancelled');

        $this->log->write(
            "BILLING.SUBSCRIPTION.CANCELLED: remote $remoteId -> "
            . ($updated ? 'cancelled' : 'no update applied')
            . ' (local id ' . ($existing['paypal_subscription_id'] ?? '?') . ').'
        );
    }
}
