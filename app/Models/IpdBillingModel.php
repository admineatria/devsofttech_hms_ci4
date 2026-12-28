<?php

namespace App\Models;

use CodeIgniter\Model;

class IpdBillingModel extends Model
{
    protected $table = 'v_ipd_list';

    private ?bool $ipdItemTypeHasSortOrder = null;

    private function ipdGroupOrderExpr(string $column): string
    {
        return "CASE "
            . "WHEN UPPER(" . $column . ") LIKE '%REGISTRATION%' THEN 10 "
            . "WHEN UPPER(" . $column . ") LIKE '%EMERGENCY%' OR UPPER(" . $column . ") LIKE '%CASUALTY%' THEN 15 "
            . "WHEN UPPER(" . $column . ") LIKE '%DAY CARE%' OR UPPER(" . $column . ") LIKE '%DAYCARE%' THEN 18 "
            . "WHEN UPPER(" . $column . ") LIKE '%ACCOMMOD%' OR UPPER(" . $column . ") LIKE '%ACCOMOD%' OR UPPER(" . $column . ") LIKE '%BEDSIDE%' THEN 20 "
            . "WHEN UPPER(" . $column . ") LIKE '%SURGERY%' OR UPPER(" . $column . ") LIKE '%OPERATION%' THEN 30 "
            . "WHEN UPPER(" . $column . ") LIKE '%PROCEDURE%' THEN 40 "
            . "WHEN UPPER(" . $column . ") LIKE '%PROFESSIONAL%' OR UPPER(" . $column . ") LIKE '%DOCTOR VISIT%' THEN 50 "
            . "WHEN UPPER(" . $column . ") LIKE '%LAB%' OR UPPER(" . $column . ") LIKE '%PATHO%' OR UPPER(" . $column . ") LIKE '%RADIO%' THEN 90 "
            . "ELSE 70 END";
    }

    private function ipdItemTypeHasSortOrder(): bool
    {
        if ($this->ipdItemTypeHasSortOrder === null) {
            $this->ipdItemTypeHasSortOrder = $this->db->fieldExists('sort_order', 'ipd_item_type');
        }

        return $this->ipdItemTypeHasSortOrder;
    }

    public function getCurrentAdmissions(): array
    {
        $builder = $this->baseIpdListQuery();
        $builder->select("i.id,i.ipd_code,p.p_code,p.p_fname,p.p_rname,")
            ->select("i.admission_type,i.triage_level,i.is_mlc,i.converted_from_type,i.converted_from_code,i.daycare_procedure_name,")
            ->select("concat('Bed No :',b.bed_number,'[',w.ward_name,']') as Bed_Desc,")
            ->select("date_format(i.register_date,'%d-%m-%Y') as str_register_date,")
            ->select("if(i.ipd_status = 0,(to_days(sysdate()) - to_days(i.register_date)),(to_days(i.discharge_date) - to_days(i.register_date))) as no_days,")
            ->select("ipd_doc_list.doc_name as doc_name,")
            ->select("if((o.id is not null),in_master.short_name,'Direct') as admit_type,")
            ->select("if((o.id is not null),concat(s.app_status,'/',o.org_approved_amount),'') as Org_Status,")
            ->select("o.insurance_no_1 as insurance_no_1,")
            ->select("i.charge_amount as charge_amount,i.med_amount as med_amount,i.total_paid_amount as paid_amount,")
            ->select("(i.total_paid_amount - (i.charge_amount + i.med_amount)) as balance,")
            ->select("s.color as color", false)
            ->where('i.ipd_status', 0);

        return $builder->get()->getResult();
    }

    public function getIpdTableData(array $request): array
    {
        $columns = [
            'ipd_code',
            'p_code',
            'p_fname',
            'admit_type',
            'insurance_no_1',
            'doc_name',
            'Disstatus',
            'str_register_date',
            'str_discharge_date',
            'status_desc',
            'action',
        ];

        $totalBuilder = $this->baseIpdListQuery();
        $totalData = $totalBuilder->countAllResults();

        $filteredBuilder = $this->baseIpdListQuery();
        $this->applyDataTableFilters($filteredBuilder, $request);
        $totalFiltered = $filteredBuilder->countAllResults();

        $dataBuilder = $this->baseIpdListQuery();
        $this->applyDataTableFilters($dataBuilder, $request);

        $orderColumn = $columns[0];
        $orderDir = 'desc';
        if (! empty($request['order'][0]['column']) && is_numeric($request['order'][0]['column'])) {
            $orderIndex = (int) $request['order'][0]['column'];
            $orderColumn = $columns[$orderIndex] ?? $columns[0];
            $orderDir = ($request['order'][0]['dir'] ?? 'desc') === 'asc' ? 'asc' : 'desc';
        }

        $start = isset($request['start']) ? (int) $request['start'] : 0;
        $length = isset($request['length']) ? (int) $request['length'] : 10;

        $rows = $dataBuilder
            ->select(
                "i.ipd_code,p.p_code,p.p_fname,
                i.admission_type, i.triage_level, i.is_mlc, i.converted_from_type, i.converted_from_code,
                if((o.id is not null),in_master.short_name,'Direct') as admit_type,
                o.insurance_no_1 as insurance_no_1,
                o.insurance_no_2 as insurance_no_2,
                ipd_doc_list.doc_name as doc_name,
                i.ipd_status as ipd_status_int,
                if(i.ipd_status = 1,'Discharged','Admit') as Disstatus,
                date_format(i.register_date,'%d-%m-%Y') as str_register_date,
                date_format(i.discharge_date,'%d-%m-%Y') as str_discharge_date,
                d.status_desc as status_desc,
                i.id as ipd_id",
                false
            )
            ->orderBy($orderColumn, $orderDir)
            ->limit($length, $start)
            ->get()
            ->getResultArray();

        $data = [];
        foreach ($rows as $row) {
            $item = [];
            $ipdId = (int) ($row['ipd_id'] ?? 0);
            $actionHtml = '';
            if ($ipdId > 0) {
                $panelUrl = base_url('billing/ipd/panel/' . $ipdId);
                $actionHtml = '<button type="button" class="btn btn-sm btn-primary text-nowrap px-2" onclick="load_form_div(\'' . $panelUrl . '\',\'maindiv\',\'IPD Panel\');"><i class="bi bi-eye me-1"></i>Open</button>';
            }
            $row['action'] = $actionHtml;

            $rawCode = (string) ($row['ipd_code'] ?? '');
            $admType = (string) ($row['admission_type'] ?? 'ipd');
            $codeBadge = '<span class="fw-bold font-monospace text-dark">' . esc($rawCode) . '</span>';
            if ($admType === 'daycare') {
                $codeBadge .= '<br><span class="badge bg-warning text-dark mt-1" style="font-size:10px;">Day Care</span>';
            } elseif ($admType === 'emergency') {
                $triageLvl = (int) ($row['triage_level'] ?? 0);
                $badgeColor = $triageLvl === 1 ? 'danger' : ($triageLvl === 2 ? 'warning' : ($triageLvl === 3 ? 'warning text-dark' : 'info text-dark'));
                $codeBadge .= '<br><span class="badge bg-' . $badgeColor . ' mt-1" style="font-size:10px;">ER' . ($triageLvl > 0 ? ' ESI-' . $triageLvl : '') . '</span>';
            } elseif (! empty($row['converted_from_type'])) {
                $codeBadge .= '<br><span class="badge bg-secondary mt-1" style="font-size:10px;" title="Converted from ' . esc($row['converted_from_type']) . ' (' . esc($row['converted_from_code'] ?? '') . ')"><i class="bi bi-arrow-repeat"></i> from ' . ucfirst(esc($row['converted_from_type'])) . '</span>';
            }
            if (! empty($row['is_mlc'])) {
                $codeBadge .= ' <span class="badge bg-danger mt-1" style="font-size:10px;">MLC</span>';
            }
            $row['ipd_code'] = $codeBadge;

            $row['p_code'] = '<span class="badge bg-light text-dark border font-monospace" style="font-size:11px;">' . esc($row['p_code'] ?? '') . '</span>';
            $row['p_fname'] = '<span class="fw-semibold text-dark">' . esc($row['p_fname'] ?? '') . '</span>';

            $payerLabel = trim((string) ($row['admit_type'] ?? 'Direct'));
            $isDirect = strtolower($payerLabel) === 'direct' || $payerLabel === '';
            $row['admit_type'] = $isDirect
                ? '<span class="badge bg-light text-dark border">Direct</span>'
                : '<span class="badge bg-primary-subtle text-primary-emphasis border border-primary-subtle">' . esc($payerLabel) . '</span>';

            $memId = trim((string) ($row['insurance_no_1'] ?? ''));
            $claimRef = trim((string) ($row['insurance_no_2'] ?? ''));
            $claimHtml = '';
            if ($claimRef !== '') {
                $claimHtml .= '<div class="font-monospace small fw-semibold text-primary">' . esc($claimRef) . '</div>';
            }
            if ($memId !== '') {
                $claimHtml .= '<div class="font-monospace small text-muted">' . esc($memId) . '</div>';
            }
            $row['insurance_no_1'] = $claimHtml !== '' ? $claimHtml : '<span class="text-muted small">—</span>';

            $docName = trim((string) ($row['doc_name'] ?? ''));
            $row['doc_name'] = $docName !== ''
                ? '<span class="small fw-semibold text-dark">' . esc($docName) . '</span>'
                : '<span class="small text-muted fst-italic">—</span>';

            $isDischarged = (int) ($row['ipd_status_int'] ?? 0) === 1;
            $row['Disstatus'] = $isDischarged
                ? '<span class="badge bg-success-subtle text-success-emphasis border border-success-subtle"><i class="bi bi-check-circle me-1"></i>Discharged</span>'
                : '<span class="badge bg-primary-subtle text-primary-emphasis border border-primary-subtle"><i class="bi bi-hospital me-1"></i>Admitted</span>';

            $row['str_register_date'] = '<span class="text-nowrap small">' . esc($row['str_register_date'] ?? '') . '</span>';
            $disDate = trim((string) ($row['str_discharge_date'] ?? ''));
            $row['str_discharge_date'] = $disDate !== ''
                ? '<span class="text-nowrap small">' . esc($disDate) . '</span>'
                : '<span class="text-muted small">—</span>';

            $disStatusDesc = trim((string) ($row['status_desc'] ?? ''));
            $row['status_desc'] = $disStatusDesc !== ''
                ? '<span class="small ' . (stripos($disStatusDesc, 'pending') !== false ? 'text-muted' : 'text-dark') . '">' . esc($disStatusDesc) . '</span>'
                : '<span class="text-muted small">—</span>';

            foreach ($columns as $column) {
                $item[] = $row[$column] ?? '';
            }
            $data[] = $item;
        }

        return [
            'draw' => (int) ($request['draw'] ?? 0),
            'recordsTotal' => (int) $totalData,
            'recordsFiltered' => (int) $totalFiltered,
            'data' => $data,
        ];
    }

    public function getCashBalanceReport(string $start, string $end): array
    {
        $builder = $this->baseIpdListQuery();
        $builder
            ->select("i.ipd_code,p.p_fname,date_format(i.register_date,'%d-%m-%Y') as str_register_date,")
            ->select("p.p_code,concat(i.contact_person_Name,'M:',i.P_mobile1,' ;',p.mphone1,' ;',i.P_mobile2) as Contact_info,")
            ->select("date_format(i.discharge_date,'%d-%m-%Y') as str_discharge_date,")
            ->select("if((o.id is not null),in_master.short_name,'Direct') as admit_type,")
            ->select("ipd_doc_list.doc_name as doc_name,")
            ->select("concat('Bed No :',b.bed_number,'[',w.ward_name,']') as Bed_Desc,")
            ->select("if((o.id is not null),'0','1') as Direct_Cust,")
            ->select("i.net_amount,i.balance_amount,(i.org_amount_recived+i.total_paid_amount) as sum_of_paid",
                false)
            ->where('i.balance_amount >', 0, false)
            ->where('i.ipd_status', 1)
            ->where('o.id', null)
            ->where("i.register_date >=", $start)
            ->where("i.register_date <=", $end)
            ->orderBy('i.id');

        return $builder->get()->getResult();
    }

    public function getIpdPanelInfo(int $ipdId): array
    {
        $ipdInfo = $this->db->table('ipd_master i')
            ->select("i.*, date_format(i.register_date,'%d-%m-%Y') as str_register_date,")
            ->select("date_format(i.discharge_date,'%d-%m-%Y') as str_discharge_date,")
            ->select("if(i.ipd_status = 0,(to_days(sysdate()) - to_days(i.register_date)),(to_days(i.discharge_date) - to_days(i.register_date))) as no_days,")
            ->select("in_master.ins_company_name as ins_company_name", false)
            ->select("in_master.short_name as ins_short_name", false)
            ->select("o.case_id_code as case_id_code", false)
            ->select("o.Org_insurance_comp as org_insurance_comp", false)
            ->select("o.doc_recd as doc_recd", false)
            ->select("o.insurance_no as insurance_no", false)
            ->select("o.insurance_no_1 as insurance_no_1", false)
            ->select("o.insurance_no_2 as insurance_no_2", false)
            ->select("o.preauth_send as preauth_send", false)
            ->select("o.final_bill_send as final_bill_send", false)
            ->select("o.org_approved_status as org_approved_status", false)
            ->select("o.remark as remark", false)
            ->select("COALESCE(bm.bed_number, bm2.bed_number) as bed_no", false)
            ->select("group_concat(distinct concat_ws(' ', 'Dr.', d.p_fname, d.p_mname, d.p_lname) separator ', ') as r_doc_name", false)
            ->join('organization_case_master o', 'i.case_id = o.id', 'left')
            ->join('hc_insurance in_master', 'in_master.id = o.insurance_id', 'left')
            ->join('bed_master bm', 'bm.current_ipd_id = i.id', 'left')
            ->join(
                '(select max(id) as id, ipd_id from bed_assignment_history group by ipd_id) bah_latest',
                'bah_latest.ipd_id = i.id',
                'left',
                false
            )
            ->join('bed_assignment_history bah', 'bah.id = bah_latest.id', 'left')
            ->join('bed_master bm2', 'bm2.id = bah.bed_id', 'left')
            ->join('ipd_master_doc_list imdl', 'imdl.ipd_id = i.id', 'left')
            ->join('doctor_master d', 'd.id = imdl.doc_id', 'left')
            ->where('i.id', $ipdId)
            ->groupBy('i.id')
            ->get()
            ->getRow();

        if (! $ipdInfo) {
            return [];
        }

        $patient = $this->db->table('patient_master p')
            ->select("p.*, if(p.gender = 1, 'Male', 'Female') as xgender", false)
            ->where('p.id', $ipdInfo->p_id)
            ->get()
            ->getRow();

        return [
            'ipd_info' => $ipdInfo,
            'person_info' => $patient,
        ];
    }

    public function getIpdCharges(int $ipdId): array
    {
        $builder = $this->db->table('ipd_invoice_item i')
            ->select('i.*, t.group_desc')
            ->join('ipd_item_type t', 'i.item_type = t.itype_id', 'left')
            ->where('i.ipd_id', $ipdId);

        if ($this->ipdItemTypeHasSortOrder()) {
            $builder->orderBy('COALESCE(t.sort_order, 0)', 'ASC', false);
        }

        return $builder
            ->orderBy('i.id', 'DESC')
            ->get()
            ->getResult();
    }

    public function getIpdChargesGrouped(int $ipdId): array
    {
        $builder = $this->db->table('ipd_invoice_item i')
            ->select('t.group_desc, i.*, sum(i.item_amount) as xAmount')
            ->select("case when trim(concat_ws('', d.p_fname, d.p_mname, d.p_lname)) = '' then '' else trim(concat_ws(' ', 'Dr.', d.p_fname, d.p_mname, d.p_lname)) end as doctor_display_name", false)
            ->select('ds.spec_names as doctor_specialization', false)
            ->join('ipd_item_type t', 'i.item_type = t.itype_id', 'left')
            ->join('doctor_master d', 'd.id = i.doc_id', 'left')
            ->join(
                '(select s.doc_id, group_concat(distinct m.SpecName separator ", ") as spec_names from doc_spec s join med_spec m on m.id = s.med_spec_id group by s.doc_id) ds',
                'ds.doc_id = i.doc_id',
                'left',
                false
            )
            ->where('i.ipd_id', $ipdId)
            ->groupBy('i.item_type,i.id');

        return $builder
            ->orderBy($this->ipdGroupOrderExpr('t.group_desc'), 'ASC', false)
            ->orderBy('t.group_desc', 'ASC')
            ->orderBy('i.id', 'ASC')
            ->get()
            ->getResult();
    }

    public function getIpdChargesTotal(int $ipdId): float
    {
        $row = $this->db->table('ipd_invoice_item')
            ->select('sum(item_amount) as total_amount')
            ->where('ipd_id', $ipdId)
            ->get()
            ->getRow();

        return (float) ($row->total_amount ?? 0);
    }

    public function getIpdCaseMeta(int $ipdId): array
    {
        $row = $this->db->table('ipd_master i')
            ->select('o.insurance_id')
            ->join('organization_case_master o', 'i.case_id = o.id', 'left')
            ->where('i.id', $ipdId)
            ->get()
            ->getRowArray();

        return $row ?? [];
    }

    public function getIpdDoctorList(): array
    {
        return $this->db->table('doctor_master d')
            ->select("d.id, d.p_fname, IF(COUNT(m.SpecName) > 0, CONCAT(d.p_fname, ' [', GROUP_CONCAT(DISTINCT m.SpecName ORDER BY m.SpecName SEPARATOR ', '), ']'), d.p_fname) as DocSpecName", false)
            ->join('doc_spec s', 'd.id = s.doc_id', 'left')
            ->join('med_spec m', 's.med_spec_id = m.id', 'left')
            ->groupStart()
                ->where('d.active', 1)
                ->orWhere('d.active IS NULL', null, false)
            ->groupEnd()
            ->groupBy(['d.id', 'd.p_fname'])
            ->orderBy('d.p_fname', 'ASC')
            ->get()
            ->getResult();
    }

    public function getDoctorVisitFeeTypes(): array
    {
        if (! $this->db->tableExists('doc_ipd_fee_type')) {
            return [];
        }

        return $this->db->table('doc_ipd_fee_type')
            ->select('id, fee_type')
            ->orderBy('fee_type', 'ASC')
            ->get()
            ->getResultArray();
    }

    public function getDoctorVisitFeeMap(array $doctorIds): array
    {
        if (empty($doctorIds) || ! $this->db->tableExists('doc_ipd_fee') || ! $this->db->tableExists('doc_ipd_fee_type')) {
            return [];
        }

        $builder = $this->db->table('doc_ipd_fee d')
            ->select('d.doc_id, d.doc_fee_type as fee_type_id, d.doc_fee_desc, d.amount, t.fee_type')
            ->join('doc_ipd_fee_type t', 't.id = d.doc_fee_type', 'left')
            ->whereIn('d.doc_id', array_map('intval', $doctorIds));

        if ($this->db->fieldExists('isdelete', 'doc_ipd_fee')) {
            $builder->where('d.isdelete', 0);
        }

        $rows = $builder->orderBy('d.id', 'ASC')->get()->getResultArray();

        $map = [];
        foreach ($rows as $row) {
            $docId = (int) ($row['doc_id'] ?? 0);
            $feeTypeId = (int) ($row['fee_type_id'] ?? 0);
            if ($docId <= 0 || $feeTypeId <= 0) {
                continue;
            }

            $feeType = (string) ($row['fee_type'] ?? '');
            $feeDesc = trim((string) ($row['doc_fee_desc'] ?? ''));
            if ($feeDesc === '') {
                $feeDesc = $feeType;
            }

            $map[$docId][$feeTypeId] = [
                'fee_type_id' => $feeTypeId,
                'fee_type' => $feeType,
                'fee_desc' => $feeDesc,
                'amount' => (float) ($row['amount'] ?? 0),
            ];
        }

        return $map;
    }

    public function getDoctorVisitFeeDetail(int $docId, int $feeTypeId = 0): ?array
    {
        if ($docId <= 0 || ! $this->db->tableExists('doc_ipd_fee') || ! $this->db->tableExists('doc_ipd_fee_type')) {
            return null;
        }

        $builder = $this->db->table('doc_ipd_fee d')
            ->select('d.id, d.doc_id, d.doc_fee_type as fee_type_id, d.doc_fee_desc, d.amount, t.fee_type')
            ->join('doc_ipd_fee_type t', 't.id = d.doc_fee_type', 'left')
            ->where('d.doc_id', $docId);

        if ($this->db->fieldExists('isdelete', 'doc_ipd_fee')) {
            $builder->where('d.isdelete', 0);
        }

        if ($feeTypeId > 0) {
            $builder->where('d.doc_fee_type', $feeTypeId);
        }

        $row = $builder->orderBy('d.id', 'ASC')->get()->getRowArray();
        if (! is_array($row) || empty($row)) {
            return null;
        }

        $feeType = (string) ($row['fee_type'] ?? '');
        $feeDesc = trim((string) ($row['doc_fee_desc'] ?? ''));
        if ($feeDesc === '') {
            $feeDesc = $feeType;
        }

        return [
            'id' => (int) ($row['id'] ?? 0),
            'doc_id' => (int) ($row['doc_id'] ?? 0),
            'fee_type_id' => (int) ($row['fee_type_id'] ?? 0),
            'fee_type' => $feeType,
            'fee_desc' => $feeDesc,
            'amount' => (float) ($row['amount'] ?? 0),
        ];
    }

    public function getBankPaymentSources(): array
    {
        return $this->db->table('hospital_bank m')
            ->select('s.id,s.pay_type,m.bank_name')
            ->join('hospital_bank_payment_source s', 'm.id = s.bank_id')
            ->get()
            ->getResult();
    }

    public function getDoctorNameById(int $docId): string
    {
        $row = $this->db->table('doctor_master')
            ->select('p_fname')
            ->where('id', $docId)
            ->get()
            ->getRow();

        return (string) ($row->p_fname ?? '');
    }

    public function getIpdPackages(int $ipdId): array
    {
        return $this->db->table('ipd_package')
            ->where('ipd_id', $ipdId)
            ->orderBy('id', 'DESC')
            ->get()
            ->getResult();
    }

    public function getIpdInvoiceItems(int $ipdId, bool $excludePackage = false): array
    {
        $docSpecSubquery = '(select s.doc_id, group_concat(distinct m.SpecName separator ", ") as spec_names from doc_spec s join med_spec m on m.id = s.med_spec_id group by s.doc_id) ds';

        $builder = $this->db->table('ipd_invoice_item i')
            ->select('t.group_desc,i.*')
            ->select("case when trim(concat_ws('', d.p_fname, d.p_mname, d.p_lname)) = '' then '' else trim(concat_ws(' ', 'Dr.', d.p_fname, d.p_mname, d.p_lname)) end as doctor_display_name", false)
            ->select('ds.spec_names as doctor_specialization', false)
            ->join('ipd_item_type t', 'i.item_type = t.itype_id', 'left')
            ->join('doctor_master d', 'd.id = i.doc_id', 'left')
            ->join($docSpecSubquery, 'ds.doc_id = i.doc_id', 'left', false)
            ->where('i.ipd_id', $ipdId);

        if ($excludePackage) {
            $builder->where('i.package_id', 0);
        }

        return $builder
            ->orderBy($this->ipdGroupOrderExpr('t.group_desc'), 'ASC', false)
            ->orderBy('t.group_desc', 'ASC')
            ->orderBy('i.id', 'ASC')
            ->get()
            ->getResult();
    }

    public function getIpdInvoiceCharges(int $ipdId): array
    {
        return $this->db->table('invoice_master i')
            ->select('l.group_desc as Charge_type,t.item_name as idesc,t.item_rate,')
            ->select('t.org_code as orgcode,sum(t.item_qty) as no_qty,sum(t.item_amount) as amount', false)
            ->join('invoice_item t', 't.inv_master_id = i.id')
            ->join('hc_item_type l', 't.item_type = l.itype_id', 'left')
            ->where('i.ipd_id', $ipdId)
            ->where('i.ipd_include', 1)
            ->groupBy('i.ipd_id,t.item_id,t.item_rate,l.group_desc,t.org_code,t.item_name')
                ->orderBy($this->ipdGroupOrderExpr('l.group_desc'), 'ASC', false)
            ->orderBy('Charge_type', 'ASC')
            ->get()
            ->getResult();
    }

    public function getIpdMedicalCredits(int $ipdId): array
    {
        return $this->db->table('invoice_med_master')
            ->where('ipd_credit', 1)
            ->where('ipd_credit_type', 1)
            ->where('ipd_id', $ipdId)
            ->orderBy('id', 'DESC')
            ->get()
            ->getResult();
    }

    public function getIpdInsurance(int $ipdId): array
    {
        $row = $this->db->table('ipd_master i')
            ->select('ins.*')
            ->join('organization_case_master o', 'i.case_id = o.id', 'left')
            ->join('hc_insurance ins', 'ins.id = o.insurance_id', 'left')
            ->where('i.id', $ipdId)
            ->get()
            ->getRowArray();

        return $row ?? [];
    }

    public function getPackageListForInsurance(int $insuranceId): array
    {
        return $this->db->table('package p')
            ->select('p.id,p.ipd_pakage_name,p.Pakage_Min_Amount,i.hc_insurance_id,')
            ->select('i.code,if(i.hc_insurance_id is null,p.Pakage_Min_Amount,i.i_amount) as amount1', false)
            ->select("if(i.hc_insurance_id is null,Concat(' Rs. ',p.Pakage_Min_Amount),Concat('[ Rs. ',i.i_amount,' /Org.Code ',i.code,']')) as org_code", false)
            ->join(
                'package_insurance i',
                'p.id = i.hc_items_id and i.hc_insurance_id = ' . (int) $insuranceId,
                'left'
            )
            ->orderBy('p.ipd_pakage_name', 'ASC')
            ->get()
            ->getResult();
    }

    public function getAyushmanSpecialities(): array
    {
        if (! $this->db->tableExists('ayushman_package_master')) {
            return [];
        }

        return $this->db->table('ayushman_package_master')
            ->select('speciality_code, speciality_name')
            ->groupBy('speciality_code, speciality_name')
            ->orderBy('speciality_name', 'ASC')
            ->get()
            ->getResultArray();
    }

    public function searchAyushmanPackages(string $query = '', string $specialityCode = '', int $limit = 25): array
    {
        if (! $this->db->tableExists('ayushman_package_master')) {
            return [];
        }

        $builder = $this->db->table('ayushman_package_master a')
            ->select('a.id, a.speciality_code, a.speciality_name, a.procedure_code, a.procedure_name, a.package_amount, a.preauth_required, a.procedure_type, a.government_reserved, a.pre_investigations, a.post_investigations, a.linked_package_id')
            ->select('p.ipd_pakage_name as linked_package_name', false)
            ->join('package p', 'p.id = a.linked_package_id', 'left');

        if ($specialityCode !== '') {
            $builder->where('a.speciality_code', $specialityCode);
        }

        $query = trim($query);
        if ($query !== '') {
            $builder->groupStart()
                ->like('a.procedure_code', $query)
                ->orLike('a.procedure_name', $query)
                ->orLike('a.speciality_name', $query)
                ->groupEnd();
        }

        $limit = max(1, min(100, $limit));

        return $builder
            ->orderBy('a.speciality_name', 'ASC')
            ->orderBy('a.procedure_name', 'ASC')
            ->limit($limit)
            ->get()
            ->getResultArray();
    }

    public function getAyushmanPackageById(int $id): ?array
    {
        if ($id <= 0 || ! $this->db->tableExists('ayushman_package_master')) {
            return null;
        }

        $row = $this->db->table('ayushman_package_master')
            ->where('id', $id)
            ->get()
            ->getRowArray();

        return is_array($row) && ! empty($row) ? $row : null;
    }

    public function getAllPackageOptions(): array
    {
        return $this->db->table('package p')
            ->select('p.id, p.ipd_pakage_name, p.Pakage_Min_Amount, g.pakage_group_name')
            ->join('package_group g', 'g.pak_id = p.pakage_group_id', 'left')
            ->orderBy('g.pakage_group_name', 'ASC')
            ->orderBy('p.ipd_pakage_name', 'ASC')
            ->get()
            ->getResultArray();
    }

    public function updateAyushmanPackageLink(int $ayushmanId, int $linkedPackageId): bool
    {
        if ($ayushmanId <= 0 || ! $this->db->tableExists('ayushman_package_master')) {
            return false;
        }

        $exists = $this->db->table('ayushman_package_master')
            ->select('id')
            ->where('id', $ayushmanId)
            ->get(1)
            ->getRowArray();

        if (! is_array($exists) || empty($exists)) {
            return false;
        }

        $update = [
            'linked_package_id' => $linkedPackageId > 0 ? $linkedPackageId : null,
            'updated_at' => date('Y-m-d H:i:s'),
        ];

        $this->db->table('ayushman_package_master')
            ->where('id', $ayushmanId)
            ->update($update);

        return true;
    }

    public function getAyushmanChecklistForIpd(int $ipdId): array
    {
        if ($ipdId <= 0 || ! $this->db->tableExists('ayushman_package_master')) {
            return [];
        }

        return $this->db->table('ipd_package p')
            ->select('p.id as ipd_package_id, p.package_name, p.package_desc, p.comment, p.org_code, p.package_Amount')
            ->select('a.id as ayushman_id, a.speciality_code, a.speciality_name, a.procedure_code, a.procedure_name, a.preauth_required, a.pre_investigations, a.post_investigations, a.linked_package_id')
            ->join('ayushman_package_master a', 'a.procedure_code = p.org_code', 'inner')
            ->where('p.ipd_id', $ipdId)
            ->orderBy('p.id', 'DESC')
            ->get()
            ->getResultArray();
    }

    public function getPackageWithInsurance(int $packageId, int $insuranceId): ?object
    {
        return $this->db->table('package p')
            ->select('p.id,p.ipd_pakage_name,p.Pakage_Min_Amount,p.Pakage_description,')
            ->select('i.hc_insurance_id,i.code,if(i.hc_insurance_id is null,p.Pakage_Min_Amount,i.i_amount) as amount1', false)
            ->join(
                'package_insurance i',
                'p.id = i.hc_items_id and i.hc_insurance_id = ' . (int) $insuranceId,
                'left'
            )
            ->where('p.id', $packageId)
            ->get()
            ->getRow();
    }

    public function getDiagnosisCharges(int $ipdId): array
    {
        return $this->db->table('invoice_master i')
            ->select("i.id as inv_id,i.invoice_code,sum(t.item_amount) as amount,i.refer_by_other,")
            ->select("date_format(i.inv_date,'%d-%m-%Y') as str_date,i.ipd_include,")
            ->select('group_concat(distinct c.group_desc) as charge_list', false)
            ->join('invoice_item t', 'i.id = t.inv_master_id', 'left')
            ->join('hc_item_type c', 't.item_type = c.itype_id', 'left')
            ->where('i.payment_status', 1)
            ->where('i.ipd_id', $ipdId)
            ->groupBy('i.id')
            ->orderBy('i.id', 'DESC')
            ->get()
            ->getResult();
    }

    public function updateDiagnosisChargeInclude(int $ipdId, int $invoiceId, int $include): bool
    {
        if ($ipdId <= 0 || $invoiceId <= 0) {
            return false;
        }

        $exists = $this->db->table('invoice_master')
            ->select('id')
            ->where('id', $invoiceId)
            ->where('ipd_id', $ipdId)
            ->get(1)
            ->getRowArray();
        if (! is_array($exists) || empty($exists)) {
            return false;
        }

        $builder = $this->db->table('invoice_master');
        $builder->where('id', $invoiceId)
            ->where('ipd_id', $ipdId)
            ->set('ipd_include', $include > 0 ? 1 : 0)
            ->update();

        return true;
    }

    public function getPayments(int $ipdId): array
    {
        return $this->db->table('payment_history')
            ->select("*,date_format(payment_date,'%d-%M-%Y') as pay_date_str,concat(if(payment_mode=1,'Cash','Bank'),if(credit_debit=0,'','-Return')) as pay_mode", false)
            ->where('payof_type', 4)
            ->where('payof_id', $ipdId)
            ->orderBy('id', 'DESC')
            ->get()
            ->getResult();
    }

    public function getMedicalBills(int $ipdId): array
    {
        return $this->db->table('invoice_med_master')
            ->where('ipd_id >', 0)
            ->where('ipd_id', $ipdId)
            ->where('ipd_credit', 1)
            ->orderBy('id', 'DESC')
            ->get()
            ->getResult();
    }

    public function getMedicalBillDetails(int $ipdId, int $invoiceId): array
    {
        $invoice = $this->db->table('invoice_med_master')
            ->where('id', $invoiceId)
            ->where('ipd_id', $ipdId)
            ->where('ipd_credit', 1)
            ->get(1)
            ->getRow();

        if ($invoice === null) {
            return [];
        }

        return [
            'invoice' => $invoice,
            'items' => $this->db->table('inv_med_item')
                ->where('inv_med_id', $invoiceId)
                ->orderBy('id', 'ASC')
                ->get()
                ->getResult(),
        ];
    }

    public function getBillDetails(int $ipdId): array
    {
        return $this->db->table('ipd_master')
            ->where('id', $ipdId)
            ->get()
            ->getResult();
    }

    public function getDischargeInfo(int $ipdId): array
    {
        return $this->db->table('ipd_master i')
            ->select('i.*, d.status_desc')
            ->join('ipd_discharg_status d', 'i.discarge_patient_status = d.id', 'left')
            ->where('i.id', $ipdId)
            ->get()
            ->getResult();
    }

    public function getNursingChargeHistory(int $ipdId): array
    {
        if (! $this->db->tableExists('nursing_ipd_charges')) {
            return [];
        }

        $builder = $this->db->table('nursing_ipd_charges')
            ->select('charge_id, item_name, item_type, doctor_name, visit_date, visit_time, qty, rate, amount, remarks, include_in_bill')
            ->where('ipd_id', $ipdId);

        if ($this->db->fieldExists('include_in_bill', 'nursing_ipd_charges')) {
            $builder->where('include_in_bill', 1);
        }

        return $builder
            ->orderBy('charge_id', 'DESC')
            ->get()
            ->getResultArray();
    }

    private function baseIpdListQuery()
    {
        $builder = $this->db->table('ipd_master i');

        $builder->join('patient_master p', 'i.p_id = p.id');
        $builder->join('ipd_discharg_status d', 'i.discarge_patient_status = d.id', 'left');
        $builder->join(
            '(organization_case_master o join hc_insurance in_master on in_master.id = o.insurance_id'
                . ' join org_approved_status s on o.org_approved_status_id = s.id)',
            'i.case_id = o.id',
            'left',
            false
        );
        $builder->join(
            '(select max(id) as id, ipd_id from bed_assignment_history group by ipd_id) bah_latest',
            'bah_latest.ipd_id = i.id',
            'left',
            false
        );
        $builder->join('bed_assignment_history bah', 'bah.id = bah_latest.id', 'left');
        $builder->join('bed_master b', 'b.id = bah.bed_id', 'left');
        $builder->join('ward_master w', 'w.id = bah.ward_id', 'left');
        $builder->join(
            "(select i.ipd_id,
                group_concat(distinct concat_ws(' ', 'Dr.', d.p_fname, d.p_mname, d.p_lname)) as doc_name,
                group_concat(distinct d.id) as doc_list
            from ipd_master_doc_list i
            join doctor_master d on i.doc_id = d.id
            group by i.ipd_id) ipd_doc_list",
            'i.id = ipd_doc_list.ipd_id',
            'left',
            false
        );

        return $builder;
    }

    private function applyDataTableFilters($builder, array $request): void
    {
        $columns = $request['columns'] ?? [];

        $ipdCode = trim((string) ($columns[0]['search']['value'] ?? ''));
        if ($ipdCode !== '') {
            $builder->like('ipd_code', $ipdCode, 'both');
        }

        $pCode = trim((string) ($columns[1]['search']['value'] ?? ''));
        if ($pCode !== '') {
            $builder->like('p_code', $pCode, 'after');
        }

        $pName = trim((string) ($columns[2]['search']['value'] ?? ''));
        if ($pName !== '') {
            $builder->like('p_fname', $pName, 'both');
        }

        $admitType = trim((string) ($columns[3]['search']['value'] ?? ''));
        if ($admitType !== '') {
            $builder->groupStart()
            ->like('in_master.short_name', $admitType, 'both')
            ->orLike('in_master.ins_company_name', $admitType, 'both')
            ->orLike("if((o.id is not null),in_master.short_name,'Direct')", $admitType, 'both', null, false)
                ->groupEnd();
        }

        $claimNo = trim((string) ($columns[4]['search']['value'] ?? ''));
        if ($claimNo !== '') {
            $builder->groupStart()
                ->like('o.insurance_no_1', $claimNo, 'both')
                ->orLike('o.insurance_no_2', $claimNo, 'both')
                ->groupEnd();
        }

        $docName = trim((string) ($columns[5]['search']['value'] ?? ''));
        if ($docName !== '') {
            $builder->like('doc_name', $docName, 'both');
        }

        $statusFilter = trim((string) ($columns[6]['search']['value'] ?? ''));
        if ($statusFilter === '0' || strtolower($statusFilter) === 'admit') {
            $builder->where('i.ipd_status', 0);
        } elseif ($statusFilter === '1' || strtolower($statusFilter) === 'discharged') {
            $builder->where('i.ipd_status', 1);
        }

        $dateFilter = trim((string) ($columns[7]['search']['value'] ?? ''));
        if ($dateFilter !== '') {
            $rangeParts = explode('/', $dateFilter);
            if (count($rangeParts) === 3) {
                [$start, $end, $type] = $rangeParts;
                $escapedStart = $this->db->escape($start);
                $escapedEnd = $this->db->escape($end);
                if ($type === '0') {
                    $builder->where("Date(i.register_date) >=", $escapedStart, false)
                        ->where("Date(i.register_date) <=", $escapedEnd, false);
                } elseif ($type === '1') {
                    $builder->where("Date(i.discharge_date) >=", $escapedStart, false)
                        ->where("Date(i.discharge_date) <=", $escapedEnd, false);
                } else {
                    $builder
                        ->groupStart()
                        ->groupStart()
                        ->where("Date(i.register_date) >=", $escapedStart, false)
                        ->where("Date(i.register_date) <=", $escapedEnd, false)
                        ->groupEnd()
                        ->orGroupStart()
                        ->where("Date(i.discharge_date) >=", $escapedStart, false)
                        ->where("Date(i.discharge_date) <=", $escapedEnd, false)
                        ->groupEnd()
                        ->groupEnd();
                }
            }
        }
    }
}
