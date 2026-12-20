<?php
/**
 * PayPal Advanced Checkout for Zen Cart German 1.5.7k
 * Zen Cart German Specific (zencartpro adaptations) 
 * Zen Cart German Version - www.zen-cart-pro.at
 * @copyright Copyright 2026 Numinix (www.numinix.com)
 * @copyright Copyright 2026 PayPal Advanced Checkout contributors
 * @copyright Copyright 2003-2026 Zen Cart Development Team 
 * @license https://www.zen-cart-pro.at/license/3_0.txt GNU General Public License V3.0
 * @version $Id: account_saved_credit_cards.php 2026-12-20 15:05:14Z webchills $
 */
/**
 * Backwards compatibility language loader for the saved credit cards account page.
 *
 * Zen Cart v1.5.7k German automatically loads the lang.account_saved_credit_cards.php file. This
 * shim loads that file and defines the associated constants for earlier Zen Cart versions
 * without emitting duplicate-definition warnings on newer installations.
 *
 * Note: We don't use an early return based on NAVBAR_TITLE_1 because Zen Cart's
 * require_languages.php may only partially process language arrays, potentially
 * leaving some constants undefined even when others are defined.
 */

if (!function_exists('accountSavedCardsLanguageGetTemplateOverrideDirectory')) {
    function accountSavedCardsLanguageGetTemplateOverrideDirectory()
    {
        $templateDirectory = null;
        if (defined('DIR_WS_TEMPLATE')) {
            $templateDirectory = basename(rtrim((string)DIR_WS_TEMPLATE, '/'));
        } elseif (defined('TEMPLATE_DIR')) {
            $templateDirectory = basename((string)TEMPLATE_DIR);
        } elseif (!empty($_SESSION['tplDir'])) {
            $templateDirectory = basename((string)$_SESSION['tplDir']);
        }

        if ($templateDirectory === null || $templateDirectory === '' || $templateDirectory === '.' || $templateDirectory === '..') {
            return null;
        }

        return $templateDirectory;
    }
}

$languageDirectory = __DIR__ . '/';

$languageFiles = [];
$templateDirectory = accountSavedCardsLanguageGetTemplateOverrideDirectory();
if ($templateDirectory !== null) {
    $languageFiles[] = $languageDirectory . $templateDirectory . '/lang.account_saved_credit_cards.php';
}
$languageFiles[] = $languageDirectory . 'lang.account_saved_credit_cards.php';

foreach ($languageFiles as $languageFile) {
    if (!is_file($languageFile)) {
        continue;
    }

    $definitions = include $languageFile;
    if (is_array($definitions)) {
        foreach ($definitions as $constant => $value) {
            if (!defined($constant)) {
                define($constant, $value);
            }
        }
    }

    break;
}
