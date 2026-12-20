<?php
/**
 * PayPal Advanced Checkout for Zen Cart German 1.5.7k
 * Zen Cart German Specific (zencartpro adaptations) 
 * Zen Cart German Version - www.zen-cart-pro.at
 * @copyright Copyright 2026 Numinix (www.numinix.com)
 * @copyright Copyright 2026 PayPal Advanced Checkout contributors
 * @copyright Copyright 2003-2026 Zen Cart Development Team 
 * @license https://www.zen-cart-pro.at/license/3_0.txt GNU General Public License V3.0
 * @version $Id: DoAuthorization.php 2026-12-20 15:05:14Z webchills $
 */
/**
 * A class that provides the actions needed to authorize a payment for an order placed with
 * the PayPal Advanced Checkout payment module. 
 */
namespace PayPalAdvancedCheckout\Admin;

use PayPalAdvancedCheckout\Admin\GetPayPalOrderTransactions;
use PayPalAdvancedCheckout\Api\PayPalAdvancedCheckoutApi;
use PayPalAdvancedCheckout\Zc2Pp\Amount;

class DoAuthorization extends AdminTransactionAction
{
    /**
     * Re-authorizes one of the order's authorizations for the amount the admin entered.
     * See https://developer.paypal.com/docs/api/payments/v2/#authorizations_reauthorize
     */
    public function __construct(int $oID, PayPalAdvancedCheckoutApi $ppr, string $module_name, string $module_version)
    {
        global $db, $messageStack;

        if (!$this->formIsForOrder($oID, 'doAuthOid', ['ppr-amount', 'auth_txn_id'])) {
            $messageStack->add_session(sprintf(MODULE_PAYMENT_PAYPALAC_REAUTH_PARAM_ERROR, 1), 'error');
            return;
        }
        $auth_txn_id = (string)$_POST['auth_txn_id'];

        $transactions = new GetPayPalOrderTransactions($module_name, $module_version, $oID, $ppr);
        $authorizations = $transactions->getDatabaseTxns('AUTHORIZE');
        if (empty($authorizations)) {
            $messageStack->add_session(sprintf(MODULE_PAYMENT_PAYPALAC_NO_RECORDS, 'AUTHORIZE', $oID), 'error');
            return;
        }
        $authorization = $this->findTxn($authorizations, $auth_txn_id);
        if ($authorization === null) {
            $messageStack->add_session(sprintf(MODULE_PAYMENT_PAYPALAC_REAUTH_PARAM_ERROR, 2), 'error');
            return;
        }

        $currency = $authorization['mc_currency'];
        $requested_amount = (new Amount($currency))->getValueFromString($_POST['ppr-amount']);
        $reauth = $ppr->reAuthorizePayment($auth_txn_id, $currency, $requested_amount);
        if ($reauth === false) {
            // PayPal refuses a re-authorization inside the original authorization's honor period.
            $too_soon = ($ppr->getErrorInfo()['details'][0]['issue'] ?? '') === 'REAUTHORIZATION_TOO_SOON';
            $messageStack->add_session($too_soon ? MODULE_PAYMENT_PAYPALAC_REAUTH_TOO_SOON : $this->apiFailureMessage(MODULE_PAYMENT_PAYPALAC_REAUTH_ERROR, $ppr), 'error');
            return;
        }

        $transactions->addDbTransaction('AUTHORIZE', $reauth);
        $transactions->updateMainTransaction($reauth);

        // -----
        // PayPal's reauthorize response doesn't name the authorization it renewed, so link
        // the new row to it here to keep the order's transaction chain intact.
        //
        $db->Execute(
            "UPDATE " . TABLE_PAYPAL .
            " SET parent_txn_id = '" . zen_db_input($auth_txn_id) . "'" .
            " WHERE txn_id = '" . zen_db_input((string)$reauth['id']) . "'" .
            " LIMIT 1"
        );

        // -----
        // The order's status stays as it is; the history entry is for the admin only
        // (not shown to the customer).
        //
        $authorized = "{$reauth['amount']['value']} {$reauth['amount']['currency_code']}";
        zen_update_orders_history($oID, "AUTHORIZATION ADDED. Trans ID: {$reauth['id']}\nAmount: $authorized");

        $messageStack->add_session(sprintf(MODULE_PAYMENT_PAYPALAC_REAUTH_COMPLETE, $authorized), 'success');
    }
}
