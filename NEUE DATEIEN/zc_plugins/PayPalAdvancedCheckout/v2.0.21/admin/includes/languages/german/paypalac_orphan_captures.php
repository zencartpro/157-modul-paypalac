<?php
/**
 * PayPal Advanced Checkout for Zen Cart German 1.5.7k
 * Zen Cart German Specific (zencartpro adaptations) 
 * Zen Cart German Version - www.zen-cart-pro.at
 * @copyright Copyright 2026 Numinix (www.numinix.com)
 * @copyright Copyright 2026 PayPal Advanced Checkout contributors
 * @copyright Copyright 2003-2026 Zen Cart Development Team 
 * @license https://www.zen-cart-pro.at/license/3_0.txt GNU General Public License V3.0
 * @version $Id: paypalac_orphan_captures.php 2026-12-20 15:05:14Z webchills $
 */

define('HEADING_TITLE', 'PayPal-Orphan-Captures');
define('TEXT_ORPHAN_INTRO', 'Veraltete PayPal-Capture-/Autorisierungs-IDs, die beim Bezahlvorgang reserviert, aber nie mit einer Zen Cart-Bestellung verknüpft wurden (orders_id = 0). Zeilen, die jünger als 5 Minuten sind, werden ausgeblendet (laufender Bezahlvorgang). Bei Rückerstattungen oder Stornierungen wird PayPal aufgerufen. Durch die Verknüpfung mit einer bestehenden Zen-Bestellung in dieser Zeile bleibt die orders_id auf 0 gesetzt. Die Zeile verbleibt in dieser Liste, wobei ihre Schaltflächen ausgeblendet sind. Der tägliche Alert überspringt sie.');

define('TABLE_HEADING_CAPTURE', 'Capture-/Autorisierungs-ID');
define('TABLE_HEADING_TYPE', 'Typ');
define('TABLE_HEADING_CUSTOMER', 'Kunde');
define('TABLE_HEADING_PAYPAL_ORDER', 'PayPal-Bestell-ID');
define('TABLE_HEADING_AMOUNT', 'Gesamtbetrag');
define('TABLE_HEADING_CREATED', 'Erstellt');
define('TABLE_HEADING_ALERTED', 'Zuletzt benachrichtigt');
define('TABLE_HEADING_ACTIONS', 'Aktionen');

define('TEXT_NO_ORPHANS', 'Keine veralteten Reservierungen für verwaisten Erfassungen gefunden.');
define('TEXT_CUSTOMER_UNKNOWN', 'Kunde Nr. %d');
define('TEXT_NEVER_ALERTED', '—');
define('TEXT_AMOUNT_UNKNOWN', '—');
define('TEXT_TYPE_CAPTURE', 'Erfassung');
define('TEXT_TYPE_AUTHORIZATION', 'Autorisierung');
define('TEXT_TYPE_UNKNOWN', 'Unbekannt');

define('BUTTON_REFUND', 'Rückerstattung');
define('BUTTON_VOID', 'Stornieren');
define('BUTTON_DISMISS', 'Schließen');
define('BUTTON_LINK_ORDER', 'Bestellreihenfolge');
define('TEXT_RELATED_ORDER_ID', 'Zen-Bestell-ID');
define('BUTTON_CONFIRM', 'Bestätigen');
define('BUTTON_CANCEL', 'Abbrechen');

define('TEXT_CONFIRM_HEADING_REFUND', 'Rückerstattung bestätigen');
define('TEXT_CONFIRM_HEADING_VOID', 'Stornierung bestätigen');
define('TEXT_CONFIRM_HEADING_DISMISS', 'Abweisen bestätigen');
define('TEXT_CONFIRM_HEADING_LINK', 'Eine bestehende Zen-Bestellung verknüpfen');
define('TEXT_CONFIRM_REFUND', 'Diese PayPal-Erfassung über die API rückerstatten und die Reservierungszeile entfernen? Dies kann in Zen Cart nicht rückgängig gemacht werden.');
define('TEXT_CONFIRM_VOID', 'Diese PayPal-Autorisierung über die API stornieren und die Reservierungszeile entfernen? Dies kann in Zen Cart nicht rückgängig gemacht werden.');
define('TEXT_CONFIRM_DISMISS', 'Diese Reservierungszeile löschen, ohne eine Rückerstattung oder Stornierung bei PayPal vorzunehmen? Die PayPal-Zahlung bleibt bestehen, bis sie separat bearbeitet wird.');
define('TEXT_CONFIRM_LINK', 'Den Kundenservice-Eintrag für die Zen-Bestellung erfassen, der bereits für diese ausgesetzte Zahlung angelegt wurde. Die Reservierungszeile bleibt erhalten und orders_id bleibt 0. PayPal wird nicht aufgerufen.');

define('ERROR_SECURITY_TOKEN', 'Sicherheitstoken stimmt nicht überein. Bitte versuche es erneut.');
define('ERROR_MISSING_CAPTURE_ID', 'Capture-/Autorisierungs-ID fehlt.');
define('ERROR_CONFIRM_REQUIRED', 'Bestätigung erforderlich. Wählen Sie im Bestätigungsfenster Bestätigen, um fortzufahren.');
define('ERROR_ROW_NOT_FOUND', 'Reservierungszeile nicht gefunden, noch in Bearbeitung (weniger als 5 Minuten), bereits mit einer Bestellung verknüpft oder durch eine andere Administratoraktion beansprucht.');
define('ERROR_CHECKOUT_LOCK', 'Die Checkout-Sperre für diese PayPal-Bestellung konnte nicht erworben werden (der Checkout ist möglicherweise noch im Gange). Versuchen Sie es in Kürze erneut.');
define('ERROR_MODULE_MISSING', 'Das PayPal Advanced Checkout-Modul ist nicht verfügbar.');
define('ERROR_API_CREDENTIALS', 'Die PayPal-API-Anmeldedaten sind nicht konfiguriert.');
define('ERROR_REFUND_FAILED', 'PayPal-Rückerstattung für %s fehlgeschlagen: %s');
define('ERROR_VOID_FAILED', 'PayPal-Stornierung für %s fehlgeschlagen: %s');
define('SUCCESS_REFUND', 'Rückerstattung für %s akzeptiert (Rückerstattungs-ID %s). Reservierungszeile entfernt.');
define('SUCCESS_REFUND_PENDING', 'Rückerstattung für %s ausstehend (Rückerstattungs-ID %s). Reservierungszeile bleibt erhalten und wird bis zur Abstimmung von automatischen Checkout-Rückerstattungen ausgeschlossen – bitte in PayPal überprüfen.');
define('SUCCESS_VOID', 'Autorisierung für %s storniert. Reservierungszeile entfernt.');
define('SUCCESS_DISMISS', 'Reservierungszeile für %s verworfen (ohne PayPal-Rückerstattung/Stornierung entfernt).');
define('SUCCESS_LINK_ORDER', 'Reservierung für %s beibehalten. Zugehörige Zen-Bestellung Nr. %d erfasst. orders_id bleibt bei 0.');
define('ERROR_RELATED_ORDER_REQUIRED', 'Geben Sie die Zen Cart Bestell-ID ein, die für diese ausstehende Zahlung erstellt wurde.');
define('ERROR_RELATED_ORDER_NOT_FOUND', 'Zen Cart Bestellung Nr. %d wurde nicht gefunden.');
define('ERROR_REFUND_STATUS_BLOCKS_LINK', 'Der Rückerstattungsstatus %s ist bei dieser Reservierung noch aktiv. Bitte klären Sie dies in PayPal, bevor Sie eine Zen-Bestellung verknüpfen.');
define('ERROR_RELATED_ORDER_CUSTOMER', 'Die Zen Cart Bestellung Nr. %d gehört zum Kunden Nr. %d. Diese ausstehende Zahlung gehört zum Kunden Nr. %d.');
define('ERROR_RELATED_ORDER_ALREADY_LINKED', 'Zen Cart Bestellung Nr. %d ist bereits mit der Buchung %s verknüpft.');
define('TEXT_LINK_UNAVAILABLE_REFUND', 'Verknüpfung nicht verfügbar (Rückerstattung %s).');
define('TEXT_LINKED_ORDER', 'Zen Cart Bestellung Nr. %d');