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
define('TEXT_PANEL_SEARCH', 'Webhook-Protokolle durchsuchen');
define('TEXT_FILTER_WEBHOOK_ID', 'Webhook-ID');
define('TEXT_FILTER_EVENT_TYPE', 'Ereignistyp');
define('TEXT_FILTER_EVENT_TYPE_ALL', '-- Alle Ereignistypen --');
define('TEXT_FILTER_BODY', 'Inhaltstext');
define('TEXT_SEARCH_HELP_WEBHOOK_ID', 'Webhook-ID eingeben...');
define('TEXT_SEARCH_HELP_BODY', 'Inhalt des Textkörpers durchsuchen...');
define('TEXT_BUTTON_SEARCH', 'Suchen');
define('TEXT_BUTTON_RESET', 'Zurücksetzen');

// Clear logs
define('TEXT_BUTTON_CLEAR_LOGS', 'Alle Protokolle löschen');
define('TEXT_CONFIRM_CLEAR', 'Möchten Sie wirklich ALLE Webhook-Protokolle löschen? Diese Aktion kann nicht rückgängig gemacht werden.');
define('TEXT_LOGS_CLEARED', 'Alle Webhook-Protokolle wurden gelöscht.');

// Results table
define('TEXT_NO_LOGS', 'Keine Webhook-Protokolle gefunden.');
define('TEXT_PANEL_RESULTS', 'Webhook-Protokolle');
define('PPAC_TABLE_HEADING_ID', 'ID');
define('TABLE_HEADING_WEBHOOK_ID', 'Webhook-ID');
define('TABLE_HEADING_EVENT_TYPE', 'Ereignistyp');
define('TABLE_HEADING_REQUEST_METHOD', 'Methode');
define('PPAC_TABLE_HEADING_STATUS', 'Status');
define('TABLE_HEADING_CREATED_AT', 'Datum/Uhrzeit');
define('PPAC_TABLE_HEADING_ACTION', 'Aktion');
define('TEXT_VIEW_DETAILS', 'Anzeigen');

// Detail view
define('TEXT_PANEL_DETAIL', 'Webhook-Details');
define('TEXT_LABEL_WEBHOOK_ID', 'Webhook-ID');
define('TEXT_LABEL_EVENT_TYPE', 'Ereignistyp');
define('TEXT_LABEL_REQUEST_METHOD', 'Anfragemethode');
define('TEXT_LABEL_USER_AGENT', 'User-Agent');
define('TEXT_LABEL_VERIFICATION_STATUS', 'Verifizierungsstatus');
define('TEXT_LABEL_CREATED_AT', 'Erstellt am');
define('TEXT_LABEL_REQUEST_HEADERS', 'Anfrage-Header');
define('TEXT_LABEL_BODY', 'Hauptteil');
define('TEXT_BUTTON_BACK', '&laquo; Zurück zu den Protokollen');

// Pagination
define('TEXT_DISPLAYING', 'Anzeige von %d bis %d von %d Einträgen');
