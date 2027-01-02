#!/usr/bin/env php
<?php
/**
 * E-Atria Multi-Tenant HMIS Background AI Agent (Zero-Dependency PHP 8.3 Edition).
 *
 * Works identically on CentOS 7 / CentOS 8 / RHEL / Ubuntu servers without needing Python 3.
 * Reads `/etc/eatria-hms-agent/instances.json`, auto-discovers each HMIS instance's `.env`,
 * digitizes waiting OPD patients' scanned documents (with SHA-256 deduplication + GD JPEG compression),
 * and maintains `patient_document_structured` + `patient_ai_clinical_memory`.
 *
 * CLI Usage:
 *   php83 agent_daemon.php daemon
 *   php83 agent_daemon.php status
 *   php83 agent_daemon.php add /var/www/html/hms_ci4/devsofttech_hms_ci4
 *   php83 agent_daemon.php prewarm /var/www/html/hms_ci4/devsofttech_hms_ci4 <patient_id> [limit]
 */

declare(strict_types=1);

const CONFIG_PATH = '/etc/eatria-hms-agent/instances.json';
const POLL_SECONDS = 3;
const MAX_FILES_PER_CYCLE = 3;

function logMsg(string $level, string $msg): void
{
    fwrite(STDOUT, date('Y-m-d H:i:s') . " [{$level}] {$msg}\n");
    @fflush(STDOUT);
}

function loadInstances(): array
{
    if (! is_file(CONFIG_PATH)) {
        return [];
    }
    $data = json_decode((string) file_get_contents(CONFIG_PATH), true);
    if (is_array($data) && isset($data['instances']) && is_array($data['instances'])) {
        return array_values(array_filter(array_map('strval', $data['instances'])));
    }
    return [];
}

function saveInstances(array $instances): void
{
    $dir = dirname(CONFIG_PATH);
    if (! is_dir($dir)) {
        @mkdir($dir, 0755, true);
    }
    file_put_contents(CONFIG_PATH, json_encode(['instances' => array_values(array_unique($instances))], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . "\n");
}

function parseEnvFile(string $envFile): array
{
    $out = [];
    if (! is_file($envFile)) {
        return $out;
    }
    foreach (file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [] as $line) {
        $line = trim($line);
        if ($line === '' || $line[0] === '#' || strpos($line, '=') === false) {
            continue;
        }
        [$k, $v] = explode('=', $line, 2);
        $out[trim($k)] = trim($v, " \t\r\n\"'");
    }
    return $out;
}

function loadHmisConfig(string $projectDir): array
{
    $root = rtrim(realpath($projectDir) ?: $projectDir, '/');
    $env = parseEnvFile($root . '/.env');
    $host = $env['database.default.hostname'] ?? '127.0.0.1';
    if (strtolower($host) === 'localhost') {
        $host = '127.0.0.1';
    }
    return [
        'project_dir'      => $root,
        'name'             => basename($root),
        'db_host'          => $host,
        'db_port'          => (int) ($env['database.default.DBPort'] ?? 3306),
        'db_name'          => (string) ($env['database.default.database'] ?? ''),
        'db_user'          => (string) ($env['database.default.username'] ?? 'root'),
        'db_pass'          => (string) ($env['database.default.password'] ?? ''),
        'env_ai_url'       => rtrim((string) ($env['EATRIA_AI_GATEWAY_URL'] ?? ''), '/'),
        'env_bridge_token' => trim((string) ($env['EATRIA_BRIDGE_TOKEN'] ?? $env['ABDM_BRIDGE_TOKEN'] ?? '')),
    ];
}

function openDb(array $cfg): mysqli
{
    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
    $db = new mysqli($cfg['db_host'], $cfg['db_user'], $cfg['db_pass'], $cfg['db_name'], (int) $cfg['db_port']);
    $db->set_charset('utf8mb4');
    return $db;
}

function tableExists(mysqli $db, string $table): bool
{
    $t = $db->real_escape_string($table);
    $res = $db->query("SHOW TABLES LIKE '{$t}'");
    return $res && $res->num_rows > 0;
}

function getColumns(mysqli $db, string $table): array
{
    $cols = [];
    $res = $db->query("SHOW COLUMNS FROM `{$table}`");
    while ($res && $row = $res->fetch_assoc()) {
        $cols[] = (string) $row['Field'];
    }
    return $cols;
}

function resolveGatewayCreds(mysqli $db, array $cfg): array
{
    $settings = [];
    if (tableExists($db, 'hospital_setting')) {
        $res = $db->query("SELECT s_name, s_value FROM hospital_setting WHERE s_name IN ('DIAGNOSIS_AI_SERVER_URL','EATRIA_BRIDGE_TOKEN','ABDM_BRIDGE_TOKEN','DIAGNOSIS_AI_PARSE_TOKEN')");
        while ($res && $r = $res->fetch_assoc()) {
            $k = trim((string) ($r['s_name'] ?? ''));
            $v = trim((string) ($r['s_value'] ?? ''));
            if ($k !== '' && $v !== '') {
                $settings[$k] = $v;
            }
        }
    }

    $aiUrl = rtrim($settings['DIAGNOSIS_AI_SERVER_URL'] ?? '', '/');
    if ($aiUrl === '' || strpos($aiUrl, '139.59.13.39') !== false) {
        $aiUrl = $cfg['env_ai_url'] !== '' ? $cfg['env_ai_url'] : 'https://ai.e-atria.net';
    }

    $token = $settings['EATRIA_BRIDGE_TOKEN']
        ?? $settings['ABDM_BRIDGE_TOKEN']
        ?? ($cfg['env_bridge_token'] !== '' ? $cfg['env_bridge_token'] : null)
        ?? ($settings['DIAGNOSIS_AI_PARSE_TOKEN'] ?? '');

    return ['ai_url' => rtrim($aiUrl, '/'), 'token' => trim((string) $token)];
}

function resolveScanFile(string $projectDir, string $storedPath): ?string
{
    $raw = str_replace('\\', '/', trim($storedPath));
    if ($raw === '') {
        return null;
    }

    $candidates = [];
    if ($raw[0] === '/') {
        $candidates[] = $raw;
    }

    $rel = ltrim($raw, '/');
    foreach (['/uploads/', '/uploads1/', '/uploads2/', '/uploads3/'] as $marker) {
        $pos = strpos($raw, $marker);
        if ($pos !== false) {
            $rel = ltrim(substr($raw, $pos), '/');
            break;
        }
    }

    $candidates[] = $projectDir . '/public/' . $rel;
    $candidates[] = $projectDir . '/' . $rel;
    $candidates[] = $projectDir . '/writable/' . $rel;
    $base = basename($rel);
    foreach (['uploads', 'uploads1', 'uploads2', 'uploads3'] as $uDir) {
        $candidates[] = $projectDir . '/public/' . $uDir . '/' . $base;
    }

    foreach ($candidates as $c) {
        if (is_file($c) && filesize($c) > 0) {
            return $c;
        }
    }
    return null;
}

function compressImageToTempJpeg(string $filePath): ?string
{
    if (! function_exists('imagecreatefromstring')) {
        return null;
    }
    $bytes = @file_get_contents($filePath);
    if ($bytes === false || $bytes === '') {
        return null;
    }
    $img = @imagecreatefromstring($bytes);
    if (! $img) {
        return null;
    }
    $w = imagesx($img);
    $h = imagesy($img);
    $maxDim = 1280;
    if ($w > $maxDim || $h > $maxDim) {
        $scale = $maxDim / max($w, $h);
        $nw = max(1, (int) round($w * $scale));
        $nh = max(1, (int) round($h * $scale));
        $dst = imagecreatetruecolor($nw, $nh);
        imagecopyresampled($dst, $img, 0, 0, 0, 0, $nw, $nh, $w, $h);
        imagedestroy($img);
        $img = $dst;
    }
    $tmp = tempnam(sys_get_temp_dir(), 'eatria_scan_') . '.jpg';
    imagejpeg($img, $tmp, 75);
    imagedestroy($img);
    return $tmp;
}

function callGatewayExtract(array $gw, string $ocrText, ?string $uploadFilePath, string $mime, string $docDate, string $docHint): ?array
{
    if ($gw['token'] === '') {
        return null;
    }
    $ch = curl_init($gw['ai_url'] . '/v1/document/extract-structured');
    $post = [
        'ocr_text' => $ocrText,
        'doc_date' => $docDate,
        'doc_hint' => $docHint,
    ];
    if ($uploadFilePath !== null && is_file($uploadFilePath)) {
        $post['file'] = new CURLFile($uploadFilePath, $mime, basename($uploadFilePath));
    }
    curl_setopt_array($ch, [
        CURLOPT_POST           => true,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => 45,
        CURLOPT_HTTPHEADER     => [
            'Authorization: Bearer ' . $gw['token'],
            'Accept: application/json',
        ],
        CURLOPT_POSTFIELDS     => $post,
    ]);
    $body = curl_exec($ch);
    $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    if ($body === false || $code < 200 || $code >= 300) {
        logMsg('WARN', "Gateway extract HTTP {$code}: " . substr((string) $body, 0, 180));
        return null;
    }
    $dec = json_decode((string) $body, true);
    return is_array($dec) ? $dec : null;
}

function callGatewayBuildMemory(array $gw, array $payload): ?array
{
    if ($gw['token'] === '') {
        return null;
    }
    $ch = curl_init($gw['ai_url'] . '/v1/patient/build-memory');
    curl_setopt_array($ch, [
        CURLOPT_POST           => true,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => 35,
        CURLOPT_HTTPHEADER     => [
            'Authorization: Bearer ' . $gw['token'],
            'Content-Type: application/json',
            'Accept: application/json',
        ],
        CURLOPT_POSTFIELDS     => json_encode($payload, JSON_UNESCAPED_UNICODE),
    ]);
    $body = curl_exec($ch);
    $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    if ($body === false || $code < 200 || $code >= 300) {
        logMsg('WARN', "Gateway build-memory HTTP {$code}: " . substr((string) $body, 0, 180));
        return null;
    }
    $dec = json_decode((string) $body, true);
    return is_array($dec) ? $dec : null;
}

function processSingleScan(mysqli $db, array $cfg, array $gw, array $fileRow): bool
{
    $fileId = (int) ($fileRow['id'] ?? 0);
    $opdId  = (int) ($fileRow['opd_id'] ?? 0);
    $pId    = (int) ($fileRow['p_id'] ?? 0);
    if ($fileId <= 0) {
        return false;
    }

    $now = date('Y-m-d H:i:s');
    $localPath = resolveScanFile($cfg['project_dir'], (string) ($fileRow['full_path'] ?? ''));
    if ($localPath === null) {
        $stmt = $db->prepare(
            "INSERT INTO patient_document_structured (file_id, p_id, opd_id, status, error_message, processed_at, created_at, updated_at) " .
            "VALUES (?, ?, ?, 'skipped', 'File not found on disk', ?, ?, ?) " .
            "ON DUPLICATE KEY UPDATE status='skipped', error_message='File not found on disk', updated_at=VALUES(updated_at)"
        );
        $stmt->bind_param('iiisss', $fileId, $pId, $opdId, $now, $now, $now);
        $stmt->execute();
        return false;
    }

    $sha = hash_file('sha256', $localPath) ?: '';
    $docDate = (string) ($fileRow['opd_date'] ?? '');

    // Deduplicate by SHA-256 (0 paid tokens!)
    if ($sha !== '') {
        $stmt = $db->prepare("SELECT doc_type, summary_one_line, raw_text, structured_json, red_flags_json, extraction_engine, ocr_confidence FROM patient_document_structured WHERE file_sha256=? AND status='done' LIMIT 1");
        $stmt->bind_param('s', $sha);
        $stmt->execute();
        $dup = $stmt->get_result()->fetch_assoc();
        if ($dup) {
            $ins = $db->prepare(
                "INSERT INTO patient_document_structured (file_id, p_id, opd_id, file_sha256, doc_date, doc_type, extraction_engine, ocr_confidence, summary_one_line, raw_text, structured_json, red_flags_json, status, processed_at, created_at, updated_at) " .
                "VALUES (?,?,?,?,?,?,?,?,?,?,?,?,'done',?,?,?) ON DUPLICATE KEY UPDATE status='done', updated_at=VALUES(updated_at)"
            );
            $conf = (float) $dup['ocr_confidence'];
            $ins->bind_param(
                'iiissssdsssssss',
                $fileId, $pId, $opdId, $sha, $docDate, $dup['doc_type'], $dup['extraction_engine'],
                $conf, $dup['summary_one_line'], $dup['raw_text'], $dup['structured_json'], $dup['red_flags_json'],
                $now, $now, $now
            );
            $ins->execute();
            logMsg('INFO', "[{$cfg['name']}] File #{$fileId} deduplicated via SHA-256 (0 tokens)");
            return true;
        }
    }

    $ext = strtolower(pathinfo($localPath, PATHINFO_EXTENSION));
    $docHint = trim((string) ($fileRow['document_type'] ?? $fileRow['scan_type'] ?? 'scanned document'));
    $engine = 'gemini_vision';
    $rawText = '';
    $uploadPath = $localPath;
    $tempFile = null;
    $mime = ($ext === 'pdf') ? 'application/pdf' : 'image/jpeg';

    // Tier 1: Free local pdftotext if installed
    if ($ext === 'pdf' && trim((string) shell_exec('command -v pdftotext 2>/dev/null')) !== '') {
        $txt = trim((string) shell_exec('pdftotext ' . escapeshellarg($localPath) . ' - 2>/dev/null'));
        if (str_word_count($txt) >= 20) {
            $engine = 'local_pdf';
            $rawText = $txt;
            $uploadPath = null;
        }
    }

    // Compress image via PHP GD before sending to Gemini Vision
    if ($uploadPath !== null && $ext !== 'pdf') {
        $tempFile = compressImageToTempJpeg($localPath);
        if ($tempFile !== null) {
            $uploadPath = $tempFile;
            $mime = 'image/jpeg';
        }
    }

    $gwOut = callGatewayExtract($gw, $rawText, $uploadPath, $mime, $docDate, $docHint);
    if ($tempFile !== null && is_file($tempFile)) {
        @unlink($tempFile);
    }

    $structured = (is_array($gwOut) && isset($gwOut['structured']) && is_array($gwOut['structured'])) ? $gwOut['structured'] : null;
    if ($structured === null) {
        return false;
    }

    $summaryLine = substr(trim((string) ($structured['summary_one_line'] ?? '')), 0, 250);
    $docType     = substr(trim((string) ($structured['doc_type'] ?? 'document')), 0, 48);
    $redFlags    = is_array($structured['red_flags'] ?? null) ? $structured['red_flags'] : [];
    $structJson  = json_encode($structured, JSON_UNESCAPED_UNICODE);
    $flagsJson   = json_encode($redFlags, JSON_UNESCAPED_UNICODE);
    $conf        = ($engine === 'local_pdf') ? 99.0 : 0.0;

    $ins = $db->prepare(
        "INSERT INTO patient_document_structured (file_id, p_id, opd_id, file_sha256, doc_date, doc_type, extraction_engine, ocr_confidence, summary_one_line, raw_text, structured_json, red_flags_json, status, processed_at, created_at, updated_at) " .
        "VALUES (?,?,?,?,?,?,?,?,?,?,?,?,'done',?,?,?) " .
        "ON DUPLICATE KEY UPDATE doc_type=VALUES(doc_type), extraction_engine=VALUES(extraction_engine), summary_one_line=VALUES(summary_one_line), structured_json=VALUES(structured_json), red_flags_json=VALUES(red_flags_json), status='done', error_message=NULL, processed_at=VALUES(processed_at), updated_at=VALUES(updated_at)"
    );
    $ins->bind_param(
        'iiissssdsssssss',
        $fileId, $pId, $opdId, $sha, $docDate, $docType, $engine,
        $conf, $summaryLine, $rawText, $structJson, $flagsJson,
        $now, $now, $now
    );
    $ins->execute();

    // Update file_upload_data summary columns if present so legacy UI also benefits
    try {
        $fCols = getColumns($db, 'file_upload_data');
        $sets = [];
        if (in_array('content_description', $fCols, true) && $summaryLine !== '') {
            $sets[] = "content_description='" . $db->real_escape_string($summaryLine) . "'";
        }
        if (in_array('ai_status', $fCols, true)) {
            $sets[] = "ai_status='done'";
        }
        if (in_array('document_type', $fCols, true) && $docType !== '') {
            $sets[] = "document_type='" . $db->real_escape_string($docType) . "'";
        }
        if (in_array('ai_alert_flag', $fCols, true) && ! empty($redFlags)) {
            $sets[] = "ai_alert_flag=1";
        }
        if (in_array('ai_alert_text', $fCols, true) && ! empty($redFlags)) {
            $alertStr = substr(implode('; ', array_slice($redFlags, 0, 3)), 0, 250);
            $sets[] = "ai_alert_text='" . $db->real_escape_string($alertStr) . "'";
        }
        if (! empty($sets)) {
            $db->query("UPDATE file_upload_data SET " . implode(', ', $sets) . " WHERE id={$fileId}");
        }
    } catch (Throwable $e) {}

    logMsg('INFO', "[{$cfg['name']}] Digitized file #{$fileId} (p_id={$pId}, engine={$engine}) -> {$summaryLine}");
    return true;
}

function rebuildPatientMemory(mysqli $db, array $cfg, array $gw, int $pId, int $opdId = 0): bool
{
    if ($pId <= 0) {
        return false;
    }

    $pat = $db->query("SELECT id, p_code, p_fname, age, gender FROM patient_master WHERE id={$pId} LIMIT 1")->fetch_assoc() ?: [];
    $docRes = $db->query("SELECT file_id, doc_date, doc_type, summary_one_line, structured_json FROM patient_document_structured WHERE p_id={$pId} AND status='done' ORDER BY file_id DESC LIMIT 8");
    $structuredDocs = [];
    $maxFileId = 0;
    while ($docRes && $dr = $docRes->fetch_assoc()) {
        $fid = (int) ($dr['file_id'] ?? 0);
        if ($fid > $maxFileId) $maxFileId = $fid;
        $structuredDocs[] = [
            'file_id'  => $fid,
            'doc_date' => (string) ($dr['doc_date'] ?? ''),
            'doc_type' => (string) ($dr['doc_type'] ?? ''),
            'summary'  => (string) ($dr['summary_one_line'] ?? ''),
            'data'     => json_decode((string) ($dr['structured_json'] ?? '{}'), true) ?: [],
        ];
    }

    $pCols = tableExists($db, 'opd_prescription') ? getColumns($db, 'opd_prescription') : [];
    $optCols = ['complaints', 'diagnosis', 'Provisional_diagnosis', 'drug_allergy_status', 'drug_allergy_details', 'medical_surgical_history'];
    $sel = ['o.opd_id', 'o.apointment_date'];
    foreach ($optCols as $c) {
        if (in_array($c, $pCols, true)) $sel[] = "p.`{$c}`";
    }
    $vRes = $db->query("SELECT " . implode(', ', $sel) . " FROM opd_master o LEFT JOIN opd_prescription p ON p.opd_id=o.opd_id WHERE o.p_id={$pId} ORDER BY o.opd_id DESC LIMIT 6");
    $recentVisits = [];
    $allergies = ['drug_allergy_status' => '', 'drug_allergy_details' => '', 'medical_surgical_history' => ''];
    while ($vRes && $vr = $vRes->fetch_assoc()) {
        foreach (array_keys($allergies) as $ak) {
            if ($allergies[$ak] === '' && ! empty($vr[$ak])) $allergies[$ak] = (string) $vr[$ak];
        }
        $recentVisits[] = [
            'opd_id'     => (int) ($vr['opd_id'] ?? 0),
            'date'       => (string) ($vr['apointment_date'] ?? ''),
            'complaints' => (string) ($vr['complaints'] ?? ''),
            'diagnosis'  => (string) (($vr['diagnosis'] ?? '') !== '' ? $vr['diagnosis'] : ($vr['Provisional_diagnosis'] ?? '')),
        ];
    }

    $gRaw = (string) ($pat['gender'] ?? '');
    $gender = in_array($gRaw, ['1', 'M', 'Male'], true) ? 'Male' : (in_array($gRaw, ['2', 'F', 'Female'], true) ? 'Female' : $gRaw);

    $res = callGatewayBuildMemory($gw, [
        'patient_id'           => $pId,
        'demographics'         => [
            'name'   => (string) ($pat['p_fname'] ?? ''),
            'uhid'   => (string) ($pat['p_code'] ?? ''),
            'age'    => (string) ($pat['age'] ?? ''),
            'gender' => $gender,
        ],
        'allergies_and_history' => $allergies,
        'recent_visits'         => $recentVisits,
        'structured_documents'  => $structuredDocs,
    ]);
    if (! is_array($res) || empty($res['ok'])) {
        return false;
    }

    $now = date('Y-m-d H:i:s');
    $memJson = json_encode($res['memory'] ?? [], JSON_UNESCAPED_UNICODE);
    $briefJson = json_encode($res['pre_consult_brief'] ?? [], JSON_UNESCAPED_UNICODE);
    $docsCount = count($structuredDocs);

    $stmt = $db->prepare(
        "INSERT INTO patient_ai_clinical_memory (p_id, last_opd_id, last_file_id, docs_count, memory_json, pre_consult_brief_json, updated_at) " .
        "VALUES (?,?,?,?,?,?,?) ON DUPLICATE KEY UPDATE last_opd_id=VALUES(last_opd_id), last_file_id=VALUES(last_file_id), docs_count=VALUES(docs_count), memory_json=VALUES(memory_json), pre_consult_brief_json=VALUES(pre_consult_brief_json), updated_at=VALUES(updated_at)"
    );
    $stmt->bind_param('iiiisss', $pId, $opdId, $maxFileId, $docsCount, $memJson, $briefJson, $now);
    $stmt->execute();
    logMsg('INFO', "[{$cfg['name']}] Updated patient_ai_clinical_memory for p_id={$pId} ({$docsCount} docs)");
    return true;
}

function runInstanceCycle(string $projectDir): int
{
    $cfg = loadHmisConfig($projectDir);
    if ($cfg['db_name'] === '') {
        return 0;
    }
    $db = openDb($cfg);
    $work = 0;
    try {
        if (! tableExists($db, 'patient_document_structured') || ! tableExists($db, 'patient_ai_clinical_memory')) {
            return 0;
        }
        $gw = resolveGatewayCreds($db, $cfg);
        if ($gw['token'] === '') {
            return 0;
        }

        $fCols = tableExists($db, 'file_upload_data') ? getColumns($db, 'file_upload_data') : [];
        $showFilter = in_array('show_type', $fCols, true) ? 'AND (f.show_type = 0 OR f.show_type IS NULL)' : '';
        $docTypeSel = in_array('document_type', $fCols, true) ? 'f.document_type' : "'' AS document_type";
        $scanTypeSel = in_array('scan_type', $fCols, true) ? 'f.scan_type' : "'' AS scan_type";

        $touched = [];

        // Priority 1: Today's & Yesterday's Active OPD Patients (Waiting/Booked first, then Visited).
        // Only auto-digitize scans belonging to OPDs within the last 30 days (1 month) to keep AI API costs lean.
        $sql = "SELECT f.id, f.opd_id, o.p_id, f.full_path, o.apointment_date AS opd_date, {$docTypeSel}, {$scanTypeSel} " .
               "FROM file_upload_data f INNER JOIN opd_master o ON o.opd_id = f.opd_id " .
               "LEFT JOIN patient_document_structured s ON s.file_id = f.id " .
               "WHERE s.id IS NULL {$showFilter} " .
               "AND o.apointment_date >= CURDATE() - INTERVAL 30 DAY " .
               "AND o.p_id IN (SELECT DISTINCT p_id FROM opd_master WHERE apointment_date >= CURDATE() - INTERVAL 1 DAY AND opd_status IN (0, 1, 2)) " .
               "ORDER BY CASE WHEN o.opd_status IN (0, 1) THEN 0 ELSE 1 END, f.id DESC LIMIT " . MAX_FILES_PER_CYCLE;
        $res = $db->query($sql);
        while ($res && $row = $res->fetch_assoc()) {
            if (processSingleScan($db, $cfg, $gw, $row)) {
                $work++;
                $touched[(int) $row['p_id']] = (int) $row['opd_id'];
            }
        }

        // Priority 2: Explicit opd_ai_prep_queue
        if ($work < MAX_FILES_PER_CYCLE && tableExists($db, 'opd_ai_prep_queue')) {
            $qRes = $db->query("SELECT id, p_id, opd_id FROM opd_ai_prep_queue WHERE status='pending' ORDER BY priority ASC, id ASC LIMIT 2");
            while ($qRes && $job = $qRes->fetch_assoc()) {
                $jid = (int) $job['id'];
                $pid = (int) $job['p_id'];
                $oid = (int) $job['opd_id'];
                $db->query("UPDATE opd_ai_prep_queue SET status='processing', attempts=attempts+1, updated_at=NOW() WHERE id={$jid}");
                try {
                    if ($pid > 0) {
                        $pRes = $db->query(
                            "SELECT f.id, f.opd_id, o.p_id, f.full_path, o.apointment_date AS opd_date, {$docTypeSel}, {$scanTypeSel} " .
                            "FROM file_upload_data f INNER JOIN opd_master o ON o.opd_id = f.opd_id " .
                            "LEFT JOIN patient_document_structured s ON s.file_id = f.id " .
                            "WHERE o.p_id={$pid} AND s.id IS NULL {$showFilter} " .
                            "AND o.apointment_date >= CURDATE() - INTERVAL 30 DAY ORDER BY f.id DESC LIMIT 5"
                        );
                        while ($pRes && $pf = $pRes->fetch_assoc()) {
                            if (processSingleScan($db, $cfg, $gw, $pf)) $work++;
                        }
                        rebuildPatientMemory($db, $cfg, $gw, $pid, $oid);
                    }
                    $db->query("UPDATE opd_ai_prep_queue SET status='done', updated_at=NOW() WHERE id={$jid}");
                } catch (Throwable $e) {
                    $err = $db->real_escape_string(substr($e->getMessage(), 0, 450));
                    $db->query("UPDATE opd_ai_prep_queue SET status='failed', last_error='{$err}', updated_at=NOW() WHERE id={$jid}");
                }
            }
        }

        foreach ($touched as $pid => $oid) {
            rebuildPatientMemory($db, $cfg, $gw, $pid, $oid);
        }

        if ($work === 0) {
            $mRes = $db->query(
                "SELECT o.p_id, MAX(o.opd_id) AS opd_id FROM opd_master o " .
                "LEFT JOIN patient_ai_clinical_memory m ON m.p_id = o.p_id " .
                "WHERE o.apointment_date >= CURDATE() - INTERVAL 1 DAY AND o.opd_status IN (0, 1, 2) AND m.p_id IS NULL " .
                "GROUP BY o.p_id LIMIT 2"
            );
            while ($mRes && $mr = $mRes->fetch_assoc()) {
                if (rebuildPatientMemory($db, $cfg, $gw, (int) $mr['p_id'], (int) $mr['opd_id'])) $work++;
            }
        }
    } finally {
        $db->close();
    }
    return $work;
}

// ==================== CLI DISPATCH ====================
$cmd = $argv[1] ?? 'status';

if ($cmd === 'add') {
    $path = rtrim(realpath($argv[2] ?? '') ?: ($argv[2] ?? ''), '/');
    $cfg = loadHmisConfig($path);
    if ($cfg['db_name'] === '') {
        fwrite(STDERR, "ERROR: Could not read database.default.database from {$path}/.env\n");
        exit(1);
    }
    $db = openDb($cfg);
    $gw = resolveGatewayCreds($db, $cfg);
    $db->close();
    $list = loadInstances();
    if (! in_array($path, $list, true)) {
        $list[] = $path;
        saveInstances($list);
    }
    echo "OK: Registered {$path} (DB: {$cfg['db_name']} | AI Gateway: {$gw['ai_url']} | Token: " . ($gw['token'] !== '' ? 'Configured' : 'MISSING') . ")\n";
    @shell_exec('systemctl restart eatria-hms-agent.service 2>/dev/null');
    exit(0);
}

if ($cmd === 'status') {
    $svc = trim((string) shell_exec('systemctl is-active eatria-hms-agent.service 2>/dev/null'));
    echo "Service eatria-hms-agent.service: " . ($svc !== '' ? $svc : 'inactive') . "\n";
    $list = loadInstances();
    echo "Registered HMIS instances (" . count($list) . "):\n";
    foreach ($list as $p) {
        $cfg = loadHmisConfig($p);
        try {
            $db = openDb($cfg);
            $docs = (int) ($db->query("SELECT COUNT(*) c FROM patient_document_structured WHERE status='done'")->fetch_assoc()['c'] ?? 0);
            $mems = (int) ($db->query("SELECT COUNT(*) c FROM patient_ai_clinical_memory")->fetch_assoc()['c'] ?? 0);
            $db->close();
            echo "  - {$p} [DB: {$cfg['db_name']}] -> Docs: {$docs} | Patient Memories: {$mems}\n";
        } catch (Throwable $e) {
            echo "  - {$p} [DB: {$cfg['db_name']}] -> ERROR: {$e->getMessage()}\n";
        }
    }
    exit(0);
}

if ($cmd === 'prewarm') {
    $path = $argv[2] ?? '';
    $pid  = (int) ($argv[3] ?? 0);
    $lim  = (int) ($argv[4] ?? 5);
    $cfg  = loadHmisConfig($path);
    $db   = openDb($cfg);
    $gw   = resolveGatewayCreds($db, $cfg);
    $res  = $db->query(
        "SELECT f.id, f.opd_id, o.p_id, f.full_path, o.apointment_date AS opd_date " .
        "FROM file_upload_data f INNER JOIN opd_master o ON o.opd_id = f.opd_id " .
        "LEFT JOIN patient_document_structured s ON s.file_id = f.id " .
        "WHERE o.p_id={$pid} AND (s.id IS NULL OR s.status != 'done') " .
        "AND o.apointment_date >= CURDATE() - INTERVAL 30 DAY ORDER BY f.id DESC LIMIT {$lim}"
    );
    $cnt = 0;
    $lastOpd = 0;
    while ($res && $r = $res->fetch_assoc()) {
        $lastOpd = (int) $r['opd_id'];
        if (processSingleScan($db, $cfg, $gw, $r)) $cnt++;
    }
    $ok = rebuildPatientMemory($db, $cfg, $gw, $pid, $lastOpd);
    $db->close();
    echo "Pre-warmed patient_id={$pid}: digitized {$cnt} scan(s), memory_updated=" . ($ok ? 'true' : 'false') . "\n";
    exit(0);
}

if ($cmd === 'daemon') {
    logMsg('INFO', 'E-Atria Multi-Tenant HMIS AI Agent (PHP 8.3) started.');
    while (true) {
        $total = 0;
        foreach (loadInstances() as $projDir) {
            try {
                $total += runInstanceCycle($projDir);
            } catch (Throwable $e) {
                logMsg('ERROR', "Cycle error for {$projDir}: " . $e->getMessage());
            }
        }
        sleep($total === 0 ? POLL_SECONDS : 1);
    }
}
