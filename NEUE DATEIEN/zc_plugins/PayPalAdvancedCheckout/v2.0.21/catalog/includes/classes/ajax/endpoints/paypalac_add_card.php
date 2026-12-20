<?php
/**
 * PayPal Advanced Checkout for Zen Cart German 1.5.7k
 * Zen Cart German Specific (zencartpro adaptations) 
 * Zen Cart German Version - www.zen-cart-pro.at
 * @copyright Copyright 2026 Numinix (www.numinix.com)
 * @copyright Copyright 2026 PayPal Advanced Checkout contributors
 * @copyright Copyright 2003-2026 Zen Cart Development Team 
 * @license https://www.zen-cart-pro.at/license/3_0.txt GNU General Public License V3.0
 * @version $Id: paypalac_add_card.php 2026-12-20 15:05:14Z webchills $
 */
/**
 * AJAX endpoint for creating PayPal setup tokens for adding cards.
 */

$ppacCatalogRoot = dirname(__DIR__, 4);

use PayPalAdvancedCheckout\Api\PayPalAdvancedCheckoutApi;

header('Content-Type: application/json');

// Validate that user is logged in
if (empty($_SESSION['customer_id'])) {
    echo json_encode(['success' => false, 'message' => 'Not authenticated']);
    return;
}

// Validate that PayPal REST module is enabled
if (!defined('MODULE_PAYMENT_PAYPALAC_STATUS') || MODULE_PAYMENT_PAYPALAC_STATUS !== 'True') {
    echo json_encode(['success' => false, 'message' => 'Payment module not available']);
    return;
}

$requestBody = paypalacGetAjaxPayloadText();
$requestData = paypalacGetAjaxRequestData();

// Validate JSON input size and structure
if (strlen($requestBody) > 10240) { // 10KB max
    echo json_encode(['success' => false, 'message' => 'Request too large']);
    return;
}

if (json_last_error() !== JSON_ERROR_NONE) {
    echo json_encode(['success' => false, 'message' => 'Invalid JSON']);
    return;
}

$action = $requestData['action'] ?? '';

if ($action === 'create_setup_token') {
    require_once $ppacCatalogRoot . '/includes/modules/payment/paypal/ppacAutoload.php';
    require_once $ppacCatalogRoot . '/includes/modules/payment/paypalac.php';

    // Support either a direct billing_address object or an address_book_id reference
    if (!empty($requestData['address_book_id'])) {
        $addressBookId = (int)$requestData['address_book_id'];
        global $db;
        $addressRecord = $db->Execute(
            "SELECT ab.entry_street_address, ab.entry_suburb, ab.entry_city, " .
            "       ab.entry_postcode, ab.entry_state, ab.entry_country_id, ab.entry_zone_id, " .
            "       c.countries_iso_code_2, z.zone_code" .
            "   FROM " . TABLE_ADDRESS_BOOK . " ab" .
            "   LEFT JOIN " . TABLE_COUNTRIES . " c ON ab.entry_country_id = c.countries_id" .
            "   LEFT JOIN " . TABLE_ZONES . " z ON ab.entry_zone_id = z.zone_id" .
            "  WHERE ab.customers_id = " . (int)$_SESSION['customer_id'] .
            "    AND ab.address_book_id = " . (int)$addressBookId .
            "  LIMIT 1"
        );

        if (!is_object($addressRecord) || $addressRecord->EOF) {
            echo json_encode(['success' => false, 'message' => 'Address not found']);
            return;
        }

        $entry = $addressRecord->fields;
        $billingAddress = [
            'address_line_1' => trim((string)($entry['entry_street_address'] ?? '')),
            'admin_area_2'   => trim((string)($entry['entry_city'] ?? '')),
            'postal_code'    => trim((string)($entry['entry_postcode'] ?? '')),
            'country_code'   => strtoupper(trim((string)($entry['countries_iso_code_2'] ?? ''))),
        ];

        $stateCode = trim((string)($entry['zone_code'] ?? ''));
        if ($stateCode === '') {
            $stateCode = trim((string)($entry['entry_state'] ?? ''));
        }
        if ($stateCode !== '') {
            $billingAddress['admin_area_1'] = $stateCode;
        }

        $streetLine2 = trim((string)($entry['entry_suburb'] ?? ''));
        if ($streetLine2 !== '') {
            $billingAddress['address_line_2'] = $streetLine2;
        }

        $billingAddress = array_filter($billingAddress);
    } else {
        $billingAddress = $requestData['billing_address'] ?? [];
    }

    // Validate required address fields
    if (empty($billingAddress['address_line_1']) || 
        empty($billingAddress['admin_area_2']) || 
        empty($billingAddress['postal_code']) || 
        empty($billingAddress['country_code'])) {
        echo json_encode(['success' => false, 'message' => 'Invalid billing address']);
        return;
    }

    $api = new PayPalAdvancedCheckoutApi(MODULE_PAYMENT_PAYPALAC_SERVER);

    // Build the return/cancel URLs for 3DS verification
    $returnUrl = str_replace('&amp;', '&', zen_href_link('account_saved_credit_cards', 'add=1', 'SSL', true, true, true));
    $cancelUrl = $returnUrl;

    // Create setup token for card vaulting
    $paymentSource = [
        'card' => [
            'billing_address' => $billingAddress,
            'verification_method' => 'SCA_WHEN_REQUIRED',
            'experience_context' => [
                'return_url' => $returnUrl,
                'cancel_url' => $cancelUrl,
            ],
        ],
    ];
    
    $setupTokenResponse = $api->createSetupToken($paymentSource);
    
    if ($setupTokenResponse === false) {
        $errorInfo = $api->getErrorInfo();
        error_log('PayPal setup token creation error: ' . print_r($errorInfo, true));
        echo json_encode(['success' => false, 'message' => 'Failed to create setup token']);
    } else {
        // Return the setup token ID
        $setupTokenId = $setupTokenResponse['id'] ?? '';
        if ($setupTokenId !== '') {
            echo json_encode([
                'success' => true,
                'setup_token_id' => $setupTokenId,
            ]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Invalid setup token response']);
        }
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid action']);
}

