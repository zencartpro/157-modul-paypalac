<?php
/**
 * PayPal Advanced Checkout for Zen Cart German 1.5.7k
 * Zen Cart German Specific (zencartpro adaptations) 
 * Zen Cart German Version - www.zen-cart-pro.at
 * @copyright Copyright 2026 Numinix (www.numinix.com)
 * @copyright Copyright 2026 PayPal Advanced Checkout contributors
 * @copyright Copyright 2003-2026 Zen Cart Development Team 
 * @license https://www.zen-cart-pro.at/license/3_0.txt GNU General Public License V3.0
 * @version $Id: ppac_webhook.php 2026-12-20 15:05:14Z webchills $
 */
/**
 * Webhook-specific bootstrap configuration for PayPal Advanced Checkout.
 *
 * Magic SEO URLs uses PHP functions removed in PHP 7+ when it is loaded during
 * a webhook request. Zen Cart loads plugin extra_configures before init
 * processing, so the compatibility flag can still be set early here even
 * though the webhook is now routed through index.php?main_page=ppac_webhook.
 */
if (($_GET['main_page'] ?? '') === 'ppac_webhook' && !defined('MSU_SEO_URL_ZC')) {
    define('MSU_SEO_URL_ZC', true);
}
