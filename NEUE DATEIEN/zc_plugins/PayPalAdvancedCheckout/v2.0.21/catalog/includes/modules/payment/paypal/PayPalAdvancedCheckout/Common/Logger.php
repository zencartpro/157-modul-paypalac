<?php
/**
 * PayPal Advanced Checkout for Zen Cart German 1.5.7k
 * Zen Cart German Specific (zencartpro adaptations) 
 * Zen Cart German Version - www.zen-cart-pro.at
 * @copyright Copyright 2026 Numinix (www.numinix.com)
 * @copyright Copyright 2026 PayPal Advanced Checkout contributors
 * @copyright Copyright 2003-2026 Zen Cart Development Team 
 * @license https://www.zen-cart-pro.at/license/3_0.txt GNU General Public License V3.0
 * @version $Id: Logger.php 2026-12-20 17:15:14Z webchills $
 */
/**
 * Debug-log writer for PayPal Advanced Checkout.
 *
 * Messages go to DIR_FS_LOGS/paypalac[-channel]-YYYYMMDD.log. write() only
 * writes once enableDebug() has been called (the module's "Log File" and
 * "Log and Email" settings); writeAlways() writes regardless.
 *
 * logJSON() pretty-prints arrays for the log with card numbers, security codes,
 * secrets and tokens masked.
 * 
 */

namespace PayPalAdvancedCheckout\Common;

class Logger
{
    /**
     * Keys whose values are replaced entirely.
     */
    protected const REDACT_KEYS = [
        'security_code', 'cvv', 'cvv2', 'cvc', 'cc_cvv', 'cc_code', 'card_cvv', 'card_code',
        'access_token', 'refresh_token', 'id_token', 'client_secret', 'secret',
        'authorization', 'password', 'php-auth-pw', 'transmission_sig',
    ];

    /**
     * Keys whose values keep only their last four characters.
     */
    protected const PARTIAL_KEYS = [
        'number', 'card_number', 'cc_number', 'account_number', 'client_id', 'clientid',
    ];

    protected static bool $debug = false;
    protected string $channel;
    protected static string $requestId = '';

    public function __construct(string $channel = '')
    {
        $this->channel = preg_replace('/[^a-z0-9_-]/i', '', $channel) ?? '';
        if (self::$requestId === '') {
            self::$requestId = substr(bin2hex(random_bytes(4)), 0, 8);
        }
    }

    public function enableDebug(): void
    {
        self::$debug = true;
    }

    public function disableDebug(): void
    {
        self::$debug = false;
    }

    public function isDebugEnabled(): bool
    {
        return self::$debug;
    }

    /**
     * Writes $message when debug logging is enabled.
     *
     * @param bool   $includeTimestamp prefix the entry with the date/time and request marker
     * @param string $separator        'before' or 'after' adds a blank separator line on that side
     */
    public function write(string $message, bool $includeTimestamp = false, string $separator = ''): void
    {
        if (self::$debug === false) {
            return;
        }
        $this->append($message, $includeTimestamp, $separator);
    }

    /**
     * Writes $message whether or not debug logging is enabled.
     */
    public function writeAlways(string $message, bool $includeTimestamp = true, string $separator = ''): void
    {
        $this->append($message, $includeTimestamp, $separator);
    }

    public function getLogFilename(): string
    {
        $dir = defined('DIR_FS_LOGS') ? rtrim((string)DIR_FS_LOGS, '/\\') : sys_get_temp_dir();
        $name = 'paypalac' . ($this->channel !== '' ? '-' . $this->channel : '');
        return $dir . '/' . $name . '-' . date('Ymd') . '.log';
    }

    protected function append(string $message, bool $includeTimestamp, string $separator): void
    {
        $entry = $includeTimestamp
            ? '[' . date('Y-m-d H:i:s') . ' #' . self::$requestId . '] ' . $message
            : $message;
        $entry = rtrim($entry) . "\n";
        if ($separator === 'before') {
            $entry = "\n" . $entry;
        } elseif ($separator === 'after') {
            $entry .= "\n";
        }

        $file = $this->getLogFilename();
        $dir = dirname($file);
        if (!is_dir($dir) || !is_writable($dir)) {
            return;
        }
        @error_log($entry, 3, $file);
    }

    /**
     * Returns $data as pretty-printed JSON with sensitive values masked.
     * Non-array values are encoded as they are.
     */
    public static function logJSON($data): string
    {
        if (is_object($data)) {
            $data = ($data instanceof \JsonSerializable) ? $data->jsonSerialize() : get_object_vars($data);
        }
        if (is_array($data)) {
            $data = self::mask($data);
        }
        $json = json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PARTIAL_OUTPUT_ON_ERROR);
        return ($json === false) ? var_export($data, true) : $json;
    }

    /**
     * Recursively masks sensitive values in $data.
     */
    public static function mask(array $data): array
    {
        foreach ($data as $key => $value) {
            $lowerKey = is_string($key) ? strtolower($key) : '';
            if (is_array($value)) {
                $data[$key] = self::mask($value);
                continue;
            }
            if (is_object($value)) {
                $data[$key] = self::mask(($value instanceof \JsonSerializable) ? (array)$value->jsonSerialize() : get_object_vars($value));
                continue;
            }
            if ($value === null || $value === '' || $lowerKey === '') {
                continue;
            }
            if (self::keyMatchesAny($lowerKey, self::REDACT_KEYS)) {
                $data[$key] = '********';
            } elseif (self::keyMatchesAny($lowerKey, self::PARTIAL_KEYS)) {
                $string = (string)$value;
                $data[$key] = (strlen($string) > 4) ? str_repeat('*', strlen($string) - 4) . substr($string, -4) : '****';
            }
        }
        return $data;
    }

    /**
     * Match exact sensitive keys as well as module-prefixed variants such as
     * paypalac_cc_number, ppac_cc_cvv and paypalac_cc_code.
     */
    protected static function keyMatchesAny(string $lowerKey, array $sensitiveKeys): bool
    {
        foreach ($sensitiveKeys as $sensitiveKey) {
            if ($lowerKey === $sensitiveKey) {
                return true;
            }
            if (preg_match('/(?:^|[^a-z0-9])' . preg_quote($sensitiveKey, '/') . '$/', $lowerKey) === 1) {
                return true;
            }
        }
        return false;
    }
}
