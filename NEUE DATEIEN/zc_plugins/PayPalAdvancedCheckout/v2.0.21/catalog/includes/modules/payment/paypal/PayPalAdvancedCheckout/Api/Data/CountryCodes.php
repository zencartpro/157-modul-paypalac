<?php
/**
 * PayPal Advanced Checkout for Zen Cart German 1.5.7k
 * Zen Cart German Specific (zencartpro adaptations) 
 * Zen Cart German Version - www.zen-cart-pro.at
 * @copyright Copyright 2026 Numinix (www.numinix.com)
 * @copyright Copyright 2026 PayPal Advanced Checkout contributors
 * @copyright Copyright 2003-2026 Zen Cart Development Team 
 * @license https://www.zen-cart-pro.at/license/3_0.txt GNU General Public License V3.0
 * @version $Id: CountryCodes.php 2026-12-20 17:15:14Z webchills $
 */
/**
 * ISO 3166-1 country-code lookups used when building PayPal address objects.
 *
 * The table maps each ISO 3166-1 alpha-2 code to its alpha-3 and numeric
 * equivalents. PayPal REST address objects use the alpha-2 form.
 *
 * Source: ISO 3166-1 (https://www.iso.org/iso-3166-country-codes.html).
 * 
 */

namespace PayPalAdvancedCheckout\Api\Data;

class CountryCodes
{
    /**
     * alpha-2 => [alpha-3, numeric-3]
     */
    protected const ISO_3166_1 = [
        'AD' => ['AND', '020'], 'AE' => ['ARE', '784'], 'AF' => ['AFG', '004'], 'AG' => ['ATG', '028'],
        'AI' => ['AIA', '660'], 'AL' => ['ALB', '008'], 'AM' => ['ARM', '051'], 'AO' => ['AGO', '024'],
        'AQ' => ['ATA', '010'], 'AR' => ['ARG', '032'], 'AS' => ['ASM', '016'], 'AT' => ['AUT', '040'],
        'AU' => ['AUS', '036'], 'AW' => ['ABW', '533'], 'AX' => ['ALA', '248'], 'AZ' => ['AZE', '031'],
        'BA' => ['BIH', '070'], 'BB' => ['BRB', '052'], 'BD' => ['BGD', '050'], 'BE' => ['BEL', '056'],
        'BF' => ['BFA', '854'], 'BG' => ['BGR', '100'], 'BH' => ['BHR', '048'], 'BI' => ['BDI', '108'],
        'BJ' => ['BEN', '204'], 'BL' => ['BLM', '652'], 'BM' => ['BMU', '060'], 'BN' => ['BRN', '096'],
        'BO' => ['BOL', '068'], 'BQ' => ['BES', '535'], 'BR' => ['BRA', '076'], 'BS' => ['BHS', '044'],
        'BT' => ['BTN', '064'], 'BV' => ['BVT', '074'], 'BW' => ['BWA', '072'], 'BY' => ['BLR', '112'],
        'BZ' => ['BLZ', '084'], 'CA' => ['CAN', '124'], 'CC' => ['CCK', '166'], 'CD' => ['COD', '180'],
        'CF' => ['CAF', '140'], 'CG' => ['COG', '178'], 'CH' => ['CHE', '756'], 'CI' => ['CIV', '384'],
        'CK' => ['COK', '184'], 'CL' => ['CHL', '152'], 'CM' => ['CMR', '120'], 'CN' => ['CHN', '156'],
        'CO' => ['COL', '170'], 'CR' => ['CRI', '188'], 'CU' => ['CUB', '192'], 'CV' => ['CPV', '132'],
        'CW' => ['CUW', '531'], 'CX' => ['CXR', '162'], 'CY' => ['CYP', '196'], 'CZ' => ['CZE', '203'],
        'DE' => ['DEU', '276'], 'DJ' => ['DJI', '262'], 'DK' => ['DNK', '208'], 'DM' => ['DMA', '212'],
        'DO' => ['DOM', '214'], 'DZ' => ['DZA', '012'], 'EC' => ['ECU', '218'], 'EE' => ['EST', '233'],
        'EG' => ['EGY', '818'], 'EH' => ['ESH', '732'], 'ER' => ['ERI', '232'], 'ES' => ['ESP', '724'],
        'ET' => ['ETH', '231'], 'FI' => ['FIN', '246'], 'FJ' => ['FJI', '242'], 'FK' => ['FLK', '238'],
        'FM' => ['FSM', '583'], 'FO' => ['FRO', '234'], 'FR' => ['FRA', '250'], 'GA' => ['GAB', '266'],
        'GB' => ['GBR', '826'], 'GD' => ['GRD', '308'], 'GE' => ['GEO', '268'], 'GF' => ['GUF', '254'],
        'GG' => ['GGY', '831'], 'GH' => ['GHA', '288'], 'GI' => ['GIB', '292'], 'GL' => ['GRL', '304'],
        'GM' => ['GMB', '270'], 'GN' => ['GIN', '324'], 'GP' => ['GLP', '312'], 'GQ' => ['GNQ', '226'],
        'GR' => ['GRC', '300'], 'GS' => ['SGS', '239'], 'GT' => ['GTM', '320'], 'GU' => ['GUM', '316'],
        'GW' => ['GNB', '624'], 'GY' => ['GUY', '328'], 'HK' => ['HKG', '344'], 'HM' => ['HMD', '334'],
        'HN' => ['HND', '340'], 'HR' => ['HRV', '191'], 'HT' => ['HTI', '332'], 'HU' => ['HUN', '348'],
        'ID' => ['IDN', '360'], 'IE' => ['IRL', '372'], 'IL' => ['ISR', '376'], 'IM' => ['IMN', '833'],
        'IN' => ['IND', '356'], 'IO' => ['IOT', '086'], 'IQ' => ['IRQ', '368'], 'IR' => ['IRN', '364'],
        'IS' => ['ISL', '352'], 'IT' => ['ITA', '380'], 'JE' => ['JEY', '832'], 'JM' => ['JAM', '388'],
        'JO' => ['JOR', '400'], 'JP' => ['JPN', '392'], 'KE' => ['KEN', '404'], 'KG' => ['KGZ', '417'],
        'KH' => ['KHM', '116'], 'KI' => ['KIR', '296'], 'KM' => ['COM', '174'], 'KN' => ['KNA', '659'],
        'KP' => ['PRK', '408'], 'KR' => ['KOR', '410'], 'KW' => ['KWT', '414'], 'KY' => ['CYM', '136'],
        'KZ' => ['KAZ', '398'], 'LA' => ['LAO', '418'], 'LB' => ['LBN', '422'], 'LC' => ['LCA', '662'],
        'LI' => ['LIE', '438'], 'LK' => ['LKA', '144'], 'LR' => ['LBR', '430'], 'LS' => ['LSO', '426'],
        'LT' => ['LTU', '440'], 'LU' => ['LUX', '442'], 'LV' => ['LVA', '428'], 'LY' => ['LBY', '434'],
        'MA' => ['MAR', '504'], 'MC' => ['MCO', '492'], 'MD' => ['MDA', '498'], 'ME' => ['MNE', '499'],
        'MF' => ['MAF', '663'], 'MG' => ['MDG', '450'], 'MH' => ['MHL', '584'], 'MK' => ['MKD', '807'],
        'ML' => ['MLI', '466'], 'MM' => ['MMR', '104'], 'MN' => ['MNG', '496'], 'MO' => ['MAC', '446'],
        'MP' => ['MNP', '580'], 'MQ' => ['MTQ', '474'], 'MR' => ['MRT', '478'], 'MS' => ['MSR', '500'],
        'MT' => ['MLT', '470'], 'MU' => ['MUS', '480'], 'MV' => ['MDV', '462'], 'MW' => ['MWI', '454'],
        'MX' => ['MEX', '484'], 'MY' => ['MYS', '458'], 'MZ' => ['MOZ', '508'], 'NA' => ['NAM', '516'],
        'NC' => ['NCL', '540'], 'NE' => ['NER', '562'], 'NF' => ['NFK', '574'], 'NG' => ['NGA', '566'],
        'NI' => ['NIC', '558'], 'NL' => ['NLD', '528'], 'NO' => ['NOR', '578'], 'NP' => ['NPL', '524'],
        'NR' => ['NRU', '520'], 'NU' => ['NIU', '570'], 'NZ' => ['NZL', '554'], 'OM' => ['OMN', '512'],
        'PA' => ['PAN', '591'], 'PE' => ['PER', '604'], 'PF' => ['PYF', '258'], 'PG' => ['PNG', '598'],
        'PH' => ['PHL', '608'], 'PK' => ['PAK', '586'], 'PL' => ['POL', '616'], 'PM' => ['SPM', '666'],
        'PN' => ['PCN', '612'], 'PR' => ['PRI', '630'], 'PS' => ['PSE', '275'], 'PT' => ['PRT', '620'],
        'PW' => ['PLW', '585'], 'PY' => ['PRY', '600'], 'QA' => ['QAT', '634'], 'RE' => ['REU', '638'],
        'RO' => ['ROU', '642'], 'RS' => ['SRB', '688'], 'RU' => ['RUS', '643'], 'RW' => ['RWA', '646'],
        'SA' => ['SAU', '682'], 'SB' => ['SLB', '090'], 'SC' => ['SYC', '690'], 'SD' => ['SDN', '729'],
        'SE' => ['SWE', '752'], 'SG' => ['SGP', '702'], 'SH' => ['SHN', '654'], 'SI' => ['SVN', '705'],
        'SJ' => ['SJM', '744'], 'SK' => ['SVK', '703'], 'SL' => ['SLE', '694'], 'SM' => ['SMR', '674'],
        'SN' => ['SEN', '686'], 'SO' => ['SOM', '706'], 'SR' => ['SUR', '740'], 'SS' => ['SSD', '728'],
        'ST' => ['STP', '678'], 'SV' => ['SLV', '222'], 'SX' => ['SXM', '534'], 'SY' => ['SYR', '760'],
        'SZ' => ['SWZ', '748'], 'TC' => ['TCA', '796'], 'TD' => ['TCD', '148'], 'TF' => ['ATF', '260'],
        'TG' => ['TGO', '768'], 'TH' => ['THA', '764'], 'TJ' => ['TJK', '762'], 'TK' => ['TKL', '772'],
        'TL' => ['TLS', '626'], 'TM' => ['TKM', '795'], 'TN' => ['TUN', '788'], 'TO' => ['TON', '776'],
        'TR' => ['TUR', '792'], 'TT' => ['TTO', '780'], 'TV' => ['TUV', '798'], 'TW' => ['TWN', '158'],
        'TZ' => ['TZA', '834'], 'UA' => ['UKR', '804'], 'UG' => ['UGA', '800'], 'UM' => ['UMI', '581'],
        'US' => ['USA', '840'], 'UY' => ['URY', '858'], 'UZ' => ['UZB', '860'], 'VA' => ['VAT', '336'],
        'VC' => ['VCT', '670'], 'VE' => ['VEN', '862'], 'VG' => ['VGB', '092'], 'VI' => ['VIR', '850'],
        'VN' => ['VNM', '704'], 'VU' => ['VUT', '548'], 'WF' => ['WLF', '876'], 'WS' => ['WSM', '882'],
        'YE' => ['YEM', '887'], 'YT' => ['MYT', '175'], 'ZA' => ['ZAF', '710'], 'ZM' => ['ZMB', '894'],
        'ZW' => ['ZWE', '716'],
    ];

    /**
     * Alpha-2 codes that this plugin does not send to PayPal as a buyer
     * country: comprehensively sanctioned territories and areas with no
     * permanent population. Stores can still ship there with another
     * payment method; the PayPal modules treat them as unsupported.
     */
    protected const NOT_ACCEPTED = ['AQ', 'BV', 'CU', 'HM', 'IR', 'KP', 'SY', 'TF', 'UM'];

    /**
     * Legacy or alternate alpha-2 values that some Zen Cart country tables
     * still carry, mapped to the current ISO value.
     */
    protected const ALIASES = [
        'UK' => 'GB',   // exceptionally reserved for the United Kingdom
        'EL' => 'GR',   // EU shorthand for Greece
        'FX' => 'FR',   // former "Metropolitan France"
        'TP' => 'TL',   // former East Timor
        'ZR' => 'CD',   // former Zaire
        'YU' => 'RS',   // former Yugoslavia
        'CS' => 'RS',   // former Serbia and Montenegro
        'AN' => 'CW',   // former Netherlands Antilles
    ];

    /**
     * Convert a store's ISO alpha-2 (or alpha-3) country code into the
     * alpha-2 value PayPal expects. Returns an empty string when the code is
     * unknown or is not accepted by these modules, so callers can test
     * `=== ''` to detect an unsupported country.
     */
    public static function convertCountryCode(?string $country_code): string
    {
        $alpha2 = self::normalize($country_code);
        if ($alpha2 === '' || in_array($alpha2, self::NOT_ACCEPTED, true)) {
            return '';
        }
        // Zen Cart's China country record uses 'CH'; PayPal REST expects 'C2'.
        if ($alpha2 === 'CH') {
            return 'C2';
        }
        return $alpha2;
    }

    /**
     * True when the country can be sent to PayPal.
     */
    public static function isSupported(?string $country_code): bool
    {
        return self::convertCountryCode($country_code) !== '';
    }

    /**
     * Alpha-3 code for an alpha-2 (or alpha-3) input; empty when unknown.
     */
    public static function toAlpha3(?string $country_code): string
    {
        $alpha2 = self::normalize($country_code);
        return ($alpha2 === '') ? '' : self::ISO_3166_1[$alpha2][0];
    }

    /**
     * Three-digit numeric code (as a string, leading zeros kept); empty when unknown.
     */
    public static function toNumeric(?string $country_code): string
    {
        $alpha2 = self::normalize($country_code);
        return ($alpha2 === '') ? '' : self::ISO_3166_1[$alpha2][1];
    }

    /**
     * Alpha-2 code for a numeric-3 code such as "124" or 124; empty when unknown.
     */
    public static function fromNumeric($numeric_code): string
    {
        $numeric = str_pad((string)(int)$numeric_code, 3, '0', STR_PAD_LEFT);
        foreach (self::ISO_3166_1 as $alpha2 => $codes) {
            if ($codes[1] === $numeric) {
                return $alpha2;
            }
        }
        return '';
    }

    /**
     * Reduce an alpha-2/alpha-3/alias input to a known alpha-2 code, or ''.
     */
    protected static function normalize(?string $country_code): string
    {
        $code = strtoupper(trim((string)$country_code));
        if ($code === '') {
            return '';
        }

        if (strlen($code) === 2) {
            $code = self::ALIASES[$code] ?? $code;
            return isset(self::ISO_3166_1[$code]) ? $code : '';
        }

        if (strlen($code) === 3) {
            if (ctype_digit($code)) {
                return self::fromNumeric($code);
            }
            foreach (self::ISO_3166_1 as $alpha2 => $codes) {
                if ($codes[0] === $code) {
                    return $alpha2;
                }
            }
        }

        return '';
    }
}
