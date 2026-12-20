<?php
/**
 * PayPal Advanced Checkout for Zen Cart German 1.5.7k
 * Zen Cart German Specific (zencartpro adaptations) 
 * Zen Cart German Version - www.zen-cart-pro.at
 * @copyright Copyright 2026 Numinix (www.numinix.com)
 * @copyright Copyright 2026 PayPal Advanced Checkout contributors
 * @copyright Copyright 2003-2026 Zen Cart Development Team 
 * @license https://www.zen-cart-pro.at/license/3_0.txt GNU General Public License V3.0
 * @version $Id: ErrorInfo.php 2026-12-20 17:15:14Z webchills $
 */
/**
 * Holds the details of the most recent failed PayPal REST request.
 *
 * Used two ways:
 * - as the base class of the API client, which records each failure with
 *   setErrorInfo() and exposes it through getErrorInfo();
 * - by the payment modules, which keep their own instance and copy the API
 *   client's error array into it with copyErrorInfo().
 *
 * Values can also be read with array syntax ($errorInfo['name']), so the class
 * implements ArrayAccess.
 *
 * PayPal error body format: https://developer.paypal.com/api/rest/responses/ 
 */

namespace PayPalAdvancedCheckout\Common;

class ErrorInfo implements \ArrayAccess, \JsonSerializable
{
    /**
     * Keys always present, with their empty values.
     */
    public const DEFAULTS = [
        'errNum' => 0,          // HTTP status code, or a negative ERR_* code from the API client
        'errMsg' => '',         // Short description of the failure
        'curlErrno' => 0,       // cURL error number, when the transport failed
        'name' => '',           // PayPal error "name", e.g. UNPROCESSABLE_ENTITY
        'message' => '',        // PayPal error "message"
        'details' => [],        // PayPal error "details" array
        'debug_id' => '',       // PayPal "debug_id" to quote to PayPal support
    ];

    /** @var array */
    protected $errorInfo = self::DEFAULTS;

    /** @var string The last error message; mirrors $errorInfo['errMsg']. */
    protected $errMsg = '';

    public function __construct(array $info = [])
    {
        if ($info !== []) {
            $this->copyErrorInfo($info);
        }
    }

    /**
     * Records a request outcome. $response is the decoded PayPal body; for an
     * error response its keys (name, message, details, debug_id, and OAuth's
     * error/error_description) are kept alongside the standard ones.
     *
     * @param mixed $response
     */
    public function setErrorInfo(int $errNum, string $errMsg, int $curlErrno = 0, $response = []): void
    {
        $info = is_array($response) ? $response : [];
        if ($errMsg === '' && isset($info['error_description']) && is_string($info['error_description'])) {
            $errMsg = $info['error_description'];
        }
        $info['errNum'] = $errNum;
        $info['errMsg'] = $errMsg;
        $info['curlErrno'] = $curlErrno;
        $this->copyErrorInfo($info);
    }

    /**
     * Returns the error details as a plain array.
     */
    public function getErrorInfo(): array
    {
        return $this->errorInfo;
    }

    /**
     * Replaces the current values with those in $info; missing standard keys
     * revert to their defaults and any extra keys (for example
     * processor_response or payment_source) are kept.
     *
     * @param array|ErrorInfo $info
     */
    public function copyErrorInfo($info): void
    {
        if ($info instanceof self) {
            $info = $info->getErrorInfo();
        }
        $this->errorInfo = array_merge(self::DEFAULTS, is_array($info) ? $info : []);
        $this->errorInfo['errNum'] = (int)$this->errorInfo['errNum'];
        $this->errorInfo['curlErrno'] = (int)$this->errorInfo['curlErrno'];
        $this->errMsg = (string)$this->errorInfo['errMsg'];
    }

    public function reset(): void
    {
        $this->errorInfo = self::DEFAULTS;
        $this->errMsg = '';
    }

    public function resetErrorInfo(): void
    {
        $this->reset();
    }

    /**
     * True when the recorded outcome is a failure: a non-2xx status, a negative
     * client error code, a cURL error, or a PayPal error name or message.
     */
    public function hasErrorInfo(): bool
    {
        $errNum = $this->errorInfo['errNum'];
        return ($errNum !== 0 && ($errNum < 200 || $errNum > 299))
            || $this->errorInfo['curlErrno'] !== 0
            || $this->errorInfo['name'] !== ''
            || $this->errorInfo['errMsg'] !== '';
    }

    public function hasError(): bool
    {
        return $this->hasErrorInfo();
    }

    /**
     * The first "issue" code in the details array, or '' when none.
     */
    public function getIssue(): string
    {
        return (string)($this->errorInfo['details'][0]['issue'] ?? '');
    }

    public function toArray(): array
    {
        return $this->errorInfo;
    }

    public function jsonSerialize(): array
    {
        return $this->errorInfo;
    }

    public function offsetExists($offset): bool
    {
        return isset($this->errorInfo[$offset]);
    }

    #[\ReturnTypeWillChange]
    public function offsetGet($offset)
    {
        return $this->errorInfo[$offset] ?? null;
    }

    public function offsetSet($offset, $value): void
    {
        if ($offset === null) {
            $this->errorInfo[] = $value;
            return;
        }
        $this->errorInfo[$offset] = $value;
        if ($offset === 'errMsg') {
            $this->errMsg = (string)$value;
        }
    }

    public function offsetUnset($offset): void
    {
        unset($this->errorInfo[$offset]);
    }
}
