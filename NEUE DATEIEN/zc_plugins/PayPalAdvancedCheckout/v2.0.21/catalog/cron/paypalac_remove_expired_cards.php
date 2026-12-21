<?php
/**
 * PayPal Advanced Checkout for Zen Cart German 1.5.7k
 * Zen Cart German Specific (zencartpro adaptations) 
 * Zen Cart German Version - www.zen-cart-pro.at
 * @copyright Copyright 2026 Numinix (www.numinix.com)
 * @copyright Copyright 2026 PayPal Advanced Checkout contributors
 * @copyright Copyright 2003-2026 Zen Cart Development Team 
 * @license https://www.zen-cart-pro.at/license/3_0.txt GNU General Public License V3.0
 * @version $Id: paypalac_remove_expired_cards.php 2026-12-21 15:23:14Z webchills $
 */
/**
 * PayPal Advanced Checkout - Remove Expired Cards Cron
 * 
 * Marks expired saved credit cards as deleted in the database.
 * This cleanup script runs independently of subscription processing.
 * 
 * Handles both TABLE_SAVED_CREDIT_CARDS and TABLE_PAYPAL_VAULT entries.
 */

require_once __DIR__ . '/bootstrap.php';

$cardsUpdated = 0;
$log = [];

$run_date = date('Y-m-d');
$timezone = date_default_timezone_get();
$report_id = uniqid();
$generated_at = date('Y-m-d H:i:s');

// Check if the saved credit cards table exists and has the expected structure.
// Legacy tables use a single expiry column; the encapsulated schema stores
// expiry_month and expiry_year separately.
if (defined('TABLE_SAVED_CREDIT_CARDS')) {
    $cardColumns = [];
    $columnResult = $db->Execute("SHOW COLUMNS FROM " . TABLE_SAVED_CREDIT_CARDS);
    while ($columnResult instanceof queryFactoryResult && !$columnResult->EOF) {
        $cardColumns[(string)$columnResult->fields['Field']] = true;
        $columnResult->MoveNext();
    }

    if (isset($cardColumns['expiry'])) {
        $sql = "UPDATE " . TABLE_SAVED_CREDIT_CARDS . "
                SET is_deleted = '1'
                WHERE is_deleted = '0'
                AND expiry IS NOT NULL
                AND expiry <> ''
                AND LAST_DAY(STR_TO_DATE(expiry, '%m%y')) < CURDATE()";
    } elseif (isset($cardColumns['expiry_month'], $cardColumns['expiry_year'])) {
        $sql = "UPDATE " . TABLE_SAVED_CREDIT_CARDS . "
                SET is_deleted = '1'
                WHERE is_deleted = '0'
                AND expiry_month IS NOT NULL
                AND expiry_month <> ''
                AND expiry_year IS NOT NULL
                AND expiry_year <> ''
                AND LAST_DAY(
                    IF(LENGTH(expiry_year) = 2,
                       STR_TO_DATE(CONCAT(expiry_month, expiry_year), '%m%y'),
                       STR_TO_DATE(CONCAT(expiry_month, expiry_year), '%m%Y'))
                ) < CURDATE()";
    } else {
        $sql = '';
    }

    if ($sql !== '') {
        $db->Execute($sql);
        $cardsUpdated = $db->affectedRows();

        if ($cardsUpdated > 0) {
            $log[] = "Marked $cardsUpdated expired card(s) as deleted";
        }
    }
}

// Also check PayPal Vault table for REST API cards
if (defined('TABLE_PAYPAL_VAULT')) {
    // Mark vaulted cards as inactive where expiry date has passed
    // Vault expiry may be stored in various formats (MMYY, MM/YY, MM-YY)
    $vaultSql = "UPDATE " . TABLE_PAYPAL_VAULT . " 
                 SET status = 'expired'
                 WHERE status = 'active' 
                 AND expiry IS NOT NULL
                 AND expiry <> ''
                 AND (
                     (LENGTH(expiry) = 4 AND LAST_DAY(STR_TO_DATE(expiry, '%m%y')) < CURDATE())
                     OR (LENGTH(expiry) = 5 AND expiry LIKE '%/%' AND LAST_DAY(STR_TO_DATE(expiry, '%m/%y')) < CURDATE())
                     OR (LENGTH(expiry) = 5 AND expiry LIKE '%-%' AND LAST_DAY(STR_TO_DATE(expiry, '%m-%y')) < CURDATE())
                     OR (LENGTH(expiry) = 7 AND expiry LIKE '%/%' AND LAST_DAY(STR_TO_DATE(expiry, '%m/%Y')) < CURDATE())
                     OR (LENGTH(expiry) = 7 AND expiry REGEXP '^[0-9]{2}-[0-9]{4}$' AND LAST_DAY(STR_TO_DATE(expiry, '%m-%Y')) < CURDATE())
                     OR (LENGTH(expiry) = 7 AND expiry REGEXP '^[0-9]{4}-[0-9]{2}$' AND LAST_DAY(STR_TO_DATE(CONCAT(expiry, '-01'), '%Y-%m-%d')) < CURDATE())
                 )";
    
    $db->Execute($vaultSql);
    $vaultCardsUpdated = $db->affectedRows();
    
    if ($vaultCardsUpdated > 0) {
        $log[] = "Marked $vaultCardsUpdated expired vaulted card(s) as expired";
        $cardsUpdated += $vaultCardsUpdated;
    }
}

// Output results
echo "Expired cards cleanup completed\n";
echo "Total cards processed: $cardsUpdated\n";

if (!empty($log)) {
    echo "\nLog:\n";
    foreach ($log as $entry) {
        echo "- " . $entry . "\n";
    }
}

$summary = "Expired Cards Cleanup — {$run_date} ({$timezone})\n"
    . "Total Cards Processed: {$cardsUpdated}\n\n"
    . "Report ID: {$report_id}\n\n"
    . "Generated: {$generated_at}";

$summary_html = '<h1 style="margin: 0 0 16px; font-size: 22px; color: #0f172a;">Expired Cards Cleanup &mdash; '
    . htmlspecialchars($run_date, ENT_QUOTES, 'UTF-8') . ' (' . htmlspecialchars($timezone, ENT_QUOTES, 'UTF-8') . ')</h1>'
    . '<p><strong>Total Cards Processed:</strong> ' . (int)$cardsUpdated . '</p>'
    . '<p><strong>Report ID:</strong> ' . htmlspecialchars($report_id, ENT_QUOTES, 'UTF-8') . '</p>'
    . '<p><strong>Generated:</strong> ' . htmlspecialchars($generated_at, ENT_QUOTES, 'UTF-8') . '</p>';

$notification_email = '';
if (defined('MODULE_PAYMENT_PAYPALAC_CRON_REPORT_EMAIL')) {
    $notification_email = trim((string)MODULE_PAYMENT_PAYPALAC_CRON_REPORT_EMAIL);
}

if ($notification_email !== '') {
    zen_mail(
        $notification_email,
        $notification_email,
        'PayPal Advanced Checkout Expired Cards Cleanup Log',
        $summary,
        STORE_NAME,
        EMAIL_FROM,
        array('EMAIL_MESSAGE_HTML' => $summary_html),
        'expired_cards_cleanup_log'
    );
}

require_once 'includes/application_bottom.php';
