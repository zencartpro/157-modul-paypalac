<?php
/**
 * PayPal Advanced Checkout for Zen Cart German 1.5.7k
 * Zen Cart German Specific (zencartpro adaptations) 
 * Zen Cart German Version - www.zen-cart-pro.at
 * @copyright Copyright 2026 Numinix (www.numinix.com)
 * @copyright Copyright 2026 PayPal Advanced Checkout contributors
 * @copyright Copyright 2003-2026 Zen Cart Development Team 
 * @license https://www.zen-cart-pro.at/license/3_0.txt GNU General Public License V3.0
 * @version $Id: Messages.php 2026-12-20 17:15:14Z webchills $
 */
/**
 * A class that formats admin messageStack messages for use by the
 * admin_notifications method of the PayPal Advanced Checkout payment module. 
 */
namespace PayPalAdvancedCheckout\Admin\Formatters;

class Messages extends \messageStack
{
    // Signature must match parent messageStack::output()
    public function output($class = 'header'): string
    {
        $this->table_data_parameters = 'class="pprNotification"';
        return $this->tableBlock($this->errors);
    }
}

