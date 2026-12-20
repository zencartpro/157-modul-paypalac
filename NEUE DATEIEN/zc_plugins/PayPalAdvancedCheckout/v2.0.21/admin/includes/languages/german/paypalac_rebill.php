<?php
/**
 * PayPal Advanced Checkout for Zen Cart German 1.5.7k
 * Zen Cart German Specific (zencartpro adaptations) 
 * Zen Cart German Version - www.zen-cart-pro.at
 * @copyright Copyright 2026 Numinix (www.numinix.com)
 * @copyright Copyright 2026 PayPal Advanced Checkout contributors
 * @copyright Copyright 2003-2026 Zen Cart Development Team 
 * @license https://www.zen-cart-pro.at/license/3_0.txt GNU General Public License V3.0
 * @version $Id: paypalac_rebill.php 2026-12-20 15:05:14Z webchills $
 */

define('HEADING_TITLE', 'PayPal Vault – Wiederholungszahlung');
define('TEXT_VAULT_DISABLED_WARNING', 'PayPal Vault ist nicht aktiviert. Aktivieren Sie PayPal Vault in den Zahlungseinstellungen von PayPal Advanced Checkout, bevor Sie diese Seite nutzen.');
define('TEXT_FIND_CUSTOMER', 'Kunde suchen');
define('TEXT_SEARCH_LABEL', 'Suchen');
define('TEXT_SEARCH_PLACEHOLDER', 'E-Mail, Name oder Kunden-ID');
define('TEXT_NO_CUSTOMERS_FOUND', 'Es wurden keine Kunden gefunden, die dieser Suche entsprechen.');
define('PPAC_TEXT_CUSTOMER', 'Kunde');
define('TEXT_NO_VAULT_CARDS', 'Dieser Kunde hat keine gespeicherten Karten für die erneute Abrechnung.');
define('TEXT_AMOUNT', 'Betrag');
define('TEXT_CURRENCY', 'Währung');
define('TEXT_COMMENTS', 'Administrator-Kommentare (Bestellhistorie)');
define('TEXT_CREATE_ORDER', 'Eine neue Zen Cart-Bestellung für diese Belastung erstellen');
define('TEXT_NO_CUSTOMER_EMAIL', 'Der Kunde erhält bei administrativen Wiederholungsabrechnungen keine E-Mail (auch nicht, wenn eine Bestellung erstellt oder aktualisiert wird).');
define('TEXT_EXISTING_ORDER', 'Oder an eine bestehende Bestell-ID anhängen (optional)');
define('TEXT_EXISTING_ORDER_PLACEHOLDER', 'z. B. 1005527');
define('TEXT_CONFIRM_REBILL', 'Diese gespeicherte Karte jetzt belasten?');
define('TEXT_REBILL_PRODUCT_NAME', 'Administrative erneute Abrechnung');
define('TEXT_LAST_ORDER', 'Letzte Bestellung zur erneuten Abrechnung');

define('PPAC_TABLE_HEADING_ID', 'ID');
define('TABLE_HEADING_NAME', 'Name');
define('TABLE_HEADING_EMAIL', 'E-Mail');
define('TABLE_HEADING_CARD', 'Karte');
define('TABLE_HEADING_EXPIRY', 'Ablaufdatum');
define('TABLE_HEADING_AVAILABILITY', 'Verfügbar für');
define('TABLE_HEADING_VAULT', 'Tresor-ID');
define('TEXT_AVAILABLE_CHECKOUT', 'Kunden-Kasse');
define('TEXT_ADMIN_ONLY', 'Nur Admin-Wiederabrechnung');

define('BUTTON_SEARCH', 'Suchen');
define('BUTTON_RESET', 'Zurücksetzen');
define('BUTTON_SELECT', 'Auswählen');
define('BUTTON_CHARGE', 'Karte belasten');

define('ERROR_SECURITY_TOKEN', 'Sicherheitstoken stimmt nicht überein. Bitte versuchen Sie es erneut.');
define('ERROR_REBILL_CARD_NOT_ELIGIBLE', 'Diese Karte ist für die wiederkehrende Abrechnung nicht verfügbar.');
define('ERROR_REBILL_CLASS_MISSING', 'paypalacSavedCardRecurring ist nicht verfügbar.');
define('ERROR_REBILL_CHARGE_FAILED', 'Wiederkehrende Abrechnung fehlgeschlagen: %s');
define('ERROR_REBILL_ORDER_FAILED', 'Die Abbuchung war erfolgreich (Transaktion %s), aber die Erfassung in der Bestellung ist fehlgeschlagen: %s');
define('ERROR_REBILL_CURRENCY_MISMATCH', 'Die Abbuchungswährung %s stimmt nicht mit der Währung %s der Bestellung Nr. %d überein. Wählen Sie vor der Abbuchung eine passende Währung aus, damit der ausstehende Betrag aktualisiert werden kann.');
define('SUCCESS_REBILL_WITH_ORDER', 'Neuabrechnung erfolgreich. Transaktion %s wurde unter Bestellung Nr. %d erfasst.');
define('SUCCESS_REBILL_CHARGE_ONLY', 'Neuabrechnung erfolgreich (Transaktion %s). Es wurde keine Zen Cart-Bestellung erstellt.');
