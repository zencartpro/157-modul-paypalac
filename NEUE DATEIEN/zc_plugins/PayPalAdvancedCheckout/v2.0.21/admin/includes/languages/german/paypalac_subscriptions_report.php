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
define('HEADING_TITLE', 'Bericht über aktive Abonnements');

// Summary
define('TEXT_SUBSCRIPTION_COUNT', 'Abonnements:');
define('TEXT_TOTAL_ANNUAL_VALUE', 'Annualisierter Wert');
define('TEXT_TOTALS_BY_CURRENCY', 'Jahresgesamtwerte nach Währung:');
define('TEXT_NO_SUBSCRIPTIONS', 'Für die ausgewählten Filter wurden keine Abonnements gefunden.');
define('TEXT_VALUE_NOT_AVAILABLE', 'k. A.');

// Filter panel
define('TEXT_FILTER_STATUS', 'Abonnementstatus');
define('TEXT_FILTER_STATUS_ACTIVE', 'Aktiv');
define('TEXT_FILTER_STATUS_SUSPENDED', 'Gesperrt');
define('TEXT_FILTER_TYPE', 'Abonnementtyp');
define('TEXT_FILTER_TYPE_ALL', 'Alle');
define('TEXT_FILTER_TYPE_PAYPAL', 'PayPal');
define('TEXT_FILTER_TYPE_SAVED_CARD', 'Gespeicherte Karte');
define('TEXT_FILTER_TYPE_REST', 'REST-API');
define('TEXT_FILTER_SEARCH', 'Suche');
define('TEXT_BUTTON_FILTER', 'Filtern');
define('TEXT_BUTTON_RESET', 'Zurücksetzen');

// Type breakdown
define('TEXT_TYPE_BREAKDOWN', 'Aufschlüsselung nach Typ:');
define('TEXT_TYPE_PAYPAL', 'PayPal Legacy');
define('TEXT_TYPE_SAVED_CARD', 'Gespeicherte Karte');
define('TEXT_TYPE_REST', 'REST-API');

// Panels
define('TEXT_PANEL_FILTERS', 'Abonnements filtern');
define('TEXT_PANEL_SUMMARY', 'Zusammenfassung');
define('TEXT_PANEL_RESULTS', 'Abonnements nach Produkt');

// Billing
define('TEXT_BILLING_DESCRIPTION', 'Alle %1$s %2$s');
define('TEXT_BILLING_DESCRIPTION_UNKNOWN', 'k. A.');

// Table headings
define('PPAC_TABLE_HEADING_PRODUCT', 'Produkt');
define('TABLE_HEADING_SUBSCRIPTION_COUNT', 'Abonnements');
define('TABLE_HEADING_TYPES', 'Typen');
define('TABLE_HEADING_STATUSES', 'Status');
define('TABLE_HEADING_BILLING_PROFILES', 'Abrechnungsprofile');
define('TABLE_HEADING_NEXT_BILLING', 'Nächste Abrechnung');
define('TABLE_HEADING_ANNUAL_VALUE', 'Jahreswert');
define('TEXT_PLAN_ANNUAL_VALUE', 'Jährlich: %s');