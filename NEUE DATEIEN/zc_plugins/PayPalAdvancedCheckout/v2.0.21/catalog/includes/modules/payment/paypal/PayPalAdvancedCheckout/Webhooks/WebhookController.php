<?php
/**
 * PayPal Advanced Checkout for Zen Cart German 1.5.7k
 * Zen Cart German Specific (zencartpro adaptations) 
 * Zen Cart German Version - www.zen-cart-pro.at
 * @copyright Copyright 2026 Numinix (www.numinix.com)
 * @copyright Copyright 2026 PayPal Advanced Checkout contributors
 * @copyright Copyright 2003-2026 Zen Cart Development Team 
 * @license https://www.zen-cart-pro.at/license/3_0.txt GNU General Public License V3.0
 * @version $Id: WebhookController.php 2026-12-20 17:15:14Z webchills $
 */
/**
 * PayPal Advanced Checkout Webhook Controller
 * This controller parses the incoming webhook and brokers the
 * necessary steps for validation and dispatching based on the
 * nature of the webhook content.
 * 
 */

namespace PayPalAdvancedCheckout\Webhooks;

use PayPalAdvancedCheckout\Common\Logger;

class WebhookController
{
    protected bool $enableDebugFileLogging;
    /** @var Logger */
    protected $ppac_logger;

    public function __construct(?bool $enableDebugFileLogging = null)
    {
        if ($enableDebugFileLogging === null) {
            $enableDebugFileLogging = defined('MODULE_PAYMENT_PAYPALAC_DEBUGGING')
                && strpos(MODULE_PAYMENT_PAYPALAC_DEBUGGING, 'Log') !== false;
        }

        $this->enableDebugFileLogging = $enableDebugFileLogging;
    }
    public function __invoke(): ?bool
    {
        defined('TABLE_PAYPALAC_WEBHOOKS') or define('TABLE_PAYPALAC_WEBHOOKS', DB_PREFIX . 'paypalac_webhooks');

        // Inspect and collect webhook details
        $request_method = (string)($_SERVER['REQUEST_METHOD'] ?? '');
        $request_headers = function_exists('getallheaders') ? getallheaders() : [];
        $request_body = file_get_contents('php://input');
        $json_body = json_decode($request_body, true);
        $user_agent = (string)($_SERVER['HTTP_USER_AGENT'] ?? '');
        $event = $json_body['event_type'] ?? '(event not determined)';
        $summary = $json_body['summary'] ?? '(summary not determined)';
        $logIdentifier = $json_body['id'] ?? $json_body['event_type'] ?? '';

        // Create logger, just for logging to /logs directory
        $this->ppac_logger = new Logger($logIdentifier);

        // Enable logging
        if ($this->enableDebugFileLogging) {
            $this->ppac_logger->enableDebug();
        }

        // log that we got an incoming webhook, and its details
        $this->ppac_logger->write("ppac_webhook ($event, $user_agent, $request_method) starts.\n" . Logger::logJSON($json_body), true);

        // set object, which will be used for validation and for dispatching
        $webhook = new WebhookObject($request_method, $request_headers, $request_body, $user_agent);
        $responder = new WebhookResponder($webhook);

        // -----
        // Only signature-verified PayPal events are recorded in the webhook log
        // table. Anonymous or forged requests must not be able to fill the store's
        // database with attacker-controlled payloads.
        //
        $record = function (string $outcome) use ($user_agent, $request_method, $request_body, $request_headers): void {
            $this->saveToDatabase($user_agent, $request_method, $request_body, $request_headers, $outcome);
        };

        // -----
        // Requests that don't carry PayPal's transmission headers aren't from PayPal;
        // nothing further is done with them.
        //
        if ($responder->shouldRespond() === false) {
            $this->ppac_logger->write("ppac_webhook: not a PayPal notification (headers missing); ignored.\n" . print_r($request_headers, true), false, 'before');
            return false;
        }

        // -----
        // Signature check (https://developer.paypal.com/api/rest/webhooks/#verify-event-notifications).
        // A null result means this request belongs to some other handler; false means the
        // signature didn't verify, and the responder has already answered PayPal.
        //
        $verified = $responder->verify();
        if ($verified === null) {
            return null;
        }
        if ($verified === false) {
            $this->ppac_logger->write('ppac_webhook: signature verification failed; event not processed.', false, 'before');
            return false;
        }

        $this->ppac_logger->write("\n\nppac_webhook: signature verified.", false, 'before');
        $record('verified');

        return $this->dispatch($event, $webhook);
    }

    /**
     * Hands the webhook to the Events\ class named after its event_type, e.g.
     * PAYMENT.CAPTURE.COMPLETED is handled by Events\PaymentCaptureCompleted.
     * Returns false when no class handles the event.
     */
    protected function dispatch(string $event, WebhookObject $webhook): bool
    {
        $handlerClass = __NAMESPACE__ . '\\Events\\' . $this->strToStudly($event);

        $handler = class_exists($handlerClass) ? new $handlerClass($webhook) : null;
        if ($handler === null || !$handler->eventTypeIsSupported()) {
            $this->ppac_logger->write("ppac_webhook: no handler for $event (looked for $handlerClass).", false, 'before');
            return false;
        }

        $this->ppac_logger->write("\n\nppac_webhook: $event handled by $handlerClass\n", false, 'before');
        $handler->action();
        return true;
    }

    /**
     * Converts an event name to StudlyCase: each word, split on the dividers or a
     * space, is lower-cased and then given an upper-case first letter.
     * 'PAYMENT.CAPTURE.COMPLETED' becomes 'PaymentCaptureCompleted'.
     */
    protected function strToStudly(string $value, array $dividers = ['.', '-', '_']): string
    {
        $studly = '';
        foreach (preg_split('/\s+/u', str_replace($dividers, ' ', $value), -1, PREG_SPLIT_NO_EMPTY) as $word) {
            $word = mb_strtolower($word, 'UTF-8');
            $studly .= mb_strtoupper(mb_substr($word, 0, 1, 'UTF-8'), 'UTF-8') . mb_substr($word, 1, null, 'UTF-8');
        }
        return $studly;
    }

    /**
     * Save webhook records to database for subsequent querying
     *
     * @param string $user_agent
     * @param string $request_method
     * @param string $request_body
     * @param array|string|null $request_headers
     * @param string $verification_status One of: verified, failed, ignored, skipped
     */
    protected function saveToDatabase(string $user_agent, string $request_method, string $request_body, $request_headers, string $verification_status = 'verified'): void
    {
        global $db;

        // -----
        // The event's own ID and type come from the JSON body; headers are stored as JSON.
        // Lengths follow the paypalac_webhooks column sizes.
        //
        $json_body = json_decode($request_body, true);
        if (!is_array($json_body)) {
            $json_body = [];
        }
        if (is_array($request_headers)) {
            $request_headers = json_encode($request_headers);
        }

        $sql_data_array = [
            'webhook_id' => substr((string)($json_body['id'] ?? ''), 0, 64),
            'event_type' => substr((string)($json_body['event_type'] ?? ''), 0, 64),
            'body' => $request_body,
            'user_agent' => substr($user_agent, 0, 192),
            'request_method' => substr($request_method, 0, 32),
            'request_headers' => (string)$request_headers,
            'verification_status' => substr($verification_status, 0, 16),
        ];

        // ensure table exists
        $this->createDatabaseTable();

        // store
        $columns = implode(', ', array_keys($sql_data_array));
        $values = implode(', ', array_map(static fn($v) => "'" . $db->prepare_input((string)$v) . "'", $sql_data_array));
        $db->Execute("INSERT INTO " . TABLE_PAYPALAC_WEBHOOKS . " ($columns) VALUES ($values)");
    }

    /**
     * Creates the webhook log table when it does not exist yet (for example when a
     * webhook arrives before the module's upgrade step has run).
     */
    protected function createDatabaseTable(): void
    {
        static $checked = false;
        if ($checked) {
            return;
        }
        $checked = true;

        self::createLogTable();
    }

    /**
     * The one definition of the webhook log table, shared by this controller and the
     * payment module's install/upgrade step.  Column sizes match saveToDatabase().
     */
    public static function createLogTable(): void
    {
        global $db;

        if (defined('PAYPALAC_UNINSTALL_IN_PROGRESS') && PAYPALAC_UNINSTALL_IN_PROGRESS === true) {
            return;
        }

        defined('TABLE_PAYPALAC_WEBHOOKS') or define('TABLE_PAYPALAC_WEBHOOKS', DB_PREFIX . 'paypalac_webhooks');

        $definitions = [
            'id' => 'BIGINT NOT NULL AUTO_INCREMENT',
            'webhook_id' => 'VARCHAR(64) NOT NULL',
            'event_type' => 'VARCHAR(64) DEFAULT NULL',
            'body' => 'LONGTEXT NOT NULL',
            'created_at' => 'TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP',
            'user_agent' => 'VARCHAR(192) DEFAULT NULL',
            'request_method' => 'VARCHAR(32) DEFAULT NULL',
            'request_headers' => 'TEXT DEFAULT NULL',
            'verification_status' => "VARCHAR(16) NOT NULL DEFAULT 'verified'",
        ];
        $parts = [];
        foreach ($definitions as $column => $type) {
            $parts[] = "$column $type";
        }
        $parts[] = 'PRIMARY KEY (id)';
        $parts[] = 'KEY idx_ppac_webhook_lookup (webhook_id, id, created_at)';

        $db->Execute('CREATE TABLE IF NOT EXISTS ' . TABLE_PAYPALAC_WEBHOOKS . ' (' . implode(', ', $parts) . ')');

        $columnCheck = $db->Execute("SHOW COLUMNS FROM " . TABLE_PAYPALAC_WEBHOOKS . " LIKE 'verification_status'");
        if ($columnCheck instanceof \queryFactoryResult && $columnCheck->EOF) {
            $db->Execute(
                "ALTER TABLE " . TABLE_PAYPALAC_WEBHOOKS . "
                    ADD verification_status VARCHAR(16) NOT NULL DEFAULT 'verified' AFTER request_headers"
            );
        }

        self::migrateLegacySharedLogRows();
    }

    protected static function migrateLegacySharedLogRows(): void
    {
        static $migrationAttempted = false;
        if ($migrationAttempted) {
            return;
        }
        $migrationAttempted = true;

        global $db;
        $legacyTable = DB_PREFIX . 'paypal_webhooks';
        $tableCheck = $db->Execute("SHOW TABLES LIKE '" . zen_db_input($legacyTable) . "'");
        if (!$tableCheck instanceof \queryFactoryResult || $tableCheck->EOF) {
            return;
        }

        $columnResult = $db->Execute('SHOW COLUMNS FROM `' . $legacyTable . '`');
        $columns = [];
        while ($columnResult instanceof \queryFactoryResult && !$columnResult->EOF) {
            $columns[(string)$columnResult->fields['Field']] = true;
            $columnResult->MoveNext();
        }

        $requiredColumns = ['id', 'webhook_id', 'event_type', 'body', 'created_at', 'user_agent', 'request_method', 'request_headers'];
        foreach ($requiredColumns as $requiredColumn) {
            if (!isset($columns[$requiredColumn])) {
                return;
            }
        }
        $verificationStatusSelect = isset($columns['verification_status']) ? 'verification_status' : "'verified'";

        $db->Execute(
            'INSERT IGNORE INTO ' . TABLE_PAYPALAC_WEBHOOKS . ' (id, webhook_id, event_type, body, created_at, user_agent, request_method, request_headers, verification_status) '
            . 'SELECT id, webhook_id, event_type, body, created_at, user_agent, request_method, request_headers, ' . $verificationStatusSelect . ' FROM `' . $legacyTable . '`'
        );
    }
}
