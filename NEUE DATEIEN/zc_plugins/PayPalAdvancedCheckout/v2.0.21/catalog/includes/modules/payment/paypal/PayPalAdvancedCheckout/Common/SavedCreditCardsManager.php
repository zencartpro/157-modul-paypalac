<?php
/**
 * PayPal Advanced Checkout for Zen Cart German 1.5.7k
 * Zen Cart German Specific (zencartpro adaptations) 
 * Zen Cart German Version - www.zen-cart-pro.at
 * @copyright Copyright 2026 Numinix (www.numinix.com)
 * @copyright Copyright 2026 PayPal Advanced Checkout contributors
 * @copyright Copyright 2003-2026 Zen Cart Development Team 
 * @license https://www.zen-cart-pro.at/license/3_0.txt GNU General Public License V3.0
 * @version $Id: SavedCreditCardsManager.php 2026-12-20 17:15:14Z webchills $
 */
/**
 * SavedCreditCardsManager.php provides schema management for legacy saved credit cards tables.
 *
 * These tables support legacy payment modules and admin pages that manage saved credit cards
 * and their associated recurring payments. For new implementations, use VaultManager and
 * SubscriptionManager instead. 
 */

namespace PayPalAdvancedCheckout\Common;

use function defined;
use function zen_db_input;

class SavedCreditCardsManager
{
    /** @var bool Skip repeated schema work within a single request. */
    private static bool $schemaReady = false;

    /** @var array<string,bool> */
    private static array $recurringColumnCache = [];

    /** @var array<string,bool> */
    private static array $savedCardsColumnCache = [];

    /** @var array<string,bool> */
    private static array $savedCardsIndexCache = [];

    /**
     * Ensure the saved credit cards tables exist for backward compatibility.
     * 
     * This method is automatically called by the paypalac.php payment module during:
     * - Upgrade to version 1.3.6 or later (via tableCheckup() method)
     * - Fresh installations (runs as part of all upgrade cases in tableCheckup())
     * 
     * These tables are used by legacy admin pages (paypalac_saved_card_recurring.php)
     * and older payment modules. For sites using PayPal Advanced Checkout exclusively,
     * data is stored in paypal_vault and paypal_subscriptions tables instead.
     */
    public static function ensureSchema(): void
    {
        if (defined('PAYPALAC_UNINSTALL_IN_PROGRESS') && PAYPALAC_UNINSTALL_IN_PROGRESS === true) {
            return;
        }

        if (self::$schemaReady) {
            return;
        }

        self::ensureSavedCreditCardsTable();
        self::ensureSavedCreditCardsRecurringTable();
        self::ensureSubscriptionCancellationsTable();
        self::$schemaReady = true;
    }

    /**
     * Create the saved_credit_cards table if it doesn't exist.
     */
    private static function ensureSavedCreditCardsTable(): void
    {
        defined('TABLE_SAVED_CREDIT_CARDS') or define('TABLE_SAVED_CREDIT_CARDS', DB_PREFIX . 'saved_credit_cards');

        global $db;

        $db->Execute(
            "CREATE TABLE IF NOT EXISTS " . TABLE_SAVED_CREDIT_CARDS . " (
                saved_credit_card_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
                customers_id INT UNSIGNED NOT NULL DEFAULT 0,
                type VARCHAR(32) NOT NULL DEFAULT '',
                last_digits VARCHAR(4) NOT NULL DEFAULT '',
                expiry_month CHAR(2) NOT NULL DEFAULT '',
                expiry_year CHAR(4) NOT NULL DEFAULT '',
                holder_name VARCHAR(96) NOT NULL DEFAULT '',
                billing_address_id INT UNSIGNED NOT NULL DEFAULT 0,
                is_default TINYINT(1) NOT NULL DEFAULT 0,
                is_deleted TINYINT(1) NOT NULL DEFAULT 0,
                vault_id VARCHAR(64) NOT NULL DEFAULT '',
                date_added DATETIME DEFAULT NULL,
                last_modified DATETIME DEFAULT NULL,
                PRIMARY KEY (saved_credit_card_id),
                KEY idx_customer (customers_id),
                KEY idx_vault_id (vault_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
        );

        self::ensureSavedCreditCardsColumns();
    }

    /**
     * Add columns that may be missing on upgraded installations.
     *
     * Some stores have a legacy saved_credit_cards table that predates vault support.
     * Ensure required columns exist so code paths querying by vault_id do not fatal.
     */
    private static function ensureSavedCreditCardsColumns(): void
    {
        global $db;

        $columns = [
            'customers_id' => "INT UNSIGNED NOT NULL DEFAULT 0",
            'type' => "VARCHAR(32) NOT NULL DEFAULT ''",
            'last_digits' => "VARCHAR(4) NOT NULL DEFAULT ''",
            'expiry_month' => "CHAR(2) NOT NULL DEFAULT ''",
            'expiry_year' => "CHAR(4) NOT NULL DEFAULT ''",
            'holder_name' => "VARCHAR(96) NOT NULL DEFAULT ''",
            'billing_address_id' => "INT UNSIGNED NOT NULL DEFAULT 0",
            'is_default' => "TINYINT(1) NOT NULL DEFAULT 0",
            'is_deleted' => "TINYINT(1) NOT NULL DEFAULT 0",
            'vault_id' => "VARCHAR(64) NOT NULL DEFAULT ''",
            'date_added' => "DATETIME DEFAULT NULL",
            'last_modified' => "DATETIME DEFAULT NULL",
        ];

        foreach ($columns as $column => $definition) {
            if (!self::savedCreditCardsColumnExists($column)) {
                $db->Execute(
                    'ALTER TABLE ' . TABLE_SAVED_CREDIT_CARDS . ' ADD ' . $column . ' ' . $definition
                );
            }
        }

        if (!self::savedCreditCardsIndexExists('idx_customer')) {
            $db->Execute('ALTER TABLE ' . TABLE_SAVED_CREDIT_CARDS . ' ADD KEY idx_customer (customers_id)');
        }

        if (!self::savedCreditCardsIndexExists('idx_vault_id')) {
            $db->Execute('ALTER TABLE ' . TABLE_SAVED_CREDIT_CARDS . ' ADD KEY idx_vault_id (vault_id)');
        }

        // Set DEFAULT values on legacy NOT NULL columns that were created without defaults.
        // Without defaults, INSERT statements that omit these columns fail in MySQL strict mode.
        // The legacy installer (1_0_0.php) created these as NOT NULL with no DEFAULT:
        //   name_on_card varchar(255) NOT NULL
        //   paypal_transaction_id varchar(255) NOT NULL
        //   is_primary tinyint(1) NOT NULL
        $legacyDefaults = [
            'name_on_card' => "''",
            'paypal_transaction_id' => "''",
            'is_primary' => "0",
        ];
        foreach ($legacyDefaults as $column => $default) {
            if (self::savedCreditCardsColumnExists($column)) {
                $db->Execute(
                    'ALTER TABLE ' . TABLE_SAVED_CREDIT_CARDS . ' ALTER COLUMN ' . $column . ' SET DEFAULT ' . $default
                );
            }
        }
    }

    /**
     * Create the saved_credit_cards_recurring table if it doesn't exist.
     */
    private static function ensureSavedCreditCardsRecurringTable(): void
    {
        defined('TABLE_SAVED_CREDIT_CARDS_RECURRING') or define('TABLE_SAVED_CREDIT_CARDS_RECURRING', DB_PREFIX . 'saved_credit_cards_recurring');

        global $db;

        $db->Execute(
            "CREATE TABLE IF NOT EXISTS " . TABLE_SAVED_CREDIT_CARDS_RECURRING . " (
                saved_credit_card_recurring_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
                saved_credit_card_id INT UNSIGNED NOT NULL DEFAULT 0,
                customers_id INT UNSIGNED NOT NULL DEFAULT 0,
                orders_id INT UNSIGNED NOT NULL DEFAULT 0,
                orders_products_id INT UNSIGNED NOT NULL DEFAULT 0,
                original_orders_products_id INT UNSIGNED NOT NULL DEFAULT 0,
                products_id INT UNSIGNED NOT NULL DEFAULT 0,
                products_name VARCHAR(255) NOT NULL DEFAULT '',
                products_model VARCHAR(255) NOT NULL DEFAULT '',
                billing_period VARCHAR(16) NOT NULL DEFAULT '',
                billing_frequency SMALLINT UNSIGNED NOT NULL DEFAULT 0,
                total_billing_cycles SMALLINT UNSIGNED NOT NULL DEFAULT 0,
                amount DECIMAL(15,4) NOT NULL DEFAULT 0.0000,
                currency_code CHAR(3) NOT NULL DEFAULT '',
                status VARCHAR(32) NOT NULL DEFAULT '',
                profile_id VARCHAR(64) NOT NULL DEFAULT '',
                next_payment_date DATE DEFAULT NULL,
                subscription_attributes_json TEXT,
                date_added DATETIME DEFAULT NULL,
                last_modified DATETIME DEFAULT NULL,
                PRIMARY KEY (saved_credit_card_recurring_id),
                KEY idx_card (saved_credit_card_id),
                KEY idx_customer (customers_id),
                KEY idx_orders (orders_id),
                KEY idx_status (status),
                KEY idx_profile_id (profile_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
        );

        self::ensureLegacyColumns();
    }

    /**
     * Create the optional subscription-cancellation scheduler table.
     * Rows are written only when a matching group-pricing rule exists.
     */
    private static function ensureSubscriptionCancellationsTable(): void
    {
        defined('TABLE_PAYPALAC_SUBSCRIPTION_CANCELLATIONS') or define('TABLE_PAYPALAC_SUBSCRIPTION_CANCELLATIONS', DB_PREFIX . 'paypalac_subscription_cancellations');

        global $db;

        $db->Execute(
            "CREATE TABLE IF NOT EXISTS " . TABLE_PAYPALAC_SUBSCRIPTION_CANCELLATIONS . " (
                id INT UNSIGNED NOT NULL AUTO_INCREMENT,
                customers_id INT UNSIGNED NOT NULL DEFAULT 0,
                group_name VARCHAR(255) NOT NULL DEFAULT '',
                expiration_date DATE NOT NULL,
                date_added DATETIME DEFAULT NULL,
                PRIMARY KEY (id),
                KEY idx_customer (customers_id),
                KEY idx_expiration (expiration_date)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
        );

        self::migrateLegacySubscriptionCancellations();
    }

    private static function migrateLegacySubscriptionCancellations(): void
    {
        static $migrationAttempted = false;
        if ($migrationAttempted) {
            return;
        }
        $migrationAttempted = true;

        global $db;

        // The migration leaves the legacy source rows in place, so completion
        // must persist across requests; otherwise every schema-ensure call
        // re-imports rows that were already consumed (e.g. deleted after a
        // successful renewal), resurrecting expired cancellations.
        $flagCheck = $db->Execute(
            "SELECT configuration_key FROM " . TABLE_CONFIGURATION . "
             WHERE configuration_key = 'PAYPALAC_LEGACY_CANCELLATIONS_MIGRATED' LIMIT 1"
        );
        if ($flagCheck instanceof \queryFactoryResult && !$flagCheck->EOF) {
            return;
        }

        $legacyTable = DB_PREFIX . 'subscription_cancellations';
        if ($legacyTable === TABLE_PAYPALAC_SUBSCRIPTION_CANCELLATIONS) {
            return;
        }
        $tableCheck = $db->Execute("SHOW TABLES LIKE '" . zen_db_input($legacyTable) . "'");
        if (!$tableCheck instanceof \queryFactoryResult || $tableCheck->EOF) {
            return;
        }

        $columnResult = $db->Execute('SHOW COLUMNS FROM `' . $legacyTable . '`');
        $legacyColumns = [];
        while ($columnResult instanceof \queryFactoryResult && !$columnResult->EOF) {
            $legacyColumns[(string)$columnResult->fields['Field']] = true;
            $columnResult->MoveNext();
        }
        foreach (['customers_id', 'group_name', 'expiration_date'] as $requiredColumn) {
            if (!isset($legacyColumns[$requiredColumn])) {
                return;
            }
        }
        $dateAddedSelect = isset($legacyColumns['date_added']) ? 'l.date_added' : 'NULL';

        $result = $db->Execute(
            'INSERT INTO ' . TABLE_PAYPALAC_SUBSCRIPTION_CANCELLATIONS . ' (customers_id, group_name, expiration_date, date_added) '
            . 'SELECT l.customers_id, l.group_name, l.expiration_date, ' . $dateAddedSelect . ' '
            . 'FROM `' . $legacyTable . '` l '
            . 'LEFT JOIN ' . TABLE_PAYPALAC_SUBSCRIPTION_CANCELLATIONS . ' n '
            . '  ON n.customers_id = l.customers_id AND n.group_name = l.group_name AND n.expiration_date = l.expiration_date '
            . 'WHERE n.id IS NULL '
            . 'GROUP BY l.customers_id, l.group_name, l.expiration_date, ' . $dateAddedSelect
        );
        if ($result === false) {
            return;
        }

        $db->Execute(
            "INSERT IGNORE INTO " . TABLE_CONFIGURATION . "
                (configuration_title, configuration_key, configuration_value, configuration_description, configuration_group_id, sort_order, set_function, use_function, date_added)
             VALUES
                ('PayPal Advanced Checkout: legacy cancellations migrated', 'PAYPALAC_LEGACY_CANCELLATIONS_MIGRATED', '1', 'Internal flag recording that legacy subscription_cancellations rows were migrated to paypalac_subscription_cancellations.', 6, 0, NULL, NULL, now())"
        );
    }

    /**
     * Add legacy columns that may be needed for backward compatibility.
     * 
     * These columns are not included in the base CREATE TABLE statement so that
     * new installations have a minimal schema. Sites upgrading from legacy payment
     * modules get these columns added automatically during the upgrade process.
     * 
     * Legacy columns supported:
    * - customers_id: Customer FK; essential for subscriptions to join with customers table
     * - date_added: Creation timestamp; the original schema used `date` — this ensures
     *   upgraded installations gain the column so admin queries do not fatal.
     * - last_modified: Last update timestamp added alongside date_added.
     * - domain: Used by some legacy implementations to track subscription domains
     * - comments: Used by legacy admin pages to append payment history notes
     * - billing_*: Billing address fields for subscription independence
     * - shipping_*: Shipping method and cost captured at subscription creation
     * - orders_id, orders_products_id, products_id, billing_period, billing_frequency,
     *   total_billing_cycles, currency_code, profile_id, subscription_attributes_json:
     *   present on tables created by this class, missing on the older MyISAM table.
     *   billing_frequency is added before total_billing_cycles so AFTER can place it.
     */
    private static function ensureLegacyColumns(): void
    {
        global $db;

        $columns = [
            'customers_id' => "INT UNSIGNED NOT NULL DEFAULT 0 COMMENT 'Customer ID (FK to customers table)'",
            'date_added' => "DATETIME DEFAULT NULL",
            'last_modified' => "DATETIME DEFAULT NULL",
            'domain' => "VARCHAR(255) NOT NULL DEFAULT ''",
            'comments' => "TEXT",
            'is_archived' => "TINYINT(1) NOT NULL DEFAULT 0",
            'billing_name' => "VARCHAR(255) DEFAULT NULL COMMENT 'Billing contact name'",
            'billing_company' => "VARCHAR(255) DEFAULT NULL COMMENT 'Billing company name'",
            'billing_street_address' => "VARCHAR(255) DEFAULT NULL COMMENT 'Billing street address'",
            'billing_suburb' => "VARCHAR(255) DEFAULT NULL COMMENT 'Billing suburb/address line 2'",
            'billing_city' => "VARCHAR(255) DEFAULT NULL COMMENT 'Billing city'",
            'billing_state' => "VARCHAR(255) DEFAULT NULL COMMENT 'Billing state/province'",
            'billing_postcode' => "VARCHAR(255) DEFAULT NULL COMMENT 'Billing postal code'",
            'billing_country_id' => "INT(11) DEFAULT NULL COMMENT 'Billing country ID (FK to countries table)'",
            'billing_country_code' => "CHAR(2) DEFAULT NULL COMMENT 'Billing country ISO code (CA, US, etc.)'",
            'shipping_method' => "VARCHAR(255) DEFAULT NULL COMMENT 'Shipping method name'",
            'shipping_cost' => "DECIMAL(15,4) DEFAULT NULL COMMENT 'Shipping cost at time of order'",
            'orders_id' => 'INT UNSIGNED NOT NULL DEFAULT 0',
            'orders_products_id' => 'INT UNSIGNED NOT NULL DEFAULT 0',
            'original_orders_products_id' => 'INT UNSIGNED NOT NULL DEFAULT 0',
            'products_id' => 'INT UNSIGNED NOT NULL DEFAULT 0',
            'billing_period' => "VARCHAR(16) NOT NULL DEFAULT ''",
            'billing_frequency' => "SMALLINT UNSIGNED NOT NULL DEFAULT 0 AFTER billing_period",
            'total_billing_cycles' => 'SMALLINT UNSIGNED NOT NULL DEFAULT 0 AFTER billing_frequency',
            'currency_code' => "CHAR(3) NOT NULL DEFAULT ''",
            'profile_id' => "VARCHAR(64) NOT NULL DEFAULT ''",
            'subscription_attributes_json' => 'TEXT',
        ];

        foreach ($columns as $column => $definition) {
            if (!self::columnExists($column)) {
                $db->Execute(
                    'ALTER TABLE ' . TABLE_SAVED_CREDIT_CARDS_RECURRING . ' ADD ' . $column . ' ' . $definition
                );
            }
        }
    }

    /**
     * Check if a column exists in the saved_credit_cards_recurring table.
     */
    private static function columnExists(string $column): bool
    {
        if (isset(self::$recurringColumnCache[$column])) {
            return self::$recurringColumnCache[$column];
        }

        global $db;

        $result = $db->Execute(
            "SHOW COLUMNS FROM " . TABLE_SAVED_CREDIT_CARDS_RECURRING . " LIKE '" . zen_db_input($column) . "'"
        );

        return self::$recurringColumnCache[$column] = ($result instanceof \queryFactoryResult && $result->RecordCount() > 0);
    }

    /**
     * Check if a column exists in the saved_credit_cards table.
     */
    private static function savedCreditCardsColumnExists(string $column): bool
    {
        if (isset(self::$savedCardsColumnCache[$column])) {
            return self::$savedCardsColumnCache[$column];
        }

        global $db;

        $result = $db->Execute(
            "SHOW COLUMNS FROM " . TABLE_SAVED_CREDIT_CARDS . " LIKE '" . zen_db_input($column) . "'"
        );

        return self::$savedCardsColumnCache[$column] = ($result instanceof \queryFactoryResult && $result->RecordCount() > 0);
    }

    /**
     * Check if an index exists in the saved_credit_cards table.
     */
    private static function savedCreditCardsIndexExists(string $indexName): bool
    {
        if (isset(self::$savedCardsIndexCache[$indexName])) {
            return self::$savedCardsIndexCache[$indexName];
        }

        global $db;

        $result = $db->Execute(
            "SHOW INDEX FROM " . TABLE_SAVED_CREDIT_CARDS . " WHERE Key_name = '" . zen_db_input($indexName) . "'"
        );

        return self::$savedCardsIndexCache[$indexName] = ($result instanceof \queryFactoryResult && $result->RecordCount() > 0);
    }
}
