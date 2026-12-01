<?php

namespace App\Libraries;

use chillerlan\QRCode\Common\EccLevel;
use chillerlan\QRCode\Output\QROutputInterface;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;
use Config\Encryption;
use RuntimeException;

/**
 * Verification code printed on each receipt so only the holder of the ticket can request its invoice:
 * sale IDs are sequential and would otherwise be trivially guessable.
 */
class InvoiceRequestCode
{
    public const LENGTH = 8;

    public static function forSale(int $saleId): string
    {
        $secret = (string) config(Encryption::class)->key;

        if ($secret === '') {
            throw new RuntimeException('An encryption key is required to sign invoice request codes.');
        }

        return strtoupper(substr(hash_hmac('sha256', 'invoice-request|' . $saleId, $secret), 0, self::LENGTH));
    }

    public static function matches(int $saleId, string $code): bool
    {
        return hash_equals(self::forSale($saleId), strtoupper(trim($code)));
    }

    public static function requestUrl(int $saleId): string
    {
        return base_url('factura') . '?' . http_build_query(['folio' => $saleId, 'codigo' => self::forSale($saleId)]);
    }

    /**
     * QR code pointing at the prefilled request form, as an SVG data URI that prints on thermal receipts
     * without loading any external resource.
     */
    public static function qrCodeDataUri(int $saleId): string
    {
        $options = new QROptions([
            'outputType'   => QROutputInterface::MARKUP_SVG,
            'outputBase64' => true,
            'eccLevel'     => EccLevel::L,
            'addQuietzone' => true,
        ]);

        return (new QRCode($options))->render(self::requestUrl($saleId));
    }
}
