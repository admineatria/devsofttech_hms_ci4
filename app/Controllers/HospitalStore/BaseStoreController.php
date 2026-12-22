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

    /**
     * Fetch live Hospital Name, Address, Contact, GST & Logo for branded PDF headers.
     */
    protected function getHospitalProfile(): array
    {
        $getSetting = static function (array $keys, string $default = ''): string {
            foreach ($keys as $k) {
                if (defined($k) && trim((string) constant($k)) !== '') {
                    return trim((string) constant($k));
                }
                if (function_exists('hospital_setting_value')) {
                    $v = trim((string) hospital_setting_value($k, ''));
                    if ($v !== '') {
                        return $v;
                    }
                }
            }
            return $default;
        };

        $name  = $getSetting(['H_Name', 'H_name', 'HOSPITAL_NAME'], 'Hospital Management System');
        $addr1 = $getSetting(['H_address_1', 'H_Address_1']);
        $addr2 = $getSetting(['H_address_2', 'H_Address_2']);
        $phone = $getSetting(['H_phone_No', 'H_Phone_No', 'H_phone']);
        $email = $getSetting(['H_Email', 'H_email']);
        $gst   = $getSetting(['H_GST', 'H_GSTIN']);
        $logo  = $getSetting(['H_logo', 'H_Logo']);

        $logoPath = '';
        if ($logo !== '') {
            $candidates = [
                FCPATH . 'assets/images/' . $logo,
                FCPATH . 'assets/img/' . $logo,
                FCPATH . ltrim($logo, '/\\'),
            ];
            foreach ($candidates as $c) {
                if (is_file($c)) {
                    $logoPath = $c;
                    break;
                }
            }
        }
        if ($logoPath === '' && is_file(FCPATH . 'assets/images/logo.png')) {
            $logoPath = FCPATH . 'assets/images/logo.png';
        }

        $logoDataUri = '';
        if ($logoPath !== '' && is_file($logoPath) && is_readable($logoPath)) {
            $ext = strtolower(pathinfo($logoPath, PATHINFO_EXTENSION));
            $mime = match ($ext) {
                'jpg', 'jpeg' => 'image/jpeg',
                'gif'         => 'image/gif',
                'svg'         => 'image/svg+xml',
                default       => 'image/png',
            };
            $raw = @file_get_contents($logoPath);
            if ($raw !== false && $raw !== '') {
                $logoDataUri = 'data:' . $mime . ';base64,' . base64_encode($raw);
            }
        }

        return [
            'name'          => $name,
            'address'       => trim(implode(', ', array_filter([$addr1, $addr2]))),
            'phone'         => $phone,
            'email'         => $email,
            'gst'           => $gst,
            'logo_path'     => $logoPath,
            'logo_data_uri' => $logoDataUri,
        ];
    }

    /**
     * Render any Hospital Store print/report view directly as a crisp branded A4 PDF (mPDF).
     */
    protected function renderStorePdf(string $viewName, array $data, string $filename, string $orientation = 'P')
    {
        $hospital = $this->getHospitalProfile();
        $data['hospital'] = $hospital;
        $html = view($viewName, $data);

        $tempDir = WRITEPATH . 'cache/mpdf';
        if (! is_dir($tempDir)) {
            @mkdir($tempDir, 0775, true);
        }

        $format = strtoupper($orientation) === 'L' ? 'A4-L' : 'A4';
        $mpdf = new \Mpdf\Mpdf([
            'mode'          => 'utf-8',
            'format'        => $format,
            'margin_left'   => 11,
            'margin_right'  => 11,
            'margin_top'    => 10,
            'margin_bottom' => 14,
            'margin_footer' => 5,
            'tempDir'       => $tempDir,
            'default_font'  => 'dejavusans',
        ]);

        $mpdf->SetTitle($filename);
        $mpdf->SetFooter(
            '<table style="width:100%;border:none;border-top:1px solid #cbd5e1;font-size:7.5pt;color:#64748b;padding-top:4px;">'
            . '<tr>'
            . '<td style="border:none;text-align:left;">' . esc($hospital['name']) . ' — Hospital Store &amp; Inventory</td>'
            . '<td style="border:none;text-align:center;">Printed: ' . date('d-m-Y H:i') . '</td>'
            . '<td style="border:none;text-align:right;">Page {PAGENO} of {nbpg}</td>'
            . '</tr></table>'
        );

        $mpdf->WriteHTML($html);
        $pdfBytes = $mpdf->Output($filename, \Mpdf\Output\Destination::STRING_RETURN);

        return $this->response
            ->setStatusCode(200)
            ->setHeader('Content-Type', 'application/pdf')
            ->setHeader('Content-Disposition', 'inline; filename="' . $filename . '"')
            ->setBody($pdfBytes);
    }
}
