<?php
/**
 * PayPal Advanced Checkout for Zen Cart German 1.5.7k
 * Zen Cart German Specific (zencartpro adaptations) 
 * Zen Cart German Version - www.zen-cart-pro.at
 * @copyright Copyright 2026 Numinix (www.numinix.com)
 * @copyright Copyright 2026 PayPal Advanced Checkout contributors
 * @copyright Copyright 2003-2026 Zen Cart Development Team 
 * @license https://www.zen-cart-pro.at/license/3_0.txt GNU General Public License V3.0
 * @version $Id: paypalac_recurring_reminders.php 2026-12-21 15:23:14Z webchills $
 */
/**
 * PayPal Advanced Checkout Recurring Reminders Cron
 * 
 * Sends renewal reminders, payment reminders, and expiration notices for subscriptions
 * recorded by PayPal Advanced Checkout. Legacy rows are handled only after they have
 * been migrated into this plugin's unified subscription schema; no external legacy
 * recurring modules are required.
 */

require_once __DIR__ . '/bootstrap.php';

// Load PayPal Advanced Checkout classes
require_once $ppacCatalogRoot . '/includes/modules/payment/paypal/ppacAutoload.php';
require_once $ppacCatalogRoot . '/includes/classes/paypalacSavedCardRecurring.php';

// Define default configuration values if not set
if (!defined('PAYPALAC_RECURRING_RENEWAL_REMINDER')) {
    define(
        'PAYPALAC_RECURRING_RENEWAL_REMINDER',
        defined('MODULE_PAYMENT_PAYPALAC_RECURRING_RENEWAL_REMINDER') ? (int)MODULE_PAYMENT_PAYPALAC_RECURRING_RENEWAL_REMINDER : 0
    );
}
if (!defined('PAYPALAC_RECURRING_PAYMENT_REMINDER')) {
    define(
        'PAYPALAC_RECURRING_PAYMENT_REMINDER',
        defined('MODULE_PAYMENT_PAYPALAC_RECURRING_PAYMENT_REMINDER') ? (int)MODULE_PAYMENT_PAYPALAC_RECURRING_PAYMENT_REMINDER : 0
    );
}

// Define email templates if not set
if (!defined('PAYPALAC_RECURRING_RENEWAL_REMINDER_EMAIL')) {
    define('PAYPALAC_RECURRING_RENEWAL_REMINDER_EMAIL', "Dear %s,\n\nThis is a reminder that your subscription for %s is set to expire in %d days on %s.\n\nTo renew your subscription, please visit: %s\n\nThank you for your business.");
}
if (!defined('PAYPALAC_RECURRING_RENEWAL_REMINDER_EMAIL_SUBJECT')) {
    define('PAYPALAC_RECURRING_RENEWAL_REMINDER_EMAIL_SUBJECT', 'Subscription Renewal Reminder - %s');
}
if (!defined('PAYPALAC_RECURRING_RENEWAL_REMINDER_EMAIL_INVALID_PRODUCT')) {
    define('PAYPALAC_RECURRING_RENEWAL_REMINDER_EMAIL_INVALID_PRODUCT', "Dear %s,\n\nThis is a reminder that your subscription is set to expire in %d days on %s.\n\nPlease contact us for renewal options.\n\nThank you for your business.");
}
if (!defined('PAYPALAC_RECURRING_PAYMENT_REMINDER_EMAIL')) {
    define('PAYPALAC_RECURRING_PAYMENT_REMINDER_EMAIL', "Dear %s,\n\nThis is a reminder that your subscription payment for %s will be processed in %d days on %s.\n\nTo view your subscription details, please visit: %s\n\nThank you for your business.");
}
if (!defined('PAYPALAC_RECURRING_PAYMENT_REMINDER_EMAIL_SUBJECT')) {
    define('PAYPALAC_RECURRING_PAYMENT_REMINDER_EMAIL_SUBJECT', 'Upcoming Subscription Payment - %s');
}
if (!defined('PAYPALAC_RECURRING_PAYMENT_REMINDER_EMAIL_INVALID_PRODUCT')) {
    define('PAYPALAC_RECURRING_PAYMENT_REMINDER_EMAIL_INVALID_PRODUCT', "Dear %s,\n\nThis is a reminder that your subscription payment will be processed in %d days on %s.\n\nPlease contact us for details.\n\nThank you for your business.");
}
if (!defined('PAYPALAC_RECURRING_EXPIRED_NOTICE')) {
    define('PAYPALAC_RECURRING_EXPIRED_NOTICE', "Dear %s,\n\nYour subscription for %s has expired today.\n\nTo renew your subscription, please visit: %s\n\nThank you for your business.");
}
if (!defined('PAYPALAC_RECURRING_EXPIRED_NOTICE_EMAIL_SUBJECT')) {
    define('PAYPALAC_RECURRING_EXPIRED_NOTICE_EMAIL_SUBJECT', 'Subscription Expired - %s');
}
if (!defined('PAYPALAC_RECURRING_EXPIRED_NOTICE_INVALID_PRODUCT')) {
    define('PAYPALAC_RECURRING_EXPIRED_NOTICE_INVALID_PRODUCT', "Dear %s,\n\nYour subscription has expired today.\n\nPlease contact us for renewal options.\n\nThank you for your business.");
}

$log = [];
$remindersProcessed = 0;
$paymentsReminded = 0;
$expiredNotices = 0;

$run_date = date('Y-m-d');
$timezone = date_default_timezone_get();
$report_id = uniqid();
$generated_at = date('Y-m-d H:i:s');

/**
 * Process subscriptions in the unified PayPal Advanced Checkout table.
 *
 * TABLE_PAYPAL_RECURRING is only a compatibility alias for this same table in
 * v2.0.20, so the legacy WPP table scan must not run here: its column names do
 * not exist in the unified schema and it would duplicate every reminder.
 * Legacy rows migrated into paypal_subscriptions are handled below.
 */
if (defined('TABLE_PAYPAL_SUBSCRIPTIONS')) {
    $restSubscriptions = $db->Execute(
        "SELECT ps.*, c.customers_firstname, c.customers_lastname, c.customers_email_address
           FROM " . TABLE_PAYPAL_SUBSCRIPTIONS . " ps
           LEFT JOIN " . TABLE_CUSTOMERS . " c ON c.customers_id = ps.customers_id
          WHERE ps.status IN ('active', 'scheduled')
          ORDER BY ps.paypal_subscription_id ASC"
    );

    while (!$restSubscriptions->EOF) {
        $row = $restSubscriptions->fields;
        $subscriptionId = (int)($row['paypal_subscription_id'] ?? 0);
        $productsId = (int)($row['products_id'] ?? 0);
        $subscriptionReference = trim((string)($row['paypal_subscription_remote_id'] ?? ''));
        if ($subscriptionReference === '') {
            $subscriptionReference = trim((string)($row['plan_id'] ?? ''));
        }
        if ($subscriptionReference === '') {
            $subscriptionReference = trim((string)($row['profile_id'] ?? ''));
        }
        if ($subscriptionReference === '') {
            $subscriptionReference = 'PPAC-' . $subscriptionId;
        }

        $productsName = trim((string)($row['products_name'] ?? ''));
        if ($productsName === '' && $productsId > 0) {
            $productsName = (string)zen_get_products_name($productsId);
        }
        $productUrl = $productsId > 0
            ? zen_href_link(zen_get_info_page($productsId), 'products_id=' . $productsId)
            : zen_href_link(FILENAME_ACCOUNT);

        $attributes = [];
        if (!empty($row['attributes'])) {
            $decodedAttributes = json_decode($row['attributes'], true);
            if (is_array($decodedAttributes)) {
                $attributes = $decodedAttributes;
            }
        }

        $nextBillingRaw = trim((string)($row['next_billing_date'] ?? ''));
        if ($nextBillingRaw === '') {
            $nextBillingRaw = trim((string)($row['next_payment_date'] ?? ''));
        }
        if ($nextBillingRaw === '' && isset($attributes['next_billing_date'])) {
            $nextBillingRaw = trim((string)$attributes['next_billing_date']);
        }
        $nextBillingDate = false;
        if ($nextBillingRaw !== '') {
            $nextBillingDate = strtotime(str_replace('Z', '', preg_replace('/\s+/', 'T', $nextBillingRaw)));
        }

        $expirationRaw = trim((string)($row['expiration_date'] ?? ''));
        $expirationDate = ($expirationRaw !== '' && strpos($expirationRaw, '0000-00-00') !== 0) ? strtotime($expirationRaw) : false;
        $lastReminderDate = substr((string)($row['reminded'] ?? ''), 0, 10);
        $alreadyRemindedToday = ($lastReminderDate === date('Y-m-d'));
        $customerEmail = trim((string)($row['customers_email_address'] ?? ''));
        $customerName = trim((string)($row['customers_firstname'] ?? '') . ' ' . (string)($row['customers_lastname'] ?? ''));
        $firstName = trim((string)($row['customers_firstname'] ?? ''));

        if ($customerEmail !== '') {
            // Renewal reminders before the subscription's end date.
            if (!$alreadyRemindedToday
                && PAYPALAC_RECURRING_RENEWAL_REMINDER > 0
                && $expirationDate
                && date('Y-m-d') === date('Y-m-d', strtotime('-' . (int)PAYPALAC_RECURRING_RENEWAL_REMINDER . ' days', $expirationDate))
            ) {
                if ($productsName !== '') {
                    $email_msg = sprintf(
                        PAYPALAC_RECURRING_RENEWAL_REMINDER_EMAIL,
                        $firstName,
                        addslashes($productsName),
                        (int)PAYPALAC_RECURRING_RENEWAL_REMINDER,
                        date('Y-m-d', $expirationDate),
                        $productUrl
                    );
                } else {
                    $email_msg = sprintf(
                        PAYPALAC_RECURRING_RENEWAL_REMINDER_EMAIL_INVALID_PRODUCT,
                        $firstName,
                        (int)PAYPALAC_RECURRING_RENEWAL_REMINDER,
                        date('Y-m-d', $expirationDate)
                    );
                }
                $html_msg = ['EMAIL_MESSAGE_HTML' => nl2br($email_msg)];
                zen_mail(
                    $customerName,
                    $customerEmail,
                    sprintf(PAYPALAC_RECURRING_RENEWAL_REMINDER_EMAIL_SUBJECT, $subscriptionReference),
                    $email_msg,
                    STORE_NAME,
                    EMAIL_FROM,
                    $html_msg,
                    'default'
                );
                $remindersProcessed++;
                $log[] = "Sent renewal reminder for subscription #" . $subscriptionId;
                $db->Execute(
                    "UPDATE " . TABLE_PAYPAL_SUBSCRIPTIONS . " SET reminded = CURDATE() WHERE paypal_subscription_id = " . $subscriptionId . " LIMIT 1"
                );
                $alreadyRemindedToday = true;
            }

            // Payment reminders before the next PayPal billing date.
            if (!$alreadyRemindedToday
                && PAYPALAC_RECURRING_PAYMENT_REMINDER > 0
                && $nextBillingDate
                && date('Y-m-d') === date('Y-m-d', strtotime('-' . (int)PAYPALAC_RECURRING_PAYMENT_REMINDER . ' days', $nextBillingDate))
            ) {
                if ($productsName !== '') {
                    $email_msg = sprintf(
                        PAYPALAC_RECURRING_PAYMENT_REMINDER_EMAIL,
                        $firstName,
                        addslashes($productsName),
                        (int)PAYPALAC_RECURRING_PAYMENT_REMINDER,
                        date('m-d-Y', $nextBillingDate),
                        $productUrl
                    );
                } else {
                    $email_msg = sprintf(
                        PAYPALAC_RECURRING_PAYMENT_REMINDER_EMAIL_INVALID_PRODUCT,
                        $firstName,
                        (int)PAYPALAC_RECURRING_PAYMENT_REMINDER,
                        date('m-d-Y', $nextBillingDate)
                    );
                }
                $html_msg = ['EMAIL_MESSAGE_HTML' => nl2br($email_msg)];
                zen_mail(
                    $customerName,
                    $customerEmail,
                    sprintf(PAYPALAC_RECURRING_PAYMENT_REMINDER_EMAIL_SUBJECT, $subscriptionReference),
                    $email_msg,
                    STORE_NAME,
                    EMAIL_FROM,
                    $html_msg,
                    'default'
                );
                $paymentsReminded++;
                $log[] = "Sent payment reminder for subscription #" . $subscriptionId;
                $db->Execute(
                    "UPDATE " . TABLE_PAYPAL_SUBSCRIPTIONS . " SET reminded = CURDATE() WHERE paypal_subscription_id = " . $subscriptionId . " LIMIT 1"
                );
                $alreadyRemindedToday = true;
            }

            // Expiration notice on the subscription's final end date.
            if (!$alreadyRemindedToday && $expirationDate && date('Y-m-d') === date('Y-m-d', $expirationDate)) {
                if ($productsName !== '') {
                    $email_msg = sprintf(
                        PAYPALAC_RECURRING_EXPIRED_NOTICE,
                        $firstName,
                        addslashes($productsName),
                        $productUrl
                    );
                } else {
                    $email_msg = sprintf(PAYPALAC_RECURRING_EXPIRED_NOTICE_INVALID_PRODUCT, $firstName);
                }
                $html_msg = ['EMAIL_MESSAGE_HTML' => nl2br($email_msg)];
                zen_mail(
                    $customerName,
                    $customerEmail,
                    sprintf(PAYPALAC_RECURRING_EXPIRED_NOTICE_EMAIL_SUBJECT, $subscriptionReference),
                    $email_msg,
                    STORE_NAME,
                    EMAIL_FROM,
                    $html_msg,
                    'default'
                );
                $expiredNotices++;
                $log[] = "Sent expiration notice for subscription #" . $subscriptionId;
                $db->Execute(
                    "UPDATE " . TABLE_PAYPAL_SUBSCRIPTIONS . " SET reminded = CURDATE() WHERE paypal_subscription_id = " . $subscriptionId . " LIMIT 1"
                );

                if (isset($zco_notifier)) {
                    $zco_notifier->notify('NOTIFY_PAYPALAC_RECURRING_EXPIRED', ['paypal_subscription_id' => $subscriptionId]);
                }
            }
        }

        $restSubscriptions->MoveNext();
    }
}

// Output results
echo "PayPal Recurring Payment Reminders Cron Executed Successfully\n";
echo "Renewal reminders sent: " . $remindersProcessed . "\n";
echo "Payment reminders sent: " . $paymentsReminded . "\n";
echo "Expiration notices sent: " . $expiredNotices . "\n";

if (!empty($log)) {
    echo "\nLog:\n";
    foreach ($log as $entry) {
        echo "- " . $entry . "\n";
    }
}

$summary = "Recurring Reminders — {$run_date} ({$timezone})\n"
    . "Renewal Reminders Sent: {$remindersProcessed}\n\n"
    . "Payment Reminders Sent: {$paymentsReminded}\n\n"
    . "Expiration Notices Sent: {$expiredNotices}\n\n"
    . "Report ID: {$report_id}\n\n"
    . "Generated: {$generated_at}";

$summary_html = '<h1 style="margin: 0 0 16px; font-size: 22px; color: #0f172a;">Recurring Reminders &mdash; '
    . htmlspecialchars($run_date, ENT_QUOTES, 'UTF-8') . ' (' . htmlspecialchars($timezone, ENT_QUOTES, 'UTF-8') . ')</h1>'
    . '<p><strong>Renewal Reminders Sent:</strong> ' . (int)$remindersProcessed . '</p>'
    . '<p><strong>Payment Reminders Sent:</strong> ' . (int)$paymentsReminded . '</p>'
    . '<p><strong>Expiration Notices Sent:</strong> ' . (int)$expiredNotices . '</p>'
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
        'PayPal Advanced Checkout Recurring Reminders Log',
        $summary,
        STORE_NAME,
        EMAIL_FROM,
        array('EMAIL_MESSAGE_HTML' => $summary_html),
        'recurring_reminders_log'
    );
}

require_once 'includes/application_bottom.php';
