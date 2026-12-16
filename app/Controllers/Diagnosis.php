<?php

namespace App\Controllers;

use App\Controllers\BaseController;
use App\Libraries\AbdmWorkTaskService;
use App\Libraries\BridgeSyncService;
use App\Libraries\DiagnosisDoctorAccess;
use CodeIgniter\I18n\Time;
use Exception;
use Mpdf\HTMLParserMode;
use Mpdf\Mpdf;

class Diagnosis extends BaseController
{
    protected $db;

    public function __construct()
    {
        $this->db = \Config\Database::connect();
    }

    public function index()
    {
        // Check if it's an AJAX request
        $isAjax = $this->request->isAJAX() || $this->request->getHeaderLine('X-Requested-With') === 'XMLHttpRequest';

        if (!$isAjax) {
            return view('welcome_message');
        }

        $user = service('auth')->user();
        if (! DiagnosisDoctorAccess::canAccessAny($user, $this->db)) {
            return $this->response->setStatusCode(403)->setBody('<div class="alert alert-danger m-3">Access denied for Diagnosis module.</div>');
        }
        
        return view('diagnosis/index', [
            'user' => $user
        ]);
    }

    public function pathology()
    {
        return $this->labPath(5);
    }

    public function biopsy()
    {
        return $this->labPath(30);
    }

    public function mri()
    {
        return $this->labPath(2);
    }

    public function xray()
    {
        return $this->labPath(3);
    }

    public function ultrasound()
    {
        return $this->labPath(1);
    }

    public function ctscan()
    {
        return $this->labPath(4);
    }

    public function echo()
    {
        return $this->labPath(6);
    }

    public function labMaster()
    {
        return $this->index();
    }

    public function labPathLegacy($labType)
    {
        return $this->labPath((int) $labType);
    }

    private function labPath(int $labType)
    {
        // Check if it's an AJAX request
        $isAjax = $this->request->isAJAX() || $this->request->getHeaderLine('X-Requested-With') === 'XMLHttpRequest';

        if (!$isAjax) {
            return view('welcome_message');
        }

        $user = service('auth')->user();
        if (! DiagnosisDoctorAccess::canAccessLabType($labType, $user, $this->db)) {
            return $this->response->setStatusCode(403)->setBody('<div class="alert alert-danger m-3">Access denied: You are not assigned to this Diagnosis modality.</div>');
        }

        $labTypeName = $this->getLabTypeName($labType);

        return view('diagnosis/request_list', [
            'user' => $user,
            'lab_type' => $labType,
            'lab_type_name' => $labTypeName
        ]);
    }

    private function buildSearchLabSelectSql(): string
    {
        $itemStatusExpr = "CONCAT("
            . "(SELECT COUNT(*) FROM lab_request lr WHERE lr.charge_id = m.id AND lr.charge_item_id = i.id),"
            . "';',"
            . "COALESCE((SELECT lr.status FROM lab_request lr WHERE lr.charge_id = m.id AND lr.charge_item_id = i.id ORDER BY lr.id DESC LIMIT 1), '0')"
            . ")";

        return "SELECT m.id as inv_id, MAX(m.invoice_code) as invoice_code, MAX(m.inv_date) as inv_date,
                MAX(COALESCE(NULLIF(CONCAT_WS('/', NULLIF(TRIM(p.p_fname), ''), IF(p.gender=1,'M',IF(p.gender=2,'F',NULL)), NULLIF(TRIM(CONCAT_WS(' ', p.p_relative, p.p_rname)), '')), ''), NULLIF(TRIM(m.inv_name), ''), NULLIF(TRIM(p.p_fname), ''), '-')) as inv_name,
                MAX(p.dob) as dob, MAX(p.age) as age, MAX(p.age_in_month) as age_in_month, MAX(p.estimate_dob) as estimate_dob,
                GROUP_CONCAT(DISTINCT CONCAT_WS(';', i.item_name, i.item_name, i.id, " . $itemStatusExpr . ") SEPARATOR '#') as data_array,
                MAX(r.daily_sr_no) as daily_sr_no, MAX(r.lab_test_no) as lab_test_no";
    }

    public function searchLab($labType = null)
    {
        $labType = $labType !== null ? (int) $labType : (int) $this->request->getPost('lab_type');
        $user = service('auth')->user();
        if (! DiagnosisDoctorAccess::canAccessLabType($labType, $user, $this->db)) {
            return $this->response->setStatusCode(403)->setBody('<div class="alert alert-danger m-3">Access denied for this Diagnosis modality.</div>');
        }

        $searchText = (string) ($this->request->getPost('txtsearch') ?? '');

        // Sanitize input
        $searchText = preg_replace('/[^A-Za-z0-9_ \-]/', '', $searchText);
        $selectSql = $this->buildSearchLabSelectSql();

        if (trim($searchText) === '') {
            // Get recent 200 records
            $sql = $selectSql . "
                FROM invoice_item i
                INNER JOIN invoice_master m ON m.id = i.inv_master_id
                INNER JOIN hc_item_type y ON i.item_type = y.itype_id
                INNER JOIN patient_master p ON p.id = m.attach_id
                LEFT JOIN lab_invoice_request r ON m.id = r.invoice_id AND r.lab_type = y.itype_id
                WHERE m.payment_status = 1 AND y.itype_id = ?
                GROUP BY m.id
                ORDER BY m.id DESC
                LIMIT 200";

            $query = $this->db->query($sql, [$labType]);
        } else {
            // Search with criteria
            $sql = $selectSql . "
                FROM invoice_item i
                INNER JOIN invoice_master m ON m.id = i.inv_master_id
                INNER JOIN hc_item_type y ON i.item_type = y.itype_id
                INNER JOIN patient_master p ON p.id = m.attach_id
                LEFT JOIN lab_invoice_request r ON m.id = r.invoice_id AND r.lab_type = y.itype_id
                WHERE m.payment_status = 1 AND y.itype_id = ?
                AND (m.invoice_code LIKE ? OR p.p_fname LIKE ? OR p.p_code LIKE ?)
                GROUP BY m.id
                ORDER BY m.id DESC
                LIMIT 50";

            $searchPattern = '%' . $searchText . '%';
            $query = $this->db->query($sql, [$labType, $searchPattern, $searchPattern, $searchPattern]);
        }

        $results = $query->getResult();
        // Calculate age using PHP helper
        foreach ($results as $row) {
            $row->age = get_age_1($row->dob ?? null, $row->age ?? '', $row->age_in_month ?? '', $row->estimate_dob ?? '');
        }

        $data = [
            'labreport_preprocess' => $results,
            'lab_type' => $labType
        ];

        // Return different view based on lab type
        if ($labType == 5 || $labType == 30) { // Pathology or Biopsy
            return view('diagnosis/lab_report_tab_path', $data);
        } else {
            return view('diagnosis/lab_report_tab', $data);
        }
    }

    public function searchLabBySrno($labType = null)
    {
        $labType = $labType !== null ? (int) $labType : (int) $this->request->getPost('lab_type');
        $user = service('auth')->user();
        if (! DiagnosisDoctorAccess::canAccessLabType($labType, $user, $this->db)) {
            return $this->response->setStatusCode(403)->setBody('<div class="alert alert-danger m-3">Access denied for this Diagnosis modality.</div>');
        }

        $srNo = (string) ($this->request->getPost('txtsearch_srno') ?? '');

        // Sanitize input
        $srNo = preg_replace('/[^A-Za-z0-9_ \-]/', '', $srNo);
        $selectSql = $this->buildSearchLabSelectSql();

        if (trim($srNo) === '') {
            // Get recent 3 days records with serial number
            $sql = $selectSql . "
                FROM invoice_item i
                INNER JOIN invoice_master m ON m.id = i.inv_master_id
                INNER JOIN hc_item_type y ON i.item_type = y.itype_id
                INNER JOIN patient_master p ON p.id = m.attach_id
                INNER JOIN lab_invoice_request r ON m.id = r.invoice_id AND r.lab_type = y.itype_id AND r.daily_sr_no > 0
                WHERE m.payment_status = 1 AND y.itype_id = ?
                AND m.inv_date >= DATE_ADD(CURDATE(), INTERVAL -3 DAY)
                GROUP BY m.id
                ORDER BY m.id DESC
                LIMIT 50";

            $query = $this->db->query($sql, [$labType]);
        } else {
            // Search by specific serial number
            $sql = $selectSql . "
                FROM invoice_item i
                INNER JOIN invoice_master m ON m.id = i.inv_master_id
                INNER JOIN hc_item_type y ON i.item_type = y.itype_id
                INNER JOIN patient_master p ON p.id = m.attach_id
                INNER JOIN lab_invoice_request r ON m.id = r.invoice_id AND r.lab_type = y.itype_id AND r.daily_sr_no > 0
                WHERE m.payment_status = 1 AND y.itype_id = ? AND r.daily_sr_no = ?
                GROUP BY m.id
                ORDER BY m.id DESC
                LIMIT 50";

            $query = $this->db->query($sql, [$labType, $srNo]);
        }

        $results = $query->getResult();
        // Calculate age using PHP helper
        foreach ($results as $row) {
            $row->age = get_age_1($row->dob ?? null, $row->age ?? '', $row->age_in_month ?? '', $row->estimate_dob ?? '');
        }

        $data = [
            'labreport_preprocess' => $results,
            'lab_type' => $labType
        ];

        return view('diagnosis/lab_report_tab', $data);
    }

    public function searchLabByLabno($labType = null)
    {
        $labType = $labType !== null ? (int) $labType : (int) $this->request->getPost('lab_type');
        $user = service('auth')->user();
        if (! DiagnosisDoctorAccess::canAccessLabType($labType, $user, $this->db)) {
            return $this->response->setStatusCode(403)->setBody('<div class="alert alert-danger m-3">Access denied for this Diagnosis modality.</div>');
        }

        $labNo = (string) ($this->request->getPost('txtsearch_labno') ?? '');

        // Sanitize input
        $labNo = preg_replace('/[^A-Za-z0-9_ \-]/', '', $labNo);
        $selectSql = $this->buildSearchLabSelectSql();

        if (trim($labNo) === '') {
            // Get recent 3 days records with lab number
            $sql = $selectSql . "
                FROM invoice_item i
                INNER JOIN invoice_master m ON m.id = i.inv_master_id
                INNER JOIN hc_item_type y ON i.item_type = y.itype_id
                INNER JOIN patient_master p ON p.id = m.attach_id
                INNER JOIN lab_invoice_request r ON m.id = r.invoice_id AND r.lab_type = y.itype_id AND r.lab_test_no > 0
                WHERE m.payment_status = 1 AND y.itype_id = ?
                AND m.inv_date >= DATE_ADD(CURDATE(), INTERVAL -3 DAY)
                GROUP BY m.id
                ORDER BY m.id DESC
                LIMIT 50";

            $query = $this->db->query($sql, [$labType]);
        } else {
            // Search by specific lab number
            $sql = $selectSql . "
                FROM invoice_item i
                INNER JOIN invoice_master m ON m.id = i.inv_master_id
                INNER JOIN hc_item_type y ON i.item_type = y.itype_id
                INNER JOIN patient_master p ON p.id = m.attach_id
                INNER JOIN lab_invoice_request r ON m.id = r.invoice_id AND r.lab_type = y.itype_id AND r.lab_test_no > 0
                WHERE m.payment_status = 1 AND y.itype_id = ? AND r.lab_test_no = ?
                GROUP BY m.id
                ORDER BY m.id DESC
                LIMIT 50";

            $query = $this->db->query($sql, [$labType, $labNo]);
        }

        $results = $query->getResult();
        // Calculate age using PHP helper
        foreach ($results as $row) {
            $row->age = get_age_1($row->dob ?? null, $row->age ?? '', $row->age_in_month ?? '', $row->estimate_dob ?? '');
        }

        $data = [
            'labreport_preprocess' => $results,
            'lab_type' => $labType
        ];

        return view('diagnosis/lab_report_tab', $data);
    }

    public function selectLabInvoicePath($invoiceId, $labType)
    {
        // Allow both AJAX and regular GET requests
        $isAjax = $this->request->isAJAX() || $this->request->getHeaderLine('X-Requested-With') === 'XMLHttpRequest';

        // Get invoice and patient information
        $sql = "SELECT m.id as inv_id, m.invoice_code, m.inv_date, m.attach_id,
                    p.id, p.p_fname, p.p_relative, p.p_rname, p.gender, p.dob, p.age, p.age_in_month, 
                    p.estimate_dob, p.p_code, p.udai, p.relation_patient_cardholder, p.p_relative as relative_name,
                    p.mphone1 as phone_number, p.email1 as email, p.add1 as address_line1, p.city, p.state
                FROM invoice_master m
                INNER JOIN patient_master p ON p.id = m.attach_id
                WHERE m.id = ? AND m.payment_status = 1";

        $query = $this->db->query($sql, [$invoiceId]);
        $invoice = $query->getRow();

        if (!$invoice) {
            return view('welcome_message');
        }

        // Calculate age
        $invoice->age = get_age_1($invoice->dob ?? null, $invoice->age ?? '', $invoice->age_in_month ?? '', $invoice->estimate_dob ?? '');

        // Get invoice items (tests) for this invoice
        $testSql = "SELECT i.id, i.item_name, i.item_id, m.inv_date
                    FROM invoice_item i
                    INNER JOIN invoice_master m ON m.id = i.inv_master_id
                    WHERE i.inv_master_id = ? AND i.item_type = ?
                    ORDER BY i.item_name";

        $testQuery = $this->db->query($testSql, [$invoiceId, $labType]);
        $tests = $testQuery->getResult();

        // Get invoice items to correlate with tests
        $itemSql = "SELECT i.id, i.item_name, i.item_id 
                    FROM invoice_item i
                    WHERE i.inv_master_id = ? AND i.item_type = ?";
        
        $itemQuery = $this->db->query($itemSql, [$invoiceId, $labType]);
        $items = $itemQuery->getResult();

        // Get lab invoice request for timing information
        $labInvoiceSql = "SELECT * FROM lab_invoice_request WHERE invoice_id = ? AND lab_type = ?";
        $labInvoiceQuery = $this->db->query($labInvoiceSql, [$invoiceId, $labType]);
        $labInvoice = $labInvoiceQuery->getRow();

        $data = [
            'invoice' => $invoice,
            'invoice_id' => (int) $invoiceId,
            'tests' => $tests ?? [],
            'items' => $items ?? [],
            'lab_invoice' => $labInvoice,
            'lab_type' => $labType,
            'lab_type_name' => $this->getLabTypeName($labType),
            'lab_type_route' => $this->getLabTypeRoute($labType),
            'print_templates' => $this->getDiagnosisPrintTemplates($labType),
        ];

        return view('diagnosis/pathology_detail', $data);
    }

    public function labDateShow($invoiceId, $labType)
    {
        // AJAX endpoint to return lab date/time information
        try {
            log_message('debug', "labDateShow called: invoiceId={$invoiceId}, labType={$labType}");
            
            $isAjax = $this->request->isAJAX() || $this->request->getHeaderLine('X-Requested-With') === 'XMLHttpRequest';

            $sql = "SELECT * FROM lab_invoice_request WHERE invoice_id = ? AND lab_type = ?";
            $query = $this->db->query($sql, [$invoiceId, $labType]);
            $labInvoice = $query->getRow();
            
            log_message('debug', "Lab invoice request: " . ($labInvoice ? "found" : "not found"));

            $data = [
                'lab_invoice_request' => $labInvoice ? [$labInvoice] : [],
                'invoiceId' => $invoiceId,
                'labType' => $labType
            ];

            $view = view('diagnosis/lab_date_show', $data);
            log_message('debug', "labDateShow view rendered, length: " . strlen($view));
            return $view;
        } catch (\Throwable $e) {
            log_message('error', "labDateShow exception: " . $e->getMessage());
            return '<div class="alert alert-danger">Error loading lab timing: ' . htmlspecialchars($e->getMessage()) . '</div>';
        }
    }

    public function testList($invoiceId, $labType)
    {
        // AJAX endpoint to return test list
        try {
            log_message('debug', "testList called: invoiceId={$invoiceId}, labType={$labType}");
            
            $isAjax = $this->request->isAJAX() || $this->request->getHeaderLine('X-Requested-With') === 'XMLHttpRequest';

            // Get test list with all details - matching old code structure
            $sql = "SELECT m.id as inv_id, m.invoice_code, m.inv_date,
                    COALESCE(NULLIF(CONCAT_WS('/', NULLIF(TRIM(p.p_fname), ''), IF(p.gender=1,'M',IF(p.gender=2,'F',NULL)), NULLIF(TRIM(CONCAT_WS(' ', p.p_relative, p.p_rname)), '')), ''), NULLIF(TRIM(m.inv_name), ''), NULLIF(TRIM(p.p_fname), ''), '-') as inv_name,
                    i.item_name, i.id as test_id, i.item_id,
                    r.lab_repo_id, y.group_desc as item_type_desc, r.status,
                    r.id as req_id, r.charge_item_id, r.print_combine
                    FROM invoice_item i
                    INNER JOIN invoice_master m ON m.id = i.inv_master_id
                    INNER JOIN hc_item_type y ON i.item_type = y.itype_id
                    INNER JOIN patient_master p ON p.id = m.attach_id
                    LEFT JOIN lab_request r ON i.id = r.charge_item_id
                    LEFT JOIN lab_repo l ON i.item_id = l.charge_id
                    WHERE m.payment_status = 1 AND y.itype_id = ? AND m.id = ?
                    ORDER BY i.item_name";

            $query = $this->db->query($sql, [$labType, $invoiceId]);
            $testList = $query->getResult();
            
            log_message('debug', "testList query returned " . count($testList) . " records");

            // Get lab invoice request for timing and lab test number
            $labInvoiceSql = "SELECT * FROM lab_invoice_request WHERE invoice_id = ? AND lab_type = ?";
            $labInvoiceQuery = $this->db->query($labInvoiceSql, [$invoiceId, $labType]);
            $labInvoice = $labInvoiceQuery->getRow();
            
            log_message('debug', "Lab invoice request: " . ($labInvoice ? "found" : "not found"));

            // Check sample collection status for each test (has lab_request record)
            foreach ($testList as $test) {
                $test->check_sample = (!empty($test->req_id)) ? 1 : 0;
            }

            $data = [
                'testlist' => $testList ?? [],
                'lab_invoice_request' => $labInvoice ? [$labInvoice] : [],
                'invoiceId' => $invoiceId,
                'labType' => $labType,
                'lab_type' => $labType,
                'print_templates' => $this->getDiagnosisPrintTemplates($labType),
            ];

            $view = view('diagnosis/lab_invoice_main_test_list', $data);
            log_message('debug', "testList view rendered, length: " . strlen($view));
            return $view;
        } catch (\Throwable $e) {
            log_message('error', "testList exception: " . $e->getMessage() . " - " . $e->getTraceAsString());
            return '<div class="alert alert-danger">Error loading test list: ' . htmlspecialchars($e->getMessage()) . '</div>';
        }
    }

    private function processSampleCollection(int $testId, int $labType, ?int $invoiceId = null): array
    {
        if ($testId <= 0 || $labType <= 0) {
            return ['status' => 'error', 'message' => 'Invalid parameters'];
        }

        try {
            if (($invoiceId ?? 0) <= 0) {
                $invoiceRow = $this->db->table('invoice_item')
                    ->select('inv_master_id')
                    ->where('id', $testId)
                    ->where('item_type', $labType)
                    ->get()
                    ->getRow();

                if ($invoiceRow) {
                    $invoiceId = (int) ($invoiceRow->inv_master_id ?? 0);
                }
            }

            if (($invoiceId ?? 0) <= 0) {
                return ['status' => 'error', 'message' => 'Invalid invoice ID'];
            }

            $sql = "SELECT m.invoice_code, p.p_fname as inv_name, t.item_name, t.id as test_id,
                    if(l.mstRepoKey is null, 0, l.mstRepoKey) as mstRepoKey, 
                    if(l.mstRepoKey is null, t.item_name, l.Title) as Title, m.inv_date,
                    r.lab_repo_id, y.group_desc as item_type_desc, y.itype_id, 
                    m.insurance_case_id, m.ipd_id, m.id as inv_id, m.attach_id, m.net_amount
                    FROM invoice_item t
                    INNER JOIN invoice_master m ON m.id = t.inv_master_id
                    INNER JOIN hc_item_type y ON t.item_type = y.itype_id
                    INNER JOIN patient_master p ON p.id = m.attach_id
                    LEFT JOIN lab_request r ON t.id = r.charge_item_id
                    LEFT JOIN lab_repo l ON t.item_id = l.charge_id
                    WHERE m.payment_status = 1 AND y.itype_id = ? AND r.id IS NULL AND t.id = ?";

            $query = $this->db->query($sql, [$labType, $testId]);
            $testData = $query->getRow();

            if (! $testData) {
                return ['status' => 'error', 'message' => 'Test not found'];
            }

            $user = service('auth')->user();
            $userName = ($user) ? ($user->first_name . ' ' . $user->last_name) : 'System';

            $labRequestData = [
                'lab_repo_id' => $testData->mstRepoKey ?? 0,
                'charge_id' => $testData->inv_id,
                'lab_type' => $testData->itype_id,
                'charge_item_id' => $testData->test_id,
                'invoice_code' => $testData->invoice_code,
                'patient_name' => $testData->inv_name,
                'patient_id' => $testData->attach_id,
                'ipd_id' => $testData->ipd_id ?? 0,
                'org_id' => $testData->insurance_case_id ?? 0,
                'Request_Date' => $testData->inv_date,
                'report_name' => $testData->Title,
                'insert_by' => $userName,
                'collected_time' => date('Y-m-d H:i:s')
            ];

            $this->db->table('lab_request')->insert($labRequestData);
            $insertId = (int) $this->db->insertID();

            $labInvoiceCheckSql = "SELECT id FROM lab_invoice_request WHERE lab_type = ? AND invoice_id = ?";
            $labInvoiceCheckQuery = $this->db->query($labInvoiceCheckSql, [$labType, $testData->inv_id]);
            $labInvoiceRequest = $labInvoiceCheckQuery->getRow();

            if (! $labInvoiceRequest) {
                $countSql = "SELECT COUNT(*) as no_rec FROM lab_invoice_request WHERE lab_type = ? AND DATE(report_insert) = CURDATE()";
                $countQuery = $this->db->query($countSql, [$labType]);
                $countData = $countQuery->getRow();
                $countRec = ((int) ($countData->no_rec ?? 0)) + 1;

                $labInvoiceData = [
                    'invoice_id' => $testData->inv_id,
                    'invoice_code' => $testData->invoice_code,
                    'lab_type' => $testData->itype_id,
                    'collected_time' => date('Y-m-d H:i:s'),
                    'daily_sr_no' => $countRec
                ];
                $this->db->table('lab_invoice_request')->insert($labInvoiceData);
            } else {
                $this->db->table('lab_invoice_request')
                    ->where('id', $labInvoiceRequest->id)
                    ->update(['collected_time' => date('Y-m-d H:i:s')]);
            }

            return [
                'status' => 'success',
                'message' => 'Sample collection recorded successfully',
                'request_id' => $insertId,
                'invoice_id' => (int) $testData->inv_id,
                'lab_type' => $labType,
            ];
        } catch (\Throwable $e) {
            return [
                'status' => 'error',
                'message' => 'Error: ' . $e->getMessage(),
            ];
        }
    }

    private function getLabTypeName(int $labType): string
    {
        $types = [
            1 => 'Ultrasound',
            2 => 'MRI',
            3 => 'X-Ray',
            4 => 'CT-Scan',
            5 => 'Pathology',
            6 => 'Echo',
            30 => 'Biopsy'
        ];

        return $types[$labType] ?? 'Diagnosis';
    }

    private function getLabTypeRoute(int $labType): string
    {
        $routes = [
            1 => 'ultrasound',
            2 => 'mri',
            3 => 'xray',
            4 => 'ctscan',
            5 => 'pathology',
            6 => 'echo',
            30 => 'biopsy',
        ];

        return $routes[$labType] ?? 'diagnosis';
    }

    private function isRadiologyType(int $labType): bool
    {
        return in_array($labType, [1, 2, 3, 4, 6], true);
    }

    public function testData()
    {
        // Diagnostic endpoint to check for test data
        // Find an invoice with pathology tests (lab_type=5)
        $sql = "SELECT m.id, m.invoice_code, COUNT(i.id) as test_count
                FROM invoice_master m
                INNER JOIN invoice_item i ON m.id = i.inv_master_id
                WHERE m.payment_status = 1 AND i.item_type = 5
                GROUP BY m.id
                LIMIT 10";
        
        $query = $this->db->query($sql);
        $results = $query->getResult();
        
        return $this->response->setJSON([
            'message' => 'Sample pathology invoices with test data',
            'invoices' => $results,
            'instruction' => 'Use an invoice ID from the results above for testing'
        ]);
    }

    public function sampleCollection($testId, $labType)
    {
        $invoiceId = (int) ($this->request->getPost('invoice_id') ?? 0);
        $result = $this->processSampleCollection((int) $testId, (int) $labType, $invoiceId > 0 ? $invoiceId : null);

        if (($result['status'] ?? 'error') === 'success') {
            return $this->response->setJSON($result);
        }

        return $this->response->setJSON([
            'status' => 'error',
            'message' => $result['message'] ?? 'Unknown error',
        ]);
    }

    public function labTab1Process($testId, $labType)
    {
        $result = $this->processSampleCollection((int) $testId, (int) $labType, null);
        if (($result['status'] ?? 'error') === 'success') {
            return (string) ($result['request_id'] ?? 0);
        }

        return '0';
    }

    public function updateLabTiming()
    {
        // AJAX endpoint to update lab collection and report times
        $invoiceId = $this->request->getPost('invoice_id');
        $labType = $this->request->getPost('lab_type');
        $collectedTime = $this->request->getPost('collected_time');
        $reportedTime = $this->request->getPost('reported_time');

        if (!$invoiceId || !$labType) {
            return $this->response->setJSON(['status' => 'error', 'message' => 'Invalid parameters']);
        }

        try {
            $updateData = [];
            
            if (!empty($collectedTime)) {
                $updateData['collected_time'] = $collectedTime;
            }
            
            if (!empty($reportedTime)) {
                $updateData['reported_time'] = $reportedTime;
            }

            if (empty($updateData)) {
                return $this->response->setJSON(['status' => 'error', 'message' => 'No data to update']);
            }

            $builder = $this->db->table('lab_invoice_request');
            $builder->where('invoice_id', $invoiceId);
            $builder->where('lab_type', $labType);
            $result = $builder->update($updateData);

            if ($result) {
                return $this->response->setJSON([
                    'status' => 'success',
                    'message' => 'Lab timing updated successfully'
                ]);
            } else {
                return $this->response->setJSON([
                    'status' => 'error',
                    'message' => 'No records updated'
                ]);
            }

        } catch (Exception $e) {
            return $this->response->setJSON([
                'status' => 'error',
                'message' => 'Error: ' . $e->getMessage()
            ]);
        }
    }

    public function updateLabNo($labReqId)
    {
        // AJAX endpoint to update lab test number
        $labTestNo = $this->request->getPost('lab_test_no');

        if (!$labReqId || $labTestNo === '') {
            return $this->response->setJSON(['status' => 'error', 'message' => 'Invalid parameters']);
        }

        try {
            $builder = $this->db->table('lab_invoice_request');
            $builder->where('id', $labReqId);
            $result = $builder->update(['lab_test_no' => $labTestNo]);

            if ($result || $this->db->affectedRows() > 0) {
                return $this->response->setJSON([
                    'status' => 'success',
                    'message' => 'Lab test number updated successfully'
                ]);
            } else {
                return $this->response->setJSON([
                    'status' => 'error',
                    'message' => 'No records updated'
                ]);
            }

        } catch (Exception $e) {
            return $this->response->setJSON([
                'status' => 'error',
                'message' => 'Error: ' . $e->getMessage()
            ]);
        }
    }

    public function editTestData($labReqId)
    {
        // AJAX endpoint to load old HMS-style detailed test-entry table
        try {
            $labReqId = (int) $labReqId;
            log_message('debug', "editTestData called: labReqId={$labReqId}");

            $masterQuery = $this->db->query('SELECT * FROM lab_request WHERE id = ?', [$labReqId]);
            $labRequestMaster = $masterQuery->getRow();

            if (! $labRequestMaster) {
                return '<div class="alert alert-danger">Test request not found</div>';
            }

            $repoTestsSql = "SELECT r.mstRepoKey, t.mstTestKey
                FROM lab_repo r
                JOIN lab_repotests j ON r.mstRepoKey = j.mstRepoKey
                JOIN lab_tests t ON j.mstTestKey = t.mstTestKey
                WHERE r.mstRepoKey = ?
                ORDER BY j.EOrder";
            $repoTests = $this->db->query($repoTestsSql, [$labRequestMaster->lab_repo_id])->getResult();

            foreach ($repoTests as $repoTest) {
                $existsSql = "SELECT id FROM lab_request_item
                    WHERE lab_request_id = ? AND lab_repo_id = ? AND lab_test_id = ?
                    LIMIT 1";
                $exists = $this->db->query($existsSql, [
                    $labReqId,
                    $repoTest->mstRepoKey,
                    $repoTest->mstTestKey,
                ])->getRow();

                if (! $exists) {
                    $this->db->table('lab_request_item')->insert([
                        'lab_request_id' => $labReqId,
                        'lab_repo_id'    => $repoTest->mstRepoKey,
                        'lab_test_id'    => $repoTest->mstTestKey,
                    ]);
                }
            }

            $itemsSql = "SELECT
                    d.mstTestKey,
                    d.Test,
                    d.TestID,
                    d.Result,
                    d.Formula,
                    d.VRule,
                    d.VMsg,
                    d.Unit,
                    d.FixedNormals,
                    i.lab_test_value,
                    i.lab_test_remark,
                    i.id,
                    s.EOrder,
                    GROUP_CONCAT(CONCAT(o.id, ':', o.option_text, ':', o.option_value) ORDER BY o.sort_id) AS option_value
                FROM lab_request_item i
                JOIN lab_tests d ON i.lab_test_id = d.mstTestKey
                JOIN lab_repotests s ON d.mstTestKey = s.mstTestKey AND i.lab_repo_id = s.mstRepoKey
                LEFT JOIN lab_tests_option o ON d.mstTestKey = o.mstTestKey
                WHERE i.lab_request_id = ?
                GROUP BY
                    d.mstTestKey,
                    d.Test,
                    d.TestID,
                    d.Result,
                    d.Formula,
                    d.VRule,
                    d.VMsg,
                    d.Unit,
                    d.FixedNormals,
                    i.lab_test_value,
                    i.lab_test_remark,
                    i.id,
                    s.EOrder
                ORDER BY s.EOrder";

            $labRequestItems = $this->db->query($itemsSql, [$labReqId])->getResult();

            return view('diagnosis/test_data_entry_table', [
                'lab_request_master'     => [$labRequestMaster],
                'lab_request_item_entry' => $labRequestItems,
            ]);
        } catch (\Throwable $e) {
            log_message('error', 'editTestData exception: ' . $e->getMessage());
            return '<div class="alert alert-danger">Error: ' . htmlspecialchars($e->getMessage()) . '</div>';
        }
    }

    public function updateTestValue()
    {
        // AJAX endpoint to update individual lab test value in modal table
        $itemId = (int) $this->request->getPost('test_id');
        $testValue = (string) $this->request->getPost('test_value');

        if ($itemId <= 0) {
            return $this->response->setJSON([
                'status' => 'error',
                'message' => 'Invalid test id',
            ]);
        }

        try {
            $existingItem = $this->db->table('lab_request_item')
                ->select('lab_test_value, lab_repo_id, lab_test_id')
                ->where('id', $itemId)
                ->get(1)
                ->getRowArray();
            $oldTestValue = $existingItem['lab_test_value'] ?? null;

            $this->db->table('lab_request_item')
                ->where('id', $itemId)
                ->update(['lab_test_value' => $testValue]);

            if ((string) $oldTestValue !== $testValue) {
                $reason = trim((string) ($this->request->getPost('amend_reason') ?? ''));
                $this->auditClinicalUpdate('pathology_result', 'lab_test_value', $itemId, $oldTestValue, $testValue, null, $reason);
            }

            return $this->response->setJSON([
                'status' => 'success',
                'value' => $testValue,
            ]);
        } catch (\Throwable $e) {
            return $this->response->setJSON([
                'status' => 'error',
                'message' => $e->getMessage(),
            ]);
        }
    }

    public function createReport($labReqId)
    {
        // Old HMS flow equivalent: generate Report_Data, update status, then show final report editor
        $labReqId = (int) $labReqId;

        if ($labReqId <= 0) {
            return '<div class="alert alert-danger">Invalid request id</div>';
        }

        try {
            $labRequest = $this->db->table('lab_request')->where('id', $labReqId)->get()->getRow();
            if (! $labRequest) {
                return '<div class="alert alert-danger">Request not found</div>';
            }

            if ($this->isRadiologyType((int) ($labRequest->lab_type ?? 0))) {
                return $this->createReportXray($labReqId);
            }

            $gender = 1;
            if (! empty($labRequest->patient_id)) {
                $patient = $this->db->table('patient_master')
                    ->where('id', (int) $labRequest->patient_id)
                    ->get()
                    ->getRow();
                if ($patient && isset($patient->gender)) {
                    $gender = (int) $patient->gender;
                }
            }

            $itemSql = "SELECT
                    d.Test,
                    d.TestID,
                    d.Formula,
                    d.FixedNormals,
                    d.isGenderSpecific,
                    d.FixedNormalsWomen,
                    i.lab_test_value
                FROM lab_request_item i
                JOIN lab_tests d ON i.lab_test_id = d.mstTestKey
                JOIN lab_repotests s ON d.mstTestKey = s.mstTestKey AND i.lab_repo_id = s.mstRepoKey
                WHERE i.lab_request_id = ?
                ORDER BY s.EOrder";
            $dataLabTestList = $this->db->query($itemSql, [$labReqId])->getResult();

            $repoFormat = $this->db->table('lab_repo')
                ->select('mstRepoKey, Title, HTMLData, RTFData')
                ->where('mstRepoKey', (int) $labRequest->lab_repo_id)
                ->get()
                ->getRow();

            $reportTitle = $repoFormat && ! empty($repoFormat->Title)
                ? $repoFormat->Title
                : ($labRequest->report_name ?? 'Lab Report');

            $reportString = (string) ($repoFormat->HTMLData ?? '');
            if (trim($reportString) === '') {
                $reportString = (string) ($repoFormat->RTFData ?? '');
            }
            $reportHeader = '<table border="0" cellpadding="1" cellspacing="1" style="width:100%"><tbody><tr><td><h3>' .
                htmlspecialchars((string) $reportTitle, ENT_QUOTES, 'UTF-8') .
                '</h3></td></tr></tbody></table>';
            $reportFooter = $labRequest->Remark ?? '';

            $labTestArray = [];
            foreach ($dataLabTestList as $row) {
                $labTestArray[$row->TestID] = $row->lab_test_value;
            }

            foreach ($dataLabTestList as $row) {
                $fixedNormals = (string) ($row->FixedNormals ?? '');
                $fixedNormalsWomen = (string) ($row->FixedNormalsWomen ?? '');
                $formula = trim((string) ($row->Formula ?? ''));

                if ($formula !== '') {
                    foreach ($labTestArray as $key => $value) {
                        $replaceValue = is_numeric($value) ? $value : '0';
                        $formula = str_replace('{' . $key . '}', (string) $replaceValue, $formula);
                    }
                    $labTestValue = function_exists('cal_exp') ? round((float) cal_exp($formula), 2) : ($row->lab_test_value ?? '');
                } else {
                    $labTestValue = $row->lab_test_value ?? '';
                }

                $normalRange = ((int) ($row->isGenderSpecific ?? 0) === 1 && $gender !== 1)
                    ? $fixedNormalsWomen
                    : $fixedNormals;

                if ($normalRange !== '' && is_numeric($labTestValue)) {
                    $parts = explode('-', $normalRange);
                    if (count($parts) >= 2 && is_numeric($parts[0]) && is_numeric($parts[1])) {
                        $min = (float) $parts[0];
                        $max = (float) $parts[1];
                        $numValue = (float) $labTestValue;
                        if (! ($numValue >= $min && $numValue <= $max)) {
                            $labTestValue = '<b>' . $labTestValue . '</b>';
                        }
                    }
                }

                $reportString = str_replace('{' . $row->TestID . '}', (string) $labTestValue, $reportString);
            }

            $completeReport = $reportHeader . $reportString . $reportFooter;
            $now = date('Y-m-d H:i:s');

            $this->db->table('lab_request')
                ->where('id', $labReqId)
                ->update([
                    'Report_Data' => $completeReport,
                    'status' => 1,
                    'reported_time' => $now,
                ]);

            $this->db->table('lab_invoice_request')
                ->where('invoice_id', (int) $labRequest->charge_id)
                ->where('lab_type', (int) $labRequest->lab_type)
                ->update([
                    'reported_time' => $now,
                ]);

            return $this->showReportFinal($labReqId);
        } catch (\Throwable $e) {
            return '<div class="alert alert-danger">Error: ' . htmlspecialchars($e->getMessage()) . '</div>';
        }
    }

    public function showReportFinal($labReqId)
    {
        $labReqId = (int) $labReqId;

        $row = $this->db->table('lab_request')->where('id', $labReqId)->get()->getRow();
        if (! $row) {
            return '<div class="alert alert-danger">Report not found</div>';
        }

        if ($this->isRadiologyType((int) ($row->lab_type ?? 0))) {
            return $this->showReportFinalXray($labReqId);
        }

        return view('diagnosis/lab_final_report_show', [
            'report_format' => [$row],
        ]);
    }

    public function createReportXray($labReqId)
    {
        $labReqId = (int) $labReqId;

        if ($labReqId <= 0) {
            return '<div class="alert alert-danger">Invalid request id</div>';
        }

        try {
            $labRequest = $this->db->table('lab_request')->where('id', $labReqId)->get()->getRow();
            if (! $labRequest) {
                return '<div class="alert alert-danger">Request not found</div>';
            }

            $repoFormat = $this->db->table('lab_repo')
                ->select('Title, HTMLData, RTFData')
                ->where('mstRepoKey', (int) ($labRequest->lab_repo_id ?? 0))
                ->get()
                ->getRow();

            $reportTitle = $repoFormat && ! empty($repoFormat->Title)
                ? (string) $repoFormat->Title
                : (string) ($labRequest->report_name ?? 'Radiology Report');

            $reportString = (string) ($repoFormat->HTMLData ?? '');
            if (trim($reportString) === '') {
                $reportString = (string) ($repoFormat->RTFData ?? '');
            }
            $reportHeader = '<table border="0" cellpadding="1" cellspacing="1" style="width:100%"><tbody><tr><td><h3>' .
                htmlspecialchars($reportTitle, ENT_QUOTES, 'UTF-8') .
                '</h3></td></tr></tbody></table>';
            $reportFooter = (string) ($labRequest->Remark ?? '');

            $completeReport = $reportHeader . $reportString . $reportFooter;
            $now = date('Y-m-d H:i:s');

            $this->db->table('lab_request')
                ->where('id', $labReqId)
                ->update([
                    'Report_Data' => $completeReport,
                    'status' => 1,
                    'reported_time' => $now,
                ]);

            $this->db->table('lab_invoice_request')
                ->where('invoice_id', (int) ($labRequest->charge_id ?? 0))
                ->where('lab_type', (int) ($labRequest->lab_type ?? 0))
                ->update([
                    'reported_time' => $now,
                ]);

            return $this->showReportFinalXray($labReqId);
        } catch (\Throwable $e) {
            return '<div class="alert alert-danger">Error: ' . htmlspecialchars($e->getMessage()) . '</div>';
        }
    }

    public function showReportFinalXray($labReqId)
    {
        $labReqId = (int) $labReqId;

        $reportRow = $this->db->table('lab_request')->where('id', $labReqId)->get()->getRow();
        if (! $reportRow) {
            return '<div class="alert alert-danger">Report not found</div>';
        }

        // Record-scoped Mobile Approval Gate when re-editing an already verified/confirmed report (status == 2)
        if ((int) ($reportRow->status ?? 0) === 2 && function_exists('auth') && auth()->loggedIn()) {
            $currentUser = auth()->user();
            $currentUid = (int) ($currentUser->id ?? 0);
            $notifySvc = new \App\Libraries\BridgeNotifyService();
            $isSuper = method_exists($currentUser, 'inGroup') && $currentUser->inGroup('superadmin');
            if (! $isSuper && $notifySvc->isRuleEnabled('NOTIFY_RULE_DIAGNOSIS_REEDIT', true) && $notifySvc->isConfigured()) {
                $hasGrant = $notifySvc->hasActiveRecordGrant($currentUid, 'lab_request', (string) $labReqId, 'report_reedit');
                $eligibleApprover = $notifySvc->resolveApproverForUser($currentUid, 'diagnosis', 'diagnosis.report.verify,diagnosis.edit,diagnosis.access');
                if (! $hasGrant && $eligibleApprover !== null) {
                    return view('partials/record_approval_gate', [
                        'gate_title'          => 'Verified Report Locked — Diagnosis Head Approval Required',
                        'gate_summary'        => sprintf('Re-edit verified %s report (#%d) for %s', (string) ($reportRow->report_name ?? 'Diagnostic'), $labReqId, (string) ($reportRow->patient_name ?? 'Patient')),
                        'eligible_approver'   => $eligibleApprover,
                        'patient_label'       => (string) ($reportRow->patient_name ?? ('Patient #' . (int) ($reportRow->patient_id ?? 0))),
                        'record_label'        => 'Lab Request #' . $labReqId . ' (' . (string) ($reportRow->report_name ?? 'Report') . ')',
                        'action_type'         => 'report_reedit',
                        'module_scope'        => 'diagnosis',
                        'entity_type'         => 'lab_request',
                        'entity_id'           => (string) $labReqId,
                        'patient_id'          => (int) ($reportRow->patient_id ?? 0),
                        'reference_id'        => 'LAB-' . $labReqId,
                        'required_permission' => 'diagnosis.report.verify,diagnosis.edit,diagnosis.access',
                        'reload_url'          => current_url() . ($editReason !== '' ? ('?edit_reason=' . urlencode($editReason)) : ''),
                    ]);
                }
            }
        }

        $templates = $this->getRadiologyTemplatesForReport($reportRow);

        return view('diagnosis/lab_final_report_show_xray', [
            'report_format' => [$reportRow],
            'radiology_ultrasound_template' => $templates,
        ]);
    }

    public function openReportEditorPage($labReqId)
    {
        $labReqId = (int) $labReqId;
        $editReason = trim((string) ($this->request->getGet('edit_reason') ?? ''));

        $reportRow = $this->db->table('lab_request')->where('id', $labReqId)->get()->getRow();
        if (! $reportRow) {
            return '<div class="alert alert-danger">Report not found</div>';
        }

        // Record-scoped Mobile Approval Gate when re-editing an already verified/confirmed report (status == 2)
        if ((int) ($reportRow->status ?? 0) === 2 && function_exists('auth') && auth()->loggedIn()) {
            $currentUser = auth()->user();
            $currentUid = (int) ($currentUser->id ?? 0);
            $notifySvc = new \App\Libraries\BridgeNotifyService();
            $isSuper = method_exists($currentUser, 'inGroup') && $currentUser->inGroup('superadmin');
            if (! $isSuper && $notifySvc->isRuleEnabled('NOTIFY_RULE_DIAGNOSIS_REEDIT', true) && $notifySvc->isConfigured()) {
                $hasGrant = $notifySvc->hasActiveRecordGrant($currentUid, 'lab_request', (string) $labReqId, 'report_reedit');
                $eligibleApprover = $notifySvc->resolveApproverForUser($currentUid, 'diagnosis', 'diagnosis.report.verify,diagnosis.edit,diagnosis.access');
                if (! $hasGrant && $eligibleApprover !== null) {
                    return view('partials/record_approval_gate', [
                        'gate_title'          => 'Verified Report Locked — Diagnosis Head Approval Required',
                        'gate_summary'        => sprintf('Re-edit verified %s report (#%d) for %s', (string) ($reportRow->report_name ?? 'Diagnostic'), $labReqId, (string) ($reportRow->patient_name ?? 'Patient')),
                        'eligible_approver'   => $eligibleApprover,
                        'patient_label'       => (string) ($reportRow->patient_name ?? ('Patient #' . (int) ($reportRow->patient_id ?? 0))),
                        'record_label'        => 'Lab Request #' . $labReqId . ' (' . (string) ($reportRow->report_name ?? 'Report') . ')',
                        'action_type'         => 'report_reedit',
                        'module_scope'        => 'diagnosis',
                        'entity_type'         => 'lab_request',
                        'entity_id'           => (string) $labReqId,
                        'patient_id'          => (int) ($reportRow->patient_id ?? 0),
                        'reference_id'        => 'LAB-' . $labReqId,
                        'required_permission' => 'diagnosis.report.verify,diagnosis.edit,diagnosis.access',
                        'reload_url'          => current_url() . ($editReason !== '' ? ('?edit_reason=' . urlencode($editReason)) : ''),
                    ]);
                }
            }
        }

        $pmFields       = $this->db->getFieldNames('patient_master') ?? [];
        $abhaColsPm     = array_filter(['abha_id', 'abha_no', 'abha_address', 'abha'], fn ($c) => in_array($c, $pmFields, true));
        $abhaSelectPm   = $abhaColsPm ? (', ' . implode(', ', $abhaColsPm)) : '';
        $patientRow = $this->db->table('patient_master')
            ->select('gender, age, age_in, age_in_month, dob' . $abhaSelectPm)
            ->where('id', (int) ($reportRow->patient_id ?? 0))
            ->get()
            ->getRow();

        $reportRow->patient_abha = '';
        if ($patientRow) {
            $reportRow->patient_abha = trim((string) ($patientRow->abha_id ?? $patientRow->abha_no ?? $patientRow->abha_address ?? $patientRow->abha ?? ''));
        }

        $genderRaw = (int) ($patientRow->gender ?? 0);
        $reportRow->gender_text = $genderRaw === 1 ? 'Male' : ($genderRaw === 2 ? 'Female' : '-');

        $ageVal = (int) ($patientRow->age ?? 0);
        $ageIn = trim((string) ($patientRow->age_in ?? ''));
        $ageInMonth = (int) ($patientRow->age_in_month ?? 0);

        if ($ageVal > 0) {
            $ageUnit = $ageIn !== '' ? $ageIn : 'Years';
            $reportRow->age_text = $ageVal . ' ' . $ageUnit;
        } elseif ($ageInMonth > 0) {
            $reportRow->age_text = $ageInMonth . ' Months';
        } else {
            $dob = (string) ($patientRow->dob ?? '');
            if ($dob !== '' && $dob !== '0000-00-00') {
                try {
                    $dobDate = new \DateTime($dob);
                    $today = new \DateTime('today');
                    $diff = $dobDate->diff($today);
                    $reportRow->age_text = $diff->y > 0 ? ($diff->y . ' Years') : ($diff->m . ' Months');
                } catch (\Throwable $e) {
                    $reportRow->age_text = '-';
                }
            } else {
                $reportRow->age_text = '-';
            }
        }

        $templates = $this->getRadiologyTemplatesForReport($reportRow);

        return view('diagnosis/lab_final_report_editor', [
            'report_format' => [$reportRow],
            'radiology_ultrasound_template' => $templates,
            'edit_reason' => $editReason,
        ]);
    }

    /**
     * Fetch and rank radiology templates matching a given report.
     *
     * @param object|array<string, mixed> $reportRow
     * @return array<int, object>
     */
    protected function getRadiologyTemplatesForReport($reportRow): array
    {
        $reportObj = is_array($reportRow) ? (object) $reportRow : $reportRow;
        $labType = (int) ($reportObj->lab_type ?? 0);
        if ($labType <= 0 || ! $this->db->tableExists('radiology_ultrasound_template')) {
            return [];
        }

        $builder = $this->db->table('radiology_ultrasound_template')
            ->select('id, template_name, title, keywords, impression_cat, charge_id, Modality');

        if ($labType === 2) {
            $builder->groupStart()
                ->where('Modality', 2)
                ->orWhere('Modality IS NULL')
                ->groupEnd();
        } else {
            $builder->where('Modality', $labType);
        }

        $allTemplates = $builder->orderBy('template_name', 'ASC')->get()->getResult();
        if (empty($allTemplates)) {
            return [];
        }

        $chargeItemId = (int) ($reportObj->charge_item_id ?? 0);
        $reportName = trim((string) ($reportObj->report_name ?? ''));

        $invoiceItem = null;
        if ($chargeItemId > 0 && $this->db->tableExists('invoice_item')) {
            $invoiceItem = $this->db->table('invoice_item')
                ->select('item_id, item_name')
                ->where('id', $chargeItemId)
                ->get()
                ->getRow();
        }

        $itemId = (int) ($invoiceItem->item_id ?? 0);
        $itemName = trim((string) ($invoiceItem->item_name ?? ''));

        // Normalizer helper for clinical test names
        $normalizeTest = static function (string $text): string {
            $s = strtolower(trim($text));
            $s = preg_replace('/\b(x[- ]?ray|xray|mri|ct|scan|usg|ultrasound|view|views|plain|contrast)\b/i', ' ', $s);
            $s = preg_replace('/[^a-z0-9]+/i', ' ', $s);
            return trim((string) preg_replace('/\s+/', ' ', $s));
        };

        $normalizedReportName = $normalizeTest($reportName);
        $normalizedItemName = $normalizeTest($itemName);
        $primaryTarget = $normalizedReportName !== '' ? $normalizedReportName : $normalizedItemName;

        // Collect related charge IDs from hc_items
        $matchedChargeIds = [];
        if ($itemId > 0) {
            $matchedChargeIds[] = $itemId;
        }

        if ($primaryTarget !== '' && $this->db->tableExists('hc_items')) {
            $hcRows = $this->db->table('hc_items')
                ->select('id, idesc')
                ->where('itype', $labType)
                ->get()
                ->getResult();

            foreach ($hcRows as $hc) {
                $hcClean = $normalizeTest((string) ($hc->idesc ?? ''));
                if ($hcClean !== '' && ($hcClean === $primaryTarget || str_contains($hcClean, $primaryTarget) || str_contains($primaryTarget, $hcClean))) {
                    $matchedChargeIds[] = (int) $hc->id;
                }
            }
            $matchedChargeIds = array_values(array_unique($matchedChargeIds));
        }

        $targetTokens = array_values(array_filter(explode(' ', $primaryTarget), static fn($t) => strlen($t) >= 3));

        foreach ($allTemplates as $tpl) {
            $score = 0;
            $tplChargeId = (int) ($tpl->charge_id ?? 0);
            $tplCleanTitle = $normalizeTest((string) ($tpl->title ?? ''));
            $tplCleanName = $normalizeTest((string) ($tpl->template_name ?? ''));
            $tplKeywords = strtolower((string) ($tpl->keywords ?? ''));

            if ($tplChargeId > 0 && in_array($tplChargeId, $matchedChargeIds, true)) {
                $score = max($score, 100);
            }

            if ($primaryTarget !== '') {
                if ($tplCleanTitle === $primaryTarget || $tplCleanName === $primaryTarget) {
                    $score = max($score, 90);
                } elseif (str_contains($tplCleanTitle, $primaryTarget) || str_contains($tplCleanName, $primaryTarget) || str_contains($primaryTarget, $tplCleanTitle)) {
                    $score = max($score, 75);
                }
            }

            if (! empty($targetTokens)) {
                $tokenHits = 0;
                $searchCorpus = $tplCleanName . ' ' . $tplCleanTitle . ' ' . $tplKeywords;
                foreach ($targetTokens as $token) {
                    if (str_contains($searchCorpus, $token)) {
                        $tokenHits++;
                    }
                }
                if ($tokenHits === count($targetTokens)) {
                    $score = max($score, 60);
                } elseif ($tokenHits > 0) {
                    $score = max($score, 30 + ($tokenHits * 10));
                }
            }

            $tpl->match_score = $score;
            $tpl->is_related = $score >= 50;
        }

        usort($allTemplates, static function ($a, $b) {
            $scoreA = (int) ($a->match_score ?? 0);
            $scoreB = (int) ($b->match_score ?? 0);
            if ($scoreA !== $scoreB) {
                return $scoreB <=> $scoreA;
            }
            return strcasecmp((string) ($a->template_name ?? ''), (string) ($b->template_name ?? ''));
        });

        return $allTemplates;
    }

    public function getTemplateXray($templateId)
    {
        $templateId = (int) $templateId;
        if ($templateId <= 0) {
            return $this->response->setJSON([
                'Findings' => '',
                'Impression' => '',
            ]);
        }

        $row = $this->db->table('radiology_ultrasound_template')
            ->select('template_name, title, keywords, impression_cat, Findings, Impression')
            ->where('id', $templateId)
            ->get()
            ->getRow();

        return $this->response->setJSON([
            'template_name' => (string) ($row->template_name ?? ''),
            'title' => (string) ($row->title ?? ''),
            'keywords' => (string) ($row->keywords ?? ''),
            'impression_cat' => (string) ($row->impression_cat ?? ''),
            'Findings' => (string) ($row->Findings ?? ''),
            'Impression' => (string) ($row->Impression ?? ''),
        ]);
    }

    public function finalUpdateXray($labReqId)
    {
        $labReqId = (int) $labReqId;
        $htmlData = (string) ($this->request->getPost('HTMLData') ?? $this->request->getPost('report_data') ?? '');
        $impression = (string) ($this->request->getPost('report_data_Impression') ?? $this->request->getPost('report_data_impression') ?? '');
        $editReason = trim((string) ($this->request->getPost('edit_reason') ?? ''));

        if ($labReqId <= 0) {
            return $this->response->setJSON(['status' => 'error', 'message' => 'Invalid request id']);
        }

        try {
            $before = $this->db->table('lab_request')
                ->select('id, status, report_edit_req_no, Report_Data, report_data_Impression')
                ->where('id', $labReqId)
                ->get(1)
                ->getRowArray() ?? [];

            if ((int) ($before['status'] ?? 0) === 2 && $editReason === '') {
                return $this->response->setJSON([
                    'status' => 'error',
                    'message' => 'Edit reason is required for verified report changes (NABH audit).',
                ]);
            }

            $this->db->table('lab_request')
                ->where('id', $labReqId)
                ->update([
                    'Report_Data' => $htmlData,
                    'report_data_Impression' => $impression,
                ]);

            $fields = $this->db->getFieldNames('lab_request');
            if (in_array('report_edit_req_no', $fields, true) && (int) ($before['status'] ?? 0) === 2) {
                $nextEditNo = (int) ($before['report_edit_req_no'] ?? 0) + 1;
                $this->db->table('lab_request')
                    ->where('id', $labReqId)
                    ->update(['report_edit_req_no' => $nextEditNo]);
            }

            if ($this->db->tableExists('lab_log')) {
                $user = service('auth')->user();
                $userId = (int) ($user->id ?? 0);
                $userName = $user ? trim(($user->first_name ?? '') . ' ' . ($user->last_name ?? '')) : 'System';

                $beforeHash = md5((string) ($before['Report_Data'] ?? '') . '|' . (string) ($before['report_data_Impression'] ?? ''));
                $afterHash = md5($htmlData . '|' . $impression);
                $reasonLog = $editReason !== '' ? $editReason : 'NA';

                $this->db->table('lab_log')->insert([
                    'lab_repo_id' => $labReqId,
                    'log_by_id' => $userId,
                    'log_by' => $userName,
                    'log_type_id' => 0,
                    'log_type' => 'Report Edit',
                    'log_Faults_id' => 0,
                    'log_Faults' => 'Radiology',
                    'comments' => 'Editor save [reason:' . substr($reasonLog, 0, 350) . '] [before:' . substr($beforeHash, 0, 8) . ' after:' . substr($afterHash, 0, 8) . ']',
                ]);
            }

            $this->enqueueLabReportSync($labReqId, 'radiology.report.updated');

            return $this->response->setJSON(['status' => 'success', 'message' => 'Saved']);
        } catch (\Throwable $e) {
            return $this->response->setJSON(['status' => 'error', 'message' => $e->getMessage()]);
        }
    }

    public function confirmReportXray($labReqId)
    {
        return $this->confirmReport($labReqId);
    }

    public function finalUpdate($labReqId)
    {
        $labReqId = (int) $labReqId;
        // Accept both legacy and current POST keys for backward compatibility
        $htmlData = (string) ($this->request->getPost('HTMLData') ?? $this->request->getPost('report_data') ?? '');
        $impression = (string) ($this->request->getPost('report_data_Impression') ?? $this->request->getPost('report_data_impression') ?? '');
        $editReason = trim((string) ($this->request->getPost('edit_reason') ?? ''));

        if ($labReqId <= 0) {
            return $this->response->setJSON(['status' => 'error', 'message' => 'Invalid request id']);
        }

        try {
            $before = $this->db->table('lab_request')
                ->select('id, status, report_edit_req_no, Report_Data, report_data_Impression')
                ->where('id', $labReqId)
                ->get(1)
                ->getRowArray() ?? [];

            // NABH audit requirement: edit reason required for verified reports (status = 2)
            if ((int) ($before['status'] ?? 0) === 2 && $editReason === '') {
                return $this->response->setJSON([
                    'status' => 'error',
                    'message' => 'Edit reason is required for verified report changes (NABH audit).',
                ]);
            }

            $this->db->table('lab_request')
                ->where('id', $labReqId)
                ->update([
                    'Report_Data' => $htmlData,
                    'report_data_Impression' => $impression,
                ]);

            // Track edit version for verified reports
            $fields = $this->db->getFieldNames('lab_request');
            if (in_array('report_edit_req_no', $fields, true) && (int) ($before['status'] ?? 0) === 2) {
                $nextEditNo = (int) ($before['report_edit_req_no'] ?? 0) + 1;
                $this->db->table('lab_request')
                    ->where('id', $labReqId)
                    ->update(['report_edit_req_no' => $nextEditNo]);
            }

            // NABH compliance: log all changes to verified reports
            if ($this->db->tableExists('lab_log')) {
                $user = service('auth')->user();
                $userId = (int) ($user->id ?? 0);
                $userName = $user ? trim(($user->first_name ?? '') . ' ' . ($user->last_name ?? '')) : 'System';

                $beforeHash = md5((string) ($before['Report_Data'] ?? '') . '|' . (string) ($before['report_data_Impression'] ?? ''));
                $afterHash = md5($htmlData . '|' . $impression);
                $reasonLog = $editReason !== '' ? $editReason : 'NA';

                $this->db->table('lab_log')->insert([
                    'lab_repo_id' => $labReqId,
                    'log_by_id' => $userId,
                    'log_by' => $userName,
                    'log_type_id' => 0,
                    'log_type' => 'Report Edit',
                    'log_Faults_id' => 0,
                    'log_Faults' => 'Pathology',
                    'comments' => 'Editor save [reason:' . substr($reasonLog, 0, 350) . '] [before:' . substr($beforeHash, 0, 8) . ' after:' . substr($afterHash, 0, 8) . ']',
                ]);
            }

            $this->enqueueLabReportSync($labReqId, 'lab.report.updated');

            return $this->response->setJSON(['status' => 'success', 'message' => 'Saved']);
        } catch (\Throwable $e) {
            return $this->response->setJSON(['status' => 'error', 'message' => $e->getMessage()]);
        }
    }

    public function confirmReport($labReqId)
    {
        $labReqId = (int) $labReqId;
        if ($labReqId <= 0) {
            return $this->response->setJSON(['status' => 'error', 'message' => 'Invalid request id']);
        }

        try {
            $user = service('auth')->user();
            $userName = $user ? trim(($user->first_name ?? '') . ' ' . ($user->last_name ?? '')) : 'System';

            $this->db->table('lab_request')
                ->where('id', $labReqId)
                ->update([
                    'confirm_by' => $userName,
                    'status' => 2,
                ]);

            $this->enqueueLabReportSync($labReqId, 'lab.report.confirmed');

            // Auto-lock any active record-scoped report re-edit grant once report is re-confirmed
            try {
                $actorId = function_exists('auth') && auth()->loggedIn() ? (int) (auth()->user()->id ?? 0) : null;
                (new \App\Libraries\BridgeNotifyService())->closeRecordGrants('lab_request', (string) $labReqId, 'finalized', null, $actorId);
            } catch (\Throwable $e) {
            }

            // Phase 2: Notify referring/ordering doctor when diagnostic report is verified
            try {
                $labRow = $this->db->table('lab_request')
                    ->select('id, patient_name, report_name, charge_id, ipd_id')
                    ->where('id', $labReqId)
                    ->get(1)
                    ->getRowArray();

                $docId = 0;
                $chargeId = (int) ($labRow['charge_id'] ?? 0);
                if ($chargeId > 0 && $this->db->tableExists('invoice_master')) {
                    $invRow = $this->db->table('invoice_master')->select('refer_by_id')->where('id', $chargeId)->get(1)->getRowArray();
                    $docId = (int) ($invRow['refer_by_id'] ?? 0);
                }
                if ($docId > 0) {
                    (new \App\Libraries\BridgeNotifyService())->sendRuleDoctorAlert(
                        'NOTIFY_RULE_DIAGNOSIS_CRITICAL',
                        $docId,
                        'Diagnostic Report Verified',
                        sprintf(
                            '%s report for %s has been verified by %s.',
                            (string) ($labRow['report_name'] ?? 'Lab'),
                            (string) ($labRow['patient_name'] ?? 'Patient'),
                            $userName !== '' ? $userName : 'Pathologist'
                        ),
                        ['module' => 'diagnosis', 'event' => 'lab_report_confirmed', 'lab_req_id' => $labReqId],
                        'normal'
                    );
                }
            } catch (\Throwable $e) {
            }

            return $this->response->setJSON(['status' => 'success', 'message' => 'Verified and Ready for Print']);
        } catch (\Throwable $e) {
            return $this->response->setJSON(['status' => 'error', 'message' => $e->getMessage()]);
        }
    }

    public function printSingleReport($labReqId)
    {
        $labReqId = (int) $labReqId;
        $templateId = (int) ($this->request->getGet('template_id') ?? 0);

        set_time_limit(300);

        if ($labReqId <= 0) {
            return '<h3>Invalid request id</h3>';
        }

        // Record-scoped Mobile Approval Gate for archived/old report reprint (when MOBILE_APPROVAL_OLD_REPORT_DAYS > 0)
        if (function_exists('auth') && auth()->loggedIn()) {
            $notifySvc = new \App\Libraries\BridgeNotifyService();
            $oldDays = (int) $notifySvc->getNumericSetting('MOBILE_APPROVAL_OLD_REPORT_DAYS', 0.0);
            if ($oldDays > 0 && $notifySvc->isRuleEnabled('NOTIFY_RULE_OLD_REPORT_PRINT', true) && $notifySvc->isConfigured()) {
                $lr = $this->db->table('lab_request')->select('id, patient_id, patient_name, report_name, Request_Date')->where('id', $labReqId)->get(1)->getRowArray();
                $reqTs = ! empty($lr['Request_Date']) ? strtotime((string) $lr['Request_Date']) : false;
                if ($reqTs !== false && $reqTs < strtotime('-' . $oldDays . ' days')) {
                    $currentUser = auth()->user();
                    $currentUid = (int) ($currentUser->id ?? 0);
                    $isSuper = method_exists($currentUser, 'inGroup') && $currentUser->inGroup('superadmin');
                    if (! $isSuper && ! $notifySvc->hasActiveRecordGrant($currentUid, 'lab_request', (string) $labReqId, 'old_report_print')) {
                        $eligibleApprover = $notifySvc->resolveApproverForUser($currentUid, 'diagnosis', 'diagnosis.report.verify,diagnosis.edit,diagnosis.access');
                        return view('partials/record_approval_gate', [
                            'gate_title'          => 'Archived Report Locked — Approval Required to Print',
                            'gate_summary'        => sprintf('Reprint archived %s report (#%d, dated %s) for %s', (string) ($lr['report_name'] ?? 'Diagnostic'), $labReqId, date('d-M-Y', $reqTs), (string) ($lr['patient_name'] ?? 'Patient')),
                            'eligible_approver'   => $eligibleApprover,
                            'patient_label'       => (string) ($lr['patient_name'] ?? ('Patient #' . (int) ($lr['patient_id'] ?? 0))),
                            'record_label'        => 'Lab Request #' . $labReqId,
                            'action_type'         => 'old_report_print',
                            'module_scope'        => 'diagnosis',
                            'entity_type'         => 'lab_request',
                            'entity_id'           => (string) $labReqId,
                            'patient_id'          => (int) ($lr['patient_id'] ?? 0),
                            'reference_id'        => 'LAB-PRINT-' . $labReqId,
                            'required_permission' => 'diagnosis.report.verify,diagnosis.edit,diagnosis.access',
                            'reload_url'          => current_url() . ($templateId > 0 ? ('?template_id=' . $templateId) : ''),
                        ]);
                    }
                }
            }
        }

        // Auto-link/push diagnostic report to ABDM if patient has ABHA (fail-safe)
        try {
            \App\Controllers\AbdmGateway::autoPushRecord('diagnostic_report', $labReqId);
        } catch (\Throwable $e) {
            log_message('warning', 'ABDM Diagnostic report print auto-link failed: ' . $e->getMessage());
        }

        $pdfBytes = $this->generateSingleReportPdfBytes($labReqId, $templateId);
        if ($pdfBytes === null) {
            return '<h3>Report not found</h3>';
        }

        // NABH IMS.4a — Log diagnostic report print access
        try {
            $reqMeta = $this->db->table('lab_request lr')
                ->select('lr.patient_id, p.p_code')
                ->join('patient_master p', 'p.id = lr.patient_id', 'left')
                ->where('lr.id', $labReqId)
                ->get(1)
                ->getRowArray();
            \App\Libraries\ClinicalAuditTrail::logRecordAccess(
                'diagnosis_report',
                isset($reqMeta['patient_id']) ? (int) $reqMeta['patient_id'] : null,
                (string) ($reqMeta['p_code'] ?? ''),
                (string) $labReqId,
                'print'
            );
        } catch (\Throwable $e) {
        }

        $fileName = 'Report_' . $labReqId . '.pdf';

        return $this->response
            ->setHeader('Content-Type', 'application/pdf')
            ->setHeader('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0')
            ->setHeader('Pragma', 'no-cache')
            ->setHeader('Expires', '0')
            ->setHeader('Content-Disposition', 'inline; filename="' . $fileName . '"')
            ->setBody($pdfBytes);
    }

    /**
     * Generate single diagnosis/radiology report PDF binary bytes.
     *
     * @param int  $labReqId     lab_request ID
     * @param int  $templateId   specific template ID (or 0 for automatic/default)
     * @param bool $preferPlain  when true and templateId is 0, prefer Plain Paper template if available
     * @return string|null       binary PDF data or null if not found/error
     */
    public function generateSingleReportPdfBytes(int $labReqId, int $templateId = 0, bool $preferPlain = false): ?string
    {
        $labReqId = (int) $labReqId;
        if ($labReqId <= 0) {
            return null;
        }

        set_time_limit(300);

        $sql = "SELECT l.*, m.invoice_code, m.attach_id,
                    p.p_fname, p.p_rname, p.p_relative, p.p_code, p.gender, p.dob, p.age, p.age_in, p.age_in_month, p.estimate_dob,
                    p.mphone1, p.mphone2, p.add1, p.add2, p.city, p.district, p.state,
                    r.Title as repo_title, g.RepoGrp
                FROM lab_request l
                LEFT JOIN invoice_master m ON m.id = l.charge_id
                LEFT JOIN patient_master p ON p.id = m.attach_id
                LEFT JOIN lab_repo r ON r.mstRepoKey = l.lab_repo_id
                LEFT JOIN lab_rgroups g ON g.mstRGrpKey = r.GrpKey
                WHERE l.id = ?";

        $row = $this->db->query($sql, [$labReqId])->getRow();

        if (! $row) {
            return null;
        }

        $reportData = trim((string) ($row->Report_Data ?? ''));
        $impression = trim((string) ($row->report_data_Impression ?? ''));

        $reportHtml = '';
        if ($reportData !== '') {
            $reportHtml .= $reportData;
        }

        if ($impression !== '') {
            $reportHtml .= '<div style="margin-top:10px;"><b>Impression :</b><br/>' . nl2br($impression) . '</div>';
        }

        if ($reportHtml === '') {
            $reportHtml = $this->resolveFallbackReportHtml((int) ($row->lab_repo_id ?? 0), (int) ($row->charge_item_id ?? 0), (int) ($row->lab_type ?? 0));
        }

        if ($reportHtml === '') {
            $reportHtml = '<p>No report data available for this request. Please use Edit and save report content.</p>';
        }

        $genderValue = (int) ($row->gender ?? 0);
        $genderText = $genderValue === 1 ? 'Male' : ($genderValue === 2 ? 'Female' : '-');

        $ageText = '-';
        if (function_exists('get_age_1')) {
            $ageText = (string) get_age_1(
                $row->dob ?? null,
                $row->age ?? '',
                $row->age_in_month ?? '',
                $row->estimate_dob ?? ''
            );
        } elseif (! empty($row->age)) {
            $ageText = (string) $row->age;
        }

        $labType = (int) ($row->lab_type ?? 0);
        if ($templateId <= 0 && $preferPlain && $labType > 0 && $this->db->tableExists('diagnosis_print_templates')) {
            $plainRow = $this->db->table('diagnosis_print_templates')
                ->select('id')
                ->where('modality', $labType)
                ->where('status', 1)
                ->like('template_name', 'plain')
                ->orderBy('is_default', 'DESC')
                ->orderBy('id', 'ASC')
                ->get(1)
                ->getRowArray();
            if (! empty($plainRow['id'])) {
                $templateId = (int) $plainRow['id'];
            }
        }

        $printSetting = $this->getDiagnosisTemplateSetting($labType, $templateId);
        $isPlainPaper = stripos((string) ($printSetting['template_name'] ?? ''), 'plain') !== false;

        // Compute display values here so they are available for token substitution.
        $patientName   = trim((string) ($row->p_fname ?? ''));
        $relativeName  = trim((string) ($row->p_relative ?? ''));
        $relativeText  = trim((string) ($row->p_rname ?? ''));
        $repoTitle     = trim((string) ($row->report_name ?? $row->repo_title ?? $row->RepoGrp ?? 'Report'));
        $headRow       = $this->db->table('diagnosis_head_name')
            ->where('d_type', $labType)
            ->get(1)
            ->getRow();

        $doctorTokenData = $this->resolveMappedReportDoctorTokenData($labType, $headRow);

        $patientAddress = trim(($row->add1 ?? '') . ' ' . ($row->add2 ?? '') . ' ' . ($row->city ?? ''));
        $patientPhone   = trim((string) ($row->mphone1 ?? $row->mphone2 ?? ''));
        $signatureUrl   = (string) ($printSetting['signature_image'] ?? '');
        if ($signatureUrl === '') {
            $signatureUrl = (string) ($doctorTokenData['signature_image'] ?? '');
        }

        $tokens = $this->buildPdfTokens([
            'invoice_code'   => $row->invoice_code ?? '',
            'patient_name'   => $patientName,
            'relative_type'  => $relativeName,
            'relative_name'  => $relativeText,
            'age'            => $ageText,
            'gender'         => $genderText,
            'uhid'           => $row->p_code ?? '',
            'phone_no'       => $patientPhone,
            'patient_address'=> $patientAddress,
            'collected_time' => $row->collected_time ?? '',
            'reported_time'  => $row->reported_time ?? '',
            'report_title'   => $repoTitle,
            'doctor_name'    => $doctorTokenData['doctor_name'] ?? '',
            'doctor_education' => $doctorTokenData['doctor_education'] ?? '',
            'technician_name' => $doctorTokenData['technician_name'] ?? '',
            'signature_image_url' => $signatureUrl,
        ]);

        // Render the optional patient info template (tokens resolved).
        $rawPatientInfoHtml = trim((string) ($printSetting['patient_info_html'] ?? ''));
        if ($rawPatientInfoHtml !== '') {
            $patientInfoHtml = $this->applyPdfTokens($rawPatientInfoHtml, $tokens);
        } elseif (($printSetting['id'] ?? 0) <= 0) {
            $patientInfoHtml = $this->buildDefaultPatientInfoHtml([
                'invoice_code'   => $row->invoice_code ?? '',
                'patient_name'   => $patientName,
                'relative_name'  => $relativeName,
                'relative_text'  => $relativeText,
                'age_text'       => $ageText,
                'gender_text'    => $genderText,
                'uhid'           => $row->p_code ?? '',
                'collected_time' => $row->collected_time ?? '',
                'reported_time'  => $row->reported_time ?? '',
            ]);
        } else {
            $patientInfoHtml = '';
        }

        $reportHtml = trim((string) ($printSetting['content_prefix_html'] ?? '')) . $reportHtml . trim((string) ($printSetting['content_suffix_html'] ?? ''));

        $pdfHtml = view('diagnosis/pdf_single_report', [
            'report'         => $row,
            'reportHtml'     => $reportHtml,
            'isPlainPaper'   => $isPlainPaper,
            'ageText'        => $ageText,
            'genderText'     => $genderText,
            'printSetting'   => $printSetting,
            'patientName'    => $patientName,
            'relativeName'   => $relativeName,
            'relativeText'   => $relativeText,
            'repoTitle'      => $repoTitle,
            'patientInfoHtml' => $patientInfoHtml,
        ]);

        $rawHeaderHtml = trim((string) ($printSetting['header_html'] ?? ''));
        $rawFirstPageHeaderHtml = trim((string) ($printSetting['first_page_header_html'] ?? ''));
        $rawFooterHtml = trim((string) ($printSetting['footer_html'] ?? ''));
        $rawLastPageFooterHtml = trim((string) ($printSetting['last_page_footer_html'] ?? ''));

        $autoHeaderHtml = $this->buildAutoMpdfHeaderBlock(
            $rawHeaderHtml,
            $rawFirstPageHeaderHtml,
            'diag_auto_header_single'
        );
        $autoFooterHtml = $this->buildAutoMpdfFooterBlock(
            $rawFooterHtml,
            $rawLastPageFooterHtml,
            'diag_auto_footer_single'
        );

        $prefixHtml = $this->applyPdfTokens(trim((string) ($printSetting['mpdf_prefix_html'] ?? ''))
            . $autoHeaderHtml
            . $autoFooterHtml, $tokens);
        $suffixHtml = $this->applyPdfTokens(trim((string) ($printSetting['mpdf_suffix_html'] ?? '')), $tokens);
        $pdfHtml = $this->applyPdfTokens($pdfHtml, $tokens);
        if (function_exists('mpdf_normalize_font_weight_css')) {
            $pdfHtml = mpdf_normalize_font_weight_css($pdfHtml);
            $prefixHtml = mpdf_normalize_font_weight_css($prefixHtml);
            $suffixHtml = mpdf_normalize_font_weight_css($suffixHtml);
        }

        $marginTop = $this->cmToMm($printSetting['page_margin_top_cm'] ?? 1.2, 1.2);
        $marginBottom = $this->cmToMm($printSetting['page_margin_bottom_cm'] ?? 1.2, 1.2);
        $marginLeft = $this->cmToMm($printSetting['page_margin_left_cm'] ?? 1.0, 1.0);
        $marginRight = $this->cmToMm($printSetting['page_margin_right_cm'] ?? 1.0, 1.0);
        $marginHeader = $this->cmToMm($printSetting['margin_header_cm'] ?? 0.5, 0.5);
        $marginFooter = $this->cmToMm($printSetting['margin_footer_cm'] ?? 1.5, 1.5);

        $mpdfTempDir = WRITEPATH . 'cache' . DIRECTORY_SEPARATOR . 'mpdf';
        if (! is_dir($mpdfTempDir)) {
            @mkdir($mpdfTempDir, 0755, true);
        }

        $mpdf = new Mpdf([
            'format'                => (string) ($printSetting['page_size'] ?? 'A4'),
            'margin_top'            => $marginTop,
            'margin_bottom'         => $marginBottom,
            'margin_left'           => $marginLeft,
            'margin_right'          => $marginRight,
            'margin_header'         => $marginHeader,
            'margin_footer'         => $marginFooter,
            'tempDir'               => $mpdfTempDir,
            'autoScriptToLang'      => false,
            'autoLanguageDetection' => false,
            'autoArabic'            => false,
            'autoVietnamese'        => false,
        ]);

        // For plain HTML (without explicit mPDF tags), set header/footer via API.
        $headerHasTags = preg_match('/<\s*(htmlpageheader|sethtmlpageheader)\b/i', $rawHeaderHtml . $rawFirstPageHeaderHtml) === 1;
        $footerHasTags = preg_match('/<\s*(htmlpagefooter|sethtmlpagefooter)\b/i', $rawFooterHtml . $rawLastPageFooterHtml) === 1;

        if (! $headerHasTags) {
            $plainHeader = $this->applyPdfTokens($rawHeaderHtml . $rawFirstPageHeaderHtml, $tokens);
            if (function_exists('mpdf_normalize_font_weight_css')) {
                $plainHeader = mpdf_normalize_font_weight_css($plainHeader);
            }
            if ($plainHeader !== '') {
                $mpdf->SetHTMLHeader($plainHeader, 'O');
                $mpdf->SetHTMLHeader($plainHeader, 'E');
            }
        }

        if (! $footerHasTags) {
            $plainFooter = $this->applyPdfTokens($rawFooterHtml, $tokens);
            if ($plainFooter === '') {
                $plainFooter = $this->applyPdfTokens($rawLastPageFooterHtml, $tokens);
            }
            if (function_exists('mpdf_normalize_font_weight_css')) {
                $plainFooter = mpdf_normalize_font_weight_css($plainFooter);
            }

            if ($plainFooter !== '') {
                $mpdf->SetHTMLFooter($plainFooter, 'O');
                $mpdf->SetHTMLFooter($plainFooter, 'E');
            }
        }

        $backgroundImage = trim((string) ($printSetting['page_background_image'] ?? ''));
        if ($backgroundImage !== '') {
            $absolutePath = FCPATH . ltrim(str_replace('\\', '/', $backgroundImage), '/');
            if (is_file($absolutePath)) {
                $mpdf->SetWatermarkImage($absolutePath, 1, [210, 297], 'F');
                $mpdf->showWatermarkImage = true;
            }
        }

        $watermarkType = (string) ($printSetting['watermark_type'] ?? 'none');
        $watermarkAlpha = (float) ($printSetting['watermark_alpha'] ?? 0.12);
        if ($watermarkType === 'text') {
            $text = trim((string) ($printSetting['watermark_text'] ?? ''));
            if ($text !== '') {
                $mpdf->SetWatermarkText($text, $watermarkAlpha);
                $mpdf->showWatermarkText = true;
            }
        } elseif ($watermarkType === 'image') {
            $wmImage = trim((string) ($printSetting['watermark_image'] ?? ''));
            if ($wmImage !== '') {
                $absolutePath = FCPATH . ltrim(str_replace('\\', '/', $wmImage), '/');
                if (is_file($absolutePath)) {
                    $mpdf->SetWatermarkImage($absolutePath, $watermarkAlpha);
                    $mpdf->showWatermarkImage = true;
                }
            }
        }

        if ($prefixHtml !== '') {
            $mpdf->WriteHTML($prefixHtml, HTMLParserMode::HTML_HEADER_BUFFER);
        }

        $mpdf->WriteHTML($pdfHtml);

        if ($suffixHtml !== '') {
            $mpdf->WriteHTML($suffixHtml, HTMLParserMode::HTML_HEADER_BUFFER, false, false);
        }

        $invoiceCode = preg_replace('/[^A-Za-z0-9\-_]/', '_', (string) ($row->invoice_code ?? 'invoice'));
        $fileName = 'Report_' . $invoiceCode . '_' . $labReqId . '.pdf';

        return $mpdf->Output($fileName, 'S');
    }

    private function getDiagnosisPrintTemplates(int $labType): array
    {
        if ($labType <= 0 || ! $this->db->tableExists('diagnosis_print_templates')) {
            return [];
        }

        return $this->db->table('diagnosis_print_templates')
            ->select('id, template_name, is_default')
            ->where('modality', $labType)
            ->where('status', 1)
            ->orderBy('is_default', 'DESC')
            ->orderBy('template_name', 'ASC')
            ->get()
            ->getResultArray();
    }

    private function getDiagnosisTemplateSetting(int $labType, int $templateId = 0): array
    {
        $legacy = $this->getDiagnosisPrintSetting($labType);

        $defaults = array_merge($legacy, [
            'page_size' => 'A4',
            'page_margin_top_cm' => 6.1,
            'id' => 0,
            'template_name' => '',
            'page_margin_bottom_cm' => 2.5,
            'page_margin_left_cm' => 0.7,
            'page_margin_right_cm' => 0.7,
            'margin_header_cm' => 0.5,
            'margin_footer_cm' => 1.5,
            'page_background_image' => '',
            'watermark_type' => 'none',
            'watermark_text' => '',
            'watermark_image' => '',
            'signature_image' => '',
            'watermark_alpha' => 0.12,
            'header_html' => '',
            'first_page_header_html' => '',
            'content_prefix_html' => '',
            'content_suffix_html' => '',
            'footer_html' => '',
            'last_page_footer_html' => '',
        ]);

        if ($labType <= 0 || ! $this->db->tableExists('diagnosis_print_templates')) {
            return $defaults;
        }

        $row = null;

        // When template_id is explicitly requested, honor it first.
        // Some legacy flows may save/select template IDs across modality switches.
        if ($templateId > 0) {
            $row = $this->db->table('diagnosis_print_templates')
                ->where('modality', $labType)
                ->where('status', 1)
                ->where('id', $templateId)
                ->get(1)
                ->getRowArray();

            if (! is_array($row)) {
                $row = $this->db->table('diagnosis_print_templates')
                    ->where('status', 1)
                    ->where('id', $templateId)
                    ->get(1)
                    ->getRowArray();
            }
        }

        if (! is_array($row)) {
            $row = $this->db->table('diagnosis_print_templates')
                ->where('modality', $labType)
                ->where('status', 1)
                ->orderBy('is_default', 'DESC')
                ->orderBy('id', 'ASC')
                ->get(1)
                ->getRowArray();
        }

        if (! is_array($row)) {
            return $defaults;
        }

        foreach ($defaults as $key => $value) {
            if (array_key_exists($key, $row) && $row[$key] !== null && $row[$key] !== '') {
                if (is_float($value)) {
                    $defaults[$key] = (float) $row[$key];
                } else {
                    $defaults[$key] = (string) $row[$key];
                }
            }
        }

        $pageSize = strtoupper(trim((string) ($defaults['page_size'] ?? 'A4')));

        $defaults['id'] = (int) ($row['id'] ?? 0);
        $defaults['template_name'] = (string) ($row['template_name'] ?? '');
        if (! in_array($pageSize, ['A4', 'A4-L', 'LETTER', 'LEGAL'], true)) {
            $pageSize = 'A4';
        }
        $defaults['page_size'] = $pageSize;

        return $defaults;
    }

    private function getDiagnosisPrintSetting(int $labType): array
    {
        $defaults = [
            'letter_margin_top' => 12.0,
            'letter_margin_left' => 10.0,
            'letter_margin_right' => 10.0,
            'letter_margin_bottom' => 12.0,
            'plain_header_html' => '',
            'plain_background_image' => '',
            'mpdf_prefix_html' => '',
            'mpdf_suffix_html' => '',
            'patient_info_html' => '',
        ];

        if ($labType <= 0 || ! $this->db->tableExists('diagnosis_head_name')) {
            return $defaults;
        }

        $fields = $this->db->getFieldNames('diagnosis_head_name');
        $select = ['d_type'];
        foreach (array_keys($defaults) as $field) {
            if (in_array($field, $fields, true)) {
                $select[] = $field;
            }
        }

        $row = $this->db->table('diagnosis_head_name')
            ->select(implode(',', $select))
            ->where('d_type', $labType)
            ->get(1)
            ->getRowArray();

        if (! is_array($row)) {
            return $defaults;
        }

        foreach ($defaults as $key => $defaultValue) {
            if (array_key_exists($key, $row) && $row[$key] !== null && $row[$key] !== '') {
                $defaults[$key] = is_float($defaultValue) ? (float) $row[$key] : (string) $row[$key];
            }
        }

        return $defaults;
    }

    /**
     * Resolve report doctor token values using ABDM mapping first, with legacy fallback.
     *
     * @param object|array<string,mixed>|null $legacyHeadRow
     * @return array<string,string>
     */
    private function resolveMappedReportDoctorTokenData(int $labType, $legacyHeadRow = null): array
    {
        $legacyDoctorName = '';
        $legacyDoctorEducation = '';
        $legacyTechnicianName = '';

        if (is_object($legacyHeadRow)) {
            $legacyDoctorName = trim((string) ($legacyHeadRow->doc_name ?? ''));
            $legacyDoctorEducation = trim((string) ($legacyHeadRow->doc_edu ?? ''));
            $legacyTechnicianName = trim((string) ($legacyHeadRow->tech_name ?? ''));
        } elseif (is_array($legacyHeadRow)) {
            $legacyDoctorName = trim((string) ($legacyHeadRow['doc_name'] ?? ''));
            $legacyDoctorEducation = trim((string) ($legacyHeadRow['doc_edu'] ?? ''));
            $legacyTechnicianName = trim((string) ($legacyHeadRow['tech_name'] ?? ''));
        }

        $out = [
            'doctor_name' => $legacyDoctorName,
            'doctor_education' => $legacyDoctorEducation,
            'technician_name' => $legacyTechnicianName,
            'signature_image' => '',
        ];

        $mappedDoctorId = $this->resolveMappedDoctorIdForLabType($labType);
        if ($mappedDoctorId <= 0) {
            return $out;
        }

        $mappedDoctor = $this->loadMappedDoctorById($mappedDoctorId);
        if (! is_array($mappedDoctor)) {
            return $out;
        }

        $mappedName = trim((string) ($mappedDoctor['name'] ?? ''));
        $mappedEducation = trim((string) ($mappedDoctor['education'] ?? ''));
        $mappedSign = trim((string) ($mappedDoctor['signature_image'] ?? ''));

        if ($mappedName !== '') {
            $out['doctor_name'] = $mappedName;
        }
        if ($mappedEducation !== '') {
            $out['doctor_education'] = $mappedEducation;
        }
        if ($mappedSign !== '') {
            $out['signature_image'] = $mappedSign;
        }

        return $out;
    }

    private function resolveMappedDoctorIdForLabType(int $labType): int
    {
        $keys = [];

        switch ($labType) {
            case 5:
                $keys = ['ABDM_DOC_PATHOLOGY'];
                break;
            case 3:
                $keys = ['ABDM_DOC_XRAY', 'ABDM_DOC_RADIOLOGY'];
                break;
            case 4:
                $keys = ['ABDM_DOC_CTSCAN', 'ABDM_DOC_RADIOLOGY'];
                break;
            case 1:
                $keys = ['ABDM_DOC_ULTRASOUND', 'ABDM_DOC_RADIOLOGY'];
                break;
            case 2:
                $keys = ['ABDM_DOC_MRI', 'ABDM_DOC_RADIOLOGY'];
                break;
            case 6:
                $keys = ['ABDM_DOC_RADIOLOGY'];
                break;
            default:
                $keys = ['ABDM_DOC_PATHOLOGY', 'ABDM_DOC_RADIOLOGY'];
                break;
        }

        foreach ($keys as $key) {
            $id = (int) $this->readSetting($key);
            if ($id > 0) {
                return $id;
            }
        }

        return 0;
    }

    /**
     * @return array<string,string>|null
     */
    private function loadMappedDoctorById(int $doctorId): ?array
    {
        if ($doctorId <= 0 || ! $this->db->tableExists('doctor_master')) {
            return null;
        }

        $fields = $this->db->getFieldNames('doctor_master') ?? [];
        $select = ['id'];
        foreach (['p_title', 'p_fname', 'p_lname', 'doc_sign', 'sign_image', 'signature', 'education', 'qualification', 'degree', 'speciality', 'specialty', 'designation'] as $field) {
            if (in_array($field, $fields, true)) {
                $select[] = $field;
            }
        }

        $row = $this->db->table('doctor_master')
            ->select(implode(',', array_unique($select)))
            ->where('id', $doctorId)
            ->get(1)
            ->getRowArray() ?? [];

        if (empty($row)) {
            return null;
        }

        $title = trim((string) ($row['p_title'] ?? ''));
        $first = trim((string) ($row['p_fname'] ?? ''));
        $last = trim((string) ($row['p_lname'] ?? ''));

        $name = trim($title . ' ' . $first . ' ' . $last);
        if ($name === '') {
            $name = trim($first . ' ' . $last);
        }

        $education = '';
        foreach (['education', 'qualification', 'degree', 'speciality', 'specialty', 'designation'] as $field) {
            $value = trim((string) ($row[$field] ?? ''));
            if ($value !== '') {
                $education = $value;
                break;
            }
        }

        $docSign = '';
        foreach (['doc_sign', 'sign_image', 'signature'] as $signCol) {
            $val = trim((string) ($row[$signCol] ?? ''));
            if ($val !== '') {
                $docSign = $val;
                break;
            }
        }

        return [
            'name' => $name,
            'education' => $education,
            'signature_image' => $docSign,
        ];
    }

    private function buildImageDataUriFromPath(string $absolutePath): string
    {
        $absolutePath = trim($absolutePath);
        if ($absolutePath === '' || ! is_file($absolutePath) || ! is_readable($absolutePath)) {
            return '';
        }

        $bytes = @file_get_contents($absolutePath);
        if ($bytes === false || $bytes === '') {
            return '';
        }

        $mime = 'image/png';
        if (function_exists('mime_content_type')) {
            $detected = @mime_content_type($absolutePath);
            if (is_string($detected) && str_starts_with($detected, 'image/')) {
                $mime = $detected;
            }
        }

        return 'data:' . $mime . ';base64,' . base64_encode($bytes);
    }

    /**
     * Build an associative array of {{token}} => value pairs for PDF template substitution.
     * All string values are HTML-escaped so they are safe to embed inside HTML attributes and text.
     */
    protected function buildPdfTokens(array $data): array
    {
        $e = static function (string $v): string {
            return htmlspecialchars($v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        };

        $hospitalName     = (string) (defined('H_Name') ? constant('H_Name') : (function_exists('hospital_setting_value') ? hospital_setting_value('H_Name', 'Hospital') : 'Hospital'));
        $hospitalAddress1 = (string) (defined('H_address_1') ? constant('H_address_1') : (function_exists('hospital_setting_value') ? hospital_setting_value('H_address_1', '') : ''));
        $hospitalAddress2 = (string) (defined('H_address_2') ? constant('H_address_2') : (function_exists('hospital_setting_value') ? hospital_setting_value('H_address_2', '') : ''));
        $hospitalPhone    = (string) (defined('H_phone_No') ? constant('H_phone_No') : (function_exists('hospital_setting_value') ? hospital_setting_value('H_phone_No', '') : ''));
        $hospitalEmail    = (string) (defined('H_Email') ? constant('H_Email') : (function_exists('hospital_setting_value') ? hospital_setting_value('H_Email', '') : ''));
        $hospitalLogoName = trim((string) (defined('H_logo') ? constant('H_logo') : (function_exists('hospital_setting_value') ? hospital_setting_value('H_logo', '') : '')));
        $hospitalNabh     = trim((string) (defined('H_NABH') ? constant('H_NABH') : (function_exists('hospital_setting_value') ? hospital_setting_value('H_NABH', '') : '')));
        $hospitalNameHindi= (string) (defined('H_Name_Hindi') ? constant('H_Name_Hindi') : (function_exists('hospital_setting_value') ? hospital_setting_value('H_Name_Hindi', '') : ''));
        $hospitalGst      = (string) (defined('H_Med_GST') ? constant('H_Med_GST') : (function_exists('hospital_setting_value') ? hospital_setting_value('H_Med_GST', '') : ''));

        $fullHospitalAddress = trim($hospitalAddress1 . ($hospitalAddress2 !== '' ? (', ' . $hospitalAddress2) : ''));

        $hospitalLogoAbs = $this->resolvePdfAssetPath([
            $hospitalLogoName !== '' ? 'assets/images/' . ltrim($hospitalLogoName, '/\\') : '',
            $hospitalLogoName !== '' ? $hospitalLogoName : '',
            'assets/images/hospital_logo_20260723_161110_75d8b3e0.png',
            'assets/img/logo.png',
            'assets/images/no_image.svg',
        ]);
        $logoDataUri = $this->buildImageDataUriFromPath($hospitalLogoAbs);
        $logoSrc = $logoDataUri !== '' ? $logoDataUri : $hospitalLogoAbs;
        $logoHtml = $logoSrc !== '' ? '<img style="width: 100px; vertical-align: top;" src="' . $logoSrc . '" />' : '';

        $signatureImageAbs = $this->resolvePdfAssetPath([
            (string) ($data['signature_image_url'] ?? ''),
            'assets/images/drPreetiSingh.jpg',
        ]);
        $signDataUri = $this->buildImageDataUriFromPath($signatureImageAbs);
        $signSrc = $signDataUri !== '' ? $signDataUri : $signatureImageAbs;
        $signHtml = $signSrc !== '' ? '<img style="height: 40px; vertical-align: middle;" src="' . $signSrc . '" />' : '';

        $patientName  = (string) ($data['patient_name'] ?? '');
        $relativeType = (string) ($data['relative_type'] ?? '');
        $relativeName = (string) ($data['relative_name'] ?? '');
        $relativeCombined = trim($relativeType . ' ' . $relativeName);
        $age          = (string) ($data['age'] ?? '-');
        $gender       = (string) ($data['gender'] ?? '-');
        $ageSex       = (string) ($data['age_sex'] ?? ($age . ' / ' . $gender));
        $uhid         = (string) ($data['uhid'] ?? '');
        $invoiceCode  = (string) ($data['invoice_code'] ?? '');
        $phoneNo      = (string) ($data['phone_no'] ?? '');
        $patientAddr  = (string) ($data['patient_address'] ?? '');
        $reportTitle  = (string) ($data['report_title'] ?? '');
        $collectedTime= (string) ($data['collected_time'] ?? '');
        $reportedTime = (string) ($data['reported_time'] ?? '');
        $doctorName   = (string) ($data['doctor_name'] ?? '');
        $doctorEducation = (string) ($data['doctor_education'] ?? '');
        $technicianName  = (string) ($data['technician_name'] ?? '');

        $nowDate        = date('d-m-Y');
        $nowDateTime    = date('d-m-Y h:i A');
        $nowDateTimeSec = date('d-m-Y h:i:s A');

        return [
            // Long prefixes first to avoid partial replacement of nested placeholders
            'assets/images/{{H_logo}}' => $logoSrc,
            'assets/images/{{h_logo}}' => $logoSrc,
            'assets/images/{{H_LOGO}}' => $logoSrc,
            'assets/images/{{hospital_logo_url}}' => $logoSrc,
            'assets/images/{{hospital_logo_name}}' => $logoSrc,
            'assets/images/{{signature_image_url}}' => $signSrc,

            // Hospital Placeholders
            '{{H_Name}}'             => $e($hospitalName),
            '{{h_name}}'             => $e($hospitalName),
            '{{H_NAME}}'             => $e($hospitalName),
            '{{hospital_name}}'      => $e($hospitalName),
            '{{HOSPITAL_NAME}}'      => $e($hospitalName),

            '{{H_address_1}}'        => $e($hospitalAddress1),
            '{{h_address_1}}'        => $e($hospitalAddress1),
            '{{H_ADDRESS_1}}'        => $e($hospitalAddress1),
            '{{hospital_address_1}}' => $e($hospitalAddress1),
            '{{HOSPITAL_ADDRESS_1}}' => $e($hospitalAddress1),

            '{{H_address_2}}'        => $e($hospitalAddress2),
            '{{h_address_2}}'        => $e($hospitalAddress2),
            '{{H_ADDRESS_2}}'        => $e($hospitalAddress2),
            '{{hospital_address_2}}' => $e($hospitalAddress2),
            '{{HOSPITAL_ADDRESS_2}}' => $e($hospitalAddress2),

            '{{hospital_address}}'   => $e($fullHospitalAddress),
            '{{HOSPITAL_ADDRESS}}'   => $e($fullHospitalAddress),

            '{{H_phone_No}}'         => $e($hospitalPhone),
            '{{H_phone_no}}'         => $e($hospitalPhone),
            '{{h_phone_no}}'         => $e($hospitalPhone),
            '{{H_PHONE_NO}}'         => $e($hospitalPhone),
            '{{hospital_phone}}'     => $e($hospitalPhone),
            '{{HOSPITAL_PHONE}}'     => $e($hospitalPhone),

            '{{H_Email}}'            => $e($hospitalEmail),
            '{{H_email}}'            => $e($hospitalEmail),
            '{{h_email}}'            => $e($hospitalEmail),
            '{{H_EMAIL}}'            => $e($hospitalEmail),
            '{{hospital_email}}'     => $e($hospitalEmail),
            '{{HOSPITAL_EMAIL}}'     => $e($hospitalEmail),

            '{{H_logo}}'             => $logoSrc,
            '{{h_logo}}'             => $logoSrc,
            '{{H_LOGO}}'             => $logoSrc,
            '{{H_logo_abs}}'         => $hospitalLogoAbs,
            '{{hospital_logo_url}}'  => $logoSrc,
            '{{hospital_logo_path}}' => $hospitalLogoAbs,
            '{{hospital_logo_name}}' => $e($hospitalLogoName),
            '{{hospital_logo_html}}' => $logoHtml,
            '{{HOSPITAL_LOGO_HTML}}' => $logoHtml,

            '{{H_NABH}}'             => $e($hospitalNabh),
            '{{H_Name_Hindi}}'       => $e($hospitalNameHindi),
            '{{H_Med_GST}}'          => $e($hospitalGst),

            // Patient Placeholders
            '{{patient_name}}'       => $e($patientName),
            '{{PATIENT_NAME}}'       => $e($patientName),
            '{{pName}}'              => $e($patientName),
            '{{p_fname}}'            => $e($patientName),

            '{{uhid}}'               => $e($uhid),
            '{{UHID}}'               => $e($uhid),
            '{{uhid_no}}'            => $e($uhid),
            '{{p_code}}'             => $e($uhid),

            '{{invoice_code}}'       => $e($invoiceCode),
            '{{INVOICE_CODE}}'       => $e($invoiceCode),
            '{{invoice_no}}'         => $e($invoiceCode),

            '{{age}}'                => $e($age),
            '{{AGE}}'                => $e($age),
            '{{gender}}'             => $e($gender),
            '{{GENDER}}'             => $e($gender),
            '{{age_sex}}'            => $e($ageSex),
            '{{AGE_GENDER}}'         => $e($ageSex),
            '{{age_gender}}'         => $e($ageSex),

            '{{relative_type}}'      => $e($relativeType),
            '{{relative_name}}'      => $e($relativeName),
            '{{relative}}'           => $e($relativeCombined),
            '{{pRelative}}'          => $e($relativeCombined),
            '{{p_relative}}'         => $e($relativeType),
            '{{p_rname}}'            => $e($relativeName),

            '{{phoneno}}'            => $e($phoneNo),
            '{{phone_no}}'           => $e($phoneNo),
            '{{contact_no}}'         => $e($phoneNo),
            '{{p_address}}'          => $e($patientAddr),
            '{{patient_address}}'    => $e($patientAddr),

            '{{collected_time}}'     => $e($collectedTime),
            '{{COLLECTED_TIME}}'     => $e($collectedTime),
            '{{reported_time}}'      => $e($reportedTime),
            '{{REPORTED_TIME}}'      => $e($reportedTime),

            '{{report_title}}'       => $e($reportTitle),
            '{{REPORT_TITLE}}'       => $e($reportTitle),
            '{{report_name}}'        => $e($reportTitle),

            // Doctor & Sign Placeholders
            '{{doctor_name}}'        => $e($doctorName),
            '{{dr_name}}'            => $e($doctorName),
            '{{DOCTORS}}'            => $e($doctorName),
            '{{doctor_education}}'   => $e($doctorEducation),
            '{{technician_name}}'    => $e($technicianName),

            '{{signature_image_url}}' => $signSrc,
            '{{signature_image_path}}' => $signatureImageAbs,
            '{{doctor_sign_html}}'   => $signHtml,
            '{{doctor_sign_img}}'    => $signHtml,
            '{{signature_html}}'     => $signHtml,

            // Date / Time Placeholders
            '{{printed_time}}'       => $nowDateTime,
            '{{print_time}}'         => $nowDateTimeSec,
            '{{CURRENT_DATE}}'       => $nowDate,
            '{{current_date}}'       => $nowDate,
            '{{date}}'               => $nowDate,
            '{{CURRENT_DATETIME}}'   => $nowDateTime,
            '{{current_datetime}}'   => $nowDateTime,
        ];
    }

    private function resolvePdfAssetPath(array $candidates): string
    {
        foreach ($candidates as $candidate) {
            $candidate = trim((string) $candidate);

            if ($candidate === '') {
                continue;
            }

            if (preg_match('/^https?:\/\//i', $candidate) === 1 || str_starts_with($candidate, 'data:')) {
                return $candidate;
            }

            if (preg_match('/^[A-Za-z]:[\\\\\/]/', $candidate) === 1) {
                $absolutePath = $candidate;
            } else {
                $relativePath = ltrim(str_replace('\\', '/', $candidate), '/');
                $absolutePath = str_starts_with($relativePath, 'public/')
                    ? ROOTPATH . $relativePath
                    : FCPATH . $relativePath;
            }

            $absolutePath = str_replace('\\', '/', $absolutePath);

            if (is_file($absolutePath)) {
                return $absolutePath;
            }
        }

        return '';
    }

    /**
     * Replace all {{token}} placeholders in $html using the token map returned by buildPdfTokens().
     */
    protected function applyPdfTokens(string $html, array $tokens): string
    {
        if ($html === '') {
            return '';
        }

        // Case-insensitive token replacement
        $html = str_ireplace(array_keys($tokens), array_values($tokens), $html);

        // Backward compatibility with legacy PHP echo tags in templates (e.g. H_Name)
        $html = preg_replace_callback('/<\?=(?:[^?]|\?(?!>))*\x3F\x3E/i', function ($m) use ($tokens) {
            $tag = $m[0];
            if (preg_match('/H_Name/i', $tag) && isset($tokens['{{H_Name}}'])) {
                return $tokens['{{H_Name}}'];
            }
            if (preg_match('/H_address_1/i', $tag) && isset($tokens['{{H_address_1}}'])) {
                return $tokens['{{H_address_1}}'];
            }
            if (preg_match('/H_address_2/i', $tag) && isset($tokens['{{H_address_2}}'])) {
                return $tokens['{{H_address_2}}'];
            }
            if (preg_match('/H_phone_No/i', $tag) && isset($tokens['{{H_phone_No}}'])) {
                return $tokens['{{H_phone_No}}'];
            }
            if (preg_match('/H_logo/i', $tag) && isset($tokens['{{H_logo}}'])) {
                return $tokens['{{H_logo}}'];
            }
            return '';
        }, $html);

        return $html;
    }

    private function buildDefaultPatientInfoHtml(array $data): string
    {
        $e = static function (string $v): string {
            return htmlspecialchars($v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        };
        $ageSex   = $e((string) ($data['age_text'] ?? '-')) . ' / ' . $e((string) ($data['gender_text'] ?? '-'));
        $relative = $e(trim((string) ($data['relative_name'] ?? '') . ' ' . (string) ($data['relative_text'] ?? '')));

        return '<table width="100%" style="border-collapse:collapse;margin-bottom:8px;font-size:11px;">'
            . '<tr>'
            . '<td width="50%" style="vertical-align:top;">'
            . '<b>Invoice ID:</b> ' . $e((string) ($data['invoice_code'] ?? '')) . '<br>'
            . '<b>Patient:</b> ' . $e((string) ($data['patient_name'] ?? '')) . '<br>'
            . '<b>Relative:</b> ' . $relative . '<br>'
            . '<b>Age/Sex:</b> ' . $ageSex
            . '</td>'
            . '<td width="50%" style="vertical-align:top;text-align:right;">'
            . '<b>UHID:</b> ' . $e((string) ($data['uhid'] ?? '')) . '<br>'
            . '<b>Collected:</b> ' . $e((string) ($data['collected_time'] ?? '')) . '<br>'
            . '<b>Reported:</b> ' . $e((string) ($data['reported_time'] ?? '')) . '<br>'
            . '<b>Printed:</b> ' . $e(date('d-m-Y h:i A'))
            . '</td>'
            . '</tr></table>';
    }

    private function buildAutoMpdfHeaderBlock(string $headerHtml, string $firstPageHeaderHtml, string $name): string
    {
        $headerHtml = trim($headerHtml);
        $firstPageHeaderHtml = trim($firstPageHeaderHtml);
        $combined = $headerHtml . $firstPageHeaderHtml;

        if ($combined === '') {
            return '';
        }

        if (preg_match('/<\s*(htmlpageheader|sethtmlpageheader)\b/i', $combined) === 1) {
            return $combined;
        }

        return '';
    }

        private function buildAutoMpdfFooterBlock(string $footerHtml, string $lastPageFooterHtml, string $name): string
    {
        $footerHtml = trim($footerHtml);
        $lastPageFooterHtml = trim($lastPageFooterHtml);
        $combined = $footerHtml . $lastPageFooterHtml;

        if ($combined === '') {
            return '';
        }

        if (preg_match('/<\s*(htmlpagefooter|sethtmlpagefooter)\b/i', $combined) === 1) {
            return $combined;
        }

        return '';
    }

    private function normalizeMarginMm($rawValue, float $default): float
    {
        if ($rawValue === null || $rawValue === '') {
            return $default;
        }

        $value = (float) $rawValue;
        if (! is_finite($value)) {
            $value = $default;
        }

        $value = max(0.0, min(60.0, $value));

        return round($value, 2);
    }

    private function cmToMm($rawCmValue, float $defaultCm): float
    {
        if ($rawCmValue === null || $rawCmValue === '') {
            return round($defaultCm * 10.0, 2);
        }

        $cm = (float) $rawCmValue;
        if (! is_finite($cm)) {
            $cm = $defaultCm;
        }

        $cm = max(0.0, min(25.0, $cm));

        return round($cm * 10.0, 2);
    }

    private function resolveFallbackReportHtml(int $labRepoId, int $chargeItemId, int $labType): string
    {
        $html = '';

        if ($labRepoId > 0) {
            $repoRow = $this->db->table('lab_repo')
                ->select('HTMLData')
                ->where('mstRepoKey', $labRepoId)
                ->get(1)
                ->getRowArray();
            $html = trim((string) ($repoRow['HTMLData'] ?? ''));
        }

        if ($html !== '') {
            return $html;
        }

        if (! $this->db->tableExists('radiology_ultrasound_template') || $chargeItemId <= 0) {
            return '';
        }

        $invoiceItem = $this->db->table('invoice_item')
            ->select('item_id')
            ->where('id', $chargeItemId)
            ->get(1)
            ->getRowArray();

        $chargeId = (int) ($invoiceItem['item_id'] ?? 0);

        $builder = $this->db->table('radiology_ultrasound_template')
            ->select('Findings, Impression')
            ->where('Modality', $labType);

        if ($chargeId > 0) {
            $builder->groupStart()
                ->where('charge_id', $chargeId)
                ->orWhere('charge_id', 0)
                ->groupEnd();
        }

        $template = $builder->orderBy('id', 'ASC')->get(1)->getRowArray();
        if (! is_array($template)) {
            return '';
        }

        $findings = trim((string) ($template['Findings'] ?? ''));
        $impression = trim((string) ($template['Impression'] ?? ''));

        if ($findings === '' && $impression === '') {
            return '';
        }

        $html = $findings;
        if ($impression !== '') {
            $html .= '<div style="margin-top:10px;"><b>Impression :</b><br/>' . nl2br($impression) . '</div>';
        }

        return $html;
    }

    public function removeTest($labReqId)
    {
        // Old HMS equivalent of Lab_Admin/report_remove
        $labReqId = (int) $labReqId;
        if ($labReqId <= 0) {
            return $this->response->setJSON([
                'status' => 'error',
                'message' => 'Invalid request id',
            ]);
        }

        try {
            $requestRow = $this->db->table('lab_request')
                ->where('id', $labReqId)
                ->get()
                ->getRowArray();

            if (! $requestRow) {
                return $this->response->setJSON([
                    'status' => 'error',
                    'message' => 'Test request not found',
                ]);
            }

            $user = service('auth')->user();
            $userName = $user ? trim(($user->first_name ?? '') . ' ' . ($user->last_name ?? '')) : 'System';
            $requestRow['remove_update_by'] = trim($userName . ' [' . date('d-m-Y H:i') . ']');

            $this->db->transStart();

            if ($this->db->tableExists('lab_request_delete')) {
                $this->db->table('lab_request_delete')->insert($requestRow);
            }

            $this->db->table('lab_request_item')->where('lab_request_id', $labReqId)->delete();
            $this->db->table('lab_request')->where('id', $labReqId)->delete();

            $this->db->transComplete();

            if (! $this->db->transStatus()) {
                return $this->response->setJSON([
                    'status' => 'error',
                    'message' => 'Failed to remove test request',
                ]);
            }

            return $this->response->setJSON([
                'status' => 'success',
                'message' => 'Item Removed',
            ]);
        } catch (\Throwable $e) {
            return $this->response->setJSON([
                'status' => 'error',
                'message' => $e->getMessage(),
            ]);
        }
    }

    public function updateCombineReport()
    {
        $itemId = (int) $this->request->getPost('item_id');
        $checked = (int) $this->request->getPost('checked');

        if ($itemId <= 0) {
            return $this->response->setJSON([
                'status' => 'error',
                'message' => 'Invalid item id',
            ]);
        }

        try {
            $this->db->table('lab_request')
                ->where('id', $itemId)
                ->update(['print_combine' => $checked > 0 ? 1 : 0]);

            return $this->response->setJSON([
                'status' => 'success',
                'message' => 'Value Update',
            ]);
        } catch (\Throwable $e) {
            return $this->response->setJSON([
                'status' => 'error',
                'message' => $e->getMessage(),
            ]);
        }
    }

    public function reportCompile($invoiceId, $labType)
    {
        $invoiceId = (int) $invoiceId;
        $labType = (int) $labType;

        if ($invoiceId <= 0 || $labType <= 0) {
            return $this->response->setJSON([
                'status' => 'error',
                'message' => 'Invalid parameters',
            ]);
        }

        try {
            $sql = "SELECT l.*, g.RepoGrp
                FROM (lab_request l JOIN lab_repo r ON l.lab_repo_id = r.mstRepoKey)
                LEFT JOIN lab_rgroups g ON r.GrpKey = g.mstRGrpKey
                WHERE l.print_combine = 1 AND l.status = 2 AND l.charge_id = ? AND l.lab_type = ?
                ORDER BY g.sort_order";
            $compiledRows = $this->db->query($sql, [$invoiceId, $labType])->getResult();

            if (empty($compiledRows)) {
                return $this->response->setJSON([
                    'status' => 'error',
                    'message' => 'No completed report selected for compile',
                ]);
            }

            $invoice = $this->db->table('invoice_master')->where('id', $invoiceId)->get()->getRow();
            $patient = null;
            if ($invoice && ! empty($invoice->attach_id)) {
                $patient = $this->db->table('patient_master')->where('id', (int) $invoice->attach_id)->get()->getRow();
            }

            $header = '<table border="0" cellpadding="2" cellspacing="1" style="width:100%"><tr>';
            $header .= '<td width="50%" style="vertical-align:top">';
            $header .= '<b>Invoice ID :</b> ' . htmlspecialchars((string) ($invoice->invoice_code ?? ''), ENT_QUOTES, 'UTF-8') . '<br/>';
            $header .= '<b>Patient Name :</b> ' . htmlspecialchars((string) ($patient->p_fname ?? ''), ENT_QUOTES, 'UTF-8') . '<br/>';
            $header .= '<b>UHID :</b> ' . htmlspecialchars((string) ($patient->p_code ?? ''), ENT_QUOTES, 'UTF-8') . '<br/>';
            $header .= '</td>';
            $header .= '<td width="50%" style="vertical-align:top">';
            $header .= '<b>Print Date :</b> ' . date('d-m-Y h:i:s A') . '<br/>';
            $header .= '</td>';
            $header .= '</tr></table><hr/>';

            $rawData = '';
            $groupName = '';
            foreach ($compiledRows as $row) {
                if (($row->RepoGrp ?? '') !== $groupName) {
                    $rawData .= '<h1 style="text-align:center; vertical-align:middle">' .
                        htmlspecialchars((string) ($row->RepoGrp ?? ''), ENT_QUOTES, 'UTF-8') .
                        '</h1>';
                }
                $rawData .= (string) ($row->Report_Data ?? '');
                $groupName = (string) ($row->RepoGrp ?? '');
            }

            $invoiceReq = $this->db->table('lab_invoice_request')
                ->where('invoice_id', $invoiceId)
                ->where('lab_type', $labType)
                ->get()
                ->getRow();

            if (! $invoiceReq) {
                return $this->response->setJSON([
                    'status' => 'error',
                    'message' => 'Invoice report record not found',
                ]);
            }

            $user = service('auth')->user();
            $userId = $user->id ?? '';
            $userName = $user ? trim(($user->first_name ?? '') . ' ' . ($user->last_name ?? '')) : 'System';
            $compiledBy = $userName . '[' . $userId . '][' . date('d-m-Y h:i:s') . ']';

            $this->db->table('lab_invoice_request')
                ->where('id', (int) $invoiceReq->id)
                ->update([
                    'report_data' => $rawData,
                    'report_header' => $header,
                    'report_compile' => $compiledBy,
                ]);

            $pdfStore = $this->autoStoreCompiledPdfAttachments($invoiceId, $labType, $rawData, $header);

            $message = 'Data Compile';
            $storedCount = (int) count((array) ($pdfStore['file_ids'] ?? []));
            if ($storedCount > 0) {
                $message .= ' + ' . $storedCount . ' PDF stored (Letter Head + Plain Paper)';
            }
            if (! empty($pdfStore['errors']) && is_array($pdfStore['errors'])) {
                $message .= ' (some skipped: ' . implode(' | ', array_values($pdfStore['errors'])) . ')';
            }

            $compileTemplateIds = $this->resolveCompileTemplateIds($labType);
            $compilePrintUrls = $this->buildCompilePrintUrls($invoiceId, $labType, $compileTemplateIds);
            $compilePrintLabels = $this->buildCompileTemplateLabels($compileTemplateIds);

            return $this->response->setJSON([
                'status' => 'success',
                'message' => $message,
                'pdf_file_id' => (int) ($pdfStore['file_id'] ?? 0),
                'pdf_file_ids' => (array) ($pdfStore['file_ids'] ?? []),
                'pdf_file_urls' => $compilePrintUrls,
                'pdf_file_labels' => $compilePrintLabels,
                'pdf_file_urls_saved' => (array) ($pdfStore['file_urls'] ?? []),
            ]);
        } catch (\Throwable $e) {
            return $this->response->setJSON([
                'status' => 'error',
                'message' => $e->getMessage(),
            ]);
        }
    }

    /**
     * Generate two compiled report PDFs (letterhead + plain) and persist metadata.
     * Fail-open: returns error details without throwing so compile flow stays successful.
     *
    * @return array{ok: bool, file_id?: int, file_ids?: array<string,int>, file_urls?: array<string,string>, errors?: array<string,string>}
     */
    private function autoStoreCompiledPdfAttachments(int $invoiceId, int $labType, string $reportHtml, string $reportHeader = ''): array
    {
        $variants = [
            'letterhead' => [
                'label' => 'Letter Head',
                // On pre-printed letter head paper, avoid injecting extra top patient block.
                'include_header' => false,
            ],
            'plain' => [
                'label' => 'Plain Paper',
                // Plain paper needs generated report header details.
                'include_header' => true,
            ],
        ];

        $fileIds = [];
        $fileUrls = [];
        $errors = [];
        $firstFileId = 0;

        foreach ($variants as $variantKey => $cfg) {
            $single = $this->autoStoreCompiledPdfAttachmentVariant(
                $invoiceId,
                $labType,
                $reportHtml,
                $reportHeader,
                (string) $variantKey,
                (string) ($cfg['label'] ?? $variantKey),
                (bool) ($cfg['include_header'] ?? false)
            );

            if (($single['ok'] ?? false) && ! empty($single['file_id'])) {
                $fileId = (int) $single['file_id'];
                $fileIds[$variantKey] = $fileId;
                if (! empty($single['file_url'])) {
                    $fileUrls[$variantKey] = (string) $single['file_url'];
                }
                if ($firstFileId <= 0) {
                    $firstFileId = $fileId;
                }
            } else {
                $errors[$variantKey] = (string) ($single['error'] ?? 'store_failed');
            }
        }

        return [
            'ok' => ! empty($fileIds),
            'file_id' => $firstFileId,
            'file_ids' => $fileIds,
            'file_urls' => $fileUrls,
            'errors' => $errors,
        ];
    }

    /**
    * @return array{ok: bool, file_id?: int, file_url?: string, error?: string}
     */
    private function autoStoreCompiledPdfAttachmentVariant(
        int $invoiceId,
        int $labType,
        string $reportHtml,
        string $reportHeader,
        string $variantKey,
        string $variantLabel,
        bool $includeHeader
    ): array {
        if ($invoiceId <= 0 || $labType <= 0) {
            return ['ok' => false, 'error' => 'invalid_context'];
        }

        if (! $this->db->tableExists('file_upload_data')) {
            return ['ok' => false, 'error' => 'file_upload_data table not found'];
        }

        try {
            $compiledHtml = '';
            if ($includeHeader) {
                $compiledHtml .= trim($reportHeader) . "\n";
            }
            $compiledHtml .= trim($reportHtml);

            if (trim($compiledHtml) === '') {
                return ['ok' => false, 'error' => 'empty_compiled_report'];
            }

            $wrappedHtml = '<!doctype html><html><head><meta charset="utf-8">'
                . '<style>body{font-family:DejaVu Sans,sans-serif;font-size:11px;color:#111} h1,h2,h3{margin:8px 0} table{border-collapse:collapse;width:100%} td,th{vertical-align:top}</style>'
                . '</head><body>' . $compiledHtml . '</body></html>';

            $mpdfTempDir = WRITEPATH . 'cache' . DIRECTORY_SEPARATOR . 'mpdf';
            if (! is_dir($mpdfTempDir)) {
                @mkdir($mpdfTempDir, 0755, true);
            }

            $mpdf = new Mpdf([
                'format' => 'A4',
                'margin_top' => 10,
                'margin_bottom' => 10,
                'margin_left' => 10,
                'margin_right' => 10,
                'tempDir' => $mpdfTempDir,
                'default_font' => 'freeserif',
            ]);
            $mpdf->WriteHTML($wrappedHtml);

            $invoiceCode = '';
            if ($this->db->tableExists('invoice_master')) {
                $inv = $this->db->table('invoice_master')->select('invoice_code')->where('id', $invoiceId)->get(1)->getRowArray();
                $invoiceCode = trim((string) ($inv['invoice_code'] ?? ''));
            }
            $invoiceCodeSafe = preg_replace('/[^A-Za-z0-9\-_]/', '_', $invoiceCode !== '' ? $invoiceCode : ('INV_' . $invoiceId));
            $storedName = 'compiled_' . $invoiceCodeSafe . '_L' . $labType . '_' . $variantKey . '_' . date('Ymd_His') . '.pdf';

            $targetDir = ROOTPATH . 'public' . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'diagnosis' . DIRECTORY_SEPARATOR . date('Y') . DIRECTORY_SEPARATOR . date('m');
            if (! is_dir($targetDir) && ! @mkdir($targetDir, 0775, true) && ! is_dir($targetDir)) {
                return ['ok' => false, 'error' => 'Unable to create upload directory'];
            }

            $absolutePath = $targetDir . DIRECTORY_SEPARATOR . $storedName;
            file_put_contents($absolutePath, $mpdf->Output($storedName, 'S'));

            if (! is_file($absolutePath)) {
                return ['ok' => false, 'error' => 'compiled_pdf_write_failed'];
            }

            $fields = $this->db->getFieldNames('file_upload_data');

            // Keep only one latest auto-compiled PDF per invoice/lab context + variant.
            if (in_array('scan_type', $fields, true) && in_array('isdelete', $fields, true)) {
                $this->db->table('file_upload_data')
                    ->where('charge_id', $invoiceId)
                    ->where('charge_type', $labType)
                    ->where('scan_type', 'compiled_pdf_auto_' . $variantKey)
                    ->where('isdelete', 0)
                    ->update(['isdelete' => 1]);
            }

            $user = function_exists('auth') ? auth()->user() : null;
            $uploadBy = trim((string) ($user->username ?? $user->email ?? 'system'));
            $uploadById = (int) ($user->id ?? 0);

            $insert = [];
            $fieldMap = [
                'name' => $storedName,
                'file_name' => $storedName,
                'orig_name' => 'Compiled_Report_' . ($invoiceCode !== '' ? $invoiceCode : $invoiceId) . '_' . $labType . '_' . $variantKey . '.pdf',
                'client_name' => 'Compiled_Report_' . ($invoiceCode !== '' ? $invoiceCode : $invoiceId) . '_' . $labType . '_' . $variantKey . '.pdf',
                'file_ext' => '.pdf',
                'file_type' => 'application/pdf',
                'full_path' => str_replace('\\', '/', $absolutePath),
                'file_path' => str_replace('\\', '/', $targetDir) . '/',
                'raw_name' => pathinfo($storedName, PATHINFO_FILENAME),
                'store_file_name' => $storedName,
                'file_size' => round(((float) filesize($absolutePath)) / 1024, 2),
                'is_image' => 0,
                'image_type' => 'pdf',
                'insert_date' => Time::now('Asia/Kolkata')->toDateTimeString(),
                'insert_time' => Time::now('Asia/Kolkata')->toDateTimeString(),
                'file_desc' => 'Auto compiled report PDF (' . $variantLabel . ')',
                'repo_id' => 0,
                'charge_id' => $invoiceId,
                'charge_type' => $labType,
                'upload_by' => $uploadBy,
                'upload_by_id' => $uploadById,
                'scan_type' => 'compiled_pdf_auto_' . $variantKey,
                'show_type' => 0,
                'isdelete' => 0,
                'document_type' => 'diagnosis-compiled-report-' . $variantKey,
                'content_description' => 'Auto-generated from diagnosis/report-compile (' . $variantLabel . ')',
            ];

            foreach ($fieldMap as $key => $value) {
                if (in_array($key, $fields, true)) {
                    $insert[$key] = $value;
                }
            }

            $ok = $this->db->table('file_upload_data')->insert($insert);
            if (! $ok) {
                return ['ok' => false, 'error' => 'Unable to save compiled PDF metadata'];
            }

            $publicRoot = rtrim(str_replace('\\', '/', ROOTPATH . 'public'), '/');
            $absoluteNormalized = str_replace('\\', '/', $absolutePath);
            $relativePublicPath = str_starts_with($absoluteNormalized, $publicRoot)
                ? ltrim(substr($absoluteNormalized, strlen($publicRoot)), '/')
                : '';
            $fileUrl = $relativePublicPath !== '' ? base_url($relativePublicPath) : '';

            return [
                'ok' => true,
                'file_id' => (int) $this->db->insertID(),
                'file_url' => $fileUrl,
            ];
        } catch (\Throwable $e) {
            return ['ok' => false, 'error' => $e->getMessage()];
        }
    }

    public function printPdfCreate($invoiceId, $labType, $print = 0, $printOnType = 0)
    {
        // CI4 equivalent of old Lab_Admin/print_pdf_create/{inv}/{lab}/{print}/{print_on_type}
        $invoiceId = (int) $invoiceId;
        $labType = (int) $labType;
        $print = (int) $print;
        $printOnType = (int) $printOnType;
        $templateId = (int) ($this->request->getGet('template_id') ?? 0);

           set_time_limit(300);

        if ($invoiceId <= 0 || $labType <= 0) {
            return '<h3>Invalid parameters</h3>';
        }

        // Auto-link/push lab requests for this invoice to ABDM if patient has ABHA (fail-safe)
        try {
            $relatedLabRequests = $this->db->table('lab_request')
                ->select('id')
                ->where('charge_id', $invoiceId)
                ->where('lab_type', $labType)
                ->get()
                ->getResult();
            foreach ($relatedLabRequests as $lr) {
                if (! empty($lr->id)) {
                    \App\Controllers\AbdmGateway::autoPushRecord('diagnostic_report', (int) $lr->id);
                }
            }
        } catch (\Throwable $e) {
            log_message('warning', 'ABDM Diagnostic report compiled print auto-link failed: ' . $e->getMessage());
        }

        $invoiceRequest = $this->db->table('lab_invoice_request')
            ->where('invoice_id', $invoiceId)
            ->where('lab_type', $labType)
            ->get()
            ->getRow();

        if (! $invoiceRequest) {
            return '<h3>Error : Record not Exist in lab_invoice_request</h3>';
        }

        $invoice = $this->db->table('invoice_master')->where('id', $invoiceId)->get()->getRow();
        $patient = null;
        if ($invoice && ! empty($invoice->attach_id)) {
            $patient = $this->db->table('patient_master')->where('id', (int) $invoice->attach_id)->get()->getRow();
        }

        $head = $this->db->table('diagnosis_head_name')
            ->where('d_type', $labType)
            ->get()
            ->getRow();

        $itemType = $this->db->table('hc_item_type')->where('itype_id', $labType)->get()->getRow();
        $reportHead = ($itemType->group_desc ?? 'Lab Report')
            . ' / Invoice ID :' . ($invoice->invoice_code ?? '')
            . ' / Person Name :' . ($patient->p_fname ?? '');

        $isPlainPaper = false;

        $genderValue = (int) ($patient->gender ?? 0);
        $genderText = $genderValue === 1 ? 'Male' : ($genderValue === 2 ? 'Female' : '-');

        $ageText = '-';
        if (function_exists('get_age_1')) {
            $ageText = (string) get_age_1(
                $patient->dob ?? null,
                $patient->age ?? '',
                $patient->age_in_month ?? '',
                $patient->estimate_dob ?? ''
            );
        } elseif (! empty($patient->age)) {
            $ageText = (string) $patient->age;
        }

        $reportHtml = trim((string) ($invoiceRequest->report_data ?? ''));
        if ($reportHtml === '') {
            $reportHtml = '<p>No compiled report data available for this request.</p>';
        }

        $printSetting = $this->getDiagnosisTemplateSetting($labType, $templateId);

        $patientName  = trim((string) ($patient->p_fname ?? ''));
        $relativeName = trim((string) ($patient->p_relative ?? ''));
        $relativeText = trim((string) ($patient->p_rname ?? ''));
        $repoTitle    = trim((string) ($itemType->group_desc ?? 'Lab Report'));

        $doctorTokenData = $this->resolveMappedReportDoctorTokenData($labType, $head);

        $patientAddress = is_object($patient) ? trim(($patient->add1 ?? '') . ' ' . ($patient->add2 ?? '') . ' ' . ($patient->city ?? '')) : '';
        $patientPhone   = is_object($patient) ? trim((string) ($patient->mphone1 ?? $patient->mphone2 ?? '')) : '';
        $signatureUrl   = (string) ($printSetting['signature_image'] ?? '');
        if ($signatureUrl === '') {
            $signatureUrl = (string) ($doctorTokenData['signature_image'] ?? '');
        }

        $tokens = $this->buildPdfTokens([
            'invoice_code'   => $invoice->invoice_code ?? '',
            'patient_name'   => $patientName,
            'relative_type'  => $relativeName,
            'relative_name'  => $relativeText,
            'age'            => $ageText,
            'gender'         => $genderText,
            'uhid'           => $patient->p_code ?? '',
            'phone_no'       => $patientPhone,
            'patient_address'=> $patientAddress,
            'collected_time' => $invoiceRequest->collected_time ?? '',
            'reported_time'  => $invoiceRequest->reported_time ?? '',
            'report_title'   => $repoTitle,
            'doctor_name'    => $doctorTokenData['doctor_name'] ?? '',
            'doctor_education' => $doctorTokenData['doctor_education'] ?? '',
            'technician_name' => $doctorTokenData['technician_name'] ?? '',
            'signature_image_url' => $signatureUrl,
        ]);

        $rawPatientInfoHtml = trim((string) ($printSetting['patient_info_html'] ?? ''));
           if ($rawPatientInfoHtml !== '') {
               $patientInfoHtml = $this->applyPdfTokens($rawPatientInfoHtml, $tokens);
           } elseif (($printSetting['id'] ?? 0) <= 0) {
               $patientInfoHtml = $this->buildDefaultPatientInfoHtml([
                   'invoice_code'   => $invoice->invoice_code ?? '',
                   'patient_name'   => $patientName,
                   'relative_name'  => $relativeName,
                   'relative_text'  => $relativeText,
                   'age_text'       => $ageText,
                   'gender_text'    => $genderText,
                   'uhid'           => $patient->p_code ?? '',
                   'collected_time' => $invoiceRequest->collected_time ?? '',
                   'reported_time'  => $invoiceRequest->reported_time ?? '',
               ]);
           } else {
               $patientInfoHtml = '';
           }

        $reportHtml = trim((string) ($printSetting['content_prefix_html'] ?? '')) . $reportHtml . trim((string) ($printSetting['content_suffix_html'] ?? ''));

        $marginTop    = $this->cmToMm($printSetting['page_margin_top_cm'] ?? 1.2, 1.2);
        $marginBottom = $this->cmToMm($printSetting['page_margin_bottom_cm'] ?? 1.2, 1.2);
        $marginLeft   = $this->cmToMm($printSetting['page_margin_left_cm'] ?? 1.0, 1.0);
        $marginRight  = $this->cmToMm($printSetting['page_margin_right_cm'] ?? 1.0, 1.0);
        $marginHeader = $this->cmToMm($printSetting['margin_header_cm'] ?? 0.5, 0.5);
        $marginFooter = $this->cmToMm($printSetting['margin_footer_cm'] ?? 1.5, 1.5);

        $pdfHtml = view('diagnosis/pdf_compiled_report', [
            'invoiceRequest'  => $invoiceRequest,
            'invoice'         => $invoice,
            'patient'         => $patient,
            'reportHead'      => $reportHead,
            'reportHtml'      => $reportHtml,
            'isPlainPaper'    => $isPlainPaper,
            'ageText'         => $ageText,
            'genderText'      => $genderText,
            'printSetting'    => $printSetting,
            'labType'         => $labType,
            'invoiceId'       => $invoiceId,
            'itemType'        => $itemType,
            'patientName'     => $patientName,
            'relativeName'    => $relativeName,
            'relativeText'    => $relativeText,
            'repoTitle'       => $repoTitle,
            'patientInfoHtml' => $patientInfoHtml,
        ]);

        $rawHeaderHtml = trim((string) ($printSetting['header_html'] ?? ''));
        $rawFirstPageHeaderHtml = trim((string) ($printSetting['first_page_header_html'] ?? ''));
        $rawFooterHtml = trim((string) ($printSetting['footer_html'] ?? ''));
        $rawLastPageFooterHtml = trim((string) ($printSetting['last_page_footer_html'] ?? ''));

        $autoHeaderHtml = $this->buildAutoMpdfHeaderBlock(
            $rawHeaderHtml,
            $rawFirstPageHeaderHtml,
            'diag_auto_header_compiled'
        );
        $autoFooterHtml = $this->buildAutoMpdfFooterBlock(
            $rawFooterHtml,
            $rawLastPageFooterHtml,
            'diag_auto_footer_compiled'
        );

        $prefixHtml = $this->applyPdfTokens(trim((string) ($printSetting['mpdf_prefix_html'] ?? ''))
            . $autoHeaderHtml
            . $autoFooterHtml, $tokens);
        $suffixHtml = $this->applyPdfTokens(trim((string) ($printSetting['mpdf_suffix_html'] ?? '')), $tokens);
        $pdfHtml = $this->applyPdfTokens($pdfHtml, $tokens);
        $pdfHtml = mpdf_normalize_font_weight_css($pdfHtml);
        $prefixHtml = mpdf_normalize_font_weight_css($prefixHtml);
        $suffixHtml = mpdf_normalize_font_weight_css($suffixHtml);

        $mpdfTempDir = WRITEPATH . 'cache' . DIRECTORY_SEPARATOR . 'mpdf';
        if (! is_dir($mpdfTempDir)) {
            mkdir($mpdfTempDir, 0755, true);
        }

        $t_start = microtime(true);
        $mpdf = new Mpdf([
            'format'                => (string) ($printSetting['page_size'] ?? 'A4'),
            'margin_top'            => $marginTop,
            'margin_bottom'         => $marginBottom,
            'margin_left'           => $marginLeft,
            'margin_right'          => $marginRight,
            'margin_header'         => $marginHeader,
            'margin_footer'         => $marginFooter,
            'tempDir'               => $mpdfTempDir,
            'default_font'          => 'freeserif',
            'autoScriptToLang'      => false,
            'autoLanguageDetection' => false,
            'autoArabic'            => false,
            'autoVietnamese'        => false,
        ]);
        $t_mpdf_init = microtime(true);

        // For plain HTML (without explicit mPDF tags), set header/footer via API.
        $headerHasTags = preg_match('/<\s*(htmlpageheader|sethtmlpageheader)\b/i', $rawHeaderHtml . $rawFirstPageHeaderHtml) === 1;
        $footerHasTags = preg_match('/<\s*(htmlpagefooter|sethtmlpagefooter)\b/i', $rawFooterHtml . $rawLastPageFooterHtml) === 1;

        if (! $headerHasTags) {
            $plainHeader = $this->applyPdfTokens($rawHeaderHtml . $rawFirstPageHeaderHtml, $tokens);
            $plainHeader = mpdf_normalize_font_weight_css($plainHeader);
            if ($plainHeader !== '') {
                $mpdf->SetHTMLHeader($plainHeader, 'O');
                $mpdf->SetHTMLHeader($plainHeader, 'E');
            }
        }

        if (! $footerHasTags) {
            $plainFooter = $this->applyPdfTokens($rawFooterHtml, $tokens);
            if ($plainFooter === '') {
                $plainFooter = $this->applyPdfTokens($rawLastPageFooterHtml, $tokens);
            }
            $plainFooter = mpdf_normalize_font_weight_css($plainFooter);

            if ($plainFooter !== '') {
                $mpdf->SetHTMLFooter($plainFooter, 'O');
                $mpdf->SetHTMLFooter($plainFooter, 'E');
            }
        }

        $backgroundImage = trim((string) ($printSetting['page_background_image'] ?? ''));
        if ($backgroundImage !== '') {
            $absolutePath = FCPATH . ltrim(str_replace('\\', '/', $backgroundImage), '/');
            if (is_file($absolutePath)) {
                $mpdf->SetWatermarkImage($absolutePath, 1, [210, 297], 'F');
                $mpdf->showWatermarkImage = true;
            }
        }

        $watermarkType = (string) ($printSetting['watermark_type'] ?? 'none');
        $watermarkAlpha = (float) ($printSetting['watermark_alpha'] ?? 0.12);
        if ($watermarkType === 'text') {
            $text = trim((string) ($printSetting['watermark_text'] ?? ''));
            if ($text !== '') {
                $mpdf->SetWatermarkText($text, $watermarkAlpha);
                $mpdf->showWatermarkText = true;
            }
        } elseif ($watermarkType === 'image') {
            $wmImage = trim((string) ($printSetting['watermark_image'] ?? ''));
            if ($wmImage !== '') {
                $absolutePath = FCPATH . ltrim(str_replace('\\', '/', $wmImage), '/');
                if (is_file($absolutePath)) {
                    $mpdf->SetWatermarkImage($absolutePath, $watermarkAlpha);
                    $mpdf->showWatermarkImage = true;
                }
            }
        }

        if ($prefixHtml !== '') {
            $mpdf->WriteHTML($prefixHtml, HTMLParserMode::HTML_HEADER_BUFFER);
        }
        $t_prefix = microtime(true);

        $mpdf->WriteHTML($pdfHtml);
        $t_body = microtime(true);

        if ($suffixHtml !== '') {
            $mpdf->WriteHTML($suffixHtml, HTMLParserMode::HTML_HEADER_BUFFER, false, false);
        }
        $t_suffix = microtime(true);

        $invoiceCode = preg_replace('/[^A-Za-z0-9\-_]/', '_', (string) ($invoice->invoice_code ?? 'invoice'));
        $fileName = 'Compiled_Report_' . $invoiceCode . '_' . $labType . '.pdf';

        $pdfOutput = $mpdf->Output($fileName, 'S');
        $t_output = microtime(true);

        log_message('debug', sprintf(
            '[PDF_TIMING printPdfCreate] invoice=%s lab=%s | new_Mpdf()=%.2fs | WriteHTML(prefix)=%.2fs | WriteHTML(body)=%.2fs | WriteHTML(suffix)=%.2fs | Output()=%.2fs | TOTAL=%.2fs | body_bytes=%d',
            $invoiceId, $labType,
            $t_mpdf_init - $t_start,
            $t_prefix  - $t_mpdf_init,
            $t_body    - $t_prefix,
            $t_suffix  - $t_body,
            $t_output  - $t_suffix,
            $t_output  - $t_start,
            strlen($pdfHtml)
        ));

        return $this->response
            ->setHeader('Content-Type', 'application/pdf')
            ->setHeader('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0')
            ->setHeader('Pragma', 'no-cache')
            ->setHeader('Expires', '0')
            ->setHeader('Content-Disposition', 'inline; filename="' . $fileName . '"')
            ->setBody($pdfOutput);
    }

    public function reportFileList($invoiceId, $labType, $delete = 0)
    {
        $invoiceId = (int) $invoiceId;
        $labType = (int) $labType;
        $delete = (int) $delete;

        if ($invoiceId <= 0 || $labType <= 0) {
            return view('diagnosis/lab_report_file_list', ['lab_file_list' => []]);
        }

        $files = [];

        if ($this->db->tableExists('file_upload_data')) {
            $files = $this->db->table('file_upload_data')
                ->where('isdelete', $delete)
                ->where('charge_id', $invoiceId)
                ->where('charge_type', $labType)
                ->orderBy('id', 'DESC')
                ->get()
                ->getResult();
        }

        return view('diagnosis/lab_report_file_list', [
            'lab_file_list' => $files,
            'invoice_id' => $invoiceId,
            'lab_type' => $labType,
        ]);
    }

    public function compiledPdfLinks($invoiceId, $labType)
    {
        $invoiceId = (int) $invoiceId;
        $labType = (int) $labType;

        if ($invoiceId <= 0 || $labType <= 0) {
            return $this->response->setJSON([
                'status' => 'error',
                'message' => 'Invalid parameters',
                'pdf_file_urls' => [],
            ]);
        }

        $templateIds = $this->resolveCompileTemplateIds($labType);
        $urls = $this->buildCompilePrintUrls($invoiceId, $labType, $templateIds);
        $labels = $this->buildCompileTemplateLabels($templateIds);

        return $this->response->setJSON([
            'status' => 'success',
            'pdf_file_urls' => $urls,
            'pdf_file_labels' => $labels,
        ]);
    }

    /**
     * @return array{letterhead:string, plain:string}
     */
    private function buildCompilePrintUrls(int $invoiceId, int $labType, array $templateIds = []): array
    {
        if (empty($templateIds)) {
            $templateIds = $this->resolveCompileTemplateIds($labType);
        }

        $base = base_url('Lab_Admin/print_pdf_create/' . $invoiceId . '/' . $labType . '/1');
        $letterheadUrl = $base;
        if (($templateIds['letterhead'] ?? 0) > 0) {
            $letterheadUrl .= '?template_id=' . (int) $templateIds['letterhead'];
        }

        $plainUrl = $base;
        if (($templateIds['plain'] ?? 0) > 0) {
            $plainUrl .= '?template_id=' . (int) $templateIds['plain'];
        }

        return [
            'letterhead' => $letterheadUrl,
            'plain' => $plainUrl,
        ];
    }

    /**
     * @param array{letterhead:int, plain:int} $templateIds
     * @return array{letterhead:string, plain:string}
     */
    private function buildCompileTemplateLabels(array $templateIds): array
    {
        $letterheadName = $this->getDiagnosisTemplateNameById((int) ($templateIds['letterhead'] ?? 0));
        $plainName = $this->getDiagnosisTemplateNameById((int) ($templateIds['plain'] ?? 0));

        return [
            'letterhead' => $letterheadName !== '' ? $letterheadName : 'Default Template',
            'plain' => $plainName !== '' ? $plainName : 'Default Template',
        ];
    }

    private function getDiagnosisTemplateNameById(int $templateId): string
    {
        if ($templateId <= 0 || ! $this->db->tableExists('diagnosis_print_templates')) {
            return '';
        }

        $row = $this->db->table('diagnosis_print_templates')
            ->select('template_name')
            ->where('id', $templateId)
            ->where('status', 1)
            ->get(1)
            ->getRowArray();

        return trim((string) ($row['template_name'] ?? ''));
    }

    /**
     * @return array{letterhead:int, plain:int}
     */
    private function resolveCompileTemplateIds(int $labType): array
    {
        $letterhead = (int) $this->readSetting('DIAG_COMPILE_TPL_LETTERHEAD_' . $labType);
        $plain = (int) $this->readSetting('DIAG_COMPILE_TPL_PLAIN_' . $labType);

        if ($this->db->tableExists('diagnosis_print_templates')) {
            if ($letterhead <= 0) {
                $defaultRow = $this->db->table('diagnosis_print_templates')
                    ->select('id')
                    ->where('modality', $labType)
                    ->where('status', 1)
                    ->orderBy('is_default', 'DESC')
                    ->orderBy('id', 'ASC')
                    ->get(1)
                    ->getRowArray();
                $letterhead = (int) ($defaultRow['id'] ?? 0);
            }

            if ($plain <= 0) {
                $plainBuilder = $this->db->table('diagnosis_print_templates')
                    ->select('id')
                    ->where('modality', $labType)
                    ->where('status', 1);

                if ($letterhead > 0) {
                    $plainBuilder->where('id !=', $letterhead);
                }

                $plainRow = $plainBuilder
                    ->orderBy('is_default', 'DESC')
                    ->orderBy('id', 'ASC')
                    ->get(1)
                    ->getRowArray();
                $plain = (int) ($plainRow['id'] ?? 0);

                if ($plain <= 0) {
                    $plain = $letterhead;
                }
            }
        }

        return [
            'letterhead' => $letterhead,
            'plain' => $plain,
        ];
    }

    public function imagingUploadGallery($invoiceId, $labType, $labReqId = 0)
    {
        $invoiceId = (int) $invoiceId;
        $labType = (int) $labType;
        $labReqId = (int) $labReqId;

        $studyName = '';
        if ($labReqId > 0 && $this->db->tableExists('lab_request')) {
            $requestRow = $this->db->table('lab_request')
                ->select('id, charge_id, lab_type, report_name')
                ->where('id', $labReqId)
                ->get(1)
                ->getRowArray();
            if ($requestRow) {
                $studyName = trim((string) ($requestRow['report_name'] ?? ''));
                if ($invoiceId <= 0 || $invoiceId === $labReqId) {
                    $invoiceId = (int) ($requestRow['charge_id'] ?? $invoiceId);
                }
                if ($labType <= 0) {
                    $labType = (int) ($requestRow['lab_type'] ?? $labType);
                }
            }
        }

        if (($invoiceId <= 0 && $labReqId <= 0) || ! $this->db->tableExists('file_upload_data')) {
            return view('diagnosis/imaging_upload_gallery', [
                'files' => [],
                'study_name' => '',
            ]);
        }

        $fields = $this->db->getFieldNames('file_upload_data');
        $hasRepoId = in_array('repo_id', $fields, true);

        $builder = $this->db->table('file_upload_data')
            ->where('isdelete', 0);

        if ($labReqId > 0 && $hasRepoId && $invoiceId > 0) {
            $builder->groupStart()
                ->where('repo_id', $labReqId)
                ->orGroupStart()
                    ->where('charge_id', $invoiceId)
                    ->where('charge_type', $labType)
                ->groupEnd()
            ->groupEnd();
        } elseif ($labReqId > 0 && $hasRepoId) {
            $builder->where('repo_id', $labReqId);
        } elseif ($invoiceId > 0) {
            $builder->where('charge_id', $invoiceId);
            if ($labType > 0) {
                $builder->where('charge_type', $labType);
            }
        }

        $rows = $builder->orderBy('id', 'DESC')->get()->getResultArray();
        $files = [];
        foreach ($rows as $row) {
            $fullPath = trim((string) ($row['full_path'] ?? ''));
            $url = $this->buildUploadPublicUrl($fullPath);
            $mime = trim((string) ($row['file_type'] ?? ''));
            $ext = strtolower(pathinfo((string) ($row['file_name'] ?? ''), PATHINFO_EXTENSION));
            $isImage = (int) ($row['is_image'] ?? 0) === 1 || str_starts_with($mime, 'image/');
            $isPdf = $ext === 'pdf' || $mime === 'application/pdf';
            $isDicom = $this->isDicomMimeOrExtension($mime, $ext);

            $files[] = [
                'id' => (int) ($row['id'] ?? 0),
                'name' => (string) ($row['orig_name'] ?? $row['file_name'] ?? 'Uploaded file'),
                'desc' => (string) ($row['file_desc'] ?? ''),
                'url' => $url,
                'is_image' => $isImage,
                'is_pdf' => $isPdf,
                'is_dicom' => $isDicom,
                'dicom_preview_url' => $isDicom ? base_url('diagnosis/imaging-dicom-preview/' . (int) ($row['id'] ?? 0)) : '',
                'insert_time' => (string) ($row['insert_time'] ?? $row['insert_date'] ?? ''),
                'ai_status' => (string) ($row['ai_status'] ?? ''),
                'ai_alert_text' => (string) ($row['ai_alert_text'] ?? ''),
                'scan_type' => (string) ($row['scan_type'] ?? ''),
            ];
        }

        return view('diagnosis/imaging_upload_gallery', [
            'files' => $files,
            'study_name' => $studyName,
        ]);
    }

    public function imagingDicomPreview($fileId)
    {
        $fileId = (int) $fileId;
        if ($fileId <= 0 || ! $this->db->tableExists('file_upload_data')) {
            return $this->response->setStatusCode(404)->setBody('DICOM file not found');
        }

        $fileRow = $this->db->table('file_upload_data')
            ->where('id', $fileId)
            ->where('isdelete', 0)
            ->get(1)
            ->getRowArray();

        if (empty($fileRow)) {
            return $this->response->setStatusCode(404)->setBody('DICOM file not found');
        }

        $absolutePath = $this->resolveUploadAbsolutePath((string) ($fileRow['full_path'] ?? ''));
        if ($absolutePath === '' || ! is_file($absolutePath)) {
            return $this->response->setStatusCode(404)->setBody('DICOM file missing on server');
        }

        $mime = $this->detectMimeType($absolutePath);
        $ext = strtolower(pathinfo($absolutePath, PATHINFO_EXTENSION));
        if (! $this->isDicomMimeOrExtension($mime, $ext)) {
            return $this->response->setStatusCode(415)->setBody('File is not a DICOM');
        }

        $preview = $this->callAiServerDicomPreview($absolutePath, $mime);
        if (($preview['error'] ?? '') !== '') {
            return $this->response->setStatusCode(422)->setBody((string) $preview['error']);
        }

        $bytes = (string) ($preview['bytes'] ?? '');
        if ($bytes === '') {
            return $this->response->setStatusCode(422)->setBody('Unable to render DICOM preview');
        }

        return $this->response
            ->setHeader('Content-Type', (string) ($preview['mime'] ?? 'image/jpeg'))
            ->setHeader('Cache-Control', 'no-store, no-cache, must-revalidate')
            ->setBody($bytes);
    }

    public function uploadReportFile()
    {
        if (! $this->request->isAJAX()) {
            return $this->response->setJSON(['update' => 0, 'error_text' => 'Invalid request']);
        }

        // Detect PHP post_max_size overflow (when upload exceeds post_max_size, PHP discards $_POST & $_FILES)
        if (empty($_POST) && empty($_FILES) && isset($_SERVER['CONTENT_LENGTH']) && (int) $_SERVER['CONTENT_LENGTH'] > 0) {
            $maxPost = ini_get('post_max_size') ?: 'server limit';
            return $this->response->setJSON([
                'update' => 0,
                'error_text' => "Uploaded file exceeds server post limit ({$maxPost}). Please increase PHP post_max_size or upload a smaller file."
            ]);
        }

        if (! $this->db->tableExists('file_upload_data')) {
            return $this->response->setJSON(['update' => 0, 'error_text' => 'file_upload_data table not found']);
        }

        $invoiceId = (int) ($this->request->getPost('invoice_id') ?: $this->request->getGet('invoice_id') ?: $this->request->getHeaderLine('X-Invoice-Id'));
        $labType = (int) ($this->request->getPost('lab_type') ?: $this->request->getGet('lab_type') ?: $this->request->getHeaderLine('X-Lab-Type'));
        $reqId = (int) ($this->request->getPost('req_id') ?: $this->request->getGet('req_id') ?: $this->request->getHeaderLine('X-Req-Id'));
        $fileDesc = trim((string) ($this->request->getPost('file_desc') ?: $this->request->getGet('file_desc')));
        $scanType = trim((string) ($this->request->getPost('scan_type') ?: $this->request->getGet('scan_type')));

        // If req_id is provided, resolve missing invoice_id or lab_type from lab_request
        if ($reqId > 0 && ($invoiceId <= 0 || $labType <= 0)) {
            $lr = $this->db->table('lab_request')->select('charge_id, lab_type, invoice_code')->where('id', $reqId)->get(1)->getRowArray();
            if (!empty($lr)) {
                if ($invoiceId <= 0) {
                    $invoiceId = (int) ($lr['charge_id'] ?? 0);
                }
                if ($labType <= 0) {
                    $labType = (int) ($lr['lab_type'] ?? 0);
                }
            }
        }

        if ($invoiceId <= 0 || $labType <= 0) {
            return $this->response->setJSON(['update' => 0, 'error_text' => 'Missing invoice/lab context']);
        }

        $upload = $this->request->getFile('report_file');
        if (! $upload || ! $upload->isValid()) {
            $errCode = $upload ? $upload->getError() : UPLOAD_ERR_NO_FILE;
            $msg = 'No valid file uploaded';
            if ($errCode === UPLOAD_ERR_INI_SIZE || $errCode === UPLOAD_ERR_FORM_SIZE) {
                $maxUpload = ini_get('upload_max_filesize') ?: 'server limit';
                $msg = "Uploaded file exceeds maximum allowed file size ({$maxUpload}).";
            }
            return $this->response->setJSON(['update' => 0, 'error_text' => $msg]);
        }

        $ext = strtolower((string) $upload->getExtension());
        $allowed = ['jpg', 'jpeg', 'png', 'webp', 'bmp', 'gif', 'pdf', 'dcm', 'dicom'];
        if (! in_array($ext, $allowed, true)) {
            return $this->response->setJSON(['update' => 0, 'error_text' => 'Unsupported file type. Allowed: image, PDF, DICOM (.dcm)']);
        }

        $targetDir = ROOTPATH . 'public' . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'diagnosis' . DIRECTORY_SEPARATOR . date('Y') . DIRECTORY_SEPARATOR . date('m');
        if (! is_dir($targetDir) && ! @mkdir($targetDir, 0775, true) && ! is_dir($targetDir)) {
            return $this->response->setJSON(['update' => 0, 'error_text' => 'Unable to create upload directory']);
        }

        $storedName = 'diag_' . date('Ymd_His') . '_' . substr(md5((string) mt_rand()), 0, 8) . '.' . $ext;

        try {
            $upload->move($targetDir, $storedName, true);
        } catch (\Throwable $e) {
            return $this->response->setJSON(['update' => 0, 'error_text' => 'Upload failed: ' . $e->getMessage()]);
        }

        $absolutePath = $targetDir . DIRECTORY_SEPARATOR . $storedName;
        $relativePath = 'uploads/diagnosis/' . date('Y') . '/' . date('m') . '/' . $storedName;
        $publicUrl = base_url($relativePath);

        $user = function_exists('auth') ? auth()->user() : null;
        $uploadBy = trim((string) ($user->username ?? $user->email ?? 'system'));
        $uploadById = (int) ($user->id ?? 0);

        $fields = $this->db->getFieldNames('file_upload_data');
        $insert = [];
        $fieldMap = [
            'name' => $storedName,
            'file_name' => $storedName,
            'orig_name' => (string) $upload->getClientName(),
            'client_name' => (string) $upload->getClientName(),
            'file_ext' => '.' . $ext,
            'file_type' => (string) $upload->getClientMimeType(),
            'full_path' => str_replace('\\', '/', $absolutePath),
            'file_path' => str_replace('\\', '/', $targetDir) . '/',
            'raw_name' => pathinfo($storedName, PATHINFO_FILENAME),
            'store_file_name' => $storedName,
            'file_size' => round(((float) $upload->getSize()) / 1024, 2),
            'is_image' => in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'bmp', 'gif'], true) ? 1 : 0,
            'image_type' => $ext,
            'insert_date' => Time::now('Asia/Kolkata')->toDateTimeString(),
            'insert_time' => Time::now('Asia/Kolkata')->toDateTimeString(),
            'file_desc' => $fileDesc !== '' ? $fileDesc : 'Diagnosis Report Upload',
            'repo_id' => $reqId,
            'charge_id' => $invoiceId,
            'charge_type' => $labType,
            'upload_by' => $uploadBy,
            'upload_by_id' => $uploadById,
            'scan_type' => $scanType !== '' ? $scanType : 'upload',
            'show_type' => 0,
            'isdelete' => 0,
            'document_type' => 'diagnosis-report',
            'content_description' => 'Uploaded from diagnosis editor',
            'ai_status' => 'pending',
            'ai_alert_flag' => 0,
            'ai_alert_text' => null,
        ];

        foreach ($fieldMap as $key => $value) {
            if (in_array($key, $fields, true)) {
                $insert[$key] = $value;
            }
        }

        $ok = $this->db->table('file_upload_data')->insert($insert);
        if (! $ok) {
            return $this->response->setJSON(['update' => 0, 'error_text' => 'Unable to save upload metadata']);
        }

        return $this->response->setJSON([
            'update' => 1,
            'error_text' => 'File uploaded successfully',
            'file_id' => (int) $this->db->insertID(),
            'file_name' => $storedName,
            'file_url' => $publicUrl,
            'csrfName' => csrf_token(),
            'csrfHash' => csrf_hash(),
        ]);
    }

    public function aiExtractLabReportValues()
    {
        if (! $this->request->isAJAX()) {
            return $this->response->setJSON(['update' => 0, 'error_text' => 'Invalid request']);
        }

        if (! $this->db->tableExists('file_upload_data')) {
            return $this->response->setJSON(['update' => 0, 'error_text' => 'file_upload_data table not found']);
        }

        if (! $this->db->tableExists('lab_ai_extraction_batches') || ! $this->db->tableExists('lab_ai_extraction_values')) {
            return $this->response->setJSON(['update' => 0, 'error_text' => 'AI extraction tables not found. Run migrations first.']);
        }

        $fileId = (int) $this->request->getPost('file_upload_id');
        $invoiceId = (int) $this->request->getPost('invoice_id');
        $labType = (int) $this->request->getPost('lab_type');
        $panelName = trim((string) $this->request->getPost('panel_name'));

        if ($fileId <= 0 || $invoiceId <= 0 || $labType <= 0) {
            return $this->response->setJSON(['update' => 0, 'error_text' => 'Required fields missing']);
        }

        $fileRow = $this->db->table('file_upload_data')
            ->where('id', $fileId)
            ->where('charge_id', $invoiceId)
            ->where('charge_type', $labType)
            ->get(1)
            ->getRowArray();

        if (empty($fileRow)) {
            return $this->response->setJSON(['update' => 0, 'error_text' => 'Report file not found']);
        }

        $fullPath = trim((string) ($fileRow['full_path'] ?? ''));
        $absolutePath = $this->resolveUploadAbsolutePath($fullPath);
        if ($absolutePath === '' || ! is_file($absolutePath)) {
            return $this->response->setJSON(['update' => 0, 'error_text' => 'File not accessible on server']);
        }

        $ocrText = $this->extractTextFromLabFile($absolutePath);
        if ($ocrText === '') {
            return $this->response->setJSON(['update' => 0, 'error_text' => 'OCR failed. Configure DIAGNOSIS_AI_OCR_ENDPOINT on your AI server.']);
        }

        $parsed = $this->parseLabValuesWithAi($ocrText, $panelName);
        if (empty($parsed['values']) || ! is_array($parsed['values'])) {
            $errorText = trim((string) ($parsed['error'] ?? ''));
            if ($errorText === '') {
                $errorText = 'AI parsing failed. Check AI endpoint/settings and try retry.';
            }

            return $this->response->setJSON(['update' => 0, 'error_text' => $errorText]);
        }

        $modelName = trim((string) ($parsed['model'] ?? ''));
        $rawResponse = (string) json_encode($parsed['raw'] ?? [], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $batchId = $this->insertLabAiBatch(
            $invoiceId,
            $labType,
            $fileId,
            $panelName,
            $modelName,
            $ocrText,
            $rawResponse,
            (string) ($parsed['provider'] ?? 'ai-server')
        );

        if ($batchId <= 0) {
            return $this->response->setJSON(['update' => 0, 'error_text' => 'Unable to store AI extraction batch']);
        }

        $storedCount = 0;
        foreach ($parsed['values'] as $item) {
            if (! is_array($item)) {
                continue;
            }

            $testName = trim((string) ($item['test_name'] ?? ''));
            if ($testName === '') {
                continue;
            }

            $ok = $this->db->table('lab_ai_extraction_values')->insert([
                'batch_id' => $batchId,
                'test_name' => $testName,
                'test_value' => trim((string) ($item['value'] ?? '')),
                'unit' => trim((string) ($item['unit'] ?? '')),
                'reference_range' => trim((string) ($item['reference_range'] ?? '')),
                'abnormal_flag' => trim((string) ($item['abnormal_flag'] ?? '')),
                'raw_line' => trim((string) ($item['raw_line'] ?? '')),
                'created_at' => Time::now('Asia/Kolkata')->toDateTimeString(),
                'updated_at' => Time::now('Asia/Kolkata')->toDateTimeString(),
            ]);

            if ($ok) {
                $storedCount++;
            }
        }

        $this->auditClinicalUpdate('lab_ai_extraction_batches', 'created', $batchId, null, [
            'invoice_id' => $invoiceId,
            'lab_type' => $labType,
            'file_upload_id' => $fileId,
            'stored_values' => $storedCount,
        ]);

        return $this->response->setJSON([
            'update' => 1,
            'error_text' => 'AI extracted ' . $storedCount . ' values. Doctor verification pending.',
            'ai_provider' => (string) ($parsed['provider'] ?? 'ai-server'),
            'ai_model' => $modelName,
            'batch_id' => $batchId,
            'stored_values' => $storedCount,
            'csrfName' => csrf_token(),
            'csrfHash' => csrf_hash(),
        ]);
    }

    public function aiExtractedValues($invoiceId, $labType)
    {
        $invoiceId = (int) $invoiceId;
        $labType = (int) $labType;

        if ($invoiceId <= 0 || $labType <= 0 || ! $this->db->tableExists('lab_ai_extraction_batches')) {
            return view('diagnosis/lab_ai_extracted_values', [
                'batch' => null,
                'values' => [],
            ]);
        }

        $batch = $this->db->table('lab_ai_extraction_batches')
            ->where('invoice_id', $invoiceId)
            ->where('lab_type', $labType)
            ->orderBy('id', 'DESC')
            ->get(1)
            ->getRowArray();

        $values = [];
        if (! empty($batch['id']) && $this->db->tableExists('lab_ai_extraction_values')) {
            $values = $this->db->table('lab_ai_extraction_values')
                ->where('batch_id', (int) $batch['id'])
                ->orderBy('id', 'ASC')
                ->get()
                ->getResultArray();
        }

        return view('diagnosis/lab_ai_extracted_values', [
            'batch' => $batch,
            'values' => $values,
        ]);
    }

    public function aiVerifyExtractedValues($batchId)
    {
        if (! $this->request->isAJAX()) {
            return $this->response->setJSON(['update' => 0, 'error_text' => 'Invalid request']);
        }

        $batchId = (int) $batchId;
        if ($batchId <= 0 || ! $this->db->tableExists('lab_ai_extraction_batches')) {
            return $this->response->setJSON(['update' => 0, 'error_text' => 'Invalid batch id']);
        }

        $user = function_exists('auth') ? auth()->user() : null;
        $verifiedBy = (string) ($user->id ?? 'system');

        $updated = $this->db->table('lab_ai_extraction_batches')
            ->where('id', $batchId)
            ->update([
                'doctor_verified' => 1,
                'verified_by' => $verifiedBy,
                'verified_at' => Time::now('Asia/Kolkata')->toDateTimeString(),
                'updated_at' => Time::now('Asia/Kolkata')->toDateTimeString(),
            ]);

        if (! $updated) {
            return $this->response->setJSON(['update' => 0, 'error_text' => 'Unable to verify batch']);
        }

        $this->auditClinicalUpdate('lab_ai_extraction_batches', 'doctor_verified', $batchId, 0, 1, $verifiedBy);

        return $this->response->setJSON([
            'update' => 1,
            'error_text' => 'Marked as doctor-verified',
            'csrfName' => csrf_token(),
            'csrfHash' => csrf_hash(),
        ]);
    }

    public function imagingAiDiagnosis($labReqId)
    {
        if (! $this->request->isAJAX()) {
            return $this->response->setJSON(['update' => 0, 'error_text' => 'Invalid request']);
        }

        $labReqId = (int) $labReqId;
        if ($labReqId <= 0) {
            return $this->response->setJSON(['update' => 0, 'error_text' => 'Invalid request id']);
        }

        $labRequest = $this->db->table('lab_request')
            ->where('id', $labReqId)
            ->get(1)
            ->getRowArray();

        if (empty($labRequest)) {
            return $this->response->setJSON(['update' => 0, 'error_text' => 'Imaging request not found']);
        }

        $labType = (int) ($labRequest['lab_type'] ?? 0);
        if (! $this->isRadiologyType($labType)) {
            return $this->response->setJSON(['update' => 0, 'error_text' => 'AI diagnosis is available for imaging only']);
        }

        if (! $this->db->tableExists('file_upload_data')) {
            return $this->response->setJSON(['update' => 0, 'error_text' => 'file_upload_data table not found']);
        }

        if (! $this->db->tableExists('lab_ai_extraction_batches')) {
            return $this->response->setJSON(['update' => 0, 'error_text' => 'AI batch table not found. Run migrations first.']);
        }

        $invoiceId = (int) ($labRequest['charge_id'] ?? 0);
        $studyName = trim((string) ($labRequest['report_name'] ?? 'Imaging Study'));
        $files = $this->findImagingFilesForRequest($invoiceId, $labType, $labReqId);

        if (empty($files)) {
            return $this->response->setJSON(['update' => 0, 'error_text' => 'No uploaded image/PDF found for this study']);
        }

        $fileIds = array_values(array_filter(array_map(static fn($row) => (int) ($row['id'] ?? 0), $files)));
        $this->updateImagingFileAiState($fileIds, 'processing', 'AI diagnosis is running');

        $ocrChunks = [];
        $visionImages = [];
        $sourceFiles = [];

        foreach ($files as $fileRow) {
            $absolutePath = $this->resolveUploadAbsolutePath((string) ($fileRow['full_path'] ?? ''));
            if ($absolutePath === '' || ! is_file($absolutePath)) {
                continue;
            }

            $fileName = (string) ($fileRow['orig_name'] ?? $fileRow['file_name'] ?? basename($absolutePath));
            $mime = $this->detectMimeType($absolutePath);
            $sourceFiles[] = [
                'id' => (int) ($fileRow['id'] ?? 0),
                'name' => $fileName,
                'scan_type' => (string) ($fileRow['scan_type'] ?? ''),
            ];

            $ocrText = trim($this->extractTextFromLabFile($absolutePath));
            if ($ocrText !== '') {
                $ocrChunks[] = 'FILE: ' . $fileName . "\n" . $ocrText;
            }

            $ext = strtolower(pathinfo($absolutePath, PATHINFO_EXTENSION));
            if ((str_starts_with($mime, 'image/') || $this->isDicomMimeOrExtension($mime, $ext)) && count($visionImages) < 4) {
                $visionImages[] = [
                    'abs_path' => $absolutePath,
                    'mime' => $mime,
                ];
            }
        }

        $patientName = trim((string) ($labRequest['patient_name'] ?? 'Unknown'));
        $patientAge = 0;
        $patientGender = 'Unknown';
        $patientId = (int) ($labRequest['patient_id'] ?? 0);
        if ($patientId > 0 && $this->db->tableExists('patient_master')) {
            $patient = $this->db->table('patient_master')
                ->select('gender, age, age_in_month, dob')
                ->where('id', $patientId)
                ->get(1)
                ->getRowArray();

            $genderRaw = (int) ($patient['gender'] ?? 0);
            $patientGender = $genderRaw === 1 ? 'Male' : ($genderRaw === 2 ? 'Female' : 'Unknown');

            $patientAge = (int) ($patient['age'] ?? 0);
            if ($patientAge <= 0) {
                $months = (int) ($patient['age_in_month'] ?? 0);
                if ($months > 0) {
                    $patientAge = max(1, (int) floor($months / 12));
                }
            }
            if ($patientAge <= 0) {
                $dob = trim((string) ($patient['dob'] ?? ''));
                if ($dob !== '' && $dob !== '0000-00-00') {
                    try {
                        $patientAge = (int) ((new \DateTime($dob))->diff(new \DateTime('today'))->y ?? 0);
                    } catch (\Throwable $e) {
                        $patientAge = 0;
                    }
                }
            }
        }

        $analysis = $this->generateImagingDiagnosisDraft($studyName, $ocrChunks, $visionImages, $patientName, $patientAge, $patientGender);
        if (($analysis['error'] ?? '') !== '') {
            $this->updateImagingFileAiState($fileIds, 'failed', (string) $analysis['error'], 1);
            return $this->response->setJSON(['update' => 0, 'error_text' => (string) $analysis['error']]);
        }

        $promptUsed = $this->buildImagingDiagnosisPrompt($studyName);

        $rawPayload = [
            'type' => 'imaging-ai-diagnosis',
            'request_id' => $labReqId,
            'invoice_id' => $invoiceId,
            'lab_type' => $labType,
            'study_name' => $studyName,
            'title' => (string) ($analysis['title'] ?? $studyName),
            'findings_html' => (string) ($analysis['findings_html'] ?? ''),
            'impression_html' => (string) ($analysis['impression_html'] ?? ''),
            'summary_text' => (string) ($analysis['summary_text'] ?? ''),
            'provider' => (string) ($analysis['provider'] ?? 'ai-server'),
            'model' => (string) ($analysis['model'] ?? ''),
            'prompt_used' => $promptUsed,
            'source_files' => $sourceFiles,
            'raw' => $analysis['raw'] ?? [],
        ];

        $ocrText = trim(implode("\n\n", $ocrChunks));
        $batchId = $this->insertLabAiBatch(
            $invoiceId,
            $labType,
            (int) ($fileIds[0] ?? 0),
            $studyName,
            (string) ($analysis['model'] ?? ''),
            $ocrText,
            (string) json_encode($rawPayload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            (string) ($analysis['provider'] ?? 'ai-server')
        );

        if ($batchId <= 0) {
            $this->updateImagingFileAiState($fileIds, 'failed', 'Unable to store AI diagnosis result', 1);
            return $this->response->setJSON(['update' => 0, 'error_text' => 'Unable to store AI diagnosis result']);
        }

        $this->updateImagingFileAiState($fileIds, 'completed', (string) ($analysis['summary_text'] ?? 'AI draft ready'));

        $this->auditClinicalUpdate('lab_ai_extraction_batches', 'created', $batchId, null, [
            'invoice_id' => $invoiceId,
            'lab_type' => $labType,
            'request_id' => $labReqId,
            'source_file_ids' => $fileIds,
            'mode' => 'imaging-ai-diagnosis',
        ]);

        $html = view('diagnosis/imaging_ai_result_modal', [
            'batch_id' => $batchId,
            'title' => (string) ($analysis['title'] ?? $studyName),
            'study_name' => $studyName,
            'findings_html' => (string) ($analysis['findings_html'] ?? ''),
            'impression_html' => (string) ($analysis['impression_html'] ?? ''),
            'summary_text' => (string) ($analysis['summary_text'] ?? ''),
            'provider' => (string) ($analysis['provider'] ?? 'ai-server'),
            'model' => (string) ($analysis['model'] ?? ''),
        ]);

        return $this->response->setJSON([
            'update' => 1,
            'error_text' => 'AI diagnosis draft is ready and stored.',
            'batch_id' => $batchId,
            'html' => $html,
            'findings_html' => (string) ($analysis['findings_html'] ?? ''),
            'impression_html' => (string) ($analysis['impression_html'] ?? ''),
            'summary_text' => (string) ($analysis['summary_text'] ?? ''),
            'csrfName' => csrf_token(),
            'csrfHash' => csrf_hash(),
        ]);
    }

    private function insertLabAiBatch(
        int $invoiceId,
        int $labType,
        int $fileId,
        string $panelName,
        string $modelName,
        string $ocrText,
        string $rawResponse,
        string $provider = 'ai-server'
    ): int {
        $ok = $this->db->table('lab_ai_extraction_batches')->insert([
            'invoice_id' => $invoiceId,
            'lab_type' => $labType,
            'file_upload_id' => $fileId,
            'panel_name' => $panelName,
            'ai_provider' => $provider,
            'model_name' => $modelName,
            'ocr_text' => $ocrText,
            'raw_response_json' => $rawResponse,
            'status' => 'completed',
            'doctor_verified' => 0,
            'created_at' => Time::now('Asia/Kolkata')->toDateTimeString(),
            'updated_at' => Time::now('Asia/Kolkata')->toDateTimeString(),
        ]);

        if (! $ok) {
            return 0;
        }

        return (int) $this->db->insertID();
    }

    private function resolveUploadAbsolutePath(string $fullPath): string
    {
        $fullPath = trim($fullPath);
        if ($fullPath === '') {
            return '';
        }

        if (is_file($fullPath)) {
            return $fullPath;
        }

        $normalized = str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $fullPath);
        if (is_file($normalized)) {
            return $normalized;
        }

        $fileName = basename($normalized);
        $candidates = [
            ROOTPATH . 'public' . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . $fileName,
            WRITEPATH . 'uploads' . DIRECTORY_SEPARATOR . $fileName,
        ];

        foreach ($candidates as $candidate) {
            if (is_file($candidate)) {
                return $candidate;
            }
        }

        return '';
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    protected function findImagingFilesForRequest(int $invoiceId, int $labType, int $labReqId): array
    {
        if (($invoiceId <= 0 && $labReqId <= 0) || ! $this->db->tableExists('file_upload_data')) {
            return [];
        }

        $fields = $this->db->getFieldNames('file_upload_data');
        $hasRepoId = in_array('repo_id', $fields, true);

        $builder = $this->db->table('file_upload_data')
            ->where('isdelete', 0);

        if ($labReqId > 0 && $hasRepoId && $invoiceId > 0) {
            $builder->groupStart()
                ->where('repo_id', $labReqId)
                ->orGroupStart()
                    ->where('charge_id', $invoiceId)
                    ->where('charge_type', $labType)
                ->groupEnd()
            ->groupEnd();
        } elseif ($labReqId > 0 && $hasRepoId) {
            $builder->where('repo_id', $labReqId);
        } elseif ($invoiceId > 0) {
            $builder->where('charge_id', $invoiceId);
            if ($labType > 0) {
                $builder->where('charge_type', $labType);
            }
        }

        return $builder->orderBy('id', 'DESC')->get()->getResultArray();
    }

    private function updateImagingFileAiState(array $fileIds, string $status, string $message = '', int $alertFlag = 0): void
    {
        $fileIds = array_values(array_filter(array_map('intval', $fileIds)));
        if (empty($fileIds) || ! $this->db->tableExists('file_upload_data')) {
            return;
        }

        $fields = $this->db->getFieldNames('file_upload_data');
        $update = [];
        if (in_array('ai_status', $fields, true)) {
            $update['ai_status'] = $status;
        }
        if (in_array('ai_alert_text', $fields, true)) {
            $update['ai_alert_text'] = $message !== '' ? mb_substr($message, 0, 255) : null;
        }
        if (in_array('ai_alert_flag', $fields, true)) {
            $update['ai_alert_flag'] = $alertFlag > 0 ? 1 : 0;
        }

        if ($update === []) {
            return;
        }

        $this->db->table('file_upload_data')->whereIn('id', $fileIds)->update($update);
    }

    private function buildUploadPublicUrl(string $fullPath): string
    {
        $normalized = str_replace('\\', '/', trim($fullPath));
        if ($normalized === '') {
            return '';
        }

        $publicPos = stripos($normalized, '/public/');
        if ($publicPos !== false) {
            return base_url(substr($normalized, $publicPos + 8));
        }

        $uploadsPos = stripos($normalized, 'uploads/');
        if ($uploadsPos !== false) {
            return base_url(substr($normalized, $uploadsPos));
        }

        return '';
    }

    private function buildVisionImagePayload(string $absolutePath, string $mime): string
    {
        $bytes = @file_get_contents($absolutePath);
        if ($bytes === false || $bytes === '') {
            return '';
        }

        return 'data:' . $mime . ';base64,' . base64_encode($bytes);
    }

    /**
     * @param array<int, string> $ocrChunks
     * @param array<int, array<string, mixed>> $visionImages
     * @return array<string, mixed>
     */
    private function generateImagingDiagnosisDraft(string $studyName, array $ocrChunks, array $visionImages, string $patientName = 'Unknown', int $patientAge = 0, string $patientGender = 'Unknown'): array
    {
        if ($visionImages === []) {
            return [
                'error' => 'No image available for AI diagnosis.',
            ];
        }

        $firstImagePath = (string) ($visionImages[0]['abs_path'] ?? '');
        $firstImageMime = (string) ($visionImages[0]['mime'] ?? 'image/jpeg');
        if ($firstImagePath === '' || ! is_file($firstImagePath)) {
            return [
                'error' => 'Image file not found on server for AI diagnosis.',
            ];
        }

        $response = $this->callAiServerDiagnosis($studyName, $firstImagePath, $firstImageMime, $patientName, $patientAge, $patientGender);
        if (($response['error'] ?? '') !== '') {
            return $response;
        }

        $report = $response['report'] ?? [];
        $technique = $this->normalizeAiTextValue($report['Technique'] ?? $studyName, $studyName);
        $impression = $this->normalizeAiTextValue($report['Impression'] ?? 'AI diagnosis draft prepared.', 'AI diagnosis draft prepared.');

        $findings = $report['Findings'] ?? [];
        $narrative = '';
        $labels = [];
        $ocrText = [];
        if (is_array($findings)) {
            $narrative = $this->normalizeAiTextValue($findings['Narrative'] ?? '', '');
            $labels = $this->normalizeAiListValue($findings['Labels'] ?? []);
            $ocrText = $this->normalizeAiListValue($findings['OCR Text'] ?? []);
        } else {
            $narrative = $this->normalizeAiTextValue($findings, '');
        }

        $labelHtml = '';
        if ($labels !== []) {
            $safeLabels = array_slice(array_map(static fn($x) => trim((string) $x), $labels), 0, 8);
            $safeLabels = array_values(array_filter($safeLabels, static fn($x) => $x !== ''));
            if ($safeLabels !== []) {
                $labelHtml = '<p><strong>Detected labels:</strong> ' . esc(implode(', ', $safeLabels)) . '</p>';
            }
        }

        $ocrHtml = '';
        if ($ocrText !== []) {
            $ocrFirst = trim((string) ($ocrText[0] ?? ''));
            if ($ocrFirst !== '') {
                $ocrHtml = '<p><strong>OCR notes:</strong> ' . nl2br(esc(mb_substr($ocrFirst, 0, 1500))) . '</p>';
            }
        }

        $findingsHtml = '<p><strong>Technique:</strong> ' . esc($technique) . '</p>';
        if ($narrative !== '') {
            $paragraphs = preg_split('/\R{2,}|\n/u', $narrative) ?: [];
            $paragraphs = array_values(array_filter(array_map(static fn($item) => trim((string) $item), $paragraphs), static fn($item) => $item !== ''));
            if ($paragraphs === []) {
                $findingsHtml .= '<p>' . nl2br(esc($narrative)) . '</p>';
            } else {
                foreach ($paragraphs as $paragraph) {
                    $findingsHtml .= '<p>' . esc($paragraph) . '</p>';
                }
            }
        } else {
            $findingsHtml .= $labelHtml . $ocrHtml;
        }

        return [
            'provider' => (string) ($response['provider'] ?? 'ai-server'),
            'model' => (string) ($response['model'] ?? 'ai-server-diagnosis'),
            'title' => trim((string) ($studyName !== '' ? $studyName : ($technique !== '' ? $technique : 'Imaging Study'))),
            'findings_html' => $findingsHtml,
            'impression_html' => '<p>' . esc($impression) . '</p>',
            'summary_text' => mb_substr($impression !== '' ? $impression : 'AI diagnosis draft prepared.', 0, 220),
            'raw' => $response['raw'] ?? [],
            'error' => '',
        ];
    }

    /**
     * @param mixed $value
     */
    private function normalizeAiTextValue($value, string $fallback = ''): string
    {
        if (is_string($value)) {
            $text = trim($value);
            return $text !== '' ? $text : trim($fallback);
        }

        if (is_scalar($value)) {
            $text = trim((string) $value);
            return $text !== '' ? $text : trim($fallback);
        }

        if (is_array($value)) {
            $chunks = [];
            array_walk_recursive($value, static function ($item) use (&$chunks): void {
                if (is_scalar($item)) {
                    $text = trim((string) $item);
                    if ($text !== '') {
                        $chunks[] = $text;
                    }
                }
            });

            if ($chunks !== []) {
                return trim(implode(' ', array_slice($chunks, 0, 8)));
            }
        }

        return trim($fallback);
    }

    /**
     * @param mixed $value
     * @return array<int, string>
     */
    private function normalizeAiListValue($value): array
    {
        if (is_string($value)) {
            $text = trim($value);
            return $text !== '' ? [$text] : [];
        }

        if (is_scalar($value)) {
            $text = trim((string) $value);
            return $text !== '' ? [$text] : [];
        }

        if (! is_array($value)) {
            return [];
        }

        $items = [];
        array_walk_recursive($value, static function ($item) use (&$items): void {
            if (is_scalar($item)) {
                $text = trim((string) $item);
                if ($text !== '') {
                    $items[] = $text;
                }
            }
        });

        return array_slice($items, 0, 20);
    }

    private function extractTextFromLabFile(string $absolutePath): string
    {
        return $this->extractTextWithAiServerOcr($absolutePath);
    }

    private function extractTextWithAiServerOcr(string $absolutePath): string
    {
        $endpoint = rtrim($this->readSetting('DIAGNOSIS_AI_OCR_ENDPOINT'), '/');
        if ($endpoint === '') {
            return '';
        }

        $mime = $this->detectMimeType($absolutePath);
        if (! str_starts_with($mime, 'image/')) {
            return '';
        }

        try {
            $client = service('curlrequest', $this->httpOptions());
            $headers = [
                'Accept' => 'application/json',
            ];

            $token = trim($this->readSetting('DIAGNOSIS_AI_PARSE_TOKEN'));
            if ($token !== '') {
                $headers['Authorization'] = 'Bearer ' . $token;
            }

            $curlFile = new \CURLFile($absolutePath, $mime, basename($absolutePath));
            $response = $client->post($endpoint, [
                'headers' => $headers,
                'multipart' => [
                    'file' => $curlFile,
                ],
            ]);

            if ($response->getStatusCode() < 200 || $response->getStatusCode() >= 300) {
                return '';
            }

            $decoded = json_decode((string) $response->getBody(), true);
            if (! is_array($decoded)) {
                return '';
            }

            foreach (['ocr_text', 'text', 'extracted_text'] as $key) {
                $value = trim((string) ($decoded[$key] ?? ''));
                if ($value !== '') {
                    return $value;
                }
            }
        } catch (\Throwable $e) {
            return '';
        }

        return '';
    }


    /**
     * @return array<string, mixed>
     */
    private function parseLabValuesWithAi(string $ocrText, string $panelName): array
    {
        $external = $this->parseLabValuesWithExternalService($ocrText, $panelName);
        if (! empty($external['values']) && is_array($external['values'])) {
            return $external;
        }
        $externalError = trim((string) ($external['error'] ?? ''));
        return [
            'provider' => 'none',
            'model' => '',
            'values' => [],
            'raw' => [],
            'error' => $externalError !== '' ? $externalError : 'AI parse failed. Configure DIAGNOSIS_AI_PARSE_ENDPOINT on your AI server.',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function callAiServerDiagnosis(string $studyName, string $filePath, string $mime = 'image/jpeg', string $patientName = 'Unknown', int $patientAge = 0, string $patientGender = 'Unknown'): array
    {
        $base = $this->resolveAiServerBaseUrl();
        if ($base === '') {
            return [
                'error' => 'AI server URL is missing. Configure DIAGNOSIS_AI_SERVER_URL or set parse/OCR endpoint in AI Settings.',
            ];
        }

        if (! is_file($filePath)) {
            return [
                'error' => 'Image file not found: ' . basename($filePath),
            ];
        }

        $isDicom = $this->isDicomMimeOrExtension($mime, strtolower(pathinfo($filePath, PATHINFO_EXTENSION)));
        if ($isDicom) {
            $ext = 'dcm';
        } else {
            $ext = str_contains($mime, 'png') ? 'png' : (str_contains($mime, 'webp') ? 'webp' : 'jpg');
        }
        $token = trim($this->readSetting('DIAGNOSIS_AI_PARSE_TOKEN'));
        $headers = ['Accept' => 'application/json'];
        if ($token !== '') {
            $headers['Authorization'] = 'Bearer ' . $token;
        }

        $url = $base . '/diagnosis';
        $prompt = $this->buildImagingDiagnosisPrompt($studyName);
        $attempts = $this->aiMaxRetries();
        $lastError = 'AI server diagnosis request failed.';

        for ($attempt = 1; $attempt <= $attempts; $attempt++) {
            try {
                $client = service('curlrequest', $this->httpOptions());
                $uploadMime = $isDicom ? 'application/dicom' : $mime;
                $curlFile = new \CURLFile($filePath, $uploadMime, 'study.' . $ext);
                $response = $client->post($url, [
                    'headers' => $headers,
                    'multipart' => [
                        'file'               => $curlFile,
                        'patient_name'       => $patientName !== '' ? $patientName : 'Unknown',
                        'patient_age'        => (string) max(0, $patientAge),
                        'patient_gender'     => $patientGender !== '' ? $patientGender : 'Unknown',
                        'clinical_indication' => $studyName !== '' ? $studyName : 'Imaging study',
                        'report_prompt'      => $prompt,
                    ],
                ]);

                $status = $response->getStatusCode();
                $body = (string) $response->getBody();
                if ($status < 200 || $status >= 300) {
                    $lastError = 'AI server HTTP ' . $status . ': ' . mb_substr($body, 0, 180);
                    continue;
                }

                $decoded = json_decode($body, true);
                if (! is_array($decoded)) {
                    $lastError = 'AI server returned non-JSON response.';
                    continue;
                }

                $report = $decoded['diagnosis_report'] ?? null;
                if (! is_array($report)) {
                    $lastError = trim((string) ($decoded['detail'] ?? 'AI server response missing diagnosis_report.'));
                    continue;
                }

                return [
                    'provider' => 'ai-server',
                    'model' => 'python-fastapi',
                    'report' => $report,
                    'raw' => $decoded,
                    'error' => '',
                ];
            } catch (\Throwable $e) {
                $lastError = $e->getMessage() !== '' ? $e->getMessage() : 'AI server request timeout/error.';
            }
        }

        return [
            'error' => $lastError,
        ];
    }

    private function buildImagingDiagnosisPrompt(string $studyName): string
    {
        $template = trim($this->readSetting('DIAGNOSIS_AI_IMAGING_PROMPT'));
        if ($template === '') {
            $template = "Generate a radiology report in concise clinical style.\n"
                . "Use this structure exactly:\n"
                . "1) Findings Draft\n"
                . "2) Technique\n"
                . "3) Impression Draft\n\n"
                . "Include checks for lungs/pleura, mediastinum/heart size, diaphragm/costophrenic angles, bones/soft tissue, and lines/tubes/devices if present.\n"
                . "If a structure is normal, explicitly state it as normal.\n"
                . "Do not mention AI. Keep output clinically readable for doctors.\n"
                . "Study Name: {study_name}";
        }

        $name = trim($studyName) !== '' ? trim($studyName) : 'Imaging study';
        $prompt = str_replace(['{study_name}', '{{study_name}}'], $name, $template);

        return trim($prompt);
    }

    private function resolveAiServerBaseUrl(): string
    {
        $base = rtrim($this->readSetting('DIAGNOSIS_AI_SERVER_URL'), '/');
        if ($base !== '') {
            return $base;
        }

        $candidateUrls = [
            trim((string) $this->readSetting('DIAGNOSIS_AI_PARSE_ENDPOINT')),
            trim((string) $this->readSetting('DIAGNOSIS_AI_OCR_ENDPOINT')),
        ];

        foreach ($candidateUrls as $url) {
            if ($url === '') {
                continue;
            }

            $parts = @parse_url($url);
            if (! is_array($parts) || empty($parts['scheme']) || empty($parts['host'])) {
                continue;
            }

            $base = (string) $parts['scheme'] . '://' . (string) $parts['host'];
            if (! empty($parts['port'])) {
                $base .= ':' . (int) $parts['port'];
            }

            return rtrim($base, '/');
        }

        return '';
    }

    /**
     * @return array<string, mixed>
     */
    private function parseLabValuesWithExternalService(string $ocrText, string $panelName): array
    {
        $endpoint = rtrim($this->readSetting('DIAGNOSIS_AI_PARSE_ENDPOINT'), '/');
        if ($endpoint === '') {
            return [
                'provider' => 'external',
                'model' => '',
                'values' => [],
                'raw' => [],
                'error' => '',
            ];
        }

        $token = trim($this->readSetting('DIAGNOSIS_AI_PARSE_TOKEN'));
        $headers = [
            'Content-Type' => 'application/json',
            'Accept' => 'application/json',
        ];
        if ($token !== '') {
            $headers['Authorization'] = 'Bearer ' . $token;
        }

        $attempts = $this->aiMaxRetries();
        $lastError = 'External AI service request failed.';

        for ($attempt = 1; $attempt <= $attempts; $attempt++) {
            try {
                $client = service('curlrequest', $this->httpOptions());
                $response = $client->post($endpoint, [
                    'headers' => $headers,
                    'json' => [
                        'ocr_text' => mb_substr($ocrText, 0, 20000),
                        'panel_name' => $panelName,
                    ],
                ]);

                if ($response->getStatusCode() >= 200 && $response->getStatusCode() < 300) {
                    $decoded = json_decode((string) $response->getBody(), true);
                    if (! is_array($decoded)) {
                        $lastError = 'External AI response is not valid JSON.';
                        continue;
                    }

                    $values = $decoded['values'] ?? null;
                    if (! is_array($values)) {
                        $lastError = trim((string) ($decoded['error'] ?? 'External AI response missing values array.'));
                        continue;
                    }

                    return [
                        'provider' => (string) ($decoded['provider'] ?? 'external'),
                        'model' => (string) ($decoded['model'] ?? 'external-ai'),
                        'values' => $values,
                        'raw' => $decoded,
                        'error' => '',
                    ];
                }

                $lastError = 'External AI HTTP ' . $response->getStatusCode();
            } catch (\Throwable $e) {
                $lastError = $e->getMessage() !== '' ? $e->getMessage() : 'External AI request timeout/error.';
            }
        }

        return [
            'provider' => 'external',
            'model' => '',
            'values' => [],
            'raw' => [],
            'error' => $lastError,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function httpOptions(): array
    {
        $timeout = $this->aiTimeoutSeconds();
        $options = [
            'timeout' => $timeout,
            'http_errors' => false,
        ];

        if (defined('ENVIRONMENT') && in_array((string) ENVIRONMENT, ['development', 'testing'], true)) {
            $options['verify'] = false;
        }

        return $options;
    }

    private function aiTimeoutSeconds(): int
    {
        $timeout = (int) $this->readSetting('DIAGNOSIS_AI_TIMEOUT_SECONDS');
        if ($timeout <= 0) {
            $timeout = 45;
        }

        if ($timeout > 180) {
            $timeout = 180;
        }

        return $timeout;
    }

    private function aiMaxRetries(): int
    {
        $retries = (int) $this->readSetting('DIAGNOSIS_AI_RETRY_ATTEMPTS');
        if ($retries <= 0) {
            $retries = 2;
        }

        if ($retries > 5) {
            $retries = 5;
        }

        return $retries;
    }

    private function readSetting(string $name): string
    {
        if (defined($name)) {
            $value = trim((string) constant($name));
            if ($value !== '') {
                return $value;
            }
        }

        if (! $this->db->tableExists('hospital_setting')) {
            return '';
        }

        $row = $this->db->table('hospital_setting')
            ->select('s_value')
            ->where('s_name', $name)
            ->get(1)
            ->getRowArray();

        return trim((string) ($row['s_value'] ?? ''));
    }

    private function detectMimeType(string $path): string
    {
        $mime = '';
        if (function_exists('mime_content_type')) {
            $mime = (string) @mime_content_type($path);
        }

        if ($mime === '') {
            $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
            $map = [
                'jpg' => 'image/jpeg',
                'jpeg' => 'image/jpeg',
                'png' => 'image/png',
                'webp' => 'image/webp',
                'bmp' => 'image/bmp',
                'gif' => 'image/gif',
                'pdf' => 'application/pdf',
                'dcm' => 'application/dicom',
                'dicom' => 'application/dicom',
            ];
            $mime = $map[$ext] ?? 'application/octet-stream';
        }

        if ($mime === 'application/octet-stream') {
            $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
            if (in_array($ext, ['dcm', 'dicom'], true)) {
                return 'application/dicom';
            }
        }

        return $mime;
    }

    private function isDicomMimeOrExtension(string $mime, string $ext): bool
    {
        $mime = strtolower(trim($mime));
        $ext = strtolower(trim($ext));

        if (in_array($ext, ['dcm', 'dicom'], true)) {
            return true;
        }

        return str_contains($mime, 'dicom');
    }

    /**
     * @return array<string, mixed>
     */
    private function callAiServerDicomPreview(string $filePath, string $mime = 'application/dicom'): array
    {
        $base = $this->resolveAiServerBaseUrl();
        if ($base === '') {
            return [
                'error' => 'AI server URL is missing for DICOM preview.',
            ];
        }

        if (! is_file($filePath)) {
            return [
                'error' => 'DICOM file not found on server.',
            ];
        }

        $token = trim($this->readSetting('DIAGNOSIS_AI_PARSE_TOKEN'));
        $headers = ['Accept' => 'image/*'];
        if ($token !== '') {
            $headers['Authorization'] = 'Bearer ' . $token;
        }

        $url = $base . '/dicom-preview';
        $attempts = $this->aiMaxRetries();
        $lastError = 'DICOM preview request failed.';

        for ($attempt = 1; $attempt <= $attempts; $attempt++) {
            try {
                $client = service('curlrequest', $this->httpOptions());
                $curlFile = new \CURLFile($filePath, 'application/dicom', basename($filePath));
                $response = $client->post($url, [
                    'headers' => $headers,
                    'multipart' => [
                        'file' => $curlFile,
                    ],
                ]);

                $status = $response->getStatusCode();
                $body = (string) $response->getBody();
                if ($status < 200 || $status >= 300) {
                    $lastError = 'AI server HTTP ' . $status . ': ' . mb_substr($body, 0, 180);
                    continue;
                }

                $contentType = strtolower(trim((string) $response->getHeaderLine('Content-Type')));
                if (! str_starts_with($contentType, 'image/')) {
                    $lastError = 'AI server did not return image data for DICOM preview.';
                    continue;
                }

                return [
                    'bytes' => $body,
                    'mime' => $contentType,
                    'error' => '',
                ];
            } catch (\Throwable $e) {
                $lastError = $e->getMessage() !== '' ? $e->getMessage() : 'DICOM preview service timeout/error.';
            }
        }

        return [
            'error' => $lastError,
        ];
    }

    public function selectLabRadiology($invoiceId, $labType)
    {
        return $this->selectLabInvoicePath((int) $invoiceId, (int) $labType);
    }

    private function enqueueLabReportSync(int $labReqId, string $eventType): void
    {
        try {
            if (! $this->db->tableExists('bridge_sync_queue')) {
                return;
            }

            $labReq = $this->db->table('lab_request')
                ->select('id, patient_id, patient_name, lab_type, charge_id, status, reported_time')
                ->where('id', $labReqId)
                ->get(1)
                ->getRow();

            if (! $labReq) {
                return;
            }

            $patientId = (int) ($labReq->patient_id ?? 0);
            $abhaId    = '';

            if ($patientId > 0) {
                $patientFields = $this->db->getFieldNames('patient_master') ?? [];
                $abhaColumns = [];
                foreach (['abha_id', 'abha_no', 'abha_address', 'abha'] as $field) {
                    if (in_array($field, $patientFields, true)) {
                        $abhaColumns[] = $field;
                    }
                }

                $patient = null;
                if (! empty($abhaColumns)) {
                    $patient = $this->db->table('patient_master')
                        ->select(implode(',', $abhaColumns))
                        ->where('id', $patientId)
                        ->get(1)
                        ->getRow();
                }

                if ($patient) {
                    $rawAbha = '';
                    $abhaAddress = '';
                    foreach (['abha_address', 'abha_id', 'abha_no', 'abha'] as $f) {
                        $val = trim((string) ($patient->{$f} ?? ''));
                        if ($val === '') {
                            continue;
                        }
                        if ($abhaAddress === '' && str_contains($val, '@')) {
                            $abhaAddress = $val;
                            continue;
                        }
                        $digits = preg_replace('/\D/', '', $val);
                        if ($rawAbha === '' && strlen($digits) === 14) {
                            $rawAbha = $digits;
                        }
                    }
                    $abhaId = $rawAbha !== '' ? $rawAbha : $abhaAddress;
                }
            }

            $payload = [
                'lab_req_id'    => $labReqId,
                'patient_id'    => $patientId,
                'patient_name'  => (string) ($labReq->patient_name ?? ''),
                'abha_id'       => $abhaId,
                'lab_type'      => (int) ($labReq->lab_type ?? 0),
                'invoice_id'    => (int) ($labReq->charge_id ?? 0),
                'report_status' => (int) ($labReq->status ?? 0),
                'reported_time' => (string) ($labReq->reported_time ?? ''),
                'updated_at'    => date('Y-m-d H:i:s'),
            ];

            $bridgeSync = new BridgeSyncService();
            $bridgeSync->enqueue($eventType, $payload, 'lab_request', (string) $labReqId);

            $cleanDigits = preg_replace('/\D/', '', $abhaId);
            $hasValidAbha = ($cleanDigits !== '' && strlen($cleanDigits) === 14)
                || (str_contains($abhaId, '@') && preg_match('/^[a-zA-Z0-9.\-_]{3,}@[a-zA-Z]{3,}$/', $abhaId) === 1);

            // Create ABDM work tasks for verified/finalized reports so staff can submit them.
            if ((int) ($labReq->status ?? 0) >= 2 && $hasValidAbha) {
                if (strlen($cleanDigits) === 14) {
                    $abhaId = $cleanDigits;
                }
                $taskType = $this->isRadiologyType((int) ($labReq->lab_type ?? 0))
                    ? 'radiology_report_publish'
                    : 'lab_report_publish';

                $taskService = new AbdmWorkTaskService();
                $taskService->createOrRefreshTask(
                    $taskType,
                    'diagnosis',
                    'lab_request',
                    (string) $labReqId,
                    $patientId,
                    (string) ($labReq->patient_name ?? ''),
                    $abhaId,
                    'submit',
                    [
                        'lab_type' => (int) ($labReq->lab_type ?? 0),
                        'invoice_id' => (int) ($labReq->charge_id ?? 0),
                        'trigger' => $eventType,
                    ]
                );

                // Auto-push diagnostic report to ABDM if patient has ABHA (fail-safe)
                try {
                    \App\Controllers\AbdmGateway::autoPushRecord('diagnostic_report', (int) $labReqId, (int) $patientId);
                } catch (\Throwable $pushEx) {
                    log_message('warning', '[ABDM] enqueueLabReportSync auto-push failed for lab_req ' . $labReqId . ': ' . $pushEx->getMessage());
                }
            }
        } catch (\Throwable $e) {
            log_message('error', '[ABDM] enqueueLabReportSync failed for lab_req ' . $labReqId . ': ' . $e->getMessage());
        }
    }
}