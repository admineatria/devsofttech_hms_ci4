<?php

namespace App\Controllers\Setting;

use App\Controllers\BaseController;

class MobileAppSetup extends BaseController
{
    protected $db;

    public function __construct()
    {
        $this->db = db_connect();
    }

    /**
     * GET /setting/admin/mobile-app-setup
     * Admin screen for Dual Connectivity QR Codes (QR #1 Hospital LAN IP + QR #2 Outside/Live URL)
     * and Android Phone/Tablet APK configuration.
     */
    public function index()
    {
        $detectedIps = $this->detectLocalLanIps();
        $port = $_SERVER['SERVER_PORT'] ?? '80';
        $primaryIp = ! empty($detectedIps) ? $detectedIps[0] : '192.168.1.50';
        $defaultLanUrl = ($port === '80' || $port === '443')
            ? "http://{$primaryIp}"
            : "http://{$primaryIp}:{$port}";

        $hospitalName = $this->getSetting('H_Name', 'E-Atria Hospital');
        $hospitalId   = $this->getSetting('MOBILE_APP_HOSPITAL_ID', strtoupper(preg_replace('/[^A-Za-z0-9]/', '', substr($hospitalName, 0, 8)) ?: 'HOSP01'));
        $lanUrl       = $this->getSetting('MOBILE_APP_LAN_URL', $defaultLanUrl);
        $hostHeader   = $this->getSetting('MOBILE_APP_HOST_HEADER', '');
        $liveUrl      = $this->getSetting('MOBILE_APP_LIVE_URL', rtrim(base_url(), '/'));
        $firebaseOn   = $this->getSetting('MOBILE_APP_FIREBASE_ENABLED', '1');
        $apkVersion   = $this->getSetting('MOBILE_APP_APK_VERSION', '1.0.0');
        $apkUrl       = $this->getSetting('MOBILE_APP_APK_URL', '/downloads/EAtria-Care.apk');

        $lanPayload = [
            'type'          => 'lan',
            'hospital_id'   => $hospitalId,
            'hospital_name' => $hospitalName,
            'lan_url'       => $lanUrl,
            'host_header'   => $hostHeader,
        ];
        $livePayload = [
            'type'          => 'live',
            'hospital_id'   => $hospitalId,
            'hospital_name' => $hospitalName,
            'live_url'      => $liveUrl,
            'firebase_sync' => ($firebaseOn === '1'),
        ];
        $qrLanJson  = json_encode($lanPayload, JSON_UNESCAPED_SLASHES);
        $qrLiveJson = json_encode($livePayload, JSON_UNESCAPED_SLASHES);

        return view('Setting/Admin/mobile_app_setup', [
            'hospital_name' => $hospitalName,
            'hospital_id'   => $hospitalId,
            'detected_ips'  => $detectedIps,
            'current_port'  => $port,
            'lan_url'       => $lanUrl,
            'host_header'   => $hostHeader,
            'live_url'      => $liveUrl,
            'firebase_on'   => $firebaseOn,
            'apk_version'   => $apkVersion,
            'apk_url'       => $apkUrl,
            'qr_lan_json'   => $qrLanJson,
            'qr_live_json'  => $qrLiveJson,
            'qr_lan_svg'    => $this->renderQrSvg($qrLanJson),
            'qr_live_svg'   => $this->renderQrSvg($qrLiveJson),
        ]);
    }

    /**
     * POST /setting/admin/mobile-app-setup/save
     */
    public function save()
    {
        $post = $this->request->getPost();

        $hospitalId = trim((string) ($post['hospital_id'] ?? 'HOSP01'));
        $lanUrl     = rtrim(trim((string) ($post['lan_url'] ?? '')), '/');
        $hostHeader = trim((string) ($post['host_header'] ?? ''));
        $liveUrl    = rtrim(trim((string) ($post['live_url'] ?? '')), '/');
        $firebaseOn = isset($post['firebase_enabled']) && $post['firebase_enabled'] === '1' ? '1' : '0';
        $apkVersion = trim((string) ($post['apk_version'] ?? '1.0.0'));
        $apkUrl     = trim((string) ($post['apk_url'] ?? '/downloads/EAtria-Care.apk'));

        $this->setSetting('MOBILE_APP_HOSPITAL_ID', $hospitalId);
        $this->setSetting('MOBILE_APP_LAN_URL', $lanUrl);
        $this->setSetting('MOBILE_APP_HOST_HEADER', $hostHeader);
        $this->setSetting('MOBILE_APP_LIVE_URL', $liveUrl);
        $this->setSetting('MOBILE_APP_FIREBASE_ENABLED', $firebaseOn);
        $this->setSetting('MOBILE_APP_APK_VERSION', $apkVersion);
        $this->setSetting('MOBILE_APP_APK_URL', $apkUrl);

        $hospitalName = $this->getSetting('H_Name', 'E-Atria Hospital');
        $qrLanJson = json_encode([
            'type'          => 'lan',
            'hospital_id'   => $hospitalId,
            'hospital_name' => $hospitalName,
            'lan_url'       => $lanUrl,
            'host_header'   => $hostHeader,
        ], JSON_UNESCAPED_SLASHES);
        $qrLiveJson = json_encode([
            'type'          => 'live',
            'hospital_id'   => $hospitalId,
            'hospital_name' => $hospitalName,
            'live_url'      => $liveUrl,
            'firebase_sync' => ($firebaseOn === '1'),
        ], JSON_UNESCAPED_SLASHES);

        return $this->response->setJSON([
            'status'       => 1,
            'message'      => 'Mobile App & Dual QR Setup saved successfully!',
            'qr_lan_json'  => $qrLanJson,
            'qr_live_json' => $qrLiveJson,
            'qr_lan_svg'   => $this->renderQrSvg($qrLanJson),
            'qr_live_svg'  => $this->renderQrSvg($qrLiveJson),
        ]);
    }

    private function renderQrSvg(string $payload): string
    {
        try {
            $qr = new \Mpdf\QrCode\QrCode($payload);
            $out = new \Mpdf\QrCode\Output\Svg();
            return (string) $out->output($qr, 200, '#ffffff', '#0f172a');
        } catch (\Throwable $e) {
            return '<div class="p-3 small text-danger">QR generation error: ' . esc($e->getMessage()) . '</div>';
        }
    }

    /**
     * GET /app/apk-version.json
     * Self-hosted APK update manifest for Phase 2 Android Hybrid Shell.
     */
    public function apkVersionJson()
    {
        return $this->response->setJSON([
            'app'          => 'E-Atria Care',
            'version_name' => $this->getSetting('MOBILE_APP_APK_VERSION', '1.0.0'),
            'version_code' => 1,
            'download_url' => $this->getSetting('MOBILE_APP_APK_URL', '/downloads/EAtria-Care.apk'),
            'min_required' => 1,
            'updated_at'   => date('Y-m-d'),
        ]);
    }

    private function detectLocalLanIps(): array
    {
        $ips = [];
        if (function_exists('shell_exec')) {
            if (strtoupper(substr(PHP_OS, 0, 3)) === 'WIN') {
                $output = @shell_exec('ipconfig');
                if ($output && preg_match_all('/IPv4 Address[ .:]+([0-9.]+)/i', $output, $matches)) {
                    $ips = array_values(array_unique($matches[1]));
                }
            } else {
                $output = @shell_exec('hostname -I 2>/dev/null');
                if ($output) {
                    $parts = preg_split('/\s+/', trim($output));
                    $ips = array_values(array_unique(array_filter($parts, static fn ($ip) => filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4))));
                }
            }
        }
        return array_values(array_filter($ips, static fn ($ip) => $ip !== '127.0.0.1'));
    }

    private function getSetting(string $name, string $default = ''): string
    {
        try {
            $row = $this->db->table('hospital_setting')
                ->select('s_value')
                ->where('s_name', $name)
                ->get(1)
                ->getRowArray();
            $val = trim((string) ($row['s_value'] ?? ''));
            return $val !== '' ? $val : $default;
        } catch (\Throwable $e) {
            return $default;
        }
    }

    private function setSetting(string $name, string $value): bool
    {
        $existing = $this->db->table('hospital_setting')
            ->select('id')
            ->where('s_name', $name)
            ->get(1)
            ->getRowArray();

        if ($existing) {
            return $this->db->table('hospital_setting')
                ->where('id', (int) $existing['id'])
                ->update(['s_value' => $value]);
        }

        return (bool) $this->db->table('hospital_setting')->insert([
            's_name'  => $name,
            's_value' => $value,
        ]);
    }
}
