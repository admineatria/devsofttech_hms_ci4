<?php

namespace App\Controllers\Setting;

use App\Controllers\BaseController;
use App\Libraries\AiGatewayService;

class AiSettings extends BaseController
{
    public function index()
    {
        if (! $this->canManageAiSettings()) {
            return $this->response->setStatusCode(403)->setBody('Access denied');
        }

        $gateway = new AiGatewayService($this->db);

        return view('Setting/Admin/ai_settings', [
            'default_gateway_url'          => AiGatewayService::DEFAULT_GATEWAY_URL,
            'effective_gateway_url'        => $gateway->getBaseUrl(),
            'is_using_default_url'         => $gateway->isUsingDefaultUrl(),
            'diagnosis_ai_server_url'      => $this->readEffectiveOverrideUrl(),
            'auth_source'                  => $gateway->getAuthSource(),
            'auth_token_exists'            => $gateway->getAuthToken() !== '',
            'auth_token_masked'            => $this->maskKey($gateway->getAuthToken()),
            'diagnosis_ai_imaging_prompt'  => $this->readSettingValue('DIAGNOSIS_AI_IMAGING_PROMPT'),
            'diagnosis_ai_timeout_seconds' => (string) $gateway->getTimeoutSeconds(),
            'diagnosis_ai_retry_attempts'  => (string) $gateway->getMaxRetries(),
            'diagnosis_ai_daily_limit'     => $this->readSettingValue('DIAGNOSIS_AI_DAILY_LIMIT') ?: '100',
            'help_portal_base_url'         => $this->readSettingValue('HELP_PORTAL_BASE_URL') ?: \App\Controllers\HelpCenterController::DEFAULT_DOCS_URL,
            'help_default_language'        => $this->readSettingValue('HELP_DEFAULT_LANGUAGE') ?: 'en',
        ]);
    }

    public function save()
    {
        if (! $this->request->isAJAX()) {
            return $this->response->setJSON(['update' => 0, 'error_text' => 'Invalid request']);
        }

        if (! $this->canManageAiSettings()) {
            return $this->response->setStatusCode(403)->setJSON(['update' => 0, 'error_text' => 'Access denied']);
        }

        if (! $this->db->tableExists('hospital_setting')) {
            return $this->response->setJSON(['update' => 0, 'error_text' => 'hospital_setting table not found']);
        }

        $serverUrl    = rtrim(trim((string) $this->request->getPost('diagnosis_ai_server_url')), '/');
        $imagingPrompt = trim((string) $this->request->getPost('diagnosis_ai_imaging_prompt'));
        $customToken  = trim((string) $this->request->getPost('diagnosis_ai_parse_token'));
        $timeout      = trim((string) $this->request->getPost('diagnosis_ai_timeout_seconds'));
        $retries      = trim((string) $this->request->getPost('diagnosis_ai_retry_attempts'));
        $dailyLimit   = trim((string) $this->request->getPost('diagnosis_ai_daily_limit'));

        // Always allow clearing URL override back to default (https://ai.e-atria.net)
        $this->upsertSettingValue('DIAGNOSIS_AI_SERVER_URL', $serverUrl);
        $this->upsertSettingValue('DIAGNOSIS_AI_IMAGING_PROMPT', $imagingPrompt);

        if ($customToken !== '') {
            $this->upsertSettingValue('DIAGNOSIS_AI_PARSE_TOKEN', $customToken);
        }
        if ($timeout !== '') {
            $this->upsertSettingValue('DIAGNOSIS_AI_TIMEOUT_SECONDS', (string) max(5, min(180, (int) $timeout)));
        }
        if ($retries !== '') {
            $this->upsertSettingValue('DIAGNOSIS_AI_RETRY_ATTEMPTS', (string) max(1, min(5, (int) $retries)));
        }
        if ($dailyLimit !== '') {
            $this->upsertSettingValue('DIAGNOSIS_AI_DAILY_LIMIT', (string) max(1, min(50000, (int) $dailyLimit)));
        }
        $helpUrl = rtrim(trim((string) ($this->request->getPost('help_portal_base_url') ?? '')), '/');
        if ($helpUrl !== '') {
            $this->upsertSettingValue('HELP_PORTAL_BASE_URL', $helpUrl);
        }
        $helpLang = trim((string) ($this->request->getPost('help_default_language') ?? ''));
        if ($helpLang !== '') {
            $this->upsertSettingValue('HELP_DEFAULT_LANGUAGE', $helpLang);
        }

        $gateway = new AiGatewayService($this->db);

        return $this->response->setJSON([
            'update'                => 1,
            'error_text'            => 'AI settings saved. Active Gateway: ' . $gateway->getBaseUrl(),
            'effective_gateway_url' => $gateway->getBaseUrl(),
            'csrfName'              => csrf_token(),
            'csrfHash'              => csrf_hash(),
        ]);
    }

    public function test()
    {
        if (! $this->request->isAJAX()) {
            return $this->response->setJSON(['update' => 0, 'error_text' => 'Invalid request']);
        }

        if (! $this->canManageAiSettings()) {
            return $this->response->setStatusCode(403)->setJSON(['update' => 0, 'error_text' => 'Access denied']);
        }

        $overrideUrl   = rtrim(trim((string) $this->request->getPost('diagnosis_ai_server_url')), '/');
        $overrideToken = trim((string) $this->request->getPost('diagnosis_ai_parse_token'));

        $gateway = new AiGatewayService($this->db);

        $health = $gateway->health($overrideUrl !== '' ? $overrideUrl : null);
        if (! ($health['ok'] ?? false)) {
            return $this->response->setJSON([
                'update'     => 0,
                'error_text' => 'AI Gateway health check failed: ' . (string) ($health['error'] ?? 'Unreachable'),
                'csrfName'   => csrf_token(),
                'csrfHash'   => csrf_hash(),
            ]);
        }

        $auth = $gateway->verifyAuth(
            $overrideUrl !== '' ? $overrideUrl : null,
            $overrideToken !== '' ? $overrideToken : null
        );
        if (! ($auth['ok'] ?? false)) {
            return $this->response->setJSON([
                'update'     => 0,
                'error_text' => 'Gateway reachable, but ABDM Bridge authentication failed: ' . (string) ($auth['error'] ?? 'Unauthorized'),
                'csrfName'   => csrf_token(),
                'csrfHash'   => csrf_hash(),
            ]);
        }

        $hospital = is_array($auth['data']['hospital'] ?? null) ? $auth['data']['hospital'] : [];
        $models   = is_array($auth['data']['models'] ?? null) ? $auth['data']['models'] : [];
        $hospName = (string) ($hospital['hospital_name'] ?? 'Authorized Hospital');
        $modelStr = ! empty($models) ? implode(', ', $models) : 'Gemini';

        return $this->response->setJSON([
            'update'     => 1,
            'error_text' => 'Connected to AI Gateway as "' . $hospName . '" (Models: ' . $modelStr . ')',
            'hospital'   => $hospital,
            'models'     => $models,
            'csrfName'   => csrf_token(),
            'csrfHash'   => csrf_hash(),
        ]);
    }

    public function usage()
    {
        if (! $this->request->isAJAX()) {
            return $this->response->setJSON(['update' => 0, 'error_text' => 'Invalid request']);
        }

        if (! $this->canManageAiSettings()) {
            return $this->response->setStatusCode(403)->setJSON(['update' => 0, 'error_text' => 'Access denied']);
        }

        $dailyLimit = (int) ($this->readSettingValue('DIAGNOSIS_AI_DAILY_LIMIT') ?: '100');
        if ($dailyLimit <= 0) {
            $dailyLimit = 100;
        }

        $gateway = new AiGatewayService($this->db);
        $remote = $gateway->getGatewayUsage();

        if (($remote['ok'] ?? false) && is_array($remote['data']['usage'] ?? null)) {
            $u = $remote['data']['usage'];
            $aiToday       = (int) ($u['ok_24h'] ?? 0);
            $fallbackToday = (int) ($u['failed_24h'] ?? 0);
            $totalToday    = (int) ($u['total_24h'] ?? 0);
            $lastHour      = (int) ($u['last_hour'] ?? 0);
            $ratio         = (int) round(($aiToday / max(1, $dailyLimit)) * 100);
            $level         = $ratio >= 100 ? 'critical' : ($ratio >= 90 ? 'danger' : ($ratio >= 70 ? 'warn' : 'ok'));

            return $this->response->setJSON([
                'update'   => 1,
                'source'   => 'gateway',
                'usage'    => [
                    'total_today'    => $totalToday,
                    'ai_today'       => $aiToday,
                    'fallback_today' => $fallbackToday,
                    'last_hour'      => $lastHour,
                    'daily_limit'    => $dailyLimit,
                    'level'          => $level,
                    'ratio'          => $ratio,
                    'input_tokens'   => (int) ($u['input_tokens_24h'] ?? 0),
                    'output_tokens'  => (int) ($u['output_tokens_24h'] ?? 0),
                    'by_endpoint'    => $u['by_endpoint'] ?? [],
                ],
                'csrfName' => csrf_token(),
                'csrfHash' => csrf_hash(),
            ]);
        }

        // Fallback to local lab_ai_extraction_batches table if gateway is unreachable
        $totalToday = 0;
        $fallbackToday = 0;
        $lastHour = 0;
        if ($this->db->tableExists('lab_ai_extraction_batches')) {
            $start     = date('Y-m-d 00:00:00');
            $end       = date('Y-m-d 23:59:59');
            $hourStart = date('Y-m-d H:i:s', time() - 3600);

            $totalToday = (int) $this->db->table('lab_ai_extraction_batches')
                ->where('created_at >=', $start)
                ->where('created_at <=', $end)
                ->countAllResults();

            $fallbackToday = (int) $this->db->table('lab_ai_extraction_batches')
                ->where('created_at >=', $start)
                ->where('created_at <=', $end)
                ->where("LOWER(ai_provider) IN ('local-xray-fallback','regex-fallback')", null, false)
                ->countAllResults();

            $lastHour = (int) $this->db->table('lab_ai_extraction_batches')
                ->where('created_at >=', $hourStart)
                ->where('created_at <=', $end)
                ->countAllResults();
        }

        $aiToday = max(0, $totalToday - $fallbackToday);
        $ratio   = (int) round(($aiToday / max(1, $dailyLimit)) * 100);
        $level   = $ratio >= 100 ? 'critical' : ($ratio >= 90 ? 'danger' : ($ratio >= 70 ? 'warn' : 'ok'));

        return $this->response->setJSON([
            'update'   => 1,
            'source'   => 'local',
            'usage'    => [
                'total_today'    => $totalToday,
                'ai_today'       => $aiToday,
                'fallback_today' => $fallbackToday,
                'last_hour'      => $lastHour,
                'daily_limit'    => $dailyLimit,
                'level'          => $level,
                'ratio'          => $ratio,
            ],
            'csrfName' => csrf_token(),
            'csrfHash' => csrf_hash(),
        ]);
    }

    private function readEffectiveOverrideUrl(): string
    {
        $val = rtrim($this->readSettingValue('DIAGNOSIS_AI_SERVER_URL'), '/');
        if ($val === '' || str_contains($val, '139.59.13.39') || $val === AiGatewayService::DEFAULT_GATEWAY_URL) {
            return '';
        }
        return $val;
    }

    private function canManageAiSettings(): bool
    {
        if (! function_exists('auth') || ! auth()->loggedIn()) {
            return false;
        }
        return true;
    }

    private function readSettingValue(string $name): string
    {
        if (defined($name)) {
            $definedValue = trim((string) constant($name));
            if ($definedValue !== '') {
                return $definedValue;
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

        $value = trim((string) ($row['s_value'] ?? ''));
        if ($value !== '') {
            return $value;
        }

        $rows = $this->db->table('hospital_setting')
            ->select('s_name, s_value')
            ->get()
            ->getResultArray();

        $target = strtoupper(trim($name));
        foreach ($rows as $item) {
            if (strtoupper(trim((string) ($item['s_name'] ?? ''))) === $target) {
                $itemValue = trim((string) ($item['s_value'] ?? ''));
                if ($itemValue !== '') {
                    return $itemValue;
                }
            }
        }

        return '';
    }

    private function upsertSettingValue(string $name, string $value): bool
    {
        $existing = $this->db->table('hospital_setting')
            ->select('id, s_value')
            ->where('s_name', $name)
            ->get(1)
            ->getRowArray();

        $oldValue = trim((string) ($existing['s_value'] ?? ''));
        if ($existing) {
            $ok = $this->db->table('hospital_setting')
                ->where('id', (int) ($existing['id'] ?? 0))
                ->update(['s_value' => $value]);
        } else {
            $ok = $this->db->table('hospital_setting')->insert([
                's_name'  => $name,
                's_value' => $value,
            ]);
        }

        if ($ok && $oldValue !== $value) {
            $this->auditClinicalUpdate('hospital_setting', $name, $name, $oldValue, $value);
        }

        return (bool) $ok;
    }

    private function maskKey(string $key): string
    {
        $key = trim($key);
        if ($key === '') {
            return '';
        }
        if (mb_strlen($key) <= 8) {
            return str_repeat('*', mb_strlen($key));
        }
        return mb_substr($key, 0, 4) . str_repeat('*', mb_strlen($key) - 8) . mb_substr($key, -4);
    }
}
