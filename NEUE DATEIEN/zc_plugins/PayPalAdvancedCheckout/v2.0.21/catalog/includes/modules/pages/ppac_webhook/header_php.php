<?php
/**
 * PayPal Advanced Checkout for Zen Cart German 1.5.7k
 * Zen Cart German Specific (zencartpro adaptations) 
 * Zen Cart German Version - www.zen-cart-pro.at
 * @copyright Copyright 2026 Numinix (www.numinix.com)
 * @copyright Copyright 2026 PayPal Advanced Checkout contributors
 * @copyright Copyright 2003-2026 Zen Cart Development Team 
 * @license https://www.zen-cart-pro.at/license/3_0.txt GNU General Public License V3.0
 * @version $Id: header_php.php 2026-12-20 15:05:14Z webchills $
 */
/**
 * Encapsulated PayPal webhook endpoint.
 * Zen Cart has already bootstrapped application_top for this page.
 */

require_once dirname(__DIR__, 2) . '/payment/paypal/ppacAutoload.php';

$controller = new PayPalAdvancedCheckout\Webhooks\WebhookController();
$controller();

// Complete the request before Zen Cart renders the storefront template.
require DIR_WS_INCLUDES . 'application_bottom.php';
exit;