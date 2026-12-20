<?php
/**
 * PayPal Advanced Checkout for Zen Cart German 1.5.7k
 * Zen Cart German Specific (zencartpro adaptations) 
 * Zen Cart German Version - www.zen-cart-pro.at
 * @copyright Copyright 2026 Numinix (www.numinix.com)
 * @copyright Copyright 2026 PayPal Advanced Checkout contributors
 * @copyright Copyright 2003-2026 Zen Cart Development Team 
 * @license https://www.zen-cart-pro.at/license/3_0.txt GNU General Public License V3.0
 * @version $Id: ppac_database_tables.php 2026-12-20 15:05:14Z webchills $
 */
if (!defined('TABLE_PAYPAL')) {
    define('TABLE_PAYPAL', DB_PREFIX . 'paypal');
}
if (!defined('TABLE_PAYPAL_VAULT')) {
    define('TABLE_PAYPAL_VAULT', DB_PREFIX . 'paypal_vault');
}
if (!defined('TABLE_PAYPAL_SUBSCRIPTIONS')) {
    define('TABLE_PAYPAL_SUBSCRIPTIONS', DB_PREFIX . 'paypal_subscriptions');
}
if (!defined('TABLE_PAYPAL_PLAN_CACHE')) {
    define('TABLE_PAYPAL_PLAN_CACHE', DB_PREFIX . 'paypal_plan_cache');
}
if (!defined('TABLE_PAYPAL_RECURRING')) {
    /**
     * Keep legacy recurring scripts pointed at the REST-managed subscription table
     * to prevent duplicate schemas and ensure data stays centralized.
     */
    define('TABLE_PAYPAL_RECURRING', DB_PREFIX . 'paypal_subscriptions');
}
if (!defined('TABLE_PAYPALAC_WEBHOOKS')) {
    define('TABLE_PAYPALAC_WEBHOOKS', DB_PREFIX . 'paypalac_webhooks');
}
if (!defined('TABLE_SAVED_CREDIT_CARDS')) {
    define('TABLE_SAVED_CREDIT_CARDS', DB_PREFIX . 'saved_credit_cards');
}
if (!defined('TABLE_SAVED_CREDIT_CARDS_RECURRING')) {
    define('TABLE_SAVED_CREDIT_CARDS_RECURRING', DB_PREFIX . 'saved_credit_cards_recurring');
}
if (!defined('TABLE_PAYPALAC_SUBSCRIPTION_CANCELLATIONS')) {
    define('TABLE_PAYPALAC_SUBSCRIPTION_CANCELLATIONS', DB_PREFIX . 'paypalac_subscription_cancellations');
}
