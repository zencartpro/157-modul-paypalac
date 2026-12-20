<?php
/**
 * PayPal Advanced Checkout for Zen Cart German 1.5.7k
 * Zen Cart German Specific (zencartpro adaptations) 
 * Zen Cart German Version - www.zen-cart-pro.at
 * @copyright Copyright 2026 Numinix (www.numinix.com)
 * @copyright Copyright 2026 PayPal Advanced Checkout contributors
 * @copyright Copyright 2003-2026 Zen Cart Development Team 
 * @license https://www.zen-cart-pro.at/license/3_0.txt GNU General Public License V3.0
 * @version $Id: header_php.php 2026-12-20 15:05:14Z webchills $
 */
// Encapsulated page endpoint: application_top has already loaded for index.php?main_page=ppac_listener.
// -----
// If the paypalac payment module is not installed or is totally disabled, nothing further to be
// done here.  Kill any session and whitescreen since it's an invalid access.
//
if (!defined('MODULE_PAYMENT_PAYPALAC_STATUS') || MODULE_PAYMENT_PAYPALAC_STATUS === 'False') {
    // @TODO - set a header to 403 Forbidden? or 401 Unauthorized? or 400 Bad Request?
    require DIR_WS_INCLUDES . 'application_bottom.php';
    die();
}

require_once dirname(__DIR__, 2) . '/payment/paypal/ppacAutoload.php';

use PayPalAdvancedCheckout\Api\PayPalAdvancedCheckoutApi;
use PayPalAdvancedCheckout\Common\CheckoutRecovery;
use PayPalAdvancedCheckout\Common\Logger;
use PayPalAdvancedCheckout\Common\PaymentLanguage as LanguageCompatibility;

LanguageCompatibility::load();

$op = $_GET['op'] ?? '';
$logger = new Logger();
if (defined('MODULE_PAYMENT_PAYPALAC_DEBUGGING') && strpos(MODULE_PAYMENT_PAYPALAC_DEBUGGING, 'Log') !== false) {
    $logger->enableDebug();
}
$serverLabel = defined('MODULE_PAYMENT_PAYPALAC_SERVER') ? MODULE_PAYMENT_PAYPALAC_SERVER : 'unknown';
$logger->write("ppac_listener ($op, " . $serverLabel . ") starts.\n" . Logger::logJSON($_GET), true, 'before');

$valid_operations = ['cancel', 'return', '3ds_cancel', '3ds_return', 'sub_return', 'sub_cancel'];
if (!in_array($op, $valid_operations, true)) {
    unset($_SESSION['PayPalAdvancedCheckout']['Order']);
    $zco_notifier->notify('NOTIFY_PPR_LISTENER_UNKNOWN_OPERATION', ['op' => $op]);
    zen_redirect(zen_href_link(FILENAME_DEFAULT));  //- FIXME? Perhaps FILENAME_TIME_OUT would be better, since that would kill any session.
}

// -----
// Either the customer chose to pay ...
//
// 1) ... with their PayPal Wallet, was sent to PayPal to choose their means
//    of payment and the customer chose to cancel-back from PayPal.
// 2) ... with a credit-card (which required 3DS verification) and the
//    customer chose to cancel-back from the 3DS authorization link.
//
// In either case, the customer is redirected back to the payment phase of the
// checkout process.
//
if ($op === 'cancel' || $op === '3ds_cancel') {
    unset($_SESSION['PayPalAdvancedCheckout']['Order']['PayerAction']);
    zen_redirect(zen_href_link(FILENAME_CHECKOUT_PAYMENT, '', 'SSL'));
}

// -----
// PayPal-managed subscription branch. When op == sub_return / sub_cancel the
// customer is returning from PayPal's Subscriptions approval page. The token
// PayPal sends is subscription_id, not order id. We validate it against the
// session, mark Subscription.confirmed, and redirect to checkout_confirmation
// so the customer can finalize the order. Cancel returns the customer to the
// payment phase with the session cleared.
//
if ($op === 'sub_cancel') {
    unset($_SESSION['PayPalAdvancedCheckout']['Subscription']);
    $logger->write('ppac_listener: subscription cancelled by customer at PayPal; redirecting to checkout_payment.', true, 'after');
    zen_redirect(zen_href_link(FILENAME_CHECKOUT_PAYMENT, '', 'SSL'));
}

if ($op === 'sub_return') {
    $incomingSubscriptionId = (string)($_GET['subscription_id'] ?? $_GET['token'] ?? '');
    $sessionSubscriptionId = (string)($_SESSION['PayPalAdvancedCheckout']['Subscription']['id'] ?? '');

    if ($incomingSubscriptionId === '' || $sessionSubscriptionId === '' || !hash_equals($sessionSubscriptionId, $incomingSubscriptionId)) {
        $logger->write(
            'ppac_listener: subscription return token mismatch (got "' . $incomingSubscriptionId
            . '", session has "' . $sessionSubscriptionId . '"); redirecting to default.',
            true,
            'after'
        );
        unset($_SESSION['PayPalAdvancedCheckout']['Subscription']);
        zen_redirect(zen_href_link(FILENAME_DEFAULT));
    }

    // Verify status at PayPal before letting the customer finalize the order.
    require_once dirname(__DIR__, 2) . '/payment/paypalac.php';
    [$client_id, $secret] = paypalac::getEnvironmentInfo();
    $ppr = new PayPalAdvancedCheckoutApi(MODULE_PAYMENT_PAYPALAC_SERVER, $client_id, $secret);
    $subscriptionStatusResponse = $ppr->getSubscription($incomingSubscriptionId);
    if (!is_array($subscriptionStatusResponse) || !isset($subscriptionStatusResponse['status'])) {
        $logger->write('ppac_listener: getSubscription failed on return; redirecting to shopping cart.', true, 'after');
        unset($_SESSION['PayPalAdvancedCheckout']['Subscription']);
        zen_redirect(zen_href_link(FILENAME_SHOPPING_CART));
    }

    $remoteStatus = strtoupper((string)$subscriptionStatusResponse['status']);
    if (!in_array($remoteStatus, ['APPROVAL_PENDING', 'APPROVED', 'ACTIVE'], true)) {
        $logger->write("ppac_listener: subscription $incomingSubscriptionId returned with unexpected status $remoteStatus; redirecting to checkout_payment.", true, 'after');
        unset($_SESSION['PayPalAdvancedCheckout']['Subscription']);
        zen_redirect(zen_href_link(FILENAME_CHECKOUT_PAYMENT, '', 'SSL'));
    }

    $_SESSION['PayPalAdvancedCheckout']['Subscription']['status'] = $remoteStatus;
    $_SESSION['PayPalAdvancedCheckout']['Subscription']['confirmed'] = true;

    // Pull the PayerAction we stashed in createPayPalSubscription so we can
    // replay the customer's original POST against the page they came from.
    // For OPRC this is the AJAX checkout endpoint (current_page_base='checkout_process'),
    // for stock Zen Cart it's checkout_confirmation -- in both cases the
    // self-submitting form below drops the customer straight into the
    // remainder of the checkout pipeline so paypalac::before_process can
    // observe Subscription.confirmed and mark the order Pending Subscription
    // Activation, then redirect to checkout_success. Without this the
    // customer would land on the bare checkout_confirmation page and have
    // to click Confirm Order by hand.
    $payerAction = $_SESSION['PayPalAdvancedCheckout']['Subscription']['PayerAction'] ?? null;
    if (!is_array($payerAction) || empty($payerAction['redirect_page'])) {
        $logger->write(
            "ppac_listener: subscription $incomingSubscriptionId approved (status=$remoteStatus) but PayerAction missing from session; falling back to checkout_confirmation.",
            true,
            'after'
        );
        zen_redirect(zen_href_link(FILENAME_CHECKOUT_CONFIRMATION, '', 'SSL'));
    }

    $logger->write(
        "ppac_listener: subscription $incomingSubscriptionId approved (status=$remoteStatus); "
        . "posting customer back to '" . $payerAction['redirect_page'] . "' to finalize.",
        true,
        'after'
    );

    $redirect_page = (string)$payerAction['redirect_page'];
    $savedPosts = is_array($payerAction['savedPosts'] ?? null) ? $payerAction['savedPosts'] : [];

    // Tail of this file already contains a self-submitting form that POSTs
    // $savedPosts to $redirect_page using the same spinner UX as the regular
    // return path. Reuse it by exposing those two variables and falling
    // through to the rendering block at the bottom, after unsetting the
    // PayerAction so a refresh/back doesn't replay it.
    unset($_SESSION['PayPalAdvancedCheckout']['Subscription']['PayerAction']);
    // From here, drop into the shared self-submitting form section. Note:
    // the existing block expects $_SESSION['PayPalAdvancedCheckout']['Order']
    // ['PayerAction']['savedPosts'] but we'll synthesize the relevant inputs
    // inline below to keep the two code paths cleanly separated.
    ?>
<html>
<body onload="document.transfer_form.submit();">
    <style>
#lds-wrapper { top: 0; left: 0; width: 100%; height: 100%; }
.lds-ring { display: inline-block; position: relative; top: 50%; margin-top: -40px; left: 50%; margin-left: -40px; width: 80px; height: 80px; }
.lds-ring div { box-sizing: border-box; display: block; position: absolute; width: 64px; height: 64px; margin: 8px; border: 8px solid #002b7f; border-radius: 50%; animation: lds-ring 1.2s cubic-bezier(0.5, 0, 0.5, 1) infinite; border-color: #002b7f transparent transparent transparent; }
.lds-ring div:nth-child(1) { animation-delay: -0.45s; }
.lds-ring div:nth-child(2) { animation-delay: -0.3s; }
.lds-ring div:nth-child(3) { animation-delay: -0.15s; }
@keyframes lds-ring { 0% { transform: rotate(0deg); } 100% { transform: rotate(360deg); } }
    </style>
    <div id="lds-wrapper"><div class="lds-ring"><div></div><div></div><div></div><div></div></div></div>
    <form action="<?php echo zen_href_link($redirect_page); ?>" name="transfer_form" method="post">
<?php
    foreach ($savedPosts as $key => $value) {
        if (is_string($value)) {
            echo zen_draw_hidden_field($key, $value);
            continue;
        }
        if (is_array($value)) {
            $array_key_name = $key . '[:sub_key:]';
            foreach ($value as $sub_key => $sub_value) {
                echo zen_draw_hidden_field(str_replace(':sub_key:', $sub_key, $array_key_name), (string)$sub_value);
            }
        }
    }
    ?>
    </form>
</body>
</html>
    <?php
    require DIR_WS_INCLUDES . 'application_bottom.php';
    exit;
}

if ($op === 'return' && (!isset($_GET['token'], $_SESSION['PayPalAdvancedCheckout']['Order']['id']) || !hash_equals((string)$_SESSION['PayPalAdvancedCheckout']['Order']['id'], (string)$_GET['token']))) {
    unset($_SESSION['PayPalAdvancedCheckout']['Order']);
    zen_redirect(zen_href_link(FILENAME_DEFAULT));  //- FIXME? Perhaps FILENAME_TIME_OUT would be better, since that would kill any session.
}

// -----
// Customer chose to pay with their PayPal, was sent to PayPal where the chose their means
// of payment and chose to return to the site to review/pay their order prior to
// confirmation OR the customer's payment choice was a credit card which
// subsequently required a 3DS authorization and was redirected back here
// to complete the transaction.
//
// The 'PayerAction' session element is set with the values to be posted
// back to the pertinent phase of the checkout process.  If (for some
// unknown reason) that element's not present, the customer's sent
// back to the payment phase of the checkout process.
//
if (!isset($_SESSION['PayPalAdvancedCheckout']['Order']['PayerAction'])) {
    $logger->write('ppac_listener, redirecting to checkout_payment; no PayerAction variables.', true, 'after');
    zen_redirect(zen_href_link(FILENAME_CHECKOUT_PAYMENT, '', 'SSL'));
}

// -----
// If we've gotten here, this was either a successful callback for the
// customer's PayPal Wallet selection or the customer has completed
// a 3DS verification for a credit-card payment.
//
require_once dirname(__DIR__, 2) . '/payment/paypalac.php';
[$client_id, $secret] = paypalac::getEnvironmentInfo();

$ppr = new PayPalAdvancedCheckoutApi(MODULE_PAYMENT_PAYPALAC_SERVER, $client_id, $secret);
$ppr->setKeepTxnLinks(true);
$order_status = $ppr->getOrderStatus($_SESSION['PayPalAdvancedCheckout']['Order']['id']);
if ($order_status === false) {
    unset($_SESSION['PayPalAdvancedCheckout']['Order']);
    $logger->write('==> getOrderStatus failed, redirecting to shopping-cart', true, 'after');
    zen_redirect(zen_href_link(FILENAME_SHOPPING_CART));
}

// -----
// If this is a 3DS verification return, check the associated parameters to see
// if the order should proceed.  Refer to the following link for additional information:
//
// https://developer.paypal.com/docs/checkout/advanced/customize/3d-secure/response-parameters/
//
if ($op === '3ds_return') {
    $auth_result = $order_status['payment_source']['card']['authentication_result'] ?? [];
    $liability_shift = $auth_result['liability_shift'] ?? 'UNKNOWN';
    $enrollment_status = $auth_result['three_d_secure']['enrollment_status'] ?? '';
    if ($liability_shift === 'UNKNOWN' || ($enrollment_status === 'Y' && $liability_shift === 'NO')) {
        $messageStack->add_session('checkout_payment', MODULE_PAYMENT_PAYPALAC_REDIRECT_LISTENER_TRY_AGAIN, 'error');
        unset($_SESSION['PayPalAdvancedCheckout']['Order']['PayerAction'], $_SESSION['PayPalAdvancedCheckout']['Order']['authentication_result']);
        zen_redirect(zen_href_link(FILENAME_CHECKOUT_PAYMENT, '', 'SSL'));
    }
}

// -----
// Save the PayPal status response's status in the session-based PayPal
// order array and indicate that the wallet- (or card-) payment has been confirmed so that
// the base payment module "knows" that the payment-confirmation (or creation) at PayPal
// has been completed.
//
$_SESSION['PayPalAdvancedCheckout']['Order']['status'] = $order_status['status'];
if ($op === 'return') {
    $_SESSION['PayPalAdvancedCheckout']['Order'] = array_replace(
        $_SESSION['PayPalAdvancedCheckout']['Order'],
        CheckoutRecovery::sessionOrderFromPayPalResponse(
            $order_status,
            (string)($_SESSION['PayPalAdvancedCheckout']['Order']['guid'] ?? ''),
            (string)($_SESSION['PayPalAdvancedCheckout']['Order']['payment_source'] ?? 'paypal'),
            (array)($_SESSION['PayPalAdvancedCheckout']['Order']['amount_mismatch'] ?? [])
        )
    );
    $_SESSION['PayPalAdvancedCheckout']['Order']['wallet_payment_confirmed'] = true;
} else {
    $_SESSION['PayPalAdvancedCheckout']['Order']['3DS_response'] = $_SESSION['PayPalAdvancedCheckout']['Order']['PayerAction']['ccInfo'];
    $_SESSION['PayPalAdvancedCheckout']['Order']['authentication_result'] = $auth_result;
}

// -----
// Hand the customer back to the checkout page that started the payer-action.
// The page's original POST values are replayed through an auto-submitting
// form, so checkouts that skip the confirmation page (e.g. OPC) continue
// without the customer re-entering anything.
//
$redirect_page = $_SESSION['PayPalAdvancedCheckout']['Order']['PayerAction']['redirect_page']
    ?? $_SESSION['PayPalAdvancedCheckout']['Order']['PayerAction']['current_page_base'];
$logger->write("ppac_listener ($op): posting back to $redirect_page.", true, 'after');
?>
<!DOCTYPE html>
<html <?php echo HTML_PARAMS; ?>>
<head>
    <meta charset="<?php echo CHARSET; ?>">
    <meta name="robots" content="noindex, nofollow">
    <title><?php echo zen_output_string_protected(STORE_NAME); ?></title>
    <style>
        body {
            margin: 0;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            font-family: sans-serif;
            color: #555;
        }
        .ppac-spinner {
            width: 48px;
            height: 48px;
            border: 5px solid #ddd;
            border-top-color: #0070ba;
            border-radius: 50%;
            animation: ppac-spin 0.9s linear infinite;
        }
        @keyframes ppac-spin {
            to { transform: rotate(360deg); }
        }
    </style>
</head>
<body onload="document.forms['transfer_form'].submit();">
    <div class="ppac-spinner" role="status" aria-label="Processing"></div>
    <noscript><p>JavaScript is required to finish your checkout.</p></noscript>
    <form action="<?php echo zen_href_link($redirect_page); ?>" name="transfer_form" method="post">
<?php
foreach ($_SESSION['PayPalAdvancedCheckout']['Order']['PayerAction']['savedPosts'] as $key => $value) {
    if (is_string($value)) {
        echo zen_draw_hidden_field($key, $value);
        continue;
    }

    $array_key_name = $key . '[:sub_key:]';
    foreach ($value as $sub_key => $sub_value) {
        echo zen_draw_hidden_field(str_replace(':sub_key:', $sub_key, $array_key_name), $sub_value);
    }
}
unset($_SESSION['PayPalAdvancedCheckout']['Order']['PayerAction']);
?>
    </form>
</body>
</html>
<?php
require DIR_WS_INCLUDES . 'application_bottom.php';
exit;
