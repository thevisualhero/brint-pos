<?php
/**
 * @var int|string $sale_id Receipt sale ID, either numeric or prefixed (e.g. "POS 123").
 */

use App\Libraries\InvoiceRequestCode;

$hint   = null;
$qrCode = null;

if (preg_match('/(\d+)$/', (string) $sale_id, $matches) === 1) {
    $saleNumber = (int) $matches[1];

    try {
        $hint = lang('InvoiceRequests.receipt_hint', [
            'url'   => base_url('factura'),
            'folio' => $saleNumber,
            'code'  => InvoiceRequestCode::forSale($saleNumber),
        ]);
        $qrCode = InvoiceRequestCode::qrCodeDataUri($saleNumber);
    } catch (RuntimeException) {
        // Without an encryption key no code can be signed; the receipt still prints, just without the hint.
        log_message('warning', 'Invoice request hint skipped: no encryption key configured.');
    }
}
?>
<?php if ($hint !== null): ?>
    <div id="invoice_request_hint" style="margin-top: 8px; text-align: center;">
        <?php if ($qrCode !== null): ?>
            <img src="<?= esc($qrCode, 'attr') ?>" alt="<?= esc(lang('InvoiceRequests.title'), 'attr') ?>" style="width: 110px; height: 110px;"><br>
        <?php endif; ?>
        <?= esc($hint) ?>
    </div>
<?php endif; ?>
