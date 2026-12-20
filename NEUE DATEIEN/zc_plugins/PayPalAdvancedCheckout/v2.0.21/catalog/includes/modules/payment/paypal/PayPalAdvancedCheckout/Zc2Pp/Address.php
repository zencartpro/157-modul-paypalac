<?php
/**
 * PayPal Advanced Checkout for Zen Cart German 1.5.7k
 * Zen Cart German Specific (zencartpro adaptations) 
 * Zen Cart German Version - www.zen-cart-pro.at
 * @copyright Copyright 2026 Numinix (www.numinix.com)
 * @copyright Copyright 2026 PayPal Advanced Checkout contributors
 * @copyright Copyright 2003-2026 Zen Cart Development Team 
 * @license https://www.zen-cart-pro.at/license/3_0.txt GNU General Public License V3.0
 * @version $Id: Address.php 2026-12-20 15:05:14Z webchills $
 */
namespace PayPalAdvancedCheckout\Zc2Pp;

use PayPalAdvancedCheckout\Api\Data\CountryCodes;
use PayPalAdvancedCheckout\Common\Helpers;

class Address
{
    public static function get(array $order_address): array
    {
        $paypal_address = [
            'address_line_1' => Helpers::toUtf8($order_address['street_address'] ?? ''),
            'admin_area_2' => Helpers::toUtf8($order_address['city'] ?? ''),
            'admin_area_1' => Helpers::toUtf8(
                (!empty($order_address['state_code'])) ? $order_address['state_code'] : ($order_address['state'] ?? '')
            ),
            'postal_code' => str_replace(' ', '', Helpers::toUtf8($order_address['postcode'] ?? '')),
            'country_code' => CountryCodes::convertCountryCode($order_address['country']['iso_code_2'] ?? null),
        ];
        if (!empty($order_address['suburb'])) {
            $paypal_address['address_line_2'] = Helpers::toUtf8($order_address['suburb']);
        }
        return $paypal_address;
    }
}
