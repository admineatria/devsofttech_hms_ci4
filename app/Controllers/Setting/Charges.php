<?php

namespace App\Controllers\Setting;

use App\Controllers\BaseController;
use CodeIgniter\HTTP\ResponseInterface;

class Charges extends BaseController
{
    public function index(): string
    {
        return view('Setting/Charges/index');
    }

    public function ayushmanTreatments(): string
    {
        $db = \Config\Database::connect();
        $totalCount = 0;
        $mappedCount = 0;
        $specialities = [];
        $internalPackages = [];

        if ($db->tableExists('ayushman_package_master')) {
            $totalCount = (int) $db->table('ayushman_package_master')->countAllResults();
            $mappedCount = (int) $db->table('ayushman_package_master')->where('linked_package_id >', 0)->countAllResults();
            $specialities = $db->table('ayushman_package_master')
                ->select('speciality_code, speciality_name, COUNT(*) as cnt')
                ->groupBy('speciality_code, speciality_name')
                ->orderBy('speciality_name', 'ASC')
                ->get()
                ->getResultArray();
        }

        if ($db->tableExists('package')) {
            $internalPackages = $db->table('package p')
                ->select('p.id, p.ipd_pakage_name, p.Pakage_Min_Amount, pg.pakage_group_name')
                ->join('package_group pg', 'pg.pak_id = p.pakage_group_id', 'left')
                ->orderBy('pg.pakage_group_name', 'ASC')
                ->orderBy('p.ipd_pakage_name', 'ASC')
                ->get()
                ->getResultArray();
        }

        return view('Setting/Charges/ayushman_treatments', [
            'total_count'       => $totalCount,
            'mapped_count'      => $mappedCount,
            'specialities'      => $specialities,
            'internal_packages' => $internalPackages,
        ]);
    }

    public function ayushmanTreatmentsSearch(): ResponseInterface
    {
        $db = \Config\Database::connect();
        if (! $db->tableExists('ayushman_package_master')) {
            return $this->response->setJSON(['ok' => false, 'error' => 'Ayushman treatment table not found.']);
        }

        $specialityCode = trim((string) ($this->request->getGet('speciality_code') ?? ''));
        $query = trim((string) ($this->request->getGet('q') ?? ''));
        $mapFilter = trim((string) ($this->request->getGet('mapped') ?? ''));

        $builder = $db->table('ayushman_package_master a')
            ->select('a.id, a.speciality_code, a.speciality_name, a.procedure_code, a.procedure_name, a.package_amount, a.preauth_required, a.procedure_type, a.government_reserved, a.linked_package_id, p.ipd_pakage_name as linked_package_name')
            ->join('package p', 'p.id = a.linked_package_id', 'left');

        if ($specialityCode !== '') {
            $builder->where('a.speciality_code', $specialityCode);
        }
        if ($mapFilter === 'mapped') {
            $builder->where('a.linked_package_id >', 0);
        } elseif ($mapFilter === 'unmapped') {
            $builder->groupStart()
                ->where('a.linked_package_id', 0)
                ->orWhere('a.linked_package_id', null)
                ->groupEnd();
        }
        if ($query !== '') {
            $builder->groupStart()
                ->like('a.procedure_code', $query)
                ->orLike('a.procedure_name', $query)
                ->orLike('a.speciality_name', $query)
                ->groupEnd();
        }

        $items = $builder
            ->orderBy('a.speciality_name', 'ASC')
            ->orderBy('a.procedure_name', 'ASC')
            ->limit(200)
            ->get()
            ->getResultArray();

        return $this->response->setJSON([
            'ok'    => true,
            'count' => count($items),
            'items' => $items,
        ]);
    }

    public function ayushmanTreatmentsUpdate(int $id): ResponseInterface
    {
        if ($id <= 0) {
            return $this->response->setStatusCode(400)->setJSON(['ok' => false, 'error' => 'Invalid treatment ID.']);
        }

        $db = \Config\Database::connect();
        if (! $db->tableExists('ayushman_package_master')) {
            return $this->response->setStatusCode(404)->setJSON(['ok' => false, 'error' => 'Ayushman treatment table not found.']);
        }

        $amount = (float) ($this->request->getPost('package_amount') ?? 0);
        $preauth = (int) ($this->request->getPost('preauth_required') ?? 0) === 1 ? 1 : 0;
        $linkedPkgId = max(0, (int) ($this->request->getPost('linked_package_id') ?? 0));

        $updated = $db->table('ayushman_package_master')
            ->where('id', $id)
            ->update([
                'package_amount'    => max(0, $amount),
                'preauth_required'  => $preauth,
                'linked_package_id' => $linkedPkgId,
                'updated_at'        => date('Y-m-d H:i:s'),
            ]);

        if (! $updated) {
            return $this->response->setStatusCode(500)->setJSON(['ok' => false, 'error' => 'Unable to update treatment.']);
        }

        return $this->response->setJSON([
            'ok'        => true,
            'csrfName'  => csrf_token(),
            'csrfHash'  => csrf_hash(),
        ]);
    }
}
