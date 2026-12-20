<?php
/**
 * PayPal Advanced Checkout for Zen Cart German 1.5.7k
 * Zen Cart German Specific (zencartpro adaptations) 
 * Zen Cart German Version - www.zen-cart-pro.at
 * @copyright Copyright 2026 Numinix (www.numinix.com)
 * @copyright Copyright 2026 PayPal Advanced Checkout contributors
 * @copyright Copyright 2003-2026 Zen Cart Development Team 
 * @license https://www.zen-cart-pro.at/license/3_0.txt GNU General Public License V3.0
 * @version $Id: auto.paypaladvcheckout.php 2026-12-20 15:05:14Z webchills $
 */
/**
 * Part of the paypalac (PayPal Advanced Checkout) payment module.
 * This observer class handles the JS SDK integration logic.
 * It also watches for notifications from the 'order_total' class,
 * introduced in this (https://github.com/zencart/zencart/pull/6090) Zen Cart PR,
 * to determine an order's overall value and what amounts each order-total
 * module has added/subtracted to the order's overall value.
 */

use PayPalAdvancedCheckout\Api\Data\CountryCodes;
use PayPalAdvancedCheckout\Api\PayPalAdvancedCheckoutApi;
use PayPalAdvancedCheckout\Common\Logger;
use PayPalAdvancedCheckout\Common\PluginPaths;
use PayPalAdvancedCheckout\Zc2Pp\Amount;

require_once dirname(__DIR__, 2) . '/modules/payment/paypal/ppacAutoload.php';

class zcObserverPaypaladvcheckout
{
    use \Zencart\Traits\ObserverManager;

    protected array $lastOrderValues = [];
    protected array $orderTotalChanges = [];
    protected bool $freeShippingCoupon = false;
    protected bool $headerAssetsSent = false;
    protected ?Logger $log = null;

    public function __construct()
    {
        // -----
        // The plugin's encapsulated account pages need their CSS/JS whenever
        // the pages exist, even before a payment module is installed or enabled.
        //
        global $current_page_base;
        $accountAssetPages = array_merge(
            $this->getPageAliases('FILENAME_ACCOUNT_SAVED_CREDIT_CARDS', 'account_saved_credit_cards'),
            $this->getPageAliases('FILENAME_ACCOUNT_PAYPAL_SUBSCRIPTIONS', 'account_paypal_subscriptions')
        );
        if (in_array((string)$current_page_base, $accountAssetPages, true)) {
            $this->attach($this, ['NOTIFY_HTML_HEAD_CSS_BEGIN']);
        }
        // -----
        // If the base paypalac payment-module isn't installed, nothing further to do here.
        // The observer is needed as long as any PayPal payment module is enabled.
        //
        if (!defined('MODULE_PAYMENT_PAYPALAC_VERSION')) {
            return;
        }

        // -----
        // Check if at least one PayPal payment module is enabled
        //
        $anyModuleEnabled = (
            (defined('MODULE_PAYMENT_PAYPALAC_STATUS') && MODULE_PAYMENT_PAYPALAC_STATUS === 'True') ||
            (defined('MODULE_PAYMENT_PAYPALAC_CREDITCARD_STATUS') && MODULE_PAYMENT_PAYPALAC_CREDITCARD_STATUS === 'True') ||
            (defined('MODULE_PAYMENT_PAYPALAC_APPLEPAY_STATUS') && MODULE_PAYMENT_PAYPALAC_APPLEPAY_STATUS === 'True') ||
            (defined('MODULE_PAYMENT_PAYPALAC_GOOGLEPAY_STATUS') && MODULE_PAYMENT_PAYPALAC_GOOGLEPAY_STATUS === 'True') ||
            (defined('MODULE_PAYMENT_PAYPALAC_PAYLATER_STATUS') && MODULE_PAYMENT_PAYPALAC_PAYLATER_STATUS === 'True')
        );

        if (!$anyModuleEnabled) {
            return;
        }
        $this->restoreCancelledBuyNowCartIfApplicable();

        // -----
        // Initialize the logger for SDK configuration debugging.
        //
        $this->log = new Logger();
        if (defined('MODULE_PAYMENT_PAYPALAC_DEBUGGING') && strpos(MODULE_PAYMENT_PAYPALAC_DEBUGGING, 'Log') !== false) {
            $this->log->enableDebug();
        }

        // -----
        // If currently on either the 3-page or OPC checkout-confirmation pages, need to monitor
        // calls to the order-totals' pre_confirmation_check method. That method is run on that
        // page prior to paypalac's pre_confirmation_check method.
        //
        // NOTE: The page that's set during the AJAX checkout-payment class is 'index'!
        //
        $numinixOpcPageKeys = $this->getNuminixOpcPageKeys();
        $pages_to_watch = [
            FILENAME_CHECKOUT_CONFIRMATION,
            FILENAME_DEFAULT,
        ];
        if (defined('FILENAME_CHECKOUT_ONE_CONFIRMATION')) {
            $pages_to_watch[] = FILENAME_CHECKOUT_ONE_CONFIRMATION;
        }
        $pages_to_watch = array_unique(array_merge($pages_to_watch, $numinixOpcPageKeys));

        $oprcPageKeys = array_filter(
            $numinixOpcPageKeys,
            static function ($pageBase) {
                return is_string($pageBase) && strpos($pageBase, 'oprc_checkout_') === 0;
            }
        );
        $oprcProcessKey = in_array('oprc_checkout_process', $oprcPageKeys, true) ? 'oprc_checkout_process' : null;

        if (in_array($current_page_base, $pages_to_watch, true)) {
            $this->attach($this, [
                'NOTIFY_ORDER_TOTAL_PRE_CONFIRMATION_CHECK_STARTS',
                'NOTIFY_ORDER_TOTAL_PRE_CONFIRMATION_CHECK_NEXT',
                'NOTIFY_OT_COUPON_CALCS_FINISHED',
            ]);
        }
        // -----
        // Watch order-total process() on checkout_process and on the same pages that
        // watch pre_confirmation_check. Wallet AJAX boots as the default page, runs
        // both methods, and must keep lastOrderValues in sync through process() or
        // coupons never reach the PayPal amount.
        //
        $watchProcess =
            in_array($current_page_base, $pages_to_watch, true)
            || $current_page_base === FILENAME_CHECKOUT_PROCESS
            || ($oprcProcessKey !== null && $current_page_base === $oprcProcessKey);
        if ($watchProcess) {
            $this->attach($this, [
                'NOTIFY_ORDER_TOTAL_PROCESS_STARTS',
                'NOTIFY_ORDER_TOTAL_PROCESS_NEXT',
                'NOTIFY_OT_COUPON_CALCS_FINISHED',
            ]);
        }

        // -----
        // Watch page-specific events through the generic update() method.  This
        // lets the plugin insert wallet buttons on the cart and on every
        // buyable product type without copying template overrides into the
        // storefront's includes/ tree.
        //
        // The events are enumerated rather than attached with the '*' wildcard:
        // a wildcard registration overlaps the explicit NOTIFY_HTML_HEAD_JS_BEGIN /
        // NOTIFY_HTML_HEAD_END / NOTIFY_FOOTER_END subscriptions below, and Zen
        // Cart's notifier dispatches once per matching registration without
        // deduplicating, which would emit the SDK assets twice (the footer's
        // top-level `let` declarations then raise a JavaScript redeclaration
        // error).
        $walletEvents = ['NOTIFY_HEADER_START_SHOPPING_CART'];
        if (function_exists('zen_get_buyable_product_type_handlers')) {
            foreach (zen_get_buyable_product_type_handlers() as $productTypeHandler) {
                $walletEvents[] = 'NOTIFY_HEADER_END_' . strtoupper((string)$productTypeHandler);
            }
        }
        $this->attach($this, array_values(array_unique($walletEvents)));

        // -----
        // Attach to header/footer to render JS SDK assets only on pages that
        // are known to need PayPal SDK support.
        //
        if ($this->shouldLoadJsSdkForPage((string)$current_page_base)) {
            $this->attach($this, ['NOTIFY_HTML_HEAD_JS_BEGIN']); // NOTE: this might come too early to detect pageType properly
            $this->attach($this, ['NOTIFY_HTML_HEAD_END']);
            $this->attach($this, ['NOTIFY_FOOTER_END']);
        }
    }

    // -----
    // Notification 'update' handlers for the notifications from order-totals' pre_confirmation_check method.
    //
    public function updateNotifyOrderTotalPreConfirmationCheckStarts(&$class, $eventID, array $starting_order_info)
    {
        $this->setLastOrderValues($starting_order_info['order_info']);
    }
    public function updateNotifyOrderTotalPreConfirmationCheckNext(&$class, $eventID, array $ot_updates)
    {
        $this->setOrderTotalUpdate($ot_updates);
    }

    // -----
    // Notification 'update' handlers for the notifications from order-totals' process method.
    //
    public function updateNotifyOrderTotalProcessStarts(&$class, $eventID, array $starting_order_info)
    {
        $this->setLastOrderValues($starting_order_info['order_info']);
    }
    public function updateNotifyOrderTotalProcessNext(&$class, $eventID, array $ot_updates)
    {
        $this->setOrderTotalUpdate($ot_updates);
    }

    // -----
    // Notification 'update' handler for ot_coupon, letting us know if the associated
    // coupon provides free shipping.
    //
    public function updateNotifyOtCouponCalcsFinished(&$class, $eventID, array $parameters)
    {
        $coupon = $parameters['coupon'];
        // Handle both array and object structures for coupon data
        if (isset($coupon->fields) && isset($coupon->fields['coupon_type'])) {
            // Object with fields property
            $coupon_type = $coupon->fields['coupon_type'];
        } elseif (is_array($coupon) && isset($coupon['coupon_type'])) {
            // Array with coupon_type key
            $coupon_type = $coupon['coupon_type'];
        } else {
            // Fallback to empty string if neither structure is found
            $coupon_type = '';
        }
        $this->freeShippingCoupon = in_array($coupon_type, ['S', 'E', 'O']);
    }

    /**
     * Generic notifier fallback used for cart/product wallet-button placement.
     * More specific updateNotify* methods continue to handle their own events;
     * Zen Cart calls this method only when no event-specific method exists.
     */
    public function update(&$class, $eventID, $paramsArray = null): void
    {
        if ($eventID === 'NOTIFY_HEADER_START_SHOPPING_CART') {
            $this->insertShoppingCartWalletTemplate();
            return;
        }

        if (strpos((string)$eventID, 'NOTIFY_HEADER_END_') === 0 && substr((string)$eventID, -5) === '_INFO') {
            $this->insertProductWalletTemplate();
        }
    }

    public function updateNotifyHtmlHeadCssBegin(&$class, $eventID, $current_page_base): void
    {
        $this->outputAccountPageStyles((string)$current_page_base);
        $this->outputAccountPageScripts((string)$current_page_base);
    }

    public function updateNotifyHtmlHeadEnd(&$class, $eventID, $current_page_base): void
    {
        // -----
        // FraudNet goes in the <head>: every template emits NOTIFY_HTML_HEAD_END, while
        // some custom templates never emit NOTIFY_FOOTER_END.
        //
        $this->outputFraudNet((string)$current_page_base);
        // This is a fallback for older versions, to ensure we only output the header JS once.
        if ($this->headerAssetsSent) {
            return;
        }
        $this->outputJsSdkHeaderAssets($current_page_base);
    }
    public function updateNotifyHtmlHeadJsBegin(&$class, $eventID, $current_page_base): void
    {
        $this->outputJsSdkHeaderAssets($current_page_base);
        $this->headerAssetsSent = true;
    }
    public function updateNotifyFooterEnd(&$class, $eventID, $current_page_base): void
    {
        $this->outputProductMusicWalletTemplate((string)$current_page_base);
        $this->outputJsFooter($current_page_base);
    }

    // -----
    // Loads PayPal FraudNet on the pages where card details are entered, so PayPal's risk
    // model gets the shopper's browser/device data for card payments. The same session id
    // ("f") is sent as the PayPal-Client-Metadata-Id header on the order API calls.
    // See https://developer.paypal.com/docs/checkout/advanced/customize/fraud-protection/fraud-protection-advanced/
    //
    protected function outputFraudNet(string $current_page_base): void
    {
        $cardsEnabled =
            (defined('MODULE_PAYMENT_PAYPALAC_CREDITCARD_STATUS') && MODULE_PAYMENT_PAYPALAC_CREDITCARD_STATUS === 'True') ||
            (defined('MODULE_PAYMENT_PAYPALAC_SAVEDCARD_STATUS') && MODULE_PAYMENT_PAYPALAC_SAVEDCARD_STATUS === 'True');
        if ($cardsEnabled === false) {
            return;
        }
        $cardPages = array_merge($this->getNuminixOpcPageKeys(), $this->getPageAliases('FILENAME_ACCOUNT_SAVED_CREDIT_CARDS', 'account_saved_credit_cards'));
        if (strpos($current_page_base, 'checkout') !== 0 && !in_array($current_page_base, $cardPages, true)) {
            return;
        }
        $fraudnet_id = PayPalAdvancedCheckoutApi::getFraudNetSessionId(true);
        if ($fraudnet_id === '') {
            return;
        }

        // -----
        // FraudNet's source-website id ("s", max 32 characters): the store's host name
        // plus the page type.
        //
        $site = preg_replace('/[^a-z0-9]/', '', strtolower((string)parse_url(HTTP_SERVER, PHP_URL_HOST)));
        $fnparams = [
            'f' => $fraudnet_id,
            's' => substr($site, 0, 18) . '_checkout-page',
        ];
        if (defined('MODULE_PAYMENT_PAYPALAC_SERVER') && MODULE_PAYMENT_PAYPALAC_SERVER === 'sandbox') {
            $fnparams['sandbox'] = true;
        }
        $csp_nonce = $this->getCspNonce();
        $csp_nonce_attr = ($csp_nonce !== '') ? ' nonce="' . $csp_nonce . '"' : '';
?>
<script type="application/json" fncls="fnparams-dede7cc5-15fd-4c75-a9f4-36c430ee3a99"<?= $csp_nonce_attr ?>><?= json_encode($fnparams) ?></script>
<script src="https://c.paypal.com/da/r/fb.js" async<?= $csp_nonce_attr ?>></script>
<?php
    }

    // -----
    // The $order->info values whose changes are tracked across the order-total modules.
    //
    protected const TRACKED_ORDER_VALUES = ['total', 'tax', 'subtotal', 'shipping_cost', 'shipping_tax', 'tax_groups'];

    /**
     * Takes a snapshot of the tracked order values (on the order-totals' 'start'
     * notification and after each module runs).
     */
    protected function setLastOrderValues(array $order_info)
    {
        $this->lastOrderValues = [];
        foreach (self::TRACKED_ORDER_VALUES as $key) {
            $this->lastOrderValues[$key] = $order_info[$key] ?? null;
        }
    }

    protected function getNuminixOpcPageKeys(): array
    {
        $pageKeys = [
            'one_page_checkout',
            'one_page_confirmation',
            'oprc_checkout_process',
            'oprc_checkout_payment',
            'oprc_checkout_confirmation',
            'oprc_confirmation'
        ];

        $potentialConstants = [
            'FILENAME_ONE_PAGE_CHECKOUT',
            'FILENAME_ONE_PAGE_CONFIRMATION',
            'FILENAME_OPRC_CONFIRMATION',
            'FILENAME_CHECKOUT'
        ];

        foreach ($potentialConstants as $constantName) {
            if (defined($constantName)) {
                $constantValue = constant($constantName);
                if (is_string($constantValue) && $constantValue !== '') {
                    $pageKeys[] = $constantValue;
                }
            }
        }

        return array_values(array_unique($pageKeys));
    }

    protected function shouldLoadJsSdkForPage(string $current_page): bool
    {
        if ($current_page === '' || $current_page === 'page_not_found') {
            return false;
        }
        if (defined('FILENAME_PAGE_NOT_FOUND') && $current_page === FILENAME_PAGE_NOT_FOUND) {
            return false;
        }

        if (strpos($current_page, 'checkout') === 0) {
            return true;
        }

        $corePages = [
            $this->getPageNameFromConstant('FILENAME_DEFAULT', 'index'),
            $this->getPageNameFromConstant('FILENAME_PRODUCTS_ALL', 'products_all'),
            $this->getPageNameFromConstant('FILENAME_FEATURED_PRODUCTS', 'featured_products'),
            $this->getPageNameFromConstant('FILENAME_PRODUCTS_NEW', 'new_products'),
            $this->getPageNameFromConstant('FILENAME_NEW_PRODUCTS', 'new_products'),
            $this->getPageNameFromConstant('FILENAME_SPECIALS', 'specials'),
            $this->getPageNameFromConstant('FILENAME_SHOPPING_CART', 'shopping_cart'),
            $this->getPageNameFromConstant('FILENAME_AJAX_SHOPPING_CART', 'ajax_shopping_cart'),
            $this->getPageNameFromConstant('FILENAME_ADVANCED_SEARCH_RESULT', 'advanced_search_result'),
        ];
        $corePages = array_merge($corePages, $this->getPageAliases('FILENAME_ACCOUNT_SAVED_CREDIT_CARDS', 'account_saved_credit_cards'), $this->getNuminixOpcPageKeys(), zen_get_buyable_product_type_handlers());
        $corePages = array_filter($corePages, static function ($pageName) {
            return is_string($pageName) && $pageName !== '';
        });

        if (in_array($current_page, $corePages, true)) {
            return true;
        }

        foreach ($this->getConfiguredSdkPages() as $configuredPage) {
            if ($configuredPage === $current_page) {
                return true;
            }
        }

        return false;
    }

    protected function getConfiguredSdkPages(): array
    {
        if (!defined('MODULE_PAYMENT_PAYPALAC_SDK_PAGES')) {
            return [];
        }

        $configuredPages = explode(',', MODULE_PAYMENT_PAYPALAC_SDK_PAGES);
        $configuredPages = array_map('trim', $configuredPages);
        $configuredPages = array_filter($configuredPages, static function ($pageName) {
            return $pageName !== '';
        });

        return array_values(array_unique($configuredPages));
    }

    protected function getPageNameFromConstant(string $constantName, string $fallback): string
    {
        if (defined($constantName)) {
            $constantValue = constant($constantName);
            if (is_string($constantValue) && $constantValue !== '') {
                return $constantValue;
            }
        }

        return $fallback;
    }

    /**
     * Some stores carry legacy filename constants for prior saved-card pages.
     * Match both the encapsulated page name and the store-defined alias.
     *
     * @return string[]
     */
    protected function getPageAliases(string $constantName, string $fallback): array
    {
        return array_values(array_unique([$fallback, $this->getPageNameFromConstant($constantName, $fallback)]));
    }

    /**
     * Records what the order-total module that just ran changed in $order->info.
     *
     * $ot_updates holds 'class' (the order-total module's name), 'order_info' ($order->info
     * after that module ran) and 'ot_output' (the module's output lines).  Each tracked value's
     * change from the previous module's snapshot goes into 'diff'; tax groups are compared one
     * by one, and a group that appears for the first time counts as a change of its whole
     * value.  The values are floats, so loose (!=) comparisons are used.
     */
    protected function setOrderTotalUpdate(array $ot_updates)
    {
        $after = $ot_updates['order_info'];
        $before = $this->lastOrderValues;

        $diff = [];
        foreach (self::TRACKED_ORDER_VALUES as $key) {
            if ($key === 'tax_groups' || !array_key_exists($key, $before)) {
                continue;
            }
            $change = $after[$key] - $before[$key];
            if ($change != 0) {
                $diff[$key] = $change;
            }
        }

        if (array_key_exists('tax_groups', $before)) {
            $groups_after = $after['tax_groups'] ?? [];
            $group_names = array_unique(array_merge(array_keys($before['tax_groups']), array_keys($groups_after)));
            foreach ($group_names as $group_name) {
                $change = ($groups_after[$group_name] ?? 0) - ($before['tax_groups'][$group_name] ?? 0);
                if ($change != 0) {
                    $diff['tax_groups'][$group_name] = $change;
                }
            }
        }

        // Only modules that changed something are recorded, for the paypalac module's use.
        if (!empty($diff)) {
            $this->orderTotalChanges[$ot_updates['class']] = [
                'diff' => $diff,
                'output' => $ot_updates['ot_output'],
            ];
        }

        // The next module is compared against this one's result; the last snapshot is the order's.
        $this->setLastOrderValues($after);
    }

    /**
     * The order's values after the last order-total module ran.  When the order-total
     * notifications never fired (an order_total.php without them, or a checkout such as
     * OPRC that runs process() on its own), the values are read from the global $order.
     * Returns an empty array when neither is available.
     */
    public function getLastOrderValues(): array
    {
        if (!empty($this->lastOrderValues)) {
            return $this->lastOrderValues;
        }

        global $order;
        if (!is_object($order ?? null) || !isset($order->info)) {
            return [];
        }

        $values = [];
        foreach (self::TRACKED_ORDER_VALUES as $key) {
            $values[$key] = $order->info[$key] ?? (($key === 'tax_groups') ? [] : 0);
        }
        return $values;
    }
    public function getOrderTotalChanges(): array
    {
        return $this->orderTotalChanges;
    }
    public function orderHasFreeShippingCoupon(): bool
    {
        return $this->freeShippingCoupon;
    }

    // -----
    // Ensure notify() method is available, even if the ObserverManager trait
    // doesn't provide it (compatibility fix for various Zen Cart versions).
    // This method delegates to the appropriate notification system based on
    // what's available in the current environment.
    //
    public function notify(
        $eventID,
        $param1 = [],
        &$param2 = null,
        &$param3 = null,
        &$param4 = null,
        &$param5 = null,
        &$param6 = null,
        &$param7 = null,
        &$param8 = null,
        &$param9 = null
    ) {
        // -----
        // Check if the newer EventDto notifier is available (ZC 2.0+)
        //
        if (class_exists('\\Zencart\\Events\\EventDto')) {
            $eventDispatcher = \Zencart\Events\EventDto::getInstance();

            if (method_exists($eventDispatcher, 'notify')) {
                $eventDispatcher->notify(
                    $eventID,
                    $param1,
                    $param2,
                    $param3,
                    $param4,
                    $param5,
                    $param6,
                    $param7,
                    $param8,
                    $param9
                );
                return;
            }

            if (method_exists($eventDispatcher, 'dispatch')) {
                $eventDispatcher->dispatch(
                    $eventID,
                    $param1,
                    $param2,
                    $param3,
                    $param4,
                    $param5,
                    $param6,
                    $param7,
                    $param8,
                    $param9
                );
                return;
            }
        }

        // -----
        // Fall back to the legacy $zco_notifier (ZC 1.5.x)
        //
        global $zco_notifier;
        if (is_object($zco_notifier) && method_exists($zco_notifier, 'notify')) {
            $zco_notifier->notify(
                $eventID,
                $param1,
                $param2,
                $param3,
                $param4,
                $param5,
                $param6,
                $param7,
                $param8,
                $param9
            );
        }
    }

    /** Internal methods **/

    /**
     * Get sanitized CSP nonce value if available.
     * 
     * @return string Sanitized CSP nonce or empty string if not set
     */
    protected function getCspNonce(): string
    {
        if (isset($GLOBALS['CSP_NONCE']) && !empty($GLOBALS['CSP_NONCE'])) {
            return htmlspecialchars($GLOBALS['CSP_NONCE'], ENT_QUOTES, 'UTF-8');
        }
        return '';
    }

    /**
     * Check if the current user is logged in.
     * 
     * @return bool True if user is logged in, false otherwise
     */
    protected function isUserLoggedIn(): bool
    {
        return isset($_SESSION['customer_id']) && $_SESSION['customer_id'] > 0;
    }

    /**
     * Check if guest wallet is enabled for Google Pay.
     * 
     * @return bool True if guest wallet is enabled, false otherwise
     */
    protected function isGuestWalletEnabled(): bool
    {
        return defined('MODULE_PAYMENT_PAYPALAC_GOOGLEPAY_ENABLE_GUEST_WALLET') 
            && MODULE_PAYMENT_PAYPALAC_GOOGLEPAY_ENABLE_GUEST_WALLET === 'True';
    }

    protected function outputJsSdkHeaderAssets($current_page): void
    {
        global $current_page_base, $order, $request_type, $paypalSandboxBuyerCountryCodeOverride, $paypalSandboxLocaleOverride;
        if (empty($current_page)) {
            $current_page = $current_page_base;
        }

        $js_url = 'https://www.paypal.com/sdk/js';
        $js_fields = [];
        $js_scriptparams = [];

        $js_fields['client-id'] = MODULE_PAYMENT_PAYPALAC_SERVER === 'live' ? MODULE_PAYMENT_PAYPALAC_CLIENTID_L : MODULE_PAYMENT_PAYPALAC_CLIENTID_S;
        $buyerCountry = $this->determineBuyerCountryCode();

        if (MODULE_PAYMENT_PAYPALAC_SERVER === 'sandbox') {
            $js_fields['client-id'] = 'sb'; // 'sb' for sandbox
            $js_fields['debug'] = 'true'; // sandbox only, un-minifies the JS
            $js_fields['buyer-country'] = $paypalSandboxBuyerCountryCodeOverride ?? $buyerCountry; // sandbox only
            $js_fields['locale'] = $paypalSandboxLocaleOverride ?? 'en_US'; // only passing this in sandbox to allow override testing; otherwise just letting it default to customer's browser
        }

        if (!empty($order->info['currency'])) {
            $amount = new Amount($order->info['currency']);
            $js_fields['currency'] = $amount->getDefaultCurrencyCode();
        }

        // -----
        // Build the list of SDK components to load. Valid components are:
        // buttons, marks, messages, funding-eligibility, hosted-fields, card-fields, googlepay, applepay
        //
       
        $components = ['messages'];

        // Never load the global `buttons` component here. Wallet modules that
        // actually call paypal.Buttons() (Pay Later, product/cart Smart
        // Buttons) load `components=buttons` themselves.
        //
        // Loading buttons site-wide whenever PAYLATER_STATUS (or formerly
        // PAYPALAC_STATUS) is True attaches HTML/document click handlers that
        // throw `null.innerText` and can swallow OPRC Complete Purchase when
        // Braintree/cards are selected — HAED regression around wallet-only +
        // Braintree coexistence.
        //
        // Messages-only is enough for Pay Later messaging on this observer.

        // Load Google Pay SDK component based on user status and guest wallet setting
        // Per PayPal support guidance, we can use PayPal SDK for both logged-in and guest users
        // without requiring direct Google Pay SDK or merchant verification
        if (defined('MODULE_PAYMENT_PAYPALAC_GOOGLEPAY_STATUS') && MODULE_PAYMENT_PAYPALAC_GOOGLEPAY_STATUS === 'True') {
            // Load googlepay component if:
            // 1. User is logged in (uses PayPal SDK, email from session)
            // 2. Guest wallet is enabled (uses PayPal SDK, email collected via emailRequired in PaymentDataRequest)
            if ($this->isUserLoggedIn() || $this->isGuestWalletEnabled()) {
                $components[] = 'googlepay';
            }
        }
        if (defined('MODULE_PAYMENT_PAYPALAC_APPLEPAY_STATUS') && MODULE_PAYMENT_PAYPALAC_APPLEPAY_STATUS === 'True') {
            $components[] = 'applepay';
        }
        
        // Add 'card-fields' component for saved credit cards page (for adding new cards)
        if (in_array($current_page, $this->getPageAliases('FILENAME_ACCOUNT_SAVED_CREDIT_CARDS', 'account_saved_credit_cards'), true)) {
            $components[] = 'card-fields';
        }
        
        $js_fields['components'] = implode(',', array_unique($components));

        $js_page_type = $this->getMessagesPageType();

        if (!empty($js_page_type) && !in_array($js_page_type, ['home', 'other', 'None'], true)) {
            $js_scriptparams[] = 'data-page-type="' . $js_page_type . '"';
        }

        $js_fields['integration-date'] = '2025-08-01';
        $partnerAttributionId = PayPalAdvancedCheckoutApi::getPartnerAttributionId();
        if ($partnerAttributionId !== '') {
            $js_scriptparams[] = 'data-partner-attribution-id="' . $partnerAttributionId . '"';
        }
        $js_scriptparams[] = 'data-namespace="PayPalSDK"';

        // -----
        // Add CSP nonce attribute if available (Zen Cart 2.0+ CSP support)
        //
        $csp_nonce = $this->getCspNonce();
        if (!empty($csp_nonce)) {
            $js_scriptparams[] = 'nonce="' . $csp_nonce . '"';
        }

        // -----
        // Log SDK configuration for debugging purposes. This helps diagnose issues
        // like 400 errors from PayPal SDK when components are not enabled for the account.
        //
        // Skip 404 pages to avoid log noise from bot traffic and broken links.
        $isNotFoundPage = ($current_page === 'page_not_found')
            || (defined('FILENAME_PAGE_NOT_FOUND') && $current_page === FILENAME_PAGE_NOT_FOUND);

        if ($this->log !== null && !$isNotFoundPage) {
            $sdk_url = $js_url . '?' . str_replace('%2C', ',', http_build_query($js_fields));
            $loggedClientId = (strlen($js_fields['client-id']) > 10)
                ? substr($js_fields['client-id'], 0, 6) . '...' . substr($js_fields['client-id'], -4)
                : $js_fields['client-id'];
            
            // Additional info for Google Pay conditional loading
            $googlePayComponentLoaded = strpos($js_fields['components'], 'googlepay') !== false;
            
            $this->log->write(
                "PayPal SDK Configuration for page '$current_page':\n" .
                "  - Environment: " . MODULE_PAYMENT_PAYPALAC_SERVER . "\n" .
                "  - Client ID: " . $loggedClientId . "\n" .
                "  - Components: " . $js_fields['components'] . "\n" .
                "  - Currency: " . ($js_fields['currency'] ?? 'not set') . "\n" .
                "  - Buyer Country: " . ($js_fields['buyer-country'] ?? 'not set') . "\n" .
                "  - Enabled Modules: " .
                    "PayPal=" . (defined('MODULE_PAYMENT_PAYPALAC_STATUS') ? MODULE_PAYMENT_PAYPALAC_STATUS : 'n/a') . ", " .
                    "GooglePay=" . (defined('MODULE_PAYMENT_PAYPALAC_GOOGLEPAY_STATUS') ? MODULE_PAYMENT_PAYPALAC_GOOGLEPAY_STATUS : 'n/a') . ", " .
                    "ApplePay=" . (defined('MODULE_PAYMENT_PAYPALAC_APPLEPAY_STATUS') ? MODULE_PAYMENT_PAYPALAC_APPLEPAY_STATUS : 'n/a') . ", " .
                   
                    "PayLater=" . (defined('MODULE_PAYMENT_PAYPALAC_PAYLATER_STATUS') ? MODULE_PAYMENT_PAYPALAC_PAYLATER_STATUS : 'n/a') . "\n" .
                "  - User Logged In: " . ($this->isUserLoggedIn() ? 'yes' : 'no') . "\n" .
                "  - Guest Wallet Enabled: " . ($this->isGuestWalletEnabled() ? 'yes' : 'no') . "\n" .
                "  - Google Pay Component Loaded: " . ($googlePayComponentLoaded ? 'yes' : 'no') . "\n" .
                "  - SDK URL: " . $sdk_url,
                true,
                'before'
            );
        }
        $securityScriptNonceAttr = !empty($csp_nonce) ? ' nonce="' . htmlspecialchars((string)$csp_nonce, ENT_QUOTES, 'UTF-8') . '"' : '';
        $ajaxBaseUrl = (($request_type === 'SSL' && ENABLE_SSL === 'true') ? HTTPS_SERVER . DIR_WS_HTTPS_CATALOG : HTTP_SERVER . DIR_WS_CATALOG) . 'ajax.php';
?>

<script<?= $securityScriptNonceAttr ?>>
window.paypalacSecurityToken = <?= json_encode((string)($_SESSION['securityToken'] ?? '')) ?>;
window.paypalacAjaxBaseUrl = <?= json_encode($ajaxBaseUrl) ?>;
window.paypalacFetch = function (url, options) {
    if (typeof url === 'string' && url.indexOf('ajax.php') === 0 && window.paypalacAjaxBaseUrl) {
        url = window.paypalacAjaxBaseUrl + url.substring('ajax.php'.length);
    }
    options = options || {};
    var headers = {};
    if (options.headers) {
        if (typeof Headers !== 'undefined' && options.headers instanceof Headers) {
            options.headers.forEach(function (value, key) {
                headers[key] = value;
            });
        } else if (Array.isArray(options.headers)) {
            options.headers.forEach(function (header) {
                headers[header[0]] = header[1];
            });
        } else {
            headers = Object.assign({}, options.headers);
        }
    }
    if (!headers['X-Requested-With']) {
        headers['X-Requested-With'] = 'XMLHttpRequest';
    }
    if (window.paypalacSecurityToken) {
        headers['X-PPAC-Security-Token'] = window.paypalacSecurityToken;
    }
    var contentTypeKey = null;
    Object.keys(headers).forEach(function (key) {
        if (key.toLowerCase() === 'content-type') {
            contentTypeKey = key;
        }
    });
    var contentType = contentTypeKey ? String(headers[contentTypeKey]) : '';
    var method = String(options.method || 'POST').toUpperCase();
    if (method === 'POST' && typeof options.body === 'string' && contentType.toLowerCase().indexOf('application/json') !== -1) {
        options.body = 'securityToken=' + encodeURIComponent(window.paypalacSecurityToken || '') +
            '&ppac_payload=' + encodeURIComponent(options.body);
        if (contentTypeKey) {
            delete headers[contentTypeKey];
        }
        headers['Content-Type'] = 'application/x-www-form-urlencoded; charset=UTF-8';
    }
    options.headers = headers;
    return fetch(url, options);
};
window.paypalacRestoreBuyNowCart = function () {
    return window.paypalacFetch('ajax.php?act=paypalacwalletclearcart&method=process', {
        method: 'POST',
        credentials: 'same-origin',
        headers: {
            'Content-Type': 'application/json',
            'X-Requested-With': 'XMLHttpRequest'
        },
        body: JSON.stringify({ mode: 'restore_saved_cart' })
    }).catch(function () {
        return false;
    });
};
</script>
<script title="PayPalSDK" id="PayPalJSSDK" data-paypal-sdk="true" src="<?= $js_url . '?'. str_replace('%2C', ',', http_build_query($js_fields)) ?>" <?= implode(' ', $js_scriptparams) ?> async></script>

<?php
    }

    /**
     * Encapsulated account-page stylesheets. Zen Cart's template fallback can
     * locate plugin templates, but its generic stylesheet loader gives the
     * store template precedence and therefore never reaches plugin css on a
     * normal template. Emit the plugin asset directly, followed by an optional
     * same-named stylesheet in the active template for store overrides.
     */
    protected function walletButtonsEnabledForLocation(string $location): bool
    {
        $suffix = strtoupper($location);
        foreach (['GOOGLEPAY', 'APPLEPAY'] as $wallet) {
            $statusConstant = 'MODULE_PAYMENT_PAYPALAC_' . $wallet . '_STATUS';
            $displayConstant = 'MODULE_PAYMENT_PAYPALAC_' . $wallet . '_' . $suffix;
            if (defined($statusConstant) && constant($statusConstant) === 'True'
                && defined($displayConstant) && constant($displayConstant) === 'True'
            ) {
                return true;
            }
        }

        return false;
    }

    protected function restoreCancelledBuyNowCartIfApplicable(): void
    {
        if (!array_key_exists('paypalac_wallet_saved_cart', $_SESSION)) {
            return;
        }

        $ajaxAction = strtolower((string)($_GET['act'] ?? ''));
        if (strpos($ajaxAction, 'paypalacwallet') === 0) {
            return;
        }

        $savedCart = $_SESSION['paypalac_wallet_saved_cart'];
        unset($_SESSION['paypalac_wallet_saved_cart']);

        if (!isset($_SESSION['cart']) || !is_object($_SESSION['cart'])) {
            return;
        }

        if ($savedCart === null) {
            $_SESSION['cart']->reset(true);
            $_SESSION['cart']->calculate();
            return;
        }

        $contents = unserialize((string)$savedCart, ['allowed_classes' => false]);
        if (!is_array($contents)) {
            return;
        }

        $_SESSION['cart']->reset(true);
        $_SESSION['cart']->contents = $contents;
        $_SESSION['cart']->restore_contents();
        $_SESSION['cart']->calculate();
    }

    protected function insertShoppingCartWalletTemplate(): void
    {
        global $current_page_base, $template;

        if (!$this->walletButtonsEnabledForLocation('SHOPPING_CART') || !isset($template) || !is_object($template)) {
            return;
        }

        $templateFile = 'tpl_paypalac_shopping_cart.php';
        $templateDir = $template->get_template_dir($templateFile, DIR_WS_TEMPLATE, $current_page_base, 'templates');
        $templatePath = rtrim((string)$templateDir, '/\\') . '/' . $templateFile;
        if (!is_file($templatePath)) {
            return;
        }

        if (!isset($GLOBALS['extra_content_shopping_cart']) || !is_array($GLOBALS['extra_content_shopping_cart'])) {
            $GLOBALS['extra_content_shopping_cart'] = [];
        }
        if (!in_array($templatePath, $GLOBALS['extra_content_shopping_cart'], true)) {
            $GLOBALS['extra_content_shopping_cart'][] = $templatePath;
        }
    }

    /**
     * Zen Cart 2.2 added zen_get_buyable_product_type_handlers(). Keep the
     * same database-backed behavior here for Zen Cart 2.1.
     *
     * @return string[]
     */
    protected function getBuyableProductTypeHandlers(): array
    {
        if (function_exists('zen_get_buyable_product_type_handlers')) {
            return zen_get_buyable_product_type_handlers();
        }

        global $db;
        $handlers = [];
        if (isset($db) && is_object($db) && defined('TABLE_PRODUCT_TYPES')) {
            $results = $db->Execute("SELECT type_handler FROM " . TABLE_PRODUCT_TYPES . " WHERE allow_add_to_cart = 'Y'");
            if ($results instanceof queryFactoryResult) {
                while (!$results->EOF) {
                    $handlers[] = $results->fields['type_handler'] . '_info';
                    $results->MoveNext();
                }
            }
        }

        if ($handlers === []) {
            $handlers = [
                'product_info',
                'product_music_info',
                'document_general_info',
                'document_product_info',
                'product_free_shipping_info',
            ];
        }

        return array_values(array_unique($handlers));
    }

    protected function insertProductWalletTemplate(): void
    {
        global $current_page_base;

        if (!in_array((string)$current_page_base, $this->getBuyableProductTypeHandlers(), true)) {
            return;
        }
        if (!$this->walletButtonsEnabledForLocation('PRODUCT_PAGE')) {
            return;
        }

        // Core product templates include this optional template fragment.  The
        // leading slash is part of Zen Cart's product-type extension contract.
        $GLOBALS['product_info_display_extra'] = '/tpl_paypalac_product_info.php';
    }

    /**
     * Product-music sets its own product_info_display_extra before delegating to
     * the shared product template, so the generic extension variable cannot add
     * wallet buttons there. Render the same plugin template at the footer and
     * move it beside the cart controls before the DOM-ready wallet initializers
     * run. This avoids overriding core's product-music templates.
     */
    protected function outputProductMusicWalletTemplate(string $current_page_base): void
    {
        global $template, $db, $currencies;

        if ($current_page_base !== 'product_music_info' || !$this->walletButtonsEnabledForLocation('PRODUCT_PAGE')) {
            return;
        }
        if (!empty($GLOBALS['paypalacProductWalletTemplateRendered']) || !isset($template) || !is_object($template)) {
            return;
        }

        $templateFile = 'tpl_paypalac_product_info.php';
        $templateDir = $template->get_template_dir($templateFile, DIR_WS_TEMPLATE, $current_page_base, 'templates');
        $templatePath = rtrim((string)$templateDir, '/\\') . '/' . $templateFile;
        if (!is_file($templatePath)) {
            return;
        }

        ob_start();
        require $templatePath;
        $walletTemplate = trim((string)ob_get_clean());
        if ($walletTemplate === '') {
            return;
        }

        $GLOBALS['paypalacProductWalletTemplateRendered'] = true;
        $cspNonce = $this->getCspNonce();
        $cspNonceAttr = $cspNonce !== '' ? ' nonce="' . htmlspecialchars((string)$cspNonce, ENT_QUOTES, 'UTF-8') . '"' : '';

        echo '<div id="paypalac-product-wallet-extra" class="paypalac-product-wallet-extra">' . "\n";
        echo $walletTemplate . "\n";
        echo '</div>' . "\n";
        echo '<script' . $cspNonceAttr . '>(function(){var wallet=document.getElementById("paypalac-product-wallet-extra"),target=document.getElementById("cartAdd");if(wallet&&target&&target.parentNode){target.parentNode.insertBefore(wallet,target.nextSibling);}})();</script>' . "\n";
    }

    protected function outputAccountPageScripts(string $current_page_base): void
    {
        if (!in_array($current_page_base, $this->getPageAliases('FILENAME_ACCOUNT_SAVED_CREDIT_CARDS', 'account_saved_credit_cards'), true)) {
            return;
        }

        $scriptUrl = PluginPaths::pluginCatalogUrl('includes/modules/pages/account_saved_credit_cards/saved_cards.js');
        echo '<script src="' . htmlspecialchars($scriptUrl, ENT_QUOTES, 'UTF-8') . '" defer></script>' . "\n";
    }

    protected function outputAccountPageStyles(string $current_page_base): void
    {
        $stylesheets = [];
        foreach ($this->getPageAliases('FILENAME_ACCOUNT_SAVED_CREDIT_CARDS', 'account_saved_credit_cards') as $pageName) {
            $stylesheets[$pageName] = 'account_saved_credit_cards.css';
        }
        foreach ($this->getPageAliases('FILENAME_ACCOUNT_PAYPAL_SUBSCRIPTIONS', 'account_paypal_subscriptions') as $pageName) {
            $stylesheets[$pageName] = 'account_paypal_subscriptions.css';
        }
        if (!isset($stylesheets[$current_page_base])) {
            return;
        }

        $filename = $stylesheets[$current_page_base];
        $pluginUrl = PluginPaths::pluginCatalogUrl('includes/templates/default/css/' . $filename);
        echo '<link rel="stylesheet" href="' . htmlspecialchars($pluginUrl, ENT_QUOTES, 'UTF-8') . '">' . "\n";

        if (defined('DIR_WS_TEMPLATE') && defined('DIR_FS_CATALOG')) {
            $templateRelative = rtrim((string)DIR_WS_TEMPLATE, '/') . '/css/' . $filename;
            if (is_file(rtrim((string)DIR_FS_CATALOG, '/\\') . '/' . $templateRelative)) {
                echo '<link rel="stylesheet" href="' . htmlspecialchars($templateRelative, ENT_QUOTES, 'UTF-8') . '">' . "\n";
            }
        }
    }

    protected function determineBuyerCountryCode(): string
    {
        global $order;

        $countryCodes = [];
        if (isset($order) && is_object($order)) {
            $deliveryIsoCode = $order->delivery['country']['iso_code_2'] ?? '';
            $billingIsoCode = $order->billing['country']['iso_code_2'] ?? '';

            if ($deliveryIsoCode !== '') {
                $countryCodes[] = $deliveryIsoCode;
            }
            if ($billingIsoCode !== '') {
                $countryCodes[] = $billingIsoCode;
            }
        }

        foreach ($countryCodes as $isoCode) {
            $convertedCode = CountryCodes::convertCountryCode($isoCode);
            if ($convertedCode !== '') {
                return $convertedCode;
            }
        }

        return 'US';
    }

    protected function outputJsFooter($current_page_base): void
    {
        $containingElement = null;
        $priceSelector = null;
        $outputElement = null;
        $messageStyles = [
            "layout" => "text",
            "logo" => [
                "type" => "inline",
                "position" => "top"
            ],
            "text" => [
                "align" => "center"
            ]
        ];
        $pageType = $this->getMessagesPageType();
        $this->notify('NOTIFY_PAYPAL_PAYLATER_SELECTORS', ['current_page_base' => $current_page_base, 'pageType' => $pageType], $containingElement, $priceSelector, $outputElement, $messageStyles);

        // -----
        // A store's own selectors (from a NOTIFY_PAYPAL_PAYLATER_SELECTORS observer) replace
        // the defaults only when all three were supplied.
        //
        $override = null;
        $custom_selectors = [$containingElement, $priceSelector, $outputElement];
        if (count(array_filter($custom_selectors)) === count($custom_selectors)) {
            $override = [
                'pageType' => $pageType,
                'container' => $containingElement,
                'price' => $priceSelector,
                'outputElement' => $outputElement,
                'styleAlign' => $messageStyles['text']['align'] ?? 'center',
            ];
        }

        // -----
        // Add CSP nonce attribute if available (Zen Cart 2.0+ CSP support)
        //
        $csp_nonce = $this->getCspNonce();
        $csp_nonce_attr = !empty($csp_nonce) ? ' nonce="' . $csp_nonce . '"' : '';
?>
<script title="PayPal Pay Later Messaging"<?= $csp_nonce_attr ?>>
// PayPal PayLater messaging set up
let paypalMessagesPageType = '<?= $pageType ?>';
let paypalMessageableOverride = <?= $override ? json_encode($override) : '{}' ?>;
let paypalMessageableStyles = <?= !empty($messageStyles) ? json_encode($messageStyles) : '{}' ?>;
<?= str_replace('</', '<\/', (string)file_get_contents(dirname(__DIR__, 2) . '/modules/payment/paypal/PayPalAdvancedCheckout/jquery.paypalac.jssdk_messages.js')) ?>
</script>
<?php
        return;
    }

    protected function getMessagesPageType(): string
    {
        global $current_page_base, $this_is_home_page, $category_depth, $tpl_page_body;

        $limit = defined('MODULE_PAYMENT_PAYPALAC_PAYLATER_MESSAGING') ? MODULE_PAYMENT_PAYPALAC_PAYLATER_MESSAGING : 'All';
        $limit = explode(', ', $limit);

        $limitAllCheckout = !empty(array_intersect($limit, ['All', 'Checkout']));
        $pageBase = (string)$current_page_base;
        // Numinix OPRC uses one_page_checkout / oprc_* keys, not checkout_*.
        $isCheckoutPage = (
            strpos($pageBase, 'checkout') === 0
            || strpos($pageBase, 'one_page_checkout') === 0
            || strpos($pageBase, 'oprc_checkout') === 0
        );
        if ($limitAllCheckout && $isCheckoutPage) {
            return 'checkout';
        }

        if (!empty(array_intersect($limit, ['All', 'Shopping Cart'])) && $current_page_base === 'shopping_cart') {
            return 'cart';
        }

        //if (!empty(array_intersect($limit, ['All', 'Shopping Cart'])) && $current_page_base === 'mini-cart') {
        //    return 'mini-cart'; // @TODO this is more for a header box
        //}

        if (!empty(array_intersect($limit, ['All', 'Product Pages'])) && in_array($current_page_base, zen_get_buyable_product_type_handlers(), true)) {
            return 'product-details';
        }

        if (!empty(array_intersect($limit, ['All', 'Product Listings and Search Results']))
            && ($category_depth === 'products' || ($tpl_page_body ?? null) === 'tpl_index_product_list.php')
        ) {
            return 'product-listing';
        }

        if (!empty(array_intersect($limit, ['All', 'Product Listings and Search Results']))
            && substr((string)$current_page_base, -strlen('search_result')) === 'search_result'
        ) {
            return 'search-results';
        }

        if (!empty($limit) && $this_is_home_page) {
            return 'home';
        }

        if (!empty($limit)) {
            return 'other';
        }

        return 'None';
    }
}





/*****************************/
// Backward Compatibility for prior to ZC v2.2.0
if (!function_exists('zen_get_buyable_product_type_handlers')) {
    /**
     * Get a list of product page names that identify buyable products.
     * This allows us to mark a page as containing a product which can
     * be allowed to add-to-cart or buy-now with various modules.
     */
    function zen_get_buyable_product_type_handlers(): array
    {
        global $db;
        $sql = "SELECT type_handler from " . TABLE_PRODUCT_TYPES . " WHERE allow_add_to_cart = 'Y'";
        $results = $db->Execute($sql);
        $retVal = [];
        foreach ($results as $result) {
            $retVal[] = $result['type_handler'] . '_info';
        }
        return $retVal;
    }
}
/*****************************/
