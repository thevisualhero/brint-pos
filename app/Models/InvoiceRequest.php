<?php

namespace App\Models;

use CodeIgniter\Model;

class InvoiceRequest extends Model
{
    public const STATUS_PENDING  = 0;
    public const STATUS_INVOICED = 1;
    public const STATUS_REJECTED = 2;

    protected $table         = 'invoice_requests';
    protected $primaryKey    = 'invoice_request_id';
    protected $returnType    = 'array';
    protected $allowedFields = [
        'sale_id',
        'rfc',
        'razon_social',
        'regimen_fiscal',
        'codigo_postal',
        'uso_cfdi',
        'email',
        'status',
        'contpaqi_folio',
        'notes',
        'requested_at',
        'processed_at',
        'processed_by',
    ];

    public function hasActiveRequest(int $saleId): bool
    {
        return $this->where('sale_id', $saleId)
            ->whereIn('status', [self::STATUS_PENDING, self::STATUS_INVOICED])
            ->countAllResults() > 0;
    }

    public function getByStatus(int $status, int $limit = 200): array
    {
        return $this->where('status', $status)
            ->orderBy('requested_at', $status === self::STATUS_PENDING ? 'ASC' : 'DESC')
            ->findAll($limit);
    }

    public function getProcessed(int $limit = 50): array
    {
        return $this->whereIn('status', [self::STATUS_INVOICED, self::STATUS_REJECTED])
            ->orderBy('processed_at', 'DESC')
            ->findAll($limit);
    }

    /**
     * Moves a pending request to a final status. Returns false when the request does not exist or was
     * already processed, so two employees cannot both settle the same request.
     */
    public function process(int $requestId, int $status, int $employeeId, ?string $contpaqiFolio, ?string $notes): bool
    {
        $this->db->table($this->table)
            ->where('invoice_request_id', $requestId)
            ->where('status', self::STATUS_PENDING)
            ->update([
                'status'         => $status,
                'contpaqi_folio' => $contpaqiFolio,
                'notes'          => $notes,
                'processed_at'   => date('Y-m-d H:i:s'),
                'processed_by'   => $employeeId,
            ]);

        return $this->db->affectedRows() === 1;
    }
}
