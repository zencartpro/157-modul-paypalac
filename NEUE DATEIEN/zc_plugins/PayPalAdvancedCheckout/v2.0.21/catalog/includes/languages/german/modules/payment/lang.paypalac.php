<?php
/**
 * PayPal Advanced Checkout for Zen Cart German 1.5.7k
 * Zen Cart German Specific (zencartpro adaptations) 
 * Zen Cart German Version - www.zen-cart-pro.at
 * @copyright Copyright 2026 Numinix (www.numinix.com)
 * @copyright Copyright 2026 PayPal Advanced Checkout contributors
 * @copyright Copyright 2003-2026 Zen Cart Development Team 
 * @license https://www.zen-cart-pro.at/license/3_0.txt GNU General Public License V3.0
 * @version $Id: lang.paypalac.php 2026-12-20 15:05:14Z webchills $
 */
$define = [
    'MODULE_PAYMENT_PAYPALAC_TEXT_TITLE' => 'PayPal',
    'MODULE_PAYMENT_PAYPALAC_SUBTITLE' => '(Entweder <b>PayPal Wallet</b> oder <b>Kreditkarte</b>)',
    'MODULE_PAYMENT_PAYPALAC_TEXT_TITLE_ADMIN' => 'PayPal Advanced Checkout',
    'MODULE_PAYMENT_PAYPALAC_TEXT_DESCRIPTION' => '<strong>PayPal Advanced Checkout</strong>',
    'MODULE_PAYMENT_PAYPALAC_TEXT_TYPE' => 'PayPal Advanced Checkout',

    // -----
    // Admin Integrated Sign-Up (ISU) messages
    //
    'MODULE_PAYMENT_PAYPALAC_TEXT_ADMIN_ISU_BUTTON' => 'PayPal Developer Dashboard aufrufen',
    'MODULE_PAYMENT_PAYPALAC_TEXT_ADMIN_ISU_HEADING' => 'PayPal Account Setup',
    'MODULE_PAYMENT_PAYPALAC_TEXT_ADMIN_ISU_INTRO' => '<p>Um Zahlungen über PayPal Advanced Checkout akzeptieren zu können, erstellen Sie bitte REST-API-Zugangsdaten in Ihrem PayPal-Geschäftskonto und geben Sie diese in die unten stehenden Konfigurationsfelder ein.</p><p>Die Zugangsdaten werden ausschließlich in der Administrationskonfiguration dieses Shops eingegeben; sie werden nicht an einen Onboarding-Dienst eines Drittanbieters übermittelt.</p>',
    'MODULE_PAYMENT_PAYPALAC_TEXT_ADMIN_ISU_MANUAL_FALLBACK' => '<p>PayPal Zugangsdaten erstellen:</ p><ol><li>Melden Sie sich bei Ihrem <a href="https://www.paypal.com/" target="_blank">PayPal-Konto</a> an</li><li>Navigieren Sie zu <strong>Apps &amp; Zugangsdaten</strong></li>.<li>Erstellen Sie REST-API-Zugangsdaten oder rufen Sie vorhandene ab.</li><li>Kopieren Sie die Client-ID und den Secret und fügen Sie diese dann in der Modulkonfiguration ein</li></ol>',
    'MODULE_PAYMENT_PAYPALAC_TEXT_ADMIN_ISU_SUCCESS_AUTO' => 'Die PayPal-Einrichtung wurde erfolgreich abgeschlossen! Ihre API-Zugangsdaten wurden automatisch konfiguriert. Das Modul ist nun bereit, Zahlungen entgegenzunehmen.',
    'MODULE_PAYMENT_PAYPALAC_TEXT_ADMIN_ISU_RETURN_MESSAGE' => 'Die PayPal-Einrichtung ist abgeschlossen. Bitte überprüfen Sie Ihr PayPal-Konto, um Ihre Client-ID und Ihren geheimen Schlüssel abzurufen und in der untenstehenden Konfiguration einzugeben.',
    'MODULE_PAYMENT_PAYPALAC_TEXT_ADMIN_ISU_CANCEL_MESSAGE' => 'Die PayPal-Einrichtung wurde abgebrochen. Sie können den Vorgang jederzeit neu starten, indem Sie auf die Schaltfläche „PayPal-Einrichtung abschließen“ klicken, oder Ihre Zugangsdaten manuell gemäß den obigen Anweisungen eingeben.',
    'MODULE_PAYMENT_PAYPALAC_TEXT_ADMIN_ISU_ERROR_MESSAGE' => 'Der PayPal-Einrichtungsvorgang konnte nicht gestartet werden. Bitte überprüfen Sie die URL Ihres Shops und versuchen Sie es erneut, oder geben Sie Ihre Zugangsdaten manuell gemäß den obigen Anweisungen ein.',

    // -----
    // Configuration-related errors displayed during the payment module's admin configuration.
    //
    'MODULE_PAYMENT_PAYPALAC_ERROR_NO_CURL' => 'CURL nicht installiert, Modul kann nicht verwendet werden.',
    'MODULE_PAYMENT_PAYPALAC_ERROR_CREDS_NEEDED' => 'Das Zahlungsmodul <var>paypalac</var> kann erst aktiviert werden, wenn Sie gültige Anmeldedaten für Ihre <b>%s</b>-Website angegeben haben.',
    'MODULE_PAYMENT_PAYPALAC_ERROR_INVALID_CREDS' => 'Die Anmeldedaten <b>%s</b> für das Zahlungsmodul <var>paypalac</var> sind ungültig.',
    'MODULE_PAYMENT_PAYPALAC_AUTO_DISABLED' => 'Das Zahlungsmodul wurde automatisch deaktiviert.',

    // -----
    // Storefront messages.
    //
    'MODULE_PAYMENT_PALPALR_PAYING_WITH_PAYPAL' => 'Zahlung via PayPal Wallet',     //- Used by the confirmation method, when paying via PayPal Advanced Checkout (paypal)
    'MODULE_PAYMENT_PAYPALAC_TEXT_NOTIFICATION_MISSING' => 'Wir können Ihre %s-Zahlung derzeit nicht bearbeiten. Bitte wenden Sie sich an uns, damit wir Ihnen weiterhelfen können.',  //- %s filled in with MODULE_PAYMENT_PAYPALAC_TEXT_TITLE
    'MODULE_PAYMENT_PAYPALAC_TEXT_GENERAL_ERROR' => 'Wir können Ihre %s-Zahlung derzeit nicht bearbeiten. Bitte wenden Sie sich an uns, damit wir Ihnen weiterhelfen können.',      //- %s filled in with MODULE_PAYMENT_PAYPALAC_TEXT_TITLE
    'MODULE_PAYMENT_PAYPALAC_TEXT_STATUS_MISMATCH' => 'Wir konnten Ihre Zahlungsanforderung nicht bearbeiten.',
    'MODULE_PAYMENT_PAYPALAC_TEXT_PLEASE_NOTE' => 'Hinweis:',
    'MODULE_PAYMENT_PAYPALAC_UNSUPPORTED_BILLING_COUNTRY' => 'Das Land Ihrer Rechnungsadresse wird von PayPal nicht unterstützt; Kreditkartenzahlungen sind daher nicht möglich.',
    'MODULE_PAYMENT_PAYPALAC_UNSUPPORTED_SHIPPING_COUNTRY' => 'Das Land Ihrer Lieferadresse wird von PayPal nicht unterstützt; diese Zahlungsmethode kann daher nicht verwendet werden.',
    // -----
    // Storefront text used to compose an 'after_process' customer-visible note in the
    // order's status-history.  Added for v1.0.5.
    //
    'MODULE_PAYMENT_PAYPALAC_PAYMENT_TRANSACTION_ID' => 'Zahlungs Transaktion ID: ',  //- Should end with a space
    'MODULE_PAYMENT_PAYPALAC_TRANSACTION_ID' => 'Transaktions ID: ',  //- Should end with a space
    'MODULE_PAYMENT_PAYPALAC_PAYPAL_ORDER_ID' => 'PayPal Bestell ID: ',  //- Should end with a space
    'MODULE_PAYMENT_PAYPALAC_TRANSACTION_TYPE' => 'Zahlungsart: PayPal Advanced Checkout (%s)',  //- %s filled in with either 'paypal' or 'card'
    'MODULE_PAYMENT_PAYPALAC_TRANSACTION_PAYMENT_STATUS' => 'Zahlung Status: ',  //- Should end with a space
    'MODULE_PAYMENT_PAYPALAC_TRANSACTION_AMOUNT' => 'Betrag: ',  //- Should end with a space
    // Added for v1.2.0:
    'MODULE_PAYMENT_PAYPALAC_BUYER_EMAIL' => 'Käufer Email: ',  //- Should end with a space
    'MODULE_PAYMENT_PAYPALAC_FUNDING_SOURCE' => 'Zahlungsquelle: ',  //- Should end with a space

    // -----
    // Used by the payment module's javascript_validation method.
    //
    'MODULE_PAYMENT_PAYPALAC_TEXT_JS_CC_OWNER' => '* Der Name des Karteninhabers muss mindestens ' . CC_OWNER_MIN_LENGTH . ' Zeichen haben.\n',
    'MODULE_PAYMENT_PAYPALAC_TEXT_JS_CC_NUMBER' => '* Die Kreditkartennummer muss mindestens ' . CC_NUMBER_MIN_LENGTH . ' Zeichen haben.\n',
    'MODULE_PAYMENT_PAYPALAC_TEXT_JS_CC_CVV' => '* Die 3 oder 4 stellige CVV Nummer auf der Rückseite der Karte muss eingegeben werden (bei American Express auf der Vorderseite).\n',

    // -----
    // Constants used when processing credit-cards
    //
    'MODULE_PAYMENT_PAYPALAC_CC_OWNER' => 'Name des Karteninhabers:',
    'MODULE_PAYMENT_PAYPALAC_CC_TYPE' => 'Kreditkartentyp:',
    'MODULE_PAYMENT_PAYPALAC_CC_NUMBER' => 'Kreditkartennummer:',
    
    'MODULE_PAYMENT_PAYPALAC_CC_EXPIRES' => 'Ablaufdatum der Kreditkarte:',
    'MODULE_PAYMENT_PAYPALAC_CC_CVV' => 'CVV-Nummer:',
    
    'MODULE_PAYMENT_PAYPALAC_SAVED_CARDS' => 'Gespeicherte Karten:',
    'MODULE_PAYMENT_PAYPALAC_SAVED_CARD_LABEL' => '%1$s, endend auf %2$s (gültig bis %3$s)',
    
    'MODULE_PAYMENT_PAYPALAC_SAVED_CARD_NEW' => 'Andere Karte verwenden',
    'MODULE_PAYMENT_PAYPALAC_SAVED_CARD_EXPIRY_UNKNOWN' => 'unbekannt',
    
    'MODULE_PAYMENT_PAYPALAC_SAVED_CARD_GENERIC' => 'Karte',
    'MODULE_PAYMENT_PAYPALAC_SAVE_CARD_PROMPT' => 'Diese Karte für zukünftige Bestellungen speichern?',
    
    'MODULE_PAYMENT_PAYPALAC_TEXT_SAVED_CARD_INVALID' => 'Die von Ihnen ausgewählte gespeicherte Karte ist nicht mehr verfügbar. Bitte wählen Sie eine andere Zahlungsmethode.',
    'MODULE_PAYMENT_PAYPALAC_TEXT_SAVED_CARD_NOT_FOUND' => 'Die ausgewählte Karte ist nicht mehr verfügbar. Bitte wählen Sie eine andere Karte aus oder geben Sie eine neue ein.',
    'MODULE_PAYMENT_PAYPALAC_TEXT_CVV_LENGTH' => 'Die <em>CVV-Nummer</em> Ihrer %1$s-Karte, die auf <var>%2$s</var> endet, muss %3$u Ziffern lang sein.', //- %1$s ist der Kartentyp, %2$s ist die letzte Ziffer, %3$u ist die Länge der CVV-Nummer
    
    'MODULE_PAYMENT_PAYPALAC_TEXT_BAD_CARD' => 'Wir entschuldigen uns für die Unannehmlichkeiten, aber der von Ihnen eingegebene Kreditkartentyp wird von uns nicht akzeptiert. Bitte verwenden Sie eine andere Kreditkarte.',

    'MODULE_PAYMENT_PAYPALAC_TEXT_CC_ERROR' => 'Beim Versuch, Ihre Kreditkarte zu verarbeiten, ist ein Fehler aufgetreten.',
    'MODULE_PAYMENT_PAYPALAC_TEXT_CARD_DECLINED' => 'Die Karte, die mit <var>%s</var> endet, wurde abgelehnt.', //- %s sind die letzten 4 Ziffern der Kartennummer.
    'MODULE_PAYMENT_PAYPALAC_TEXT_CARD_RISK_DECLINED' => 'Unser Zahlungsdienstleister konnte die Karte, die mit <var>%s</var> endet, nicht genehmigen. Ein erneuter Versuch mit dieser Karte ist derzeit nicht möglich. Bitte verwenden Sie eine andere Karte oder Zahlungsmethode oder kontaktieren Sie uns, um Ihre Bestellung abzuschließen.', //- Ablehnung aufgrund von PayPal-Risikokriterien (9500); %s sind die letzten 4 Ziffern der Kartennummer.
    'MODULE_PAYMENT_PAYPALAC_TEXT_DECLINED_REASON_UNKNOWN' => 'Wenn diese Meldung weiterhin angezeigt wird, kontaktieren Sie uns bitte und geben Sie den Grundcode \'%s\' an.', //- %s ist ['processor_response']['response_code']
    
    'MODULE_PAYMENT_PAYPALAC_TEXT_TRY_AGAIN' => 'Bitte versuchen Sie es erneut, wählen Sie eine alternative Zahlungsmethode oder kontaktieren Sie uns, um Unterstützung zu erhalten.',

    'MODULE_PAYMENT_PAYPALAC_CARD_PROCESSING' => 'Mit der Zahlung per Karte erklären Sie sich damit einverstanden, dass Ihre Daten von PayPal gemäß den unter PayPal.com verfügbaren %s verarbeitet werden.', //- %s wird mit einem Link ausgefüllt
    'MODULE_PAYMENT_PAYPALAC_PAYPAL_PRIVACY_STMT' => 'PayPal-Datenschutzerklärung',
    'MODULE_PAYMENT_PAYPALAC_PAYPAL_PRIVACY_LINK' => 'https://www.paypal.com/de/legalhub/privacy-full',

    // -----
    // Store owner/admin alert-email messages.
    //
    'MODULE_PAYMENT_PAYPALAC_ALERT_SUBJECT' => 'WARNUNG: PayPal Advanced Checkout (%s)', //- %s ist eine zusätzliche Fehlerbeschreibung, siehe unten
    
    'MODULE_PAYMENT_PAYPALAC_ALERT_SUBJECT_CONFIGURATION' => 'Konfiguration',
    'MODULE_PAYMENT_PAYPALAC_ALERT_SUBJECT_ORDER_ATTN' => 'Bestellung erfordert Aufmerksamkeit',
    
    'MODULE_PAYMENT_PAYPALAC_ALERT_SUBJECT_UNKNOWN_DENIAL' => 'Unbekannter Ablehnungsgrund',
    'MODULE_PAYMENT_PAYPALAC_ALERT_SUBJECT_LOST_STOLEN_CARD' => 'Verlorene/gestohlene/betrügerische Karte',
    
    'MODULE_PAYMENT_PAYPALAC_ALERT_SUBJECT_TOTAL_MISMATCH' => 'Berechnungsabweichung',
    'MODULE_PAYMENT_PAYPALAC_ALERT_SUBJECT_CONFIRMATION_ERROR' => 'Zahlungsart bestätigen',
    'MODULE_PAYMENT_PAYPALAC_ALERT_ORDER_CREATION' => 'Der Status der Bestellung Nr. %1$u wurde aufgrund eines PayPal-Antwortstatus von \'%2$s\' zwangsweise auf &quot;Ausstehend&quot; gesetzt.',
    'MODULE_PAYMENT_PAYPALAC_ALERT_MISSING_OBSERVER' => 'Der Observer des Zahlungsmoduls (auto.paypaladvcheckout.php) wurde nicht geladen; bitte überprüfen Sie Ihre Installation.',
    'MODULE_PAYMENT_PAYPALAC_ALERT_MISSING_ROOT_FILES' => 'Die erforderlichen PayPal Advanced Checkout-Dateien im Katalog-Stammverzeichnis konnten nicht geschrieben werden (%s). Überprüfen Sie die Verzeichnisberechtigungen für das Dokumentenstammverzeichnis des Shops.',
    
    'MODULE_PAYMENT_PAYPALAC_ALERT_MISSING_NOTIFICATIONS' => 'Die erforderlichen Benachrichtigungen in der Klasse \'order_total.php\' wurden nicht angewendet; das Zahlungsmodul kann keine Bestellungen aufgeben.',
    'MODULE_PAYMENT_PAYPALAC_ALERT_ORDER_CREATE' => 'Beim Erstellen oder Fortsetzen einer Bestellung im Checkout wurde ein Fehler von PayPal zurückgegeben. Aus Höflichkeit wurde Ihrem Kunden lediglich der Fehler-„Code“ angezeigt. Die Details des Fehlers finden Sie unten.' . "\n\n",
    'MODULE_PAYMENT_PAYPALAC_ALERT_TOTAL_MISMATCH' => 'Es wurde eine Diskrepanz zwischen dem Gesamtwert einer Bestellung und ihrer Aufschlüsselung festgestellt. Die Bestellung wird ohne Artikel und Kostenaufschlüsselung an PayPal übermittelt:',
    'MODULE_PAYMENT_PAYPALAC_ALERT_CONFIRMATION_ERROR' => 'Beim Versuch, die Zahlungsauswahl eines Kunden aus dessen PayPal-Guthaben zu bestätigen, wurde eine nicht verarbeitbare Rückmeldung von PayPal empfangen.',
    'MODULE_PAYMENT_PAYPALAC_ALERT_EXTERNAL_TXNS' => 'Überprüfen Sie den Status der Bestellung Nr. %u. PayPal-Transaktionen wurden außerhalb der Verarbeitung durch das Zahlungsmodul hinzugefügt.',

    // -----
    // Alert messages for unknown "DECLINED" reasons and lost/stolen/fraudulent cards.
    // -----

    // -----
    // %1$s: ['processor_response']['response_code']
    // %2$s: $_SESSION['customer_first_name']
    // %3$s: $_SESSION['customer_last_name']
    // $4%u: $_SESSION['customer_id']
    //
   'MODULE_PAYMENT_PAYPALAC_ALERT_UNKNOWN_DENIAL' =>
        'PayPal hat einen unbekannten Antwortcode (%1$s) für eine abgelehnte Kreditkartenzahlung zurückgegeben.' . "\n\n" .
        'Die Zahlung wurde von %2$s %3$s (Kunden-ID %4$u) versucht. Die formatierten Kartendaten lauten wie folgt:' . "\n\n",

    // -----
    // %1$s: One of the two language constants that follow.
    // %2$s: $_SESSION['customers_ip_address']
    // %3$s: $_SESSION['customer_first_name']
    // %4$s: $_SESSION['customer_last_name']
    // $5%u: $_SESSION['customer_id']
    //
    
    'MODULE_PAYMENT_PAYPALAC_ALERT_LOST_STOLEN_CARD' =>
        'PayPal hat eine Kreditkartenzahlung mit einer %1$s-Karte von der IP-Adresse %2$s abgelehnt.' . "\n\n" .
        'Dies ist eine Antwort des PayPal-Zahlungsabwicklers (keine Betrugserkennung durch das Modul). Die Zahlung wurde von %3$s %4$s (Kunden-ID %5$u) versucht. Es folgen die formatierten Kartendaten:' . "\n\n",
    'MODULE_PAYMENT_PAYPALAC_CARD_LOST' => 'verloren oder gestohlen',
    'MODULE_PAYMENT_PAYPALAC_CARD_FRAUDULENT' => 'möglicherweise betrügerisch',

    // -----
    // For these messages, %1$s is the card-type and %2$s is the last-4 of the card-number.
    //
    'MODULE_PAYMENT_PAYPALAC_TEXT_CC_EXPIRED' => 'Die %1$s-Karte, die mit <var>%2$s</var> endet, ist abgelaufen.',
    'MODULE_PAYMENT_PAYPALAC_TEXT_INSUFFICIENT_FUNDS' => 'Auf der %1$s-Karte, die mit <var>%2$s</var> endet, ist kein ausreichendes Guthaben vorhanden.',
    'MODULE_PAYMENT_PAYPALAC_TEXT_CVV_FAILED' => 'Die von Ihnen für die %1$s-Karte, die mit <var>%2$s</var> endet, eingegebene „CVV-Nummer“ ist nicht korrekt.',
    // -----
    // $1$s ... MODULE_PAYMENT_PAYPALAC_TEXT_TITLE
    // $2%s ... The error-code returned by PayPal.
    //
    'MODULE_PAYMENT_PAYPALAC_TEXT_CREATE_ORDER_ISSUE' => 'Wir können Ihre Zahlung in Höhe von %1$s derzeit nicht bearbeiten. Bitte wenden Sie sich an uns, um Unterstützung zu erhalten, und geben Sie dabei diesen Code an: <b>%2$s</b>.',

    // -----
    // Buttons on checkout_payment page; see https://www.paypal.com/bm/webapps/mpp/logo-center for additional information.
    //
    'MODULE_PAYMENT_PAYPALAC_BUTTON_ALTTEXT' => 'Click here to pay with your PayPal Wallet',
    'MODULE_PAYMENT_PAYPALAC_BUTTON_COLOR' => 'YELLOW',   //- One of WHITE, YELLOW, GREY or BLUE; defaults to YELLOW.
    'MODULE_PAYMENT_PAYPALAC_BUTTON_IMG_YELLOW' => 'https://www.paypalobjects.com/digitalassets/c/website/marketing/apac/C2/logos-buttons/optimize/44_Yellow_PayPal_Pill_Button.png',
    'MODULE_PAYMENT_PAYPALAC_BUTTON_IMG_GREY' => 'https://www.paypalobjects.com/digitalassets/c/website/marketing/apac/C2/logos-buttons/optimize/44_Grey_PayPal_Pill_Button.png',
    'MODULE_PAYMENT_PAYPALAC_BUTTON_IMG_BLUE' => 'https://www.paypalobjects.com/digitalassets/c/website/marketing/apac/C2/logos-buttons/optimize/44_Blue_PayPal_Pill_Button.png',
    'MODULE_PAYMENT_PAYPALAC_BUTTON_IMG_WHITE' => 'https://www.paypalobjects.com/webstatic/mktg/Logo/pp-logo-150px.png',

    'MODULE_PAYMENT_PAYPALAC_CHOOSE_PAYPAL' => 'PayPal Wallet:',
    'MODULE_PAYMENT_PALPALR_CHOOSE_CARD' => 'Kreditkarte:',
    'MODULE_PAYMENT_PAYPALAC_LOGO_SVG' => "data:image/svg+xml;base64,PHN2ZyB3aWR0aD0iMTAxcHgiIGhlaWdodD0iMzIiIHZpZXdCb3g9IjAgMCAxMDEgMzIiIHByZXNlcnZlQXNwZWN0UmF0aW89InhNaW5ZTWluIG1lZXQiIHhtbG5zPSJodHRwOiYjeDJGOyYjeDJGO3d3dy53My5vcmcmI3gyRjsyMDAwJiN4MkY7c3ZnIj48cGF0aCBmaWxsPSIjMDAzMDg3IiBkPSJNIDEyLjIzNyAyLjggTCA0LjQzNyAyLjggQyAzLjkzNyAyLjggMy40MzcgMy4yIDMuMzM3IDMuNyBMIDAuMjM3IDIzLjcgQyAwLjEzNyAyNC4xIDAuNDM3IDI0LjQgMC44MzcgMjQuNCBMIDQuNTM3IDI0LjQgQyA1LjAzNyAyNC40IDUuNTM3IDI0IDUuNjM3IDIzLjUgTCA2LjQzNyAxOC4xIEMgNi41MzcgMTcuNiA2LjkzNyAxNy4yIDcuNTM3IDE3LjIgTCAxMC4wMzcgMTcuMiBDIDE1LjEzNyAxNy4yIDE4LjEzNyAxNC43IDE4LjkzNyA5LjggQyAxOS4yMzcgNy43IDE4LjkzNyA2IDE3LjkzNyA0LjggQyAxNi44MzcgMy41IDE0LjgzNyAyLjggMTIuMjM3IDIuOCBaIE0gMTMuMTM3IDEwLjEgQyAxMi43MzcgMTIuOSAxMC41MzcgMTIuOSA4LjUzNyAxMi45IEwgNy4zMzcgMTIuOSBMIDguMTM3IDcuNyBDIDguMTM3IDcuNCA4LjQzNyA3LjIgOC43MzcgNy4yIEwgOS4yMzcgNy4yIEMgMTAuNjM3IDcuMiAxMS45MzcgNy4yIDEyLjYzNyA4IEMgMTMuMTM3IDguNCAxMy4zMzcgOS4xIDEzLjEzNyAxMC4xIFoiPjwvcGF0aD48cGF0aCBmaWxsPSIjMDAzMDg3IiBkPSJNIDM1LjQzNyAxMCBMIDMxLjczNyAxMCBDIDMxLjQzNyAxMCAzMS4xMzcgMTAuMiAzMS4xMzcgMTAuNSBMIDMwLjkzNyAxMS41IEwgMzAuNjM3IDExLjEgQyAyOS44MzcgOS45IDI4LjAzNyA5LjUgMjYuMjM3IDkuNSBDIDIyLjEzNyA5LjUgMTguNjM3IDEyLjYgMTcuOTM3IDE3IEMgMTcuNTM3IDE5LjIgMTguMDM3IDIxLjMgMTkuMzM3IDIyLjcgQyAyMC40MzcgMjQgMjIuMTM3IDI0LjYgMjQuMDM3IDI0LjYgQyAyNy4zMzcgMjQuNiAyOS4yMzcgMjIuNSAyOS4yMzcgMjIuNSBMIDI5LjAzNyAyMy41IEMgMjguOTM3IDIzLjkgMjkuMjM3IDI0LjMgMjkuNjM3IDI0LjMgTCAzMy4wMzcgMjQuMyBDIDMzLjUzNyAyNC4zIDM0LjAzNyAyMy45IDM0LjEzNyAyMy40IEwgMzYuMTM3IDEwLjYgQyAzNi4yMzcgMTAuNCAzNS44MzcgMTAgMzUuNDM3IDEwIFogTSAzMC4zMzcgMTcuMiBDIDI5LjkzNyAxOS4zIDI4LjMzNyAyMC44IDI2LjEzNyAyMC44IEMgMjUuMDM3IDIwLjggMjQuMjM3IDIwLjUgMjMuNjM3IDE5LjggQyAyMy4wMzcgMTkuMSAyMi44MzcgMTguMiAyMy4wMzcgMTcuMiBDIDIzLjMzNyAxNS4xIDI1LjEzNyAxMy42IDI3LjIzNyAxMy42IEMgMjguMzM3IDEzLjYgMjkuMTM3IDE0IDI5LjczNyAxNC42IEMgMzAuMjM3IDE1LjMgMzAuNDM3IDE2LjIgMzAuMzM3IDE3LjIgWiI+PC9wYXRoPjxwYXRoIGZpbGw9IiMwMDMwODciIGQ9Ik0gNTUuMzM3IDEwIEwgNTEuNjM3IDEwIEMgNTEuMjM3IDEwIDUwLjkzNyAxMC4yIDUwLjczNyAxMC41IEwgNDUuNTM3IDE4LjEgTCA0My4zMzcgMTAuOCBDIDQzLjIzNyAxMC4zIDQyLjczNyAxMCA0Mi4zMzcgMTAgTCAzOC42MzcgMTAgQyAzOC4yMzcgMTAgMzcuODM3IDEwLjQgMzguMDM3IDEwLjkgTCA0Mi4xMzcgMjMgTCAzOC4yMzcgMjguNCBDIDM3LjkzNyAyOC44IDM4LjIzNyAyOS40IDM4LjczNyAyOS40IEwgNDIuNDM3IDI5LjQgQyA0Mi44MzcgMjkuNCA0My4xMzcgMjkuMiA0My4zMzcgMjguOSBMIDU1LjgzNyAxMC45IEMgNTYuMTM3IDEwLjYgNTUuODM3IDEwIDU1LjMzNyAxMCBaIj48L3BhdGg+PHBhdGggZmlsbD0iIzAwOWNkZSIgZD0iTSA2Ny43MzcgMi44IEwgNTkuOTM3IDIuOCBDIDU5LjQzNyAyLjggNTguOTM3IDMuMiA1OC44MzcgMy43IEwgNTUuNzM3IDIzLjYgQyA1NS42MzcgMjQgNTUuOTM3IDI0LjMgNTYuMzM3IDI0LjMgTCA2MC4zMzcgMjQuMyBDIDYwLjczNyAyNC4zIDYxLjAzNyAyNCA2MS4wMzcgMjMuNyBMIDYxLjkzNyAxOCBDIDYyLjAzNyAxNy41IDYyLjQzNyAxNy4xIDYzLjAzNyAxNy4xIEwgNjUuNTM3IDE3LjEgQyA3MC42MzcgMTcuMSA3My42MzcgMTQuNiA3NC40MzcgOS43IEMgNzQuNzM3IDcuNiA3NC40MzcgNS45IDczLjQzNyA0LjcgQyA3Mi4yMzcgMy41IDcwLjMzNyAyLjggNjcuNzM3IDIuOCBaIE0gNjguNjM3IDEwLjEgQyA2OC4yMzcgMTIuOSA2Ni4wMzcgMTIuOSA2NC4wMzcgMTIuOSBMIDYyLjgzNyAxMi45IEwgNjMuNjM3IDcuNyBDIDYzLjYzNyA3LjQgNjMuOTM3IDcuMiA2NC4yMzcgNy4yIEwgNjQuNzM3IDcuMiBDIDY2LjEzNyA3LjIgNjcuNDM3IDcuMiA2OC4xMzcgOCBDIDY4LjYzNyA4LjQgNjguNzM3IDkuMSA2OC42MzcgMTAuMSBaIj48L3BhdGg+PHBhdGggZmlsbD0iIzAwOWNkZSIgZD0iTSA5MC45MzcgMTAgTCA4Ny4yMzcgMTAgQyA4Ni45MzcgMTAgODYuNjM3IDEwLjIgODYuNjM3IDEwLjUgTCA4Ni40MzcgMTEuNSBMIDg2LjEzNyAxMS4xIEMgODUuMzM3IDkuOSA4My41MzcgOS41IDgxLjczNyA5LjUgQyA3Ny42MzcgOS41IDc0LjEzNyAxMi42IDczLjQzNyAxNyBDIDczLjAzNyAxOS4yIDczLjUzNyAyMS4zIDc0LjgzNyAyMi43IEMgNzUuOTM3IDI0IDc3LjYzNyAyNC42IDc5LjUzNyAyNC42IEMgODIuODM3IDI0LjYgODQuNzM3IDIyLjUgODQuNzM3IDIyLjUgTCA4NC41MzcgMjMuNSBDIDg0LjQzNyAyMy45IDg0LjczNyAyNC4zIDg1LjEzNyAyNC4zIEwgODguNTM3IDI0LjMgQyA4OS4wMzcgMjQuMyA4OS41MzcgMjMuOSA4OS42MzcgMjMuNCBMIDkxLjYzNyAxMC42IEMgOTEuNjM3IDEwLjQgOTEuMzM3IDEwIDkwLjkzNyAxMCBaIE0gODUuNzM3IDE3LjIgQyA4NS4zMzcgMTkuMyA4My43MzcgMjAuOCA4MS41MzcgMjAuOCBDIDgwLjQzNyAyMC44IDc5LjYzNyAyMC41IDc5LjAzNyAxOS44IEMgNzguNDM3IDE5LjEgNzguMjM3IDE4LjIgNzguNDM3IDE3LjIgQyA3OC43MzcgMTUuMSA4MC41MzcgMTMuNiA4Mi42MzcgMTMuNiBDIDgzLjczNyAxMy42IDg0LjUzNyAxNCA4NS4xMzcgMTQuNiBDIDg1LjczNyAxNS4zIDg1LjkzNyAxNi4yIDg1LjczNyAxNy4yIFoiPjwvcGF0aD48cGF0aCBmaWxsPSIjMDA5Y2RlIiBkPSJNIDk1LjMzNyAzLjMgTCA5Mi4xMzcgMjMuNiBDIDkyLjAzNyAyNCA5Mi4zMzcgMjQuMyA5Mi43MzcgMjQuMyBMIDk1LjkzNyAyNC4zIEMgOTYuNDM3IDI0LjMgOTYuOTM3IDIzLjkgOTcuMDM3IDIzLjQgTCAxMDAuMjM3IDMuNSBDIDEwMC4zMzcgMy4xIDEwMC4wMzcgMi44IDk5LjYzNyAyLjggTCA5Ni4wMzcgMi44IEMgOTUuNjM3IDIuOCA5NS40MzcgMyA5NS4zMzcgMy4zIFoiPjwvcGF0aD48L3N2Zz4",

    // -----
    // Admin messages, from an order's display, viewing the PayPal transaction history.
    //
    'MODULE_PAYMENT_PAYPALAC_TEXT_GETDETAILS_ERROR' => 'Beim Abrufen der PayPal-Transaktionsdetails ist ein Problem aufgetreten.',
    
    'MODULE_PAYMENT_PAYPALAC_NO_RECORDS' => 'In der Datenbank wurden keine \'%1$s\'-Datensätze für die Bestellung Nr. %2$u gefunden.',
    'MODULE_PAYMENT_PAYPALAC_EXTERNAL_ADDITION' => 'PayPal-Transaktionen wurden außerhalb der Verarbeitung durch das Zahlungsmodul hinzugefügt. Bitte überprüfen Sie, ob der Status der Bestellung korrekt ist!',

    // -----
    // Used during the admin's display of the payment transactions on an
    // order's detailed view.
    //
    'MODULE_PAYMENT_PAYPALAC_NO_RECORDS_FOUND' => 'Für diese Bestellung sind keine PayPal-Transaktionen in der Datenbank gespeichert.',
    
    'MODULE_PAYMENT_PAYPALAC_TXN_TABLE_CAPTION' => 'PayPal-Transaktionen',
    'MODULE_PAYMENT_PAYPALAC_PAYMENTS_TABLE_CAPTION' => 'Abgeschlossene Zahlungen',
    'MODULE_PAYMENT_PAYPALAC_PAYMENTS_TABLE_NOTE' => 'Hinweis: Gebühren für Rückerstattungen werden von PayPal zurückerstattet!',
    'MODULE_PAYMENT_PAYPALAC_PAYMENTS_NONE' => 'Derzeit keine abgewickelten Zahlungen.',
    'MODULE_PAYMENT_PAYPALAC_PAYMENTS_TOTAL' => 'Abgewickelte Summen:',
    
    'MODULE_PAYMENT_PAYPALAC_NAME_EMAIL_ID' => 'Name des Zahlers / E-Mail / Zahler-ID',
    'MODULE_PAYMENT_PAYPALAC_PAYER_ID' => 'Zahler-ID:',
    'MODULE_PAYMENT_PAYPALAC_PAYER_STATUS' => 'Zahlerstatus:',
    
    'MODULE_PAYMENT_PAYPALAC_PAYMENT_TYPE' => 'Zahlungsart:',
    'MODULE_PAYMENT_PAYPALAC_PAYMENT_STATUS' => 'Zahlungsstatus:',
    'MODULE_PAYMENT_PAYPALAC_PENDING_REASON' => 'Grund für die Ausstehung:',
    
    'MODULE_PAYMENT_PAYPALAC_INVOICE' => 'Rechnung:',
    'MODULE_PAYMENT_PAYPALAC_PAYMENT_DATE' => 'Zahlungsdatum:',
    'MODULE_PAYMENT_PAYPALAC_GROSS_AMOUNT' => 'Bruttobetrag:',
    
    'MODULE_PAYMENT_PAYPALAC_PAYMENT_FEE' => 'Zahlungsgebühr:',
    'MODULE_PAYMENT_PAYPALAC_SETTLE_AMOUNT' => 'Beglichener Betrag:',
    'MODULE_PAYMENT_PAYPALAC_EXCHANGE_RATE' => 'Wechselkurs:',
    
    'MODULE_PAYMENT_PAYPALAC_TXN_TYPE' => 'Transaktionsart:',
    'MODULE_PAYMENT_PAYPALAC_TXN_ID' => 'Transaktions-ID:',
    
    'MODULE_PAYMENT_PAYPALAC_TXN_PARENT_TXN_ID' => 'Übergeordnete Transaktions-ID / Transaktions-ID:',
    'MODULE_PAYMENT_PAYPALAC_TXN_PAYPAL_ORDER_ID' => 'PayPal-Bestell-ID:',
    
    'MODULE_PAYMENT_PAYPALAC_TXN_PAYMENT_ID' => 'Zahlungs-Transaktions-ID:',
    'MODULE_PAYMENT_PAYPALAC_ACTION' => 'Aktion',
    'MODULE_PAYMENT_PAYPALAC_ACTION_DETAILS' => 'Details',
    
    'MODULE_PAYMENT_PAYPALAC_ACTION_REAUTH' => 'Erneut autorisieren',
    'MODULE_PAYMENT_PAYPALAC_ACTION_VOID' => 'Stornieren',
    'MODULE_PAYMENT_PAYPALAC_ACTION_CAPTURE' => 'Verbuchen',
    
    'MODULE_PAYMENT_PAYPALAC_ACTION_REFUND' => 'Rückerstattung',
    'MODULE_PAYMENT_PAYPALAC_TXN_STATUS' => 'Transaktionsstatus',
    
    'MODULE_PAYMENT_PAYPALAC_CONFIRM' => 'Bestätigen',
    'MODULE_PAYMENT_PAYPALAC_DAYSTOSETTLE' => 'Tage bis zur Abrechnung:',
    
    'MODULE_PAYMENT_PAYPALAC_AMOUNT' => 'Betrag:',
    'MODULE_PAYMENT_PAYPALAC_CUSTOMER_NOTE' => 'Kundenvermerk:',
    'MODULE_PAYMENT_PAYPALAC_DATE_CREATED' => 'Erstellungsdatum:',
    
    'MODULE_PAYMENT_PAYPALAC_AMOUNT_RANGE' => 'Geben Sie einen Betrag zwischen %1$s 1,00 und %1$s %2$s ein.',
    'MODULE_PAYMENT_PAYPALAC_NOTES' => 'Anmerkungen:',

    // -----
    // Constants used in the "Details" modal.
    //
    
    'MODULE_PAYMENT_PAYPALAC_DETAILS_TITLE' => 'PayPal-Transaktionsdetails (%s)', //- %s ist eine der beiden folgenden Zeichenfolgen
    'MODULE_PAYMENT_PAYPALAC_DETAILS_TYPE_PAYPAL' => 'PayPal-Guthaben',
    
    'MODULE_PAYMENT_PAYPALAC_DETAILS_TYPE_CARD' => 'Kreditkarte',
    'MODULE_PAYMENT_PAYPALAC_BUYER_INFO' => 'Käuferangaben',
    'MODULE_PAYMENT_PAYPALAC_PAYER_NAME' => 'Name des Zahlers:',
    
    'MODULE_PAYMENT_PAYPALAC_PAYER_EMAIL' => 'E-Mail-Adresse des Zahlers:',
    'MODULE_PAYMENT_PAYPALAC_BUSINESS_NAME' => 'Firmenname:',
    'MODULE_PAYMENT_PAYPALAC_ADDRESS_NAME' => 'Name des Empfängers:',
    
    'MODULE_PAYMENT_PAYPALAC_ADDRESS_STREET' => 'Straße:',
    'MODULE_PAYMENT_PAYPALAC_ADDRESS_CITY' => 'Ort:',
    'MODULE_PAYMENT_PAYPALAC_ADDRESS_STATE' => 'Bundesland:',
    
    'MODULE_PAYMENT_PAYPALAC_ADDRESS_ZIP' => 'Postleitzahl:',
    'MODULE_PAYMENT_PAYPALAC_ADDRESS_COUNTRY' => 'Land:',
    
    'MODULE_PAYMENT_PAYPALAC_SELLER_INFO' => 'Angaben zum Verkäufer',
    'MODULE_PAYMENT_PAYPALAC_CART_ITEMS' => 'Artikel im Warenkorb:',
    
    'MODULE_PAYMENT_PAYPALAC_MERCHANT_NAME' => 'Name des Verkäufers:',
    'MODULE_PAYMENT_PAYPALAC_MERCHANT_EMAIL' => 'E-Mail-Adresse des Verkäufers:',
    'MODULE_PAYMENT_PAYPALAC_MERCHANT_ID' => 'Händler-ID:',
    
    'MODULE_PAYMENT_PAYPALAC_SELLER_PROTECTION' => 'Verkäuferschutz:',
    'MODULE_PAYMENT_PAYPALAC_PROCESSOR_RESPONSE' => 'Antwort des Zahlungsdienstleisters:',
    
    'MODULE_PAYMENT_PAYPALAC_AVS_CODE' => 'AVS-Code (%s)',
    'MODULE_PAYMENT_PAYPALAC_RESPONSE_CODE' => 'Antwortcode (%s)',
    
    'MODULE_PAYMENT_PAYPALAC_CVV_CODE' => 'CVV-Code (%s)',
    'MODULE_PAYMENT_PAYPALAC_AUTH_RESULT' => 'Authentifizierungsergebnis:',
    
    'MODULE_PAYMENT_PAYPALAC_LIABILITY' => 'Haftungsübertragung (%s)',
    'MODULE_PAYMENT_PAYPALAC_AUTH_STATUS' => 'Authentifizierungsstatus (%s)',
    
    'MODULE_PAYMENT_PAYPALAC_ENROLL_STATUS' => 'Registrierungsstatus (%s)',
    'MODULE_PAYMENT_PAYPALAC_AMOUNT_MISMATCH' => 'Abweichung beim Bestellbetrag: %s', //- %s ist der Basisbetrag der Bestellberechnung bzw. der Währungscode
    
    'MODULE_PAYMENT_PAYPALAC_CALCULATED_AMOUNT' => 'Berechneter Betrag:',
    'MODULE_PAYMENT_PAYPALAC_INVOICE_NUMBER' => 'Rechnungsnummer:',

    // -----
    // Constants used in the "Refunds" modal.
    //
    'MODULE_PAYMENT_PAYPALAC_REFUND_TITLE' => 'Zahlung zurückerstatten',
    'MODULE_PAYMENT_PAYPALAC_REFUND_INSTRUCTIONS' => 'Sie können eine erfasste Zahlung ganz oder teilweise zurückerstatten.',
    
    'MODULE_PAYMENT_PAYPALAC_REFUND_NOTE1' => 'Bei einer <em>vollständigen</em> Rückerstattung wird der verbleibende, noch nicht erstattete Restbetrag der erfassten Zahlung zurückerstattet.',
    'MODULE_PAYMENT_PAYPALAC_REFUND_NOTE2' => 'Bei einer <em>teilweisen</em> Rückerstattung wird ein Teil der erfassten Zahlung zurückerstattet.',
    'MODULE_PAYMENT_PAYPALAC_REFUND_NOTE3' => 'Sie können mehrere <em>Teilrückerstattungen</em> vornehmen, bis zur Höhe des verbleibenden, noch nicht erstatteten Betrags.',
    
    'MODULE_PAYMENT_PAYPALAC_REFUND_CAPTURE_ID' => 'Transaktions-ID der Erfassung:',
    'MODULE_PAYMENT_PAYPALAC_REMAINING_TO_REFUND' => 'Noch zu erstattender Restbetrag:',
    
    'MODULE_PAYMENT_PAYPALAC_REFUND_AMOUNT' => 'Zu erstattender Betrag:',
    'MODULE_PAYMENT_PAYPALAC_REFUND_FULL' => 'Vollständige Rückerstattung?',
    
    'MODULE_PAYMENT_PAYPALAC_REFUND_DEFAULT_MESSAGE' => 'Vom Shop-Administrator erstattet.',

    'MODULE_PAYMENT_PAYPALAC_REFUND_PARAM_ERROR' => 'Beim Versuch, eine Zahlung für diese Bestellung zu erstatten, wurden ungültige Parameter angegeben (CP %u); bitte versuchen Sie es erneut.',
    
    'MODULE_PAYMENT_PAYPALAC_REFUND_ERROR' => 'Bei der Rückerstattung der Transaktion ist ein Problem aufgetreten.',

    'MODULE_PAYMENT_PAYPALAC_REFUND_COMPLETE' => 'Eine Rückerstattung in Höhe von %s wurde abgeschlossen.',

    // -----
    // Constants used in the "Re-Authorize" modal.
    //
    'MODULE_PAYMENT_PAYPALAC_REAUTH_TITLE' => 'Bestellung erneut autorisieren',
    'MODULE_PAYMENT_PAYPALAC_REAUTH_INSTRUCTIONS' => 'Um sicherzustellen, dass noch ausreichend Guthaben vorhanden ist, können Sie eine Zahlung nach Ablauf der anfänglichen dreitägigen Autorisierungsfrist erneut autorisieren.',
    'MODULE_PAYMENT_PAYPALAC_REAUTH_NOTE1' => 'Innerhalb der 29-tägigen Autorisierungsfrist können Sie nach Ablauf der dreitägigen Gültigkeitsfrist der zuvor erteilten Autorisierung mehrere erneute Autorisierungen vornehmen.',
    
    'MODULE_PAYMENT_PAYPALAC_REAUTH_NOTE2' => 'Sind seit dem Datum der ursprünglichen Autorisierung 30 Tage vergangen, müssen Sie eine autorisierte Zahlung erstellen, anstatt die ursprüngliche Zahlung erneut zu autorisieren.',
    'MODULE_PAYMENT_PAYPALAC_REAUTH_NOTE3' => 'Eine erneut autorisierte Zahlung hat selbst eine neue Gültigkeitsfrist von drei Tagen.',
    'MODULE_PAYMENT_PAYPALAC_REAUTH_NOTE4' => 'Sie können eine autorisierte Zahlung <em>einmal</em> auf bis zu 115 %% des ursprünglich autorisierten Betrags (%s) erneut autorisieren, wobei die Erhöhung 75 EUR nicht überschreiten darf.',
    
    'MODULE_PAYMENT_PAYPALAC_REAUTH_ORIGINAL' => 'Ursprünglicher Betrag:',
    'MODULE_PAYMENT_PAYPALAC_REAUTH_NEW_AMOUNT' => 'Autorisierter Betrag:',
    
    'MODULE_PAYMENT_PAYPALAC_REAUTH_DAYS_FROM_LAST' => 'Tage seit der letzten Autorisierung:',
    'MODULE_PAYMENT_PAYPALAC_REAUTH_NOT_POSSIBLE' => 'Die Bestellung kann nicht erneut autorisiert werden, da eine Zahlungsfrist aktiv ist.',
    
    'MODULE_PAYMENT_PAYPALAC_REAUTH_PARAM_ERROR' => 'Beim Versuch, diese Bestellung erneut zu autorisieren, wurden ungültige Parameter angegeben (CP %u); bitte versuchen Sie es erneut.',
    'MODULE_PAYMENT_PAYPALAC_REAUTH_ERROR' => 'Bei der Autorisierung der Transaktion ist ein Problem aufgetreten.',
    
    'MODULE_PAYMENT_PAYPALAC_REAUTH_TOO_SOON' => 'Eine erneute Autorisierung ist ab dem 4. bis zum 29. Tag nach dem Datum der ursprünglichen Autorisierung nur einmal zulässig.',

    'MODULE_PAYMENT_PAYPALAC_REAUTH_COMPLETE' => 'Eine erneute Autorisierung in Höhe von %s wurde abgeschlossen.',

    // -----
    // Constants used in the "Capture" modal.
    //
    'MODULE_PAYMENT_PAYPALAC_CAPTURE_TITLE' => 'Autorisierung einziehen',
    'MODULE_PAYMENT_PAYPALAC_CAPTURE_INSTRUCTIONS' => 'Um den ausstehenden Betrag für diese Bestellung ganz oder teilweise einzuziehen, geben Sie unten den &quot; Betrag“ unten ein, geben Sie an, ob dies die <b>letzte</b> Abbuchung für die Bestellung ist, und klicken Sie auf die Schaltfläche „Abbuchung“.',
    'MODULE_PAYMENT_PAYPALAC_CAPTURE_FINAL_TEXT' => 'Letzte Abbuchung?',
    
    'MODULE_PAYMENT_PAYPALAC_CAPTURE_REMAINING' => 'Restbetrag einziehen?',
    'MODULE_PAYMENT_PAYPALAC_CAPTURED_SO_FAR' => 'Bisher eingezogen:',
    
    'MODULE_PAYMENT_PAYPALAC_REMAINING_TO_CAPTURE' => 'Noch zu verbuchen:',
    'MODULE_PAYMENT_PAYPALAC_CAPTURE_DEFAULT_MESSAGE' => 'Vielen Dank für Ihre Bestellung.',
    'MODULE_PAYMENT_PAYPALAC_CAPTURE_PARAM_ERROR' => 'Beim Versuch, den Betrag für diese Bestellung zu erfassen, wurden ungültige Parameter angegeben (CP %u); bitte versuchen Sie es erneut.',
    
    'MODULE_PAYMENT_PAYPALAC_CAPTURE_ERROR' => 'Beim Einziehen der Transaktion ist ein Problem aufgetreten.',
    'MODULE_PAYMENT_PAYPALAC_CAPTURE_AMOUNT' => 'Der eingezogene Betrag muss größer als null sein, es sei denn, Sie ziehen den Restbetrag ein.',
    
    'MODULE_PAYMENT_PAYPALAC_CAPTURE_NO_REMAINING' => 'Alle autorisierten Beträge für diese Bestellung wurden erfolgreich abgebucht.',
    'MODULE_PAYMENT_PAYPALAC_CAPTURE_COMPLETE' => 'Die Zahlung für Bestellung Nr. %u wurde abgebucht.',
    
    'MODULE_PAYMENT_PAYPALAC_PARTIAL_CAPTURE' => 'Teilweise abgebucht.',
    'MODULE_PAYMENT_PAYPALAC_FINAL_CAPTURE' => 'Endgültige Abbuchung.',

    // -----
    // Constants used in the "Void" modal.
    //
    'MODULE_PAYMENT_PAYPALAC_VOID_TITLE' => 'Autorisierung stornieren',
    'MODULE_PAYMENT_PAYPALAC_VOID_INSTRUCTIONS' => 'Um diese Transaktion zu stornieren, geben Sie die „Autorisierungs-ID“ in das untenstehende Eingabefeld ein bzw. kopieren Sie sie dorthin und klicken Sie auf die Schaltfläche „Stornieren“.',
    
    'MODULE_PAYMENT_PAYPALAC_VOID_AUTH_ID' => 'Autorisierungs-ID:',
    'MODULE_PAYMENT_PAYPALAC_VOID_DEFAULT_MESSAGE' => 'Transaktion storniert.',
    'MODULE_PAYMENT_PAYPALAC_VOID_PARAM_ERROR' => 'Beim Versuch, eine Autorisierung für diese Bestellung zu stornieren, wurden ungültige Parameter angegeben; bitte versuchen Sie es erneut.',
    
    'MODULE_PAYMENT_PAYPALAC_VOID_BAD_AUTH_ID' => 'Es kann nur die <em>primäre</em> Autorisierung einer Bestellung storniert werden; bitte versuchen Sie es erneut.',
    'MODULE_PAYMENT_PAYPALAC_VOID_ERROR' => 'Beim Stornieren der Transaktion ist ein Problem aufgetreten.',
    
    'MODULE_PAYMENT_PAYPALAC_VOID_MEMO' => 'Transaktion von %1$s storniert.',
    'MODULE_PAYMENT_PAYPALAC_VOID_INVALID_TXN_ID' => 'Die von Ihnen eingegebene Transaktions-ID (%1$s) wurde nicht gefunden; bitte versuchen Sie es erneut.',
    'MODULE_PAYMENT_PAYPALAC_VOID_COMPLETE' => 'Die Zahlungsautorisierung für die Bestellung Nr. %u wurde storniert.',
];

if (IS_ADMIN_FLAG === true) {
    $define['MODULE_PAYMENT_PAYPALAC_TEXT_ADMIN_ISU_RETURN_MESSAGE'] = 'PayPal Zugangsdaten Setup abgeschlossen. Geben Sie Client ID und Secret in die Kongigurationsfelder unten ein.';
    $define['MODULE_PAYMENT_PAYPALAC_TEXT_ADMIN_ISU_CANCEL_MESSAGE'] = 'Die Einrichtung der PayPal-Anmeldedaten wurde nicht abgeschlossen. Sie können das PayPal-Entwickler-Dashboard erneut öffnen oder die Anmeldedaten manuell eingeben, sobald Sie dazu bereit sind.';
    $define['MODULE_PAYMENT_PAYPALAC_TEXT_ADMIN_ISU_ERROR_MESSAGE'] = 'PayPal Zugangsdaten Einrichtung konnte nicht geöffnet werden. Geben Sie Ihre Zugangsdaten manuell ein so wie oben beschrieben.';
    $define['MODULE_PAYMENT_PAYPALAC_TEXT_ADMIN_UPGRADE_AVAILABLE'] = '<br><br><p><strong>Update verfügbar:</strong> Version %2$s ist verfügbar. Sie verwenden derzeit Version %1$s.</p><p><a class="paypalac-upgrade-button" href="%3$s">Update auf %2$s</a><br><br>Falls Ihnen als derzeit verwendete Version 0.0.0 angezeigt wird, ignorieren Sie diesen Updatehinweis und clicken Sie oben auf Modul installieren.</p>';

    $define['MODULE_PAYMENT_PAYPALAC_TEXT_ADMIN_DESCRIPTION'] =
        '<b>PayPal Advanced Checkout für Zen Cart 1.5.7k deutsch</b>, v%s<br><br>
        <p>Dies ist das Grundmodul von PayPal Advanced Checkout.<br>Es wird für alle weiter unten aufgeführten PayPal Advanced Zahlungsmodule benötigt.<br>Detaillierte Konfigurationsanleitung auf <a href="https://paypaladvancedcheckout.zen-cart-pro.at" rel="noopener noreferrer" target="_blank">paypaladvancedcheckout.zen-cart-pro.at</a></p>';
}


return $define;
