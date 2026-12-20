<?php
/**
 * PayPal Advanced Checkout for Zen Cart German 1.5.7k
 * Zen Cart German Specific (zencartpro adaptations) 
 * Zen Cart German Version - www.zen-cart-pro.at
 * @copyright Copyright 2026 Numinix (www.numinix.com)
 * @copyright Copyright 2026 PayPal Advanced Checkout contributors
 * @copyright Copyright 2003-2026 Zen Cart Development Team 
 * @license https://www.zen-cart-pro.at/license/3_0.txt GNU General Public License V3.0
 * @version $Id: Helpers.php 2026-12-20 17:15:14Z webchills $
 */
/**
 * Small stateless helpers shared by the PayPal Advanced Checkout classes.
 * 
 */

namespace PayPalAdvancedCheckout\Common;

class Helpers
{
    /**
     * Returns $value as UTF-8. Zen Cart stores may use a legacy single-byte
     * CHARSET; PayPal requires UTF-8 JSON.
     */
    public static function toUtf8($value): string
    {
        $value = (string)$value;
        if ($value === '' || preg_match('//u', $value) === 1) {
            return $value;
        }

        $from = (defined('CHARSET') && strcasecmp((string)CHARSET, 'utf-8') !== 0) ? (string)CHARSET : 'ISO-8859-1';
        if (function_exists('mb_convert_encoding')) {
            $converted = @mb_convert_encoding($value, 'UTF-8', $from);
            if (is_string($converted)) {
                return $converted;
            }
        }
        if (function_exists('iconv')) {
            $converted = @iconv($from, 'UTF-8//IGNORE', $value);
            if (is_string($converted)) {
                return $converted;
            }
        }

        // Last resort: drop the bytes that are not 7-bit ASCII.
        return preg_replace('/[\x80-\xFF]/', '', $value) ?? '';
    }

    /**
     * Converts a PayPal RFC 3339 timestamp (e.g. 2026-01-15T18:04:05Z) to the
     * store's local 'Y-m-d H:i:s' database format. An empty or unparseable
     * value returns the current time.
     */
    public static function convertPayPalDatePay2Db(?string $paypalDate): string
    {
        $paypalDate = trim((string)$paypalDate);
        if ($paypalDate !== '') {
            try {
                $date = new \DateTime($paypalDate);
                $date->setTimezone(new \DateTimeZone(date_default_timezone_get()));
                return $date->format('Y-m-d H:i:s');
            } catch (\Exception $e) {
                // fall through
            }
        }
        return date('Y-m-d H:i:s');
    }

    /**
     * Converts a database 'Y-m-d H:i:s' value to the RFC 3339 UTC form PayPal uses.
     */
    public static function convertDbDate2PayPal(?string $dbDate): string
    {
        try {
            $date = new \DateTime((string)$dbDate);
        } catch (\Exception $e) {
            $date = new \DateTime();
        }
        $date->setTimezone(new \DateTimeZone('UTC'));
        return $date->format('Y-m-d\TH:i:s\Z');
    }

    /**
     * Whole days from now until $dbDate (rounded up); 0 once the date has passed.
     * Used for authorization settlement windows.
     */
    public static function getDaysTo(?string $dbDate): int
    {
        $target = strtotime((string)$dbDate);
        if ($target === false) {
            return 0;
        }
        $seconds = $target - time();
        return ($seconds <= 0) ? 0 : (int)ceil($seconds / 86400);
    }

    /**
     * Whole days elapsed since $dbDate (rounded down); 0 for future or invalid dates.
     */
    public static function getDaysFrom(?string $dbDate): int
    {
        $start = strtotime((string)$dbDate);
        if ($start === false) {
            return 0;
        }
        $seconds = time() - $start;
        return ($seconds <= 0) ? 0 : (int)floor($seconds / 86400);
    }

    /**
     * A short, ASCII-only tag built from the signed-in customer's last (or first)
     * name, used to make invoice ids easier to recognize. Never longer than
     * 10 characters; 'GUEST' when no name is known.
     */
    public static function getCustomerNameSuffix(): string
    {
        $name = (string)($_SESSION['customer_last_name'] ?? '');
        if ($name === '') {
            $name = (string)($_SESSION['customer_first_name'] ?? '');
        }
        $name = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', self::toUtf8($name)) ?? '');
        return ($name === '') ? 'GUEST' : substr($name, 0, 10);
    }

    /**
     * Recursively converts every string in $value to valid UTF-8 so that
     * json_encode() cannot fail on stray legacy-charset bytes.
     *
     * @param mixed $value
     * @return mixed
     */
    public static function sanitizeForJson($value)
    {
        if (is_array($value)) {
            $clean = [];
            foreach ($value as $key => $item) {
                $clean[is_string($key) ? self::toUtf8($key) : $key] = self::sanitizeForJson($item);
            }
            return $clean;
        }
        if (is_string($value)) {
            return self::toUtf8($value);
        }
        if (is_float($value) && !is_finite($value)) {
            return 0;
        }
        return $value;
    }

    /**
     * JSON-encodes a request body for PayPal, or returns null when the data
     * cannot be encoded even after UTF-8 sanitizing.
     */
    public static function jsonEncodePayload(array $payload): ?string
    {
        $json = json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        if ($json === false) {
            $json = json_encode(self::sanitizeForJson($payload), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        }
        return ($json === false) ? null : $json;
    }

    /**
     * Converts $value to UTF-8 and limits it to $maxLength characters.
     */
    public static function truncateUtf8($value, int $maxLength): string
    {
        return self::truncate(self::toUtf8($value), $maxLength);
    }

    /**
     * Trims $value to at most $maxLength characters (multi-byte safe).
     */
    public static function truncate(string $value, int $maxLength): string
    {
        $value = trim($value);
        if (function_exists('mb_substr')) {
            return mb_substr($value, 0, $maxLength, 'UTF-8');
        }
        return substr($value, 0, $maxLength);
    }

    /**
     * Keeps only the digits of a telephone number, as PayPal's
     * phone.phone_number.national_number field requires (1 to 14 digits).
     */
    public static function digitsOnly(?string $value, int $maxLength = 14): string
    {
        $digits = preg_replace('/\D/', '', (string)$value) ?? '';
        return substr($digits, 0, $maxLength);
    }

    /**
     * Returns the href of the first link whose rel matches one of $rels.
     */
    public static function findLink(array $links, array $rels): string
    {
        foreach ($links as $link) {
            if (in_array($link['rel'] ?? '', $rels, true) && !empty($link['href'])) {
                return (string)$link['href'];
            }
        }
        return '';
    }
}
