<?php

namespace App\Controllers;

use App\Controllers\BaseController;
use App\Libraries\SystemOperations;

class SystemOps extends BaseController
{
    private function ensureAdminAccess()
    {
        if (! function_exists('auth') || ! auth()->loggedIn()) {
            if ($this->request->isAJAX() || str_contains((string) $this->request->getHeaderLine('Accept'), 'application/json')) {
                return $this->response->setStatusCode(401)->setJSON(['ok' => 0, 'error' => 'Authentication required']);
            }
            return redirect()->to(base_url('login'))->with('error', 'Authentication required.');
        }

        $user = auth()->user();
        $isAllowed = false;
        if ($user && method_exists($user, 'inGroup')) {
            $isAllowed = $user->inGroup('superadmin', 'admin', 'developer');
        }
        if (! $isAllowed && $user && method_exists($user, 'can')) {
            $isAllowed = $user->can('admin.settings');
        }

        if (! $isAllowed) {
            if ($this->request->isAJAX() || str_contains((string) $this->request->getHeaderLine('Accept'), 'application/json')) {
                return $this->response->setStatusCode(403)->setJSON(['ok' => 0, 'error' => 'Administrative privileges required']);
            }
            return $this->response->setStatusCode(403)->setBody('Access denied. Administrator privileges required.');
        }

        return null;
    }

    public function index()
    {
        if ($deny = $this->ensureAdminAccess()) {
            return $deny;
        }

        $ops = new SystemOperations();
        $data = [
            'status' => $ops->collectStatus(),
            'history' => $ops->getHistory(),
        ];

        return view('Setting/Admin/system_ops', $data);
    }

    public function panel()
    {
        if ($deny = $this->ensureAdminAccess()) {
            return $deny;
        }

        $forceCheck = (string) $this->request->getGet('force_check') === '1';
        $ops = new SystemOperations();
        $data = [
            'status' => $ops->collectStatus($forceCheck),
            'history' => $ops->getHistory(),
        ];

        return view('Setting/Admin/system_ops_panel', $data);
    }

    public function updateDirect()
    {
        if ($deny = $this->ensureAdminAccess()) {
            return $deny;
        }

        try {
            $ops = new SystemOperations();
            $result = $ops->runUpdateDirect();
        } catch (\Throwable $e) {
            $result = ['ok' => false, 'message' => $e->getMessage()];
        }
        $this->notifySystemOp('Direct ZIP Update', $result);
        $result['csrfName'] = csrf_token();
        $result['csrfHash'] = csrf_hash();

        return $this->response->setJSON($result);
    }

    public function updateGit()
    {
        if ($deny = $this->ensureAdminAccess()) {
            return $deny;
        }

        try {
            $ops = new SystemOperations();
            $result = $ops->runUpdateGitPull();
        } catch (\Throwable $e) {
            $result = ['ok' => false, 'message' => $e->getMessage()];
        }
        $this->notifySystemOp('Git Pull Update', $result);
        $result['csrfName'] = csrf_token();
        $result['csrfHash'] = csrf_hash();

        return $this->response->setJSON($result);
    }

    public function runPostDeploy()
    {
        if ($deny = $this->ensureAdminAccess()) {
            return $deny;
        }

        try {
            $ops = new SystemOperations();
            $result = $ops->runPostDeployOnly();
        } catch (\Throwable $e) {
            $result = ['ok' => false, 'message' => $e->getMessage()];
        }
        $this->notifySystemOp('Post-Deploy Maintenance', $result);
        $result['csrfName'] = csrf_token();
        $result['csrfHash'] = csrf_hash();

        return $this->response->setJSON($result);
    }

    public function diagnose()
    {
        if ($deny = $this->ensureAdminAccess()) {
            return $deny;
        }

        $ops = new SystemOperations();
        $diag = $ops->getGitDiagnosticsForWeb();

        return $this->response->setJSON($diag);
    }

    /**
     * Phase 3: Non-blocking admin log/alert for System Operations actions.
     *
     * @param array<string, mixed> $result
     */
    private function notifySystemOp(string $operation, array $result): void
    {
        try {
            $actor = function_exists('auth') && auth()->loggedIn() ? (string) (auth()->user()->username ?? 'Admin') : 'Admin';
            $ok = ! empty($result['ok']);
            $msg = trim((string) ($result['message'] ?? ($ok ? 'Completed' : 'Failed')));
            (new \App\Libraries\BridgeNotifyService())->sendRuleAdminAlert(
                'NOTIFY_RULE_SYSTEM_OPS',
                'System Ops: ' . $operation . ($ok ? ' Succeeded' : ' Failed'),
                sprintf('Admin %s ran %s: %s', $actor, $operation, mb_substr($msg, 0, 180)),
                ['module' => 'system_ops', 'operation' => $operation, 'ok' => $ok, 'actor' => $actor],
                $ok ? 'normal' : 'high',
                $ok ? 'log' : 'alert'
            );
        } catch (\Throwable $e) {
        }
    }
}
