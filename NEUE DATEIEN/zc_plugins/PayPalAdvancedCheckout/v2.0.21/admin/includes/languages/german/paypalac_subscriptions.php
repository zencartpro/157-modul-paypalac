<?php
/**
 * PayPal Advanced Checkout for Zen Cart German 1.5.7k
 * Zen Cart German Specific (zencartpro adaptations) 
 * Zen Cart German Version - www.zen-cart-pro.at
 * @copyright Copyright 2026 Numinix (www.numinix.com)
 * @copyright Copyright 2026 PayPal Advanced Checkout contributors
 * @copyright Copyright 2003-2026 Zen Cart Development Team 
 * @license https://www.zen-cart-pro.at/license/3_0.txt GNU General Public License V3.0
 * @version $Id: paypalac_subscriptions.php 2026-12-20 15:05:14Z webchills $
 */

// Page heading
define('HEADING_TITLE', 'PayPal Abonnements');

// Error messages
define('ERROR_SUBSCRIPTION_MISSING_IDENTIFIER', 'Das Abonnement konnte nicht aktualisiert werden. Es fehlt eine Kennung.');
define('ERROR_SUBSCRIPTION_INVALID_DATE_FORMAT', 'Ungültiges Datumsformat für das nächste Zahlungsdatum. Bitte verwenden Sie das Format JJJJ-MM-TT.');
define('ERROR_SUBSCRIPTION_INVALID_JSON', 'Das JSON-Attribut ist ungültig und wurde nicht gespeichert.');
define('ERROR_SUBSCRIPTION_VAULT_NOT_FOUND', 'Das ausgewählte, im Tresor gespeicherte Instrument kann nicht verknüpft werden. Bitte überprüfen Sie, ob es noch existiert.');
define('ERROR_SUBSCRIPTION_CANCEL_MISSING_ID', 'Abonnement kann nicht gekündigt werden. Kennung fehlt.');
define('ERROR_SUBSCRIPTION_SUSPEND_MISSING_ID', 'Abonnement kann nicht ausgesetzt werden. Identifikator fehlt.');
define('ERROR_SUBSCRIPTION_REACTIVATE_MISSING_ID', 'Das Abonnement kann nicht reaktiviert werden. Identifikator fehlt.');
define('ERROR_SUBSCRIPTION_ARCHIVE_MISSING_ID', 'Das Abonnement kann nicht archiviert werden. Identifikator fehlt.');
define('ERROR_SUBSCRIPTION_ARCHIVE_ACTIVE', 'Aktive Abonnements können nicht archiviert werden.');
define('ERROR_SUBSCRIPTION_UNARCHIVE_MISSING_ID', 'Abonnement kann nicht aus dem Archiv entfernt werden. Identifikator fehlt.');
define('ERROR_BULK_ARCHIVE_NO_SELECTION', 'Es wurden keine Abonnements für die Massenarchivierung ausgewählt.');
define('ERROR_BULK_ARCHIVE_NO_ELIGIBLE', 'Keines der ausgewählten Abonnements ist für die Massenarchivierung geeignet.');
define('ERROR_BULK_UNARCHIVE_NO_SELECTION', 'Es wurden keine Abonnements für die Massenentarchivierung ausgewählt.');
define('ERROR_BULK_UNARCHIVE_NO_ELIGIBLE', 'Keines der ausgewählten Abonnements ist für die Massenentarchivierung geeignet.');

// Success messages
define('SUCCESS_SUBSCRIPTION_CANCELLED', 'Abonnement Nr. %d wurde gekündigt.');
define('SUCCESS_SUBSCRIPTION_SUSPENDED', 'Abonnement Nr. %d wurde ausgesetzt.');
define('SUCCESS_SUBSCRIPTION_REACTIVATED', 'Abonnement Nr. %d wurde reaktiviert.');
define('SUCCESS_SUBSCRIPTION_ARCHIVED', 'Abonnement Nr. %d wurde archiviert.');
define('SUCCESS_SUBSCRIPTION_UNARCHIVED', 'Abonnement Nr. %d wurde aus dem Archiv entfernt.');
define('SUCCESS_SUBSCRIPTION_STATUS_UPDATED', 'Der Status von Abonnement Nr. %d wurde auf %s aktualisiert.');
define('SUCCESS_SUBSCRIPTION_UPDATED', 'Abonnement Nr. %d wurde aktualisiert.');
define('SUCCESS_BULK_ARCHIVED', '%d Abonnement(e) wurden erfolgreich archiviert.');
define('SUCCESS_BULK_UNARCHIVED', '%d Abonnement(e) wurden erfolgreich aus dem Archiv entfernt.');
define('WARNING_BULK_ARCHIVE_SKIPPED_ACTIVE', '%d aktive Abonnements wurden übersprungen; aktive Abonnements können nicht archiviert werden.');
define('SUCCESS_SUBSCRIPTION_CREATED_MANUALLY', 'Abonnement Nr. %d wurde manuell für Bestellung Nr. %d angelegt.');

// Order log labels
if (!defined('TEXT_PAYPALAC_SUBSCRIPTION_ORDER_LOG')) {
    define('TEXT_PAYPALAC_SUBSCRIPTION_ORDER_LOG', 'Bestellungen Log');
}
if (!defined('TEXT_PAYPALAC_SUBSCRIPTION_ORDER_LOG_EMPTY')) {
    define('TEXT_PAYPALAC_SUBSCRIPTION_ORDER_LOG_EMPTY', 'Noch keine Bestellungen erfasst');
}
if (!defined('TEXT_PAYPALAC_SUBSCRIPTION_EXPIRY_DATE')) {
    define('TEXT_PAYPALAC_SUBSCRIPTION_EXPIRY_DATE', 'Ablaufdatum');
}
if (!defined('TEXT_PAYPALAC_SUBSCRIPTION_EXPIRY_INDEFINITE')) {
    define('TEXT_PAYPALAC_SUBSCRIPTION_EXPIRY_INDEFINITE', 'Unbestimmt');
}
