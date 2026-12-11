<?php
/**
 * @var array $config
 * @var array $form
 * @var string|null $error
 * @var string|null $success
 * @var array $regimenOptions
 * @var array $usoOptions
 */

$theme = (empty($config['theme']) || in_array($config['theme'], ['paper', 'readable'], true)) ? 'flatly' : $config['theme'];
$field = static fn (string $name): string => (string) ($form[$name] ?? '');
?>
<!doctype html>
<html lang="<?= current_language_code() ?>">

<head>
    <meta charset="utf-8">
    <base href="<?= base_url() ?>">
    <title><?= esc($config['company']) . ' | ' . esc(lang('InvoiceRequests.title')) ?></title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <link rel="shortcut icon" type="image/x-icon" href="images/favicon.ico">
    <link rel="stylesheet" href="resources/bootswatch5/<?= esc($theme, 'attr') ?>/bootstrap.min.css">
</head>

<body class="bg-secondary-subtle">
    <main class="container py-4" style="max-width: 640px;">
        <h1 class="h3 mb-1"><?= esc($config['company']) ?></h1>
        <h2 class="h5 text-body-secondary mb-4"><?= esc(lang('InvoiceRequests.title')) ?></h2>

        <?php if ($success !== null): ?>
            <div class="alert alert-success" role="status"><?= esc($success) ?></div>
        <?php else: ?>
            <?php if ($error !== null): ?>
                <div class="alert alert-danger" role="alert"><?= esc($error) ?></div>
            <?php endif; ?>

            <p><?= esc(lang('InvoiceRequests.intro')) ?></p>

            <?= form_open('factura', ['class' => 'card card-body']) ?>
                <div class="row g-3">
                    <div class="col-6">
                        <label class="form-label" for="folio"><?= esc(lang('InvoiceRequests.folio')) ?></label>
                        <input class="form-control" id="folio" name="folio" inputmode="numeric" required value="<?= esc($field('folio'), 'attr') ?>">
                    </div>
                    <div class="col-6">
                        <label class="form-label" for="code"><?= esc(lang('InvoiceRequests.code')) ?></label>
                        <input class="form-control text-uppercase" id="code" name="code" maxlength="8" required autocomplete="off" value="<?= esc($field('code'), 'attr') ?>">
                    </div>
                    <div class="col-12">
                        <label class="form-label" for="rfc"><?= esc(lang('InvoiceRequests.rfc')) ?></label>
                        <input class="form-control text-uppercase" id="rfc" name="rfc" maxlength="13" required value="<?= esc($field('rfc'), 'attr') ?>">
                    </div>
                    <div class="col-12">
                        <label class="form-label" for="sat_razon_social"><?= esc(lang('Customers.sat_razon_social')) ?></label>
                        <input class="form-control text-uppercase" id="sat_razon_social" name="sat_razon_social" maxlength="255" required value="<?= esc($field('sat_razon_social'), 'attr') ?>">
                    </div>
                    <div class="col-12">
                        <label class="form-label" for="sat_regimen_fiscal"><?= esc(lang('Customers.sat_regimen_fiscal')) ?></label>
                        <?= form_dropdown('sat_regimen_fiscal', $regimenOptions, $field('sat_regimen_fiscal'), ['id' => 'sat_regimen_fiscal', 'class' => 'form-select', 'required' => 'required']) ?>
                    </div>
                    <div class="col-6">
                        <label class="form-label" for="sat_codigo_postal"><?= esc(lang('Customers.sat_codigo_postal')) ?></label>
                        <input class="form-control" id="sat_codigo_postal" name="sat_codigo_postal" maxlength="5" inputmode="numeric" required value="<?= esc($field('sat_codigo_postal'), 'attr') ?>">
                    </div>
                    <div class="col-6">
                        <label class="form-label" for="sat_uso_cfdi"><?= esc(lang('Customers.sat_uso_cfdi')) ?></label>
                        <?= form_dropdown('sat_uso_cfdi', $usoOptions, $field('sat_uso_cfdi'), ['id' => 'sat_uso_cfdi', 'class' => 'form-select', 'required' => 'required']) ?>
                    </div>
                    <div class="col-12">
                        <label class="form-label" for="email"><?= esc(lang('InvoiceRequests.email')) ?></label>
                        <input class="form-control" id="email" name="email" type="email" maxlength="255" required value="<?= esc($field('email'), 'attr') ?>">
                    </div>
                    <div class="col-12">
                        <button class="btn btn-primary w-100" type="submit"><?= esc(lang('InvoiceRequests.submit')) ?></button>
                    </div>
                </div>
            <?= form_close() ?>
        <?php endif; ?>
    </main>
</body>

</html>
