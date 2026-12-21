<?php
/**
 * PayPal Advanced Checkout for Zen Cart German 1.5.7k
 * Zen Cart German Specific (zencartpro adaptations) 
 * Zen Cart German Version - www.zen-cart-pro.at
 * @copyright Copyright 2026 Numinix (www.numinix.com)
 * @copyright Copyright 2026 PayPal Advanced Checkout contributors
 * @copyright Copyright 2003-2026 Zen Cart Development Team 
 * @license https://www.zen-cart-pro.at/license/3_0.txt GNU General Public License V3.0
 * @version $Id: lang.account_paypal_subscriptions.php 2026-12-21 09:05:14Z webchills $
 */
/**
 * Language definitions for the PayPal subscription management page.
 */

$define = [
    'NAVBAR_TITLE_1' => 'Mein Konto',
    'NAVBAR_TITLE_2' => 'Abonnements',

    'HEADING_TITLE' => 'Abonnements verwalten',

    'TEXT_SUBSCRIPTIONS_DISABLED' => 'Abonnements sind derzeit nicht verfügbar. Bitte kontaktieren Sie uns, wenn Sie Hilfe bei der Abrechnung benötigen.',
    'TEXT_SUBSCRIPTIONS_INTRO' => 'Auf dieser Seite können Sie Ihre aktiven Abonnements einsehen, gespeicherte Zahlungsmethoden aktualisieren und die Abrechnung pausieren oder kündigen.',
    'TEXT_NO_SUBSCRIPTIONS' => 'Sie haben noch keine Abonnements. Neue Abonnements werden hier nach dem Bezahlvorgang angezeigt.',    'TEXT_SUBSCRIPTION_STATUS_PENDING' => 'Einrichtung ausstehend',
    'TEXT_SUBSCRIPTION_STATUS_AWAITING_VAULT' => 'Wartet auf gespeicherte Karte',
    'TEXT_SUBSCRIPTION_STATUS_SCHEDULED' => 'Geplant',    'TEXT_SUBSCRIPTION_STATUS_ACTIVE' => 'Aktiv',
    'TEXT_SUBSCRIPTION_STATUS_PAUSED' => 'Pausiert',
    'TEXT_SUBSCRIPTION_STATUS_CANCELLED' => 'Gekündigt',    'TEXT_SUBSCRIPTION_STATUS_COMPLETE' => 'Abgeschlossen',
    'TEXT_SUBSCRIPTION_STATUS_FAILED' => 'Fehlgeschlagen',
    'TEXT_SUBSCRIPTION_STATUS_UNKNOWN' => 'Unbekannt',    'TEXT_SUBSCRIPTION_PERIOD_DAY' => 'Tag',
    'TEXT_SUBSCRIPTION_PERIOD_DAY_PLURAL' => 'Tage',
    'TEXT_SUBSCRIPTION_PERIOD_WEEK' => 'Woche',    'TEXT_SUBSCRIPTION_PERIOD_WEEK_PLURAL' => 'Wochen',
    'TEXT_SUBSCRIPTION_PERIOD_MONTH' => 'Monat',    'TEXT_SUBSCRIPTION_PERIOD_MONTH_PLURAL' => 'Monate',
    'TEXT_SUBSCRIPTION_PERIOD_YEAR' => 'Jahr',    'TEXT_SUBSCRIPTION_PERIOD_YEAR_PLURAL' => 'Jahre',
    'TEXT_SUBSCRIPTION_PERIOD_SEMI_MONTH' => 'Halbmonat',
    'TEXT_SUBSCRIPTION_PERIOD_SEMI_MONTH_PLURAL' => 'Halbmonate',    'TEXT_SUBSCRIPTION_INTERVAL_TEMPLATE' => '%1$d %2$s',
    'TEXT_SUBSCRIPTION_SCHEDULE_TEMPLATE' => 'Alle %s',
    'TEXT_SUBSCRIPTION_TOTAL_CYCLES_INFINITE' => 'Verlängert sich bis zur Kündigung',    'TEXT_SUBSCRIPTION_TOTAL_CYCLES_SINGLE' => 'Endet nach 1 Zahlung',
    'TEXT_SUBSCRIPTION_TOTAL_CYCLES_PLURAL' => 'Endet nach %d Zahlungen',    'TEXT_SUBSCRIPTION_TRIAL_TEMPLATE' => '%1$s für %2$d Zahlung(en)',
    'TEXT_SUBSCRIPTION_DATETIME_FORMAT' => 'M j, Y g:i a',    'TEXT_SUBSCRIPTION_VAULT_STATUS_ACTIVE' => 'Aktiv',
    'TEXT_SUBSCRIPTION_VAULT_STATUS_INACTIVE' => 'Inaktiv',
    'TEXT_SUBSCRIPTION_VAULT_STATUS_CANCELLED' => 'Gekündigt',    'TEXT_SUBSCRIPTION_VAULT_STATUS_EXPIRED' => 'Abgelaufen',
    'TEXT_SUBSCRIPTION_VAULT_STATUS_SUSPENDED' => 'Ausgesetzt',
    'TEXT_SUBSCRIPTION_VAULT_STATUS_PENDING' => 'Ausstehend',    'TEXT_SUBSCRIPTION_VAULT_STATUS_UNKNOWN' => 'Status unbekannt',

    'TEXT_SUBSCRIPTION_PAYMENT_METHOD_NONE_SELECTED' => 'Noch keine Zahlungsmethode hinterlegt.',    'TEXT_SUBSCRIPTION_PAYMENT_METHOD_UNKNOWN' => 'Gespeicherte Zahlungsmethode',
    'TEXT_SUBSCRIPTION_CARD_ENDING_IN' => 'Endet auf %s',
    'TEXT_SUBSCRIPTION_CARD_EXPIRY' => 'Läuft am %s ab',    'TEXT_SUBSCRIPTION_API_GENERIC_ERROR' => 'Wir konnten keine Verbindung zu PayPal herstellen. Bitte versuche es erneut oder wende dich an uns, um Hilfe zu erhalten.',

    'TEXT_SUBSCRIPTION_NOT_FOUND' => 'Das ausgewählte Abonnement konnte nicht gefunden werden.',
    'TEXT_SUBSCRIPTION_PAYMENT_METHOD_ERROR' => 'Die Zahlungsmethode konnte nicht aktualisiert werden. Bitte wählen Sie eine gespeicherte Karte aus und versuchen Sie es erneut.',
    'TEXT_SUBSCRIPTION_PAYMENT_METHOD_UPDATED' => 'Die Zahlungsmethode für das Abonnement wurde aktualisiert.',
    'TEXT_SUBSCRIPTION_PAYMENT_METHOD_UNLINKED' => 'Das Abonnement ist nicht mehr mit einer gespeicherten Zahlungsmethode verknüpft.',    'TEXT_SUBSCRIPTION_CANCEL_NOTE' => 'Vom Kunden über den Shop gekündigt.',
    'TEXT_SUBSCRIPTION_CANCEL_ERROR' => 'Das Abonnement konnte nicht gekündigt werden: %s',
    'TEXT_SUBSCRIPTION_CANCEL_SUCCESS' => 'Das Abonnement wurde gekündigt.',    'TEXT_SUBSCRIPTION_SUSPEND_NOTE' => 'Vom Kunden über den Shop pausiert.',
    'TEXT_SUBSCRIPTION_SUSPEND_ERROR' => 'Das Abonnement konnte nicht pausiert werden: %s',
    'TEXT_SUBSCRIPTION_SUSPEND_SUCCESS' => 'Das Abonnement wurde pausiert.',    'TEXT_SUBSCRIPTION_RESUME_NOTE' => 'Vom Kunden über den Shop reaktiviert.',
    'TEXT_SUBSCRIPTION_RESUME_ERROR' => 'Das Abonnement konnte nicht reaktiviert werden: %s',
    'TEXT_SUBSCRIPTION_RESUME_SUCCESS' => 'Das Abonnement wurde reaktiviert.',    'TEXT_SUBSCRIPTION_NO_REMOTE_ID' => 'Dieses Abonnement ist noch nicht mit einer PayPal-Vereinbarung verknüpft.',    'TEXT_SUBSCRIPTION_REFRESH_ERROR' => 'Die Abonnementdetails konnten nicht aktualisiert werden: %s',
    'TEXT_SUBSCRIPTION_REFRESH_SUCCESS' => 'Die Abonnementdetails wurden aktualisiert.',

    'TEXT_SUBSCRIPTION_REMOTE_CYCLE_DEFAULT' => 'Abrechnung',    'TEXT_SUBSCRIPTION_REMOTE_CYCLE_SUMMARY' => '%1$s-Zyklus – %2$d von %3$d abgeschlossen',
    'TEXT_SUBSCRIPTION_REMOTE_CYCLE_SUMMARY_OPEN' => '%1$s-Zyklus – %2$d abgeschlossen',    'TEXT_SUBSCRIPTION_PLAN_ID' => 'PayPal-Tarif: %s',
    'TEXT_SUBSCRIPTION_AMOUNT_LABEL' => 'Abrechnungsbetrag',
    'TEXT_SUBSCRIPTION_SCHEDULE_LABEL' => 'Abrechnungsplan',    'TEXT_SUBSCRIPTION_TOTAL_CYCLES_LABEL' => 'Gesamtzahl der Abrechnungszyklen',
    'TEXT_SUBSCRIPTION_TRIAL_LABEL' => 'Testphase',
    'TEXT_SUBSCRIPTION_CREATED_LABEL' => 'Erstellt',    'TEXT_SUBSCRIPTION_UPDATED_LABEL' => 'Zuletzt aktualisiert',
    'TEXT_SUBSCRIPTION_ORDER_LABEL' => 'Bestellnummer',
    'TEXT_SUBSCRIPTION_ORDER_VALUE' => '#%d',    'TEXT_SUBSCRIPTION_PAYMENT_METHOD_HEADING' => 'Zahlungsmethode',
    'TEXT_SUBSCRIPTION_PAYMENT_METHOD_SELECT' => 'Gespeicherte Karte auswählen',    'TEXT_SUBSCRIPTION_PAYMENT_METHOD_UPDATE_BUTTON' => 'Zahlungsmethode aktualisieren',
    'TEXT_SUBSCRIPTION_PAYMENT_METHOD_NO_OPTIONS' => 'Sie haben noch keine Karten gespeichert.',    'TEXT_SUBSCRIPTION_PAYMENT_METHOD_MANAGE_LINK' => 'Gespeicherte Karten verwalten',

    'TEXT_SUBSCRIPTION_REMOTE_SECTION_HEADING' => 'PayPal-Abonnement',
    'TEXT_SUBSCRIPTION_REMOTE_ID' => 'Abonnement-ID',    'TEXT_SUBSCRIPTION_REMOTE_STATUS' => 'PayPal-Status',
    'TEXT_SUBSCRIPTION_REMOTE_NEXT_BILLING' => 'Nächstes Abrechnungsdatum',
    'TEXT_SUBSCRIPTION_REMOTE_LAST_PAYMENT' => 'Datum der letzten Zahlung',    'TEXT_SUBSCRIPTION_REMOTE_LAST_PAYMENT_AMOUNT' => 'Letzter Zahlungsbetrag',
    'TEXT_SUBSCRIPTION_REMOTE_CYCLE_SUMMARY_HEADING' => 'Zyklusfortschritt',    'TEXT_SUBSCRIPTION_ACTIONS_HEADING' => 'Aktionen',
    'TEXT_SUBSCRIPTION_ACTION_PAUSE' => 'Abrechnung pausieren',    'TEXT_SUBSCRIPTION_ACTION_CANCEL' => 'Abonnement kündigen',
    'TEXT_SUBSCRIPTION_ACTION_RESUME' => 'Abrechnung fortsetzen',
    'TEXT_SUBSCRIPTION_ACTION_REFRESH' => 'Status aktualisieren',    'TEXT_SUBSCRIPTION_CONFIRM_SUSPEND' => 'Dieses Abonnement pausieren?',
    'TEXT_SUBSCRIPTION_CONFIRM_CANCEL' => 'Dieses Abonnement kündigen? Diese Aktion kann nicht rückgängig gemacht werden.',
    'TEXT_SUBSCRIPTION_CONFIRM_RESUME' => 'Dieses Abonnement fortsetzen?',
];

return $define;
