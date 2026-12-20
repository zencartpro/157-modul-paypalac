<?php
/**
 * @copyright Copyright 2023-2026 PayPal Advanced Checkout contributors
 * @license https://www.zen-cart.com/license/2_0.txt GNU Public License V2.0
 */
// tpl_paypalac_product_info.php
$GLOBALS['paypalacProductWalletTemplateRendered'] = true;
// Dynamically fetch store's ISO country code
$country_query = "SELECT countries_iso_code_2 FROM " . TABLE_COUNTRIES . " WHERE countries_id = " . (int)STORE_COUNTRY;
$country_result = $db->Execute($country_query);
$storeCountryCode = $country_result->fields['countries_iso_code_2'] ?? 'DE';  // Fallback to 'DE' if not found

$currencyCode = $_SESSION['currency'] ?? DEFAULT_CURRENCY;
$storeName = STORE_NAME;
$initialTotal = number_format($currencies->value(zen_get_products_base_price((int)$_GET['products_id'])), 2, '.', '');

// Load Google Pay template if enabled for product page
if (
    defined('MODULE_PAYMENT_PAYPALAC_GOOGLEPAY_STATUS') &&
    MODULE_PAYMENT_PAYPALAC_GOOGLEPAY_STATUS === 'True' &&
    defined('MODULE_PAYMENT_PAYPALAC_GOOGLEPAY_PRODUCT_PAGE') &&
    MODULE_PAYMENT_PAYPALAC_GOOGLEPAY_PRODUCT_PAGE === 'True'
) {
    $templateFile = 'tpl_modules_paypalac_product_googlepay.php';
    $template_path = rtrim($template->get_template_dir($templateFile, DIR_WS_TEMPLATE, $current_page_base, 'templates'), '/\\') . '/' . $templateFile;
    if (file_exists($template_path)) {
        include($template_path);
    }
}

// Load Apple Pay template if enabled for product page
if (
    defined('MODULE_PAYMENT_PAYPALAC_APPLEPAY_STATUS') &&
    MODULE_PAYMENT_PAYPALAC_APPLEPAY_STATUS === 'True' &&
    defined('MODULE_PAYMENT_PAYPALAC_APPLEPAY_PRODUCT_PAGE') &&
    MODULE_PAYMENT_PAYPALAC_APPLEPAY_PRODUCT_PAGE === 'True'
) {
    $templateFile = 'tpl_modules_paypalac_product_applepay.php';
    $template_path = rtrim($template->get_template_dir($templateFile, DIR_WS_TEMPLATE, $current_page_base, 'templates'), '/\\') . '/' . $templateFile;
    if (file_exists($template_path)) {
        include($template_path);
    }
}

?>
