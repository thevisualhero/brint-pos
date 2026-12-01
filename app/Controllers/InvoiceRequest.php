<?php

namespace App\Controllers;

use App\Libraries\InvoiceRequestCode;
use App\Libraries\SatKeys;
use App\Models\InvoiceRequest as InvoiceRequestModel;
use Config\OSPOS;
use Config\Services;

/**
 * Public page where a customer asks for the invoice of a receipt. It needs no login: the folio plus the
 * signed verification code printed on the receipt prove the requester holds the ticket.
 */
class InvoiceRequest extends BaseController
{
    private const THROTTLE_CAPACITY = 20;
    private const THROTTLE_SECONDS  = 60;

    public function getIndex(): string
    {
        return $this->renderForm([
            'folio' => (string) $this->request->getGet('folio'),
            'code'  => (string) $this->request->getGet('codigo'),
        ]);
    }

    public function postIndex(): string
    {
        helper('security');

        $form = [
            'folio'              => trim((string) $this->request->getPost('folio')),
            'code'               => strtoupper(trim((string) $this->request->getPost('code'))),
            'rfc'                => mb_strtoupper(trim((string) $this->request->getPost('rfc'))),
            'sat_razon_social'   => mb_strtoupper(trim((string) $this->request->getPost('sat_razon_social'))),
            'sat_regimen_fiscal' => trim((string) $this->request->getPost('sat_regimen_fiscal')),
            'sat_codigo_postal'  => trim((string) $this->request->getPost('sat_codigo_postal')),
            'sat_uso_cfdi'       => strtoupper(trim((string) $this->request->getPost('sat_uso_cfdi'))),
            'email'              => strtolower(trim((string) $this->request->getPost('email'))),
        ];

        $ipKey = 'invoice-request-ip-' . hash_hmac('sha256', $this->request->getIPAddress(), checkThrottleEncryption());
        if (!Services::throttler()->check($ipKey, self::THROTTLE_CAPACITY, self::THROTTLE_SECONDS)) {
            $this->response->setStatusCode(429);

            return $this->renderForm($form, lang('InvoiceRequests.too_many_attempts'));
        }

        $error = $this->validateRequest($form);
        if ($error !== null) {
            return $this->renderForm($form, $error);
        }

        model(InvoiceRequestModel::class)->insert([
            'sale_id'        => (int) $form['folio'],
            'rfc'            => $form['rfc'],
            'razon_social'   => $form['sat_razon_social'],
            'regimen_fiscal' => $form['sat_regimen_fiscal'],
            'codigo_postal'  => $form['sat_codigo_postal'],
            'uso_cfdi'       => $form['sat_uso_cfdi'],
            'email'          => $form['email'],
            'status'         => InvoiceRequestModel::STATUS_PENDING,
            'requested_at'   => date('Y-m-d H:i:s'),
        ]);

        return $this->renderForm([], null, lang('InvoiceRequests.success'));
    }

    private function validateRequest(array $form): ?string
    {
        $saleId = ctype_digit($form['folio']) ? (int) $form['folio'] : 0;
        $sale   = $saleId > 0
            ? db_connect()->table('sales')->select('sale_time, sale_status, sale_type')->where('sale_id', $saleId)->get()->getRowArray()
            : null;

        $isInvoiceableSale = $sale !== null
            && InvoiceRequestCode::matches($saleId, $form['code'])
            && (int) $sale['sale_status'] === COMPLETED
            && in_array((int) $sale['sale_type'], [SALE_TYPE_POS, SALE_TYPE_INVOICE], true);

        // Same message for an unknown folio and a wrong code, so the form cannot be used to probe sale IDs.
        if (!$isInvoiceableSale) {
            return lang('InvoiceRequests.sale_not_found');
        }

        // Once the month closes its sales go into the global invoice, so they can no longer be invoiced alone.
        if (substr((string) $sale['sale_time'], 0, 7) !== date('Y-m')) {
            return lang('InvoiceRequests.sale_out_of_period');
        }

        if (model(InvoiceRequestModel::class)->hasActiveRequest($saleId)) {
            return lang('InvoiceRequests.already_requested');
        }

        $invalid = SatKeys::invalidCustomerFields(
            $form['rfc'],
            $form['sat_razon_social'],
            $form['sat_regimen_fiscal'],
            $form['sat_codigo_postal'],
            $form['sat_uso_cfdi'],
        );
        if ($invalid !== [] || $form['sat_razon_social'] === '') {
            return lang('Customers.' . ($invalid[0] ?? 'sat_razon_social') . '_invalid');
        }

        if (filter_var($form['email'], FILTER_VALIDATE_EMAIL) === false) {
            return lang('InvoiceRequests.email_invalid');
        }

        return null;
    }

    private function renderForm(array $form, ?string $error = null, ?string $success = null): string
    {
        helper('form');

        return view('invoice_requests/public_form', [
            'config'         => config(OSPOS::class)->settings,
            'form'           => $form,
            'error'          => $error,
            'success'        => $success,
            'regimenOptions' => SatKeys::catalogOptions(SatKeys::REGIMEN_FISCAL),
            'usoOptions'     => SatKeys::catalogOptions(SatKeys::USO_CFDI),
        ]);
    }
}
