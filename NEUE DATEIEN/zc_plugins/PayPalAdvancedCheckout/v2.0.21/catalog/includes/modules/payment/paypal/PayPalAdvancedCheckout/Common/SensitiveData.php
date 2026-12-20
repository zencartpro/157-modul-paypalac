<?php
/**
 * PayPal Advanced Checkout for Zen Cart German 1.5.7k
 * Zen Cart German Specific (zencartpro adaptations) 
 * Zen Cart German Version - www.zen-cart-pro.at
 * @copyright Copyright 2026 Numinix (www.numinix.com)
 * @copyright Copyright 2026 PayPal Advanced Checkout contributors
 * @copyright Copyright 2003-2026 Zen Cart Development Team 
 * @license https://www.zen-cart-pro.at/license/3_0.txt GNU General Public License V3.0
 * @version $Id: SensitiveData.php 2026-12-20 17:15:14Z webchills $
 */
/**
 * Helpers for keeping PAN/CVV data out of session storage and logs.
 * 
 */

namespace PayPalAdvancedCheckout\Common;

class SensitiveData
{
    /**
     * Remove card-number and card-security-code fields recursively from a
     * request bag before it is persisted in the database-backed Zen Cart session.
     * Expiry/cardholder metadata is not PAN/CVV and is retained for checkout replay.
     */
    public static function sanitizePostedData(array $post): array
    {
        $clean = [];
        foreach ($post as $key => $value) {
            if (is_string($key) && self::isCardSecretKey($key)) {
                continue;
            }
            $clean[$key] = is_array($value) ? self::sanitizePostedData($value) : $value;
        }
        return $clean;
    }

    public static function isCardSecretKey(string $key): bool
    {
        $key = strtolower($key);
        return preg_match('/(?:cc_number|cc_cvv|cc_code|card_number|card_cvv|card_code|security_code|(?:^|_)cvv(?:$|_)|(?:^|_)cvc(?:$|_)|(?:^|_)cvv2(?:$|_))/i', $key) === 1;
    }
}
