<?php
/**
 * PayPal Advanced Checkout for Zen Cart German 1.5.7k
 * Zen Cart German Specific (zencartpro adaptations) 
 * Zen Cart German Version - www.zen-cart-pro.at
 * @copyright Copyright 2026 Numinix (www.numinix.com)
 * @copyright Copyright 2026 PayPal Advanced Checkout contributors
 * @copyright Copyright 2003-2026 Zen Cart Development Team 
 * @license https://www.zen-cart-pro.at/license/3_0.txt GNU General Public License V3.0
 * @version $Id: paypalac_admin_assets.php 2026-12-20 15:05:14Z webchills $
 */
/**
 * URL helpers for static admin assets served directly from zc_plugins.
 */
if (!function_exists('paypalac_admin_asset_url')) {
    function paypalac_admin_asset_url(string $relative): string
    {
        static $base = null;
        if ($base === null) {
            $versionRoot = dirname(__DIR__, 4);
            $pluginKey = basename(dirname($versionRoot));
            $pluginVersion = basename($versionRoot);
            $catalogBase = defined('DIR_WS_CATALOG') ? (string)DIR_WS_CATALOG : '/';
            $base = rtrim($catalogBase, '/') . '/zc_plugins/' . rawurlencode($pluginKey) . '/' . rawurlencode($pluginVersion) . '/admin/';
        }
        return $base . ltrim(str_replace('\\', '/', $relative), '/');
    }
}

if (!function_exists('paypalac_admin_require_page_access')) {
    /**
     * Zen Cart 1.5.7k German routes encapsulated admin pages through admin/index.php, so
     * the core PHP_SELF-based page check cannot distinguish one plugin page
     * from another. Enforce the registered admin-page grants explicitly here.
     */
    function paypalac_admin_require_page_access(string $page): void
    {
        if (function_exists('zen_is_superuser') && zen_is_superuser()) {
            return;
        }
        if (function_exists('check_page') && check_page($page, $_GET)) {
            return;
        }

        zen_redirect(zen_href_link(FILENAME_DENIED, '', 'SSL'));
        exit;
    }
}

if (!function_exists('paypalac_admin_require_payment_modules_access')) {
    /**
     * Hidden utility pages that operate on payment-module configuration are
     * allowed only for admins granted the payment modules page.
     */
    function paypalac_admin_require_payment_modules_access(): void
    {
        if (function_exists('zen_is_superuser') && zen_is_superuser()) {
            return;
        }
        if (function_exists('check_page') && check_page(FILENAME_MODULES, ['set' => 'payment'])) {
            return;
        }

        zen_redirect(zen_href_link(FILENAME_DENIED, '', 'SSL'));
        exit;
    }
}
