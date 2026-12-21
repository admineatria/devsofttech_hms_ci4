<?php

namespace App\Controllers;

class HelpCenterController extends BaseController
{
    public const DEFAULT_DOCS_URL = 'https://www.e-atria.net/docs';

    protected $db;

    public function __construct()
    {
        $this->db = \Config\Database::connect();
    }

    /**
     * Redirects /help and /help?module=<slug>&lang=<lang> to the centralized
     * E-Atria Online Docs Portal (https://www.e-atria.net/docs).
     */
    public function index()
    {
        $baseUrl = $this->readSetting('HELP_PORTAL_BASE_URL', self::DEFAULT_DOCS_URL);
        $baseUrl = rtrim($baseUrl !== '' ? $baseUrl : self::DEFAULT_DOCS_URL, '/');

        $module = trim((string) ($this->request->getGet('module') ?? ''));
        $lang = trim((string) ($this->request->getGet('lang') ?? ''));
        if ($lang === '') {
            $lang = $this->readSetting('HELP_DEFAULT_LANGUAGE', 'en');
        }

        $target = $baseUrl;
        if ($module !== '') {
            $slug = preg_replace('/[^a-z0-9_-]/', '', strtolower(str_replace('_', '-', $module)));
            if ($slug !== '') {
                $target .= '/' . $slug;
            }
        }
        if ($lang !== '' && $lang !== 'en') {
            $target .= '?lang=' . rawurlencode($lang);
        }

        return redirect()->to($target);
    }

    private function readSetting(string $name, string $default = ''): string
    {
        try {
            if ($this->db->tableExists('hospital_setting')) {
                $row = $this->db->table('hospital_setting')
                    ->select('s_value')
                    ->where('s_name', $name)
                    ->get()
                    ->getRowArray();
                $val = trim((string) ($row['s_value'] ?? ''));
                if ($val !== '') {
                    return $val;
                }
            }
        } catch (\Throwable $e) {
            // fallback to default
        }
        return $default;
    }
}
