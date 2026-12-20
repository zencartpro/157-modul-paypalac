<?php
/**
 * PayPal Advanced Checkout for Zen Cart German 1.5.7k
 * Zen Cart German Specific (zencartpro adaptations) 
 * Zen Cart German Version - www.zen-cart-pro.at
 * @copyright Copyright 2026 Numinix (www.numinix.com)
 * @copyright Copyright 2026 PayPal Advanced Checkout contributors
 * @copyright Copyright 2003-2026 Zen Cart Development Team 
 * @license https://www.zen-cart-pro.at/license/3_0.txt GNU General Public License V3.0
 * @version $Id: lang.paypalac_paylater.php 2026-12-20 15:05:14Z webchills $
 */
$define = [
    'MODULE_PAYMENT_PAYPALAC_PAYLATER_TEXT_TITLE' => 'PayPal Pay Later',
    'MODULE_PAYMENT_PAYPALAC_PAYLATER_TEXT_TITLE_ADMIN' => 'PayPal Pay Later via PayPal Advanced Checkout',
    'MODULE_PAYMENT_PAYPALAC_PAYLATER_TEXT_DESCRIPTION' => 'Accept PayPal Pay Later payments (Pay in 4, Pay Monthly) using your existing PayPal Advanced Checkout credentials.',
    'MODULE_PAYMENT_PAYPALAC_PAYLATER_TEXT_SELECTION' => 'PayPal Pay Later',
    'MODULE_PAYMENT_PAYPALAC_PAYLATER_ERROR_PAYPAL_REQUIRED' => ' The PayPal Pay Later module requires the primary PayPal Advanced Checkout extension to be installed.',
    'MODULE_PAYMENT_PAYPALAC_PAYLATER_ERROR_PAYLOAD_MISSING' => 'We were unable to process your Pay Later payment. Please select Pay Later again to continue.',
    'MODULE_PAYMENT_PAYPALAC_PAYLATER_ERROR_PAYLOAD_INVALID' => 'The Pay Later details we received were invalid. Please try again.',
    'MODULE_PAYMENT_PAYPALAC_PAYLATER_ERROR_CONFIRM_FAILED' => 'We were unable to confirm your Pay Later payment with PayPal. Please select Pay Later again or choose a different payment method.',
    'MODULE_PAYMENT_PAYPALAC_PAYLATER_ERROR_PAYER_ACTION' => 'An additional action is required to complete your Pay Later payment. Please choose another payment method or contact us for assistance.',
    'MODULE_PAYMENT_PAYPALAC_PAYING_WITH_PAYLATER' => 'Paying with PayPal Pay Later',
    'MODULE_PAYMENT_PAYPALAC_PAYLATER_ERROR_INITIALIZE' => 'Pay Later is temporarily unavailable. Please try again or choose a different payment method.',
    'MODULE_PAYMENT_PAYPALAC_PAYLATER_ERROR_BELOW_MINIMUM' => 'Pay Later is available for orders of %s %s or more.',
    'MODULE_PAYMENT_PAYPALAC_PAYLATER_ERROR_ABOVE_MAXIMUM' => 'Pay Later is available for orders up to %s %s.',
];

return $define;
