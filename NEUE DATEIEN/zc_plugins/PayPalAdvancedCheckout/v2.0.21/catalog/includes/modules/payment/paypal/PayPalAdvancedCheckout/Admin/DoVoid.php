<?php
/**
 * PayPal Advanced Checkout for Zen Cart German 1.5.7k
 * Zen Cart German Specific (zencartpro adaptations) 
 * Zen Cart German Version - www.zen-cart-pro.at
 * @copyright Copyright 2026 Numinix (www.numinix.com)
 * @copyright Copyright 2026 PayPal Advanced Checkout contributors
 * @copyright Copyright 2003-2026 Zen Cart Development Team 
 * @license https://www.zen-cart-pro.at/license/3_0.txt GNU General Public License V3.0
 * @version $Id: DoVoid.php 2026-12-20 17:15:14Z webchills $
 */
/**
 * A class that provides the actions needed to void an order placed with
 * the PayPal Advanced Checkout payment module. 
 */
namespace PayPalAdvancedCheckout\Admin;

use PayPalAdvancedCheckout\Admin\GetPayPalOrderTransactions;
use PayPalAdvancedCheckout\Api\PayPalAdvancedCheckoutApi;

class DoVoid extends AdminTransactionAction
{
    /**
     * Voids the order's original authorization.
     * See https://developer.paypal.com/docs/api/payments/v2/#authorizations_void
     */
    public function __construct(int $oID, PayPalAdvancedCheckoutApi $ppr, string $module_name, string $module_version)
    {
        global $db, $messageStack;

        if (!$this->formIsForOrder($oID, 'doVoidOid', ['ppr-void-id', 'ppr-void-note'])) {
            $messageStack->add_session(MODULE_PAYMENT_PAYPALAC_VOID_PARAM_ERROR, 'error');
            return;
        }
        $void_txn_id = (string)$_POST['ppr-void-id'];

        $transactions = new GetPayPalOrderTransactions($module_name, $module_version, $oID, $ppr);
        $authorizations = $transactions->getDatabaseTxns('AUTHORIZE');
        if (empty($authorizations)) {
            $messageStack->add_session(sprintf(MODULE_PAYMENT_PAYPALAC_NO_RECORDS, 'AUTHORIZE', $oID), 'error');
            return;
        }

        // -----
        // Only the authorization made when the order was placed (whose parent is the
        // order's CREATE record) can be voided; re-authorizations can't.
        //
        $order_record = $transactions->getDatabaseTxns('CREATE')[0] ?? [];
        $authorization = $this->findTxn($authorizations, $void_txn_id);
        if ($authorization === null || $authorization['parent_txn_id'] !== ($order_record['txn_id'] ?? null)) {
            $messageStack->add_session(MODULE_PAYMENT_PAYPALAC_VOID_BAD_AUTH_ID, 'error');
            return;
        }

        $voided = $ppr->voidPayment($void_txn_id);
        if ($voided === false) {
            $messageStack->add_session($this->apiFailureMessage(MODULE_PAYMENT_PAYPALAC_VOID_ERROR, $ppr), 'error');
            return;
        }

        // -----
        // PayPal answers a void with the voided authorization or with an empty 204 body,
        // which also means VOIDED.  The authorization's row takes the new status, and the
        // order's main record follows when PayPal sent the authorization back.
        //
        $void_status = strtoupper((string)($voided['status'] ?? 'VOIDED'));
        $db->Execute(
            "UPDATE " . TABLE_PAYPAL .
            " SET payment_status = '" . zen_db_input($void_status) . "', last_modified = now()" .
            " WHERE txn_id = '" . zen_db_input($void_txn_id) . "' AND order_id = " . (int)$oID .
            " LIMIT 1"
        );
        if (!empty($voided['id'])) {
            $transactions->updateMainTransaction($voided);
        }

        // A completed void moves the order to the configured "voided" status only when no
        // capture exists on the order; voiding the remainder of a partially captured order
        // leaves the order status unchanged so paid orders do not appear canceled.
        $has_capture = $db->Execute(
            "SELECT paypal_ipn_id FROM " . TABLE_PAYPAL .
            " WHERE order_id = " . (int)$oID . " AND txn_type = 'CAPTURE'" .
            " LIMIT 1"
        );
        $new_status = ($void_status === 'VOIDED' && $has_capture->EOF)
            ? $this->configuredStatus(MODULE_PAYMENT_PAYPALAC_VOIDED_STATUS_ID, 1)
            : -1;
        zen_update_orders_history($oID, "VOIDED. Trans ID: {$authorization['paypal_ipn_id']}\n" . strip_tags($_POST['ppr-void-note']), null, $new_status, 0);

        $messageStack->add_session(sprintf(MODULE_PAYMENT_PAYPALAC_VOID_COMPLETE, $oID), 'warning');
    }
}
