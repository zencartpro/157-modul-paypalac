<?php
/**
 * PayPal Advanced Checkout for Zen Cart German 1.5.7k
 * Zen Cart German Specific (zencartpro adaptations) 
 * Zen Cart German Version - www.zen-cart-pro.at
 * @copyright Copyright 2026 Numinix (www.numinix.com)
 * @copyright Copyright 2026 PayPal Advanced Checkout contributors
 * @copyright Copyright 2003-2026 Zen Cart Development Team 
 * @license https://www.zen-cart-pro.at/license/3_0.txt GNU General Public License V3.0
 * @version $Id: paypalac_wallet_clear_cart.php 2026-12-20 15:05:14Z webchills $
 */

// Initialize Zen Cart environment
$ppacCatalogRoot = dirname(__DIR__, 4);

$current_page = $current_page_base = 'paypalac_wallet_ajax';

// Set header to return JSON
header('Content-Type: application/json');

// Cart mutation requires POST; the ajax front controller already requires XHR.
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    echo json_encode([
        'success' => false,
        'message' => 'POST required.'
    ]);
    return;
}

// Check that the cart exists and is an object
if (!isset($_SESSION['cart']) || !is_object($_SESSION['cart'])) {
    echo json_encode([
        'success' => false,
        'message' => 'Cart not found.'
    ]);
    return;
}

$requestData = paypalacGetAjaxRequestData();
if (($requestData['mode'] ?? '') === 'restore_saved_cart') {
    $restored = false;
    if (array_key_exists('paypalac_wallet_saved_cart', $_SESSION)) {
        $savedCart = $_SESSION['paypalac_wallet_saved_cart'];
        unset($_SESSION['paypalac_wallet_saved_cart']);

        if ($savedCart === null) {
            $_SESSION['cart']->reset(true);
            $_SESSION['cart']->calculate();
            $restored = true;
        } else {
            $contents = unserialize((string)$savedCart, ['allowed_classes' => false]);
            if (is_array($contents)) {
                $_SESSION['cart']->reset(true);
                $_SESSION['cart']->contents = $contents;
                $_SESSION['cart']->restore_contents();
                $_SESSION['cart']->calculate();
                $restored = true;
            }
        }
    }

    echo json_encode([
        'success' => true,
        'restored' => $restored,
    ]);
    return;
}

// Backup the current cart session to another session variable
// Using clone to ensure we create a copy rather than a reference
$_SESSION['cart_backup'] = clone $_SESSION['cart'];

// Reset the current cart
$_SESSION['cart']->reset(true);

// Return success response
echo json_encode([
    'success' => true,
    'message' => 'Cart has been cleared and backup saved.'
]);
return;