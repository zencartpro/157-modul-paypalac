<?php
/**
 * @copyright Copyright 2023-2026 PayPal Advanced Checkout contributors
 * @license https://www.zen-cart.com/license/2_0.txt GNU Public License V2.0
 */
/**
 * Saved-card setup-token ajax endpoint for PayPal Advanced Checkout.
 */
require_once __DIR__ . '/PaypalacAjaxEndpointRunner.php';

class zcPaypalacaddcard
{
    const ALLOWED_METHODS = ['process'];

    public function process()
    {
        return (new PaypalacAjaxEndpoint())->execute('paypalac_add_card.php');
    }
}
