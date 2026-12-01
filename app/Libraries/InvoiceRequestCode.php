<?php

namespace App\Libraries;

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
}
