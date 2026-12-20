<?php
/**
 * @copyright Copyright 2023-2026 PayPal Advanced Checkout contributors
 * @license https://www.zen-cart.com/license/2_0.txt GNU Public License V2.0
 */
/**
 * Account navigation used by the plugin's encapsulated account pages when the
 * active template does not provide its own menu.
 */
$accountMenuLinks = [
    [
        'page' => FILENAME_ACCOUNT,
        'text' => defined('MY_ACCOUNT_OVERVIEW') ? MY_ACCOUNT_OVERVIEW : 'Overview',
    ],
    [
        'page' => FILENAME_ACCOUNT_HISTORY,
        'text' => defined('MY_ACCOUNT_ORDER_HISTORY') ? MY_ACCOUNT_ORDER_HISTORY : 'Order History',
    ],
    [
        'page' => FILENAME_ACCOUNT_EDIT,
        'text' => defined('MY_ACCOUNT_INFORMATION') ? MY_ACCOUNT_INFORMATION : 'Account Details',
    ],
    [
        'page' => FILENAME_ADDRESS_BOOK,
        'text' => defined('MY_ACCOUNT_ADDRESS_BOOK') ? MY_ACCOUNT_ADDRESS_BOOK : 'Address Book',
    ],
];

$accountMenuLinks[] = [
    'page' => 'account_saved_credit_cards',
    'text' => 'Saved Cards',
];
$accountMenuLinks[] = [
    'page' => 'account_paypal_subscriptions',
    'text' => 'PayPal Subscriptions',
];
if (defined('FILENAME_ACCOUNT_NEWSLETTERS') && defined('ACCOUNT_NEWSLETTER_STATUS') && (int)ACCOUNT_NEWSLETTER_STATUS > 0) {
    $accountMenuLinks[] = [
        'page' => FILENAME_ACCOUNT_NEWSLETTERS,
        'text' => defined('EMAIL_NOTIFICATIONS_NEWSLETTERS') ? EMAIL_NOTIFICATIONS_NEWSLETTERS : 'Newsletters',
    ];
}
$accountMenuLinks[] = [
    'page' => FILENAME_ACCOUNT_PASSWORD,
    'text' => defined('MY_ACCOUNT_PASSWORD') ? MY_ACCOUNT_PASSWORD : 'Change Password',
];
?>
<nav class="account-menu" aria-label="<?php echo defined('HEADER_TITLE_MY_ACCOUNT') ? zen_output_string_protected(HEADER_TITLE_MY_ACCOUNT) : 'My Account'; ?>">
  <ul class="account-menu__list">
    <?php foreach ($accountMenuLinks as $accountMenuLink) { ?>
      <li><a href="<?php echo zen_href_link($accountMenuLink['page'], '', 'SSL'); ?>"><?php echo zen_output_string_protected($accountMenuLink['text']); ?></a></li>
    <?php } ?>
  </ul>
</nav>
