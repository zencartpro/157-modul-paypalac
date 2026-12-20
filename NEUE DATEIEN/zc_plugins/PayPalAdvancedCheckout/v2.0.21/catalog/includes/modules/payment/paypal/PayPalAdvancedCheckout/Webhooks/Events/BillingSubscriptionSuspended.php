<?php
/**
 * PayPal Advanced Checkout for Zen Cart German 1.5.7k
 * Zen Cart German Specific (zencartpro adaptations) 
 * Zen Cart German Version - www.zen-cart-pro.at
 * @copyright Copyright 2026 Numinix (www.numinix.com)
 * @copyright Copyright 2026 PayPal Advanced Checkout contributors
 * @copyright Copyright 2003-2026 Zen Cart Development Team 
 * @license https://www.zen-cart-pro.at/license/3_0.txt GNU General Public License V3.0
 * @version $Id: BillingSubscriptionSuspended.php 2026-12-20 17:15:14Z webchills $
 */
/**
 * PayPal Advanced Checkout Webhooks: subscription suspension event.
 *
 * Fires when a subscription enters the SUSPENDED state at PayPal (either
 * via /suspend or after a payment_failure_threshold breach). The customer
 * keeps the subscription record but PayPal will not bill again until the
 * subscription is reactivated.
 * 
 */

namespace PayPalAdvancedCheckout\Webhooks\Events;

use PayPalAdvancedCheckout\Common\SubscriptionManager;
use PayPalAdvancedCheckout\Webhooks\WebhookHandlerContract;

class BillingSubscriptionSuspended extends WebhookHandlerContract
{
    /** @var array */
    protected $eventsHandled = [
        'BILLING.SUBSCRIPTION.SUSPENDED',
    ];

    public function action(): void
    {
        $remoteId = (string)($this->data['resource']['id'] ?? '');
        if ($remoteId === '') {
            $this->log->write('BILLING.SUBSCRIPTION.SUSPENDED: missing resource.id; nothing to do.');
            return;
        }

        $existing = SubscriptionManager::findByRemoteId($remoteId);
        if ($existing === null) {
            $this->log->write("BILLING.SUBSCRIPTION.SUSPENDED: no local subscription row for $remoteId; ignoring.");
            return;
        }

        $updated = SubscriptionManager::updateStatusByRemoteId($remoteId, 'suspended');

        $this->log->write(
            "BILLING.SUBSCRIPTION.SUSPENDED: remote $remoteId -> "
            . ($updated ? 'suspended' : 'no update applied')
            . ' (local id ' . ($existing['paypal_subscription_id'] ?? '?') . ').'
        );
    }
}
