<?php
/**
 * PayPal Advanced Checkout for Zen Cart German 1.5.7k
 * Zen Cart German Specific (zencartpro adaptations) 
 * Zen Cart German Version - www.zen-cart-pro.at
 * @copyright Copyright 2026 Numinix (www.numinix.com)
 * @copyright Copyright 2026 PayPal Advanced Checkout contributors
 * @copyright Copyright 2003-2026 Zen Cart Development Team 
 * @license https://www.zen-cart-pro.at/license/3_0.txt GNU General Public License V3.0
 * @version $Id: PayPalAdvancedCheckoutApi.php 2026-12-20 17:15:14Z webchills $
 */
/**
 * PayPalAdvancedCheckoutApi.php communications class for the PayPal Advanced Checkout payment module
 *
 * Applicable PayPal documentation:
 *
 * - https://developer.paypal.com/docs/checkout/advanced/processing/
 * - https://stackoverflow.com/questions/14451401/how-do-i-make-a-patch-request-in-php-using-curl
 * - https://developer.paypal.com/docs/checkout/standard/customize/
 * 
 */
namespace PayPalAdvancedCheckout\Api;

use PayPalAdvancedCheckout\Common\ErrorInfo;
use PayPalAdvancedCheckout\Common\Helpers;
use PayPalAdvancedCheckout\Common\Logger;
use PayPalAdvancedCheckout\Common\PayPalShippingCarriers;
use PayPalAdvancedCheckout\Token\TokenCache;

/**
 * PayPal REST API (see https://developer.paypal.com/api/rest/)
 */
class PayPalAdvancedCheckoutApi extends ErrorInfo
{
    // -----
    // Constants used to set the class variable errorInfo['errNum'].
    //
    public const ERR_NO_ERROR      = 0;    //-No error occurred, initial value

    public const ERR_NO_CHANNEL    = -1;   //-Set if the curl_init fails; no other requests are honored
    public const ERR_CURL_ERROR    = -2;   //-Set if the curl_exec fails.  The curlErrno variable contains the curl_errno and errMsg contains curl_error

    // -----
    // PayPal Orders v2 / Payments v2 status values.
    //
    public const STATUS_CREATED = 'CREATED';
    public const STATUS_SAVED = 'SAVED';
    public const STATUS_APPROVED = 'APPROVED';
    public const STATUS_PAYER_ACTION_REQUIRED = 'PAYER_ACTION_REQUIRED';
    public const STATUS_COMPLETED = 'COMPLETED';
    public const STATUS_CAPTURED = 'CAPTURED';
    public const STATUS_PENDING = 'PENDING';
    public const STATUS_REFUNDED = 'REFUNDED';
    public const STATUS_PARTIALLY_REFUNDED = 'PARTIALLY_REFUNDED';

    // -----
    // Constants that define the test and production endpoints for the API requests.
    //
    protected const ENDPOINT_SANDBOX = 'https://api-m.sandbox.paypal.com/';
    protected const ENDPOINT_PRODUCTION = 'https://api-m.paypal.com/';

    // -----
    // The webhook event types the store subscribes to at PayPal
    // (names from https://developer.paypal.com/api/rest/webhooks/event-names/).  Each one is
    // handled by the Webhooks\Events class of the same name in StudlyCase.
    // registerAndUpdateSubscribedWebhooks() compares this list, order aside, with PayPal's
    // registration and updates the registration when they differ.
    //
    /** @var array */
    protected $webhooksToRegister = [
        // Checkout payments.
        'CHECKOUT.PAYMENT-APPROVAL.REVERSED',
        'PAYMENT.AUTHORIZATION.VOIDED',
        'PAYMENT.CAPTURE.COMPLETED',
        'PAYMENT.CAPTURE.DECLINED',
        'PAYMENT.CAPTURE.PENDING',
        'PAYMENT.CAPTURE.REFUNDED',
        'PAYMENT.CAPTURE.REVERSED',

        // A vaulted (saved) payment method changed.
        'VAULT.PAYMENT-TOKEN.UPDATED',

        // PayPal-managed subscriptions: status changes update the store's
        // paypal_subscriptions row.
        'BILLING.SUBSCRIPTION.ACTIVATED',
        'BILLING.SUBSCRIPTION.CANCELLED',
        'BILLING.SUBSCRIPTION.EXPIRED',
        'BILLING.SUBSCRIPTION.PAYMENT.FAILED',
        'BILLING.SUBSCRIPTION.SUSPENDED',

        // Each billing cycle of a PayPal-managed subscription arrives as a v1 sale (with the
        // subscription's I-... id in billing_agreement_id).  The handlers record each cycle as
        // its own store order, so it can be refunded from the admin like any other order.
        'PAYMENT.SALE.COMPLETED',
        'PAYMENT.SALE.REFUNDED',
        'PAYMENT.SALE.REVERSED',
    ];
    /**
     * Variables associated with interface logging;
     *
     * @log Logger object, logs debug tracing information.
     */
    /** @var Logger */
    protected $log;
    /**
     * Variables associated with interface logging;
     *
     * @token TokenCache object, caches any access-token retrieved from PayPal.
     */
    /** @var TokenCache */
    protected $tokenCache;
    /**
     * Sandbox or production? Set during class construction.
     */
    /** @var string */
    protected $endpoint;
    /**
     * Indicates which environment (live or sandbox) the instance is using.
     */
    /** @var string */
    protected $environmentType = 'sandbox';
    /**
     * OAuth client id and secret, set during class construction.
     */
    /** @var string */
    private $clientId;
    /** @var string */
    private $clientSecret;
    /**
     * Optional PayPal partner attribution identifier.  It is intentionally blank by
     * default; stores or integration partners can supply their own identifier through
     * the module configuration.
     */
    public const PARTNER_ATTRIBUTION_ID = '';

    public static function getPartnerAttributionId(): string
    {
        $configured = defined('MODULE_PAYMENT_PAYPALAC_PARTNER_ATTRIBUTION_ID')
            ? (string)constant('MODULE_PAYMENT_PAYPALAC_PARTNER_ATTRIBUTION_ID')
            : self::PARTNER_ATTRIBUTION_ID;

        return trim($configured);
    }

    /**
     * The CURL channel, initialized during construction.
     */
    protected $ch = false;

    /**
     * Options for cURL. Defaults to preferred (constant) options.  Used by
     * the curlGet and curlPost methods.
     */
    /** @var array */
    protected $curlOptions = [
        CURLOPT_RETURNTRANSFER => true,     //-Return the response body from curl_exec
        CURLOPT_CONNECTTIMEOUT => 15,       //-Seconds allowed to connect to PayPal
        CURLOPT_TIMEOUT => 45,              //-Seconds allowed for the whole request
        CURLOPT_FOLLOWLOCATION => false,    //-PayPal's REST API does not redirect
        CURLOPT_SSL_VERIFYPEER => true,     //-Always verify PayPal's certificate ...
        CURLOPT_SSL_VERIFYHOST => 2,        //- ... and that it matches the host name
        CURLOPT_USERAGENT => 'Zen Cart PayPal Advanced Checkout',
    ];
    /**
     * Contains the (optional) HTTP Header's PayPal-Request-Id value;
     * required for payments with a payment_source *other than* paypal
     * (the default).  See https://developer.paypal.com/api/rest/requests/#http-request-headers
     * for additional information.
     */
    /** @var string */
    protected $paypalRequestId = '';
    /**
     * Contains an (optional) "Mock Response" to be included in the HTTP
     * header's PayPal-Mock-Response value, enabling testing to be performed
     * for error responses; see the above link for additional information.
     */
    /** @var string */
    protected $paypalMockResponse = '';
    /**
     * A binary flag that indicates whether/not the caller wants to keep the 'links' returned
     * by the various PayPal responses.
     */
    /** @var bool */
    protected $keepTxnLinks = false; // -----
    // Class constructor, saves endpoint (live vs. sandbox), clientId and clientSecret
    //
    public function __construct(string $endpoint_type, string $client_id = '', string $client_secret = '')
    {
        parent::__construct();

        $this->environmentType = $this->resolveEnvironmentType($endpoint_type);
        [$configuredClientId, $configuredClientSecret] = $this->getConfiguredCredentials($this->environmentType);

        $client_id = ($client_id !== '') ? $client_id : $configuredClientId;
        $client_secret = ($client_secret !== '') ? $client_secret : $configuredClientSecret;

        $this->endpoint = ($this->environmentType === 'live') ? self::ENDPOINT_PRODUCTION : self::ENDPOINT_SANDBOX;
        $this->clientId = $client_id;
        $this->clientSecret = $client_secret;

        $this->ch = curl_init();
        if ($this->ch === false) {
            $this->setErrorInfo(self::ERR_NO_CHANNEL, 'Unable to initialize the CURL channel.');
            trigger_error($this->errMsg, E_USER_WARNING);
        }

        $this->log = new Logger();
        $this->tokenCache = new TokenCache($client_secret, $this->environmentType);

        if ($client_id === '' || $client_secret === '') {
            $this->log->write(
                sprintf(
                    "PayPalAdvancedCheckoutApi::__construct: REST credentials for the %s environment are not fully configured.",
                    $this->environmentType
                )
            );
        }
    }

    // ----
    // Class destructor, close the CURL channel if the channel's open (i.e. not false).  Also an 'alias' for the
    // public 'close' method.
    //
    public function __destruct()
    {
        $this->close();
    }
    public function close()
    {
        if ($this->ch !== false) {
            // curl_close() is a no-op since PHP 8.0 and deprecated in 8.5.
            // Dropping the handle reference is enough to release the resource.
            $this->ch = false;
        }
    }

    public function setPayPalRequestId(string $request_id)
    {
        $this->paypalRequestId = $request_id;
    }

    public function setPayPalMockResponse(string $mock_response)
    {
        $this->paypalMockResponse = $mock_response;
    }

    // -----
    // PayPal FraudNet session identifier (the FraudNet "f" parameter). The storefront's
    // checkout pages load FraudNet with this value and the same value is sent as the
    // PayPal-Client-Metadata-Id header on order create/capture/authorize, so PayPal's
    // risk model can tie the payment to the shopper's browser/device data.
    //
    // Returns an empty string outside a storefront session or, when $create is false,
    // if no checkout page has rendered FraudNet yet.
    //
    public static function getFraudNetSessionId(bool $create = false): string
    {
        if ((defined('IS_ADMIN_FLAG') && IS_ADMIN_FLAG === true) || !isset($_SESSION) || !is_array($_SESSION)) {
            return '';
        }
        $fraudnet_id = $_SESSION['PayPalAdvancedCheckout']['FraudNetId'] ?? '';
        if (!is_string($fraudnet_id) || preg_match('/^[a-f0-9]{32}$/', $fraudnet_id) !== 1) {
            if ($create === false) {
                return '';
            }
            $fraudnet_id = bin2hex(random_bytes(16));
            $_SESSION['PayPalAdvancedCheckout']['FraudNetId'] = $fraudnet_id;
        }
        return $fraudnet_id;
    }

    public function setKeepTxnLinks(bool $keep_links)
    {
        $this->keepTxnLinks = $keep_links;
    }

    public function getEnvironmentType(): string
    {
        return $this->environmentType;
    }

    protected function resolveEnvironmentType(string $endpoint_type): string
    {
        $endpoint_type = strtolower($endpoint_type);
        if ($endpoint_type === 'live' || $endpoint_type === 'sandbox') {
            return $endpoint_type;
        }

        if (defined('MODULE_PAYMENT_PAYPALAC_SERVER')) {
            $configured = strtolower((string)MODULE_PAYMENT_PAYPALAC_SERVER);
            if ($configured === 'live') {
                return 'live';
            }
        }

        return 'sandbox';
    }

    protected function getConfiguredCredentials(string $environment): array
    {
        if ($environment === 'live') {
            $client_id = defined('MODULE_PAYMENT_PAYPALAC_CLIENTID_L') ? (string)MODULE_PAYMENT_PAYPALAC_CLIENTID_L : '';
            $client_secret = defined('MODULE_PAYMENT_PAYPALAC_SECRET_L') ? (string)MODULE_PAYMENT_PAYPALAC_SECRET_L : '';
        } else {
            $client_id = defined('MODULE_PAYMENT_PAYPALAC_CLIENTID_S') ? (string)MODULE_PAYMENT_PAYPALAC_CLIENTID_S : '';
            $client_secret = defined('MODULE_PAYMENT_PAYPALAC_SECRET_S') ? (string)MODULE_PAYMENT_PAYPALAC_SECRET_S : '';
        }

        return [trim($client_id), trim($client_secret)];
    }

    // ===== Start Token-required Methods =====

    public function createOrder(array $order_request)
    {
        $this->log->write('==> Start createOrder', true);
        $response = $this->curlPost('v2/checkout/orders', $order_request);
        $this->log->write("==> End createOrder", true);
        return $response;
    }

    public function createProduct(array $product_request)
    {
        $this->log->write('==> Start createProduct', true);
        $response = $this->curlPost('v1/catalogs/products', $product_request);
        $this->log->write('==> End createProduct', true);
        return $response;
    }

    public function createPlan(array $plan_request)
    {
        $this->log->write('==> Start createPlan', true);
        $response = $this->curlPost('v1/billing/plans', $plan_request);
        $this->log->write('==> End createPlan', true);
        return $response;
    }

    public function activatePlan(string $plan_id)
    {
        $this->log->write('==> Start activatePlan', true);
        $plan_id = trim($plan_id);
        if ($plan_id === '') {
            $this->setErrorInfo(self::ERR_CURL_ERROR, 'Plan ID is required for activatePlan.');
            $this->log->write('Missing plan identifier for activatePlan.', true);
            return false;
        }
        $response = $this->curlPost('v1/billing/plans/' . rawurlencode($plan_id) . '/activate', []);
        $this->log->write('==> End activatePlan', true);
        return $response;
    }

    public function createSubscription(array $subscription_request)
    {
        $this->log->write('==> Start createSubscription', true);
        $response = $this->curlPost('v1/billing/subscriptions', $subscription_request);
        $this->log->write('==> End createSubscription', true);
        return $response;
    }

    public function getSubscription(string $subscription_id)
    {
        $this->log->write('==> Start getSubscription', true);
        $subscription_id = trim($subscription_id);
        if ($subscription_id === '') {
            $this->setErrorInfo(self::ERR_CURL_ERROR, 'Subscription ID is required for getSubscription.');
            $this->log->write('Subscription identifier missing for getSubscription.', true);
            return false;
        }
        $response = $this->curlGet('v1/billing/subscriptions/' . rawurlencode($subscription_id));
        $this->log->write('==> End getSubscription', true);
        return $response;
    }

    public function cancelSubscription(string $subscription_id, $payload = [])
    {
        return $this->updateSubscriptionStatus('cancel', $subscription_id, $payload);
    }

    public function suspendSubscription(string $subscription_id, $payload = [])
    {
        return $this->updateSubscriptionStatus('suspend', $subscription_id, $payload);
    }

    public function activateSubscription(string $subscription_id, $payload = [])
    {
        return $this->updateSubscriptionStatus('activate', $subscription_id, $payload);
    }

    protected function updateSubscriptionStatus(string $action, string $subscription_id, $payload)
    {
        $this->log->write("==> Start {$action}Subscription", true);
        $subscription_id = trim($subscription_id);
        if ($subscription_id === '') {
            $this->setErrorInfo(self::ERR_CURL_ERROR, sprintf('Subscription ID is required for %sSubscription.', $action));
            $this->log->write('Subscription identifier missing for status update.', true);
            return false;
        }

        $requestPayload = $this->normalizeSubscriptionStatusPayload($payload, $action);
        $endpoint = sprintf('v1/billing/subscriptions/%s/%s', rawurlencode($subscription_id), $action);
        $response = $this->curlPost($endpoint, $requestPayload);
        $this->log->write("==> End {$action}Subscription", true);
        return $response;
    }

    protected function normalizeSubscriptionStatusPayload($payload, string $action): array
    {
        if (is_string($payload) && $payload !== '') {
            return ['reason' => $payload];
        }
        if (is_array($payload) && !empty($payload)) {
            return $payload;
        }

        switch ($action) {
            case 'suspend':
                $reason = 'Suspended by merchant.';
                break;
            case 'activate':
                $reason = 'Reactivated by merchant.';
                break;
            case 'cancel':
            default:
                $reason = 'Cancelled by merchant.';
                break;
        }

        return ['reason' => $reason];
    }

    public function getOrderStatus(string $paypal_id)
    {
        $this->log->write('==> Start getOrderStatus', true);
        $response = $this->curlGet("v2/checkout/orders/$paypal_id");
        $this->log->write("==> End getOrderStatus", true);
        return $response;
    }

    public function confirmPaymentSource(string $paypal_id, array $payment_source)
    {
        $this->log->write('==> Start confirmPaymentSource', true);
        $paypal_options = [
            'payment_source' => $payment_source,
        ];
        $response = $this->curlPost("v2/checkout/orders/$paypal_id/confirm-payment-source", $paypal_options);
        $this->log->write("==> End confirmPaymentSource", true);
        return $response;
    }

    public function captureOrder(string $paypal_id)
    {
        $this->log->write('==> Start captureOrder', true);
        $response = $this->curlPost("v2/checkout/orders/$paypal_id/capture");
        $this->log->write("==> End captureOrder", true);
        return $response;
    }

    public function authorizeOrder(string $paypal_id)
    {
        $this->log->write('==> Start authorizeOrder', true);
        $response = $this->curlPost("v2/checkout/orders/$paypal_id/authorize");
        $this->log->write("==> End authorizeOrder", true);
        return $response;
    }

    public function getAuthorizationStatus(string $paypal_auth_id)
    {
        $this->log->write('==> Start getAuthorizationStatus', true);
        $response = $this->curlGet("v2/payments/authorizations/$paypal_auth_id");
        $this->log->write("==> End getAuthorizationStatus\n", true);
        return $response;
    }

    public function capturePaymentRemaining(string $paypal_auth_id, string $invoice_id, string $payer_note, bool $final_capture)
    {
        $this->log->write("==> Start capturePaymentRemaining($paypal_auth_id, $invoice_id, $payer_note, $final_capture)", true);
        $parameters = [
            'invoice_id' => $invoice_id,
            'note_to_payer' => $payer_note,
            'final_capture' => $final_capture,
        ];
        $response = $this->curlPost("v2/payments/authorizations/$paypal_auth_id/capture", $parameters);
        $this->log->write("==> End capturePaymentRemaining\n", true);
        return $response;
    }

    public function capturePaymentAmount(string $paypal_auth_id, string $currency_code, string $value, string $invoice_id, string $payer_note, bool $final_capture)
    {
        $this->log->write("==> Start capturePaymentAmount($paypal_auth_id, $currency_code, $value, $invoice_id, $payer_note, $final_capture)", true);
        $parameters = [
            'amount' => [
                'currency_code' => $currency_code,
                'value' => $value,
            ],
            'invoice_id' => $invoice_id,
            'note_to_payer' => $payer_note,
            'final_capture' => $final_capture,
        ];
        $response = $this->curlPost("v2/payments/authorizations/$paypal_auth_id/capture", $parameters);
        $this->log->write("==> End capturePaymentAmount\n", true);
        return $response;
    }

    public function getCaptureStatus(string $paypal_capture_id)
    {
        $this->log->write('==> Start getCaptureStatus', true);
        $response = $this->curlGet("v2/payments/captures/$paypal_capture_id");
        $this->log->write("==> End getCaptureStatus\n", true);
        return $response;
    }

    public function reAuthorizePayment(string $paypal_auth_id, string $currency_code, string $value)
    {
        $this->log->write("==> Start reAuthorizePayment($paypal_auth_id, $currency_code, $value)", true);
        $amount = [
            'amount' => [
                'currency_code' => $currency_code,
                'value' => $value,
            ],
        ];
        $response = $this->curlPost("v2/payments/authorizations/$paypal_auth_id/reauthorize", $amount);
        $this->log->write('==> End reAuthorizePayment', true);
        return $response;
    }

    public function voidPayment(string $paypal_auth_id)
    {
        $this->log->write("==> Start voidPayment($paypal_auth_id)", true);
        $response = $this->curlPost("v2/payments/authorizations/$paypal_auth_id/void");
        $this->log->write('==> End voidPayment', true);
        return $response;
    }

    public function getTransactionStatus(string $paypal_id)
    {
        $this->log->write("==> Start getTransactionStatus ($paypal_id)", true);
        $parameters = [
            'transaction_id' => $paypal_id,
            'fields' => 'all',
        ];
        $response = $this->curlGet("v1/reporting/transactions", $parameters);
        $this->log->write("==> End getTransactionStatus", true);
        return $response;
    }

    public function refundCaptureFull(string $paypal_capture_id, string $invoice_id, string $payer_note)
    {
        return $this->refundCapture($paypal_capture_id, $invoice_id, $payer_note);
    }
    public function refundCapturePartial(string $paypal_capture_id, string $currency_code, string $value, string $invoice_id, string $payer_note)
    {
        return $this->refundCapture($paypal_capture_id, $invoice_id, $payer_note, compact('currency_code', 'value'));
    }
    protected function refundCapture(string $paypal_capture_id, string $invoice_id, string $payer_note, array $amount = [])
    {
        $this->log->write("==> Start refundCapture($paypal_capture_id, $invoice_id, $payer_note, ...)\n" . Logger::logJSON($amount), true);
        $parameters = [
            'invoice_id' => $invoice_id,
            'note_to_payer' => $payer_note,
        ];
        if (!empty($amount)) {
            $parameters['amount'] = $amount;
        }
        $response = $this->curlPost("v2/payments/captures/$paypal_capture_id/refund", $parameters);
        $this->log->write("==> End refundCapture", true);
        return $response;
    }

    public function getRefundStatus($paypal_refund_id)
    {
        $this->log->write('==> Start getRefundStatus', true);
        $response = $this->curlGet("v2/payments/refunds/$paypal_refund_id");
        $this->log->write("==> End getRefundStatus\n", true);
        return $response;
    }

    // ---------------------------------------------------------------------
    // PayPal Billing-Subscription cycle sale refunds.
    //
    // Sales generated by a PayPal-managed subscription (BILLING.SUBSCRIPTION.*)
    // are NOT v2 "captures" - PayPal exposes them as v1 "sales" with their
    // own refund endpoint. Calling v2/payments/captures/{sale_id}/refund
    // returns RESOURCE_NOT_FOUND because the id doesn't exist in the v2
    // checkout-capture namespace. We therefore add a parallel pair of helpers
    // that target /v1/payments/sale/{sale_id}/refund and normalize the v1
    // response shape so the rest of the admin refund flow (which expects v2
    // shape) keeps working unchanged. See DoRefund.php for the dispatch.
    // ---------------------------------------------------------------------
    public function refundSaleFull(string $paypal_sale_id, string $invoice_id, string $payer_note)
    {
        return $this->refundSale($paypal_sale_id, $invoice_id, $payer_note);
    }
    public function refundSalePartial(string $paypal_sale_id, string $currency_code, string $value, string $invoice_id, string $payer_note)
    {
        return $this->refundSale($paypal_sale_id, $invoice_id, $payer_note, ['currency' => $currency_code, 'total' => $value]);
    }
    protected function refundSale(string $paypal_sale_id, string $invoice_id, string $payer_note, array $amount = [])
    {
        $this->log->write("==> Start refundSale($paypal_sale_id, $invoice_id, $payer_note, ...)\n" . Logger::logJSON($amount), true);
        $parameters = [];
        // PayPal v1 sale refund field-length limits diverge from the v2 capture
        // refund:
        //   - description    : max 127 chars (human-readable note, what we want
        //                       for the operator's free-form payer note)
        //   - reason         : max 30 chars  (intended for short reason codes;
        //                       PayPal returns VALIDATION_ERROR if exceeded)
        //   - invoice_number : max 127 chars
        // The admin UI's "Note to payer" text comes from the same field used by
        // v2 (note_to_payer / max 255). Long notes blow up "reason"; route them
        // to "description" instead, and only use "reason" for a short label.
        if ($invoice_id !== '') {
            $parameters['invoice_number'] = substr($invoice_id, 0, 127);
        }
        if ($payer_note !== '') {
            $parameters['description'] = mb_substr($payer_note, 0, 127);
        }
        // Use a fixed, short reason code so we always stay within the 30-char
        // PayPal limit; the operator's actual note is in `description`.
        $parameters['reason'] = 'Refund issued by admin';
        if (!empty($amount)) {
            $parameters['amount'] = $amount;
        }
        $response = $this->curlPost("v1/payments/sale/$paypal_sale_id/refund", $parameters);
        $this->log->write("==> End refundSale", true);
        if (!is_array($response)) {
            return $response;
        }
        // Normalize v1 -> v2 shape so DoRefund.php and addDbTransaction handlers
        // (which read $response['id'], $response['status'], $response['amount']['*'],
        // $response['create_time'], $response['update_time'], and $response['links'])
        // work without branching. Specifically GetPayPalOrderTransactions::
        // addDbTransaction reaches into $response['links'] to derive the parent
        // (rel='up') transaction id; if the key is missing it fatals with a
        // TypeError, which surfaces as a 500 on the orders refund page even
        // though the refund itself succeeded at PayPal.
        $state = strtoupper((string)($response['state'] ?? ''));
        // V1 refund returns 'sale' link but not 'up'; synthesize an 'up' link
        // pointing at the sale we just refunded so addDbTransaction can recover
        // the parent txn id automatically.
        $normalizedLinks = [];
        $saleLinkHref = '';
        foreach (($response['links'] ?? []) as $link) {
            if (!is_array($link)) {
                continue;
            }
            $rel = strtolower((string)($link['rel'] ?? ''));
            if ($rel === 'sale' && $saleLinkHref === '') {
                $saleLinkHref = (string)($link['href'] ?? '');
            }
            $normalizedLinks[] = $link;
        }
        // Fallback: build the sale link from the id we POSTed against, since
        // PayPal sometimes omits the sale link in sandbox.
        if ($saleLinkHref === '' && $paypal_sale_id !== '') {
            $saleLinkHref = 'https://api.paypal.com/v1/payments/sale/' . $paypal_sale_id;
        }
        if ($saleLinkHref !== '') {
            $normalizedLinks[] = [
                'rel' => 'up',
                'href' => $saleLinkHref,
                'method' => 'GET',
            ];
        }

        $normalized = [
            'id' => (string)($response['id'] ?? ''),
            'status' => $state === 'COMPLETED' ? 'COMPLETED' : ($state === 'PENDING' ? 'PENDING' : $state),
            'amount' => [
                'value' => (string)($response['amount']['total'] ?? $response['total_refunded_amount']['value'] ?? '0.00'),
                'currency_code' => (string)($response['amount']['currency'] ?? $response['amount']['currency_code'] ?? ''),
            ],
            'create_time' => (string)($response['create_time'] ?? gmdate('Y-m-d\TH:i:s\Z')),
            'update_time' => (string)($response['update_time'] ?? $response['create_time'] ?? gmdate('Y-m-d\TH:i:s\Z')),
            'links' => $normalizedLinks,
            'final_capture' => false,
            // Preserve original payload for any downstream code that wants it.
            '_v1_original' => $response,
        ];
        return $normalized;
    }

    /**
     * Retrieve the status of a v1 sale (used as a parallel to getCaptureStatus
     * for billing-subscription cycle refunds). Returns v2-shaped data so the
     * admin transactions list can update the parent transaction status using
     * the same code path as v2 captures.
     */
    public function getSaleStatus(string $paypal_sale_id)
    {
        $this->log->write("==> Start getSaleStatus ($paypal_sale_id)", true);
        $response = $this->curlGet("v1/payments/sale/$paypal_sale_id");
        $this->log->write("==> End getSaleStatus", true);
        if (!is_array($response)) {
            return $response;
        }
        $state = strtoupper((string)($response['state'] ?? ''));
        return [
            'id' => (string)($response['id'] ?? ''),
            'status' => $state === 'COMPLETED' ? 'COMPLETED' : ($state === 'PARTIALLY_REFUNDED' ? 'PARTIALLY_REFUNDED' : ($state === 'REFUNDED' ? 'REFUNDED' : $state)),
            'amount' => [
                'value' => (string)($response['amount']['total'] ?? '0.00'),
                'currency_code' => (string)($response['amount']['currency'] ?? ''),
            ],
            'update_time' => (string)($response['update_time'] ?? ''),
            'create_time' => (string)($response['create_time'] ?? ''),
            '_v1_original' => $response,
        ];
    }

    /**
     * Remove a vaulted payment token from PayPal's vault.
     */
    public function deleteVaultPaymentToken(string $vault_id)
    {
        $vault_id = trim($vault_id);
        if ($vault_id === '') {
            return false;
        }

        $this->log->write("==> Start deleteVaultPaymentToken($vault_id)", true);
        $response = $this->curlDelete('v3/vault/payment-tokens/' . rawurlencode($vault_id));
        $this->log->write('==> End deleteVaultPaymentToken', true);

        return $response;
    }

    /**
     * Update a vaulted payment token using JSON Patch operations.
     */
    public function updateVaultPaymentToken(string $vault_id, array $patchOperations)
    {
        $vault_id = trim($vault_id);
        if ($vault_id === '') {
            return false;
        }

        $this->log->write("==> Start updateVaultPaymentToken($vault_id)", true);
        $response = $this->curlPatch('v3/vault/payment-tokens/' . rawurlencode($vault_id), $patchOperations);
        $this->log->write('==> End updateVaultPaymentToken', true);

        return $response;
    }

    /**
     * Retrieve the details for a vaulted payment token.
     */
    public function getVaultPaymentToken(string $vault_id)
    {
        $vault_id = trim($vault_id);
        if ($vault_id === '') {
            return false;
        }

        $this->log->write("==> Start getVaultPaymentToken($vault_id)", true);
        $response = $this->curlGet('v3/vault/payment-tokens/' . rawurlencode($vault_id));
        $this->log->write('==> End getVaultPaymentToken', true);

        return $response;
    }

    /**
     * Create a setup token for vaulting a payment method without a purchase.
     * 
     * @param array $payment_source The payment source to vault (e.g., card details)
     * @param string|null $customer_id Optional PayPal customer ID
     * @return false|array The setup token response or false on failure
     */
    public function createSetupToken(array $payment_source, ?string $customer_id = null)
    {
        $this->log->write("==> Start createSetupToken", true);

        $payload = [
            'payment_source' => $payment_source,
        ];

        if ($customer_id !== null && trim($customer_id) !== '') {
            $payload['customer'] = [
                'id' => trim($customer_id),
            ];
        }

        $response = $this->curlPost('v3/vault/setup-tokens', $payload);
        $this->log->write('==> End createSetupToken', true);

        return $response;
    }

    /**
     * Retrieve details for a setup token.
     * 
     * @param string $setup_token_id The setup token ID
     * @return false|array The setup token details or false on failure
     */
    public function getSetupToken(string $setup_token_id)
    {
        $setup_token_id = trim($setup_token_id);
        if ($setup_token_id === '') {
            return false;
        }

        $this->log->write("==> Start getSetupToken($setup_token_id)", true);
        $response = $this->curlGet('v3/vault/setup-tokens/' . rawurlencode($setup_token_id));
        $this->log->write('==> End getSetupToken', true);

        return $response;
    }

    /**
     * Create a payment token from an approved setup token.
     * 
     * @param string $setup_token_id The approved setup token ID
     * @return false|array The payment token response or false on failure
     */
    public function createPaymentTokenFromSetup(string $setup_token_id)
    {
        $setup_token_id = trim($setup_token_id);
        if ($setup_token_id === '') {
            return false;
        }

        $this->log->write("==> Start createPaymentTokenFromSetup($setup_token_id)", true);

        $payload = [
            'payment_source' => [
                'token' => [
                    'id' => $setup_token_id,
                    'type' => 'SETUP_TOKEN',
                ],
            ],
        ];

        $response = $this->curlPost('v3/vault/payment-tokens', $payload);
        $this->log->write('==> End createPaymentTokenFromSetup', true);

        return $response;
    }

    /**
     * Send package tracking details to PayPal for a given PayPal Transaction ID
     *
     * @param string $paypal_txnid
     * @param string $tracking_number
     * @param string $carrier_code Must match enum name of valid carriers per https://developer.paypal.com/docs/tracking/reference/carriers/
     * @param string $action ADD or CANCEL
     * @param bool $email_buyer Whether PayPal should email tracking info to the buyer
     * @return false|array
     */
    public function updatePackageTracking(
        string $paypal_txnid,
        string $tracking_number,
        string $carrier_code,
        string $action = 'ADD',
        bool $email_buyer = false
    ) {
        $paypal_txnid = trim($paypal_txnid);
        $tracking_number = trim($tracking_number);
        $action = strtoupper(trim($action));
        if ($paypal_txnid === '' || $tracking_number === '' || ($action !== 'ADD' && $action !== 'CANCEL')) {
            $this->setErrorInfo(
                self::ERR_CURL_ERROR,
                'updatePackageTracking requires a transaction ID, a tracking number and an action of ADD or CANCEL.'
            );
            $this->log->write("updatePackageTracking: invalid request ($paypal_txnid, $tracking_number, $action).", true);
            return false;
        }

        // -----
        // PayPal accepts only its own carrier enum values; anything else is sent as OTHER
        // with the store's carrier name in carrier_name_other.
        // See https://developer.paypal.com/docs/tracking/reference/carriers/
        //
        $carrier = PayPalShippingCarriers::getCarrierCode($carrier_code);
        $this->log->write("==> Start updatePackageTracking($paypal_txnid, $tracking_number, $carrier, $action)", true);

        // -----
        // Callers such as Ty Package Tracking may pass the PayPal order ID from the CREATE row;
        // Tracking v1 requires the capture transaction ID, so resolve it when an order lookup
        // returns a capture.
        //
        $order_details = $this->getOrderStatus($paypal_txnid);
        if (is_array($order_details) && !empty($order_details['purchase_units'][0]['payments']['captures'][0]['id'])) {
            $paypal_txnid = (string)$order_details['purchase_units'][0]['payments']['captures'][0]['id'];
        }

        // -----
        // Find any tracker already recorded for this transaction and tracking number.  PayPal
        // identifies a tracker as "{transaction_id}-{tracking_number}".
        // See https://developer.paypal.com/docs/api/tracking/v1/ (List tracking information).
        //
        $tracker_id = $paypal_txnid . '-' . $tracking_number;
        $existing_tracker = null;
        $trackers = $this->curlGet('v1/shipping/trackers', ['transaction_id' => $paypal_txnid]);
        if (is_array($trackers) && !empty($trackers['trackers'])) {
            foreach ($trackers['trackers'] as $tracker) {
                $tracker['id'] = $tracker['id'] ?? (($tracker['transaction_id'] ?? '') . '-' . ($tracker['tracking_number'] ?? ''));
                if ($this->stringEndsWith($tracker['id'], $tracking_number)) {
                    // A suffix match alone could pair "...-12345" with "45"; require the full ID.
                    if ($tracker['id'] !== $tracker_id) {
                        continue;
                    }
                    $existing_tracker = $tracker;
                    break;
                }
            }
        }

        $tracker_body = [
            'transaction_id' => $paypal_txnid,
            'tracking_number' => $tracking_number,
            'status' => ($action === 'CANCEL') ? 'CANCELLED' : 'SHIPPED',
            'carrier' => $carrier,
        ];
        if ($carrier === 'OTHER') {
            $tracker_body['carrier_name_other'] = Helpers::truncate(($carrier_code !== '') ? $carrier_code : 'OTHER', 64);
        }

        if ($action === 'ADD') {
            if ($existing_tracker !== null) {
                $this->log->write('==> End updatePackageTracking (tracker already recorded)', true);
                return $existing_tracker;
            }
            $tracker_body['notify_buyer'] = $email_buyer;
            $response = $this->curlPost('v1/shipping/trackers-batch', ['trackers' => [$tracker_body]]);

            // -----
            // A batch request can return 200 and still reject the tracker in its errors array.
            //
            if (is_array($response) && !empty($response['errors'])) {
                $this->setErrorInfo(422, 'PayPal rejected the tracking information.', 0, ['details' => $response['errors']]);
                $this->log->write('updatePackageTracking: tracker rejected.' . "\n" . Logger::logJSON($response['errors']), true);
                $response = false;
            }
        } else {
            if ($existing_tracker === null) {
                $this->setErrorInfo(404, "No tracker $tracker_id was found to cancel.");
                $this->log->write('==> End updatePackageTracking (no tracker to cancel)', true);
                return false;
            }
            $response = $this->curlPost(
                'v1/shipping/trackers/' . rawurlencode($tracker_id),
                $tracker_body,
                [CURLOPT_CUSTOMREQUEST => 'PUT']
            );
        }
        $this->log->write('==> End updatePackageTracking', true);

        // -----
        // An update returns 204 with no body; report that as an empty (successful) response.
        //
        return ($response === false) ? false : (array)$response;
    }

    // -----
    // Registers this store's webhook listener (ppac_webhook.php) with PayPal for the events in
    // $webhooksToRegister and records PayPal's webhook ID in the configuration table, so later
    // calls update the registration rather than create another.
    //
    protected function subscribeWebhook(): void
    {
        $this->log->write('==> Start subscribeWebhook', true);

        // skip unreachable localhost/testing domains
        $domain = str_replace(['http'.'://', 'https'.'://'], '', rtrim(HTTP_SERVER, '/'));
        foreach (['.local', '.test'] as $val) {
            if ($this->stringEndsWith($domain, $val)) {
                return;
            }
        }
        foreach (['localhost', '127.0.0.1'] as $val) {
            if ($this->stringStartsWith($domain, $val)) {
                return;
            }
        }

        // -----
        // Create the registration.  PayPal allows one registration per URL, so when the URL is
        // already registered (for example after a reinstall that lost the stored ID), adopt
        // that registration and bring its event list up to date.
        //
        $url = \PayPalAdvancedCheckout\Common\PluginPaths::webhookUrl();
        $response = $this->curlPost('v1/notifications/webhooks', [
            'url' => $url,
            'event_types' => $this->getWebhookEventTypes(),
        ]);

        $webhook_id = is_array($response) ? (string)($response['id'] ?? '') : '';
        if ($response === false) {
            $error_info = $this->getErrorInfo();
            if (($error_info['name'] ?? '') === 'WEBHOOK_URL_ALREADY_EXISTS') {
                $webhook_id = $this->findWebhookIdForUrl($url);
                if ($webhook_id !== '') {
                    $this->updateWebhookEventTypes($webhook_id);
                }
            }
        }

        if ($webhook_id === '') {
            $this->log->write('==> End subscribeWebhook (registration failed)', true);
            return;
        }
        $this->log->write("==> End subscribeWebhook (webhook ID $webhook_id)", true);

        global $db;
        $result = $db->Execute("SELECT configuration_value FROM " . TABLE_CONFIGURATION . " WHERE configuration_key = 'MODULE_PAYMENT_PAYPALAC_SUBSCRIBED_WEBHOOKS' LIMIT 1");
        if ($result->EOF) {
            zen_db_perform(TABLE_CONFIGURATION, [
                'configuration_key' => 'MODULE_PAYMENT_PAYPALAC_SUBSCRIBED_WEBHOOKS',
                'configuration_value' => $webhook_id,
                'configuration_title' => 'PayPal Webhook Registration ID',
                'configuration_description' => 'The ID PayPal assigned to this store\'s webhook registration. Set by the module; do not edit.',
                'configuration_group_id' => 6,
                'sort_order' => 0,
                'date_added' => 'now()',
            ]);
        } else {
            zen_db_perform(TABLE_CONFIGURATION, [
                'configuration_value' => $webhook_id,
                'last_modified' => 'now()',
            ], 'UPDATE', "configuration_key='MODULE_PAYMENT_PAYPALAC_SUBSCRIBED_WEBHOOKS'");
        }
    }

    /**
     * Ensure the webhooks we want to listen for are all registered
     */
    public function registerAndUpdateSubscribedWebhooks(): void
    {
        $webhook_id = defined('MODULE_PAYMENT_PAYPALAC_SUBSCRIBED_WEBHOOKS') ? MODULE_PAYMENT_PAYPALAC_SUBSCRIBED_WEBHOOKS : '';

        if (empty($webhook_id)) {
            $this->subscribeWebhook();
            return;
        }

        // skip unreachable localhost/testing domains
        $domain = str_replace(['http'.'://', 'https'.'://'], '', rtrim(HTTP_SERVER, '/'));
        foreach (['.local', '.test'] as $val) {
            if ($this->stringEndsWith($domain, $val)) {
                return;
            }
        }
        foreach (['localhost', '127.0.0.1'] as $val) {
            if ($this->stringStartsWith($domain, $val)) {
                return;
            }
        }

        // -----
        // Compare the events PayPal has for this registration with $webhooksToRegister and
        // replace PayPal's list when they differ.  When PayPal no longer knows the stored ID,
        // register again.
        //
        $this->log->write("==> Start registerAndUpdateSubscribedWebhooks($webhook_id)", true);
        $webhook = $this->curlGet('v1/notifications/webhooks/' . rawurlencode($webhook_id));
        if ($webhook === false) {
            $error_info = $this->getErrorInfo();
            if (($error_info['errNum'] ?? 0) === 404 || ($error_info['name'] ?? '') === 'INVALID_RESOURCE_ID') {
                $this->log->write("Webhook $webhook_id is no longer registered at PayPal; registering again.", true);
                $this->subscribeWebhook();
            }
            return;
        }

        $registered = [];
        foreach ($webhook['event_types'] ?? [] as $event_type) {
            $registered[] = (string)($event_type['name'] ?? '');
        }
        $wanted = $this->webhooksToRegister;
        sort($registered);
        sort($wanted);
        if ($registered !== $wanted) {
            $this->updateWebhookEventTypes($webhook_id);
        }
        $this->log->write('==> End registerAndUpdateSubscribedWebhooks', true);
    }

    /**
     * Asks PayPal to confirm a webhook notification's signature, using
     * POST /v1/notifications/verify-webhook-signature
     * (https://developer.paypal.com/docs/api/webhooks/v1/#verify-webhook-signature_post).
     *
     * $parameters holds that request's fields: auth_algo, cert_url, transmission_id,
     * transmission_sig, transmission_time, webhook_id and webhook_event.
     *
     * Returns true when PayPal answers SUCCESS, false for any other verification_status,
     * or null when the request itself failed.
     */
    public function webhookVerifyByPostback($parameters): ?bool
    {
        $response = $this->curlPost('v1/notifications/verify-webhook-signature', $parameters);
        $verified = ($response === false) ? null : (($response['verification_status'] ?? '') === 'SUCCESS');
        $this->log->write('webhookVerifyByPostback: ' . ($verified === null ? 'request failed' : ($verified ? 'SUCCESS' : 'not verified')), true);
        return $verified;
    }

    /**
     * On uninstall, removes the store's webhook registration at PayPal so notifications stop
     * (https://developer.paypal.com/docs/api/webhooks/v1/#webhooks_delete).  The registration
     * id saved in the configuration is used when present; otherwise every registration that
     * points at this store's ppac_webhook.php is removed.
     */
    public function unsubscribeWebhooks(): void
    {
        $saved_webhook_id = defined('MODULE_PAYMENT_PAYPALAC_SUBSCRIBED_WEBHOOKS') ? (string)MODULE_PAYMENT_PAYPALAC_SUBSCRIBED_WEBHOOKS : '';

        if ($saved_webhook_id === '') {
            $store_url = \PayPalAdvancedCheckout\Common\PluginPaths::webhookUrl();
            $registrations = $this->curlGet('v1/notifications/webhooks/');
            if ($registrations === false) {
                $this->log->write('unsubscribeWebhooks: no saved webhook id and the registration list could not be read; nothing removed.', true);
                return;
            }
            foreach ($registrations['webhooks'] ?? [] as $registration) {
                if ($registration['url'] === $store_url) {
                    $this->curlDelete('v1/notifications/webhooks/' . $registration['id']);
                    $this->log->write("unsubscribeWebhooks: removed registration {$registration['id']} for $store_url.", true);
                }
            }
            return;
        }

        if ($this->curlDelete("v1/notifications/webhooks/$saved_webhook_id") === false) {
            $this->log->write("unsubscribeWebhooks: PayPal did not remove registration $saved_webhook_id.", true);
            return;
        }

        // The registration is gone at PayPal; forget its id.
        global $db;
        $db->Execute('DELETE FROM ' . TABLE_CONFIGURATION . " WHERE configuration_key = 'MODULE_PAYMENT_PAYPALAC_SUBSCRIBED_WEBHOOKS'");
        $this->log->write("unsubscribeWebhooks: removed registration $saved_webhook_id.", true);
    }

    // -----
    // The $webhooksToRegister names in the [{name: ...}] form PayPal's webhook requests use.
    //
    protected function getWebhookEventTypes(): array
    {
        $event_types = [];
        foreach ($this->webhooksToRegister as $event_name) {
            $event_types[] = ['name' => $event_name];
        }
        return $event_types;
    }

    // -----
    // Replaces the event list of an existing webhook registration (JSON Patch "replace" on
    // /event_types).  Returns PayPal's response or false.
    //
    protected function updateWebhookEventTypes(string $webhook_id)
    {
        $this->log->write("==> Start updateWebhookEventTypes($webhook_id)", true);
        $response = $this->curlPatch('v1/notifications/webhooks/' . rawurlencode($webhook_id), [
            [
                'op' => 'replace',
                'path' => '/event_types',
                'value' => $this->getWebhookEventTypes(),
            ],
        ]);
        $this->log->write('==> End updateWebhookEventTypes', true);
        return $response;
    }

    // -----
    // Returns the ID of the webhook registered at PayPal for $url, or '' when there is none.
    //
    protected function findWebhookIdForUrl(string $url): string
    {
        $response = $this->curlGet('v1/notifications/webhooks');
        if (!is_array($response)) {
            return '';
        }
        foreach ($response['webhooks'] ?? [] as $webhook) {
            if (($webhook['url'] ?? '') === $url) {
                return (string)($webhook['id'] ?? '');
            }
        }
        return '';
    }

    // ===== End Token-required Methods =====

    // ===== Start Token Handling Methods =====

    // -----
    // Confirms that the configured client ID and secret can obtain an access token.  With
    // $use_saved_credentials, a still-valid cached token is accepted; otherwise the cache is
    // cleared so PayPal is asked again.
    //
    public function validatePayPalCredentials(bool $use_saved_credentials = true): bool
    {
        if ($use_saved_credentials === false) {
            $this->tokenCache->clear();
        }
        return $this->getOAuth2Token($this->clientId, $this->clientSecret) !== '';
    }

    // -----
    // Returns a current OAuth 2.0 access token: the cached one while it is still valid,
    // otherwise a new one from POST v1/oauth2/token (grant_type=client_credentials, with the
    // client ID and secret as HTTP Basic credentials).  Returns '' on failure, with the
    // details available from getErrorInfo().
    // See https://developer.paypal.com/api/rest/authentication/
    //
    protected function getOAuth2Token(string $client_id, string $client_secret): string
    {
        if ($client_id === '' || $client_secret === '') {
            $this->setErrorInfo(401, 'PayPal API credentials are not configured.');
            return '';
        }

        $token = $this->tokenCache->get();
        if ($token !== '') {
            return $token;
        }

        $response = $this->curlPost(
            'v1/oauth2/token',
            ['grant_type' => 'client_credentials'],
            [
                CURLOPT_HTTPHEADER => [
                    'Accept: application/json',
                    'Content-Type: application/x-www-form-urlencoded',
                ],
                CURLOPT_HTTPAUTH => CURLAUTH_BASIC,
                CURLOPT_USERPWD => $client_id . ':' . $client_secret,
            ],
            false
        );
        if ($response === false) {
            return '';
        }
        if (!is_array($response) || empty($response['access_token'])) {
            $this->setErrorInfo(self::ERR_CURL_ERROR, 'PayPal did not return an access token.');
            $this->log->write('getOAuth2Token: no access_token in the PayPal response.', true);
            return '';
        }

        $this->tokenCache->save((string)$response['access_token'], (int)($response['expires_in'] ?? 0));
        return (string)$response['access_token'];
    }

    // -----
    // Sets the common authorization header into the CURL options for a PayPal Advanced Checkout request.
    //
    // If the request to retrieve the token fails, an empty array is returned; otherwise,
    // the authorization-header containing the successfully-retrieved token is merged into
    // supplied array of CURL options and returned.
    //
    protected function setAuthorizationHeader(array $curl_options): array
    {
        $oauth2_token = $this->getOAuth2Token($this->clientId, $this->clientSecret);
        if ($oauth2_token === '') {
            return [];
        }

        $curl_options[CURLOPT_HTTPHEADER] = [
            'Content-Type: application/json',
            "Authorization: Bearer $oauth2_token",
            'Prefer: return=representation',
        ];
        $partnerAttributionId = self::getPartnerAttributionId();
        if ($partnerAttributionId !== '') {
            $curl_options[CURLOPT_HTTPHEADER][] = 'PayPal-Partner-Attribution-Id: ' . $partnerAttributionId;
        }

        // -----
        // If a PayPal-Request-Id value is set, include that value
        // in the HTTP header.
        //
        if ($this->paypalRequestId !== '') {
            $curl_options[CURLOPT_HTTPHEADER][] = 'PayPal-Request-Id: ' . $this->paypalRequestId;
        }

        // -----
        // If a PayPal-Mock-Response value is set, include that value
        // in the HTTP header.
        //
        if ($this->paypalMockResponse !== '') {
            $curl_options[CURLOPT_HTTPHEADER][] = 'PayPal-Mock-Response: ' . json_encode(['mock_application_codes' => $this->paypalMockResponse]);
        }

        return $curl_options;
    }

    // ===== End Token Handling Methods =====

    // ===== Start CURL Interface Methods =====

    // -----
    // A common method for all POST requests to PayPal.
    //
    // Parameters:
    // - option
    //     The option to be performed, e.g. v2/checkout/orders
    // - options_array
    //     An (optional) array of options to be supplied, dependent on the 'option' to be sent.
    // - additional_curl_options
    //     An array of additional CURL options to be applied.
    // - token_required
    //     An indication as to whether/not an authorization header is to be included.
    //
    // Return Values:
    // - On success, an associative array containing the PayPal response.
    // - On failure, returns false.  The details of the failure can be interrogated via the getErrorInfo method.
    //
    protected function curlPost(string $option, array $options_array = [], array $additional_curl_options = [], bool $token_required = true)
    {
        if ($this->ch === false) {
            $this->ch = curl_init();
            if ($this->ch === false) {
                $this->setErrorInfo(self::ERR_NO_CHANNEL, 'Unable to initialize the CURL channel.');
                return false;
            }
        }

        $url = $this->endpoint . $option;
        $curl_options = array_replace($this->curlOptions, [CURLOPT_POST => true, CURLOPT_URL => $url], $additional_curl_options);

        // -----
        // If a token is required, i.e. it's not a request to gather an access-token, use
        // the existing token to set the request's authorization.  Note that the method
        // being called will check to see if the current token has expired and will request
        // an update, if needed.
        //
        // Set the CURL options to use for this current request and then, if the token is NOT
        // required (i.e. the request is to retrieve an access-token), remove the site's
        // PayPal credentials from the posted options so that they're not exposed in subsequent
        // API logs.
        //
        if ($token_required === false) {
            if (count($options_array) !== 0) {
                $curl_options[CURLOPT_POSTFIELDS] = http_build_query($options_array);
            }
        } else {
            $curl_options = $this->setAuthorizationHeader($curl_options);
            if (count($curl_options) === 0) {
                return false;
            }
            if (count($options_array) !== 0) {
                $payload = Helpers::jsonEncodePayload($options_array);
                if ($payload === null) {
                    $this->setErrorInfo(
                        self::ERR_CURL_ERROR,
                        'Unable to JSON-encode the PayPal request payload (invalid data).'
                    );
                    $this->log->write(
                        'curlPost aborted: json_encode failed after UTF-8 sanitization for ' . $option,
                        true
                    );
                    return false;
                }
                $curl_options[CURLOPT_POSTFIELDS] = $payload;
            }

            // -----
            // Storefront order create/capture/authorize requests carry the FraudNet session
            // id that the checkout page loaded FraudNet with.
            //
            if (strpos($option, 'v2/checkout/orders') === 0) {
                $fraudnet_id = self::getFraudNetSessionId();
                if ($fraudnet_id !== '') {
                    $curl_options[CURLOPT_HTTPHEADER][] = 'PayPal-Client-Metadata-Id: ' . $fraudnet_id;
                    $this->log->write("curlPost ($option): PayPal-Client-Metadata-Id (FraudNet) $fraudnet_id");
                }
            }
        }

        curl_reset($this->ch);
        curl_setopt_array($this->ch, $curl_options);
        if ($token_required === false) {
            unset($curl_options[CURLOPT_POSTFIELDS]);
        }
        return $this->issueRequest('curlPost', $option, $curl_options);
    }

    // -----
    // A common method for all GET requests to PayPal.
    //
    // Parameters:
    // - option
    //      The option to be performed, e.g. v2/checkout/orders/{id}
    // - options_array
    //      An (optional) array of options to be supplied, dependent on the 'option' to be sent.
    //
    // Return Values:
    // - On success, an associative array containing the PayPal response.
    // - On failure, returns false.  The details of the failure can be interrogated via the getErrorInfo method.
    //
    protected function curlGet($option, $options_array = [])
    {
        if ($this->ch === false) {
            $this->ch = curl_init();
            if ($this->ch === false) {
                $this->setErrorInfo(self::ERR_NO_CHANNEL, 'Unable to initialize the CURL channel.');
                return false;
            }
        }

        $url = $this->endpoint . $option;
        if (count($options_array) !== 0) {
            $url .= '?' . http_build_query($options_array);
        }
        curl_reset($this->ch);
        $curl_options = array_replace($this->curlOptions, [CURLOPT_HTTPGET => true, CURLOPT_URL => $url]);  //-HTTPGET Needed since we might be toggling between GET and POST requests
        $curl_options = $this->setAuthorizationHeader($curl_options);
        if (count($curl_options) === 0) {
            return false;
        }

        curl_setopt_array($this->ch, $curl_options);
        return $this->issueRequest('curlGet', $option, $curl_options);
    }

    // -----
    // A common method for all PATCH requests to PayPal.
    //
    // Parameters:
    // - option
    //     The option to be performed, e.g. v2/checkout/orders/{id}
    // - options_array
    //     An (optional) array of options to be supplied, dependent on the 'option' to be sent.
    //
    // Return Values:
    // - On success, an associative array containing the PayPal response.
    // - On failure, returns false.  The details of the failure can be interrogated via the getErrorInfo method.
    //
    //
    protected function curlPatch($option, $options_array = [])
    {
        if ($this->ch === false) {
            $this->ch = curl_init();
            if ($this->ch === false) {
                $this->setErrorInfo(self::ERR_NO_CHANNEL, 'Unable to initialize the CURL channel.');
                return false;
            }
        }

        $url = $this->endpoint . $option;
        $curl_options = array_replace($this->curlOptions, [CURLOPT_POST => true, CURLOPT_CUSTOMREQUEST => 'PATCH', CURLOPT_URL => $url]);
        $curl_options = $this->setAuthorizationHeader($curl_options);
        if (count($curl_options) === 0) {
            return false;
        }

        if (count($options_array) !== 0) {
            $payload = Helpers::jsonEncodePayload($options_array);
            if ($payload === null) {
                $this->setErrorInfo(
                    self::ERR_CURL_ERROR,
                    'Unable to JSON-encode the PayPal request payload (invalid data).'
                );
                $this->log->write(
                    'curlPatch aborted: json_encode failed after UTF-8 sanitization for ' . $option,
                    true
                );
                return false;
            }
            $curl_options[CURLOPT_POSTFIELDS] = $payload;
        }
        curl_reset($this->ch);
        curl_setopt_array($this->ch, $curl_options);
        return $this->issueRequest('curlPatch', $option, $curl_options);
    }

    // -----
    // A common method for all DELETE requests to PayPal.
    //
    // Parameters:
    // - option
    //     The option to be performed, e.g. v1/notifications/webhooks/{id}
    // - options_array
    //     An (optional) array of options to be supplied, dependent on the 'option' to be sent.
    //
    // Return Values:
    // - On success, an associative array containing the PayPal response.
    // - On failure, returns false.  The details of the failure can be interrogated via the getErrorInfo method.
    //
    //
    protected function curlDelete($option, $options_array = [])
    {
        if ($this->ch === false) {
            $this->ch = curl_init();
            if ($this->ch === false) {
                $this->setErrorInfo(self::ERR_NO_CHANNEL, 'Unable to initialize the CURL channel.');
                return false;
            }
        }

        $url = $this->endpoint . $option;
        $curl_options = array_replace($this->curlOptions, [CURLOPT_POST => true, CURLOPT_CUSTOMREQUEST => 'DELETE', CURLOPT_URL => $url]);
        $curl_options = $this->setAuthorizationHeader($curl_options);
        if (count($curl_options) === 0) {
            return false;
        }

        if (count($options_array) !== 0) {
            $payload = Helpers::jsonEncodePayload($options_array);
            if ($payload === null) {
                $this->setErrorInfo(
                    self::ERR_CURL_ERROR,
                    'Unable to JSON-encode the PayPal request payload (invalid data).'
                );
                $this->log->write(
                    'curlDelete aborted: json_encode failed after UTF-8 sanitization for ' . $option,
                    true
                );
                return false;
            }
            $curl_options[CURLOPT_POSTFIELDS] = $payload;
        }
        curl_reset($this->ch);
        curl_setopt_array($this->ch, $curl_options);
        return $this->issueRequest('curlDelete', $option, $curl_options);
    }

    protected function issueRequest(string $request_type, string $option, array $curl_options)
    {
        // -----
        // Issue the CURL request.
        //
        $retry_on_expired_token = true;

        while (true) {
            $curl_response = curl_exec($this->ch);

            // -----
            // If a CURL error is indicated, call the common error-handling method to record that error.
            //
            if ($curl_response === false) {
                $response = false;
                $this->handleCurlError($request_type, $option, $curl_options);
            // -----
            // Otherwise, a response was returned.
            // Call the common response-handler to determine whether or not an error occurred.
            //
            } else {
                $response = $this->handleResponse($request_type, $option, $curl_options, $curl_response);
            }

            if ($response !== false || $curl_response === false) {
                return $response;
            }

            // -----
            // Don't retry on 401 errors if this is a token request itself.
            // A 401 on v1/oauth2/token means invalid credentials, not an expired token.
            //
            $error_info = $this->getErrorInfo();
            if ($retry_on_expired_token === true && ($error_info['errNum'] ?? 0) === 401 && $option !== 'v1/oauth2/token') {
                $retry_on_expired_token = false;
                $curl_options = $this->setAuthorizationHeader($curl_options);
                if (count($curl_options) === 0) {
                    return false;
                }

                $this->log->write("Retrying $request_type ($option) after refreshing an expired token.");
                curl_reset($this->ch);
                curl_setopt_array($this->ch, $curl_options);
                continue;
            }

            return false;
        }
    }

    // -----
    // Protected method, called by curlGet and curlPost when the curl_exec itself
    // returns an error.  Set the internal variables to capture the error information
    // and log (if enabled) to the PayPal logfile.
    //
    protected function handleCurlError(string $method, string $option, array $curl_options)
    {
        $this->setErrorInfo(self::ERR_CURL_ERROR, curl_error($this->ch), curl_errno($this->ch));
        curl_reset($this->ch);
        $this->log->write(
            "handleCurlError for $method ($option) : CURL error (" .
            Logger::logJSON($this->errorInfo) .
            "\nCURL Options:\n" .
            Logger::logJSON($this->getLoggableCurlOptions($curl_options))
        );
    }

    // -----
    // Protected method, called by curlGet and curlPost when no CURL error is reported.
    //
    // We'll check the HTTP response code returned by PayPal and take possibly option-specific
    // actions.
    //
    // Returns false if an error is detected, otherwise an associative array containing
    // the PayPal response.
    //
    protected function handleResponse(string $method, string $option, array $curl_options, $response)
    {
        // -----
        // Decode the PayPal response into an associative array, retrieve the httpCode associated
        // with the response and 'reset' the errorInfo property.
        //
        $response = json_decode($response, true);
        $httpCode = curl_getinfo($this->ch, CURLINFO_HTTP_CODE);
        $this->setErrorInfo($httpCode, '', 0, []);

        // -----
        // If no error, simply return the associated response.
        //
        // 200: Request succeeded
        // 201: A POST method successfully created a resource.
        // 204: No content returned; implies successful completion of an updateOrder request.
        //
        if ($httpCode === 200 || $httpCode === 201 || $httpCode === 204) {
            $this->log->write("The $method ($option) request was successful ($httpCode).\n" . Logger::logJSON($response, $this->keepTxnLinks));
            return $response;
        }

        $errMsg = '';
        switch ($httpCode) {
            // -----
            // 401: Authentication error. Could be expired token (for API requests) or invalid credentials (for token requests).
            //
            case 401:
                $this->tokenCache->clear();
                if ($option === 'v1/oauth2/token') {
                    $errMsg = 'Invalid PayPal API credentials.';
                    $this->log->write("The $method ($option) request failed with invalid credentials.");
                } else {
                    $errMsg = 'An expired-token error was received.';
                    $this->log->write("The $method ($option) request returned an expired-token error.");
                }
                break;

            // -----
            // 400: A general, usually interface-related, error occurred.
            // 403: Permissions error, the client doesn't have access to the requested endpoint.
            // 404: Something was not found.
            // 409: Resource conflict: duplicate/request already in progress.
            // 422: Unprocessable entity, kind of like 400.
            // 429: Rate Limited (you're making too many requests too quickly; you should reduce your rate of requests to stay within our Acceptable Useage Policy)
            // 500: Server Error
            // 503: Service Unavailable (our machine is currently down for maintenance; try your request again later)
            //
            case 400:
            case 403:
            case 404:
            case 409:
            case 422:
            case 429:
            case 500:
            case 503:
                $errMsg = "An interface error ($httpCode) was returned from PayPal.";
                break;

            // -----
            // Anything else wasn't expected.  Create a warning-level log indicating the
            // issue and that the response wasn't 'valid' and indicate that the
            // slamming timeout has started for some.
            //
            default:
                $errMsg = "An unexpected response ($httpCode) was returned from PayPal.";
                trigger_error($errMsg, E_USER_WARNING);
                break;
        }

        // -----
        // Note the error information in the errorInfo array, log a message to the PayPal log and
        // let the caller know that the request was unsuccessful.
        //
        $this->setErrorInfo($httpCode, $errMsg, 0, $response);
        $this->log->write(
            "The $method ($option) request was unsuccessful.\n" .
            Logger::logJSON($this->errorInfo) .
            "\nCURL Options: " .
            Logger::logJSON($this->getLoggableCurlOptions($curl_options))
        );

        return false;
    }
    // ===== End CURL Interface Methods =====

    /**
     * Polyfill for PHP < 8.0 str_starts_with().
     */
    private function stringStartsWith($haystack, $needle): bool
    {
        $haystack = (string)$haystack;
        $needle = (string)$needle;

        if ($needle === '') {
            return true;
        }

        return strncmp($haystack, $needle, strlen($needle)) === 0;
    }

    /**
     * Polyfill for PHP < 8.0 str_ends_with().
     */
    private function stringEndsWith($haystack, $needle): bool
    {
        $haystack = (string)$haystack;
        $needle = (string)$needle;

        if ($needle === '') {
            return true;
        }

        $length = strlen($needle);

        return substr($haystack, -$length) === $needle;
    }

    private function getLoggableCurlOptions(array $curl_options): array
    {
        // -----
        // Request bodies may hold card or personal data; the Basic credentials (client id and
        // secret) and the Authorization header (bearer token) must never reach a log.
        //
        foreach ([CURLOPT_POSTFIELDS, CURLOPT_USERPWD, CURLOPT_USERNAME, CURLOPT_PASSWORD] as $sensitive_option) {
            if (isset($curl_options[$sensitive_option])) {
                $curl_options[$sensitive_option] = '**REDACTED**';
            }
        }
        if (isset($curl_options[CURLOPT_HTTPHEADER]) && is_array($curl_options[CURLOPT_HTTPHEADER])) {
            foreach ($curl_options[CURLOPT_HTTPHEADER] as $index => $header) {
                if (stripos((string)$header, 'Authorization:') === 0) {
                    $curl_options[CURLOPT_HTTPHEADER][$index] = 'Authorization: **REDACTED**';
                }
            }
        }

        return $curl_options;
    }
}
