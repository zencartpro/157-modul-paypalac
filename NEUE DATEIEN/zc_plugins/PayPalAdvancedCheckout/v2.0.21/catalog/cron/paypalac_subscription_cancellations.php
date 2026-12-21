<?php
/**
 * PayPal Advanced Checkout for Zen Cart German 1.5.7k
 * Zen Cart German Specific (zencartpro adaptations) 
 * Zen Cart German Version - www.zen-cart-pro.at
 * @copyright Copyright 2026 Numinix (www.numinix.com)
 * @copyright Copyright 2026 PayPal Advanced Checkout contributors
 * @copyright Copyright 2003-2026 Zen Cart Development Team 
 * @license https://www.zen-cart-pro.at/license/3_0.txt GNU General Public License V3.0
 * @version $Id: paypalac_subscription_cancellations.php 2026-12-21 15:23:14Z webchills $
 */
/**
 * PayPal Advanced Checkout - Subscription Cancellations Cron
 * 
 * Processes scheduled subscription cancellations by:
 * - Removing group pricing for customers with expired cancellation dates
 * - Deleting processed cancellation records
 * 
 * This ensures that customers who have cancelled their subscriptions 
 * lose their group pricing discounts after the cancellation grace period.
 */

require_once __DIR__ . '/bootstrap.php';

// Load saved card recurring class for group pricing methods
require_once $ppacCatalogRoot . '/includes/classes/paypalacSavedCardRecurring.php';

$customersProcessed = 0;
$cancellationsDeleted = 0;
$log = [];

$run_date = date('Y-m-d');
$timezone = date_default_timezone_get();
$report_id = uniqid();
$generated_at = date('Y-m-d H:i:s');

// Check if the subscription cancellations table exists
if (defined('TABLE_PAYPALAC_SUBSCRIPTION_CANCELLATIONS')) {
    // Find all cancellations that have reached their expiration date
    $sql = "SELECT sc.id, sc.customers_id, sc.group_name, sc.expiration_date 
            FROM " . TABLE_PAYPALAC_SUBSCRIPTION_CANCELLATIONS . " sc
            LEFT JOIN " . TABLE_CUSTOMERS . " c ON sc.customers_id = c.customers_id
            WHERE sc.expiration_date <= CURDATE()";
    
    $subscription_cancellations = $db->Execute($sql);
    
    if ($subscription_cancellations->RecordCount() > 0) {
        $customer_ids = [];
        $subscription_cancellation_ids = [];
        
        foreach ($subscription_cancellations as $subscription_cancellation) {
            $customer_ids[] = (int) $subscription_cancellation['customers_id'];
            $subscription_cancellation_ids[] = (int) $subscription_cancellation['id'];
            $log[] = "Processing cancellation for customer #" . $subscription_cancellation['customers_id'] . 
                     " (Group: " . $subscription_cancellation['group_name'] . 
                     ", Expired: " . $subscription_cancellation['expiration_date'] . ")";
        }
        
        // Remove unique customer IDs to avoid duplicate processing
        $customer_ids = array_unique($customer_ids);
        
        if (count($customer_ids) > 0) {
            // Remove group pricing from customers
            $sql = "UPDATE " . TABLE_CUSTOMERS . " 
                    SET customers_group_pricing = 0 
                    WHERE customers_id IN (" . implode(',', $customer_ids) . ")";
            $db->Execute($sql);
            $customersProcessed = count($customer_ids);
            $log[] = "Removed group pricing from $customersProcessed customer(s)";
        }
        
        if (count($subscription_cancellation_ids) > 0) {
            // Delete the processed cancellation records
            $sql = "DELETE FROM " . TABLE_PAYPALAC_SUBSCRIPTION_CANCELLATIONS . " 
                    WHERE id IN (" . implode(',', $subscription_cancellation_ids) . ")";
            $db->Execute($sql);
            $cancellationsDeleted = count($subscription_cancellation_ids);
            $log[] = "Deleted $cancellationsDeleted cancellation record(s)";
        }
    } else {
        $log[] = "No cancellations to process";
    }
} else {
    $log[] = "TABLE_PAYPALAC_SUBSCRIPTION_CANCELLATIONS is not defined - skipping";
}

// Output results
echo "Subscription Cancellations Cron Executed Successfully\n";
echo "Customers processed: $customersProcessed\n";
echo "Cancellation records deleted: $cancellationsDeleted\n";

if (!empty($log)) {
    echo "\nLog:\n";
    foreach ($log as $entry) {
        echo "- " . $entry . "\n";
    }
}

$summary = "Subscription Cancellations — {$run_date} ({$timezone})\n"
    . "Processed Customers: {$customersProcessed}\n\n"
    . "Deleted Records: {$cancellationsDeleted}\n\n"
    . "Report ID: {$report_id}\n\n"
    . "Generated: {$generated_at}";

$summary_html = '<h1 style="margin: 0 0 16px; font-size: 22px; color: #0f172a;">Subscription Cancellations &mdash; '
    . htmlspecialchars($run_date, ENT_QUOTES, 'UTF-8') . ' (' . htmlspecialchars($timezone, ENT_QUOTES, 'UTF-8') . ')</h1>'
    . '<p><strong>Processed Customers:</strong> ' . (int)$customersProcessed . '</p>'
    . '<p><strong>Deleted Records:</strong> ' . (int)$cancellationsDeleted . '</p>'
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
        'PayPal Advanced Checkout Subscription Cancellations Log',
        $summary,
        STORE_NAME,
        EMAIL_FROM,
        array('EMAIL_MESSAGE_HTML' => $summary_html),
        'subscription_cancellations_log'
    );
}

require_once 'includes/application_bottom.php';
