<?php
/**
 * PayPal Advanced Checkout for Zen Cart German 1.5.7k
 * Zen Cart German Specific (zencartpro adaptations) 
 * Zen Cart German Version - www.zen-cart-pro.at
 * @copyright Copyright 2026 Numinix (www.numinix.com)
 * @copyright Copyright 2026 PayPal Advanced Checkout contributors
 * @copyright Copyright 2003-2026 Zen Cart Development Team 
 * @license https://www.zen-cart-pro.at/license/3_0.txt GNU General Public License V3.0
 * @version $Id: Name.php 2026-12-20 15:05:14Z webchills $
 */
namespace PayPalAdvancedCheckout\Zc2Pp;

use PayPalAdvancedCheckout\Common\Helpers;

class Name
{
    public static function get(array $order_address): array
    {
        $full_name = $order_address['name'] ?? (($order_address['firstname'] ?? '') . ' ' . ($order_address['lastname'] ?? ''));
        return [
            'full_name' => Helpers::toUtf8($full_name),
        ];
    }
}