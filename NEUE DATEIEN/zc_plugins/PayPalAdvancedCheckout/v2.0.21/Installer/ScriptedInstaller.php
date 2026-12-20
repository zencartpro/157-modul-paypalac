<?php
/**
 * @copyright Copyright 2023-2026 PayPal Advanced Checkout contributors
 * @license https://www.zen-cart.com/license/2_0.txt GNU Public License V2.0
 */
/**
 * PayPalAdvancedCheckout – Scripted Installer
 *
 * Encapsulated Zen Cart 2.1+ install/upgrade/uninstall. The installer does not
 * copy runtime files into the storefront root, includes/, ajax/, cron/, or the
 * admin directory. Storefront modules/pages/ajax classes are loaded directly
 * from zc_plugins by Zen Cart; static css/js/image assets are also served from
 * the plugin tree.
 *
 * Upgrade cleanup is limited to deleting the exact root/ajax/cron/image copies
 * deployed by PPAC v2.0.19 and earlier. No shared directory is removed.
 */

use Zencart\PluginSupport\ScriptedInstaller as ScriptedInstallerBase;

class ScriptedInstaller extends ScriptedInstallerBase
{
    protected string $pluginDirectory = 'PayPalAdvancedCheckout';

    public function executeInstall()
    {
        if (!$this->assertMinimumZcVersion()) {
            return false;
        }

        $this->removeDeprecatedDeployedFiles();
        $this->ensurePluginSchema();
        $this->ensureAdminPages();

        return true;
    }

    protected function executeUpgrade($oldVersion = null)
    {
        if (!$this->assertMinimumZcVersion()) {
            return false;
        }

        $this->removeDeprecatedDeployedFiles();
        $this->ensurePluginSchema();
        $this->ensureAdminPages();

        return true;
    }

    public function executeUninstall()
    {
        if (!defined('PAYPALAC_UNINSTALL_IN_PROGRESS')) {
            define('PAYPALAC_UNINSTALL_IN_PROGRESS', true);
        }

        $this->removePaymentModuleConfiguration();
        $this->removeDeprecatedDeployedFiles();
        $this->removeAdminPages();
        $this->dropPluginTables();
        $this->removePluginLogs();

        return true;
    }

    protected function assertMinimumZcVersion(): bool
    {
        if (!function_exists('zen_get_zcversion')) {
            return true;
        }

        if (version_compare(zen_get_zcversion(), '1.5.6', '<')) {
            $message = defined('ERROR_UNSUPPORTED_ZC_VERSION')
                ? ERROR_UNSUPPORTED_ZC_VERSION
                : 'Zen Cart 1.5.7k deutsch ist erforderlich.';
            $this->errorContainer->addError(0, $message, false, $message);
            return false;
        }

        return true;
    }    

    /**
     * Plugin-owned schema is created at Plugin Manager install/upgrade time so
     * admin pages and webhook handling work before a payment module is
     * installed. These helpers are idempotent and do not touch shared core or
     * legacy-module tables.
     */
    protected function ensurePluginSchema(): void
    {
        require_once dirname(__DIR__) . '/catalog/includes/modules/payment/paypal/ppacAutoload.php';
        \PayPalAdvancedCheckout\Common\VaultManager::ensureSchema();
        \PayPalAdvancedCheckout\Common\SavedCreditCardsManager::ensureSchema();
        \PayPalAdvancedCheckout\Common\SubscriptionManager::ensureSchema();
        \PayPalAdvancedCheckout\Webhooks\WebhookController::createLogTable();
    }

    /**
     * Register admin pages with the constant names expected by admin_access.php.
     */
    protected function ensureAdminPages(): void
    {
        require_once dirname(__DIR__) . '/catalog/includes/modules/payment/paypal/PayPalAdvancedCheckout/Common/AdminPageRegistrar.php';
        \PayPalAdvancedCheckout\Common\AdminPageRegistrar::ensure();
    }

    protected function removeAdminPages(): void
    {
        if (!function_exists('zen_deregister_admin_pages')) {
            return;
        }

        require_once dirname(__DIR__) . '/catalog/includes/modules/payment/paypal/PayPalAdvancedCheckout/Common/AdminPageRegistrar.php';
        $pageKeys = \PayPalAdvancedCheckout\Common\AdminPageRegistrar::pageKeys();

        if (defined('TABLE_ADMIN_PAGES_TO_PROFILES')) {
            global $db;
            foreach (array_chunk($pageKeys, 50) as $pageKeyChunk) {
                $quotedKeys = array_map(static function (string $pageKey): string {
                    return "'" . zen_db_input($pageKey) . "'";
                }, $pageKeyChunk);
                $db->Execute(
                    'DELETE FROM ' . TABLE_ADMIN_PAGES_TO_PROFILES . ' WHERE page_key IN (' . implode(',', $quotedKeys) . ')'
                );
            }
        }

        zen_deregister_admin_pages($pageKeys);
    }

    /**
     * Remove module settings and deregister live PayPal webhooks when possible.
     */
    protected function removePaymentModuleConfiguration(): void
    {
        global $db;

        // Deregister the store's webhook without constructing the storefront
        // payment module. The module constructor depends on storefront language
        // constants and order/session state that are not present in Plugin Manager.
        try {
            $server = defined('MODULE_PAYMENT_PAYPALAC_SERVER') ? (string)MODULE_PAYMENT_PAYPALAC_SERVER : 'live';
            if ($server === 'live') {
                $clientId = defined('MODULE_PAYMENT_PAYPALAC_CLIENTID_L') ? trim((string)MODULE_PAYMENT_PAYPALAC_CLIENTID_L) : '';
                $secret = defined('MODULE_PAYMENT_PAYPALAC_SECRET_L') ? trim((string)MODULE_PAYMENT_PAYPALAC_SECRET_L) : '';
            } else {
                $clientId = defined('MODULE_PAYMENT_PAYPALAC_CLIENTID_S') ? trim((string)MODULE_PAYMENT_PAYPALAC_CLIENTID_S) : '';
                $secret = defined('MODULE_PAYMENT_PAYPALAC_SECRET_S') ? trim((string)MODULE_PAYMENT_PAYPALAC_SECRET_S) : '';
            }

            if ($clientId !== '' && $secret !== '') {
                require_once dirname(__DIR__) . '/catalog/includes/modules/payment/paypal/ppacAutoload.php';
                $api = new \PayPalAdvancedCheckout\Api\PayPalAdvancedCheckoutApi($server, $clientId, $secret);
                $api->unsubscribeWebhooks();
            }
        } catch (Throwable $e) {
            // Configuration rows are removed directly below even when PayPal cannot
            // be reached during uninstall.
        }

        $db->Execute("DELETE FROM " . TABLE_CONFIGURATION . " WHERE configuration_key LIKE 'MODULE\_PAYMENT\_PAYPALAC\_%' OR configuration_key = 'PAYPALAC_LEGACY_CANCELLATIONS_MIGRATED'");
    }

    /**
     * Drop plugin-owned tables and remove plugin-owned rows from the legacy
     * saved-card tables before dropping those tables when they are empty.
     *
     * saved_credit_cards and saved_credit_cards_recurring use generic names
     * because early PPAC releases interoperated with legacy saved-card modules.
     * They can therefore contain rows owned by another integration on upgraded
     * stores. Uninstall removes every row attributable to PPAC and drops those
     * two tables when no foreign rows remain; non-PPAC rows are never deleted.
     * TABLE_PAYPAL is deliberately excluded because paypal is part of the stock
     * Zen Cart schema and may contain transactions for core PayPal modules.
     */
    protected function dropPluginTables(): void
    {
        global $db;

        $prefix = defined('DB_PREFIX') ? DB_PREFIX : '';
        $paypalVault = $this->prefixedTableName($prefix, 'paypal_vault');
        $savedCards = $this->prefixedTableName($prefix, 'saved_credit_cards');
        $savedCardsRecurring = $this->prefixedTableName($prefix, 'saved_credit_cards_recurring');

        $ppacCardIds = [];
        if ($this->tableExists($savedCardsRecurring)) {
            $ppacRows = $this->getPpacSavedCardRecurringRows($savedCardsRecurring, $savedCards, $paypalVault);
            $recurringIds = [];
            foreach ($ppacRows as $ppacRow) {
                $recurringIds[] = (int)$ppacRow['saved_credit_card_recurring_id'];
                if (!empty($ppacRow['saved_credit_card_id'])) {
                    $ppacCardIds[] = (int)$ppacRow['saved_credit_card_id'];
                }
            }
            foreach (array_chunk(array_unique($recurringIds), 250) as $idChunk) {
                if ($idChunk !== []) {
                    $db->Execute(
                        'DELETE FROM `' . $savedCardsRecurring . '` WHERE saved_credit_card_recurring_id IN (' . implode(',', $idChunk) . ')'
                    );
                }
            }
        }

        if ($this->tableExists($savedCards) && $this->tableExists($paypalVault)) {
            if ($this->columnExists($savedCards, 'vault_id')) {
                $db->Execute(
                    'DELETE sc FROM `' . $savedCards . '` sc
                       INNER JOIN `' . $paypalVault . '` pv
                         ON pv.vault_id = sc.vault_id AND pv.customers_id = sc.customers_id
                      WHERE sc.vault_id <> \'\''
                );
            }

            if ($this->columnExists($savedCards, 'paypal_transaction_id')) {
                $vaultWhere = $this->columnExists($savedCards, 'vault_id') ? " WHERE sc.vault_id = ''" : '';
                $db->Execute(
                    'DELETE sc FROM `' . $savedCards . '` sc
                       INNER JOIN `' . $paypalVault . '` pv
                         ON pv.vault_id = sc.paypal_transaction_id AND pv.customers_id = sc.customers_id'
                    . $vaultWhere
                );
            }
        }

        if ($this->tableExists($savedCards) && $ppacCardIds !== []) {
            foreach (array_chunk(array_unique($ppacCardIds), 250) as $idChunk) {
                $db->Execute(
                    'DELETE FROM `' . $savedCards . '`
                      WHERE saved_credit_card_id IN (' . implode(',', $idChunk) . ')
                        AND saved_credit_card_id NOT IN (
                            SELECT saved_credit_card_id FROM `' . $savedCardsRecurring . '`
                        )'
                );
            }
        }

        foreach ([
            'paypal_vault',
            'paypal_subscriptions',
            'paypal_plan_cache',
            'paypalac_webhooks',
            'paypalac_subscription_cancellations',
            'paypal_ac_checkout_reservation',
            'paypal_ac_capture_reservation',
        ] as $table) {
            $tableName = $this->prefixedTableName($prefix, $table);
            $db->Execute('DROP TABLE IF EXISTS `' . $tableName . '`');
        }

        // paypal_webhooks is a legacy shared table used by PayPal RESTful and
        // cannot be attributed to PPAC reliably. Never drop or prune it here.
        $this->dropPaypalTransactionIndex($this->prefixedTableName($prefix, 'paypal'));

        // Drop the generic legacy tables only once all plugin rows have been
        // removed and no rows belonging to another integration remain.
        $this->dropTableIfEmpty($savedCardsRecurring);
        $this->dropTableIfEmpty($savedCards);

        // Rows from the legacy generic cancellation table are migrated to the
        // plugin-owned table during schema upgrades. The legacy table is dropped
        // only when empty because other legacy integrations may have rows in it.
        $this->dropTableIfEmpty($this->prefixedTableName($prefix, 'subscription_cancellations'));
    }

    /**
     * Find saved-card recurring rows owned by PPAC: rows whose originating
     * order used a paypalac module or whose saved card is linked to paypal_vault.
     *
     * @return array<int,array<string,mixed>>
     */
    protected function getPpacSavedCardRecurringRows(string $recurringTable, string $cardsTable, string $vaultTable): array
    {
        global $db;

        $joins = '';
        $conditions = [];

        if ($this->columnExists($recurringTable, 'orders_products_id')) {
            $joins .= ' LEFT JOIN ' . TABLE_ORDERS_PRODUCTS . ' op ON op.orders_products_id = sccr.orders_products_id';
            $ordersJoin = $this->columnExists($recurringTable, 'orders_id')
                ? 'o.orders_id = COALESCE(NULLIF(sccr.orders_id, 0), op.orders_id)'
                : 'o.orders_id = op.orders_id';
            $joins .= ' LEFT JOIN ' . TABLE_ORDERS . ' o ON ' . $ordersJoin;
            $conditions[] = "o.payment_module_code LIKE 'paypalac%'";
        } elseif ($this->columnExists($recurringTable, 'orders_id')) {
            $joins .= ' LEFT JOIN ' . TABLE_ORDERS . ' o ON o.orders_id = sccr.orders_id';
            $conditions[] = "o.payment_module_code LIKE 'paypalac%'";
        }

        if ($this->tableExists($cardsTable) && $this->tableExists($vaultTable)) {
            $joins .= ' LEFT JOIN `' . $cardsTable . '` scc ON scc.saved_credit_card_id = sccr.saved_credit_card_id';
            if ($this->columnExists($cardsTable, 'vault_id')) {
                $joins .= ' LEFT JOIN `' . $vaultTable . '` pv ON pv.vault_id = scc.vault_id AND pv.customers_id = scc.customers_id';
                $conditions[] = "(scc.vault_id <> '' AND pv.paypal_vault_id IS NOT NULL)";
            } elseif ($this->columnExists($cardsTable, 'paypal_transaction_id')) {
                $joins .= ' LEFT JOIN `' . $vaultTable . '` pv ON pv.vault_id = scc.paypal_transaction_id AND pv.customers_id = scc.customers_id';
                $conditions[] = "(scc.paypal_transaction_id <> '' AND pv.paypal_vault_id IS NOT NULL)";
            }
        }

        if ($conditions === []) {
            return [];
        }

        $result = $db->Execute(
            'SELECT sccr.saved_credit_card_recurring_id, sccr.saved_credit_card_id
               FROM `' . $recurringTable . '` sccr'
            . $joins
            . ' WHERE ' . implode(' OR ', $conditions)
        );

        $rows = [];
        if ($result instanceof \queryFactoryResult) {
            while (!$result->EOF) {
                $rows[] = $result->fields;
                $result->MoveNext();
            }
        }
        return $rows;
    }

    protected function dropPaypalTransactionIndex(string $tableName): void
    {
        global $db;

        if (!$this->tableExists($tableName)) {
            return;
        }
        $index = $db->Execute(
            "SHOW INDEX FROM `" . $tableName . "` WHERE Key_name = 'idx_order_id_payment_status_zen'"
        );
        if ($index instanceof \queryFactoryResult && !$index->EOF) {
            $db->Execute('ALTER TABLE `' . $tableName . '` DROP INDEX idx_order_id_payment_status_zen');
        }
    }

    protected function dropTableIfEmpty(string $tableName): void
    {
        global $db;

        if (!$this->tableExists($tableName)) {
            return;
        }
        $count = $db->Execute('SELECT COUNT(*) AS row_count FROM `' . $tableName . '`');
        if ($count instanceof \queryFactoryResult && (int)($count->fields['row_count'] ?? 0) === 0) {
            $db->Execute('DROP TABLE IF EXISTS `' . $tableName . '`');
        }
    }

    protected function tableExists(string $tableName): bool
    {
        global $db;

        $result = $db->Execute("SHOW TABLES LIKE '" . zen_db_input($tableName) . "'");
        return $result instanceof \queryFactoryResult && !$result->EOF;
    }

    protected function columnExists(string $tableName, string $columnName): bool
    {
        global $db;

        $result = $db->Execute(
            "SHOW COLUMNS FROM `" . $tableName . "` LIKE '" . zen_db_input($columnName) . "'"
        );
        return $result instanceof \queryFactoryResult && !$result->EOF;
    }

    protected function prefixedTableName(string $prefix, string $table): string
    {
        return str_replace('`', '', $prefix . $table);
    }

    /**
     * Remove exact files/directories that PPAC v2.0.19 and earlier copied out of
     * the encapsulated plugin. These filenames are PPAC-specific; shared parent
     * directories are only removed when empty.
     */
    protected function removeDeprecatedDeployedFiles(): void
    {
        if (!defined('DIR_FS_CATALOG')) {
            return;
        }

        $catalog = rtrim(DIR_FS_CATALOG, '/\\') . '/';

        foreach (['ppac_paths.php', 'ppac_listener.php', 'ppac_webhook.php', 'ppac_wallet.php', 'ppac_add_card.php', 'ppac_webhook_main.php'] as $file) {
            $this->unlinkIfExists($catalog . $file);
        }

        foreach (['paypalac_wallet.php', 'paypalac_wallet_checkout.php', 'paypalac_wallet_clear_cart.php'] as $file) {
            $this->unlinkIfExists($catalog . 'ajax/' . $file);
        }

        foreach ([
            'paypalac_saved_card_recurring.php',
            'paypalac_remove_expired_cards.php',
            'paypalac_subscription_cancellations.php',
            'paypalac_recurring_reminders.php',
            'paypalac_orphan_capture_alerts.php',
        ] as $file) {
            $this->unlinkIfExists($catalog . 'cron/' . $file);
        }

        // The v2.0.19 installer copied card art into images/paypalac. Remove only
        // the exact files shipped by PPAC, then remove the directory if empty.
        $imageDir = $catalog . 'images/paypalac';
        $pluginImages = dirname(__DIR__) . '/catalog/includes/modules/payment/paypal/PayPalAdvancedCheckout/images';
        foreach (glob($pluginImages . '/*') ?: [] as $source) {
            if (is_file($source)) {
                $this->unlinkIfExists($imageDir . '/' . basename($source));
            }
        }
 
        if (is_dir($imageDir) && count(scandir($imageDir) ?: []) === 2) {
            @rmdir($imageDir);
        }

        // v2.0.19's stable cron dispatcher was written outside the versioned
        // plugin directory. Cron entries must move to the versioned CLI scripts.
        $this->unlinkIfExists(dirname(__DIR__, 2) . '/cron.php');

        $this->removeLegacyStorefrontBridge();
    }

    /**
     * Remove the exact Zen Cart 2.0.1 bridge copies deployed by PPAC v2.0.19.
     * Zen Cart 2.1+ loads every one of these files from the encapsulated plugin.
     * Shared core directories are never removed; plugin page directories are
     * removed only if they are empty after the exact PPAC files are deleted.
     */
    protected function removeLegacyStorefrontBridge(): void
    {
        if (!defined('DIR_FS_CATALOG')) {
            return;
        }

        $catalog = rtrim(DIR_FS_CATALOG, '/\\') . '/';
        foreach ($this->legacyStorefrontBridgeFiles() as $relative) {
            $this->unlinkIfExists($catalog . $relative);
        }

        // This support directory is PPAC-specific and was copied wholesale by
        // the 2.0.1 bridge. Remove its contents recursively, but do not touch
        // the parent includes/modules/payment/paypal directory used by core.
        $this->removeDirectoryContents($catalog . 'includes/modules/payment/paypal/PayPalAdvancedCheckout');

        foreach (['account_saved_credit_cards', 'account_paypal_subscriptions'] as $pageDir) {
            $this->removeEmptyDirectoryTree($catalog . 'includes/modules/pages/' . $pageDir);
        }
    }

    /**
     * Exact files (not whole shared directories) copied by the v2.0.19 Zen
     * Cart 2.0.1 storefront bridge.
     *
     * @return string[]
     */
    protected function legacyStorefrontBridgeFiles(): array
    {
        return [
            'includes/modules/payment/paypalac.php',
            'includes/modules/payment/paypalac_applepay.php',
            'includes/modules/payment/paypalac_creditcard.php',
            'includes/modules/payment/paypalac_googlepay.php',
            'includes/modules/payment/paypalac_paylater.php',
            'includes/modules/payment/paypalac_savedcard.php',            
            'includes/modules/payment/paypal/ppacAutoload.php',
            'includes/modules/payment/paypal/paypal_common.php',
            'includes/functions/paypalac_functions.php',
            'includes/classes/paypalacSavedCardRecurring.php',
            'includes/languages/german/extra_definitions/lang.paypalac_redirect_listener_definitions.php',
            'includes/languages/german/modules/payment/lang.paypalac.php',
            'includes/languages/german/modules/payment/lang.paypalac_applepay.php',
            'includes/languages/german/modules/payment/lang.paypalac_creditcard.php',
            'includes/languages/german/modules/payment/lang.paypalac_googlepay.php',
            'includes/languages/german/modules/payment/lang.paypalac_paylater.php',
            'includes/languages/german/modules/payment/lang.paypalac_savedcard.php',
            'includes/languages/german/modules/payment/lang.paypalac_shared.php',         
            'includes/languages/german/modules/payment/paypalac.php',
            'includes/languages/german/modules/payment/paypalac_applepay.php',
            'includes/languages/german/modules/payment/paypalac_creditcard.php',
            'includes/languages/german/modules/payment/paypalac_googlepay.php',
            'includes/languages/german/modules/payment/paypalac_paylater.php',
            'includes/languages/german/modules/payment/paypalac_savedcard.php',            
            'includes/templates/template_default/templates/tpl_modules_paypalac_applepay.php',
            'includes/templates/template_default/templates/tpl_modules_paypalac_googlepay.php',
            'includes/templates/template_default/templates/tpl_modules_paypalac_product_applepay.php',
            'includes/templates/template_default/templates/tpl_modules_paypalac_product_googlepay.php',         
            'includes/templates/template_default/templates/tpl_paypalac_product_info.php',
            'includes/templates/template_default/templates/tpl_paypalac_shopping_cart.php',
            'includes/modules/pages/account_paypal_subscriptions/header_php.php',
            'includes/modules/pages/account_saved_credit_cards/header_php.php',
            'includes/modules/pages/account_saved_credit_cards/jscript_addr_pulldowns.php',
            'includes/modules/pages/account_saved_credit_cards/jscript_cc_type_lookup.php',
            'includes/modules/pages/account_saved_credit_cards/jscript_main.php',
            'includes/modules/pages/account_saved_credit_cards/jscript_saved_cards.php',
            'includes/modules/pages/account_saved_credit_cards/jscript_saved_cards.js',
            'includes/modules/pages/account_saved_credit_cards/on_load_main.js',
            'includes/languages/german/account_paypal_subscriptions.php',
            'includes/languages/german/account_saved_credit_cards.php',
            'includes/languages/german/lang.account_paypal_subscriptions.php',
            'includes/languages/german/lang.account_saved_credit_cards.php',
        ];
    }

    protected function removeDirectoryContents(string $dir): void
    {
        if (!is_dir($dir)) {
            return;
        }

        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS),
            RecursiveIteratorIterator::CHILD_FIRST
        );
        foreach ($iterator as $item) {
            if ($item->isDir()) {
                @rmdir($item->getPathname());
            } else {
                $this->unlinkIfExists($item->getPathname());
            }
        }
        @rmdir($dir);
    }

    protected function removeEmptyDirectoryTree(string $dir): void
    {
        if (!is_dir($dir)) {
            return;
        }
        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS),
            RecursiveIteratorIterator::CHILD_FIRST
        );
        foreach ($iterator as $item) {
            if ($item->isDir()) {
                @rmdir($item->getPathname());
            }
        }
        @rmdir($dir);
    }

    protected function removePluginLogs(): void
    {
        if (!defined('DIR_FS_LOGS')) {
            return;
        }

        $logDir = rtrim(DIR_FS_LOGS, '/\\');
        foreach (['paypalac_isu_debug.log', 'paypalac_wallet_handler.log', 'saved_credit_cards_recurring_migration.log'] as $file) {
            $this->unlinkIfExists($logDir . '/' . $file);
        }
        foreach (glob($logDir . '/paypalac*-20*.log') ?: [] as $file) {
            $this->unlinkIfExists($file);
        }
        foreach (glob($logDir . '/paypalac-migration*.log') ?: [] as $file) {
            $this->unlinkIfExists($file);
        }
    }

    protected function unlinkIfExists(string $file): bool
    {
        if (!is_file($file) && !is_link($file)) {
            return true;
        }
        if (@unlink($file)) {
            return true;
        }
        return !file_exists($file);
    }
}
