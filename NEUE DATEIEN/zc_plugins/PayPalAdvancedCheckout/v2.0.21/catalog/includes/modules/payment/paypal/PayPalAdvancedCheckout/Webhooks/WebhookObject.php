<?php
/**
 * PayPal Advanced Checkout for Zen Cart German 1.5.7k
 * Zen Cart German Specific (zencartpro adaptations) 
 * Zen Cart German Version - www.zen-cart-pro.at
 * @copyright Copyright 2026 Numinix (www.numinix.com)
 * @copyright Copyright 2026 PayPal Advanced Checkout contributors
 * @copyright Copyright 2003-2026 Zen Cart Development Team 
 * @license https://www.zen-cart-pro.at/license/3_0.txt GNU General Public License V3.0
 * @version $Id: WebhookObject.php 2026-12-20 17:15:14Z webchills $
 */
/**
 * PayPal Advanced Checkout Webhook Object
 * This class is just a model to hold all the content of the incoming webhook data
 * 
 */

namespace PayPalAdvancedCheckout\Webhooks;

class WebhookObject
{
    /**
     * @var array
     */
    protected $jsonBody = [];

    /**
     * @var string
     */
    protected $method;

    /**
     * @var array
     */
    protected $headers = [];

    /**
     * @var string
     */
    protected $rawBody = '';

    /**
     * @var string
     */
    protected $userAgent = '';

    /**
     * @var array
     */
    protected $metadata = [];

    public function __construct(
        string $method, // request method
        array $headers, // request headers
        string $rawBody = '', // request body, unaltered
        string $userAgent = '', // request User Agent
        array $metadata = [] // optional misc meta info
    ) {
        $this->method = $method;
        $this->headers = $headers;
        $this->rawBody = $rawBody;
        $this->userAgent = $userAgent;
        $this->metadata = $metadata;

        if (empty($this->rawBody)) {
            return;
        }
        // a non-JSON body made getJsonBody(): array return null (fatal TypeError)
        $decoded = \json_decode($this->rawBody, true);
        $this->jsonBody = is_array($decoded) ? $decoded : [];
    }

    /**
     * The decoded JSON body; an empty array when the body was empty or not JSON.
     */
    public function getJsonBody(): array
    {
        return $this->jsonBody;
    }

    /**
     * The HTTP request method, e.g. POST.
     */
    public function getMethod(): string
    {
        return $this->method;
    }

    /**
     * The request headers as received (names in their original case).
     */
    public function getHeaders(): array
    {
        return $this->headers;
    }

    /**
     * The request body exactly as received; signature checks must use this, not a re-encoding.
     */
    public function getRawBody(): string
    {
        return $this->rawBody;
    }

    public function getUserAgent(): string
    {
        return $this->userAgent;
    }

    public function getMetadata(): array
    {
        return $this->metadata;
    }
}
