<?php

namespace Tests\Controllers;

use App\Libraries\InvoiceRequestCode;
use App\Models\InvoiceRequest;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;
use CodeIgniter\Test\FeatureTestTrait;
use Config\OSPOS;
use DateTime;
use DateTimeZone;
use Tests\Support\DatabaseBootstrapTrait;

class InvoiceRequestControllerTest extends CIUnitTestCase
{
    use DatabaseTestTrait;
    use DatabaseBootstrapTrait;
    use FeatureTestTrait;

    protected $migrate     = true;
    protected $migrateOnce = true;
    protected $refresh     = false;
    protected $namespace   = 'App';

    protected function setUp(): void
    {
        $this->resetDatabaseOnce();

        parent::setUp();
    }

    private function createSale(string $saleTime = 'now', int $saleStatus = COMPLETED): int
    {
        $this->db->table('sales')->insert([
            // Sales are stamped in the store's timezone, which can be on a different date than the server's.
            'sale_time'   => (new DateTime($saleTime, new DateTimeZone(config(OSPOS::class)->settings['timezone'])))->format('Y-m-d H:i:s'),
            'employee_id' => 1,
            'comment'     => '',
            'sale_status' => $saleStatus,
            'sale_type'   => SALE_TYPE_POS,
        ]);

        return (int) $this->db->insertID();
    }

    private function requestData(int $saleId, array $overrides = []): array
    {
        return array_merge([
            'folio'              => (string) $saleId,
            'code'               => InvoiceRequestCode::forSale($saleId),
            'rfc'                => 'gome800101ab1',
            'sat_razon_social'   => 'Ana Gómez Ruiz',
            'sat_regimen_fiscal' => '612',
            'sat_codigo_postal'  => '77500',
            'sat_uso_cfdi'       => 'G03',
            'email'              => 'Ana@Example.com',
        ], $overrides);
    }

    public function testGetIndex_AcceptsAnonymousVisitorAndPrefillsReceiptData(): void
    {
        $result = $this->get('factura', ['folio' => '42', 'codigo' => 'ABCD1234']);

        $result->assertOK();
        $result->assertSee('value="42"');
        $result->assertSee('value="ABCD1234"');
    }

    public function testPostIndex_AcceptsValidRequestAndQueuesIt(): void
    {
        $saleId = $this->createSale();

        $result = $this->post('factura', $this->requestData($saleId));

        $result->assertOK();
        $result->assertSee(lang('InvoiceRequests.success'));
        $this->seeInDatabase('invoice_requests', [
            'sale_id'      => $saleId,
            'rfc'          => 'GOME800101AB1',
            'razon_social' => 'ANA GÓMEZ RUIZ',
            'email'        => 'ana@example.com',
            'status'       => InvoiceRequest::STATUS_PENDING,
        ]);
    }

    public function testPostIndex_RejectsWrongVerificationCode(): void
    {
        $saleId = $this->createSale();

        $result = $this->post('factura', $this->requestData($saleId, ['code' => 'ZZZZZZZZ']));

        $result->assertSee(lang('InvoiceRequests.sale_not_found'));
        $this->dontSeeInDatabase('invoice_requests', ['sale_id' => $saleId]);
    }

    public function testPostIndex_RejectsSuspendedSale(): void
    {
        $saleId = $this->createSale('now', SUSPENDED);

        $result = $this->post('factura', $this->requestData($saleId));

        $result->assertSee(lang('InvoiceRequests.sale_not_found'));
        $this->dontSeeInDatabase('invoice_requests', ['sale_id' => $saleId]);
    }

    public function testPostIndex_RejectsSaleFromPreviousMonth(): void
    {
        $saleId = $this->createSale('first day of last month');

        $result = $this->post('factura', $this->requestData($saleId));

        $result->assertSee(lang('InvoiceRequests.sale_out_of_period'));
        $this->dontSeeInDatabase('invoice_requests', ['sale_id' => $saleId]);
    }

    public function testPostIndex_RejectsSecondRequestForSameSale(): void
    {
        $saleId = $this->createSale();
        $this->post('factura', $this->requestData($saleId));

        $result = $this->post('factura', $this->requestData($saleId));

        $result->assertSee(lang('InvoiceRequests.already_requested'));
        $this->assertSame(1, $this->db->table('invoice_requests')->where('sale_id', $saleId)->countAllResults());
    }

    public function testPostIndex_RejectsInvalidFiscalData(): void
    {
        $saleId = $this->createSale();

        $result = $this->post('factura', $this->requestData($saleId, ['rfc' => 'XAXX010101000']));

        $result->assertSee(lang('Customers.sat_rfc_invalid'));
        $this->dontSeeInDatabase('invoice_requests', ['sale_id' => $saleId]);
    }

    public function testPostIndex_RejectsInvalidEmail(): void
    {
        $saleId = $this->createSale();

        $result = $this->post('factura', $this->requestData($saleId, ['email' => 'no-es-correo']));

        $result->assertSee(lang('InvoiceRequests.email_invalid'));
        $this->dontSeeInDatabase('invoice_requests', ['sale_id' => $saleId]);
    }
}
