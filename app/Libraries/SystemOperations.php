<?php

namespace App\Libraries;

use RuntimeException;

class SystemOperations
{
    private string $historyPath;
    private string $deployedShaPath;
    private string $deployedMetaPath;
    private string $updateCachePath;
    private string $executedScriptsPath;

    private const DEFAULT_GITHUB_OWNER  = 'admineatria';
    private const DEFAULT_GITHUB_REPO   = 'devsofttech_hms_ci4';
    private const DEFAULT_GITHUB_BRANCH = 'main';
    private const UPDATE_CACHE_TTL = 600; // 10 minutes

    public function __construct()
    {
        $this->historyPath         = WRITEPATH . 'system_update_history.json';
        $this->deployedShaPath     = WRITEPATH . 'deployed_commit.txt';
        $this->deployedMetaPath    = WRITEPATH . 'deployed_commit_meta.json';
        $this->updateCachePath     = WRITEPATH . 'github_update_cache.json';
        $this->executedScriptsPath = WRITEPATH . 'executed_deploy_scripts.json';
    }

    private function getGithubOwner(): string
    {
        $owner = trim((string) (function_exists('env') ? env('HMS_GITHUB_OWNER', '') : ''));
        return $owner !== '' ? $owner : self::DEFAULT_GITHUB_OWNER;
    }

    private function getGithubRepo(): string
    {
        $repo = trim((string) (function_exists('env') ? env('HMS_GITHUB_REPO', '') : ''));
        return $repo !== '' ? $repo : self::DEFAULT_GITHUB_REPO;
    }

    private function getGithubBranch(): string
    {
        $branch = trim((string) (function_exists('env') ? env('HMS_GITHUB_BRANCH', '') : ''));
        return $branch !== '' ? $branch : self::DEFAULT_GITHUB_BRANCH;
    }

    public function collectStatus(bool $forceUpdateCheck = false): array
    {
        $status = [
            'hostname' => $this->getHostname(),
            'os' => $this->getOsInfo(),
            'uptime' => $this->getUptime(),
            'cpu' => ['used_percent' => null],
            'memory' => ['total_mb' => null, 'used_mb' => null, 'free_mb' => null],
            'disk' => ['total_gb' => null, 'used_gb' => null, 'free_gb' => null],
            'network' => 'Unavailable',
            'internet' => 'Unavailable',
            'services' => [],
            'raid' => 'Unavailable',
            'last_update' => null,
        ];

        $status['cpu']['used_percent'] = $this->readCpuUsage();
        $status['memory'] = $this->readMemoryUsage();
        $status['disk'] = $this->readDiskUsage();
        $status['network'] = $this->readNetworkStatus();
        $status['internet'] = $this->readInternetStatus();
        $status['services'] = $this->readServiceStatus();
        $status['raid']        = $this->readRaidStatus();
        $status['last_update']  = $this->getLatestHistoryEntry();
        $status['update_check'] = $this->checkForUpdates($forceUpdateCheck);

        return $status;
    }

    public function runUpdateDirect(): array
    {
        $repoPath = ROOTPATH;
        $logFile  = WRITEPATH . 'system_update.log';

        // Extend PHP time limit for large ZIP download + file sync
        @set_time_limit(300);

        // Remove any stale 'running' entries from previous failed attempts
        $this->purgeStaleRunning();

        try {
            $zipUrl  = "https://github.com/" . $this->getGithubOwner() . "/" . $this->getGithubRepo() . "/archive/refs/heads/" . $this->getGithubBranch() . ".zip";
            $tempDir = sys_get_temp_dir();
            $zipFile = $tempDir . '/hms_update_' . time() . '.zip';

            // Fetch latest commit info for tracking (fail-safe, non-blocking)
            $latestInfo = $this->fetchLatestCommitInfo();

            file_put_contents($logFile, '[' . date('Y-m-d H:i:s') . "] Downloading: {$zipUrl}\n", FILE_APPEND);

            $zipContent = @file_get_contents($zipUrl);
            if ($zipContent === false) {
                throw new \Exception('Failed to download from GitHub. Check network connectivity.');
            }
            if (!file_put_contents($zipFile, $zipContent)) {
                throw new \Exception('Failed to write ZIP to temp directory.');
            }

            $zipSize = number_format(filesize($zipFile) / 1024, 1) . ' KB';
            file_put_contents($logFile, '[' . date('Y-m-d H:i:s') . "] Downloaded ZIP: {$zipSize}\n", FILE_APPEND);

            $zip = new \ZipArchive();
            if ($zip->open($zipFile) !== true) {
                throw new \Exception('Failed to open downloaded ZIP file.');
            }
            $extractDir = $tempDir . '/hms_extract_' . time();
            if (!mkdir($extractDir)) {
                throw new \Exception('Failed to create extraction directory.');
            }
            $zip->extractTo($extractDir);
            $zip->close();

            $dirs = array_diff(scandir($extractDir), ['.', '..']);
            if (empty($dirs)) {
                throw new \Exception('Downloaded ZIP appears to be empty.');
            }
            $extractedRepoDir = $extractDir . '/' . reset($dirs);

            $syncStats = $this->syncFiles($extractedRepoDir, $repoPath, $logFile);
            $this->deleteDirectory($extractDir);
            @unlink($zipFile);

            // Run automated post-deploy pipeline (migrations + post-update scripts + cache clear)
            $postDeploy = $this->runPostDeployPipeline($logFile);

            $failedCount = count($syncStats['failed'] ?? []);
            $allHealthy = $postDeploy['ok'] && $failedCount === 0;
            if ($failedCount > 0) {
                $successMsg = "HMS updated with {$failedCount} file permission error(s) — check Details";
            } elseif (!$postDeploy['ok']) {
                $successMsg = 'HMS files updated from GitHub, but post-deploy step reported warnings';
            } else {
                $successMsg = 'HMS updated successfully from GitHub (ZIP + Migrate + Scripts)';
            }
            $completedAt = date('Y-m-d H:i:s');
            $shaLine = !empty($latestInfo['sha']) ? "\nCommit: " . substr($latestInfo['sha'], 0, 7) . ($latestInfo['message'] ? ' — ' . $latestInfo['message'] : '') : '';
            $commitDateFormatted = !empty($latestInfo['date']) ? $this->formatLocalDateTime($latestInfo['date']) : '';
            $commitDateLine = $commitDateFormatted !== '' ? "\nCommit Date: {$commitDateFormatted}" : '';
            $syncSummary = "\nFiles Synced: " . (int) ($syncStats['copied'] ?? 0) . ($failedCount > 0 ? " (FAILED: {$failedCount})" : '');
            if ($failedCount > 0) {
                $sampleFailed = array_slice($syncStats['failed'], 0, 15);
                $syncSummary .= "\nFailed Files (fix ownership with chown -R www-data:www-data):\n  - " . implode("\n  - ", $sampleFailed);
            }
            $postDeployLog = "\n\n--- Post-Deploy Pipeline ---\n" . $postDeploy['log'];
            $this->appendHistory([
                'timestamp' => $completedAt,
                'type'      => 'update',
                'status'    => $allHealthy ? 'success' : 'warning',
                'message'   => $successMsg,
                'detail'    => "Downloaded: {$zipSize}\nSource: {$zipUrl}{$shaLine}{$commitDateLine}{$syncSummary}\nCompleted: {$completedAt}{$postDeployLog}",
            ]);
            file_put_contents($logFile, '[' . $completedAt . "] SUCCESS: {$successMsg}\n", FILE_APPEND);

            // Save deployed SHA & metadata so update checker knows what version is live
            if (!empty($latestInfo['sha'])) {
                file_put_contents($this->deployedShaPath, $latestInfo['sha']);
            }
            @file_put_contents($this->deployedMetaPath, json_encode([
                'sha'         => $latestInfo['sha'] ?? '',
                'message'     => $latestInfo['message'] ?? '',
                'author'      => $latestInfo['author'] ?? '',
                'commit_date' => $latestInfo['date'] ?? '',
                'deployed_at' => $completedAt,
                'method'      => 'zip',
            ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
            @unlink($this->updateCachePath); // invalidate cache so next check is fresh

            return [
                'ok'          => true,
                'message'     => $successMsg,
                'commit'      => !empty($latestInfo['sha']) ? substr($latestInfo['sha'], 0, 7) : '',
                'commit_date' => $commitDateFormatted,
                'deployed_at' => $completedAt,
                'post_deploy' => $postDeploy,
            ];

        } catch (\Throwable $e) {
            $errorMsg = $e->getMessage();
            $this->appendHistory([
                'timestamp' => date('Y-m-d H:i:s'),
                'type'      => 'update',
                'status'    => 'failed',
                'message'   => 'HMS update failed',
                'detail'    => $errorMsg,
            ]);
            file_put_contents($logFile, '[' . date('Y-m-d H:i:s') . "] FAILED: {$errorMsg}\n", FILE_APPEND);
            return ['ok' => false, 'message' => $errorMsg];
        }
    }

    public function canUseGitPull(): array
    {
        if (!function_exists('exec')) {
            return ['available' => false, 'reason' => 'PHP exec() is disabled in php.ini'];
        }
        $repoPath = rtrim(ROOTPATH, '/\\');
        $gitBin = $this->findGitCommand();
        if ($gitBin === null) {
            return ['available' => false, 'reason' => 'Git binary not found on server'];
        }
        $gitDir = $repoPath . DIRECTORY_SEPARATOR . '.git';
        if (!is_dir($gitDir)) {
            return ['available' => false, 'reason' => 'Not a Git repository (deployed via ZIP)'];
        }
        if (!is_writable($gitDir)) {
            return ['available' => false, 'reason' => '.git directory is not writable by web server user'];
        }
        return ['available' => true, 'reason' => '', 'git' => $gitBin];
    }

    public function runUpdateGitPull(): array
    {
        $repoPath = rtrim(ROOTPATH, '/\\');
        $logFile  = WRITEPATH . 'system_update.log';
        @set_time_limit(180);
        $this->purgeStaleRunning();

        try {
            $check = $this->canUseGitPull();
            if (empty($check['available'])) {
                throw new RuntimeException($check['reason'] ?? 'Git pull is not available on this server.');
            }
            $gitBin = (string) $check['git'];
            $owner  = $this->getGithubOwner();
            $repo   = $this->getGithubRepo();
            $branch = $this->getGithubBranch();
            $repoUrl = "https://github.com/{$owner}/{$repo}.git";

            file_put_contents($logFile, '[' . date('Y-m-d H:i:s') . "] Starting Git Pull from {$repoUrl} ({$branch})\n", FILE_APPEND);

            $oldHeadRes = $this->execGit($gitBin, $repoPath, 'rev-parse HEAD');
            $oldSha = $oldHeadRes['exit_code'] === 0 ? trim($oldHeadRes['output']) : '';

            $fetchRes = $this->execGit($gitBin, $repoPath, 'fetch --prune ' . escapeshellarg($repoUrl) . ' ' . escapeshellarg($branch));
            if ($fetchRes['exit_code'] !== 0) {
                throw new RuntimeException('git fetch failed: ' . trim($fetchRes['output']));
            }

            $fetchHeadRes = $this->execGit($gitBin, $repoPath, 'rev-parse FETCH_HEAD');
            $newSha = $fetchHeadRes['exit_code'] === 0 ? trim($fetchHeadRes['output']) : '';

            $resetRes = $this->execGit($gitBin, $repoPath, 'reset --hard FETCH_HEAD');
            if ($resetRes['exit_code'] !== 0) {
                throw new RuntimeException('git reset failed: ' . trim($resetRes['output']));
            }

            $msgRes    = $this->execGit($gitBin, $repoPath, 'log -1 --format=%s HEAD');
            $authorRes = $this->execGit($gitBin, $repoPath, 'log -1 --format=%an HEAD');
            $dateRes   = $this->execGit($gitBin, $repoPath, 'log -1 --format=%cI HEAD');

            $commitMsg    = trim($msgRes['output']);
            $commitAuthor = trim($authorRes['output']);
            $commitDate   = trim($dateRes['output']);
            $commitDateFormatted = $commitDate !== '' ? $this->formatLocalDateTime($commitDate) : '';

            $changesDetail = '';
            if ($oldSha !== '' && $newSha !== '' && $oldSha !== $newSha) {
                $logDiffRes = $this->execGit($gitBin, $repoPath, 'log --oneline ' . escapeshellarg($oldSha . '..' . $newSha));
                $statRes    = $this->execGit($gitBin, $repoPath, 'diff --stat ' . escapeshellarg($oldSha . '..' . $newSha));
                if (trim($logDiffRes['output']) !== '') {
                    $changesDetail .= "\nCommits Pulled:\n" . trim($logDiffRes['output']);
                }
                if (trim($statRes['output']) !== '') {
                    $changesDetail .= "\n\nFiles Changed:\n" . trim($statRes['output']);
                }
            } elseif ($oldSha !== '' && $oldSha === $newSha) {
                $changesDetail = "\nStatus: Already at latest commit.";
            }

            // Run automated post-deploy pipeline (migrations + post-update scripts + cache clear)
            $postDeploy = $this->runPostDeployPipeline($logFile);

            $completedAt = date('Y-m-d H:i:s');
            $shortNew = $newSha !== '' ? substr($newSha, 0, 7) : '';
            $shortOld = $oldSha !== '' ? substr($oldSha, 0, 7) : '';
            if (!$postDeploy['ok']) {
                $successMsg = 'Git Pull completed, but post-deploy step reported warnings';
            } elseif ($oldSha !== '' && $oldSha === $newSha) {
                $successMsg = 'HMS code already up to date — migrations & scripts verified';
            } else {
                $successMsg = 'HMS updated successfully via Git Pull (+ Migrate & Scripts)';
            }

            $detail  = "Method: Git Pull (fast delta)\n";
            $detail .= "Source: {$owner}/{$repo} ({$branch})\n";
            if ($shortOld !== '' && $shortNew !== '') {
                $detail .= "Range: {$shortOld} -> {$shortNew}\n";
            }
            if ($shortNew !== '') {
                $detail .= "Commit: {$shortNew}" . ($commitMsg !== '' ? " — {$commitMsg}" : '') . "\n";
            }
            if ($commitDateFormatted !== '') {
                $detail .= "Commit Date: {$commitDateFormatted}\n";
            }
            $detail .= "Completed: {$completedAt}" . $changesDetail;
            $detail .= "\n\n--- Post-Deploy Pipeline ---\n" . $postDeploy['log'];

            $this->appendHistory([
                'timestamp' => $completedAt,
                'type'      => 'update',
                'status'    => $postDeploy['ok'] ? 'success' : 'warning',
                'message'   => $successMsg,
                'detail'    => $detail,
            ]);
            file_put_contents($logFile, '[' . $completedAt . "] SUCCESS (Git Pull): {$shortNew} {$commitMsg}\n", FILE_APPEND);

            if ($newSha !== '') {
                file_put_contents($this->deployedShaPath, $newSha);
            }
            @file_put_contents($this->deployedMetaPath, json_encode([
                'sha'         => $newSha,
                'message'     => $commitMsg,
                'author'      => $commitAuthor,
                'commit_date' => $commitDate,
                'deployed_at' => $completedAt,
                'method'      => 'git_pull',
            ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
            @unlink($this->updateCachePath);

            return [
                'ok'          => true,
                'message'     => $successMsg,
                'commit'      => $shortNew,
                'commit_date' => $commitDateFormatted,
                'deployed_at' => $completedAt,
                'post_deploy' => $postDeploy,
            ];
        } catch (\Throwable $e) {
            $errorMsg = $e->getMessage();
            $this->appendHistory([
                'timestamp' => date('Y-m-d H:i:s'),
                'type'      => 'update',
                'status'    => 'failed',
                'message'   => 'Git Pull update failed',
                'detail'    => $errorMsg,
            ]);
            file_put_contents($logFile, '[' . date('Y-m-d H:i:s') . "] FAILED (Git Pull): {$errorMsg}\n", FILE_APPEND);
            return ['ok' => false, 'message' => $errorMsg];
        }
    }

    private function execGit(string $gitBin, string $repoPath, string $args): array
    {
        if (!function_exists('exec')) {
            return ['exit_code' => 1, 'output' => 'PHP exec() is disabled'];
        }
        $normalizedPath = str_replace('\\', '/', $repoPath);
        $cmd = escapeshellarg($gitBin)
            . ' -c safe.directory=' . escapeshellarg($normalizedPath)
            . ' -C ' . escapeshellarg($repoPath)
            . ' ' . $args . ' 2>&1';

        if (DIRECTORY_SEPARATOR === '/') {
            $cmd = 'GIT_TERMINAL_PROMPT=0 ' . $cmd;
        }

        $lines = [];
        $code = 0;
        @exec($cmd, $lines, $code);

        return [
            'exit_code' => (int) $code,
            'output'    => implode("\n", $lines),
        ];
    }

    public function runPostDeployOnly(): array
    {
        $logFile = WRITEPATH . 'system_update.log';
        @set_time_limit(180);
        try {
            $result = $this->runPostDeployPipeline($logFile);
            $completedAt = date('Y-m-d H:i:s');

            $msg = $result['ok']
                ? 'Migrations & post-update scripts completed successfully'
                : 'Post-deploy tasks completed with warnings (check details)';

            $this->appendHistory([
                'timestamp' => $completedAt,
                'type'      => 'migrate',
                'status'    => $result['ok'] ? 'success' : 'warning',
                'message'   => $msg,
                'detail'    => $result['log'],
            ]);

            return [
                'ok'      => $result['ok'],
                'message' => $msg,
                'log'     => $result['log'],
            ];
        } catch (\Throwable $e) {
            $errorMsg = 'Post-deploy failed: ' . $e->getMessage();
            @file_put_contents($logFile, '[' . date('Y-m-d H:i:s') . "] ERROR: {$errorMsg}\n", FILE_APPEND);
            return [
                'ok'      => false,
                'message' => $errorMsg,
                'log'     => $errorMsg,
            ];
        }
    }

    public function runPostDeployPipeline(string $logFile): array
    {
        $logs = [];
        $allOk = true;
        $manifest = $this->readLocalReleaseManifest();
        $shouldMigrate = !isset($manifest['run_migrations']) || !empty($manifest['run_migrations']);
        $shouldClearCache = !isset($manifest['clear_cache']) || !empty($manifest['clear_cache']);

        // 1. Run Database Migrations
        if ($shouldMigrate) {
            $mig = $this->runDatabaseMigrations();
            $logs[] = '[Migrations] ' . ($mig['ok'] ? 'OK' : 'WARN') . ': ' . $mig['message'];
            if (!$mig['ok']) {
                $allOk = false;
            }
        } else {
            $logs[] = '[Migrations] Skipped by release manifest.';
        }

        // 2. Run Pending Post-Update Scripts in deploy/updates/
        $scripts = $this->runPendingDeployScripts();
        $logs[] = '[Scripts] ' . $scripts['summary'];
        if (!empty($scripts['details'])) {
            $logs[] = $scripts['details'];
        }
        if (!$scripts['ok']) {
            $allOk = false;
        }

        // 3. Clear Runtime Cache & OPcache
        if ($shouldClearCache) {
            $cacheMsg = $this->clearRuntimeCache();
            $logs[] = '[Cache] ' . $cacheMsg;
        }

        $combined = implode("\n", $logs);
        @file_put_contents($logFile, '[' . date('Y-m-d H:i:s') . "] POST-DEPLOY:\n{$combined}\n", FILE_APPEND);

        return [
            'ok'  => $allOk,
            'log' => $combined,
        ];
    }

    private function runDatabaseMigrations(): array
    {
        // Primary: in-process CI4 MigrationRunner for the App namespace only (matches `php spark migrate`)
        try {
            $migrations = \Config\Services::migrations();
            $migrations->setNamespace('App');
            $migrations->latest();
            return ['ok' => true, 'message' => 'All App database migrations are up to date (CI4 MigrationRunner).'];
        } catch (\Throwable $inProcessErr) {
            // Fallback: try CLI `php spark migrate`
            $repoPath = rtrim(ROOTPATH, '/\\');
            $phpBin = $this->findPhpCliBinary();
            if ($phpBin !== null && function_exists('exec') && file_exists($repoPath . DIRECTORY_SEPARATOR . 'spark')) {
                $cmd = escapeshellarg($phpBin) . ' ' . escapeshellarg($repoPath . DIRECTORY_SEPARATOR . 'spark') . ' migrate 2>&1';
                $lines = [];
                $code = 0;
                @exec($cmd, $lines, $code);
                $out = trim(preg_replace('/\x1b\[[0-9;]*m/', '', implode("\n", $lines)) ?? '');
                if ($code === 0) {
                    return ['ok' => true, 'message' => $out !== '' ? $out : 'Database is up to date (spark migrate).'];
                }
                return ['ok' => false, 'message' => 'Migration failed (in-process: ' . $inProcessErr->getMessage() . '; CLI exit ' . $code . ': ' . $out . ')'];
            }
            return ['ok' => false, 'message' => 'Migration failed: ' . $inProcessErr->getMessage()];
        }
    }

    private function runPendingDeployScripts(): array
    {
        $scriptsDir = rtrim(ROOTPATH, '/\\') . DIRECTORY_SEPARATOR . 'deploy' . DIRECTORY_SEPARATOR . 'updates';
        if (!is_dir($scriptsDir)) {
            return ['ok' => true, 'summary' => 'No deploy/updates directory present.', 'details' => ''];
        }

        $executed = $this->getExecutedScriptsMap();
        $files = @scandir($scriptsDir) ?: [];
        sort($files);

        $phpBin = $this->findPhpCliBinary();
        $canExec = function_exists('exec');
        $ranCount = 0;
        $skippedCount = 0;
        $failedCount = 0;
        $detailLines = [];

        foreach ($files as $file) {
            if ($file === '.' || $file === '..') {
                continue;
            }
            $ext = strtolower(pathinfo($file, PATHINFO_EXTENSION));
            if (!in_array($ext, ['php', 'sh'], true)) {
                continue;
            }
            if (isset($executed[$file]) && ($executed[$file]['status'] ?? '') === 'success') {
                $skippedCount++;
                continue;
            }

            $fullPath = $scriptsDir . DIRECTORY_SEPARATOR . $file;
            if (!is_file($fullPath)) {
                continue;
            }

            if ($ext === 'sh') {
                if (DIRECTORY_SEPARATOR === '\\') {
                    $detailLines[] = "  - {$file}: skipped (Linux shell script on Windows)";
                    continue;
                }
                if (!$canExec) {
                    $failedCount++;
                    $detailLines[] = "  - {$file}: FAILED (PHP exec() is disabled; cannot run .sh script)";
                    continue;
                }
                $cmd = 'bash ' . escapeshellarg($fullPath) . ' 2>&1';
                $lines = [];
                $code = 0;
                @exec($cmd, $lines, $code);
                $output = trim(implode("\n", $lines));
            } else {
                // PHP script: prefer CLI exec() if available, otherwise run safely in-process
                if ($canExec && $phpBin !== null) {
                    $cmd = escapeshellarg($phpBin) . ' ' . escapeshellarg($fullPath) . ' 2>&1';
                    $lines = [];
                    $code = 0;
                    @exec($cmd, $lines, $code);
                    $output = trim(implode("\n", $lines));
                } else {
                    $inProc = $this->runPhpScriptInProcess($fullPath);
                    $code = $inProc['ok'] ? 0 : 1;
                    $output = $inProc['output'];
                }
            }

            if ($code === 0) {
                $ranCount++;
                $executed[$file] = [
                    'status'      => 'success',
                    'executed_at' => date('Y-m-d H:i:s'),
                    'output'      => mb_substr($output, 0, 500),
                ];
                $detailLines[] = "  ✓ {$file}" . ($output !== '' ? ': ' . strtok($output, "\r\n") : '');
            } else {
                $failedCount++;
                $detailLines[] = "  ✗ {$file} (exit {$code}): " . ($output !== '' ? $output : 'Unknown error');
            }
        }

        if ($ranCount > 0) {
            @file_put_contents($this->executedScriptsPath, json_encode($executed, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
        }

        $summary = "{$ranCount} executed, {$skippedCount} already applied" . ($failedCount > 0 ? ", {$failedCount} failed" : '');
        return [
            'ok'      => $failedCount === 0,
            'summary' => $summary,
            'details' => implode("\n", $detailLines),
        ];
    }

    private function runPhpScriptInProcess(string $scriptPath): array
    {
        $source = @file_get_contents($scriptPath);
        if ($source === false) {
            return ['ok' => false, 'output' => 'Unable to read script file'];
        }
        // Guard against scripts calling exit() in-process which would kill the HTTP response
        if (preg_match('/\b(exit|die)\s*\(/i', $source) === 1) {
            return ['ok' => false, 'output' => 'Script contains exit()/die() and cannot run in-process when exec() is disabled'];
        }

        ob_start();
        try {
            $runner = static function (string $__scriptFile) {
                return include $__scriptFile;
            };
            $ret = $runner($scriptPath);
            $output = trim((string) ob_get_clean());
            if ($ret === false) {
                return ['ok' => false, 'output' => $output !== '' ? $output : 'Script returned false'];
            }
            return ['ok' => true, 'output' => $output];
        } catch (\Throwable $e) {
            $output = trim((string) ob_get_clean());
            $err = $e->getMessage();
            return ['ok' => false, 'output' => $output !== '' ? ($output . ' | ' . $err) : $err];
        }
    }

    public function getPendingDeployScripts(): array
    {
        $scriptsDir = rtrim(ROOTPATH, '/\\') . DIRECTORY_SEPARATOR . 'deploy' . DIRECTORY_SEPARATOR . 'updates';
        if (!is_dir($scriptsDir)) {
            return [];
        }
        $executed = $this->getExecutedScriptsMap();
        $files = @scandir($scriptsDir) ?: [];
        sort($files);
        $pending = [];
        foreach ($files as $file) {
            $ext = strtolower(pathinfo($file, PATHINFO_EXTENSION));
            if (!in_array($ext, ['php', 'sh'], true)) {
                continue;
            }
            if (!isset($executed[$file]) || ($executed[$file]['status'] ?? '') !== 'success') {
                $pending[] = $file;
            }
        }
        return $pending;
    }

    private function getExecutedScriptsMap(): array
    {
        if (!file_exists($this->executedScriptsPath)) {
            return [];
        }
        $decoded = @json_decode((string) @file_get_contents($this->executedScriptsPath), true);
        return is_array($decoded) ? $decoded : [];
    }

    private function clearRuntimeCache(): string
    {
        $cleared = 0;
        $cacheDir = WRITEPATH . 'cache';
        if (is_dir($cacheDir)) {
            $items = @scandir($cacheDir) ?: [];
            foreach ($items as $item) {
                if ($item === '.' || $item === '..' || $item === 'index.html' || $item === '.htaccess') {
                    continue;
                }
                $path = $cacheDir . DIRECTORY_SEPARATOR . $item;
                if (is_file($path) && @unlink($path)) {
                    $cleared++;
                }
            }
        }
        $opcacheMsg = '';
        if (function_exists('opcache_reset')) {
            @opcache_reset();
            $opcacheMsg = ' + OPcache reset';
        }
        return "Cleared {$cleared} cache file(s){$opcacheMsg}.";
    }

    private function findPhpCliBinary(): ?string
    {
        if (defined('PHP_BINARY') && PHP_BINARY !== '') {
            $base = strtolower(basename(PHP_BINARY));
            if ((str_starts_with($base, 'php') && !str_contains($base, 'fpm') && !str_contains($base, 'cgi')) && file_exists(PHP_BINARY)) {
                return PHP_BINARY;
            }
        }

        $candidates = [
            '/usr/bin/php',
            '/usr/local/bin/php',
            '/usr/bin/php8.3',
            '/usr/bin/php8.2',
            '/usr/bin/php8.1',
            'C:\\xampp\\php\\php.exe',
        ];
        foreach ($candidates as $path) {
            if (file_exists($path) && (DIRECTORY_SEPARATOR === '\\' || is_executable($path))) {
                return $path;
            }
        }

        $lookupCmd = DIRECTORY_SEPARATOR === '\\' ? 'where php 2>NUL' : 'which php 2>/dev/null';
        $res = $this->runCommand($lookupCmd);
        if ($res['exit_code'] === 0 && trim($res['output']) !== '') {
            $first = trim((string) strtok(trim($res['output']), "\r\n"));
            if ($first !== '' && file_exists($first)) {
                return $first;
            }
        }
        return null;
    }

    private function readLocalReleaseManifest(): array
    {
        $path = rtrim(ROOTPATH, '/\\') . DIRECTORY_SEPARATOR . 'deploy' . DIRECTORY_SEPARATOR . 'release_manifest.json';
        if (!file_exists($path)) {
            return [];
        }
        $decoded = @json_decode((string) @file_get_contents($path), true);
        return is_array($decoded) ? $decoded : [];
    }

    private function fetchRemoteReleaseManifest(): array
    {
        $rawUrl = 'https://raw.githubusercontent.com/' . $this->getGithubOwner() . '/' . $this->getGithubRepo() . '/' . $this->getGithubBranch() . '/deploy/release_manifest.json';
        $ctx = stream_context_create(['http' => [
            'timeout' => 5,
            'header'  => "User-Agent: HMS-CI4-Updater/1.0\r\n",
            'ignore_errors' => true,
        ]]);
        $body = @file_get_contents($rawUrl, false, $ctx);
        if (!is_string($body) || trim($body) === '') {
            return [];
        }
        $decoded = @json_decode($body, true);
        return is_array($decoded) ? $decoded : [];
    }

    private function syncFiles(string $sourceDir, string $destDir, string $logFile): array
    {
        $skip = ['.git', '.gitignore', 'vendor', 'node_modules', 'writable', '.env', '.env.example'];
        $stats = ['copied' => 0, 'failed' => []];
        $rootPrefix = rtrim(str_replace('\\', '/', $destDir), '/') . '/';

        $this->copyRecursive($sourceDir, $destDir, $skip, $logFile, $stats, $rootPrefix);
        file_put_contents($logFile, "File sync completed ({$stats['copied']} copied, " . count($stats['failed']) . " failed)\n", FILE_APPEND);
        return $stats;
    }

    private function copyRecursive(string $src, string $dest, array $skip, string $logFile, array &$stats, string $rootPrefix): void
    {
        $dir = opendir($src);
        if (!$dir) {
            throw new \Exception("Cannot open directory: {$src}");
        }

        while (false !== ($file = readdir($dir))) {
            if ($file === '.' || $file === '..') {
                continue;
            }

            if (in_array($file, $skip, true)) {
                continue;
            }

            $srcPath = $src . '/' . $file;
            $destPath = $dest . '/' . $file;

            if (is_dir($srcPath)) {
                if (!is_dir($destPath)) {
                    @mkdir($destPath, 0755, true);
                }
                $this->copyRecursive($srcPath, $destPath, $skip, $logFile, $stats, $rootPrefix);
            } else {
                $copied = @copy($srcPath, $destPath);
                if (!$copied && file_exists($destPath)) {
                    // On Linux, unlinking a root-owned file inside a www-data-writable directory succeeds
                    @unlink($destPath);
                    $copied = @copy($srcPath, $destPath);
                }
                if ($copied) {
                    $stats['copied']++;
                    if (str_ends_with(strtolower($destPath), '.php') && function_exists('opcache_invalidate')) {
                        @opcache_invalidate($destPath, true);
                    }
                    file_put_contents($logFile, "  ✓ {$file}\n", FILE_APPEND);
                } else {
                    $relPath = str_replace($rootPrefix, '', str_replace('\\', '/', $destPath));
                    $stats['failed'][] = $relPath;
                    file_put_contents($logFile, "  ✗ {$relPath} (copy failed)\n", FILE_APPEND);
                }
            }
        }
        closedir($dir);
    }

    private function deleteDirectory(string $dir): void
    {
        if (!is_dir($dir)) {
            return;
        }
        
        $files = array_diff(scandir($dir), ['.', '..']);
        foreach ($files as $file) {
            $path = $dir . '/' . $file;
            if (is_dir($path)) {
                $this->deleteDirectory($path);
            } else {
                @unlink($path);
            }
        }
        @rmdir($dir);
    }

    private function findGitCommand(): ?string
    {
        // Try common git installation paths (Linux + Windows)
        $gitPaths = [
            '/usr/bin/git',
            '/bin/git',
            '/usr/local/bin/git',
            'C:\\Program Files\\Git\\cmd\\git.exe',
            'C:\\Program Files (x86)\\Git\\cmd\\git.exe',
        ];

        foreach ($gitPaths as $path) {
            if (file_exists($path) && (DIRECTORY_SEPARATOR === '\\' || is_executable($path))) {
                return $path;
            }
        }

        // Try to find git in PATH using shell
        $lookupCmd = DIRECTORY_SEPARATOR === '\\'
            ? 'where git 2>NUL'
            : 'which git 2>/dev/null || command -v git 2>/dev/null';
        $result = $this->runCommand($lookupCmd);
        if ($result['exit_code'] === 0 && trim($result['output']) !== '') {
            $firstLine = trim((string) strtok(trim($result['output']), "\r\n"));
            if ($firstLine !== '' && file_exists($firstLine)) {
                return $firstLine;
            }
        }

        return null;
    }

    private function getGitDiagnostics(string $gitPath, string $repoPath): array
    {
        $diagnostics = [
            'git_version' => 'Unknown',
            'git_config_user_name' => 'Not set',
            'git_config_user_email' => 'Not set',
            'remote_url' => 'Not configured',
            'current_branch' => 'Unknown',
            'git_dir_exists' => 'No',
            'git_config_exists' => 'No',
            'repo_is_dirty' => 'Unknown',
        ];

        // Check if .git directory exists
        if (is_dir($repoPath . '/.git')) {
            $diagnostics['git_dir_exists'] = 'Yes';
        }

        // Check if .git/config exists
        if (file_exists($repoPath . '/.git/config')) {
            $diagnostics['git_config_exists'] = 'Yes';
        }

        // Get git version
        $result = $this->runCommand(escapeshellarg($gitPath) . ' --version 2>&1');
        if ($result['exit_code'] === 0 && trim($result['output']) !== '') {
            $diagnostics['git_version'] = trim($result['output']);
        }

        // Get git config using --local flag (repository-specific)
        $result = $this->runCommand('cd ' . escapeshellarg($repoPath) . ' && ' . escapeshellarg($gitPath) . ' config --local user.name 2>&1');
        if ($result['exit_code'] === 0 && trim($result['output']) !== '') {
            $diagnostics['git_config_user_name'] = trim($result['output']);
        } else {
            // Try global config
            $result = $this->runCommand(escapeshellarg($gitPath) . ' config --global user.name 2>&1');
            if ($result['exit_code'] === 0 && trim($result['output']) !== '') {
                $diagnostics['git_config_user_name'] = trim($result['output']) . ' (global)';
            }
        }

        $result = $this->runCommand('cd ' . escapeshellarg($repoPath) . ' && ' . escapeshellarg($gitPath) . ' config --local user.email 2>&1');
        if ($result['exit_code'] === 0 && trim($result['output']) !== '') {
            $diagnostics['git_config_user_email'] = trim($result['output']);
        } else {
            // Try global config
            $result = $this->runCommand(escapeshellarg($gitPath) . ' config --global user.email 2>&1');
            if ($result['exit_code'] === 0 && trim($result['output']) !== '') {
                $diagnostics['git_config_user_email'] = trim($result['output']) . ' (global)';
            }
        }

        // Get remote URL
        $result = $this->runCommand('cd ' . escapeshellarg($repoPath) . ' && ' . escapeshellarg($gitPath) . ' config --get remote.origin.url 2>&1');
        if ($result['exit_code'] === 0 && trim($result['output']) !== '') {
            $diagnostics['remote_url'] = trim($result['output']);
        }

        // Get current branch
        $result = $this->runCommand('cd ' . escapeshellarg($repoPath) . ' && ' . escapeshellarg($gitPath) . ' rev-parse --abbrev-ref HEAD 2>&1');
        if ($result['exit_code'] === 0 && trim($result['output']) !== '') {
            $diagnostics['current_branch'] = trim($result['output']);
        }

        // Check if repo is dirty (has uncommitted changes)
        $result = $this->runCommand('cd ' . escapeshellarg($repoPath) . ' && ' . escapeshellarg($gitPath) . ' status --porcelain 2>&1');
        if ($result['exit_code'] === 0) {
            $diagnostics['repo_is_dirty'] = (trim($result['output']) === '') ? 'No' : 'Yes (has changes)';
        }

        return $diagnostics;
    }

    public function getGitDiagnosticsForWeb(): array
    {
        $repoPath = ROOTPATH;
        $gitPath = $this->findGitCommand();
        
        $info = [
            'timestamp' => date('Y-m-d H:i:s'),
            'php_user' => get_current_user() ?: 'unknown',
            'repo_path' => $repoPath,
            'git_path' => $gitPath ?: 'NOT FOUND',
            'git_version' => 'N/A',
            'directory_exists' => [
                '.git' => is_dir($repoPath . '/.git'),
                '.git/config' => file_exists($repoPath . '/.git/config'),
            ],
            'file_permissions' => [
                '.git_readable' => is_readable($repoPath . '/.git'),
                '.git_writable' => is_writable($repoPath . '/.git'),
                'config_readable' => is_readable($repoPath . '/.git/config'),
                'config_writable' => is_writable($repoPath . '/.git/config'),
            ],
            'git_config_values' => [
                'user.name' => 'NOT SET',
                'user.email' => 'NOT SET',
                'remote.origin.url' => 'NOT SET',
                'current_branch' => 'UNKNOWN',
            ],
            'git_commands_output' => [],
            'troubleshooting_commands' => [],
        ];

        if (!$gitPath) {
            $info['error'] = 'Git binary not found. Tried: /usr/bin/git, /bin/git, /usr/local/bin/git';
            return $info;
        }

        // Get git version
        $result = $this->runCommand(escapeshellarg($gitPath) . ' --version 2>&1');
        $info['git_version'] = trim($result['output']) ?: 'Failed to get version';
        $info['git_commands_output']['--version'] = [
            'exit_code' => $result['exit_code'],
            'output' => $result['output'],
        ];

        // Get user.name
        $result = $this->runCommand('cd ' . escapeshellarg($repoPath) . ' && ' . escapeshellarg($gitPath) . ' config user.name 2>&1');
        if ($result['exit_code'] === 0 && trim($result['output']) !== '') {
            $info['git_config_values']['user.name'] = trim($result['output']);
        }
        $info['git_commands_output']['config_user.name'] = [
            'exit_code' => $result['exit_code'],
            'output' => $result['output'] ?: '(empty)',
        ];

        // Get user.email
        $result = $this->runCommand('cd ' . escapeshellarg($repoPath) . ' && ' . escapeshellarg($gitPath) . ' config user.email 2>&1');
        if ($result['exit_code'] === 0 && trim($result['output']) !== '') {
            $info['git_config_values']['user.email'] = trim($result['output']);
        }
        $info['git_commands_output']['config_user.email'] = [
            'exit_code' => $result['exit_code'],
            'output' => $result['output'] ?: '(empty)',
        ];

        // Get remote origin URL
        $result = $this->runCommand('cd ' . escapeshellarg($repoPath) . ' && ' . escapeshellarg($gitPath) . ' config remote.origin.url 2>&1');
        if ($result['exit_code'] === 0 && trim($result['output']) !== '') {
            $info['git_config_values']['remote.origin.url'] = trim($result['output']);
        }
        $info['git_commands_output']['config_remote.origin.url'] = [
            'exit_code' => $result['exit_code'],
            'output' => $result['output'] ?: '(empty)',
        ];

        // Get current branch
        $result = $this->runCommand('cd ' . escapeshellarg($repoPath) . ' && ' . escapeshellarg($gitPath) . ' rev-parse --abbrev-ref HEAD 2>&1');
        if ($result['exit_code'] === 0 && trim($result['output']) !== '') {
            $info['git_config_values']['current_branch'] = trim($result['output']);
        }
        $info['git_commands_output']['current_branch'] = [
            'exit_code' => $result['exit_code'],
            'output' => $result['output'] ?: '(empty)',
        ];

        // Test git status
        $result = $this->runCommand('cd ' . escapeshellarg($repoPath) . ' && ' . escapeshellarg($gitPath) . ' status 2>&1');
        $info['git_commands_output']['status'] = [
            'exit_code' => $result['exit_code'],
            'output_preview' => substr(trim($result['output']), 0, 200) . (strlen($result['output']) > 200 ? '...' : ''),
        ];

        // Provide troubleshooting commands
        if ($info['git_config_values']['user.name'] === 'NOT SET' || $info['git_config_values']['user.email'] === 'NOT SET') {
            $info['troubleshooting_commands'] = [
                'Run these commands on your server as root:',
                "cd {$repoPath}",
                "sudo -u www-data {$gitPath} config user.name 'www-data'",
                "sudo -u www-data {$gitPath} config user.email 'deploy@localhost'",
                "sudo -u www-data {$gitPath} status",
            ];
        }

        return $info;
    }

    public function checkForUpdates(bool $forceRefresh = false): array
    {
        $deployedMeta = $this->getDeployedMeta();
        $deployedAt = $deployedMeta['deployed_at'] ?? '';
        if ($deployedAt === '') {
            $lastSuccess = $this->getLastSuccessfulUpdateEntry();
            if ($lastSuccess !== null && !empty($lastSuccess['timestamp'])) {
                $deployedAt = (string) $lastSuccess['timestamp'];
            } elseif (file_exists($this->deployedShaPath)) {
                $mtime = @filemtime($this->deployedShaPath);
                if ($mtime !== false) {
                    $deployedAt = date('Y-m-d H:i:s', $mtime);
                }
            }
        }

        $gitCap = $this->canUseGitPull();
        $pendingScripts = $this->getPendingDeployScripts();

        $result = [
            'has_update'            => false,
            'deployed_sha'          => $this->getDeployedSha(),
            'deployed_at'           => $deployedAt,
            'deployed_at_formatted' => $deployedAt !== '' ? $this->formatLocalDateTime($deployedAt) : '',
            'deployed_message'      => (string) ($deployedMeta['message'] ?? ''),
            'latest_sha'            => '',
            'latest_message'        => '',
            'latest_author'         => '',
            'latest_date'           => '',
            'latest_date_formatted' => '',
            'checked_at_formatted'  => '',
            'repo'                  => $this->getGithubOwner() . '/' . $this->getGithubRepo() . ' (' . $this->getGithubBranch() . ')',
            'git_pull_available'    => !empty($gitCap['available']),
            'git_pull_reason'       => (string) ($gitCap['reason'] ?? ''),
            'pending_scripts'       => $pendingScripts,
            'release_manifest'      => [],
            'error'                 => '',
        ];

        // Read cached result if fresh enough and not forced
        if (!$forceRefresh && file_exists($this->updateCachePath)) {
            $cached = @json_decode((string) file_get_contents($this->updateCachePath), true);
            if (is_array($cached) && isset($cached['fetched_at']) && (time() - (int)$cached['fetched_at']) < self::UPDATE_CACHE_TTL) {
                $result['latest_sha']            = (string) ($cached['sha'] ?? '');
                $result['latest_message']        = (string) ($cached['message'] ?? '');
                $result['latest_author']         = (string) ($cached['author'] ?? '');
                $result['latest_date']           = (string) ($cached['date'] ?? '');
                $result['latest_date_formatted'] = $result['latest_date'] !== '' ? $this->formatLocalDateTime($result['latest_date']) : '';
                $result['checked_at_formatted']  = date('d M Y, h:i A', (int) $cached['fetched_at']);
                $result['release_manifest']      = is_array($cached['manifest'] ?? null) ? $cached['manifest'] : [];
                $result['has_update']            = $result['latest_sha'] !== '' && $result['latest_sha'] !== $result['deployed_sha'];
                return $result;
            }
        }

        $info = $this->fetchLatestCommitInfo();
        if (!empty($info['error'])) {
            $result['error'] = $info['error'];
            return $result;
        }

        $manifest = $this->fetchRemoteReleaseManifest();
        $nowTs = time();

        // Cache the result
        @file_put_contents($this->updateCachePath, json_encode([
            'fetched_at' => $nowTs,
            'sha'        => $info['sha'],
            'message'    => $info['message'],
            'author'     => $info['author'],
            'date'       => $info['date'],
            'manifest'   => $manifest,
        ]));

        $result['latest_sha']            = $info['sha'];
        $result['latest_message']        = $info['message'];
        $result['latest_author']         = $info['author'];
        $result['latest_date']           = $info['date'];
        $result['latest_date_formatted'] = $info['date'] !== '' ? $this->formatLocalDateTime($info['date']) : '';
        $result['checked_at_formatted']  = date('d M Y, h:i A', $nowTs);
        $result['release_manifest']      = $manifest;
        $result['has_update']            = $result['latest_sha'] !== '' && $result['latest_sha'] !== $result['deployed_sha'];

        return $result;
    }

    private function fetchLatestCommitInfo(): array
    {
        $apiUrl = "https://api.github.com/repos/" . $this->getGithubOwner() . "/" . $this->getGithubRepo() . "/commits/" . $this->getGithubBranch();
        $ctx = stream_context_create(['http' => [
            'timeout' => 8,
            'header'  => "User-Agent: HMS-CI4-Updater/1.0\r\nAccept: application/vnd.github.v3+json\r\n",
            'ignore_errors' => true,
        ]]);
        $body = @file_get_contents($apiUrl, false, $ctx);
        if ($body === false) {
            return ['sha' => '', 'message' => '', 'author' => '', 'date' => '', 'error' => 'Could not reach GitHub API'];
        }
        $data = json_decode($body, true);
        if (!is_array($data) || empty($data['sha'])) {
            return ['sha' => '', 'message' => '', 'author' => '', 'date' => '', 'error' => 'Unexpected GitHub API response'];
        }
        $firstLine = strtok((string) ($data['commit']['message'] ?? ''), "\r\n");
        $message = mb_strlen((string) $firstLine) > 120 ? mb_substr((string) $firstLine, 0, 117) . '...' : (string) $firstLine;
        $author = (string) ($data['commit']['author']['name'] ?? $data['commit']['committer']['name'] ?? '');
        $date = (string) ($data['commit']['committer']['date'] ?? $data['commit']['author']['date'] ?? '');

        return [
            'sha'     => (string) $data['sha'],
            'message' => $message,
            'author'  => $author,
            'date'    => $date,
            'error'   => '',
        ];
    }

    private function formatLocalDateTime(string $rawDate): string
    {
        $rawDate = trim($rawDate);
        if ($rawDate === '') {
            return '';
        }
        try {
            $tzName = date_default_timezone_get() ?: 'Asia/Kolkata';
            $dt = new \DateTimeImmutable($rawDate);
            $dt = $dt->setTimezone(new \DateTimeZone($tzName));
            return $dt->format('d M Y, h:i A');
        } catch (\Throwable $e) {
            return $rawDate;
        }
    }

    private function getDeployedMeta(): array
    {
        if (!file_exists($this->deployedMetaPath)) {
            return [];
        }
        $decoded = @json_decode((string) @file_get_contents($this->deployedMetaPath), true);
        return is_array($decoded) ? $decoded : [];
    }

    private function getLastSuccessfulUpdateEntry(): ?array
    {
        $history = $this->getHistory();
        for ($i = count($history) - 1; $i >= 0; $i--) {
            if (($history[$i]['type'] ?? '') === 'update' && ($history[$i]['status'] ?? '') === 'success') {
                return $history[$i];
            }
        }
        return null;
    }

    private function getDeployedSha(): string
    {
        if (file_exists($this->deployedShaPath)) {
            $sha = trim((string) @file_get_contents($this->deployedShaPath));
            if ($sha !== '') {
                return $sha;
            }
        }
        $repoPath = rtrim(ROOTPATH, '/\\');
        if (is_dir($repoPath . DIRECTORY_SEPARATOR . '.git')) {
            $gitBin = $this->findGitCommand();
            if ($gitBin !== null) {
                $res = $this->execGit($gitBin, $repoPath, 'rev-parse HEAD');
                if ($res['exit_code'] === 0 && trim($res['output']) !== '') {
                    return trim($res['output']);
                }
            }
        }
        return '';
    }

    public function getHistory(): array
    {
        if (! file_exists($this->historyPath)) {
            return [];
        }

        $json = file_get_contents($this->historyPath);
        if ($json === false || trim($json) === '') {
            return [];
        }

        $data = json_decode($json, true);
        return is_array($data) ? array_slice($data, -20) : [];
    }

    private function purgeStaleRunning(): void
    {
        if (!file_exists($this->historyPath)) return;
        $json = @file_get_contents($this->historyPath);
        $data = is_string($json) ? json_decode($json, true) : [];
        if (!is_array($data)) return;
        // Mark any existing 'running' entries as 'timeout' so they don't pile up
        $changed = false;
        foreach ($data as &$entry) {
            if (($entry['status'] ?? '') === 'running') {
                $entry['status'] = 'timeout';
                $entry['detail'] = 'Process did not complete (PHP timeout or server error).';
                $changed = true;
            }
        }
        unset($entry);
        if ($changed) {
            file_put_contents($this->historyPath, json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
        }
    }

    private function appendHistory(array $entry): void
    {
        $history = $this->getHistory();
        $history[] = $entry;
        file_put_contents($this->historyPath, json_encode($history, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
    }

    private function safeCommand(string $command): string
    {
        $result = $this->runCommand($command);
        return $result['output'] ?: 'Unavailable';
    }

    private function runCommand(string $command): array
    {
        if (! function_exists('shell_exec')) {
            return ['exit_code' => 1, 'output' => ''];
        }

        $output = shell_exec($command) ?: '';
        $exitCode = 0;
        if ($output === '' && ! $this->commandExists($command)) {
            $exitCode = 127;
        }

        return [
            'exit_code' => $exitCode,
            'output' => trim((string) $output),
        ];
    }

    private function getHostname(): string
    {
        if (function_exists('gethostname')) {
            $hostname = gethostname();
            if ($hostname !== false) {
                return $hostname;
            }
        }

        $result = $this->safeCommand('hostname');
        return $result !== 'Unavailable' ? $result : 'Unknown';
    }

    private function getOsInfo(): string
    {
        if (function_exists('php_uname')) {
            return php_uname();
        }

        $result = $this->safeCommand('uname -a');
        return $result !== 'Unavailable' ? $result : 'Unknown';
    }

    private function getUptime(): string
    {
        $result = $this->safeCommand('uptime');
        if ($result !== 'Unavailable') {
            return $result;
        }

        // Fallback: read from /proc/uptime if available via PHP
        if (file_exists('/proc/uptime')) {
            $uptimeStr = @file_get_contents('/proc/uptime');
            if ($uptimeStr !== false) {
                $uptimeSeconds = (int) explode(' ', $uptimeStr)[0];
                $days = intdiv($uptimeSeconds, 86400);
                $hours = intdiv($uptimeSeconds % 86400, 3600);
                $minutes = intdiv($uptimeSeconds % 3600, 60);
                return "{$days} days, {$hours} hours, {$minutes} minutes";
            }
        }

        return 'Unavailable';
    }

    private function commandExists(string $command): bool
    {
        if (stripos($command, 'uname') !== false || stripos($command, 'hostname') !== false || stripos($command, 'uptime') !== false) {
            return true;
        }

        return false;
    }

    private function readCpuUsage(): ?float
    {
        // Try shell command first (if available)
        $result = $this->safeCommand('top -bn1 | grep "Cpu(s)" | tail -n 1');
        if ($result !== 'Unavailable' && trim($result) !== '') {
            if (preg_match('/(\d+(?:\.\d+)?)%us/', $result, $matches)) {
                return (float) $matches[1];
            }
        }

        // Fallback: read from /proc/stat if on Linux
        if (file_exists('/proc/stat')) {
            return $this->readCpuUsageFromProcStat();
        }

        // Fallback: use PHP getrusage if available
        if (function_exists('getrusage')) {
            return $this->readCpuUsageFromRusage();
        }

        return null;
    }

    private function readCpuUsageFromProcStat(): ?float
    {
        static $lastStat = null;
        static $lastTime = null;

        $statFile = @file_get_contents('/proc/stat');
        if ($statFile === false) {
            return null;
        }

        $lines = explode("\n", $statFile);
        $cpuLine = $lines[0];
        if (! str_starts_with($cpuLine, 'cpu ')) {
            return null;
        }

        $parts = preg_split('/\s+/', trim($cpuLine));
        if (count($parts) < 5) {
            return null;
        }

        $user = (int) $parts[1];
        $nice = (int) $parts[2];
        $system = (int) $parts[3];
        $idle = (int) $parts[4];
        $iowait = isset($parts[5]) ? (int) $parts[5] : 0;

        $totalTime = microtime(true);
        $total = $user + $nice + $system + $idle + $iowait;
        $work = $user + $nice + $system;

        if ($lastStat === null || $lastTime === null) {
            $lastStat = ['total' => $total, 'work' => $work];
            $lastTime = $totalTime;
            return 0.0;
        }

        $diffTotal = $total - $lastStat['total'];
        $diffWork = $work - $lastStat['work'];

        $lastStat = ['total' => $total, 'work' => $work];
        $lastTime = $totalTime;

        if ($diffTotal <= 0) {
            return 0.0;
        }

        return min(100.0, round(($diffWork / $diffTotal) * 100, 2));
    }

    private function readCpuUsageFromRusage(): ?float
    {
        $rusage = getrusage();
        if (! is_array($rusage)) {
            return null;
        }

        $userTime = ($rusage['ru_utime.tv_sec'] ?? 0) + (($rusage['ru_utime.tv_usec'] ?? 0) / 1000000);
        $systemTime = ($rusage['ru_stime.tv_sec'] ?? 0) + (($rusage['ru_stime.tv_usec'] ?? 0) / 1000000);
        $totalTime = $userTime + $systemTime;

        return min(100.0, (float) ($totalTime * 100));
    }

    private function readMemoryUsage(): array
    {
        $result = $this->safeCommand('free -m');
        if ($result !== 'Unavailable' && trim($result) !== '') {
            $lines = preg_split('/\r\n|\n|\r/', $result);
            if (count($lines) >= 2) {
                $parts = preg_split('/\s+/', trim($lines[1]));
                if (count($parts) >= 3) {
                    return [
                        'total_mb' => (int) ($parts[1] ?? 0),
                        'used_mb' => (int) ($parts[2] ?? 0),
                        'free_mb' => (int) ($parts[3] ?? 0),
                    ];
                }
            }
        }

        // Fallback: use PHP memory functions
        if (function_exists('memory_get_usage') && function_exists('memory_get_peak_usage')) {
            $usage = memory_get_usage(true);
            $peak = memory_get_peak_usage(true);
            $limit = $this->parsePhpMemoryLimit();
            return [
                'total_mb' => (int) ($limit / 1024 / 1024),
                'used_mb' => (int) ($usage / 1024 / 1024),
                'free_mb' => (int) (($limit - $usage) / 1024 / 1024),
            ];
        }

        return ['total_mb' => null, 'used_mb' => null, 'free_mb' => null];
    }

    private function parsePhpMemoryLimit(): int
    {
        $limit = ini_get('memory_limit');
        if ($limit === '-1') {
            return 2147483648; // Default 2GB
        }

        $unit = strtoupper(substr($limit, -1));
        $numeric = (int) rtrim($limit, 'KMGTP');

        return match ($unit) {
            'G' => $numeric * 1024 * 1024 * 1024,
            'M' => $numeric * 1024 * 1024,
            'K' => $numeric * 1024,
            default => $numeric,
        };
    }

    private function readDiskUsage(): array
    {
        $result = $this->safeCommand('df -h /');
        if ($result !== 'Unavailable' && trim($result) !== '') {
            $lines = preg_split('/\r\n|\n|\r/', $result);
            if (count($lines) >= 2) {
                $parts = preg_split('/\s+/', trim($lines[1]));
                if (count($parts) >= 6) {
                    return [
                        'total_gb' => $this->humanToGb((string) ($parts[1] ?? '0')),
                        'used_gb' => $this->humanToGb((string) ($parts[2] ?? '0')),
                        'free_gb' => $this->humanToGb((string) ($parts[3] ?? '0')),
                    ];
                }
            }
        }

        // Fallback: use PHP disk functions
        $rootPath = ROOTPATH;
        if (function_exists('disk_free_space') && function_exists('disk_total_space')) {
            $total = disk_total_space($rootPath);
            $free = disk_free_space($rootPath);
            if ($total !== false && $free !== false) {
                return [
                    'total_gb' => round($total / 1024 / 1024 / 1024, 2),
                    'used_gb' => round(($total - $free) / 1024 / 1024 / 1024, 2),
                    'free_gb' => round($free / 1024 / 1024 / 1024, 2),
                ];
            }
        }

        return ['total_gb' => null, 'used_gb' => null, 'free_gb' => null];
    }

    private function humanToGb(string $value): ?float
    {
        if ($value === '') {
            return null;
        }

        $unit = strtolower(substr($value, -1));
        $numeric = (float) rtrim($value, 'KMGTP');

        return match ($unit) {
            't' => $numeric * 1024,
            'g' => $numeric,
            'm' => $numeric / 1024,
            'k' => $numeric / 1024 / 1024,
            default => $numeric,
        };
    }

    private function readNetworkStatus(): array
    {
        $interfaces = [];

        // Parse /proc/net/fib_trie (most reliable on Linux — no shell needed)
        if (file_exists('/proc/net/fib_trie')) {
            $this->parseInterfacesFromIp($interfaces);
        }

        // Fallback: ifconfig
        if (empty($interfaces)) {
            $this->parseInterfacesFromIfconfig($interfaces);
        }

        // Fallback: hostname -I (no interface names available)
        if (empty($interfaces)) {
            $result = $this->safeCommand('hostname -I');
            if ($result !== 'Unavailable') {
                foreach (preg_split('/\s+/', trim($result)) as $ip) {
                    $ip = trim($ip);
                    if (filter_var($ip, FILTER_VALIDATE_IP) && !$this->isLoopbackIp($ip)) {
                        $interfaces[] = ['name' => '?', 'ip' => $ip, 'type' => $this->guessIfaceType('?', $ip)];
                    }
                }
            }
        }

        // Ultimate fallback: SERVER_ADDR
        if (empty($interfaces) && !empty($_SERVER['SERVER_ADDR'])) {
            $ip = $_SERVER['SERVER_ADDR'];
            if (filter_var($ip, FILTER_VALIDATE_IP) && !$this->isLoopbackIp($ip)) {
                $interfaces[] = ['name' => 'server', 'ip' => $ip, 'type' => 'lan'];
            }
        }

        return $interfaces;
    }

    private function parseInterfacesFromIp(array &$interfaces): void
    {
        $result = $this->safeCommand('/sbin/ip -4 addr show 2>/dev/null');
        if ($result === 'Unavailable' || trim($result) === '') {
            $result = $this->safeCommand('ip -4 addr show 2>/dev/null');
        }
        if ($result === 'Unavailable') return;

        $currentIface = null;
        foreach (explode("\n", $result) as $line) {
            if (preg_match('/^\d+:\s+(\S+):/', $line, $m)) {
                $currentIface = rtrim($m[1], ':');
            } elseif ($currentIface && preg_match('/inet\s+(\d+\.\d+\.\d+\.\d+)/', $line, $m)) {
                $ip = $m[1];
                if (!filter_var($ip, FILTER_VALIDATE_IP) || $this->isLoopbackIp($ip)) continue;
                $interfaces[] = [
                    'name' => $currentIface,
                    'ip'   => $ip,
                    'type' => $this->guessIfaceType($currentIface, $ip),
                ];
            }
        }
    }

    private function parseInterfacesFromIfconfig(array &$interfaces): void
    {
        $result = $this->safeCommand('ifconfig 2>/dev/null');
        if ($result === 'Unavailable') return;

        $currentIface = null;
        foreach (explode("\n", $result) as $line) {
            if (preg_match('/^(\S+):?\s/', $line, $m)) {
                $currentIface = rtrim($m[1], ':');
            } elseif ($currentIface && preg_match('/inet\s+(?:addr:)?(\d+\.\d+\.\d+\.\d+)/', $line, $m)) {
                $ip = $m[1];
                if (!filter_var($ip, FILTER_VALIDATE_IP) || $this->isLoopbackIp($ip)) continue;
                $interfaces[] = [
                    'name' => $currentIface,
                    'ip'   => $ip,
                    'type' => $this->guessIfaceType($currentIface, $ip),
                ];
            }
        }
    }

    // Classify interface as lan/vpn/public based on name and IP range
    private function guessIfaceType(string $name, string $ip): string
    {
        $name = strtolower($name);
        if (str_starts_with($name, 'wg') || str_starts_with($name, 'tun') || str_starts_with($name, 'tap') || str_starts_with($name, 'vpn')) {
            return 'vpn';
        }
        // RFC1918 private ranges
        if (str_starts_with($ip, '192.168.') || str_starts_with($ip, '10.') || preg_match('/^172\.(1[6-9]|2\d|3[01])\./', $ip)) {
            return 'lan';
        }
        return 'public';
    }

    private function getIpFromProcRoute(): ?string
    {
        $lines = file('/proc/net/route', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        if ($lines === false) {
            return null;
        }

        // Find line with destination 00000000 (default route)
        foreach ($lines as $line) {
            $parts = preg_split('/\s+/', trim($line));
            if (count($parts) >= 3 && $parts[1] === '00000000') {
                // parts[0] is interface name
                $ifname = $parts[0];
                // Get IP for this interface from /proc/net/arp or /proc/net/dev_snmp6
                $ip = $this->getIpForInterface($ifname);
                if ($ip) {
                    return $ip;
                }
            }
        }
        return null;
    }

    private function getIpForInterface(string $ifname): ?string
    {
        // Try to get IP by parsing /proc/net/dev output combined with IP resolution
        $result = $this->safeCommand("ip -4 addr show dev " . escapeshellarg($ifname) . " 2>/dev/null | grep -oP 'inet \K[0-9.]+'");
        if ($result !== 'Unavailable' && trim($result) !== '') {
            return trim(preg_split('/\s+/', trim($result))[0] ?? null);
        }
        return null;
    }

    private function getLocalIpViaSocket(): ?string
    {
        try {
            // Create socket and connect to public DNS to determine local IP
            $sock = @fsockopen('8.8.8.8', 53, $errno, $errstr, 2);
            if (!$sock) {
                return null;
            }

            $localName = @getsockname($sock);
            @fclose($sock);

            if ($localName) {
                // getsockname returns array like ['127.0.0.1', 53]
                return is_array($localName) ? ($localName[0] ?? null) : null;
            }
        } catch (\Throwable $e) {
            // Socket operation failed, ignore
        }
        return null;
    }

    private function isLoopbackIp(string $ip): bool
    {
        return strpos($ip, '127.') === 0 || $ip === '::1' || strpos($ip, '::ffff:127.') === 0;
    }

    private function readInternetStatus(): string
    {
        // Method 1: Try ping to Google DNS
        $result = $this->safeCommand('ping -c 1 -W 2 8.8.8.8 2>/dev/null');
        if ($result !== 'Unavailable' && trim($result) !== '' && strpos($result, '100% packet loss') === false && strpos($result, '100.0%') === false) {
            return 'Online';
        }

        // Method 2: Try DNS resolution using nslookup
        $result = $this->safeCommand('nslookup google.com 8.8.8.8 2>/dev/null | grep -i "name:"');
        if ($result !== 'Unavailable' && trim($result) !== '') {
            return 'Online';
        }

        // Method 3: Try dig (DNS query)
        $result = $this->safeCommand('dig @8.8.8.8 google.com +short 2>/dev/null');
        if ($result !== 'Unavailable' && trim($result) !== '') {
            return 'Online';
        }

        // Method 4: Try curl/wget to external site with timeout
        $result = $this->safeCommand('curl -s -m 3 -o /dev/null -w "%{http_code}" https://www.google.com 2>/dev/null');
        if ($result !== 'Unavailable' && trim($result) !== '' && intval($result) >= 200 && intval($result) < 400) {
            return 'Online';
        }

        // Method 5: Try wget HEAD request
        $result = $this->safeCommand('wget --spider -q -T 2 https://www.google.com 2>&1');
        if ($result !== 'Unavailable' && strpos($result, 'HTTP request sent, awaiting response') !== false) {
            return 'Online';
        }

        // Method 6: PHP fsockopen to Google DNS port 53
        $onlineViaSocket = $this->checkInternetViaSocket();
        if ($onlineViaSocket) {
            return 'Online';
        }

        // Method 7: PHP fsockopen to Cloudflare DNS
        $result = $this->safeCommand('curl -s -m 3 -o /dev/null -w "%{http_code}" https://1.1.1.1 2>/dev/null');
        if ($result !== 'Unavailable' && trim($result) !== '' && intval($result) >= 200 && intval($result) < 400) {
            return 'Online';
        }

        // Method 8: Try to resolve google.com using PHP's gethostbyname
        try {
            if (function_exists('gethostbyname')) {
                $ip = @gethostbyname('google.com');
                if ($ip !== 'google.com' && filter_var($ip, FILTER_VALIDATE_IP)) {
                    return 'Online';
                }
            }
        } catch (\Throwable $e) {
            // Ignore errors
        }

        return 'Offline';
    }

    private function checkInternetViaSocket(): bool
    {
        try {
            // Try connecting to Google DNS (8.8.8.8:53)
            $sock = @fsockopen('8.8.8.8', 53, $errno, $errstr, 3);
            if ($sock) {
                @fclose($sock);
                return true;
            }

            // Try Cloudflare DNS (1.1.1.1:53)
            $sock = @fsockopen('1.1.1.1', 53, $errno, $errstr, 3);
            if ($sock) {
                @fclose($sock);
                return true;
            }

            // Try Quad9 DNS (9.9.9.9:53)
            $sock = @fsockopen('9.9.9.9', 53, $errno, $errstr, 3);
            if ($sock) {
                @fclose($sock);
                return true;
            }
        } catch (\Throwable $e) {
            // Ignore socket errors
        }

        return false;
    }

    private function readServiceStatus(): array
    {
        $services = ['nginx', 'apache2', 'php-fpm', 'mariadb', 'mysql', 'sshd'];
        $result = [];
        foreach ($services as $service) {
            $command = 'systemctl is-active ' . escapeshellarg($service) . ' 2>/dev/null';
            $output = $this->safeCommand($command);
            if ($output === 'Unavailable' || trim($output) === '') {
                continue;
            }

            $result[$service] = $output;
        }

        return $result;
    }

    private function readRaidStatus(): array
    {
        if (!file_exists('/proc/mdstat')) {
            return [];
        }

        $content = @file_get_contents('/proc/mdstat');
        if (!is_string($content) || trim($content) === '') {
            return [];
        }

        $arrays = [];
        $lines = explode("\n", $content);
        $i = 0;

        while ($i < count($lines)) {
            $line = trim($lines[$i]);

            // Match array definition: "md0 : active raid1 sda1[0] sdb1[1]"
            if (preg_match('/^(md\d+)\s*:\s*(\w+)\s+(\w+)\s+(.+)$/', $line, $m)) {
                $name   = $m[1];
                $state  = $m[2]; // active / inactive
                $level  = $m[3]; // raid1, raid5, etc.
                $devStr = $m[4];

                // Parse devices: sda1[0], sdb1[1], sdc1[2](F) etc.
                preg_match_all('/(\w+)\[(\d+)\](\(F\)|\(S\))?/', $devStr, $dm);
                $devices = [];
                foreach ($dm[1] as $k => $dev) {
                    $flag = $dm[3][$k] ?? '';
                    $devices[] = [
                        'name'   => $dev,
                        'index'  => (int) $dm[2][$k],
                        'failed' => $flag === '(F)',
                        'spare'  => $flag === '(S)',
                    ];
                }

                // Next line has block count and health: "      1953382400 blocks super 1.2 [2/2] [UU]"
                $health    = 'Unknown';
                $total     = 0;
                $active    = 0;
                $healthStr = '';
                if (isset($lines[$i + 1])) {
                    $next = trim($lines[$i + 1]);
                    // [total/active]
                    if (preg_match('/\[(\d+)\/(\d+)\]/', $next, $nm)) {
                        $total  = (int) $nm[1];
                        $active = (int) $nm[2];
                    }
                    // [UU] or [U_UU] style
                    if (preg_match('/\[([U_]+)\]/', $next, $hm)) {
                        $healthStr = $hm[1];
                    }
                    // Rebuild progress line (line after next)
                    $rebuildProgress = null;
                    if (isset($lines[$i + 2]) && preg_match('/(\d+\.\d+)%/', $lines[$i + 2], $pm)) {
                        $rebuildProgress = (float) $pm[1];
                    }
                }

                $failedCount = substr_count($healthStr, '_');
                if ($state !== 'active') {
                    $health = 'Inactive';
                } elseif ($failedCount === 0 && $active === $total && $total > 0) {
                    $health = 'Healthy';
                } elseif ($failedCount > 0) {
                    $health = 'Degraded';
                } elseif ($total === 0) {
                    $health = 'Unknown';
                } else {
                    $health = 'Rebuilding';
                }

                $arrays[] = [
                    'name'             => $name,
                    'state'            => $state,
                    'level'            => strtoupper($level),
                    'health'           => $health,
                    'health_str'       => $healthStr,
                    'total_drives'     => $total,
                    'active_drives'    => $active,
                    'failed_drives'    => $failedCount,
                    'devices'          => $devices,
                    'rebuild_progress' => $rebuildProgress ?? null,
                ];
            }
            $i++;
        }

        return $arrays;
    }

    private function findWorkingCommand(array $options): ?string
    {
        foreach ($options as $command) {
            if ($this->commandAvailable($command)) {
                return $command;
            }
        }

        return null;
    }

    private function commandAvailable(string $command): bool
    {
        if (! function_exists('shell_exec')) {
            return false;
        }

        if (str_contains($command, 'systemctl') || str_contains($command, 'service') || str_contains($command, 'reboot') || str_contains($command, 'poweroff')) {
            return true;
        }

        $binary = trim((string) preg_split('/\s+/', trim($command))[0]);
        $test = shell_exec('command -v ' . escapeshellarg($binary) . ' 2>/dev/null');
        return trim((string) $test) !== '';
    }

    private function getLatestHistoryEntry(): ?array
    {
        $history = $this->getHistory();
        return $history === [] ? null : end($history);
    }
}
