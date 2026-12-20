<?php
/**
 * PayPal Advanced Checkout for Zen Cart German 1.5.7k
 * Zen Cart German Specific (zencartpro adaptations) 
 * Zen Cart German Version - www.zen-cart-pro.at
 * @copyright Copyright 2026 Numinix (www.numinix.com)
 * @copyright Copyright 2026 PayPal Advanced Checkout contributors
 * @copyright Copyright 2003-2026 Zen Cart Development Team 
 * @license https://www.zen-cart-pro.at/license/3_0.txt GNU General Public License V3.0
 * @version $Id: AdminPageRegistrar.php 2026-12-20 17:15:14Z webchills $
 */
/**
 * Shared registration data for PayPal Advanced Checkout admin pages.
 *
 * Zen Cart 1.5.7k German expects main_page to contain the name of a filename constant.
 * Keeping the registrations in one place prevents the payment-module upgrade
 * path and the Plugin Manager installer from creating divergent menu rows.
 * 
 */

namespace PayPalAdvancedCheckout\Common;

class AdminPageRegistrar
{
    /**
     * pageKey, languageKey, mainPageConstant, pageParams, menuKey, display, sortOrder
     *
     * @var array<int,array{0:string,1:string,2:string,3:string,4:string,5:string,6:int}>
     */
    private const PAGES = [
        ['paypalacSubscriptions', 'BOX_PAYPALAC_SUBSCRIPTIONS', 'FILENAME_PAYPALAC_SUBSCRIPTIONS', '', 'customers', 'Y', 90],
        ['paypalacSavedCardRecurring', 'BOX_PAYPALAC_SAVED_CARD_RECURRING', 'FILENAME_PAYPALAC_SAVED_CARD_RECURRING', '', 'customers', 'Y', 91],
        ['paypalacRebill', 'BOX_PAYPALAC_REBILL', 'FILENAME_PAYPALAC_REBILL', '', 'customers', 'Y', 92],
        ['paypalacOrphanCaptures', 'BOX_PAYPALAC_ORPHAN_CAPTURES', 'FILENAME_PAYPALAC_ORPHAN_CAPTURES', '', 'customers', 'Y', 93],
        ['paypalacSubscriptionsReport', 'BOX_PAYPALAC_SUBSCRIPTIONS_REPORT', 'FILENAME_PAYPALAC_SUBSCRIPTIONS_REPORT', '', 'reports', 'Y', 90],
        ['paypalacWebhookLogs', 'BOX_PAYPALAC_WEBHOOK_LOGS', 'FILENAME_PAYPALAC_WEBHOOK_LOGS', '', 'tools', 'Y', 90],
    ];

    public static function ensure(): void
    {
        if (!function_exists('zen_register_admin_page') || !function_exists('zen_page_key_exists') || !defined('TABLE_ADMIN_PAGES')) {
            return;
        }

        global $db;
        foreach (self::PAGES as $page) {
            if (!zen_page_key_exists($page[0])) {
                zen_register_admin_page($page[0], $page[1], $page[2], $page[3], $page[4], $page[5], $page[6]);
                continue;
            }

            // v2.0.19 and older incorrectly stored the page filename in
            // main_page. Repair the row in place so existing admin-profile
            // assignments for the same page key are preserved.
            $db->Execute(
                "UPDATE " . TABLE_ADMIN_PAGES . "
                    SET language_key = '" . zen_db_input($page[1]) . "',
                        main_page = '" . zen_db_input($page[2]) . "',
                        page_params = '" . zen_db_input($page[3]) . "',
                        menu_key = '" . zen_db_input($page[4]) . "',
                        display_on_menu = '" . zen_db_input($page[5]) . "',
                        sort_order = " . (int)$page[6] . "
                  WHERE page_key = '" . zen_db_input($page[0]) . "'
                  LIMIT 1"
            );
        }
    }

    /**
     * @return list<string>
     */
    public static function pageKeys(): array
    {
        return array_map(
            static function (array $page): string {
                return $page[0];
            },
            self::PAGES
        );
    }
}
