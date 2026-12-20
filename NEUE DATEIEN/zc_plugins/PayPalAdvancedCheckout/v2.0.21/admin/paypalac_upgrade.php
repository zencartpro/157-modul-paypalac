<?php
/**
 * PayPal Advanced Checkout for Zen Cart German 1.5.7k
 * Zen Cart German Specific (zencartpro adaptations) 
 * Zen Cart German Version - www.zen-cart-pro.at
 * @copyright Copyright 2026 Numinix (www.numinix.com)
 * @copyright Copyright 2026 PayPal Advanced Checkout contributors
 * @copyright Copyright 2003-2026 Zen Cart Development Team 
 * @license https://www.zen-cart-pro.at/license/3_0.txt GNU General Public License V3.0
 * @version $Id: paypalac_upgrade.php 2026-12-20 15:05:14Z webchills $
 */
/**
 * PayPal Advanced Checkout (paypalac) module upgrade handler.
 *
 * Handles the upgrade process for PayPal payment modules when the
 * "Upgrade" button is clicked in the admin panel. This script
 * triggers the module's tableCheckup() method which applies all
 * incremental version updates.
 */


require 'includes/application_top.php';
paypalac_admin_require_payment_modules_access();

if (function_exists('zen_admin_check_login')) {
    $paypalacAdminLoggedIn = zen_admin_check_login();
} else {
    $paypalacAdminLoggedIn = (int)($_SESSION['admin_id'] ?? 0) > 0;
}

if (!$paypalacAdminLoggedIn) {
    zen_redirect(zen_href_link(FILENAME_LOGIN, '', 'SSL'));
}

$module_code = trim((string)($_REQUEST['module'] ?? ''));
$action = strtolower(trim((string)($_REQUEST['action'] ?? '')));

// Validate module code
$valid_modules = ['paypalac', 'paypalac_applepay', 'paypalac_creditcard', 'paypalac_googlepay', 'paypalac_paylater', 'paypalac_savedcard'];
if (!in_array($module_code, $valid_modules, true)) {
    paypalac_upgrade_message(
        'Invalid module specified for upgrade.',
        'error'
    );
    paypalac_upgrade_redirect_to_modules();
}

if ($action === 'upgrade' && ($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    // A plain module-list link may start the workflow, but it must not mutate
    // configuration. Render a token-protected confirmation form instead.
    paypalac_upgrade_render_page($module_code);
    exit;
}

if ($action === 'upgrade') {
    $postedToken = (string)($_POST['securityToken'] ?? '');
    $sessionToken = (string)($_SESSION['securityToken'] ?? '');
    if ($postedToken === '' || $sessionToken === '' || !hash_equals($sessionToken, $postedToken)) {
        paypalac_upgrade_message('Invalid or missing security token for the module upgrade.', 'error');
        paypalac_upgrade_redirect_to_modules();
    }
    // Load the payment module
    $module_file = dirname(__DIR__) . '/catalog/includes/modules/payment/' . $module_code . '.php';
    if (!file_exists($module_file)) {
        paypalac_upgrade_message(
            'Module file not found: ' . $module_code,
            'error'
        );
        paypalac_upgrade_redirect_to_modules();
    }

    require_once $module_file;
    
    // Instantiate the module
    $module = new $module_code();
    
    // Get current and new versions
    $current_version = defined('MODULE_PAYMENT_' . strtoupper($module_code) . '_VERSION') 
        ? constant('MODULE_PAYMENT_' . strtoupper($module_code) . '_VERSION') 
        : '0.0.0';
    $new_version = $module->getCurrentVersion();
    
    // Trigger the upgrade by calling tableCheckup
    // tableCheckup is a protected method, but it's called in the constructor when IS_ADMIN_FLAG is true
    // Since we already instantiated the module with IS_ADMIN_FLAG = true, tableCheckup has already run
    // So we just need to refresh the module to trigger it again
    
    // For modules that don't auto-run tableCheckup in constructor, we need another approach
    // Let's use reflection to call the protected method
    try {
        $reflection = new ReflectionClass($module);
        if ($reflection->hasMethod('tableCheckup')) {
            $method = $reflection->getMethod('tableCheckup');
            $method->setAccessible(true);
            $method->invoke($module);
        }
        
        paypalac_upgrade_message(
            sprintf(
                'Successfully upgraded %s from version %s to %s',
                $module_code,
                $current_version,
                $new_version
            ),
            'success'
        );
    } catch (Exception $e) {
        paypalac_upgrade_message(
            'Upgrade failed: ' . $e->getMessage(),
            'error'
        );
    }
} else {
    paypalac_upgrade_message(
        'Invalid action specified.',
        'error'
    );
}

paypalac_upgrade_redirect_to_modules();

function paypalac_upgrade_message(string $message, string $type = 'warning'): void
{
    global $messageStack;

    if (!isset($messageStack) || !is_object($messageStack)) {
        return;
    }

    $messageStack->add_session($message, $type);
}

function paypalac_upgrade_redirect_to_modules(): void
{
    zen_redirect(zen_href_link(FILENAME_MODULES, 'set=payment&module=' . ($_REQUEST['module'] ?? 'paypalac'), 'NONSSL'));
    exit;
}

function paypalac_upgrade_render_page(string $module_code): void
{
    extract($GLOBALS, EXTR_SKIP);
    ?>
    <!doctype html>
    <html <?php echo defined('HTML_PARAMS') ? HTML_PARAMS : 'lang="en"'; ?>>
    <head>
        <?php require DIR_WS_INCLUDES . 'admin_html_head.php'; ?>
        <link rel="stylesheet" href="<?php echo htmlspecialchars(paypalac_admin_asset_url('includes/css/numinix_admin.css'), ENT_QUOTES, 'UTF-8'); ?>">
    </head>
    <body>
    <?php require DIR_WS_INCLUDES . 'header.php'; ?>
    <div class="nmx-module">
        <div class="nmx-container">
            <div class="nmx-container-header">
                <h1>Confirm Module Upgrade</h1>
            </div>
            <div class="nmx-panel">
                <div class="nmx-panel-heading">
                    <div class="nmx-panel-title"><?php echo zen_output_string_protected($module_code); ?></div>
                </div>
                <div class="nmx-panel-body">
                    <p>This will run the database and configuration upgrade for the selected PayPal Advanced Checkout module.</p>
                    <?php echo zen_draw_form('paypalac_upgrade_confirm', 'paypalac_upgrade.php', 'module=' . urlencode($module_code), 'post'); ?>
                        <?php echo zen_draw_hidden_field('action', 'upgrade'); ?>
                        <div class="nmx-btn-container">
                            <button type="submit" class="nmx-btn nmx-btn-primary">Run Upgrade</button>
                            <a href="<?php echo zen_href_link(FILENAME_MODULES, 'set=payment&module=' . urlencode($module_code)); ?>" class="nmx-btn nmx-btn-default">Cancel</a>
                        </div>
                    </form>
            </div>
            </div>
        </div>
    </div>
    <?php require DIR_WS_INCLUDES . 'footer.php'; ?>
    </body>
    </html>
    <?php
}
