<?php

namespace App\Controllers;

use App\Models\InvoiceRequest;
use App\Models\Sale;
use CodeIgniter\HTTP\RedirectResponse;

/**
 * Back-office queue of invoice requests: staff issue the invoice in CONTPAQi, then record its folio here
 * so the sale is excluded from the monthly global invoice.
 */
class InvoiceRequests extends Secure_Controller
{
    private InvoiceRequest $invoiceRequest;

    public function __construct()
    {
        parent::__construct('invoice_requests');

        $this->invoiceRequest = model(InvoiceRequest::class);
    }

    public function getIndex(): string
    {
        helper('form');

        return view('invoice_requests/manage', [
            'pending'   => $this->withSaleDetails($this->invoiceRequest->getByStatus(InvoiceRequest::STATUS_PENDING)),
            'processed' => $this->invoiceRequest->getProcessed(),
            'message'   => session()->getFlashdata('invoice_request_message'),
        ]);
    }

    public function postMarkInvoiced(int $requestId): RedirectResponse
    {
        $folio = trim((string) $this->request->getPost('contpaqi_folio'));

        if ($folio === '') {
            return $this->backWith(lang('InvoiceRequests.folio_required'));
        }

        $processed = $this->invoiceRequest->process(
            $requestId,
            InvoiceRequest::STATUS_INVOICED,
            (int) $this->session->get('person_id'),
            mb_substr($folio, 0, 40),
            null,
        );

        return $this->backWith(lang($processed ? 'InvoiceRequests.marked_invoiced' : 'InvoiceRequests.not_found'));
    }

    public function postReject(int $requestId): RedirectResponse
    {
        $reason = trim((string) $this->request->getPost('notes'));

        $processed = $this->invoiceRequest->process(
            $requestId,
            InvoiceRequest::STATUS_REJECTED,
            (int) $this->session->get('person_id'),
            null,
            $reason === '' ? null : mb_substr($reason, 0, 255),
        );

        return $this->backWith(lang($processed ? 'InvoiceRequests.rejected' : 'InvoiceRequests.not_found'));
    }

    private function backWith(string $message): RedirectResponse
    {
        session()->setFlashdata('invoice_request_message', $message);

        return redirect()->to('invoice_requests');
    }

    private function withSaleDetails(array $requests): array
    {
        $sale = model(Sale::class);

        foreach ($requests as &$request) {
            $info = $sale->getInfo((int) $request['sale_id'])->getRowArray();

            $request['sale_time']  = $info['sale_time'] ?? null;
            $request['amount_due'] = $info['amount_due'] ?? null;
        }

        return $requests;
    }
}
