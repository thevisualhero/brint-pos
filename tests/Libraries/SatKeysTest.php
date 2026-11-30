<?php

namespace Tests\Libraries;

use App\Libraries\SatKeys;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * @internal
 */
final class SatKeysTest extends CIUnitTestCase
{
    public function testIsValidClaveProdServAcceptsEightDigitKey(): void
    {
        $this->assertTrue(SatKeys::isValidClaveProdServ('44103103'));
    }

    public function testIsValidClaveProdServRejectsGenericKey(): void
    {
        $this->assertFalse(SatKeys::isValidClaveProdServ('01010101'));
    }

    public function testIsValidClaveProdServRejectsMalformedKeys(): void
    {
        foreach (['S-01', 'LO-77', '4410310', '441031031', '4410310A', ''] as $clave) {
            $this->assertFalse(SatKeys::isValidClaveProdServ($clave), $clave);
        }
    }

    public function testIsValidClaveUnidadAcceptsCatalogShapedKeys(): void
    {
        foreach (['H87', 'E48', 'KGM', 'XBX', 'EA'] as $clave) {
            $this->assertTrue(SatKeys::isValidClaveUnidad($clave), $clave);
        }
    }

    public function testIsValidClaveUnidadRejectsMalformedKeys(): void
    {
        foreach (['h87', 'PIEZA', 'H-8', ''] as $clave) {
            $this->assertFalse(SatKeys::isValidClaveUnidad($clave), $clave);
        }
    }

    public function testIsValidObjetoImpRejectsValuesOutsideCatalog(): void
    {
        $this->assertTrue(SatKeys::isValidObjetoImp('02'));
        $this->assertFalse(SatKeys::isValidObjetoImp('2'));
        $this->assertFalse(SatKeys::isValidObjetoImp('09'));
    }

    public function testInvalidFieldsAcceptsEmptyValuesWhenNotRequired(): void
    {
        $this->assertSame([], SatKeys::invalidFields('', '', '', false));
    }

    public function testInvalidFieldsRequiresAllFieldsWhenEnforced(): void
    {
        $this->assertSame(
            ['sat_clave_prod_serv', 'sat_clave_unidad', 'sat_objeto_imp'],
            SatKeys::invalidFields('', '', '', true),
        );
    }

    public function testInvalidFieldsRejectsMalformedValuesEvenWhenNotRequired(): void
    {
        $this->assertSame(['sat_clave_prod_serv'], SatKeys::invalidFields('01010101', 'H87', '02', false));
    }
}
