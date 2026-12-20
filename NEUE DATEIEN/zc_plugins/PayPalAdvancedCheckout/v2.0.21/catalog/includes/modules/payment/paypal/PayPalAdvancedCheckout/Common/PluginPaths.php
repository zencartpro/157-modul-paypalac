<?php
/**
 * PayPal Advanced Checkout for Zen Cart German 1.5.7k
 * Zen Cart German Specific (zencartpro adaptations) 
 * Zen Cart German Version - www.zen-cart-pro.at
 * @copyright Copyright 2026 Numinix (www.numinix.com)
 * @copyright Copyright 2026 PayPal Advanced Checkout contributors
 * @copyright Copyright 2003-2026 Zen Cart Development Team 
 * @license https://www.zen-cart-pro.at/license/3_0.txt GNU General Public License V3.0
 * @version $Id: PluginPaths.php 2026-12-20 17:15:14Z webchills $
 */
/**
 * Filesystem helpers for encapsulated PayPal Advanced Checkout assets.
 * 
 */

namespace PayPalAdvancedCheckout\Common;

class PluginPaths
{
    /**
     * Absolute path to catalog/includes/modules/payment/paypal/PayPalAdvancedCheckout/
     */
    public static function supportDir(): string
    {
        return str_replace('\\', '/', dirname(__DIR__) . '/');
    }

    /**
     * Absolute path to a file under the support directory.
     */
    public static function supportFile(string $relative): string
    {
        return self::supportDir() . ltrim(str_replace('\\', '/', $relative), '/');
    }

    /**
     * Absolute path to catalog/includes/modules/payment/paypal/
     */
    public static function paypalDir(): string
    {
        return str_replace('\\', '/', dirname(self::supportDir()) . '/');
    }

    /**
     * Public catalog-relative URL for a static asset shipped inside zc_plugins.
     * Zen Cart's zc_plugins/.htaccess deliberately permits css/js/images while
     * denying PHP execution, so these files do not need to be copied into the
     * storefront's public images/ tree.
     */
    public static function publicImageUrl(string $filename): string
    {
        return self::pluginCatalogUrl('includes/modules/payment/paypal/PayPalAdvancedCheckout/images/' . ltrim($filename, '/'));
    }

    /**
     * Build a catalog web URL for a static file inside this encapsulated plugin.
     */
    public static function pluginCatalogUrl(string $relative): string
    {
        $versionRoot = dirname(__DIR__, 7);
        $pluginKey = basename(dirname($versionRoot));
        $pluginVersion = basename($versionRoot);
        $base = defined('DIR_WS_CATALOG') ? (string)DIR_WS_CATALOG : '/';
        return rtrim($base, '/') . '/zc_plugins/' . rawurlencode($pluginKey) . '/' . rawurlencode($pluginVersion) . '/catalog/' . ltrim(str_replace('\\', '/', $relative), '/');
    }

    /**
     * Build an absolute storefront page URL for an encapsulated page endpoint.
     * PayPal return/webhook URLs must not be HTML-encoded, so this intentionally
     * does not use zen_href_link().
     */
    public static function catalogPageUrl(string $mainPage, array $params = []): string
    {
        $useSsl = defined('HTTPS_SERVER') && trim((string)HTTPS_SERVER) !== '';
        $server = $useSsl ? (string)HTTPS_SERVER : (string)(defined('HTTP_SERVER') ? HTTP_SERVER : '');
        $path = $useSsl && defined('DIR_WS_HTTPS_CATALOG') ? (string)DIR_WS_HTTPS_CATALOG : (string)(defined('DIR_WS_CATALOG') ? DIR_WS_CATALOG : '/');
        $base = rtrim($server, '/') . '/' . ltrim($path, '/');
        $query = array_merge(['main_page' => $mainPage], $params);
        return rtrim($base, '/') . '/index.php?' . http_build_query($query, '', '&');
    }

    /**
     * Absolute URL PayPal should post webhook notifications to.
     *
     * Hybrid/legacy stores (and overlays upgrading from pre-encapsulated
     * releases) can carry a root-level ppac_webhook.php endpoint that boots
     * Zen Cart with the dedicated 'webhook' autoloader instead of the full
     * storefront bootstrap.  That bootstrap deliberately skips init_customer_auth,
     * so webhook delivery still succeeds while the store is in maintenance mode
     * or requires login to browse.  When that endpoint file is present it is
     * the preferred target; otherwise the encapsulated page route is used.
     */
    public static function webhookUrl(): string
    {
        if (defined('DIR_FS_CATALOG') && is_file(rtrim((string)DIR_FS_CATALOG, '/\\') . '/ppac_webhook.php')) {
            $useSsl = defined('HTTPS_SERVER') && trim((string)HTTPS_SERVER) !== '';
            $server = $useSsl ? (string)HTTPS_SERVER : (string)(defined('HTTP_SERVER') ? HTTP_SERVER : '');
            $path = $useSsl && defined('DIR_WS_HTTPS_CATALOG') ? (string)DIR_WS_HTTPS_CATALOG : (string)(defined('DIR_WS_CATALOG') ? DIR_WS_CATALOG : '/');
            $base = rtrim($server, '/') . '/' . ltrim($path, '/');
            return rtrim($base, '/') . '/ppac_webhook.php';
        }
        return self::catalogPageUrl('ppac_webhook');
    }

    /**
     * Append query parameters to a URL that may already contain a query string.
     */
    public static function appendQueryParams(string $url, array $params): string
    {
        if ($params === []) {
            return $url;
        }
        $fragment = '';
        $hashPos = strpos($url, '#');
        if ($hashPos !== false) {
            $fragment = substr($url, $hashPos);
            $url = substr($url, 0, $hashPos);
        }
        $separator = (strpos($url, '?') === false) ? '?' : '&';
        return $url . $separator . http_build_query($params, '', '&') . $fragment;
    }

    /**
     * Legacy no-op retained for compatibility with older PPAC support code.
     * Images are now served directly from the encapsulated plugin tree.
     */
    public static function ensurePublicImages(): void
    {
    }

    /**
     * Read a support-directory asset for inline script/style output.
     */
    public static function readSupportFile(string $relative): string
    {
        $path = self::supportFile($relative);
        if (!is_file($path)) {
            return '';
        }
        $contents = file_get_contents($path);
        return $contents === false ? '' : $contents;
    }

    /**
     * Wrap a JS support file for safe embedding inside an HTML <script> tag.
     *
     * Escapes "</" so a literal closing tag inside a string/comment (e.g. "</div>")
     * cannot terminate the HTML script element early when this markup is printed
     * into checkout selection HTML (including via OPRC innerHTML refresh).
     */
    public static function inlineScriptTag(string $relative): string
    {
        $js = self::readSupportFile($relative);
        if ($js === '') {
            return '';
        }
        return '<script>' . str_replace('</', '<\/', $js) . '</script>';
    }
}
