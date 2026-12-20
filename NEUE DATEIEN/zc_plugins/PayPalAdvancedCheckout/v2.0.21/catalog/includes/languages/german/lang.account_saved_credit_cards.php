<?php
/**
 * PayPal Advanced Checkout for Zen Cart German 1.5.7k
 * Zen Cart German Specific (zencartpro adaptations) 
 * Zen Cart German Version - www.zen-cart-pro.at
 * @copyright Copyright 2026 Numinix (www.numinix.com)
 * @copyright Copyright 2026 PayPal Advanced Checkout contributors
 * @copyright Copyright 2003-2026 Zen Cart Development Team 
 * @license https://www.zen-cart-pro.at/license/3_0.txt GNU General Public License V3.0
 * @version $Id: lang.account_saved_credit_cards.php 2026-12-20 15:05:14Z webchills $
 */
/**
 * Language definitions for the saved credit cards account page.
 */

$define = [
    'NAVBAR_TITLE_1' => 'Mein Konto',
    'NAVBAR_TITLE_2' => 'Gespeicherte Kreditkarten und Debitkarten',

    'HEADING_TITLE' => 'Gespeicherte Kreditkarten und Debitkarten',
    'HEADING_TITLE_DELETE_CARD' => 'Gespeicherte Karte entfernen',
    'HEADING_TITLE_EDIT_CARD' => 'Gespeicherte Karte bearbeiten',

    'TEXT_SAVED_CARDS_DISABLED' => 'Gespeicherte Karten stehen derzeit nicht zur Verfügung. Bitte kontaktieren Sie uns, wenn Sie Hilfe bei Ihren Zahlungsdaten benötigen.',
    'TEXT_SAVED_CARDS_INTRO' => 'Verwalten Sie die Karten, die Sie in PayPal Vault gespeichert haben. Sie können neue Karten hinzufügen, nicht mehr verwendete Karten entfernen und deren Rechnungsdaten einsehen.',
    'TEXT_EDIT_CARD_INTRO' => 'Aktualisieren Sie die Rechnungsadresse und Ablaufdatum für diese gespeicherte Karte.',
    'TEXT_NO_SAVED_CARDS' => 'Sie haben noch keine Karten gespeichert. Klicken Sie oben auf „Neue Karte hinzufügen“, um eine Karte für zukünftige Einkäufe und Abonnements zu speichern.',

    'TEXT_SAVED_CARD_STATUS_ACTIVE' => 'Aktiv',
    'TEXT_SAVED_CARD_STATUS_INACTIVE' => 'Inaktiv',
    'TEXT_SAVED_CARD_STATUS_CANCELED' => 'Storniert',
    'TEXT_SAVED_CARD_STATUS_SUSPENDED' => 'Ausgesetzt',
    'TEXT_SAVED_CARD_STATUS_PENDING' => 'in Prüfung',
    'TEXT_SAVED_CARD_STATUS_EXPIRED' => 'Abgelaufen',

    'TEXT_CARD_ENDING_IN' => 'endet auf %s',
    'TEXT_CARD_EXPIRY' => 'läuft ab %s',
    'TEXT_CARDHOLDER_NAME' => 'Karteninhaber: %s',
    'TEXT_CARD_LAST_USED' => 'zuletzt verwendet: %s',
    'TEXT_CARD_UPDATED' => 'aktualisiert: %s',
    'TEXT_CARD_ADDED' => 'hinzugefügt: %s',
    'TEXT_CARD_BILLING_ADDRESS' => 'Rechnungsadresse',

    'TEXT_SAVED_CARD_DETAILS_BUTTON' => 'Rechnungsetails ansehen',
    'TEXT_SAVED_CARD_HIDE_DETAILS' => 'Rechnungsdetails ausblenden',
    'TEXT_SAVED_CARD_DELETE_BUTTON' => 'Karte entfernen',
    'TEXT_SAVED_CARD_EDIT_BUTTON' => 'Karte bearbeiten',

    'TEXT_DELETE_CARD_CONFIRMATION' => 'Wollen Sie die Karte %1$s endend mit %2$s wirklich entfernen? Sie werden die Kartendetails dann beim nächsten Checkout erneut eingeben müssen.',
    'TEXT_DELETE_CARD_SUCCESS' => 'Die gespeicherte Karte wurde entfernt.',
    'TEXT_DELETE_CARD_ERROR' => 'Die ausgewählte Karte konnte nicht entfernt werden. Bitte versuchen Sie es erneut oder wenden Sie sich an uns, wenn Sie Hilfe benötigen.',
    'TEXT_DELETE_CARD_BLOCKED_BY_SUBSCRIPTIONS' => 'Diese Karte wird derzeit zur Abrechnung der folgenden aktiven Abonnements verwendet:: %s. Bitte fügen Sie zunächst eine neue Karte hinzu, damit wir Ihr(e) Abonnement(s) darauf übertragen können, bevor wir diese Karte entfernen.',
    'TEXT_SAVED_CARD_MISSING' => 'Die angeforderte gespeicherte Karte konnte nicht gefunden werden.',

    'TEXT_EDIT_CARD_CARDHOLDER' => 'Name auf der Karte',
    'TEXT_EDIT_CARD_EXPIRY' => 'Ablaufdatum',
    'TEXT_EDIT_CARD_SECURITY_CODE' => 'Sicherheitscode',
    'TEXT_EDIT_CARD_SECURITY_CODE_HELP' => 'Optional – Geben Sie den 3- oder 4-stelligen Code ein, um die Karte bei PayPal erneut zu validieren.',
    'TEXT_EDIT_CARD_BILLING_CHOICE' => 'Rechnungsadresse',
    'TEXT_EDIT_CARD_USE_EXISTING_ADDRESS' => 'Adresse aus meinem Adressbuch verwenden',
    'TEXT_EDIT_CARD_ADDRESS_BOOK_SELECT' => 'Adresse wählen',
    'TEXT_EDIT_CARD_NO_ADDRESS_BOOK' => 'Sie haben noch keine Adressen gespeichert. Geben Sie unten eine neue Rechnungsadresse ein.',
    'TEXT_EDIT_CARD_USE_NEW_ADDRESS' => 'Neue Rechnungsadresse eingeben',
    'TEXT_EDIT_CARD_NEW_STREET_ADDRESS' => 'Straße und Hausnummer',
    'TEXT_EDIT_CARD_NEW_STREET_ADDRESS_2' => 'Adresszeile 2 (optional)',
    'TEXT_EDIT_CARD_NEW_CITY' => 'Ort',
    'TEXT_EDIT_CARD_NEW_STATE' => 'Bundesland',
    'TEXT_EDIT_CARD_NEW_POSTCODE' => 'PLZ',
    'TEXT_EDIT_CARD_NEW_COUNTRY' => 'Land',
    'TEXT_EDIT_CARD_SUBMIT_BUTTON' => 'Änderungen speichern',
    'TEXT_EDIT_CARD_CANCEL_BUTTON' => 'Abbrechen',
    'TEXT_EDIT_CARD_SUCCESS' => 'Die gespeicherte Karte wurde aktualisiert.',
    'TEXT_EDIT_CARD_ERROR_GENERAL' => 'Die gespeicherte Karte konnte nicht aktualisiert werden. Bitte versuchen Sie es erneut oder wenden Sie sich an uns, wenn Sie Hilfe benötigen.',
    'TEXT_EDIT_CARD_ERROR_CARDHOLDER' => 'Geben Sie den Namen des Karteninhabers genau so ein, wie er auf der Karte angegeben ist.',
    'TEXT_EDIT_CARD_ERROR_EXPIRY' => 'Geben Sie gültigen Ablaufmonat und Ablaufjahr ein.',
    'TEXT_EDIT_CARD_ERROR_SECURITY_CODE' => 'Der Sicherheitscode muss 3 oder 4 Zeichen haben.',
    'TEXT_EDIT_CARD_ERROR_ADDRESS_SELECTION' => 'Wählen Sie eine Rechnungsadresse aus Ihrem Adressbuch aus oder geben Sie eine neue Adresse ein.',
    'TEXT_EDIT_CARD_ERROR_ADDRESS_NEW' => 'Geben Sie eine vollständige Rechnungsadresse ein, einschließlich Straße, Ort, Postleitzahl und Land.',
    'TEXT_EDIT_CARD_NO_CHANGES' => 'Keine Änderungen für diese Karte erkannt.',

    'HEADING_TITLE_ADD_CARD' => 'Neue Karte hinzufügen',
    'TEXT_ADD_CARD_INTRO' => 'Fügen Sie eine Kredit- oder Debitkarte hinzu, die Sie für zukünftige Einkäufe und Abonnements verwenden möchten.',
    'TEXT_ADD_CARD_BUTTON' => 'Neue Karte hinzufügen',
    'TEXT_ADD_CARD_CARDHOLDER' => 'Name auf der Karte',
    'TEXT_ADD_CARD_CARD_NUMBER' => 'Kartennummer',
    'TEXT_ADD_CARD_EXPIRY' => 'Ablaufdatum',
    'TEXT_ADD_CARD_SECURITY_CODE' => 'Sicherheitscode (CVV)',
    'TEXT_ADD_CARD_SUPPORTED_BRANDS' => 'Von PayPal unterstützte Karten',
    'TEXT_ADD_CARD_SUPPORTED_BRANDS_NOTE' => 'Die Verfügbarkeit kann je nach den Einstellungen Ihres PayPal-Kontos variieren.',
    'TEXT_ADD_CARD_BILLING_ADDRESS' => 'Rechnungsadresse',
    'TEXT_ADD_CARD_USE_EXISTING_ADDRESS' => 'Eine Adresse aus meinem Adressbuch verwenden',
    'TEXT_ADD_CARD_ADDRESS_BOOK_SELECT' => 'Adresse wählen',
    'TEXT_ADD_CARD_NO_ADDRESS_BOOK' => 'Sie haben noch keine Adressen gespeichert. Geben Sie unten eine neue Rechnungsadresse ein.',
    'TEXT_ADD_CARD_USE_NEW_ADDRESS' => 'Neue Rechnungsadresse angeben',
    'TEXT_ADD_CARD_NEW_STREET_ADDRESS' => 'Straße und Hausnummer',
    'TEXT_ADD_CARD_NEW_STREET_ADDRESS_2' => 'Adresszeile 2 (optional)',
    'TEXT_ADD_CARD_NEW_CITY' => 'Ort',
    'TEXT_ADD_CARD_NEW_STATE' => 'Bundesland',
    'TEXT_ADD_CARD_NEW_POSTCODE' => 'PLZ',
    'TEXT_ADD_CARD_NEW_COUNTRY' => 'Land',
    'TEXT_ADD_CARD_SUBMIT_BUTTON' => 'Karte speichern',
    'TEXT_ADD_CARD_CANCEL_BUTTON' => 'Abbrechen',
    'TEXT_ADD_CARD_SUCCESS' => 'Ihre Karte wurde erfolgreich gespeichert.',
    'TEXT_ADD_CARD_ERROR_GENERAL' => 'Wir konnten Ihre Karte nicht speichern. Bitte versuchen Sie es erneut oder wenden Sie sich an uns, wenn Sie Hilfe benötigen.',
    'TEXT_ADD_CARD_ERROR_CARDHOLDER' => 'Geben Sie den Namen des Karteninhabers genau so ein, wie er auf der Karte angegeben ist.',
    'TEXT_ADD_CARD_ERROR_CARD_NUMBER' => 'Geben Sie eine gültige Kartennummer an.',
    'TEXT_ADD_CARD_ERROR_EXPIRY' => 'Geben Sie ein gültiges Ablaufmonat und Ablaufjahr an.',
    'TEXT_ADD_CARD_ERROR_SECURITY_CODE' => 'Geben Sie einen gültigen Sicherheitscode an (3 oder 4 Zeichen).',
    'TEXT_ADD_CARD_ERROR_ADDRESS_SELECTION' => 'Wählen Sie eine Rechnungsadresse aus Ihrem Adressbuch aus oder geben Sie eine neue Adresse ein.',
    'TEXT_ADD_CARD_ERROR_ADDRESS_NEW' => 'Geben Sie eine vollständige Rechnungsadresse ein, einschließlich Straße, Ort, Postleitzahl und Land.',
    'TEXT_ADD_CARD_PROCESSING' => 'Verarbeitung läuft...',

    // Legacy PayFlow-style add-card form (jscript_main.php)
    'SAVED_CREDIT_CARD_ERROR_NAME' => 'Geben Sie den Namen auf der Karte ein (mindestens 2 Zeichen).',
    'SAVED_CREDIT_CARD_ERROR_TYPE' => 'Wählen Sie einen Kartentyp',
    'SAVED_CREDIT_CARD_ERROR_NUMBER' => 'Geben Sie eine gültige Karetnnummer an (15 oder 16 Zeichen).',
    'SAVED_CREDIT_CARD_ERROR_EXPIRY_MONTH' => 'Ablaufmonat auswählen.',
    'SAVED_CREDIT_CARD_ERROR_EXPIRY_YEAR' => 'Ablaufjahr auswählen.',
    'SAVED_CREDIT_CARD_ERROR_CVV' => 'Sicherheitscode eingeben (mindestens 3 Zeichen).',
];

return $define;
