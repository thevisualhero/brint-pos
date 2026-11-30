<?php

namespace App\Libraries;

/**
 * Format checks for the SAT CFDI 4.0 product keys stored on items. These are structural checks only;
 * membership in the official catalogs (c_ClaveProdServ, c_ClaveUnidad) is verified separately.
 */
class SatKeys
{
    public const GENERIC_CLAVE_PROD_SERV = '01010101';
    public const OBJETO_IMP_VALUES       = ['01', '02', '03', '04', '05', '06', '07', '08'];
    public const DEFAULT_OBJETO_IMP      = '02';

    public static function isValidClaveProdServ(string $clave): bool
    {
        return preg_match('/^\d{8}$/', $clave) === 1 && $clave !== self::GENERIC_CLAVE_PROD_SERV;
    }

    public static function isValidClaveUnidad(string $clave): bool
    {
        return preg_match('/^[A-Z0-9]{1,3}$/', $clave) === 1;
    }

    public static function isValidObjetoImp(string $objetoImp): bool
    {
        return in_array($objetoImp, self::OBJETO_IMP_VALUES, true);
    }

    /**
     * Returns the field names that fail validation. Empty values are only reported when $required is
     * true, so stores that have not enabled SAT enforcement can keep saving items without keys.
     *
     * @return list<string>
     */
    public static function invalidFields(string $claveProdServ, string $claveUnidad, string $objetoImp, bool $required): array
    {
        $checks = [
            'sat_clave_prod_serv' => [$claveProdServ, self::isValidClaveProdServ(...)],
            'sat_clave_unidad'    => [$claveUnidad, self::isValidClaveUnidad(...)],
            'sat_objeto_imp'      => [$objetoImp, self::isValidObjetoImp(...)],
        ];

        $invalid = [];

        foreach ($checks as $field => [$value, $isValid]) {
            if ($value === '' ? $required : !$isValid($value)) {
                $invalid[] = $field;
            }
        }

        return $invalid;
    }
}
