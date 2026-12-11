<?php

namespace Tests\Controllers;

use App\Models\InvoiceRequest;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;
use CodeIgniter\Test\FeatureTestTrait;
use Tests\Support\DatabaseBootstrapTrait;

class InvoiceRequestsControllerTest extends CIUnitTestCase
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

    private function loginAsAdmin(): void
    {
        $this->withSession(['person_id' => 1, 'menu_group' => 'home']);
    }

    private function createPendingRequest(string $rfc = 'GOME800101AB1'): int
    {
        $this->db->table('sales')->insert([
            'sale_time'   => date('Y-m-d H:i:s'),
            'employee_id' => 1,
            'comment'     => '',
            'sale_status' => COMPLETED,
            'sale_type'   => SALE_TYPE_POS,
        ]);

        return (int) model(InvoiceRequest::class)->insert([
            'sale_id'        => (int) $this->db->insertID(),
            'rfc'            => $rfc,
            'razon_social'   => 'ANA GÓMEZ RUIZ',
            'regimen_fiscal' => '612',
            'codigo_postal'  => '77500',
            'uso_cfdi'       => 'G03',
            'email'          => 'ana@example.com',
            'status'         => InvoiceRequest::STATUS_PENDING,
            'requested_at'   => date('Y-m-d H:i:s'),
        ]);
    }

    public function testGetIndex_RequiresLogin(): void
    {
        $result = $this->get('invoice_requests');

        $result->assertRedirect();
    }

    public function testGetIndex_ListsPendingRequests(): void
    {
        $this->createPendingRequest('LIST800101AB1');
        $this->loginAsAdmin();

        $result = $this->get('invoice_requests');

        $result->assertOK();
        $result->assertSee('LIST800101AB1');
    }

    public function testPostMarkInvoiced_AcceptsFolioAndRecordsEmployee(): void
    {
        $requestId = $this->createPendingRequest();
        $this->loginAsAdmin();

        $this->post('invoice_requests/markInvoiced/' . $requestId, ['contpaqi_folio' => 'A-1024'])->assertRedirect();

        $this->seeInDatabase('invoice_requests', [
            'invoice_request_id' => $requestId,
            'status'             => InvoiceRequest::STATUS_INVOICED,
            'contpaqi_folio'     => 'A-1024',
            'processed_by'       => 1,
        ]);
    }

    public function testPostMarkInvoiced_RequiresContpaqiFolio(): void
    {
        $requestId = $this->createPendingRequest();
        $this->loginAsAdmin();

        $this->post('invoice_requests/markInvoiced/' . $requestId, ['contpaqi_folio' => '  '])->assertRedirect();

        $this->seeInDatabase('invoice_requests', ['invoice_request_id' => $requestId, 'status' => InvoiceRequest::STATUS_PENDING]);
    }

    public function testPostMarkInvoiced_RejectsAlreadyProcessedRequest(): void
    {
        $requestId = $this->createPendingRequest();
        $this->loginAsAdmin();
        $this->post('invoice_requests/markInvoiced/' . $requestId, ['contpaqi_folio' => 'A-1']);

        $this->post('invoice_requests/markInvoiced/' . $requestId, ['contpaqi_folio' => 'A-2']);

        $this->seeInDatabase('invoice_requests', ['invoice_request_id' => $requestId, 'contpaqi_folio' => 'A-1']);
    }

    public function testPostReject_AcceptsReasonAndFreesSaleForNewRequest(): void
    {
        $requestId = $this->createPendingRequest();
        $saleId    = (int) model(InvoiceRequest::class)->find($requestId)['sale_id'];
        $this->loginAsAdmin();

        $this->post('invoice_requests/reject/' . $requestId, ['notes' => 'RFC no coincide'])->assertRedirect();

        $this->seeInDatabase('invoice_requests', [
            'invoice_request_id' => $requestId,
            'status'             => InvoiceRequest::STATUS_REJECTED,
            'notes'              => 'RFC no coincide',
        ]);
        $this->assertFalse(model(InvoiceRequest::class)->hasActiveRequest($saleId));
    }
}
