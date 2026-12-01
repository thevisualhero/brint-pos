<?php

namespace Tests\Libraries;

use App\Libraries\InvoiceRequestCode;
use CodeIgniter\Test\CIUnitTestCase;
use Config\Encryption;
use RuntimeException;

class InvoiceRequestCodeTest extends CIUnitTestCase
{
    private string $originalKey;

    protected function setUp(): void
    {
        parent::setUp();

        $this->originalKey = (string) config(Encryption::class)->key;
        config(Encryption::class)->key = 'invoice-request-test-key';
    }

    protected function tearDown(): void
    {
        config(Encryption::class)->key = $this->originalKey;

        parent::tearDown();
    }

    public function testForSale_AcceptsSaleIdAndReturnsStableUppercaseCode(): void
    {
        $code = InvoiceRequestCode::forSale(123);

        $this->assertMatchesRegularExpression('/^[0-9A-F]{8}$/', $code);
        $this->assertSame($code, InvoiceRequestCode::forSale(123));
        $this->assertNotSame($code, InvoiceRequestCode::forSale(124));
    }

    public function testForSale_RequiresEncryptionKey(): void
    {
        config(Encryption::class)->key = '';

        $this->expectException(RuntimeException::class);

        InvoiceRequestCode::forSale(123);
    }

    public function testMatches_AcceptsLowercaseAndPaddedCode(): void
    {
        $code = InvoiceRequestCode::forSale(55);

        $this->assertTrue(InvoiceRequestCode::matches(55, '  ' . strtolower($code) . ' '));
    }

    public function testMatches_RejectsCodeFromAnotherSale(): void
    {
        $this->assertFalse(InvoiceRequestCode::matches(55, InvoiceRequestCode::forSale(56)));
        $this->assertFalse(InvoiceRequestCode::matches(55, ''));
    }
}
