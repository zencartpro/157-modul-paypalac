<?php
/**
 * PayPal Advanced Checkout for Zen Cart German 1.5.7k
 * Zen Cart German Specific (zencartpro adaptations) 
 * Zen Cart German Version - www.zen-cart-pro.at
 * @copyright Copyright 2026 Numinix (www.numinix.com)
 * @copyright Copyright 2026 PayPal Advanced Checkout contributors
 * @copyright Copyright 2003-2026 Zen Cart Development Team 
 * @license https://www.zen-cart-pro.at/license/3_0.txt GNU General Public License V3.0
 * @version $Id: Amount.php 2026-12-20 15:05:14Z webchills $
 */
namespace PayPalAdvancedCheckout\Zc2Pp;

use PayPalAdvancedCheckout\Common\Logger;

class Amount
{
    /** @var array */
    protected $amount = [
        'currency_code' => '',
        'value' => '',
    ];
    /** @var array */
    protected static $defaultCurrencyCode = [
        'code' => '',
        'no_decimals' => false,
        'in_country_only' => false,
    ];
    /** @var array */
    protected static $supportedCurrencyCodes = [
        // ISO 4217 codes PayPal accepts for REST payments. 'no_decimals' currencies
        // are sent as whole numbers; 'in_country_only' currencies can be used only
        // by merchants and buyers located in that currency's country.
        'AUD' => [],
        'BRL' => ['in_country_only' => true],
        'CAD' => [],
        'CHF' => [],
        'CNY' => ['in_country_only' => true],
        'CZK' => [],
        'DKK' => [],
        'EUR' => [],
        'GBP' => [],
        'HKD' => [],
        'HUF' => ['no_decimals' => true],
        'ILS' => [],
        'JPY' => ['no_decimals' => true],
        'MXN' => [],
        'MYR' => ['in_country_only' => true],
        'NOK' => [],
        'NZD' => [],
        'PHP' => [],
        'PLN' => [],
        'SEK' => [],
        'SGD' => [],
        'THB' => [],
        'TWD' => ['no_decimals' => true],
        'USD' => [],
    ];

    /**
     * Debug interface, shared with the PayPalAdvancedCheckoutApi class.
     */
    /** @var Logger */
    protected $log; //- An instance of the Logger class, logs debug tracing information.

    // -----
    // An alias for setDefaultCurrency.
    //
    public function __construct(string $default_currency_code = '')
    {
        $this->log = new Logger();

        if ($default_currency_code !== '') {
            $this->setDefaultCurrency($default_currency_code);
        }

        if (($this->getDefaultCurrencyCode()) === '') {
            $fallback = (defined('DEFAULT_CURRENCY') && is_string(DEFAULT_CURRENCY) && DEFAULT_CURRENCY !== '')
                ? DEFAULT_CURRENCY
                : (defined('MODULE_PAYMENT_PAYPALAC_CURRENCY_FALLBACK') ? MODULE_PAYMENT_PAYPALAC_CURRENCY_FALLBACK : 'USD');
            $this->setDefaultCurrency((string)$fallback);
        }
    }

    /**
     * The currency codes PayPal accepts, e.g. ['AUD', 'BRL', ...].
     */
    public function getSupportedCurrencyCodes(): array
    {
        return array_keys(self::$supportedCurrencyCodes);
    }

    /**
     * Number of decimal places PayPal expects for the current currency (0 or 2).
     */
    public function getCurrencyDecimals(): int
    {
        return (self::$defaultCurrencyCode['no_decimals'] === true) ? 0 : 2;
    }

    public function isInCountryOnly(): bool
    {
        return self::$defaultCurrencyCode['in_country_only'] === true;
    }

    public function setDefaultCurrency(string $currency_code)
    {
        if (in_array($currency_code, $this->getSupportedCurrencyCodes())) {
            $default_currency = $currency_code;
        } else {
            $this->log->write("Amount::setDefaultCurrency, requested default ($currency_code) not found, trying backups");
            if (in_array(DEFAULT_CURRENCY, $this->getSupportedCurrencyCodes())) {
                $this->log->write('  --> Using store default currency (' . DEFAULT_CURRENCY . ')');
                $default_currency = DEFAULT_CURRENCY;
            } else {
                $this->log->write('  --> Using configured back-up currency (' . MODULE_PAYMENT_PAYPALAC_CURRENCY_FALLBACK . ')');
                $default_currency = MODULE_PAYMENT_PAYPALAC_CURRENCY_FALLBACK;
            }
        }

        self::$defaultCurrencyCode = [
            'code' => $default_currency,
            'no_decimals' => !empty(self::$supportedCurrencyCodes[$default_currency]['no_decimals']),
            'in_country_only' => !empty(self::$supportedCurrencyCodes[$default_currency]['in_country_only']),
        ];

        $this->amount['currency_code'] = $default_currency;
    }

    public function getDefaultCurrency(): array
    {
        return self::$defaultCurrencyCode;
    }

    public function getDefaultCurrencyCode(): string
    {
        return (string)(self::$defaultCurrencyCode['code'] ?? '');
    }

    public function getValueFromFloat(float $value): string
    {
        $amount = $this->setValue($value);
        return $amount['value'];
    }
    public function getValueFromString(string $value): string
    {
        $amount = $this->setValue((float)$value);
        return $amount['value'];
    }
    public function setValue(float $value): array
    {
        if (!is_finite($value)) {
            $value = 0.0;
        }
        // -----
        // Format with the currency's own precision: whole numbers for the no-decimal
        // currencies (JPY, HUF, TWD), two places for every other supported currency.
        //
        $decimals = $this->getCurrencyDecimals();
        $amount_value = number_format(round($value, $decimals), $decimals, '.', '');
        $this->amount['value'] = $amount_value;

        // Return a fresh array so callers do not share a copy-on-write reference to $this->amount.
        return [
            'currency_code' => $this->amount['currency_code'],
            'value' => $amount_value,
        ];
    }
}
