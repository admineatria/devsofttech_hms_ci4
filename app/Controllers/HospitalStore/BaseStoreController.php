<?php

namespace App\Controllers\HospitalStore;

use App\Controllers\BaseController;

class BaseStoreController extends BaseController
{
    protected $db;

    public function __construct()
    {
        $this->db = \Config\Database::connect();
    }

    protected function ensureStoreAccess(?string $permission = null)
    {
        $user = service('auth')->user();
        $allowed = false;

        if ($user && method_exists($user, 'inGroup') && $user->inGroup('superadmin', 'admin', 'developer')) {
            $allowed = true;
        }

        if (! $allowed && $user && method_exists($user, 'can')) {
            $allowed = $user->can('hospital_stock.access')
                || $user->can('hospital_stock.*')
                || ($permission !== null && $user->can($permission));
        }

        if ($allowed) {
            return null;
        }

        if ($this->request->isAJAX()) {
            return $this->response->setStatusCode(403)->setJSON([
                'ok'    => false,
                'error' => 'Access denied for Hospital Store Stock module.',
            ]);
        }

        return $this->response
            ->setStatusCode(403)
            ->setBody('<div class="alert alert-danger m-3">Access denied for Hospital Store Stock module.</div>');
    }

    protected function currentUserId(): int
    {
        $user = service('auth')->user();
        return (int) ($user->id ?? 0);
    }

    protected function currentUserName(): string
    {
        $user = service('auth')->user();
        if (! $user) {
            return 'System';
        }
        $name = trim(($user->first_name ?? '') . ' ' . ($user->last_name ?? ''));
        if ($name === '') {
            $name = (string) ($user->username ?? $user->email ?? 'User');
        }
        return $name;
    }

    protected function jsonOk(string $message, array $extra = [])
    {
        return $this->response->setJSON(array_merge([
            'ok'        => true,
            'message'   => $message,
            'csrf_name' => csrf_token(),
            'csrf_hash' => csrf_hash(),
        ], $extra));
    }

    protected function jsonErr(string $message, int $status = 400, array $extra = [])
    {
        return $this->response->setStatusCode($status)->setJSON(array_merge([
            'ok'        => false,
            'error'     => $message,
            'csrf_name' => csrf_token(),
            'csrf_hash' => csrf_hash(),
        ], $extra));
    }

    protected function generateCode(string $prefix, string $table, string $column): string
    {
        $ym = date('Ym');
        $like = $prefix . '-' . $ym . '-';
        $row = $this->db->table($table)
            ->select($column)
            ->like($column, $like, 'after')
            ->orderBy('id', 'DESC')
            ->limit(1)
            ->get()
            ->getRowArray();

        $next = 1;
        if (! empty($row[$column])) {
            $parts = explode('-', (string) $row[$column]);
            $lastNum = (int) end($parts);
            if ($lastNum > 0) {
                $next = $lastNum + 1;
            }
        }

        return sprintf('%s-%s-%04d', $prefix, $ym, $next);
    }

    /**
     * Recalculate hsm_items.current_stock and earliest active expiry_date from active batches.
     */
    protected function syncItemStockFromBatches(int $itemId): float
    {
        $row = $this->db->query(
            "SELECT COALESCE(SUM(qty_available), 0) AS total_qty,
                    MIN(CASE WHEN qty_available > 0 AND expiry_date IS NOT NULL THEN expiry_date ELSE NULL END) AS next_expiry
             FROM hsm_stock_batches
             WHERE item_id = ? AND status = 'active'",
            [$itemId]
        )->getRowArray();

        $totalQty = (float) ($row['total_qty'] ?? 0);
        $nextExpiry = $row['next_expiry'] ?? null;

        $this->db->table('hsm_items')
            ->where('id', $itemId)
            ->update([
                'current_stock' => $totalQty,
                'expiry_date'   => $nextExpiry,
                'updated_at'    => date('Y-m-d H:i:s'),
            ]);

        return $totalQty;
    }

    protected function recordLedger(
        int $itemId,
        string $txnType,
        string $refTable,
        int $refId,
        float $qtyIn,
        float $qtyOut,
        float $balanceAfter,
        ?int $batchId = null,
        ?string $batchNo = null,
        int $locationId = 1,
        float $unitCost = 0.0,
        string $remarks = ''
    ): void {
        $now = date('Y-m-d H:i:s');
        $this->db->table('hsm_stock_ledger')->insert([
            'item_id'       => $itemId,
            'txn_type'      => $txnType,
            'ref_table'     => $refTable,
            'ref_id'        => $refId,
            'batch_id'      => $batchId,
            'batch_no'      => $batchNo,
            'location_id'   => $locationId,
            'unit_cost'     => $unitCost,
            'qty_in'        => $qtyIn,
            'qty_out'       => $qtyOut,
            'balance_after' => $balanceAfter,
            'remarks'       => mb_substr($remarks, 0, 250),
            'created_by'    => $this->currentUserId(),
            'created_at'    => $now,
            'updated_at'    => $now,
        ]);
    }

    protected function auditLog(string $module, string $action, string $entityTable, ?int $entityId, string $description, array $meta = []): void
    {
        if (! $this->db->tableExists('hsm_audit_log')) {
            return;
        }
        $now = date('Y-m-d H:i:s');
        $this->db->table('hsm_audit_log')->insert([
            'module'       => $module,
            'action'       => $action,
            'entity_table' => $entityTable,
            'entity_id'    => $entityId,
            'description'  => $description,
            'meta_json'    => json_encode($meta),
            'created_by'   => $this->currentUserId(),
            'created_at'   => $now,
            'updated_at'   => $now,
        ]);
    }

    protected function safeScalar(string $sql, array $bindings = [], $default = 0)
    {
        try {
            $row = $this->db->query($sql, $bindings)->getRowArray();
            if (! is_array($row) || $row === []) {
                return $default;
            }
            $val = reset($row);
            return $val !== null ? $val : $default;
        } catch (\Throwable $e) {
            return $default;
        }
    }

    protected function safeRows(string $sql, array $bindings = []): array
    {
        try {
            return $this->db->query($sql, $bindings)->getResultArray();
        } catch (\Throwable $e) {
            return [];
        }
    }

    protected function getCentralStoreId(): int
    {
        $row = $this->db->table('hsm_locations')
            ->select('id')
            ->where('location_type', 'central_store')
            ->orderBy('id', 'ASC')
            ->limit(1)
            ->get()
            ->getRowArray();

        return (int) ($row['id'] ?? 1);
    }
}
