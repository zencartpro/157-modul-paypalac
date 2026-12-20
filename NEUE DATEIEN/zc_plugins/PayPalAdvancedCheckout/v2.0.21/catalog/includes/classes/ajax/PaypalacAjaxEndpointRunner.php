<?php
/**
 * @copyright Copyright 2023-2026 PayPal Advanced Checkout contributors
 * @license https://www.zen-cart.com/license/2_0.txt GNU Public License V2.0
 */
/**
 * Shared runner for encapsulated PayPal Advanced Checkout ajax endpoints.
 *
 * The endpoint bodies predate Zen Cart's ajax front controller and still echo
 * their JSON response. Capture that output and return the decoded payload so
 * ajax.php can complete its normal lifecycle and emit the response itself.
 */
function paypalacGetAjaxRequestData(): array
{
    $rawBody = file_get_contents('php://input');
    if (is_string($rawBody) && $rawBody !== '') {
        $decodedBody = json_decode($rawBody, true);
        if (is_array($decodedBody)) {
            return $decodedBody;
        }
    }

    if (isset($_POST['ppac_payload']) && is_string($_POST['ppac_payload'])) {
        $decodedPayload = json_decode($_POST['ppac_payload'], true);
        return is_array($decodedPayload) ? $decodedPayload : [];
    }

    $requestData = $_POST;
    unset($requestData['securityToken'], $requestData['ppac_payload']);
    return $requestData;
}

function paypalacGetAjaxPayloadText(): string
{
    if (isset($_POST['ppac_payload']) && is_string($_POST['ppac_payload'])) {
        return $_POST['ppac_payload'];
    }

    $rawBody = file_get_contents('php://input');
    return is_string($rawBody) ? $rawBody : '';
}

function paypalacAjaxScalarString($value): string
{
    if (!is_scalar($value) && !(is_object($value) && method_exists($value, '__toString'))) {
        return '';
    }

    return trim((string)$value);
}

class PaypalacAjaxCheckoutRedirectException extends Exception
{
    private string $checkoutMessage;
    private string $redirectPage;

    public function __construct(string $checkoutMessage, string $redirectPage)
    {
        parent::__construct(strip_tags($checkoutMessage));
        $this->checkoutMessage = $checkoutMessage;
        $this->redirectPage = $redirectPage;
    }

    public function getCheckoutMessage(): string
    {
        return $this->checkoutMessage;
    }

    public function getRedirectPage(): string
    {
        return $this->redirectPage;
    }
}

abstract class PaypalacAjaxEndpointRunner
{
    protected function runEndpoint(string $endpointFile)
    {
        $path = __DIR__ . '/endpoints/' . basename($endpointFile);
        if (!is_file($path)) {
            return [
                'success' => false,
                'status' => 'error',
                'message' => 'PayPal endpoint unavailable.',
            ];
        }

        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            return [
                'success' => false,
                'status' => 'error',
                'message' => 'POST required.',
            ];
        }

        if (!$this->hasValidSecurityToken()) {
            return [
                'success' => false,
                'status' => 'error',
                'message' => 'Your session has expired. Please reload the page and try again.',
            ];
        }

        $initialBufferLevel = ob_get_level();
        $checkoutRedirect = null;
        $GLOBALS['paypalacEncapsulatedAjaxEndpoint'] = true;
        ob_start();
        try {
            $result = require $path;
        } catch (PaypalacAjaxCheckoutRedirectException $e) {
            $checkoutRedirect = $e;
            $result = null;
        } catch (Throwable $e) {
            error_log('PayPal Advanced Checkout ajax endpoint error in ' . basename($endpointFile) . ': ' . $e->getMessage());
            $result = null;
        }
        unset($GLOBALS['paypalacEncapsulatedAjaxEndpoint']);

        while (ob_get_level() > ($initialBufferLevel + 1)) {
            ob_end_clean();
        }
        $output = trim((string) ob_get_clean());

        if ($checkoutRedirect !== null) {
            $response = [
                'success' => false,
                'status' => 'error',
                'message' => strip_tags($checkoutRedirect->getCheckoutMessage()),
            ];
            if (function_exists('zen_href_link')) {
                $response['redirect_url'] = zen_href_link($checkoutRedirect->getRedirectPage(), '', 'SSL');
            }
            return $response;
        }

        if (is_array($result)) {
            return $result;
        }

        if ($output !== '') {
            $decoded = json_decode($output, true);
            if (is_array($decoded)) {
                return $decoded;
            }
        }

        return [
            'success' => false,
            'status' => 'error',
            'message' => 'Unexpected PayPal endpoint response.',
        ];
    }

    /**
     * The wallet, checkout and vault endpoints are state-changing, so require
     * the token explicitly for Zen Cart versions whose ajax front controller
     * does not enforce it.  The token is normally supplied in the securityToken
     * form field or X-PPAC-Security-Token header; a JSON fallback keeps older
     * wallet clients transport-compatible.
     */
    protected function hasValidSecurityToken(): bool
    {
        $sessionToken = (string)($_SESSION['securityToken'] ?? '');
        if ($sessionToken === '') {
            return false;
        }

        $requestToken = (string)($_SERVER['HTTP_X_PPAC_SECURITY_TOKEN'] ?? '');
        if ($requestToken === '') {
            $requestToken = (string)($_POST['securityToken'] ?? '');
        }
        if ($requestToken === '') {
            $rawBody = file_get_contents('php://input');
            if (is_string($rawBody) && $rawBody !== '') {
                $decodedBody = json_decode($rawBody, true);
                if (is_array($decodedBody)) {
                    $requestToken = (string)($decodedBody['securityToken'] ?? '');
                }
            }
        }

        return $requestToken !== '' && hash_equals($sessionToken, $requestToken);
    }
}

class PaypalacAjaxEndpoint extends PaypalacAjaxEndpointRunner
{
    public function execute(string $endpointFile)
    {
        return $this->runEndpoint($endpointFile);
    }
}
