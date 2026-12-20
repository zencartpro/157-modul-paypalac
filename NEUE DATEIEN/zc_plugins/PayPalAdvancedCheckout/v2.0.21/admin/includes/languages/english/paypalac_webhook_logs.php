<?php
/**
 * PayPal Advanced Checkout for Zen Cart German 1.5.7k
 * Zen Cart German Specific (zencartpro adaptations) 
 * Zen Cart German Version - www.zen-cart-pro.at
 * @copyright Copyright 2026 Numinix (www.numinix.com)
 * @copyright Copyright 2026 PayPal Advanced Checkout contributors
 * @copyright Copyright 2003-2026 Zen Cart Development Team 
 * @license https://www.zen-cart-pro.at/license/3_0.txt GNU General Public License V3.0
 * @version $Id: paypalac_webhook_logs.php 2026-12-20 15:05:14Z webchills $
 */

// Page heading
define('HEADING_TITLE', 'PayPal Webhook Logs');

// Search panel
define('TEXT_PANEL_SEARCH', 'Search Webhook Logs');
define('TEXT_FILTER_WEBHOOK_ID', 'Webhook ID');
define('TEXT_FILTER_EVENT_TYPE', 'Event Type');
define('TEXT_FILTER_EVENT_TYPE_ALL', '-- All Event Types --');
define('TEXT_FILTER_BODY', 'Body Content');
define('TEXT_SEARCH_HELP_WEBHOOK_ID', 'Enter webhook ID...');
define('TEXT_SEARCH_HELP_BODY', 'Search body content...');
define('TEXT_BUTTON_SEARCH', 'Search');
define('TEXT_BUTTON_RESET', 'Reset');

// Clear logs
define('TEXT_BUTTON_CLEAR_LOGS', 'Clear All Logs');
define('TEXT_CONFIRM_CLEAR', 'Are you sure you want to delete ALL webhook logs? This action cannot be undone.');
define('TEXT_LOGS_CLEARED', 'All webhook logs have been cleared.');

// Results table
define('TEXT_NO_LOGS', 'No webhook logs found.');
define('TEXT_PANEL_RESULTS', 'Webhook Logs');
define('PPAC_TABLE_HEADING_ID', 'ID');
define('TABLE_HEADING_WEBHOOK_ID', 'Webhook ID');
define('TABLE_HEADING_EVENT_TYPE', 'Event Type');
define('TABLE_HEADING_REQUEST_METHOD', 'Method');
define('PPAC_TABLE_HEADING_STATUS', 'Status');
define('TABLE_HEADING_CREATED_AT', 'Date/Time');
define('PPAC_TABLE_HEADING_ACTION', 'Action');
define('TEXT_VIEW_DETAILS', 'View');

// Detail view
define('TEXT_PANEL_DETAIL', 'Webhook Detail');
define('TEXT_LABEL_WEBHOOK_ID', 'Webhook ID');
define('TEXT_LABEL_EVENT_TYPE', 'Event Type');
define('TEXT_LABEL_REQUEST_METHOD', 'Request Method');
define('TEXT_LABEL_USER_AGENT', 'User Agent');
define('TEXT_LABEL_VERIFICATION_STATUS', 'Verification Status');
define('TEXT_LABEL_CREATED_AT', 'Created At');
define('TEXT_LABEL_REQUEST_HEADERS', 'Request Headers');
define('TEXT_LABEL_BODY', 'Body');
define('TEXT_BUTTON_BACK', '&laquo; Back to Logs');

// Pagination
define('TEXT_DISPLAYING', 'Displaying %d to %d of %d entries');
