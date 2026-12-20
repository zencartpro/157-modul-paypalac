<?php
/**
 * PayPal Advanced Checkout for Zen Cart German 1.5.7k
 * Zen Cart German Specific (zencartpro adaptations) 
 * Zen Cart German Version - www.zen-cart-pro.at
 * @copyright Copyright 2026 Numinix (www.numinix.com)
 * @copyright Copyright 2026 PayPal Advanced Checkout contributors
 * @copyright Copyright 2003-2026 Zen Cart Development Team 
 * @license https://www.zen-cart-pro.at/license/3_0.txt GNU General Public License V3.0
 * @version $Id: AdminTransactionAction.php 2026-12-20 15:05:14Z webchills $
 */
/**
 * Shared steps for the admin's PayPal transaction actions (authorize, capture,
 * refund, void) on an order placed with PayPal Advanced Checkout. 
 */
namespace PayPalAdvancedCheckout\Admin;

use PayPalAdvancedCheckout\Api\PayPalAdvancedCheckoutApi;

abstract class AdminTransactionAction
{
    /**
     * True when every named form field was posted and the posted order id
     * ($order_field) is the order being worked on.
     */
    protected function formIsForOrder(int $oID, string $order_field, array $required_fields): bool
    {
        foreach (array_merge([$order_field], $required_fields) as $field) {
            if (!isset($_POST[$field])) {
                return false;
            }
        }
        return (int)$_POST[$order_field] === $oID;
    }

    /**
     * The recorded transaction with the given PayPal id, or null.
     */
    protected function findTxn(array $txns, string $txn_id): ?array
    {
        foreach ($txns as $txn) {
            if ($txn['txn_id'] === $txn_id) {
                return $txn;
            }
        }
        return null;
    }

    /**
     * Admin message for a failed API call: the module's message followed by PayPal's
     * error details (https://developer.paypal.com/api/rest/responses/#link-errorresponses).
     */
    protected function apiFailureMessage(string $message, PayPalAdvancedCheckoutApi $ppr): string
    {
        return $message . "\n" . json_encode($ppr->getErrorInfo());
    }

    /**
     * An order-status id from the module's configuration, or $default when it isn't set.
     */
    protected function configuredStatus($configured, int $default): int
    {
        $status = (int)$configured;
        return ($status > 0) ? $status : $default;
    }

    /**
     * Tells other observers about a completed action.
     */
    protected function announce(string $event, array $details): void
    {
        global $zco_notifier;

        if (is_object($zco_notifier ?? null) && method_exists($zco_notifier, 'notify')) {
            $zco_notifier->notify($event, $details);
        }
    }
}
