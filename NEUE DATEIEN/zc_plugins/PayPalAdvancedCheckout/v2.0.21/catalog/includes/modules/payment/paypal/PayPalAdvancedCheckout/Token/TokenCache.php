<?php
/**
 * PayPal Advanced Checkout for Zen Cart German 1.5.7k
 * Zen Cart German Specific (zencartpro adaptations) 
 * Zen Cart German Version - www.zen-cart-pro.at
 * @copyright Copyright 2026 Numinix (www.numinix.com)
 * @copyright Copyright 2026 PayPal Advanced Checkout contributors
 * @copyright Copyright 2003-2026 Zen Cart Development Team 
 * @license https://www.zen-cart-pro.at/license/3_0.txt GNU General Public License V3.0
 * @version $Id: TokenCache.php 2026-12-20 17:15:14Z webchills $
 */
/**
 * Caches PayPal OAuth 2.0 access tokens between API calls.
 *
 * Tokens are kept for the current PHP request in memory and, when a session is
 * active, in the customer's/admin's session so later page loads reuse them.
 * Each entry is keyed by environment and a hash of the client secret, so sandbox
 * and live tokens (and different credentials) never mix. A token is treated
 * as expired EXPIRY_BUFFER seconds before PayPal's expires_in elapses.
 *
 * The session copy is lightly obfuscated with a key derived from the client
 * secret, so it cannot be read from a session dump without the secret.
 *
 * Token endpoint: https://developer.paypal.com/api/rest/authentication/
 * 
 */

namespace PayPalAdvancedCheckout\Token;

class TokenCache
{
    public const EXPIRY_BUFFER = 120;
    protected const SESSION_KEY = 'PayPalAdvancedCheckoutTokens';

    /** @var array<string, array{token: string, expires: int}> */
    protected static array $memory = [];

    protected string $cacheKey;
    protected string $cipherKey;

    /**
     * @param string $clientSecret The REST app's client secret; keys the cache and the session cipher.
     * @param string $environment  'live' or 'sandbox'.
     */
    public function __construct(string $clientSecret, string $environment = 'sandbox')
    {
        $this->cacheKey = $environment . '-' . substr(hash('sha256', $clientSecret), 0, 16);
        $this->cipherKey = hash('sha256', $environment . '|' . $clientSecret, true);
    }

    /**
     * Returns the cached token, or '' when none is cached or it is about to expire.
     */
    public function get(): string
    {
        $entry = self::$memory[$this->cacheKey] ?? null;
        if ($entry === null && $this->sessionAvailable() && isset($_SESSION[self::SESSION_KEY][$this->cacheKey])) {
            $stored = $_SESSION[self::SESSION_KEY][$this->cacheKey];
            $token = $this->decode((string)($stored['token'] ?? ''));
            if ($token !== '') {
                $entry = ['token' => $token, 'expires' => (int)($stored['expires'] ?? 0)];
                self::$memory[$this->cacheKey] = $entry;
            }
        }

        if ($entry === null || $entry['expires'] <= time()) {
            $this->clear();
            return '';
        }
        return $entry['token'];
    }

    /**
     * Stores $token, valid for $expiresIn seconds as reported by PayPal.
     */
    public function save(string $token, int $expiresIn): void
    {
        $expires = time() + max(0, $expiresIn - self::EXPIRY_BUFFER);
        self::$memory[$this->cacheKey] = ['token' => $token, 'expires' => $expires];
        if ($this->sessionAvailable()) {
            $_SESSION[self::SESSION_KEY][$this->cacheKey] = [
                'token' => $this->encode($token),
                'expires' => $expires,
            ];
        }
    }

    public function clear(): void
    {
        unset(self::$memory[$this->cacheKey]);
        if ($this->sessionAvailable()) {
            unset($_SESSION[self::SESSION_KEY][$this->cacheKey]);
        }
    }

    protected function sessionAvailable(): bool
    {
        return session_status() === PHP_SESSION_ACTIVE && isset($_SESSION) && is_array($_SESSION);
    }

    protected function encode(string $token): string
    {
        if (function_exists('openssl_encrypt')) {
            $iv = random_bytes(16);
            $cipher = openssl_encrypt($token, 'aes-256-cbc', $this->cipherKey, OPENSSL_RAW_DATA, $iv);
            if ($cipher !== false) {
                return 'v1:' . base64_encode($iv . $cipher);
            }
        }
        // No OpenSSL: keep the token in memory only.
        return '';
    }

    protected function decode(string $stored): string
    {
        if (strpos($stored, 'v1:') !== 0 || !function_exists('openssl_decrypt')) {
            return '';
        }
        $raw = base64_decode(substr($stored, 3), true);
        if ($raw === false || strlen($raw) <= 16) {
            return '';
        }
        $plain = openssl_decrypt(substr($raw, 16), 'aes-256-cbc', $this->cipherKey, OPENSSL_RAW_DATA, substr($raw, 0, 16));
        return ($plain === false) ? '' : $plain;
    }
}
