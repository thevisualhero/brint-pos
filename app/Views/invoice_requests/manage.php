<?php
/**
 * @var array $pending
 * @var array $processed
 * @var string|null $message
 */

$statusLabels = [
    1 => lang('InvoiceRequests.status_invoiced'),
    2 => lang('InvoiceRequests.status_rejected'),
];
?>

<?= view('partial/header') ?>

<?php if (!empty($message)): ?>
    <div class="alert alert-info"><?= esc($message) ?></div>
<?php endif; ?>

<h4><?= esc(lang('InvoiceRequests.pending')) ?></h4>

<?php if ($pending === []): ?>
    <p class="text-muted"><?= esc(lang('InvoiceRequests.none_pending')) ?></p>
<?php else: ?>
    <div class="table-responsive">
        <table class="table table-striped table-condensed" id="pending_invoice_requests">
            <thead>
                <tr>
                    <th><?= esc(lang('InvoiceRequests.folio')) ?></th>
                    <th><?= esc(lang('InvoiceRequests.sale_date')) ?></th>
                    <th><?= esc(lang('InvoiceRequests.total')) ?></th>
                    <th><?= esc(lang('InvoiceRequests.rfc')) ?></th>
                    <th><?= esc(lang('Customers.sat_razon_social')) ?></th>
                    <th><?= esc(lang('Customers.sat_regimen_fiscal')) ?></th>
                    <th><?= esc(lang('Customers.sat_codigo_postal')) ?></th>
                    <th><?= esc(lang('Customers.sat_uso_cfdi')) ?></th>
                    <th><?= esc(lang('InvoiceRequests.email')) ?></th>
                    <th><?= esc(lang('InvoiceRequests.requested_at')) ?></th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($pending as $request): ?>
                    <tr>
                        <td>POS <?= esc((string) $request['sale_id']) ?></td>
                        <td><?= esc($request['sale_time'] === null ? '' : to_datetime(strtotime($request['sale_time']))) ?></td>
                        <td><?= esc($request['amount_due'] === null ? '' : to_currency($request['amount_due'])) ?></td>
                        <td><?= esc($request['rfc']) ?></td>
                        <td><?= esc($request['razon_social']) ?></td>
                        <td><?= esc($request['regimen_fiscal']) ?></td>
                        <td><?= esc($request['codigo_postal']) ?></td>
                        <td><?= esc($request['uso_cfdi']) ?></td>
                        <td><?= esc($request['email']) ?></td>
                        <td><?= esc(to_datetime(strtotime($request['requested_at']))) ?></td>
                        <td style="min-width: 260px;">
                            <?= form_open('invoice_requests/markInvoiced/' . (int) $request['invoice_request_id'], ['class' => 'form-inline']) ?>
                                <input class="form-control input-sm" name="contpaqi_folio" maxlength="40" required placeholder="<?= esc(lang('InvoiceRequests.contpaqi_folio'), 'attr') ?>">
                                <button class="btn btn-primary btn-sm" type="submit"><?= esc(lang('InvoiceRequests.mark_invoiced')) ?></button>
                            <?= form_close() ?>
                            <?= form_open('invoice_requests/reject/' . (int) $request['invoice_request_id'], ['class' => 'form-inline', 'style' => 'margin-top: 4px;']) ?>
                                <input class="form-control input-sm" name="notes" maxlength="255" placeholder="<?= esc(lang('InvoiceRequests.reject_reason'), 'attr') ?>">
                                <button class="btn btn-default btn-sm" type="submit"><?= esc(lang('InvoiceRequests.reject')) ?></button>
                            <?= form_close() ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>

<?php if ($processed !== []): ?>
    <h4><?= esc(lang('InvoiceRequests.processed')) ?></h4>
    <div class="table-responsive">
        <table class="table table-condensed">
            <thead>
                <tr>
                    <th><?= esc(lang('InvoiceRequests.folio')) ?></th>
                    <th><?= esc(lang('InvoiceRequests.rfc')) ?></th>
                    <th><?= esc(lang('InvoiceRequests.status')) ?></th>
                    <th><?= esc(lang('InvoiceRequests.contpaqi_folio')) ?></th>
                    <th><?= esc(lang('InvoiceRequests.reject_reason')) ?></th>
                    <th><?= esc(lang('InvoiceRequests.processed_at')) ?></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($processed as $request): ?>
                    <tr>
                        <td>POS <?= esc((string) $request['sale_id']) ?></td>
                        <td><?= esc($request['rfc']) ?></td>
                        <td><?= esc($statusLabels[(int) $request['status']] ?? '') ?></td>
                        <td><?= esc($request['contpaqi_folio'] ?? '') ?></td>
                        <td><?= esc($request['notes'] ?? '') ?></td>
                        <td><?= esc($request['processed_at'] === null ? '' : to_datetime(strtotime($request['processed_at']))) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>

<?= view('partial/footer') ?>
