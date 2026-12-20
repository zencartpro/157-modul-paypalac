<?php
/**
 * PayPal Advanced Checkout for Zen Cart German 1.5.7k
 * Zen Cart German Specific (zencartpro adaptations) 
 * Zen Cart German Version - www.zen-cart-pro.at
 * @copyright Copyright 2026 Numinix (www.numinix.com)
 * @copyright Copyright 2026 PayPal Advanced Checkout contributors
 * @copyright Copyright 2003-2026 Zen Cart Development Team 
 * @license https://www.zen-cart-pro.at/license/3_0.txt GNU General Public License V3.0
 * @version $Id: PayPalShippingCarriers.php 2026-12-20 17:15:14Z webchills $
 */
/**
 * Maps the carrier names a store uses (for example the CARRIER_NAME_n values of
 * a package-tracking add-on) to the carrier enumerations accepted by PayPal's
 * Tracking API.
 *
 * Carrier enumerations: https://developer.paypal.com/docs/tracking/reference/carriers/
 * (linked from https://developer.paypal.com/docs/api/tracking/v1/).
 * Any carrier without a match is sent as OTHER together with its display name
 * in carrier_name_other. 
 */

namespace PayPalAdvancedCheckout\Common;

class PayPalShippingCarriers
{
    public const OTHER = 'OTHER';

    /**
     * Commonly used PayPal carrier enumerations, keyed by the enumeration with
     * a human-readable label as the value.
     */
    public const CARRIERS = [
        'UPS' => 'United Parcel Service',
        'UPS_FREIGHT' => 'UPS Freight',
        'UPS_MAIL_INNOVATIONS' => 'UPS Mail Innovations',
        'USPS' => 'United States Postal Service',
        'FEDEX' => 'FedEx',
        'DHL' => 'DHL Express',
        'DHL_GLOBAL_MAIL' => 'DHL eCommerce',
        'DE_DHL' => 'DHL Germany',
        'NLD_DHL' => 'DHL Netherlands',
        'DPD' => 'DPD',
        'DPD_FR' => 'DPD France',
        'ONTRAC' => 'OnTrac',
        'CA_CANADA_POST' => 'Canada Post',
        'CANPAR' => 'Canpar',
        'PUROLATOR' => 'Purolator',
        'LOOMIS_EXPRESS' => 'Loomis Express',
        'DAYROSS' => 'Day & Ross',
        'ICSCOURIER' => 'ICS Courier',
        'ROYAL_MAIL' => 'Royal Mail',
        'PARCELFORCE' => 'Parcelforce',
        'HERMES' => 'Evri (Hermes UK)',
        'UK_YODEL' => 'Yodel',
        'TNT_UK' => 'TNT UK',
        'AU_AU_POST' => 'Australia Post',
        'AUS_STARTRACK' => 'StarTrack',
        'ARAMEX' => 'Aramex',
        'ARAMEX_AU' => 'Aramex Australia',
        'NZ_NZ_POST' => 'New Zealand Post',
        'FR_COLIS' => 'Colissimo',
        'LA_POSTE_SUIVI' => 'La Poste',
        'CHRONOPOST_FR' => 'Chronopost',
        'IT_POSTE_ITALIA' => 'Poste Italiane',
        'BRT_IT' => 'BRT',
        'POSTNL_INTERNATIONAL' => 'PostNL International',
        'JPN_JAPAN_POST' => 'Japan Post',
        'CN_CHINA_POST_EMS' => 'China Post',
        'INDIA_POST' => 'India Post',
        'BLUEDART' => 'Blue Dart',
        'POSTEN_NORGE' => 'Posten Norge',
        'SWE_POSTNORD' => 'PostNord Sweden',
        'BEL_BELGIUM_POST' => 'Belgium Post',
        'POST_LUXEMBOURG' => 'Post Luxembourg',
        'RUSSIAN_POST' => 'Russian Post',
        self::OTHER => 'Other',
    ];

    /**
     * Normalized store-side names (see normalize()) => PayPal enumeration.
     */
    protected const ALIASES = [
        'UPS' => 'UPS',
        'UNITEDPARCELSERVICE' => 'UPS',
        'USPS' => 'USPS',
        'USPOSTALSERVICE' => 'USPS',
        'UNITEDSTATESPOSTALSERVICE' => 'USPS',
        'FEDEX' => 'FEDEX',
        'FEDERALEXPRESS' => 'FEDEX',
        'DHL' => 'DHL',
        'DHLEXPRESS' => 'DHL',
        'DHLECOMMERCE' => 'DHL_GLOBAL_MAIL',
        'DHLGLOBALMAIL' => 'DHL_GLOBAL_MAIL',
        'DPD' => 'DPD',
        'ONTRAC' => 'ONTRAC',
        'CANADAPOST' => 'CA_CANADA_POST',
        'POSTESCANADA' => 'CA_CANADA_POST',
        'CANPAR' => 'CANPAR',
        'PUROLATOR' => 'PUROLATOR',
        'LOOMIS' => 'LOOMIS_EXPRESS',
        'LOOMISEXPRESS' => 'LOOMIS_EXPRESS',
        'DAYROSS' => 'DAYROSS',
        'DAYANDROSS' => 'DAYROSS',
        'ICS' => 'ICSCOURIER',
        'ICSCOURIER' => 'ICSCOURIER',
        'ROYALMAIL' => 'ROYAL_MAIL',
        'PARCELFORCE' => 'PARCELFORCE',
        'EVRI' => 'HERMES',
        'HERMES' => 'HERMES',
        'YODEL' => 'UK_YODEL',
        'TNT' => 'TNT_UK',
        'AUSTRALIAPOST' => 'AU_AU_POST',
        'AUSPOST' => 'AU_AU_POST',
        'STARTRACK' => 'AUS_STARTRACK',
        'ARAMEX' => 'ARAMEX',
        'FASTWAY' => 'ARAMEX_AU',
        'NZPOST' => 'NZ_NZ_POST',
        'NEWZEALANDPOST' => 'NZ_NZ_POST',
        'COLISSIMO' => 'FR_COLIS',
        'LAPOSTE' => 'LA_POSTE_SUIVI',
        'CHRONOPOST' => 'CHRONOPOST_FR',
        'POSTEITALIANE' => 'IT_POSTE_ITALIA',
        'BRT' => 'BRT_IT',
        'BARTOLINI' => 'BRT_IT',
        'POSTNL' => 'POSTNL_INTERNATIONAL',
        'JAPANPOST' => 'JPN_JAPAN_POST',
        'CHINAPOST' => 'CN_CHINA_POST_EMS',
        'INDIAPOST' => 'INDIA_POST',
        'BLUEDART' => 'BLUEDART',
        'POSTEN' => 'POSTEN_NORGE',
        'POSTENNORGE' => 'POSTEN_NORGE',
        'POSTNORD' => 'SWE_POSTNORD',
        'BPOST' => 'BEL_BELGIUM_POST',
        'BELGIUMPOST' => 'BEL_BELGIUM_POST',
        'RUSSIANPOST' => 'RUSSIAN_POST',
        'OTHER' => self::OTHER,
    ];

    /**
     * Returns the PayPal carrier enumeration for a store carrier name, or OTHER
     * when the name is not recognized. A value that already is one of the
     * enumerations in CARRIERS is returned as-is.
     */
    public static function getCarrierCode(?string $carrierName): string
    {
        $carrierName = trim((string)$carrierName);
        if ($carrierName === '') {
            return self::OTHER;
        }

        $upper = strtoupper($carrierName);
        if (isset(self::CARRIERS[$upper])) {
            return $upper;
        }

        $key = self::normalize($carrierName);
        return self::ALIASES[$key] ?? self::OTHER;
    }

    public static function isKnownCarrier(?string $carrierName): bool
    {
        return self::getCarrierCode($carrierName) !== self::OTHER;
    }

    public static function getCarrierLabel(string $carrierCode): string
    {
        return self::CARRIERS[strtoupper($carrierCode)] ?? $carrierCode;
    }

    /**
     * Upper-cases a name and strips everything but letters and digits, so
     * "Canada Post", "canada-post" and "CANADA_POST" share one key.
     */
    protected static function normalize(string $name): string
    {
        $name = str_replace('&', 'AND', strtoupper($name));
        return preg_replace('/[^A-Z0-9]/', '', $name) ?? '';
    }
}
