<?php

namespace App\Controllers\HospitalStore;

use App\Models\HospitalStockCategoryModel;
use App\Models\HospitalStockItemModel;
use App\Models\HospitalStockLocationModel;
use App\Models\HospitalStockSupplierModel;

class MasterController extends BaseStoreController
{
    public function items()
    {
        if ($err = $this->ensureStoreAccess('hospital_stock.master.manage')) {
            return $err;
        }

        $categories = (new HospitalStockCategoryModel())->where('status', 'active')->orderBy('name', 'ASC')->findAll();
        $locations = (new HospitalStockLocationModel())->where('status', 'active')->orderBy('name', 'ASC')->findAll();
        $items = $this->db->table('hsm_items i')
            ->select('i.*, c.name AS category_name')
            ->join('hsm_categories c', 'c.id = i.category_id', 'left')
            ->orderBy('i.id', 'DESC')
            ->get()
            ->getResultArray();

        return view('hospital_store/masters/items', [
            'items'      => $items,
            'categories' => $categories,
            'locations'  => $locations,
        ]);
    }

    public function saveItem()
    {
        if ($err = $this->ensureStoreAccess('hospital_stock.master.manage')) {
            return $err;
        }

        $id = (int) ($this->request->getPost('id') ?? 0);
        $name = trim((string) $this->request->getPost('name'));
        $itemCode = trim((string) $this->request->getPost('item_code'));
        $categoryId = (int) ($this->request->getPost('category_id') ?? 0);

        if ($name === '' || $categoryId <= 0) {
            return $this->jsonErr('Item name and category are required.');
        }

        if ($itemCode === '') {
            $itemCode = $this->generateCode('ITM', 'hsm_items', 'item_code');
        }

        $dup = $this->db->table('hsm_items')
            ->where('item_code', $itemCode)
            ->where('id !=', $id)
            ->countAllResults();
        if ($dup > 0) {
            return $this->jsonErr('Item code already exists: ' . $itemCode);
        }

        $purchaseUom = trim((string) ($this->request->getPost('purchase_uom') ?: 'Unit'));
        $issueUom = trim((string) ($this->request->getPost('issue_uom') ?: $purchaseUom));
        $conv = (float) ($this->request->getPost('issue_per_purchase') ?: 1);
        if ($conv <= 0) {
            $conv = 1;
        }

        $payload = [
            'item_code'          => $itemCode,
            'name'               => $name,
            'generic_name'       => trim((string) $this->request->getPost('generic_name')) ?: null,
            'category_id'        => $categoryId,
            'item_type'          => trim((string) $this->request->getPost('item_type')) ?: 'consumable',
            'hsn_code'           => trim((string) $this->request->getPost('hsn_code')) ?: null,
            'gst_percent'        => (float) ($this->request->getPost('gst_percent') ?? 0),
            'uom'                => $issueUom,
            'purchase_uom'       => $purchaseUom,
            'issue_uom'          => $issueUom,
            'issue_per_purchase' => $conv,
            'store_location'     => trim((string) $this->request->getPost('store_location')) ?: null,
            'barcode'            => trim((string) $this->request->getPost('barcode')) ?: null,
            'min_stock_level'    => (float) ($this->request->getPost('min_stock_level') ?? 0),
            'reorder_level'      => (float) ($this->request->getPost('reorder_level') ?? 0),
            'max_stock_level'    => (float) ($this->request->getPost('max_stock_level') ?? 0),
            'unit_cost'          => (float) ($this->request->getPost('unit_cost') ?? 0),
            'mrp'                => (float) ($this->request->getPost('mrp') ?? 0),
            'is_daily_use'       => $this->request->getPost('is_daily_use') ? 1 : 0,
            'is_high_alert'      => $this->request->getPost('is_high_alert') ? 1 : 0,
            'is_lasa'            => $this->request->getPost('is_lasa') ? 1 : 0,
            'tallman_name'       => trim((string) $this->request->getPost('tallman_name')) ?: null,
            'is_cold_chain'      => $this->request->getPost('is_cold_chain') ? 1 : 0,
            'is_narcotic'        => $this->request->getPost('is_narcotic') ? 1 : 0,
            'is_implant'         => $this->request->getPost('is_implant') ? 1 : 0,
            'batch_mandatory'    => $this->request->getPost('batch_mandatory') ? 1 : 0,
            'default_billable'   => $this->request->getPost('default_billable') ? 1 : 0,
            'status'             => in_array((string) $this->request->getPost('status'), ['active', 'inactive'], true) ? (string) $this->request->getPost('status') : 'active',
        ];

        $model = new HospitalStockItemModel();
        if ($id > 0) {
            $model->update($id, $payload);
            $this->auditLog('item', 'update', 'hsm_items', $id, 'Updated item ' . $name, $payload);
            return $this->jsonOk('Item updated successfully.', ['id' => $id]);
        }

        $newId = (int) $model->insert($payload);
        $this->auditLog('item', 'create', 'hsm_items', $newId, 'Created item ' . $name, $payload);
        return $this->jsonOk('Item created successfully.', ['id' => $newId]);
    }

    public function deleteItem()
    {
        if ($err = $this->ensureStoreAccess('hospital_stock.master.manage')) {
            return $err;
        }
        $id = (int) ($this->request->getPost('id') ?? 0);
        if ($id <= 0) {
            return $this->jsonErr('Invalid item ID.');
        }
        $used = $this->db->table('hsm_stock_batches')->where('item_id', $id)->countAllResults()
            + $this->db->table('hsm_issue_items')->where('item_id', $id)->countAllResults();
        if ($used > 0) {
            (new HospitalStockItemModel())->update($id, ['status' => 'inactive']);
            return $this->jsonOk('Item has stock/issue history so it was marked Inactive.');
        }
        (new HospitalStockItemModel())->delete($id);
        $this->auditLog('item', 'delete', 'hsm_items', $id, 'Deleted item #' . $id);
        return $this->jsonOk('Item deleted successfully.');
    }

    // -------------------------------------------------------------------------
    // Categories
    // -------------------------------------------------------------------------

    public function categories()
    {
        if ($err = $this->ensureStoreAccess('hospital_stock.master.manage')) {
            return $err;
        }
        $categories = $this->db->query(
            "SELECT c.*, (SELECT COUNT(*) FROM hsm_items i WHERE i.category_id = c.id) AS item_count
             FROM hsm_categories c ORDER BY c.name ASC"
        )->getResultArray();

        return view('hospital_store/masters/categories', ['categories' => $categories]);
    }

    public function saveCategory()
    {
        if ($err = $this->ensureStoreAccess('hospital_stock.master.manage')) {
            return $err;
        }
        $id = (int) ($this->request->getPost('id') ?? 0);
        $name = trim((string) $this->request->getPost('name'));
        if ($name === '') {
            return $this->jsonErr('Category name is required.');
        }
        $dup = $this->db->table('hsm_categories')
            ->where('LOWER(name)', strtolower($name))
            ->where('id !=', $id)
            ->countAllResults();
        if ($dup > 0) {
            return $this->jsonErr('Category already exists.');
        }
        $data = [
            'name'        => $name,
            'description' => trim((string) $this->request->getPost('description')) ?: null,
            'status'      => in_array((string) $this->request->getPost('status'), ['active', 'inactive'], true) ? (string) $this->request->getPost('status') : 'active',
        ];
        $model = new HospitalStockCategoryModel();
        if ($id > 0) {
            $model->update($id, $data);
            return $this->jsonOk('Category updated.');
        }
        $model->insert($data);
        return $this->jsonOk('Category created.');
    }

    // -------------------------------------------------------------------------
    // Suppliers
    // -------------------------------------------------------------------------

    public function suppliers()
    {
        if ($err = $this->ensureStoreAccess('hospital_stock.master.manage')) {
            return $err;
        }
        $suppliers = (new HospitalStockSupplierModel())->orderBy('name', 'ASC')->findAll();
        return view('hospital_store/masters/suppliers', ['suppliers' => $suppliers]);
    }

    public function saveSupplier()
    {
        if ($err = $this->ensureStoreAccess('hospital_stock.master.manage')) {
            return $err;
        }
        $id = (int) ($this->request->getPost('id') ?? 0);
        $name = trim((string) $this->request->getPost('name'));
        if ($name === '') {
            return $this->jsonErr('Supplier name is required.');
        }
        $data = [
            'name'            => $name,
            'contact_person'  => trim((string) $this->request->getPost('contact_person')) ?: null,
            'phone'           => trim((string) $this->request->getPost('phone')) ?: null,
            'email'           => trim((string) $this->request->getPost('email')) ?: null,
            'address'         => trim((string) $this->request->getPost('address')) ?: null,
            'gst_no'          => trim((string) $this->request->getPost('gst_no')) ?: null,
            'drug_license_no' => trim((string) $this->request->getPost('drug_license_no')) ?: null,
            'pan_no'          => trim((string) $this->request->getPost('pan_no')) ?: null,
            'credit_days'     => (int) ($this->request->getPost('credit_days') ?? 0),
            'status'          => in_array((string) $this->request->getPost('status'), ['active', 'inactive'], true) ? (string) $this->request->getPost('status') : 'active',
        ];
        $model = new HospitalStockSupplierModel();
        if ($id > 0) {
            $model->update($id, $data);
            return $this->jsonOk('Supplier updated.');
        }
        $model->insert($data);
        return $this->jsonOk('Supplier created.');
    }

    // -------------------------------------------------------------------------
    // Locations / Sub-Stores
    // -------------------------------------------------------------------------

    public function locations()
    {
        if ($err = $this->ensureStoreAccess('hospital_stock.master.manage')) {
            return $err;
        }
        $locations = (new HospitalStockLocationModel())->orderBy('id', 'ASC')->findAll();
        return view('hospital_store/masters/locations', ['locations' => $locations]);
    }

    public function saveLocation()
    {
        if ($err = $this->ensureStoreAccess('hospital_stock.master.manage')) {
            return $err;
        }
        $id = (int) ($this->request->getPost('id') ?? 0);
        $name = trim((string) $this->request->getPost('name'));
        $code = strtoupper(trim((string) $this->request->getPost('code')));
        if ($name === '' || $code === '') {
            return $this->jsonErr('Location code and name are required.');
        }
        $dup = $this->db->table('hsm_locations')
            ->where('code', $code)
            ->where('id !=', $id)
            ->countAllResults();
        if ($dup > 0) {
            return $this->jsonErr('Location code already exists.');
        }
        $tempMin = $this->request->getPost('temp_min_c');
        $tempMax = $this->request->getPost('temp_max_c');
        $data = [
            'code'              => $code,
            'name'              => $name,
            'location_type'     => trim((string) ($this->request->getPost('location_type') ?: 'department')),
            'incharge_name'     => trim((string) $this->request->getPost('incharge_name')) ?: null,
            'requires_temp_log' => $this->request->getPost('requires_temp_log') ? 1 : 0,
            'temp_min_c'        => ($tempMin !== '' && $tempMin !== null) ? (float) $tempMin : null,
            'temp_max_c'        => ($tempMax !== '' && $tempMax !== null) ? (float) $tempMax : null,
            'status'            => in_array((string) $this->request->getPost('status'), ['active', 'inactive'], true) ? (string) $this->request->getPost('status') : 'active',
        ];
        $model = new HospitalStockLocationModel();
        if ($id > 0) {
            $model->update($id, $data);
            return $this->jsonOk('Location updated.');
        }
        $model->insert($data);
        return $this->jsonOk('Location created.');
    }
}
