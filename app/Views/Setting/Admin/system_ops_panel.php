<div class="row g-4">
    <div class="col-12 col-xl-8">
        <div class="card ops-card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="mb-0">Server Overview</h5>
                <div class="d-flex gap-2 align-items-center">
                    <span class="ops-health" id="serverHealthBadge">Healthy</span>
                    <span class="ops-pill success">Live</span>
                </div>
            </div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-6">
                        <div class="border rounded p-3 h-100">
                            <div class="text-muted small">Host</div>
                            <div class="fs-5 fw-semibold"><?= esc($status['hostname'] ?? 'Unknown') ?></div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="border rounded p-3 h-100">
                            <div class="text-muted small">OS</div>
                            <div class="fs-6 fw-semibold"><?= esc($status['os'] ?? 'Unknown') ?></div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="border rounded p-3 h-100">
                            <div class="text-muted small">Uptime</div>
                            <div class="fs-5 fw-semibold"><?= esc($status['uptime'] ?? 'Unknown') ?></div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="border rounded p-3 h-100">
                            <div class="text-muted small">Network</div>
                            <?php
                            $ifaces = $status['network'] ?? [];
                            if (empty($ifaces)): ?>
                                <div class="fs-5 fw-semibold text-muted">Unavailable</div>
                            <?php else: ?>
                                <?php foreach ($ifaces as $iface): ?>
                                    <?php
                                    $typeColor = match($iface['type']) {
                                        'vpn'    => 'text-info',
                                        'public' => 'text-success',
                                        default  => 'text-dark',
                                    };
                                    $typeIcon = match($iface['type']) {
                                        'vpn'    => 'bi-shield-lock',
                                        'public' => 'bi-globe',
                                        default  => 'bi-hdd-network',
                                    };
                                    $typeBadge = match($iface['type']) {
                                        'vpn'    => 'bg-info',
                                        'public' => 'bg-success',
                                        default  => 'bg-secondary',
                                    };
                                    ?>
                                    <div class="d-flex align-items-center gap-2 mb-1">
                                        <i class="bi <?= $typeIcon ?> <?= $typeColor ?>"></i>
                                        <span class="fw-semibold"><?= esc($iface['ip']) ?></span>
                                        <span class="badge <?= $typeBadge ?> ms-1" style="font-size:10px;"><?= esc($iface['name']) ?></span>
                                        <span class="text-muted" style="font-size:10px;"><?= esc(strtoupper($iface['type'])) ?></span>
                                    </div>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-12 col-xl-4">
        <div class="card ops-card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="mb-0">Maintenance Actions</h5>
                <button type="button" class="btn btn-light btn-sm py-0 px-2" id="btnCheckUpdates" title="Check GitHub for latest updates now" style="font-size:12px;">
                    <i class="bi bi-arrow-clockwise me-1"></i>Check Now
                </button>
            </div>
            <div class="card-body d-grid gap-2">
                <?php
                $uc = $status['update_check'] ?? [];
                $hasUpdate = !empty($uc['has_update']);
                $latestMsg = trim((string) ($uc['latest_message'] ?? ''));
                $latestSha = substr((string) ($uc['latest_sha'] ?? ''), 0, 7);
                $deployedSha = substr((string) ($uc['deployed_sha'] ?? ''), 0, 7);
                $latestDate = trim((string) ($uc['latest_date_formatted'] ?? ''));
                $latestAuthor = trim((string) ($uc['latest_author'] ?? ''));
                $deployedAt = trim((string) ($uc['deployed_at_formatted'] ?? ''));
                $checkedAt = trim((string) ($uc['checked_at_formatted'] ?? ''));
                $repoLabel = trim((string) ($uc['repo'] ?? ''));
                $updateError = trim((string) ($uc['error'] ?? ''));
                $gitPullAvailable = !empty($uc['git_pull_available']);
                $gitPullReason = trim((string) ($uc['git_pull_reason'] ?? ''));
                $pendingScripts = is_array($uc['pending_scripts'] ?? null) ? $uc['pending_scripts'] : [];
                $manifest = is_array($uc['release_manifest'] ?? null) ? $uc['release_manifest'] : [];
                $manifestVersion = trim((string) ($manifest['version'] ?? ''));
                $manifestSummary = trim((string) ($manifest['summary'] ?? ''));
                $manifestHighlights = is_array($manifest['highlights'] ?? null) ? $manifest['highlights'] : [];
                ?>
                <?php if ($hasUpdate): ?>
                    <div class="alert alert-warning py-2 px-3 mb-1" style="font-size:13px;">
                        <div class="d-flex align-items-start gap-2">
                            <i class="bi bi-arrow-up-circle-fill text-warning fs-5 mt-1"></i>
                            <div class="flex-grow-1 min-w-0">
                                <div class="d-flex justify-content-between align-items-center flex-wrap gap-1">
                                    <strong>New update available!</strong>
                                    <?php if ($latestSha): ?>
                                        <code class="small"><?= esc($deployedSha ?: 'none') ?> → <?= esc($latestSha) ?></code>
                                    <?php endif; ?>
                                </div>
                                <?php if ($latestMsg !== ''): ?>
                                    <div class="text-dark mt-1" style="line-height:1.35;"><?= esc($latestMsg) ?></div>
                                <?php endif; ?>
                                <?php if ($latestDate !== ''): ?>
                                    <div class="text-muted small mt-1">
                                        <i class="bi bi-clock me-1"></i><strong>Latest Update:</strong> <?= esc($latestDate) ?>
                                        <?php if ($latestAuthor !== ''): ?>
                                            <span class="ms-1">by <?= esc($latestAuthor) ?></span>
                                        <?php endif; ?>
                                    </div>
                                <?php endif; ?>
                                <?php if (!empty($manifestHighlights)): ?>
                                    <div class="mt-2 pt-2 border-top border-warning-subtle">
                                        <div class="fw-semibold small text-dark mb-1">
                                            What's New<?= $manifestVersion !== '' ? ' (v' . esc($manifestVersion) . ')' : '' ?>:
                                        </div>
                                        <ul class="mb-0 ps-3 small text-dark" style="line-height:1.35;">
                                            <?php foreach (array_slice($manifestHighlights, 0, 5) as $item): ?>
                                                <li><?= esc((string) $item) ?></li>
                                            <?php endforeach; ?>
                                        </ul>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                <?php elseif ($updateError === '' && $deployedSha !== ''): ?>
                    <div class="alert alert-success py-2 px-3 mb-1" style="font-size:13px;">
                        <div class="d-flex align-items-start gap-2">
                            <i class="bi bi-check-circle-fill text-success fs-5 mt-1"></i>
                            <div class="flex-grow-1 min-w-0">
                                <div class="d-flex justify-content-between align-items-center flex-wrap gap-1">
                                    <strong>Up to date</strong>
                                    <code class="small"><?= esc($deployedSha) ?></code>
                                </div>
                                <?php if ($latestMsg !== ''): ?>
                                    <div class="text-dark mt-1" style="line-height:1.35;"><?= esc($latestMsg) ?></div>
                                <?php endif; ?>
                                <?php if ($latestDate !== ''): ?>
                                    <div class="text-muted small mt-1">
                                        <i class="bi bi-clock me-1"></i><strong>Latest Update:</strong> <?= esc($latestDate) ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                <?php elseif ($updateError !== ''): ?>
                    <div class="alert alert-secondary py-2 px-3 mb-1 small">
                        <i class="bi bi-info-circle me-1"></i><?= esc($updateError) ?>
                    </div>
                <?php endif; ?>

                <div class="border rounded bg-light px-3 py-2 small text-muted">
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <span><i class="bi bi-calendar-check me-1"></i>Last Deployed:</span>
                        <span class="fw-semibold text-dark"><?= $deployedAt !== '' ? esc($deployedAt) : 'Not deployed yet' ?></span>
                    </div>
                    <?php if ($latestDate !== ''): ?>
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <span><i class="bi bi-git me-1"></i>GitHub Latest:</span>
                            <span class="fw-semibold text-dark"><?= esc($latestDate) ?></span>
                        </div>
                    <?php endif; ?>
                    <?php if ($repoLabel !== ''): ?>
                        <div class="d-flex justify-content-between align-items-center" style="font-size:11px;">
                            <span><i class="bi bi-github me-1"></i>Source:</span>
                            <span class="font-monospace text-truncate ms-2" title="<?= esc($repoLabel, 'attr') ?>"><?= esc($repoLabel) ?></span>
                        </div>
                    <?php endif; ?>
                    <?php if ($checkedAt !== ''): ?>
                        <div class="text-end mt-1" style="font-size:10px;">Checked: <?= esc($checkedAt) ?></div>
                    <?php endif; ?>
                </div>

                <div class="d-flex flex-wrap gap-1 justify-content-center" style="font-size:11px;">
                    <span class="badge bg-light text-secondary border"><i class="bi bi-arrow-down-circle me-1"></i>Auto Pull</span>
                    <span class="badge bg-light text-secondary border"><i class="bi bi-database-check me-1"></i>Auto Migrate</span>
                    <span class="badge bg-light text-secondary border"><i class="bi bi-terminal me-1"></i>Post Scripts</span>
                    <span class="badge bg-light text-secondary border"><i class="bi bi-lightning-charge me-1"></i>Cache Clear</span>
                </div>

                <?php if ($gitPullAvailable): ?>
                    <button class="btn <?= $hasUpdate ? 'btn-warning' : 'btn-success' ?> position-relative"
                            id="btnUpdateGitPull"
                            data-latest-sha="<?= esc($latestSha, 'attr') ?>"
                            data-latest-date="<?= esc($latestDate, 'attr') ?>"
                            data-latest-msg="<?= esc($latestMsg, 'attr') ?>"
                            title="Fast delta update using git pull + DB migrations + post-update scripts">
                        <i class="bi bi-git me-1"></i>Quick Update (Git Pull + Migrate)
                        <?php if ($hasUpdate): ?>
                            <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger" style="font-size:10px;">NEW</span>
                        <?php endif; ?>
                    </button>
                    <button class="btn btn-outline-secondary btn-sm"
                            id="btnUpdateDirectGithub"
                            data-latest-sha="<?= esc($latestSha, 'attr') ?>"
                            data-latest-date="<?= esc($latestDate, 'attr') ?>"
                            data-latest-msg="<?= esc($latestMsg, 'attr') ?>"
                            title="Download full ZIP archive from GitHub + DB migrations + post-update scripts">
                        <i class="bi bi-cloud-download me-1"></i>Full ZIP Deploy (Fallback)
                    </button>
                <?php else: ?>
                    <button class="btn <?= $hasUpdate ? 'btn-warning' : 'btn-success' ?> position-relative"
                            id="btnUpdateDirectGithub"
                            data-latest-sha="<?= esc($latestSha, 'attr') ?>"
                            data-latest-date="<?= esc($latestDate, 'attr') ?>"
                            data-latest-msg="<?= esc($latestMsg, 'attr') ?>"
                            title="Download and deploy latest from GitHub + DB migrations + post-update scripts">
                        <i class="bi bi-cloud-download me-1"></i>Deploy from GitHub (ZIP + Migrate)
                        <?php if ($hasUpdate): ?>
                            <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger" style="font-size:10px;">NEW</span>
                        <?php endif; ?>
                    </button>
                    <?php if ($gitPullReason !== ''): ?>
                        <div class="text-muted text-center" style="font-size:11px;">
                            <i class="bi bi-info-circle me-1"></i>Git Pull unavailable: <?= esc($gitPullReason) ?>
                        </div>
                    <?php endif; ?>
                <?php endif; ?>

                <button class="btn btn-outline-primary btn-sm" id="btnRunPostDeploy" title="Run pending database migrations, post-update scripts, and clear cache">
                    <i class="bi bi-database-gear me-1"></i>Run Migrations &amp; Scripts
                    <?php if (count($pendingScripts) > 0): ?>
                        <span class="badge bg-primary ms-1"><?= count($pendingScripts) ?></span>
                    <?php endif; ?>
                </button>
            </div>
        </div>
    </div>

    <div class="col-12 col-lg-6">
        <div class="card ops-card">
            <div class="card-header"><h5 class="mb-0">Resource Usage</h5></div>
            <div class="card-body">
                <div class="mb-4">
                    <div class="d-flex justify-content-between small text-muted mb-1"><span>CPU</span><span id="cpuPercent"><?= esc((string) ($status['cpu']['used_percent'] ?? 'N/A')) ?>%</span></div>
                    <div class="progress" style="height: 20px; border-radius: 4px; overflow: hidden;">
                        <div class="progress-bar bg-success" id="cpuBar" role="progressbar" style="width: <?= (float) ($status['cpu']['used_percent'] ?? 0) ?>%; transition: width 0.3s ease;" aria-valuenow="<?= (float) ($status['cpu']['used_percent'] ?? 0) ?>" aria-valuemin="0" aria-valuemax="100"></div>
                    </div>
                </div>
                <div class="mb-4">
                    <div class="d-flex justify-content-between small text-muted mb-1">
                        <span>RAM</span>
                        <span id="ramPercent">
                            <?php 
                            $ramTotal = (int) ($status['memory']['total_mb'] ?? 0);
                            $ramUsed = (int) ($status['memory']['used_mb'] ?? 0);
                            $ramPercent = $ramTotal > 0 ? round(($ramUsed / $ramTotal) * 100) : 0;
                            echo esc((string) $ramUsed) . ' / ' . esc((string) $ramTotal) . ' MB (' . $ramPercent . '%)';
                            ?>
                        </span>
                    </div>
                    <div class="progress" style="height: 20px; border-radius: 4px; overflow: hidden;">
                        <div class="progress-bar bg-info" id="ramBar" role="progressbar" style="width: <?= $ramPercent ?>%; transition: width 0.3s ease;" aria-valuenow="<?= $ramPercent ?>" aria-valuemin="0" aria-valuemax="100"></div>
                    </div>
                </div>
                <div>
                    <div class="d-flex justify-content-between small text-muted mb-1">
                        <span>Disk</span>
                        <span id="diskPercent">
                            <?php 
                            $diskTotal = (float) ($status['disk']['total_gb'] ?? 0);
                            $diskUsed = (float) ($status['disk']['used_gb'] ?? 0);
                            $diskPercent = $diskTotal > 0 ? round(($diskUsed / $diskTotal) * 100) : 0;
                            echo esc((string) $diskUsed) . ' / ' . esc((string) $diskTotal) . ' GB (' . $diskPercent . '%)';
                            ?>
                        </span>
                    </div>
                    <div class="progress" style="height: 20px; border-radius: 4px; overflow: hidden;">
                        <div class="progress-bar bg-warning" id="diskBar" role="progressbar" style="width: <?= $diskPercent ?>%; transition: width 0.3s ease;" aria-valuenow="<?= $diskPercent ?>" aria-valuemin="0" aria-valuemax="100"></div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-12 col-lg-6">
        <div class="card ops-card">
            <div class="card-header"><h5 class="mb-0">Services & RAID</h5></div>
            <div class="card-body">
                <div class="mb-3">
                    <div class="small text-muted">Internet</div>
                    <?php $inet = $status['internet'] ?? 'Unavailable'; ?>
                    <span class="badge <?= $inet === 'Online' ? 'bg-success' : 'bg-danger' ?> fs-6">
                        <i class="bi <?= $inet === 'Online' ? 'bi-wifi' : 'bi-wifi-off' ?>"></i>
                        <?= esc($inet) ?>
                    </span>
                </div>
                <div class="mb-3">
                    <div class="small text-muted mb-1">Services</div>
                    <div class="d-flex flex-wrap gap-1">
                        <?php foreach ($status['services'] ?? [] as $svc => $state): ?>
                            <span class="badge <?= $state === 'running' ? 'bg-success' : 'bg-secondary' ?>"><?= esc($svc) ?></span>
                        <?php endforeach; ?>
                    </div>
                </div>

                <?php
                $raidArrays = $status['raid'] ?? [];
                ?>
                <div class="small text-muted mb-2">RAID Arrays</div>
                <?php if (empty($raidArrays)): ?>
                    <div class="d-flex align-items-center gap-2 text-muted">
                        <i class="bi bi-hdd-stack fs-5"></i>
                        <span class="small">No RAID detected</span>
                    </div>
                <?php else: ?>
                    <?php foreach ($raidArrays as $arr): ?>
                        <?php
                        $health = $arr['health'] ?? 'Unknown';
                        $healthColor = match($health) {
                            'Healthy'   => 'success',
                            'Degraded'  => 'danger',
                            'Rebuilding'=> 'warning',
                            default     => 'secondary',
                        };
                        $healthIcon = match($health) {
                            'Healthy'   => 'bi-shield-check',
                            'Degraded'  => 'bi-shield-exclamation',
                            'Rebuilding'=> 'bi-arrow-repeat',
                            default     => 'bi-question-circle',
                        };
                        $healthStr  = $arr['health_str'] ?? '';
                        ?>
                        <div class="border rounded p-2 mb-2" style="background: #f8f9fa;">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <div>
                                    <span class="fw-bold"><?= esc($arr['name']) ?></span>
                                    <span class="badge bg-secondary ms-1"><?= esc($arr['level']) ?></span>
                                    <span class="text-muted small ms-1"><?= esc($arr['state']) ?></span>
                                </div>
                                <span class="badge bg-<?= $healthColor ?>">
                                    <i class="bi <?= $healthIcon ?>"></i> <?= esc($health) ?>
                                </span>
                            </div>

                            <!-- Drive visual indicators -->
                            <div class="d-flex gap-1 flex-wrap mb-1">
                                <?php
                                // Build per-slot health from health_str [UU_] etc.
                                $slots = str_split($healthStr);
                                foreach ($arr['devices'] ?? [] as $di => $dev):
                                    $slotOk = ($slots[$dev['index']] ?? '_') === 'U';
                                    if ($dev['spare']) {
                                        $driveColor = 'bg-info'; $driveIcon = 'bi-hdd'; $driveTitle = 'Spare';
                                    } elseif ($dev['failed']) {
                                        $driveColor = 'bg-danger'; $driveIcon = 'bi-hdd'; $driveTitle = 'Failed';
                                    } elseif ($slotOk) {
                                        $driveColor = 'bg-success'; $driveIcon = 'bi-hdd-fill'; $driveTitle = 'Healthy';
                                    } else {
                                        $driveColor = 'bg-danger'; $driveIcon = 'bi-hdd'; $driveTitle = 'Failed';
                                    }
                                ?>
                                    <div class="d-flex flex-column align-items-center" title="<?= esc($dev['name']) ?> — <?= $driveTitle ?>">
                                        <span class="badge <?= $driveColor ?> p-2">
                                            <i class="bi <?= $driveIcon ?> fs-6"></i>
                                        </span>
                                        <span class="text-muted" style="font-size:10px;"><?= esc($dev['name']) ?></span>
                                    </div>
                                <?php endforeach; ?>
                            </div>

                            <!-- Drive count summary -->
                            <div class="small text-muted">
                                <?= esc((string)$arr['active_drives']) ?>/<?= esc((string)$arr['total_drives']) ?> drives active
                                <?php if (($arr['failed_drives'] ?? 0) > 0): ?>
                                    &mdash; <span class="text-danger fw-semibold"><?= esc((string)$arr['failed_drives']) ?> failed</span>
                                <?php endif; ?>
                                <?php if ($arr['rebuild_progress'] !== null): ?>
                                    &mdash; Rebuilding <?= esc((string)$arr['rebuild_progress']) ?>%
                                    <div class="progress mt-1" style="height:6px;">
                                        <div class="progress-bar bg-warning" style="width:<?= esc((string)$arr['rebuild_progress']) ?>%"></div>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="col-12 col-lg-6">
        <div class="card ops-card">
            <div class="card-header"><h5 class="mb-0">Latest Events</h5></div>
            <div class="card-body">
                <ul class="ops-timeline">
                    <?php foreach (array_slice($history, 0, 6) as $entry): ?>
                        <li>
                            <div class="fw-semibold"><?= esc((string) ($entry['type'] ?? '')) ?></div>
                            <div class="small text-muted"><?= esc((string) ($entry['timestamp'] ?? '')) ?></div>
                            <div class="small"><?= esc((string) ($entry['message'] ?? '')) ?></div>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>
        </div>
    </div>

    <div class="col-12 col-lg-6">
        <div class="card ops-card">
            <div class="card-header"><h5 class="mb-0">Update History</h5></div>
            <div class="card-body">
                <?php if (empty($history)) : ?>
                    <div class="text-muted">No history yet.</div>
                <?php else : ?>
                    <div class="table-responsive">
                        <table class="table table-sm align-middle mb-0">
                            <thead>
                                <tr>
                                    <th>Time</th>
                                    <th>Type</th>
                                    <th>Status</th>
                                    <th>Message</th>
                                    <th>Details</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($history as $entry): ?>
                                    <tr>
                                        <td><?= esc((string) ($entry['timestamp'] ?? '')) ?></td>
                                        <td><?= esc((string) ($entry['type'] ?? '')) ?></td>
                                        <td>
                                            <?php $st = (string) ($entry['status'] ?? ''); ?>
                                            <span class="ops-pill <?= match($st) { 'success' => 'success', 'failed' => 'danger', 'timeout' => 'danger', default => 'warning' } ?>"><?= esc($st) ?></span>
                                        </td>
                                        <td><?= esc((string) ($entry['message'] ?? '')) ?></td>
                                        <td>
                                            <?php $det = (string)($entry['detail'] ?? ''); ?>
                                            <?php if ($det !== ''): ?>
                                                <button class="btn btn-sm btn-outline-secondary" type="button" data-bs-toggle="modal" data-bs-target="#detailModal" data-detail="<?= esc($det) ?>" title="Show details">
                                                    <i class="bi bi-info-circle"></i>
                                                </button>
                                            <?php else: ?>
                                                <span class="text-muted small">—</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
