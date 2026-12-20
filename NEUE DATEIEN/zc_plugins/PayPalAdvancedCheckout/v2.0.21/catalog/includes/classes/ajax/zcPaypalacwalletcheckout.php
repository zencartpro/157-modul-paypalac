<?php
/**
 * @copyright Copyright 2023-2026 PayPal Advanced Checkout contributors
 * @license https://www.zen-cart.com/license/2_0.txt GNU Public License V2.0
 */
/**
 * Wallet checkout ajax endpoint for PayPal Advanced Checkout.
 */
require_once __DIR__ . '/PaypalacAjaxEndpointRunner.php';

class zcPaypalacwalletcheckout
{
    const ALLOWED_METHODS = ['process'];

    public function process()
    {
        return (new PaypalacAjaxEndpoint())->execute('paypalac_wallet_checkout.php');
    }
}
