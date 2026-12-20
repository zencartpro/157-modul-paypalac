<?php
/**
 * PayPal Advanced Checkout for Zen Cart German 1.5.7k
 * Zen Cart German Specific (zencartpro adaptations) 
 * Zen Cart German Version - www.zen-cart-pro.at
 * @copyright Copyright 2026 Numinix (www.numinix.com)
 * @copyright Copyright 2026 PayPal Advanced Checkout contributors
 * @copyright Copyright 2003-2026 Zen Cart Development Team 
 * @license https://www.zen-cart-pro.at/license/3_0.txt GNU General Public License V3.0
 * @version $Id: autoPaypalacAdmin.php 2026-12-20 15:05:14Z webchills $
 */
/** 
 * Admin handles package tracking updates. 
 */

use PayPalAdvancedCheckout\Api\Data\CountryCodes;
use PayPalAdvancedCheckout\Api\PayPalAdvancedCheckoutApi;
use PayPalAdvancedCheckout\Zc2Pp\Amount;
use Zencart\Traits\ObserverManager;

if (!function_exists('ppac_admin_require_catalog_modules_file')) {
    /**
     * Load a catalog payment-module file for the admin observer.
     *
     * Encapsulated installs keep catalog modules under
     * zc_plugins|_plugins/.../catalog/includes/modules/ — not docroot includes/.
     * Do not use admin DIR_WS_MODULES (admin-relative) or assume DIR_FS_CATALOG is sane.
     *
     * @param string $relativeUnderModules e.g. payment/paypal/ppacAutoload.php
     * @param string $fromDir Typically __DIR__ of this observer
     */
    function ppac_admin_require_catalog_modules_file(string $relativeUnderModules, string $fromDir): void
    {
        $relativeUnderModules = ltrim(str_replace('\\', '/', $relativeUnderModules), '/');

        // Encapsulated: .../vX.Y.Z/admin/includes/classes/observers → .../vX.Y.Z/catalog/includes/modules/
        $encapsulated = dirname($fromDir, 4) . '/catalog/includes/modules/' . $relativeUnderModules;
        if (is_file($encapsulated)) {
            require_once $encapsulated;
            return;
        }

        $bestPluginPath = null;
        $bestVersion = '0.0.0';
        $legacyPath = null;

        if (defined('DIR_FS_CATALOG') && is_string(DIR_FS_CATALOG)) {
            $root = rtrim(str_replace('\\', '/', DIR_FS_CATALOG), '/');
            // Empty or "/" alone would search the filesystem root — skip.
            if ($root !== '') {
                $legacy = $root . '/includes/modules/' . $relativeUnderModules;
                if (is_file($legacy)) {
                    $legacyPath = $legacy;
                }

                foreach (['zc_plugins', '_plugins'] as $pluginBucket) {
                    $pluginRoot = $root . '/' . $pluginBucket . '/PayPalAdvancedCheckout';
                    if (!is_dir($pluginRoot)) {
                        continue;
                    }
                    foreach (glob($pluginRoot . '/v*', GLOB_ONLYDIR) ?: [] as $versionDir) {
                        $folder = basename($versionDir);
                        if (!preg_match('/^v\d+(?:\.\d+){0,2}$/', $folder)) {
                            continue;
                        }
                        $candidate = $versionDir . '/catalog/includes/modules/' . $relativeUnderModules;
                        if (!is_file($candidate)) {
                            continue;
                        }
                        $semver = ltrim($folder, 'v');
                        if ($bestPluginPath === null || version_compare($semver, $bestVersion, '>')) {
                            $bestVersion = $semver;
                            $bestPluginPath = $candidate;
                        }
                    }
                }
            }
        }

        // Prefer the encapsulated package over a stale overlay copy under includes/
        if ($bestPluginPath !== null) {
            require_once $bestPluginPath;
            return;
        }
        if ($legacyPath !== null) {
            require_once $legacyPath;
            return;
        }

        throw new RuntimeException(
            'PayPal Advanced Checkout catalog module file not found: ' . $relativeUnderModules
        );
    }
}

ppac_admin_require_catalog_modules_file('payment/paypal/ppacAutoload.php', __DIR__);

class zcObserverPaypalacAdmin
{
    use ObserverManager;

    protected bool $adminBeforeInsertDone = false;

    public function __construct()
    {
        // -----
        // If the paypalac payment-module isn't installed or isn't configured to be enabled,
        // then nothing further to do here.
        //
        if (!defined('MODULE_PAYMENT_PAYPALAC_STATUS') || MODULE_PAYMENT_PAYPALAC_STATUS !== 'True') {
            return;
        }

        if (!IS_ADMIN_FLAG) {
            return;
        }
        $this->attach($this, ['ZEN_UPDATE_ORDERS_HISTORY_AFTER_INSERT']);
        if (zen_get_zcversion() < 2.2) {
            $this->attach($this, ['ZEN_UPDATE_ORDERS_HISTORY_BEFORE_INSERT']);
        }
    }

    /**
     * @param array $data [int orders_id, int orders_status_id, date_added, int customer_notified, comments, updated_by]
     */
    public function updateZenUpdateOrdersHistoryBeforeInsert(&$class, $eventID, $null, array $data): void
    {
        $this->updateZenUpdateOrdersHistoryAfterInsert($class, $eventID, 0, $data);
        $this->detach($this, ['ZEN_UPDATE_ORDERS_HISTORY_BEFORE_INSERT']);
        $this->adminBeforeInsertDone = true;
    }

    /**
     * @param array $data [int orders_id, int orders_status_id, date_added, int customer_notified, comments, updated_by]
     */
    public function updateZenUpdateOrdersHistoryAfterInsert(&$class, $eventID, int $osh_id, array $data): void
    {
        if ($this->adminBeforeInsertDone) {
            // avoid double-processing when attached to an older version's ZEN_UPDATE_ORDERS_HISTORY_BEFORE_INSERT
            return;
        }
        // -----
        // Tracking numbers come from the order-status form's track_id1..track_id5 fields,
        // which the Ty Package Tracking plugin adds.  Spaces are removed; empty fields skipped.
        //
        $track_ids = [];
        foreach (range(1, 5) as $slot) {
            $posted = (string)($_POST["track_id$slot"] ?? '');
            if ($posted !== '') {
                $track_ids[$slot] = str_replace(' ', '', zen_db_prepare_input($posted));
            }
        }
        if (empty($track_ids)) {
            return;
        }

        // -----
        // The order's first PayPal record (the one written when the order was placed) gives
        // the PayPal transaction the tracking is attached to.
        //
        global $db;
        $order_id = (int)$data['orders_id'];
        $first_record = $db->Execute(
            'SELECT txn_id, txn_type FROM ' . TABLE_PAYPAL .
            " WHERE order_id = $order_id" .
            ' ORDER BY date_added ASC, parent_txn_id ASC, paypal_ipn_id ASC',
            1
        );
        if ($first_record->EOF) {
            return;
        }
        $paypal = $first_record->fields;

        ppac_admin_require_catalog_modules_file('payment/paypalac.php', __DIR__);
        [$client_id, $secret] = \paypalac::getEnvironmentInfo();
        $ppr = new PayPalAdvancedCheckoutApi(MODULE_PAYMENT_PAYPALAC_SERVER, $client_id, $secret);

        foreach ($track_ids as $i => $tracking_number) {
            if (empty($tracking_number)) {
                continue;
            }
            // Add the tracking number to the PayPal transaction.
            $carrier_name = defined("CARRIER_NAME_$i") && trim((string)constant("CARRIER_NAME_$i")) !== '' ? constant("CARRIER_NAME_$i") : 'OTHER';
            $result = $ppr->updatePackageTracking($paypal['txn_id'], $tracking_number, $carrier_name, 'ADD');
        }

        // De-register, to prevent multiple insertions in this cycle.
        $this->detach($this, ['ZEN_UPDATE_ORDERS_HISTORY_AFTER_INSERT']);
    }
}

if (!function_exists('zen_get_zcversion')) {
    function zen_get_zcversion()
    {
        return PROJECT_VERSION_MAJOR . '.' . PROJECT_VERSION_MINOR;
    }
}
