<?php

declare(strict_types=1);

namespace App\Services;

/**
 * Province → Region lookup using PSGC codes.
 * Data sourced from resources/js/data/provinces.json.
 */
class PsccRegionLookup
{
    /** @var array<string, string> province_name (lowercase) => region_code */
    private static array $provinceToRegion = [
        'metro manila' => '13',
        'abra' => '14',
        'benguet' => '14',
        'ifugao' => '14',
        'kalinga' => '14',
        'mountain province' => '14',
        'apayao' => '14',
        'baguio city' => '14',
        'ilocos norte' => '01',
        'ilocos sur' => '01',
        'la union' => '01',
        'pangasinan' => '01',
        'batanes' => '02',
        'cagayan' => '02',
        'isabela' => '02',
        'nueva vizcaya' => '02',
        'quirino' => '02',
        'santiago city' => '02',
        'tuguegarao city' => '02',
        'aurora' => '03',
        'bataan' => '03',
        'bulacan' => '03',
        'nueva ecija' => '03',
        'pampanga' => '03',
        'tarlac' => '03',
        'zambales' => '03',
        'angeles city' => '03',
        'olongapo city' => '03',
        'batangas' => '04',
        'cavite' => '04',
        'laguna' => '04',
        'quezon' => '04',
        'rizal' => '04',
        'lucena city' => '04',
        'marinduque' => '17',
        'occidental mindoro' => '17',
        'oriental mindoro' => '17',
        'palawan' => '17',
        'romblon' => '17',
        'puerto princesa city' => '17',
        'albay' => '05',
        'camarines norte' => '05',
        'camarines sur' => '05',
        'catanduanes' => '05',
        'masbate' => '05',
        'sorsogon' => '05',
        'naga city' => '05',
        'legazpi city' => '05',
        'aklan' => '06',
        'antique' => '06',
        'capiz' => '06',
        'guimaras' => '06',
        'iloilo' => '06',
        'negros occidental' => '06',
        'bacolod city' => '06',
        'iloilo city' => '06',
        'roxs city' => '06',
        'bohol' => '07',
        'cebu' => '07',
        'negros oriental' => '07',
        'siquijor' => '07',
        'cebu city' => '07',
        'lapu-lapu city' => '07',
        'mandaue city' => '07',
        'biliran' => '08',
        'eastern samar' => '08',
        'league' => '08',
        'northern samar' => '08',
        'samar' => '08',
        'southern leyte' => '08',
        'tacloban city' => '08',
        'ormoc city' => '08',
        'zamboanga del norte' => '09',
        'zamboanga del sur' => '09',
        'zamboanga sibugay' => '09',
        'zamboanga city' => '09',
        'isabela city' => '09',
        'bukidnon' => '10',
        'camiguin' => '10',
        'lanao del norte' => '10',
        'misamis occidental' => '10',
        'misamis oriental' => '10',
        'cagayan de oro city' => '10',
        'iligan city' => '10',
        'davao de oro' => '11',
        'davao del norte' => '11',
        'davao del sur' => '11',
        'davao occidental' => '11',
        'davao oriental' => '11',
        'davao city' => '11',
        'north cotabato' => '12',
        'sarangani' => '12',
        'south cotabato' => '12',
        'sultan kudarat' => '12',
        'general santos city' => '12',
        'koronadal city' => '12',
        'agusan del norte' => '16',
        'agusan del sur' => '16',
        'dinagat islands' => '16',
        'surigao del norte' => '16',
        'surigao del sur' => '16',
        'butuan city' => '16',
        'surigao city' => '16',
        'basilan' => '15',
        'lanao del sur' => '15',
        'maguindanao del norte' => '15',
        'maguindanao del sur' => '15',
        'sulu' => '15',
        'tawi-tawi' => '15',
        'cotabato city' => '15',
        'marawi city' => '15',
    ];

    /** @var array<string, string> region_code => region_name */
    private static array $regionNames = [
        '01' => 'Region I (Ilocos Region)',
        '02' => 'Region II (Cagayan Valley)',
        '03' => 'Region III (Central Luzon)',
        '04' => 'Region IV-A (CALABARZON)',
        '17' => 'Region IV-B (MIMAROPA)',
        '05' => 'Region V (Bicol Region)',
        '06' => 'Region VI (Western Visayas)',
        '07' => 'Region VII (Central Visayas)',
        '08' => 'Region VIII (Eastern Visayas)',
        '09' => 'Region IX (Zamboanga Peninsula)',
        '10' => 'Region X (Northern Mindanao)',
        '11' => 'Region XI (Davao Region)',
        '12' => 'Region XII (SOCCSKSARGEN)',
        '16' => 'Region XIII (Caraga)',
        '13' => 'NCR (National Capital Region)',
        '14' => 'CAR (Cordillera Administrative Region)',
        '15' => 'BARMM (Bangsamoro Autonomous Region in Muslim Mindanao)',
    ];

    /**
     * Get region code from province name (case-insensitive).
     */
    public static function getRegionCode(string $province): ?string
    {
        $key = mb_strtolower(trim($province));

        return self::$provinceToRegion[$key] ?? null;
    }

    /**
     * Get region name from region code.
     */
    public static function getRegionName(string $regionCode): ?string
    {
        return self::$regionNames[$regionCode] ?? null;
    }

    /**
     * Get region code and name from province name.
     */
    public static function getRegionFromProvince(string $province): ?array
    {
        $code = self::getRegionCode($province);
        if ($code === null) {
            return null;
        }

        return ['code' => $code, 'name' => self::getRegionName($code)];
    }
}
