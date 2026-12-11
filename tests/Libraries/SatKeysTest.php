<?php

namespace Tests\Libraries;

use App\Libraries\SatKeys;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * @internal
 */
final class SatKeysTest extends CIUnitTestCase
{
    public function testIsValidClaveProdServ_AcceptsEightDigitKey(): void
    {
        $this->assertTrue(SatKeys::isValidClaveProdServ('44103103'));
    }

    public function testIsValidClaveProdServ_RejectsGenericKey(): void
    {
        $this->assertFalse(SatKeys::isValidClaveProdServ('01010101'));
    }

    public function testIsValidClaveProdServ_RejectsMalformedKeys(): void
    {
        foreach (['S-01', 'LO-77', '4410310', '441031031', '4410310A', ''] as $clave) {
            $this->assertFalse(SatKeys::isValidClaveProdServ($clave), $clave);
        }
    }

    public function testIsValidClaveUnidad_AcceptsCatalogShapedKeys(): void
    {
        foreach (['H87', 'E48', 'KGM', 'XBX', 'EA'] as $clave) {
            $this->assertTrue(SatKeys::isValidClaveUnidad($clave), $clave);
        }
    }

    public function testIsValidClaveUnidad_RejectsMalformedKeys(): void
    {
        foreach (['h87', 'PIEZA', 'H-8', ''] as $clave) {
            $this->assertFalse(SatKeys::isValidClaveUnidad($clave), $clave);
        }
    }

    public function testIsValidObjetoImp_RejectsValuesOutsideCatalog(): void
    {
        $this->assertTrue(SatKeys::isValidObjetoImp('02'));
        $this->assertFalse(SatKeys::isValidObjetoImp('2'));
        $this->assertFalse(SatKeys::isValidObjetoImp('09'));
    }

    public function testInvalidFields_AcceptsEmptyValuesWhenNotRequired(): void
    {
        $this->assertSame([], SatKeys::invalidFields('', '', '', false));
    }

    public function testInvalidFields_RequiresAllFieldsWhenEnforced(): void
    {
        $this->assertSame(
            ['sat_clave_prod_serv', 'sat_clave_unidad', 'sat_objeto_imp'],
            SatKeys::invalidFields('', '', '', true),
        );
    }

    public function testInvalidFields_RejectsMalformedValuesEvenWhenNotRequired(): void
    {
        $this->assertSame(['sat_clave_prod_serv'], SatKeys::invalidFields('01010101', 'H87', '02', false));
    }

    public function testIsValidRfc_AcceptsPersonAndCompanyRfcs(): void
    {
        foreach (['GOME800101AB1', 'ABC010203XY9', 'ÑAÑ800101AB1', 'A&B010203XY9'] as $rfc) {
            $this->assertTrue(SatKeys::isValidRfc($rfc), $rfc);
        }
    }

    public function testIsValidRfc_RejectsGenericAndMalformedRfcs(): void
    {
        foreach (['XAXX010101000', 'gome800101ab1', 'GOME8001AB1', 'GOME800101AB12', ''] as $rfc) {
            $this->assertFalse(SatKeys::isValidRfc($rfc), $rfc);
        }
    }

    public function testInvalidCustomerFields_AcceptsCustomerWithoutFiscalProfile(): void
    {
        $this->assertSame([], SatKeys::invalidCustomerFields('GSTIN-123', '', '', '', ''));
    }

    public function testInvalidCustomerFields_RequiresCompleteProfileOnceStarted(): void
    {
        $this->assertSame(
            ['sat_rfc', 'sat_regimen_fiscal', 'sat_codigo_postal', 'sat_uso_cfdi'],
            SatKeys::invalidCustomerFields('', 'ANA GÓMEZ', '', '', '')
        );
    }

    public function testInvalidCustomerFields_RejectsValuesOutsideCatalogs(): void
    {
        $this->assertSame(
            ['sat_regimen_fiscal', 'sat_codigo_postal', 'sat_uso_cfdi'],
            SatKeys::invalidCustomerFields('GOME800101AB1', 'ANA GÓMEZ', '999', '7750', 'X01')
        );
    }

    public function testInvalidCustomerFields_AcceptsCompleteProfile(): void
    {
        $this->assertSame([], SatKeys::invalidCustomerFields('GOME800101AB1', 'ANA GÓMEZ', '612', '77500', 'G03'));
    }
}
