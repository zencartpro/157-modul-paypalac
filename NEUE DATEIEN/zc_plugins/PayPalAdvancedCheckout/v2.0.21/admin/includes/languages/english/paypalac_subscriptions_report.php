<?php
/**
 * PayPal Advanced Checkout for Zen Cart German 1.5.7k
 * Zen Cart German Specific (zencartpro adaptations) 
 * Zen Cart German Version - www.zen-cart-pro.at
 * @copyright Copyright 2026 Numinix (www.numinix.com)
 * @copyright Copyright 2026 PayPal Advanced Checkout contributors
 * @copyright Copyright 2003-2026 Zen Cart Development Team 
 * @license https://www.zen-cart-pro.at/license/3_0.txt GNU General Public License V3.0
 * @version $Id: paypalac_subscriptions_report.php 2026-12-20 15:05:14Z webchills $
 */

// Page heading
define('HEADING_TITLE', 'Active Subscriptions Report');

// Summary
define('TEXT_SUBSCRIPTION_COUNT', 'Subscriptions:');
define('TEXT_TOTAL_ANNUAL_VALUE', 'Annualized Value');
define('TEXT_TOTALS_BY_CURRENCY', 'Annual totals by currency:');
define('TEXT_NO_SUBSCRIPTIONS', 'No subscriptions found for the selected filters.');
define('TEXT_VALUE_NOT_AVAILABLE', 'N/A');

// Filter panel
define('TEXT_FILTER_STATUS', 'Subscription Status');
define('TEXT_FILTER_STATUS_ACTIVE', 'Active');
define('TEXT_FILTER_STATUS_SUSPENDED', 'Suspended');
define('TEXT_FILTER_TYPE', 'Subscription Type');
define('TEXT_FILTER_TYPE_ALL', 'All');
define('TEXT_FILTER_TYPE_PAYPAL', 'PayPal');
define('TEXT_FILTER_TYPE_SAVED_CARD', 'Saved Card');
define('TEXT_FILTER_TYPE_REST', 'REST API');
define('TEXT_FILTER_SEARCH', 'Search');
define('TEXT_BUTTON_FILTER', 'Filter');
define('TEXT_BUTTON_RESET', 'Reset');

// Type breakdown
define('TEXT_TYPE_BREAKDOWN', 'Breakdown by type:');
define('TEXT_TYPE_PAYPAL', 'PayPal Legacy');
define('TEXT_TYPE_SAVED_CARD', 'Saved Card');
define('TEXT_TYPE_REST', 'REST API');

// Panels
define('TEXT_PANEL_FILTERS', 'Filter Subscriptions');
define('TEXT_PANEL_SUMMARY', 'Summary');
define('TEXT_PANEL_RESULTS', 'Subscriptions by Product');

// Billing
define('TEXT_BILLING_DESCRIPTION', 'Every %1$s %2$s');
define('TEXT_BILLING_DESCRIPTION_UNKNOWN', 'N/A');

// Table headings
define('PPAC_TABLE_HEADING_PRODUCT', 'Product');
define('TABLE_HEADING_SUBSCRIPTION_COUNT', 'Subscriptions');
define('TABLE_HEADING_TYPES', 'Types');
define('TABLE_HEADING_STATUSES', 'Statuses');
define('TABLE_HEADING_BILLING_PROFILES', 'Billing Profiles');
define('TABLE_HEADING_NEXT_BILLING', 'Next Billing');
define('TABLE_HEADING_ANNUAL_VALUE', 'Annual Value');
define('TEXT_PLAN_ANNUAL_VALUE', 'Annual: %s');
