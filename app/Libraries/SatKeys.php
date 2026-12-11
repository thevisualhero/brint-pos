<?php

namespace App\Libraries;

/**
 * Format checks for the SAT CFDI 4.0 keys stored on items and customers. These are structural checks only;
 * membership in the official catalogs (c_ClaveProdServ, c_ClaveUnidad) is verified separately.
 */
class SatKeys
{
    public const GENERIC_CLAVE_PROD_SERV = '01010101';
    public const OBJETO_IMP_VALUES       = ['01', '02', '03', '04', '05', '06', '07', '08'];
    public const DEFAULT_OBJETO_IMP      = '02';
    public const GENERIC_RFC             = 'XAXX010101000';

    // Official SAT catalog descriptions (c_RegimenFiscal, c_UsoCFDI); they are identifiers, not UI copy.
    public const REGIMEN_FISCAL = [
        '601' => 'General de Ley Personas Morales',
        '603' => 'Personas Morales con Fines no Lucrativos',
        '605' => 'Sueldos y Salarios e Ingresos Asimilados a Salarios',
        '606' => 'Arrendamiento',
        '607' => 'Régimen de Enajenación o Adquisición de Bienes',
        '608' => 'Demás ingresos',
        '610' => 'Residentes en el Extranjero sin Establecimiento Permanente en México',
        '611' => 'Ingresos por Dividendos (socios y accionistas)',
        '612' => 'Personas Físicas con Actividades Empresariales y Profesionales',
        '614' => 'Ingresos por intereses',
        '615' => 'Régimen de los ingresos por obtención de premios',
        '616' => 'Sin obligaciones fiscales',
        '620' => 'Sociedades Cooperativas de Producción que optan por diferir sus ingresos',
        '621' => 'Incorporación Fiscal',
        '622' => 'Actividades Agrícolas, Ganaderas, Silvícolas y Pesqueras',
        '623' => 'Opcional para Grupos de Sociedades',
        '624' => 'Coordinados',
        '625' => 'Régimen de las Actividades Empresariales con ingresos a través de Plataformas Tecnológicas',
        '626' => 'Régimen Simplificado de Confianza',
    ];
    public const USO_CFDI = [
        'G01'  => 'Adquisición de mercancías',
        'G02'  => 'Devoluciones, descuentos o bonificaciones',
        'G03'  => 'Gastos en general',
        'I01'  => 'Construcciones',
        'I02'  => 'Mobiliario y equipo de oficina por inversiones',
        'I03'  => 'Equipo de transporte',
        'I04'  => 'Equipo de computo y accesorios',
        'I05'  => 'Dados, troqueles, moldes, matrices y herramental',
        'I06'  => 'Comunicaciones telefónicas',
        'I07'  => 'Comunicaciones satelitales',
        'I08'  => 'Otra maquinaria y equipo',
        'D01'  => 'Honorarios médicos, dentales y gastos hospitalarios',
        'D02'  => 'Gastos médicos por incapacidad o discapacidad',
        'D03'  => 'Gastos funerales',
        'D04'  => 'Donativos',
        'D05'  => 'Intereses reales efectivamente pagados por créditos hipotecarios',
        'D06'  => 'Aportaciones voluntarias al SAR',
        'D07'  => 'Primas por seguros de gastos médicos',
        'D08'  => 'Gastos de transportación escolar obligatoria',
        'D09'  => 'Depósitos en cuentas para el ahorro, primas que tengan como base planes de pensiones',
        'D10'  => 'Pagos por servicios educativos (colegiaturas)',
        'S01'  => 'Sin efectos fiscales',
        'CP01' => 'Pagos',
        'CN01' => 'Nómina',
    ];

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

    /**
     * Dropdown options for a SAT catalog, led by an empty choice so nothing is preselected.
     */
    public static function catalogOptions(array $catalog): array
    {
        $options = ['' => ''];

        foreach ($catalog as $code => $description) {
            $options[$code] = $code . ' - ' . $description;
        }

        return $options;
    }

    public static function isValidRfc(string $rfc): bool
    {
        return preg_match('/^[A-ZÑ&]{3,4}\d{6}[A-Z\d]{3}$/u', $rfc) === 1 && $rfc !== self::GENERIC_RFC;
    }

    public static function isValidCodigoPostal(string $codigoPostal): bool
    {
        return preg_match('/^\d{5}$/', $codigoPostal) === 1;
    }

    /**
     * A customer's fiscal profile is all-or-nothing: customers who never ask for an invoice leave it
     * empty, but once any SAT field is filled every field must be present and well formed.
     *
     * @return list<string>
     */
    public static function invalidCustomerFields(string $rfc, string $razonSocial, string $regimenFiscal, string $codigoPostal, string $usoCfdi): array
    {
        if ($razonSocial === '' && $regimenFiscal === '' && $codigoPostal === '' && $usoCfdi === '') {
            return [];
        }

        $checks = [
            'sat_rfc'            => self::isValidRfc($rfc),
            'sat_razon_social'   => $razonSocial !== '',
            'sat_regimen_fiscal' => array_key_exists($regimenFiscal, self::REGIMEN_FISCAL),
            'sat_codigo_postal'  => self::isValidCodigoPostal($codigoPostal),
            'sat_uso_cfdi'       => array_key_exists($usoCfdi, self::USO_CFDI),
        ];

        return array_keys(array_filter($checks, static fn (bool $isValid): bool => !$isValid));
    }
}
