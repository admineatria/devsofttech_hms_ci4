<?php

namespace App\Models;

use CodeIgniter\Model;

class NhcxClaimStatusCacheModel extends Model
{
    protected $table            = 'nhcx_claim_status_cache';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useTimestamps    = true;
    protected $createdField     = 'created_at';
    protected $updatedField     = 'updated_at';

    protected $allowedFields = [
        'ipd_code',
        'claim_id',
        'claim_no',
        'scheme_code',
        'payer_name',
        'status',
        'bucket',
        'patient_facing_status',
        'action_for_reception',
        'claimed_amount',
        'approved_amount',
        'paid_amount',
        'balance_amount',
        'last_event',
        'bridge_updated_at',
    ];

    /**
     * Upsert a live claim status row keyed by ipd_code.
     */
    public function upsertByIpdCode(array $payload): bool
    {
        $ipdCode = trim((string) ($payload['ipd_code'] ?? ''));
        if ($ipdCode === '' || ! $this->db->tableExists($this->table)) {
            return false;
        }

        $data = [
            'ipd_code'              => $ipdCode,
            'claim_id'              => isset($payload['claim_id']) && $payload['claim_id'] !== '' ? (int) $payload['claim_id'] : null,
            'claim_no'              => isset($payload['claim_no']) ? trim((string) $payload['claim_no']) : null,
            'scheme_code'           => isset($payload['scheme_code']) ? strtoupper(trim((string) $payload['scheme_code'])) : null,
            'payer_name'            => isset($payload['payer_name']) ? trim((string) $payload['payer_name']) : null,
            'status'                => strtolower(trim((string) ($payload['status'] ?? 'pending'))),
            'bucket'                => isset($payload['bucket']) && $payload['bucket'] !== '' ? strtolower(trim((string) $payload['bucket'])) : null,
            'patient_facing_status' => isset($payload['patient_facing_status']) ? trim((string) $payload['patient_facing_status']) : null,
            'action_for_reception'  => isset($payload['action_for_reception']) ? trim((string) $payload['action_for_reception']) : null,
            'claimed_amount'        => (float) ($payload['claimed_amount'] ?? 0),
            'approved_amount'       => (float) ($payload['approved_amount'] ?? 0),
            'paid_amount'           => (float) ($payload['paid_amount'] ?? 0),
            'balance_amount'        => (float) ($payload['balance_amount'] ?? 0),
            'last_event'            => isset($payload['last_event']) ? trim((string) $payload['last_event']) : null,
            'bridge_updated_at'     => ! empty($payload['bridge_updated_at']) ? (string) $payload['bridge_updated_at'] : date('Y-m-d H:i:s'),
        ];

        $existing = $this->where('ipd_code', $ipdCode)->first();
        if ($existing) {
            // Preserve non-empty existing metadata when partial webhook events arrive
            foreach (['claim_id', 'claim_no', 'scheme_code', 'payer_name', 'patient_facing_status', 'action_for_reception', 'bucket'] as $preserveField) {
                if (($data[$preserveField] === null || $data[$preserveField] === '') && ! empty($existing[$preserveField])) {
                    $data[$preserveField] = $existing[$preserveField];
                }
            }
            foreach (['claimed_amount', 'approved_amount', 'paid_amount', 'balance_amount'] as $amountField) {
                if (! array_key_exists($amountField, $payload) && isset($existing[$amountField])) {
                    $data[$amountField] = (float) $existing[$amountField];
                }
            }

            return (bool) $this->update($existing['id'], $data);
        }

        return (bool) $this->insert($data);
    }

    /**
     * Fetch cached NHCX claim statuses keyed by ipd_code for a batch of IPD codes.
     *
     * @param list<string> $ipdCodes
     * @return array<string, array<string, mixed>>
     */
    public function getMapByIpdCodes(array $ipdCodes): array
    {
        $codes = array_values(array_unique(array_filter(array_map(
            static fn ($c) => trim((string) $c),
            $ipdCodes
        ))));

        if (empty($codes) || ! $this->db->tableExists($this->table)) {
            return [];
        }

        $rows = $this->whereIn('ipd_code', $codes)->findAll();
        $map  = [];
        foreach ($rows as $row) {
            $code = trim((string) ($row['ipd_code'] ?? ''));
            if ($code !== '') {
                $map[$code] = $row;
            }
        }

        return $map;
    }
}
