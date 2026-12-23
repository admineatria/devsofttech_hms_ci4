<?php

namespace App\Controllers\Billing;

use App\Controllers\BaseController;
use App\Models\InvoiceModel;
use Mpdf\Mpdf;

class Charges extends BaseController
{
    private function hasChargeEditGrant(int $invoiceId): bool
    {
        if ($invoiceId <= 0 || ! function_exists('auth') || ! auth()->loggedIn()) {
            return false;
        }
        $uid = (int) (auth()->user()->id ?? 0);
        return (new \App\Libraries\BridgeNotifyService())->hasActiveRecordGrant($uid, 'charge_invoice', (string) $invoiceId, 'charge_invoice_edit');
    }

    private function hasAnyActiveChargeGrant(): bool
    {
        if (! function_exists('auth') || ! auth()->loggedIn() || ! $this->db->tableExists('hmis_record_access_grants')) {
            return false;
        }
        $uid = (int) (auth()->user()->id ?? 0);
        if ($uid <= 0) {
            return false;
        }
        return $this->db->table('hmis_record_access_grants')
            ->where('user_id', $uid)
            ->where('entity_type', 'charge_invoice')
            ->where('closed_at IS NULL', null, false)
            ->where('expires_at >=', date('Y-m-d H:i:s'))
            ->countAllResults() > 0;
    }

    private function requirePermission(string $permission, ?int $grantInvoiceId = null, bool $allowAnyChargeGrant = false)
    {
        $user = auth()->user();
        $allowed = $user && $user->can($permission);

        if (! $allowed && $permission === 'billing.charges.edit') {
            if ($grantInvoiceId !== null && $grantInvoiceId > 0 && $this->hasChargeEditGrant($grantInvoiceId)) {
                $allowed = true;
            } elseif ($allowAnyChargeGrant && $this->hasAnyActiveChargeGrant()) {
                $allowed = true;
            }
        }

        if (! $allowed) {
            if ($this->request->isAJAX()) {
                return $this->response->setStatusCode(403)->setJSON([
                    'update' => 0,
                    'error_text' => 'Permission denied',
                    'csrfName' => csrf_token(),
                    'csrfHash' => csrf_hash(),
                ]);
            }

            return $this->response->setStatusCode(403)->setBody('Forbidden');
        }

        return null;
    }

    public function add(int $pno, int $insId = 0, int $opdId = 0)
    {
        if ($resp = $this->requirePermission('billing.charges.edit')) {
            return $resp;
        }

        $sql = "select *,if(gender=1,'Male','Female') as xgender from patient_master where id='" . (int) $pno . "'";
        $query = $this->db->query($sql);
        $data['person_info'] = $query->getResult();
        if (!empty($data['person_info'])) {
            $row = $data['person_info'][0];
            $row->age = get_age_1($row->dob ?? null, $row->age ?? '', $row->age_in_month ?? '', $row->estimate_dob ?? '');
        }

        if ($opdId > 0) {
            $sql = "select * from opd_master where p_id='" . (int) $pno . "' and opd_id=" . (int) $opdId . " order by opd_id desc limit 1";
        } else {
            $sql = "select * from opd_master where p_id='" . (int) $pno . "' order by opd_id desc limit 1";
        }
        $query = $this->db->query($sql);
        $data['opd_master'] = $query->getResult();

        $selectDoc = 0;
        $opdCode = '';
        if (count($data['opd_master']) > 0) {
            $selectDoc = (int) $data['opd_master'][0]->doc_id;
            $opdCode = $data['opd_master'][0]->opd_code;
        }

        $sql = "select l.doc_id from ipd_master p join ipd_master_doc_list l on p.id=l.ipd_id
            where p.ipd_status=0 and p.p_id=" . (int) $pno;
        $query = $this->db->query($sql);
        $data['ipd_master_docid'] = $query->getResult();
        if (count($data['ipd_master_docid']) > 0) {
            $selectDoc = (int) $data['ipd_master_docid'][0]->doc_id;
        }

        $insCompId = 0;
        if ($insId > 0) {
            $sql = "select * from hc_item_type order by group_desc";
        } else {
            $sql = "select * from hc_item_type where itype_id<>33 order by group_desc";
        }
        $query = $this->db->query($sql);
        $data['labitemtype'] = $query->getResult();

        if ($insId > 0) {
            $sql = "select * from hc_insurance_card where id=" . (int) $insId;
            $query = $this->db->query($sql);
            $data['hc_insurance_card'] = $query->getResult();
            if (!empty($data['hc_insurance_card'])) {
                $insCompId = (int) $data['hc_insurance_card'][0]->insurance_id;
            }

            $sql = "select * from hc_insurance where id=" . $insCompId;
            $query = $this->db->query($sql);
            $data['insurance'] = $query->getResult();
            if (!empty($data['insurance'])) {
                $pathCash = (int) $data['insurance'][0]->path_cash;
                $pathCredit = (int) $data['insurance'][0]->path_credit;
            }
        }

        $pathCash = $pathCash ?? 1;
        $pathCredit = $pathCredit ?? 1;
        $data['pdata'] = $insCompId;

        $sql = "select * from doctor_master where active=1 order by p_fname";
        $query = $this->db->query($sql);
        $data['doclist'] = $query->getResult();

        if ($insCompId < 2) {
            $sql = "select id,Concat(idesc,' : {',amount,'}') as sdesc from hc_items where itype=1 order by idesc";
        } else {
            $sql = "select m.id,m.itype,m.idesc,m.amount,t.itype_id,t.is_ipd_opd,t.group_desc,
                i.hc_insurance_id,if(i.hc_insurance_id is null,m.amount,i.amount1) as amount1,
                Concat(m.idesc,'{',if(i.hc_insurance_id is null,m.amount,i.amount1),'}',if(i.id is null,'',concat('[',i.code,']'))) as sdesc
                from (hc_items m join hc_item_type t on m.itype=t.itype_id)
                left join (select * from hc_items_insurance where hc_insurance_id=" . $insCompId . " and isdelete=0) as i
                on m.id=i.hc_items_id
                where itype_id=1 order by m.idesc";
        }
        $query = $this->db->query($sql);
        $data['labitem'] = $query->getResult();

        $invoiceModel = new InvoiceModel();

        if ($insId > 0) {
            $sql = "select * from invoice_master where invoice_status=0 and insurance_card_id>0 and attach_id=" . (int) $pno;
        } else {
            $sql = "select * from invoice_master where invoice_status=0 and insurance_card_id=0 and attach_id=" . (int) $pno;
        }
        $query = $this->db->query($sql);
        $data['chk_draft_invoice'] = $query->getResult();

        if (count($data['chk_draft_invoice']) < 1) {
            $data['insert_invoice'] = [
                'attach_type' => '0',
                'opd_code' => $opdCode,
                'attach_id' => $pno,
                'refer_by_id' => $selectDoc,
                'inv_date' => date('Y-m-d H:i:s'),
                'inv_name' => $data['person_info'][0]->p_fname ?? '',
                'insurance_id' => $insCompId,
                'insurance_card_id' => $insId,
                'insurance_cash' => $pathCash,
                'insurance_credit' => $pathCredit,
                'inv_a_code' => $data['person_info'][0]->p_code ?? '',
            ];
            $insertId = $invoiceModel->createInvoice($data['insert_invoice']);
        } else {
            $today = new \DateTime(date('Y-m-d'));
            $invDate = new \DateTime($data['chk_draft_invoice'][0]->inv_date);

            if ($invDate < $today) {
                $data['insert_invoice'] = [
                    'attach_type' => '0',
                    'attach_id' => $pno,
                    'opd_code' => $opdCode,
                    'refer_by_id' => $selectDoc,
                    'inv_date' => date('Y-m-d H:i:s'),
                    'inv_name' => $data['person_info'][0]->p_fname ?? '',
                    'insurance_id' => $insCompId,
                    'insurance_card_id' => $insId,
                    'insurance_cash' => $pathCash,
                    'insurance_credit' => $pathCredit,
                    'inv_a_code' => $data['person_info'][0]->p_code ?? '',
                ];
                $insertId = $invoiceModel->createInvoice($data['insert_invoice']);
            } else {
                $insertId = (int) $data['chk_draft_invoice'][0]->id;
            }
        }

        if ($insertId) {
            $sql = "select * from invoice_master where id=" . $insertId;
            $query = $this->db->query($sql);
            $data['invoiceMaster'] = $query->getResult();

            $sql = "select i.*,t.group_desc from invoice_item i join hc_item_type t on i.item_type=t.itype_id where i.inv_master_id=" . $insertId;
            $query = $this->db->query($sql);
            $data['invoiceDetails'] = $query->getResult();

            $sql = "select sum(item_amount) as Gtotal from invoice_item where inv_master_id=" . $insertId;
            $query = $this->db->query($sql);
            $data['invoiceGtotal'] = $query->getResult();
        }

        $sql = "select *,if(ipd_status=0,DATEDIFF(sysdate(),register_date),DATEDIFF(discharge_date,register_date)) as no_days
            from ipd_master where ipd_status=0 and p_id=" . (int) ($data['invoiceMaster'][0]->attach_id ?? 0);
        $query = $this->db->query($sql);
        $data['ipd_master'] = $query->getResult();

        $data['show_ipd_credit'] = false;
        if (!empty($data['ipd_master']) && !empty($data['invoiceMaster'])) {
            $insuranceCaseId = (int) ($data['invoiceMaster'][0]->insurance_case_id ?? 0);
            $invoiceIpdId = (int) ($data['invoiceMaster'][0]->ipd_id ?? 0);
            $data['show_ipd_credit'] = ($insuranceCaseId === 0 && $invoiceIpdId === 0);
        }

        return view('billing/charges/charges_invoice_edit', $data);
    }

    public function edit(int $invoiceId)
    {
        if ($resp = $this->requirePermission('billing.charges.edit', $invoiceId)) {
            return $resp;
        }

        $invoiceMasterRow = $this->db->table('invoice_master')->where('id', $invoiceId)->get()->getRow();
        if (empty($invoiceMasterRow)) {
            return $this->response->setStatusCode(404)->setBody('Invoice not found');
        }

        $pno = (int) ($invoiceMasterRow->attach_id ?? 0);
        $insId = (int) ($invoiceMasterRow->insurance_card_id ?? 0);
        $insCompId = (int) ($invoiceMasterRow->insurance_id ?? 0);

        $sql = "select *,if(gender=1,'Male','Female') as xgender from patient_master where id='" . (int) $pno . "'";
        $query = $this->db->query($sql);
        $data['person_info'] = $query->getResult();
        if (!empty($data['person_info'])) {
            $row = $data['person_info'][0];
            $row->age = get_age_1($row->dob ?? null, $row->age ?? '', $row->age_in_month ?? '', $row->estimate_dob ?? '');
        }

        if ($insId > 0) {
            $sql = "select * from hc_item_type order by group_desc";
        } else {
            $sql = "select * from hc_item_type where itype_id<>33 order by group_desc";
        }
        $query = $this->db->query($sql);
        $data['labitemtype'] = $query->getResult();

        $sql = "select * from doctor_master where active=1 order by p_fname";
        $query = $this->db->query($sql);
        $data['doclist'] = $query->getResult();

        if ($insCompId < 2) {
            $sql = "select id,Concat(idesc,' : {',amount,'}') as sdesc from hc_items where itype=1 order by idesc";
        } else {
            $sql = "select m.id,m.itype,m.idesc,m.amount,t.itype_id,t.is_ipd_opd,t.group_desc,
                i.hc_insurance_id,if(i.hc_insurance_id is null,m.amount,i.amount1) as amount1,
                Concat(m.idesc,'{',if(i.hc_insurance_id is null,m.amount,i.amount1),'}',if(i.id is null,'',concat('[',i.code,']'))) as sdesc
                from (hc_items m join hc_item_type t on m.itype=t.itype_id)
                left join (select * from hc_items_insurance where hc_insurance_id=" . $insCompId . " and isdelete=0) as i
                on m.id=i.hc_items_id
                where itype_id=1 order by m.idesc";
        }
        $query = $this->db->query($sql);
        $data['labitem'] = $query->getResult();

        $data['pdata'] = $insCompId;

        $sql = "select * from invoice_master where id=" . (int) $invoiceId;
        $query = $this->db->query($sql);
        $data['invoiceMaster'] = $query->getResult();

        $sql = "select i.*,t.group_desc from invoice_item i join hc_item_type t on i.item_type=t.itype_id where i.inv_master_id=" . (int) $invoiceId;
        $query = $this->db->query($sql);
        $data['invoiceDetails'] = $query->getResult();

        $sql = "select sum(item_amount) as Gtotal from invoice_item where inv_master_id=" . (int) $invoiceId;
        $query = $this->db->query($sql);
        $data['invoiceGtotal'] = $query->getResult();

        $sql = "select *,if(ipd_status=0,DATEDIFF(sysdate(),register_date),DATEDIFF(discharge_date,register_date)) as no_days
            from ipd_master where ipd_status=0 and p_id=" . (int) ($data['invoiceMaster'][0]->attach_id ?? 0);
        $query = $this->db->query($sql);
        $data['ipd_master'] = $query->getResult();

        return view('billing/charges/charges_invoice_edit', $data);
    }

    public function listByType()
    {
        if ($resp = $this->requirePermission('billing.charges.edit', null, true)) {
            return $resp;
        }

        $tid = (int) ($this->request->getVar('itype_idv') ?? 0);
        $insId = (int) ($this->request->getVar('ins_id') ?? 0);

        if ($insId > 1) {
            $sql = "select m.id,m.itype,m.idesc,m.amount,t.itype_id,t.is_ipd_opd,t.group_desc,
                i.hc_insurance_id ,if(i.hc_insurance_id is null,m.amount,i.amount1) as amount1,
                Concat(m.idesc,'{',if(i.hc_insurance_id is null,m.amount,i.amount1),'}',if(i.id is null,'',concat('[',i.code,']'))) as sdesc
                from (hc_items m join hc_item_type t on m.itype=t.itype_id)
                left join (select * from hc_items_insurance where hc_insurance_id=" . $insId . " and isdelete=0) as i
                on m.id=i.hc_items_id
                where itype_id=" . $tid . " order by m.idesc";
        } else {
            $sql = "select id,Concat(idesc,' : [',amount,']') as sdesc from hc_items where itype=" . $tid . " order by idesc";
        }

        $query = $this->db->query($sql);
        $labitem = $query->getResult();

        echo '<div class="form-group">';
        echo '<label>Charge Name</label>';
        echo '<select class="form-control input-sm select2" id="itype_name_id" name="itype_name_id">';
        foreach ($labitem as $row) {
            echo '<option value=' . $row->id . '>' . $row->sdesc . '</option>';
        }
        echo '</select></div>';
        echo '<input type="hidden" name="' . csrf_token() . '" value="' . csrf_hash() . '" class="ajax-csrf-token" />';
    }

    public function updateReferDoc()
    {
        $invoiceId = (int) ($this->request->getVar('inv_id') ?? 0);
        if ($resp = $this->requirePermission('billing.charges.edit', $invoiceId)) {
            return $resp;
        }
        $docId = (int) ($this->request->getVar('doc_id') ?? 0);
        $rawDate = (string) ($this->request->getVar('inv_date') ?? '');
        $invDate = str_to_MysqlDate($rawDate);
        if (strpos($rawDate, '-') !== false && strlen($rawDate) === 10) {
            $invDate = $rawDate;
        }

        $user = auth()->user();
        $canEditDate = is_object($user) && method_exists($user, 'can') ? $user->can('billing.charges.date-edit') : false;
        if (!$canEditDate) {
            $existing = $this->db->table('invoice_master')->select('inv_date')->where('id', $invoiceId)->get()->getRowArray();
            if (!empty($existing['inv_date'])) {
                $invDate = $existing['inv_date'];
            }
        }

        if ($docId < 1) {
            $referName = (string) ($this->request->getVar('refername') ?? '');
        } else {
            $sql = "select * from doctor_master where id=" . $docId;
            $query = $this->db->query($sql);
            $docMaster = $query->getResult();
            $referName = $docMaster[0]->p_fname ?? '';
        }

        $dataUpdate = [
            'refer_by_id' => $docId,
            'inv_date' => $invDate,
            'refer_by_other' => $referName,
            'invoice_status' => '1',
        ];

        $invoiceModel = new InvoiceModel();
        $invoiceModel->updateInvoice($dataUpdate, $invoiceId);

        // Auto-lock any active record-scoped edit grant once invoice is finalized/saved
        try {
            $actorId = function_exists('auth') && auth()->loggedIn() ? (int) (auth()->user()->id ?? 0) : null;
            (new \App\Libraries\BridgeNotifyService())->closeRecordGrants('charge_invoice', (string) $invoiceId, 'finalized', null, $actorId);
        } catch (\Throwable $e) {
        }
    }

    public function lockEditGrant(int $invoiceId)
    {
        if (! function_exists('auth') || ! auth()->loggedIn()) {
            return $this->response->setStatusCode(401)->setJSON(['ok' => false]);
        }
        $uid = (int) (auth()->user()->id ?? 0);
        (new \App\Libraries\BridgeNotifyService())->closeRecordGrants('charge_invoice', (string) $invoiceId, 'finished', $uid, $uid);
        return $this->response->setJSON([
            'ok'       => true,
            'csrfName' => csrf_token(),
            'csrfHash' => csrf_hash(),
        ]);
    }

    public function item(int $type)
    {
        $grantInvId = (int) ($this->request->getVar('lab_invoice_id') ?? $this->request->getVar('inv_id') ?? 0);
        if ($resp = $this->requirePermission('billing.charges.edit', $grantInvId)) {
            return $resp;
        }

        $invoiceModel = new InvoiceModel();

        $auditItemOld = null;
        $auditItemNew = null;
        $auditItemLabel = '';
        $auditItemAmt = 0.0;

        if ($type === 1) {
            $insId = (int) ($this->request->getVar('ins_id') ?? 0);
            $itemId = (int) ($this->request->getVar('itype_name_id') ?? 0);

            if ($insId > 1) {
                $sql = "select m.id,m.itype,m.idesc as sdesc,m.amount,t.itype_id,t.is_ipd_opd,t.group_desc,i.isdelete,
                    if(i.hc_insurance_id is null,0,i.hc_insurance_id) as hc_insurance_id,
                    if(i.hc_insurance_id is null,m.amount,i.amount1) as amount1,
                    if(i.hc_insurance_id is null,'',i.code) as org_code
                    from (hc_items m left join hc_items_insurance i on m.id=i.hc_items_id and i.isdelete=0 and i.hc_insurance_id=" . $insId . ")
                    join hc_item_type t on m.itype=t.itype_id where m.id=" . $itemId;
                $query = $this->db->query($sql);
                $itemlist = $query->getResult();

                $itemRate = $itemlist[0]->amount1 ?? 0;
                $orgCode = $itemlist[0]->org_code ?? '';
                $customRate = (float) ($this->request->getVar('input_rate') ?? 0);
                if ($customRate > 0) {
                    $itemRate = $customRate;
                }
                $amountValue = (float) ($this->request->getVar('input_qty') ?? 1) * $itemRate;
            } else {
                $sql = "select id,idesc as sdesc,amount from hc_items where id=" . $itemId;
                $query = $this->db->query($sql);
                $itemlist = $query->getResult();

                $itemRate = $itemlist[0]->amount ?? 0;
                $orgCode = '';
                $customRate = (float) ($this->request->getVar('input_rate') ?? 0);
                if ($customRate > 0) {
                    $itemRate = $customRate;
                }
                $amountValue = (float) ($this->request->getVar('input_qty') ?? 1) * $itemRate;
            }

            $insertInvoiceItem = [
                'inv_master_id' => (int) ($this->request->getVar('lab_invoice_id') ?? 0),
                'item_type' => (int) ($this->request->getVar('itype_idv') ?? 0),
                'item_id' => $itemId,
                'item_name' => $itemlist[0]->sdesc ?? '',
                'item_rate' => $itemRate,
                'item_added_date' => str_to_MysqlDate(date('d/m/Y')),
                'item_qty' => (float) ($this->request->getVar('input_qty') ?? 1),
                'item_amount' => $amountValue,
                'ins_id' => $insId,
                'org_code' => $orgCode,
            ];

            $sql = "select * from invoice_item where inv_master_id=" . (int) ($this->request->getVar('lab_invoice_id') ?? 0) . " and item_id=" . $itemId;
            $query = $this->db->query($sql);
            $itemCheck = $query->getResult();

            if (count($itemCheck) < 1) {
                $invoiceModel->addInvoiceItem($insertInvoiceItem);
                $auditItemNew = ['item_name' => $insertInvoiceItem['item_name'], 'qty' => $insertInvoiceItem['item_qty'], 'rate' => $insertInvoiceItem['item_rate'], 'amount' => $insertInvoiceItem['item_amount']];
                $auditItemLabel = (string) $insertInvoiceItem['item_name'];
                $auditItemAmt = (float) $insertInvoiceItem['item_amount'];
            }
        } elseif ($type === 2) {
            $targetItemId = (int) ($this->request->getVar('itemid') ?? 0);
            $oldItemRow = $this->db->table('invoice_item')->where('id', $targetItemId)->get(1)->getRowArray();
            $amountValue = (float) ($this->request->getVar('update_qty') ?? 1) * (float) ($this->request->getVar('item_rate') ?? 0);
            $updateInvoiceItem = [
                'item_added_date' => str_to_MysqlDate(date('d/m/Y')),
                'item_qty' => (float) ($this->request->getVar('update_qty') ?? 1),
                'item_amount' => $amountValue,
            ];
            $invoiceModel->updateItem($updateInvoiceItem, $targetItemId);
            $auditItemOld = $oldItemRow ? ['item_name' => $oldItemRow['item_name'] ?? '', 'qty' => $oldItemRow['item_qty'] ?? 0, 'amount' => $oldItemRow['item_amount'] ?? 0] : null;
            $auditItemNew = ['item_name' => $oldItemRow['item_name'] ?? ('Item #' . $targetItemId), 'qty' => $updateInvoiceItem['item_qty'], 'amount' => $amountValue];
            $auditItemLabel = (string) ($oldItemRow['item_name'] ?? ('Item #' . $targetItemId));
            $auditItemAmt = $amountValue;
        } else {
            $targetItemId = (int) ($this->request->getVar('itemid') ?? 0);
            $oldItemRow = $this->db->table('invoice_item')->where('id', $targetItemId)->get(1)->getRowArray();
            $invoiceModel->deleteInvoiceItem($targetItemId);
            $auditItemOld = $oldItemRow ? ['item_name' => $oldItemRow['item_name'] ?? '', 'qty' => $oldItemRow['item_qty'] ?? 0, 'amount' => $oldItemRow['item_amount'] ?? 0] : null;
            $auditItemLabel = (string) ($oldItemRow['item_name'] ?? ('Item #' . $targetItemId));
            $auditItemAmt = (float) ($oldItemRow['item_amount'] ?? 0);
        }

        $invoiceId = (int) ($this->request->getVar('lab_invoice_id') ?? 0);
        $sql = "select i.*,t.group_desc from invoice_item i join hc_item_type t on i.item_type=t.itype_id where i.inv_master_id=" . $invoiceId . " Order by i.id";
        $query = $this->db->query($sql);
        $invoiceDetails = $query->getResult();

        $sql = "select * from invoice_master where id=" . $invoiceId;
        $query = $this->db->query($sql);
        $invoiceMaster = $query->getResult();

        $sql = "select sum(item_amount) as Gtotal from invoice_item where inv_master_id=" . $invoiceId;
        $query = $this->db->query($sql);
        $invoiceGtotal = $query->getResult();

        $totalAmount = (float) ($invoiceGtotal[0]->Gtotal ?? 0);
        $discountAmount = (float) ($invoiceMaster[0]->discount_amount ?? 0);
        $netAmount = isset($invoiceMaster[0]->net_amount)
            ? (float) $invoiceMaster[0]->net_amount
            : ($totalAmount - $discountAmount);

        // Audit trail + Mobile App Log notification for Invoice Item Add/Update/Delete
        if ($auditItemLabel !== '') {
            $actionKey = $type === 1 ? 'item_add' : ($type === 2 ? 'item_update' : 'item_delete');
            $actionVerb = $type === 1 ? 'added' : ($type === 2 ? 'updated' : 'removed');
            $invCode = (string) (($invoiceMaster[0]->invoice_code ?? '') ?: ('INV-' . $invoiceId));
            $this->auditClinicalUpdate('billing_charges', $actionKey, $invCode, $auditItemOld, array_merge(
                is_array($auditItemNew) ? $auditItemNew : ['deleted_item' => $auditItemLabel, 'amount' => $auditItemAmt],
                ['new_net_amount' => $netAmount]
            ));
            try {
                $actor = function_exists('auth') && auth()->loggedIn() ? (string) (auth()->user()->username ?? 'Staff') : 'Staff';
                (new \App\Libraries\BridgeNotifyService())->sendRuleAdminAlert(
                    'NOTIFY_RULE_BILL_DISCOUNT',
                    'Invoice Item ' . ucfirst($actionVerb),
                    sprintf('User %s %s "%s" (Rs. %.2f) on Invoice #%s. New Net: Rs. %.2f.', $actor, $actionVerb, $auditItemLabel, $auditItemAmt, $invCode, $netAmount),
                    ['module' => 'billing', 'event' => $actionKey, 'invoice_id' => $invoiceId, 'invoice_code' => $invCode, 'item' => $auditItemLabel, 'amount' => $auditItemAmt, 'net_amount' => $netAmount, 'actor' => $actor],
                    'normal',
                    'log'
                );
            } catch (\Throwable $e) {
            }
        }

        echo '<table class="table table-striped ">
            <tr>
                <th style="width: 10px">#</th>
                <th>Charge Type</th>
                <th>Charge Name</th>
                <th>Rate</th>
                <th>Qty</th>
                <th>Updated Qty</th>
                <th>Amount</th>
                <th></th>
            </tr>';

        // Batch-fetch lab_request charge_item_ids to avoid N+1 query inside the loop
        $labLinkedItemIds = [];
        if (! empty($invoiceDetails)) {
            $detailIds = array_values(array_filter(array_map(static fn ($r) => (int) ($r->id ?? 0), $invoiceDetails)));
            if (! empty($detailIds)) {
                $labRows = $this->db->table('lab_request')
                    ->select('charge_item_id')
                    ->whereIn('charge_item_id', $detailIds)
                    ->get()
                    ->getResultArray();
                foreach ($labRows as $lr) {
                    $labLinkedItemIds[(int) ($lr['charge_item_id'] ?? 0)] = true;
                }
            }
        }

        $srno = 0;
        foreach ($invoiceDetails as $row) {
            $srno++;
            echo '<tr>';
            echo '<td>' . $srno . '</td>';
            echo '<td>' . $row->group_desc . '</td>';
            echo '<td>' . $row->item_name . '</td>';
            if (in_array((int) $row->item_type, [1, 2, 3, 4, 5], true)) {
                echo '<td>' . $row->item_rate . '</td>';
                echo '<td>' . $row->item_qty . '</td>';
                echo '<td>' . $row->item_amount . '</td>';
                echo '<td>';
            } else {
                echo '<td><input type=hidden name="hidden_rate_' . $row->id . '" id="hidden_rate_' . $row->id . '" value="' . $row->item_rate . '" >' . $row->item_rate . '</td>';
                echo '<td><input class="form-control" style="width:100px" name="input_qty_' . $row->id . '" id="input_qty_' . $row->id . '" value="' . $row->item_qty . '" type="number" /></td>';
                echo '<td>' . $row->item_amount . '</td>';
                echo '<td>';
                echo '<button type="button" class="btn btn-primary" id="btn_update" onclick="update_qty(' . $row->id . ')">Update</button>';
            }

            if (! isset($labLinkedItemIds[(int) $row->id])) {
                echo '<td><button type="button" class="btn btn-danger" id="btn_add_fee" onclick="remove_item_invoice(' . $row->id . ')">-Remove</button>';
            }

            echo '</tr>';
        }

        echo '<input type="hidden" id="srno" name="srno" value="' . count($invoiceDetails) . '" />';

        echo '<tr>
                <th style="width: 10px">#</th>
                <th></th>
                <th></th>
                <th></th>
                <th></th>
                <th>Gross Total</th>
                <th>' . ($invoiceGtotal[0]->Gtotal ?? 0) . '</th>
                <th></th>
            </tr>
        </table>';
    }

    public function show(int $invoiceId)
    {
        if ($resp = $this->requirePermission('billing.charges.view')) {
            return $resp;
        }

        $invoiceModel = new InvoiceModel();
        $invoiceModel->updateInvoiceFinal($invoiceId);

        $sql = "select i.*,t.group_desc from invoice_item i join hc_item_type t on i.item_type=t.itype_id
            where i.inv_master_id=" . (int) $invoiceId;
        $query = $this->db->query($sql);
        $data['invoiceDetails'] = $query->getResult();

        $sql = "select *,
            (case payment_mode when 1 then 'Cash' when 2 then 'Bank Card/Online' when 3 then 'IPD Credit' when 4 then 'Org. Credit' else 'Pending' end) as Payment_type_str
            from invoice_master where id=" . (int) $invoiceId;
        $query = $this->db->query($sql);
        $data['invoice_master'] = $query->getResult();

        $insCompId = (int) ($data['invoice_master'][0]->insurance_id ?? 0);
        $insId = (int) ($data['invoice_master'][0]->insurance_card_id ?? 0);

        $sql = "select * from hc_insurance_card where id=" . $insId;
        $query = $this->db->query($sql);
        $data['hc_insurance_card'] = $query->getResult();

        $sql = "select * from hc_insurance where id=" . $insCompId;
        $query = $this->db->query($sql);
        $data['insurance'] = $query->getResult();

        $sql = "select p.*,f.full_path as profile_picture
            from patient_master p
            left join file_upload_data f on p.profile_file_id=f.id
            where p.id=" . (int) ($data['invoice_master'][0]->attach_id ?? 0);
        $query = $this->db->query($sql);
        $data['patient_master'] = $query->getResult();
        if (!empty($data['patient_master'])) {
            $row = $data['patient_master'][0];
            $row->age = get_age_1($row->dob ?? null, $row->age ?? '', $row->age_in_month ?? '', $row->estimate_dob ?? '');
            $row->xgender = ($row->gender ?? 0) == 1 ? 'Male' : 'Female';
        }

        $sql = "select * from ipd_master where ipd_status=0 and p_id=" . (int) ($data['invoice_master'][0]->attach_id ?? 0);
        if (($data['invoice_master'][0]->ipd_id ?? 0) > 0) {
            $sql = "select * from ipd_master where id=" . (int) $data['invoice_master'][0]->ipd_id;
        }
        $query = $this->db->query($sql);
        $data['ipd_master'] = $query->getResult();

        $data['show_ipd_credit'] = false;
        if (! empty($data['ipd_master'])) {
            $insuranceCaseId = (int) ($data['invoice_master'][0]->insurance_case_id ?? 0);
            $invoiceIpdId = (int) ($data['invoice_master'][0]->ipd_id ?? 0);
            $data['show_ipd_credit'] = ($insuranceCaseId === 0 && $invoiceIpdId === 0);
        }

        $sql = "select * from invoice_item i join hc_item_type t on i.item_type=t.itype_id
            where t.is_ipd_opd=2 and i.inv_master_id=" . (int) $invoiceId;
        $query = $this->db->query($sql);
        $ipdCredit = $query->getResult();
        $data['IPD_Credit'] = count($ipdCredit) > 0 ? '1' : '0';

        $sql = "select * from organization_case_master where case_type=0 and status=0 and p_id=" . (int) ($data['invoice_master'][0]->attach_id ?? 0);
        if (($data['invoice_master'][0]->insurance_case_id ?? 0) > 0) {
            $sql = "select * from organization_case_master where case_type=0 and id=" . (int) $data['invoice_master'][0]->insurance_case_id;
        } elseif (count($data['ipd_master']) > 0) {
            if (($data['ipd_master'][0]->case_id ?? 0) > 0) {
                $sql = "select * from organization_case_master where case_type=0 and id=" . (int) $data['ipd_master'][0]->case_id;
            }
        }
        $query = $this->db->query($sql);
        $data['case_master'] = $query->getResult();

        $sql = "select s.id,s.pay_type,m.bank_name from hospital_bank m join hospital_bank_payment_source s on m.id=s.bank_id";
        $query = $this->db->query($sql);
        $data['bank_data'] = $query->getResult();

        $sql = "select sum(if(credit_debit=0,amount,amount*-1)) as paid_amount
            from payment_history where payof_type=2 and payof_id=" . (int) $invoiceId;
        $query = $this->db->query($sql);
        $data['payment_history'] = $query->getResult();

        $paidAmount = 0;
        if (!empty($data['payment_history']) && $data['payment_history'][0]->paid_amount) {
            $paidAmount = (float) $data['payment_history'][0]->paid_amount;
        }

        $data['paid_amount'] = $paidAmount;
        $netAmount = (float) ($data['invoice_master'][0]->net_amount ?? 0);
        $paymentMode = (int) ($data['invoice_master'][0]->payment_mode ?? 0);
        $data['pending_amount'] = ($paymentMode === 3 || $paymentMode === 4) ? 0 : ($netAmount - $paidAmount);

        // Record-scoped Mobile Approval support for users without billing.charges.edit
        $currentUser = function_exists('auth') && auth()->loggedIn() ? auth()->user() : null;
        $currentUid = (int) ($currentUser->id ?? 0);
        $hasDirectEdit = $currentUser && method_exists($currentUser, 'can') && $currentUser->can('billing.charges.edit');
        $data['has_temp_edit_grant'] = ! $hasDirectEdit && $this->hasChargeEditGrant($invoiceId);
        $data['eligible_edit_approver'] = null;
        if (! $hasDirectEdit && ! $data['has_temp_edit_grant'] && $currentUid > 0) {
            try {
                $notifySvc = new \App\Libraries\BridgeNotifyService();
                if ($notifySvc->isConfigured()) {
                    $data['eligible_edit_approver'] = $notifySvc->resolveApproverForUser($currentUid, 'billing', 'billing.charges.edit');
                }
            } catch (\Throwable $e) {
            }
        }

        return view('billing/charges/charges_invoice_show', $data);
    }

    public function confirm_payment()
    {
        if (!$this->request->isAJAX()) {
            return $this->response->setStatusCode(400)->setJSON([
                'update' => 0,
                'error_text' => 'Invalid request',
            ]);
        }

        if ($resp = $this->requirePermission('billing.charges.pay')) {
            return $resp;
        }

        $mode = (int) $this->request->getPost('mode');
        $invId = (int) $this->request->getPost('inv_id');
        $spid = (string) $this->request->getPost('spid');
        $receivedAmountInput = (float) $this->request->getPost('received_amount');

        if ($invId <= 0) {
            return $this->response->setJSON([
                'update' => 0,
                'error_text' => 'Invalid invoice ID',
                'csrfName' => csrf_token(),
                'csrfHash' => csrf_hash(),
            ]);
        }

        $invoice = $this->db->table('invoice_master')->where('id', $invId)->get()->getRowArray();
        if (empty($invoice)) {
            return $this->response->setJSON([
                'update' => 0,
                'error_text' => 'Invoice not found',
                'csrfName' => csrf_token(),
                'csrfHash' => csrf_hash(),
            ]);
        }

        $sql = "select coalesce(sum(if(credit_debit=0,amount,amount*-1)),0) as paid_amount
            from payment_history where payof_type=2 and payof_id=" . (int) $invId;
        $query = $this->db->query($sql);
        $paidRow = $query->getResult();

        $paidAmount = (float) ($paidRow[0]->paid_amount ?? 0);
        $netAmount = (float) ($invoice['net_amount'] ?? 0);
        $pendingAmt = $netAmount - $paidAmount;

        $payRemark = '';
        if (!empty($invoice['discount_amount']) && (float) $invoice['discount_amount'] > 0) {
            $payRemark = 'Dis.Amt.:' . ($invoice['discount_desc'] ?? '') . ' /Amount: ' . $invoice['discount_amount'];
        }

        $user = auth()->user();
        $userLabel = $user ? ($user->username ?? $user->email ?? 'User') : 'User';
        $userId = $user->id ?? 0;
        $userNameInfo = $userLabel . '[' . date('d-m-Y H:i:s') . ']';

        $paymentModel = new \App\Models\PaymentModel();
        $invoiceModel = new InvoiceModel();

        if ($mode === 0) {
            if ($pendingAmt > 0) {
                return $this->response->setJSON([
                    'update' => 0,
                    'error_text' => 'Zero amount allowed only when pending is zero.',
                    'csrfName' => csrf_token(),
                    'csrfHash' => csrf_hash(),
                ]);
            }

            $paydata = [
                'payment_mode' => '0',
                'payof_type' => '2',
                'payof_id' => $invId,
                'payof_code' => $invoice['invoice_code'] ?? '',
                'credit_debit' => '0',
                'amount' => $netAmount,
                'payment_date' => date('Y-m-d H:i:s'),
                'remark' => $payRemark,
                'update_by' => $userNameInfo . ' [' . $userId . ']',
                'update_by_id' => $userId,
                'insert_code' => $spid,
            ];

            $paymentModel->insertPayment($paydata);

            $this->db->table('invoice_master')->where('id', $invId)->update([
                'payment_mode' => '0',
                'payment_status' => '1',
            ]);

            $invoiceModel->updateInvoiceFinal($invId);

            return $this->response->setJSON([
                'update' => 1,
                'showcontent' => 'Zero Amount',
                'csrfName' => csrf_token(),
                'csrfHash' => csrf_hash(),
            ]);
        }

        if ($mode === 1 && $pendingAmt > 0) {
            $receivedAmount = $receivedAmountInput > 0 ? $receivedAmountInput : $pendingAmt;
            if ($receivedAmount <= 0 || $receivedAmount > $pendingAmt) {
                return $this->response->setJSON([
                    'update' => 0,
                    'error_text' => 'Received amount must be between 0 and pending amount.',
                    'csrfName' => csrf_token(),
                    'csrfHash' => csrf_hash(),
                ]);
            }

            $paydata = [
                'payment_mode' => '1',
                'payof_type' => '2',
                'payof_id' => $invId,
                'payof_code' => $invoice['invoice_code'] ?? '',
                'credit_debit' => '0',
                'amount' => $receivedAmount,
                'payment_date' => date('Y-m-d H:i:s'),
                'remark' => $payRemark,
                'update_by' => $userNameInfo . ' [' . $userId . ']',
                'update_by_id' => $userId,
                'insert_code' => $spid,
            ];

            $paymentModel->insertPayment($paydata);

            $newPending = $pendingAmt - $receivedAmount;

            $this->db->table('invoice_master')->where('id', $invId)->update([
                'payment_mode' => '1',
                'payment_status' => $newPending <= 0 ? '1' : '0',
            ]);

            $invoiceModel->updateInvoiceFinal($invId);

            $invCode = (string) (($invoice['invoice_code'] ?? '') ?: ('INV-' . $invId));
            $this->auditClinicalUpdate('billing_charges', 'payment_cash', $invCode, ['pending_before' => $pendingAmt], ['received_amount' => $receivedAmount, 'pending_after' => $newPending]);
            try {
                (new \App\Libraries\BridgeNotifyService())->sendRuleAdminAlert(
                    'NOTIFY_RULE_BILL_DISCOUNT',
                    'Cash Payment Recorded',
                    sprintf('User %s received Cash Rs. %.2f on Invoice #%s (Remaining: Rs. %.2f).', $userNameInfo, $receivedAmount, $invCode, max(0, $newPending)),
                    ['module' => 'billing', 'event' => 'payment_cash', 'invoice_id' => $invId, 'invoice_code' => $invCode, 'amount' => $receivedAmount, 'actor' => $userNameInfo],
                    'normal',
                    'log'
                );
            } catch (\Throwable $e) {
            }

            return $this->response->setJSON([
                'update' => 1,
                'showcontent' => 'Cash',
                'csrfName' => csrf_token(),
                'csrfHash' => csrf_hash(),
            ]);
        }

        if ($mode === 2 && $pendingAmt > 0) {
            $cardTran = trim((string) $this->request->getPost('input_card_tran'));
            if ($cardTran === '' || strlen($cardTran) < 3 || strlen($cardTran) > 20) {
                return $this->response->setJSON([
                    'update' => 0,
                    'error_text' => 'Card Transaction ID is required (3-20 chars).',
                    'csrfName' => csrf_token(),
                    'csrfHash' => csrf_hash(),
                ]);
            }

            $receivedAmount = $receivedAmountInput > 0 ? $receivedAmountInput : $pendingAmt;
            if ($receivedAmount <= 0 || $receivedAmount > $pendingAmt) {
                return $this->response->setJSON([
                    'update' => 0,
                    'error_text' => 'Received amount must be between 0 and pending amount.',
                    'csrfName' => csrf_token(),
                    'csrfHash' => csrf_hash(),
                ]);
            }

            $paydata = [
                'payment_mode' => '2',
                'payof_type' => '2',
                'payof_id' => $invId,
                'payof_code' => $invoice['invoice_code'] ?? '',
                'credit_debit' => '0',
                'amount' => $receivedAmount,
                'payment_date' => date('Y-m-d H:i:s'),
                'remark' => $payRemark,
                'update_by' => $userNameInfo . ' [' . $userId . ']',
                'pay_bank_id' => (int) $this->request->getPost('cbo_pay_type'),
                'card_tran_id' => $cardTran,
                'update_by_id' => $userId,
            ];

            $paymentModel->insertPayment($paydata);

            $newPending = $pendingAmt - $receivedAmount;

            $this->db->table('invoice_master')->where('id', $invId)->update([
                'payment_mode' => '2',
                'payment_status' => $newPending <= 0 ? '1' : '0',
            ]);

            $invoiceModel->updateInvoiceFinal($invId);

            $invCode = (string) (($invoice['invoice_code'] ?? '') ?: ('INV-' . $invId));
            $this->auditClinicalUpdate('billing_charges', 'payment_online', $invCode, ['pending_before' => $pendingAmt], ['received_amount' => $receivedAmount, 'card_tran_id' => $cardTran, 'pending_after' => $newPending]);
            try {
                (new \App\Libraries\BridgeNotifyService())->sendRuleAdminAlert(
                    'NOTIFY_RULE_BILL_DISCOUNT',
                    'Bank/Online Payment Recorded',
                    sprintf('User %s received Bank/Online Rs. %.2f on Invoice #%s (Ref: %s).', $userNameInfo, $receivedAmount, $invCode, $cardTran),
                    ['module' => 'billing', 'event' => 'payment_online', 'invoice_id' => $invId, 'invoice_code' => $invCode, 'amount' => $receivedAmount, 'actor' => $userNameInfo],
                    'normal',
                    'log'
                );
            } catch (\Throwable $e) {
            }

            return $this->response->setJSON([
                'update' => 1,
                'showcontent' => 'Bank/Online',
                'csrfName' => csrf_token(),
                'csrfHash' => csrf_hash(),
            ]);
        }

        if ($mode === 3) {
            $ipdId = (int) $this->request->getPost('ipd_id');
            if ($ipdId <= 0) {
                $ipdRow = $this->db->table('ipd_master')
                    ->select('id')
                    ->where('ipd_status', 0)
                    ->where('p_id', (int) ($invoice['attach_id'] ?? 0))
                    ->orderBy('id', 'DESC')
                    ->get()
                    ->getRowArray();
                $ipdId = (int) ($ipdRow['id'] ?? 0);
            }
            if ($ipdId <= 0) {
                return $this->response->setJSON([
                    'update' => 0,
                    'error_text' => 'Active IPD admission not found.',
                    'csrfName' => csrf_token(),
                    'csrfHash' => csrf_hash(),
                ]);
            }
            $this->db->table('invoice_master')->where('id', $invId)->update([
                'payment_mode' => '3',
                'payment_status' => '1',
                'ipd_id' => $ipdId,
                'ipd_include' => $ipdId > 0 ? 1 : 0,
            ]);

            $invoiceModel->updateInvoiceFinal($invId);

            return $this->response->setJSON([
                'update' => 1,
                'showcontent' => 'IPD Credit',
                'csrfName' => csrf_token(),
                'csrfHash' => csrf_hash(),
            ]);
        }

        if ($mode === 4) {
            $this->db->table('invoice_master')->where('id', $invId)->update([
                'payment_mode' => '4',
                'payment_status' => '1',
                'insurance_case_id' => (int) $this->request->getPost('case_id'),
            ]);

            $invoiceModel->updateInvoiceFinal($invId);

            return $this->response->setJSON([
                'update' => 1,
                'showcontent' => 'Org. Case Credit',
                'csrfName' => csrf_token(),
                'csrfHash' => csrf_hash(),
            ]);
        }

        if ($mode === 5) {
            // Cash return — patient overpaid (negative pending amount)
            $returnAmount = $paidAmount - $netAmount;
            if ($returnAmount <= 0) {
                return $this->response->setJSON([
                    'update' => 0,
                    'error_text' => 'No overpayment to return.',
                    'csrfName' => csrf_token(),
                    'csrfHash' => csrf_hash(),
                ]);
            }

            $paydata = [
                'payment_mode'   => (int) ($invoice['payment_mode'] ?? 1),
                'payof_type'     => '2',
                'payof_id'       => $invId,
                'payof_code'     => $invoice['invoice_code'] ?? '',
                'credit_debit'   => '1',
                'amount'         => $returnAmount,
                'payment_date'   => date('Y-m-d H:i:s'),
                'remark'         => 'Cash Return - Overpayment after item removal',
                'update_by'      => $userNameInfo . ' [' . $userId . ']',
                'update_by_id'   => $userId,
                'insert_code'    => $spid,
            ];

            $paymentModel->insertPayment($paydata);
            $invoiceModel->updateInvoiceFinal($invId);

            return $this->response->setJSON([
                'update'      => 1,
                'showcontent' => 'Cash Return',
                'csrfName'    => csrf_token(),
                'csrfHash'    => csrf_hash(),
            ]);
        }

        return $this->response->setJSON([
            'update' => 0,
            'error_text' => 'Invalid payment request',
            'csrfName' => csrf_token(),
            'csrfHash' => csrf_hash(),
        ]);
    }

    public function delete()
    {
        if ($resp = $this->requirePermission('billing.charges.edit')) {
            return $resp;
        }

        $invId = (int) $this->request->getPost('inv_id');
        if ($invId <= 0) {
            return $this->response->setStatusCode(400)->setJSON(['update' => 0, 'error_text' => 'Invalid invoice ID']);
        }

        $invoice = $this->db->table('invoice_master')->where('id', $invId)->get()->getRowArray();

        $this->db->table('invoice_master')->where('id', $invId)->delete();
        $this->db->table('invoice_item')->where('inv_master_id', $invId)->delete();

        // Non-blocking admin security alert via Bridge relay
        try {
            $actor = function_exists('auth') && auth()->loggedIn() ? (string) (auth()->user()->username ?? 'Staff') : 'Staff';
            $invCode = (string) (($invoice['invoice_code'] ?? '') ?: ('INV-' . $invId));
            $netAmt = (float) ($invoice['net_amount'] ?? $invoice['total_amount'] ?? 0);
            (new \App\Libraries\BridgeNotifyService())->sendAdminAlert(
                'Invoice Deleted',
                sprintf('User %s deleted invoice #%s (Rs. %.2f).', $actor, $invCode, $netAmt),
                [
                    'module'       => 'billing',
                    'event'        => 'invoice_deleted',
                    'invoice_id'   => $invId,
                    'invoice_code' => $invCode,
                    'amount'       => $netAmt,
                    'actor'        => $actor,
                ],
                'high'
            );
        } catch (\Throwable $e) {
        }

        return $this->response->setJSON(['update' => 1]);
    }

    public function updateDiscount()
    {
        $invId = (int) $this->request->getPost('inv_id');
        if ($resp = $this->requirePermission('billing.charges.edit', $invId)) {
            return $resp;
        }

        $discountDesc = trim((string) $this->request->getPost('discount_desc'));
        $discountAmount = max(0.0, (float) $this->request->getPost('discount_amount'));
        $approvalUuid = trim((string) $this->request->getPost('approval_request_uuid'));

        if ($invId <= 0) {
            return $this->response->setStatusCode(400)->setJSON(['update' => 0, 'error_text' => 'Invalid invoice ID']);
        }

        $row = $this->db->table('invoice_master')->where('id', $invId)->get()->getRowArray();
        if (empty($row)) {
            return $this->response->setStatusCode(404)->setJSON(['update' => 0, 'error_text' => 'Invoice not found']);
        }

        $totalAmount = (float) ($row['total_amount'] ?? 0);
        if ($discountAmount > $totalAmount) {
            return $this->response->setStatusCode(422)->setJSON([
                'update'     => 0,
                'error_text' => sprintf('Discount amount (Rs. %.2f) cannot exceed total amount (Rs. %.2f).', $discountAmount, $totalAmount),
            ]);
        }
        $existingDiscount = (float) ($row['discount_amount'] ?? 0);
        $invCode = trim((string) (($row['invoice_code'] ?? '') ?: ('INV-' . $invId)));

        // Mobile Admin Approval Gate for discounts exceeding configured threshold
        $notifySvc = new \App\Libraries\BridgeNotifyService();
        $discountLimit = $notifySvc->getNumericSetting('MOBILE_APPROVAL_DISCOUNT_LIMIT', 500.0);
        $requiresApproval = abs($discountAmount - $existingDiscount) > 0.009
            && $notifySvc->requiresAdminApproval('NOTIFY_RULE_BILL_DISCOUNT', $discountAmount, 'MOBILE_APPROVAL_DISCOUNT_LIMIT', 500.0);

        if ($requiresApproval) {
            if ($approvalUuid === '') {
                $pct = $totalAmount > 0 ? round(($discountAmount / $totalAmount) * 100, 1) : 0;
                return $this->response->setStatusCode(409)->setJSON([
                    'update'            => 0,
                    'approval_required' => true,
                    'action_type'       => 'bill_discount',
                    'reference_id'      => $invCode,
                    'summary'           => sprintf(
                        'Rs. %.2f (%s%%) discount requested on Bill #%s (Total: Rs. %.2f)',
                        $discountAmount,
                        $pct,
                        $invCode,
                        $totalAmount
                    ),
                    'details'           => [
                        'module'          => 'Billing',
                        'invoice_id'      => $invId,
                        'invoice_code'    => $invCode,
                        'bill_amount'     => $totalAmount,
                        'discount_amount' => $discountAmount,
                        'reason'          => $discountDesc !== '' ? $discountDesc : 'Bill concession',
                    ],
                    'error_text'        => sprintf('Admin mobile approval is required for discounts above Rs. %.2f.', $discountLimit),
                ]);
            }

            if (! \App\Controllers\NotifyApprovalController::consumeApprovedRequest($approvalUuid, 'bill_discount', $invCode)) {
                return $this->response->setStatusCode(403)->setJSON([
                    'update'     => 0,
                    'error_text' => 'Approval is invalid, expired, rejected, or already used. Please request approval again.',
                ]);
            }
        }

        $netAmount = $totalAmount - $discountAmount;

        $updated = (bool) $this->db->table('invoice_master')
            ->where('id', $invId)
            ->update([
                'discount_desc' => $discountDesc,
                'discount_amount' => $discountAmount,
                'net_amount' => $netAmount,
            ]);

        if ($updated) {
            $this->auditClinicalUpdate('billing_charges', 'discount_update', $invCode, [
                'discount_amount' => $existingDiscount,
            ], [
                'discount_amount'       => $discountAmount,
                'discount_desc'         => $discountDesc,
                'net_amount'            => $netAmount,
                'approval_request_uuid' => $approvalUuid !== '' ? $approvalUuid : null,
            ]);

            // Send Mobile App Log notification to Approver / Admin
            try {
                $actor = function_exists('auth') && auth()->loggedIn() ? (string) (auth()->user()->username ?? 'Staff') : 'Staff';
                $notifySvc->sendRuleAdminAlert(
                    'NOTIFY_RULE_BILL_DISCOUNT',
                    'Invoice Discount Updated',
                    sprintf('User %s updated discount on Invoice #%s: Rs. %.2f -> Rs. %.2f (New Net: Rs. %.2f).%s', $actor, $invCode, $existingDiscount, $discountAmount, $netAmount, $discountDesc !== '' ? (' Reason: ' . $discountDesc) : ''),
                    ['module' => 'billing', 'event' => 'discount_update', 'invoice_id' => $invId, 'invoice_code' => $invCode, 'old_discount' => $existingDiscount, 'new_discount' => $discountAmount, 'net_amount' => $netAmount, 'actor' => $actor],
                    'normal',
                    'log'
                );
            } catch (\Throwable $e) {
            }
        }

        return $this->response->setJSON([
            'update' => $updated ? 1 : 0,
            'net_amount' => $netAmount,
        ]);
    }

    public function cancel_invoice(int $invId)
    {
        if ($resp = $this->requirePermission('billing.charges.cancel')) {
            return $resp;
        }

        $invoice = $this->db->table('invoice_master')->where('id', $invId)->get()->getRowArray();
        if (empty($invoice)) {
            return $this->response->setJSON(['update' => 0, 'error_text' => 'Invoice not found']);
        }

        $sql = "select sum(if(credit_debit>0,amount*-1,amount)) as paid_amount
            from payment_history where payof_type=2 and payof_id=" . (int) $invId;
        $query = $this->db->query($sql);
        $paymentHistory = $query->getResult();
        $paidAmount = (float) ($paymentHistory[0]->paid_amount ?? 0);

        if ($paidAmount > 0 && ($invoice['invoice_status'] ?? 0) == 1 && $this->db->tableExists('refund_order')) {
            $user = auth()->user();
            $userId = $user->id ?? 0;
            $userName = ($user->username ?? $user->email ?? 'User') . '[' . $userId . ']:T-' . date('d-m-Y H:i:s');

            $refundRequest = [
                'refund_type' => 2,
                'refund_type_id' => $invId,
                'refund_type_code' => $invoice['invoice_code'] ?? '',
                'refund_type_reason' => 'Cancel Invoice',
                'approved_by_id' => $userId,
                'approved_by' => $userName,
                'refund_amount' => $paidAmount,
                'patient_id' => $invoice['attach_id'] ?? 0,
                'patient_name' => strtoupper((string) ($invoice['inv_name'] ?? '')),
            ];

            $this->db->table('refund_order')->insert($refundRequest);
        }

        $this->db->table('invoice_master')->where('id', $invId)->update([
            'payment_id' => 0,
            'invoice_status' => 2,
        ]);

        // Non-blocking admin alert on invoice cancellation / refund initiation
        try {
            $actor = function_exists('auth') && auth()->loggedIn() ? (string) (auth()->user()->username ?? 'Staff') : 'Staff';
            $invCode = (string) (($invoice['invoice_code'] ?? '') ?: ('INV-' . $invId));
            $title = $paidAmount > 0 ? 'Invoice Cancelled & Refund Initiated' : 'Invoice Cancelled';
            $body = $paidAmount > 0
                ? sprintf('User %s cancelled invoice #%s and initiated refund of Rs. %.2f.', $actor, $invCode, $paidAmount)
                : sprintf('User %s cancelled invoice #%s.', $actor, $invCode);
            (new \App\Libraries\BridgeNotifyService())->sendAdminAlert(
                $title,
                $body,
                [
                    'module'        => 'billing',
                    'event'         => 'invoice_cancelled',
                    'invoice_id'    => $invId,
                    'invoice_code'  => $invCode,
                    'refund_amount' => $paidAmount,
                    'actor'         => $actor,
                ],
                'high'
            );
        } catch (\Throwable $e) {
        }

        return $this->response->setJSON(['update' => 1]);
    }

    public function update_correction_charges()
    {
        if ($resp = $this->requirePermission('billing.charges.correct')) {
            return $resp;
        }

        $invoiceId = (int) $this->request->getPost('invoice_id');
        $corrDesc = (string) $this->request->getPost('input_corr_desc');
        $corrAmount = (float) $this->request->getPost('input_corr_amt');
        $corrCrdr = (int) $this->request->getPost('optionsRadios_crdr');

        $invoice = $this->db->table('invoice_master')->where('id', $invoiceId)->get()->getRowArray();
        if (empty($invoice)) {
            return $this->response->setJSON(['update' => 0, 'error_text' => 'Invoice not found']);
        }

        if ($corrAmount <= 0) {
            return $this->response->setJSON(['update' => 0, 'error_text' => 'Correction amount must be greater than 0']);
        }

        $netAmount = (float) ($invoice['net_amount'] ?? 0);
        if ($corrCrdr === 1 && $netAmount < $corrAmount) {
            return $this->response->setJSON(['update' => 0, 'error_text' => 'Correction amount cannot exceed net amount']);
        }

        $invCode = trim((string) (($invoice['invoice_code'] ?? '') ?: ('INV-' . $invoiceId)));
        $approvalUuid = trim((string) $this->request->getPost('approval_request_uuid'));
        $notifySvc = new \App\Libraries\BridgeNotifyService();
        if ($notifySvc->requiresAdminApproval('NOTIFY_RULE_BILL_CORRECTION')) {
            if ($approvalUuid === '') {
                $corrTypeLabel = $corrCrdr === 1 ? 'Credit/Deduction' : 'Debit/Addition';
                return $this->response->setStatusCode(409)->setJSON([
                    'update'            => 0,
                    'approval_required' => true,
                    'action_type'       => 'bill_correction',
                    'reference_id'      => $invCode,
                    'summary'           => sprintf(
                        'Post-payment %s correction of Rs. %.2f on Bill #%s',
                        $corrTypeLabel,
                        $corrAmount,
                        $invCode
                    ),
                    'details'           => [
                        'module'            => 'Billing',
                        'invoice_id'        => $invoiceId,
                        'invoice_code'      => $invCode,
                        'correction_type'   => $corrTypeLabel,
                        'correction_amount' => $corrAmount,
                        'net_amount'        => $netAmount,
                        'reason'            => $corrDesc !== '' ? $corrDesc : 'Bill correction',
                    ],
                    'error_text'        => 'Admin mobile approval is required for post-payment bill corrections.',
                ]);
            }

            if (! \App\Controllers\NotifyApprovalController::consumeApprovedRequest($approvalUuid, 'bill_correction', $invCode)) {
                return $this->response->setStatusCode(403)->setJSON([
                    'update'     => 0,
                    'error_text' => 'Approval is invalid, expired, rejected, or already used. Please request approval again.',
                ]);
            }
        }

        $correctionNetAmount = $corrCrdr === 1 ? ($netAmount - $corrAmount) : ($netAmount + $corrAmount);

        $user = auth()->user();
        $userName = $user ? ($user->username ?? $user->email ?? 'User') : 'User';

        $update = [];
        if ($this->db->fieldExists('correction_amount', 'invoice_master')) {
            $update['correction_amount'] = $corrAmount;
        }
        if ($this->db->fieldExists('correction_remark', 'invoice_master')) {
            $update['correction_remark'] = $corrDesc;
        }
        if ($this->db->fieldExists('correction_user', 'invoice_master')) {
            $update['correction_user'] = $userName;
        }
        if ($this->db->fieldExists('correction_crdr', 'invoice_master')) {
            $update['correction_crdr'] = $corrCrdr;
        }
        if ($this->db->fieldExists('correction_datetime', 'invoice_master')) {
            $update['correction_datetime'] = date('Y-m-d H:i:s');
        }
        if ($this->db->fieldExists('correction_net_amount', 'invoice_master')) {
            $update['correction_net_amount'] = $correctionNetAmount;
        }
        $update['invoice_status'] = 3;

        $this->db->table('invoice_master')->where('id', $invoiceId)->update($update);

        $paydata = [
            'payment_mode' => '3',
            'payof_type' => '2',
            'payof_id' => $invoiceId,
            'payof_code' => $invoice['invoice_code'] ?? '',
            'credit_debit' => $corrCrdr === 1 ? 1 : 0,
            'amount' => $corrAmount,
            'payment_date' => date('Y-m-d H:i:s'),
            'remark' => $corrDesc,
            'update_by' => $userName . '[' . ($user->id ?? 0) . ']',
            'update_by_id' => $user->id ?? 0,
        ];

        $paymentModel = new \App\Models\PaymentModel();
        $paymentModel->insertPayment($paydata);

        return $this->response->setJSON(['update' => 1]);
    }

    public function print_invoice(int $invoiceId, int $printMode = 0)
    {
        if ($resp = $this->requirePermission('billing.charges.view')) {
            return $resp;
        }

        // Retrieve all invoice data (same as show method)
        $invoiceModel = new InvoiceModel();
        $invoiceModel->updateInvoiceFinal($invoiceId);

        $sql = "select i.*,t.group_desc from invoice_item i join hc_item_type t on i.item_type=t.itype_id
            where i.inv_master_id=" . (int) $invoiceId;
        $query = $this->db->query($sql);
        $data['invoiceDetails'] = $query->getResult();

        $sql = "select *,
            (case payment_mode when 1 then 'Cash' when 2 then 'Bank Card/Online' when 3 then 'IPD Credit' when 4 then 'Org. Credit' else 'Pending' end) as Payment_type_str
            from invoice_master where id=" . (int) $invoiceId;
        $query = $this->db->query($sql);
        $data['invoice_master'] = $query->getResult();

        if (empty($data['invoice_master'])) {
            return $this->response->setStatusCode(404)->setBody('Invoice not found');
        }

        $insCompId = (int) ($data['invoice_master'][0]->insurance_id ?? 0);
        $insId = (int) ($data['invoice_master'][0]->insurance_card_id ?? 0);

        $sql = "select * from hc_insurance_card where id=" . $insId;
        $query = $this->db->query($sql);
        $data['hc_insurance_card'] = $query->getResult();

        $sql = "select * from hc_insurance where id=" . $insCompId;
        $query = $this->db->query($sql);
        $data['insurance'] = $query->getResult();

        $sql = "select p.*,f.full_path as profile_picture
            from patient_master p
            left join file_upload_data f on p.profile_file_id=f.id
            where p.id=" . (int) ($data['invoice_master'][0]->attach_id ?? 0);
        $query = $this->db->query($sql);
        $data['patient_master'] = $query->getResult();
        if (!empty($data['patient_master'])) {
            $row = $data['patient_master'][0];
            $row->age = get_age_1($row->dob ?? null, $row->age ?? '', $row->age_in_month ?? '', $row->estimate_dob ?? '');
            $row->xgender = ($row->gender ?? 0) == 1 ? 'Male' : 'Female';
        }

        // Auto-link/push invoice to ABDM if patient has ABHA (fail-safe)
        try {
            $patientId = (int) ($data['invoice_master'][0]->attach_id ?? 0);
            if ($patientId > 0 && class_exists('\App\Controllers\AbdmGateway')) {
                \App\Controllers\AbdmGateway::autoPushRecord('invoice', $invoiceId, $patientId);
            }
        } catch (\Throwable $e) {
            log_message('warning', '[Charges::print_invoice] ABDM invoice auto-push failed: ' . $e->getMessage());
        }

        $sql = "select * from ipd_master where ipd_status=0 and p_id=" . (int) ($data['invoice_master'][0]->attach_id ?? 0);
        if (($data['invoice_master'][0]->ipd_id ?? 0) > 0) {
            $sql = "select * from ipd_master where id=" . (int) $data['invoice_master'][0]->ipd_id;
        }
        $query = $this->db->query($sql);
        $data['ipd_master'] = $query->getResult();

        $sql = "select * from organization_case_master where case_type=0 and status=0 and p_id=" . (int) ($data['invoice_master'][0]->attach_id ?? 0);
        if (($data['invoice_master'][0]->insurance_case_id ?? 0) > 0) {
            $sql = "select * from organization_case_master where case_type=0 and id=" . (int) $data['invoice_master'][0]->insurance_case_id;
        } elseif (count($data['ipd_master'] ?? []) > 0) {
            if (($data['ipd_master'][0]->case_id ?? 0) > 0) {
                $sql = "select * from organization_case_master where case_type=0 and id=" . (int) $data['ipd_master'][0]->case_id;
            }
        }
        $query = $this->db->query($sql);
        $data['case_master'] = $query->getResult();

        $sql = "select *,
            (case payment_mode when 1 then 'Cash' when 2 then 'Bank Card' when 3 then 'Org Credit' when 4 then 'Adjustment' else 'Pending' end) as Payment_type_str
            from payment_history where payof_type=2 and payof_id=" . (int) $invoiceId;
        $query = $this->db->query($sql);
        $data['payment_history_details'] = $query->getResult();

        // Generate PDF using mPDF
        $mpdfTempDir = WRITEPATH . 'cache' . DIRECTORY_SEPARATOR . 'mpdf';
        if (!is_dir($mpdfTempDir)) {
            mkdir($mpdfTempDir, 0755, true);
        }

        if ($printMode === 1) {
            // Legacy behavior: A4 landscape with two copies side-by-side in one page.
            $htmlContent = view('billing/charges/invoice_pdf_double', $data);
            $mpdf = new Mpdf([
                'tempDir' => $mpdfTempDir,
                'format' => 'A4-L',
                'margin_top' => 12,
                'margin_bottom' => 10,
                'margin_left' => 5,
                'margin_right' => 5,
                'default_font' => 'freeserif',
            ]);
            $mpdf->WriteHTML($htmlContent);
        } else {
            $htmlContent = view('billing/charges/invoice_pdf_template', $data);
            $mpdf = new Mpdf([
                'tempDir' => $mpdfTempDir,
                'format' => 'A4',
                'margin_top' => 10,
                'margin_bottom' => 10,
                'margin_left' => 10,
                'margin_right' => 10,
                'default_font' => 'freeserif',
            ]);
            $mpdf->WriteHTML($htmlContent);
        }

        $invoiceCode = (string) ($data['invoice_master'][0]->invoice_code ?? 'Invoice');
        $fileName = $invoiceCode . '.pdf';

        return $this->response
            ->setHeader('Content-Type', 'application/pdf')
            ->setHeader('Content-Disposition', 'inline; filename="' . $fileName . '"')
            ->setBody($mpdf->Output($fileName, 'S'));
    }
}
