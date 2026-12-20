<?php
/**
 * @copyright Copyright 2023-2026 PayPal Advanced Checkout contributors
 * @license https://www.zen-cart.com/license/2_0.txt GNU Public License V2.0
 */
/**
 * Shared CLI bootstrap for PayPal Advanced Checkout cron jobs.
 *
 * These scripts live inside zc_plugins and are intended to be invoked by the
 * system cron using their absolute CLI path. They must never run through a web
 * request, even if a server misconfiguration makes plugin PHP reachable.
 */
if (php_sapi_name() !== 'cli') {
    if (!headers_sent()) {
        http_response_code(403);
        header('Content-Type: text/plain; charset=UTF-8');
    }
    echo "Forbidden\n";
    exit(1);
}

$ppacConfigure = null;
$ppacWalk = __DIR__;
for ($ppacI = 0; $ppacI < 10; $ppacI++) {
    $candidate = $ppacWalk . '/includes/configure.php';
    if (is_file($candidate)) {
        $ppacConfigure = $candidate;
        break;
    }
    $parent = dirname($ppacWalk);
    if ($parent === $ppacWalk) {
        break;
    }
    $ppacWalk = $parent;
}

if ($ppacConfigure === null) {
    fwrite(STDERR, "PayPal Advanced Checkout cron: includes/configure.php not found.\n");
    exit(1);
}

require $ppacConfigure;
ini_set('include_path', DIR_FS_CATALOG . PATH_SEPARATOR . ini_get('include_path'));
chdir(DIR_FS_CATALOG);
require_once 'includes/application_top.php';

// catalog/ directory of this encapsulated plugin version.
$ppacCatalogRoot = dirname(__DIR__);

// Cron can be enabled before the first admin page view on a fresh install.
// Ensure the plugin-owned recurring/subscription schema exists before any
// worker queries it. These helpers are idempotent and only touch PPAC tables.
require_once $ppacCatalogRoot . '/includes/modules/payment/paypal/ppacAutoload.php';
\PayPalAdvancedCheckout\Common\SavedCreditCardsManager::ensureSchema();
\PayPalAdvancedCheckout\Common\SubscriptionManager::ensureSchema();
\PayPalAdvancedCheckout\Common\VaultManager::ensureSchema();
