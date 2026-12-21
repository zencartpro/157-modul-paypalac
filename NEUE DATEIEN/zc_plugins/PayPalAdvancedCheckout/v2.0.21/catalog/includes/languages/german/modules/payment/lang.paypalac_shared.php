<?php
/**
 * PayPal Advanced Checkout for Zen Cart German 1.5.7k
 * Zen Cart German Specific (zencartpro adaptations) 
 * Zen Cart German Version - www.zen-cart-pro.at
 * @copyright Copyright 2026 Numinix (www.numinix.com)
 * @copyright Copyright 2026 PayPal Advanced Checkout contributors
 * @copyright Copyright 2003-2026 Zen Cart Development Team 
 * @license https://www.zen-cart-pro.at/license/3_0.txt GNU General Public License V3.0
 * @version $Id: lang.paypalac_shared.php 2026-12-21 09:05:14Z webchills $
 */
$define = [
    'MODULE_PAYMENT_PAYPALAC_TEXT_CAPTURE_FAILED' => 'Ihre Zahlung konnte nicht abgeschlossen werden. Bitte wählen Sie eine andere Zahlungsmethode oder versuchen Sie es erneut.',
    'MODULE_PAYMENT_PAYPALAC_ALERT_INVALID_CONFIGURATION' => 'Ungültige Konfiguration festgestellt; bitte überprüfen Sie die Moduleinstellungen.',
    'MODULE_PAYMENT_PAYPALAC_ALERT_MISSING_OBSERVER' => 'Der Observer des Zahlungsmoduls (auto.paypaladvcheckout.php) wurde nicht geladen; bitte überprüfen Sie Ihre Installation.',
    'MODULE_PAYMENT_PAYPALAC_ALERT_MISSING_ROOT_FILES' => 'Die erforderlichen PayPal Advanced Checkout-Dateien im Katalog-Stammverzeichnis konnten nicht geschrieben werden (%s). Überprüfen Sie die Verzeichnisberechtigungen für das Dokumentenstammverzeichnis des Shops.',
    'MODULE_PAYMENT_PAYPALAC_ALERT_ORDER_CREATE' => 'Beim Erstellen oder Fortsetzen einer Bestellung wurde ein Fehler von PayPal zurückgegeben. Aus Höflichkeit wurde Ihrem Kunden nur der Fehler-\'Code\' angezeigt. Die Details des Fehlers werden unten angezeigt.' . "\n\n",
    'MODULE_PAYMENT_PAYPALAC_ALERT_SUBJECT_ORDER_ATTN' => 'Bestellung erfordert Ihre Aufmerksamkeit',
    'MODULE_PAYMENT_PAYPALAC_CC_CVV' => 'CVV-Nummer:',
    
    'MODULE_PAYMENT_PAYPALAC_CC_EXPIRES' => 'Ablaufdatum der Kreditkarte:',
    'MODULE_PAYMENT_PAYPALAC_CC_EXPIRES_YEAR' => 'Jahr:',
    'MODULE_PAYMENT_PAYPALAC_CC_FIRSTNAME' => 'Vorname:',
    
    'MODULE_PAYMENT_PAYPALAC_CC_LASTNAME' => 'Nachname:',
    'MODULE_PAYMENT_PAYPALAC_CC_NUMBER' => 'Kreditkartennummer:',
    'MODULE_PAYMENT_PAYPALAC_CC_OWNER' => 'Name des Karteninhabers:',
    
    'MODULE_PAYMENT_PAYPALAC_CLIENTID_L' => 'Live-Client-ID',
    'MODULE_PAYMENT_PAYPALAC_CLIENTID_S' => 'Sandbox-Client-ID',
    'MODULE_PAYMENT_PAYPALAC_DEBUGGING' => 'Protokollierung / E-Mail-Benachrichtigungen',
    
    'MODULE_PAYMENT_PAYPALAC_ENABLE_VAULT' => 'Kartenspeicher aktivieren',
    'MODULE_PAYMENT_PAYPALAC_VAULT_ALL_CARDS' => 'Alle Karten speichern',
    'MODULE_PAYMENT_PAYPALAC_ERROR_NO_CURL' => 'CURL ist nicht installiert, kann nicht verwendet werden.',
    
    'MODULE_PAYMENT_PAYPALAC_HELD_STATUS_ID' => 'Status „Zurückgehaltene Bestellungen“',
    'MODULE_PAYMENT_PAYPALAC_NEW_CARD' => 'Neue Karte verwenden',
    'MODULE_PAYMENT_PAYPALAC_ORDER_PENDING_STATUS_ID' => 'Status „Ausstehend“',
    
    'MODULE_PAYMENT_PAYPALAC_ORDER_STATUS_ID' => 'Bestellstatus festlegen',
    'MODULE_PAYMENT_PAYPALAC_SAVED_CARDS' => 'Gespeicherte Karten:',
    
    'MODULE_PAYMENT_PAYPALAC_SAVED_CARD_GENERIC' => 'Karte',
    'MODULE_PAYMENT_PAYPALAC_SAVE_CARD_PROMPT' => 'Diese Karte für zukünftige Bestellungen speichern?',
    'MODULE_PAYMENT_PAYPALAC_SAVE_CARD_SUBSCRIPTION_NOTICE' => 'Diese Karte wird gespeichert, um Ihre Abonnementzahlungen abzuwickeln.',
    
    'MODULE_PAYMENT_PAYPALAC_SECRET_L' => 'Live-Schlüssel',
    'MODULE_PAYMENT_PAYPALAC_SECRET_S' => 'Sandbox-Schlüssel',
    'MODULE_PAYMENT_PAYPALAC_SERVER' => 'Transaktionsserver',
    'MODULE_PAYMENT_PAYPALAC_TEXT_ADMIN_UPGRADE_AVAILABLE' => '<br><br><p><strong>Update verfügbar:</strong> Version %2$s ist verfügbar. Sie verwenden derzeit Version %1$s.</p><p><a class="paypalac-upgrade-button" href="%3$s">Auf %2$s aktualisieren</a></p>',
    'MODULE_PAYMENT_PAYPALAC_TEXT_CC_CVV_INVALID' => 'Die CVV-Nummer muss 3 oder 4 Ziffern lang sein.',
    'MODULE_PAYMENT_PAYPALAC_TEXT_CC_EXPIRY_REQUIRED' => 'Das Ablaufdatum der Karte ist erforderlich.',
    
    'MODULE_PAYMENT_PAYPALAC_TEXT_CC_NUMBER_TOO_SHORT' => 'Die Kartennummer ist zu kurz.',
    'MODULE_PAYMENT_PAYPALAC_TEXT_CC_OWNER_TOO_SHORT' => 'Der Name des Karteninhabers ist zu kurz.',
    
    'MODULE_PAYMENT_PAYPALAC_TEXT_CC_TYPE_GENERIC' => 'Karte',
    'MODULE_PAYMENT_PAYPALAC_TEXT_CREATE_ORDER_ISSUE' => 'Wir können Ihre %1$s-Zahlung derzeit nicht verarbeiten. Bitte kontaktieren Sie uns, um Unterstützung zu erhalten, und geben Sie dabei diesen Code an: <b>%2$s</b>.',
    'MODULE_PAYMENT_PAYPALAC_TEXT_JS_CC_NUMBER' => '* Die Kreditkartennummer muss mindestens ' . CC_NUMBER_MIN_LENGTH . ' Zeichen lang sein.\n',
    'MODULE_PAYMENT_PAYPALAC_TEXT_JS_CC_OWNER' => '* Der Name des Karteninhabers muss mindestens ' . CC_OWNER_MIN_LENGTH . ' Zeichen lang sein.\n',
    'MODULE_PAYMENT_PAYPALAC_TEXT_SAVED_CARD_NOT_FOUND' => 'Die ausgewählte Karte ist nicht mehr verfügbar. Bitte wählen Sie eine andere Karte aus oder geben Sie eine neue ein.',
    'MODULE_PAYMENT_PAYPALAC_TEXT_STATUS_MISMATCH' => 'Wir konnten Ihre Zahlungsanforderung nicht bearbeiten.',
    'MODULE_PAYMENT_PAYPALAC_TEXT_ORPHAN_CAPTURE_PENDING' => 'Eine frühere Kartenzahlung ist noch offen. Sie kann nur mit demselben Warenkorb abgeschlossen werden. Kontaktieren Sie uns, wenn Sie eine Rückerstattung dieser Zahlung wünschen.',
    'MODULE_PAYMENT_PAYPALAC_TEXT_TRY_AGAIN' => 'Bitte versuchen Sie es erneut, wählen Sie eine alternative Zahlungsmethode oder kontaktieren Sie uns, um Unterstützung zu erhalten.',
    
    'MODULE_PAYMENT_PAYPALAC_TRANSACTION_MODE' => 'Transaktionsmodus',
    'MODULE_PAYMENT_PAYPALAC_VERSION' => 'Modulversion',
];
return $define;
