<div class="container-fluid py-3" id="mobileAppSetupRoot">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div>
            <h5 class="fw-bold mb-0"><i class="bi bi-qr-code-scan text-primary me-2"></i>Mobile App &amp; Dual Connectivity QR Setup</h5>
            <small class="text-muted">Configure Local Hospital LAN IP &amp; Outside Live URL for E-Atria Android Phones &amp; Tablets (CareVerify, Nursing, Doctor, Pharmacy).</small>
        </div>
        <div class="d-flex gap-2">
            <a href="<?= base_url('downloads/EAtria-Care.apk') ?>" download="EAtria-Care.apk" class="btn btn-sm btn-success fw-semibold">
                <i class="bi bi-android2 me-1"></i>Download E-Atria Care APK (Native)
            </a>
            <a href="<?= base_url('app/care-verify') ?>" target="_blank" class="btn btn-sm btn-outline-primary">
                <i class="bi bi-fingerprint me-1"></i>Open CareVerify App
            </a>
            <button type="button" class="btn btn-sm btn-dark" onclick="window.print()">
                <i class="bi bi-printer me-1"></i>Print QR Cards
            </button>
        </div>
    </div>

    <div id="masAlertBox" class="d-none mb-3"></div>

    <div class="row g-3">
        <!-- Left: Configuration Form -->
        <div class="col-lg-5">
            <div class="card shadow-sm border-0 h-100">
                <div class="card-header bg-white fw-bold">
                    <i class="bi bi-sliders me-1 text-primary"></i>Server &amp; APK Configuration
                </div>
                <div class="card-body">
                    <form id="masConfigForm">
                        <div class="mb-3">
                            <label class="form-label small fw-bold">Hospital Code / ID</label>
                            <input type="text" class="form-control form-control-sm" name="hospital_id" id="masHospitalId" value="<?= esc($hospital_id) ?>" required>
                        </div>

                        <div class="mb-3">
                            <label class="form-label small fw-bold">Local Hospital LAN Server URL (QR #1 — Offline Wi-Fi)</label>
                            <input type="text" class="form-control form-control-sm font-monospace" name="lan_url" id="masLanUrl" value="<?= esc($lan_url) ?>" placeholder="http://192.168.1.50">
                            <?php if (! empty($detected_ips)): ?>
                                <div class="mt-1 d-flex flex-wrap gap-1 align-items-center">
                                    <span class="small text-muted">Detected LAN IPs:</span>
                                    <?php foreach ($detected_ips as $ip): ?>
                                        <button type="button" class="btn btn-xs btn-outline-secondary py-0 px-2 mas-ip-chip" data-ip="<?= esc($ip) ?>" style="font-size:11px;"><?= esc($ip) ?></button>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                            <div class="form-text">Android tablets &amp; phones inside hospital Wi-Fi connect directly to this IP — no hosts file or router DNS needed.</div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label small fw-bold">Optional Local VirtualHost Header</label>
                            <input type="text" class="form-control form-control-sm font-monospace" name="host_header" id="masHostHeader" value="<?= esc($host_header) ?>" placeholder="e.g. hms.local (leave blank if direct IP)">
                        </div>

                        <div class="mb-3">
                            <label class="form-label small fw-bold">Outside / Live Cloud URL (QR #2 — 4G/5G Remote Access)</label>
                            <input type="text" class="form-control form-control-sm font-monospace" name="live_url" id="masLiveUrl" value="<?= esc($live_url) ?>" placeholder="https://hospital.e-atria.net">
                            <div class="form-text">Only scan QR #2 on phones/tablets authorized to access HMIS from outside the hospital.</div>
                        </div>

                        <div class="form-check form-switch mb-3">
                            <input class="form-check-input" type="checkbox" id="masFirebaseEnabled" name="firebase_enabled" value="1" <?= $firebase_on === '1' ? 'checked' : '' ?>>
                            <label class="form-check-label small fw-semibold" for="masFirebaseEnabled">
                                Enable Optional Google Sign-In &amp; FCM Push (Firebase) for Online / Outside Users
                            </label>
                            <div class="form-text">Never required for offline LAN ward tablets. Only syncs server URL config &amp; sends NHCX query push alerts (zero patient PHI stored in Firebase).</div>
                        </div>

                        <div class="row g-2 mb-3">
                            <div class="col-4">
                                <label class="form-label small fw-bold">APK Version</label>
                                <input type="text" class="form-control form-control-sm" name="apk_version" id="masApkVersion" value="<?= esc($apk_version) ?>">
                            </div>
                            <div class="col-8">
                                <label class="form-label small fw-bold">Local APK Download Path</label>
                                <input type="text" class="form-control form-control-sm font-monospace" name="apk_url" id="masApkUrl" value="<?= esc($apk_url) ?>">
                            </div>
                        </div>

                        <button type="submit" class="btn btn-primary btn-sm w-100 fw-bold" id="masSaveBtn">
                            <i class="bi bi-save me-1"></i>Save Configuration &amp; Refresh QR Codes
                        </button>
                    </form>
                </div>
            </div>
        </div>

        <!-- Right: Dual Connectivity QR Cards -->
        <div class="col-lg-7">
            <div class="row g-3">
                <!-- QR #1: Hospital LAN -->
                <div class="col-md-6">
                    <div class="card shadow-sm border-success h-100">
                        <div class="card-header bg-success text-white fw-bold d-flex justify-content-between align-items-center">
                            <span><i class="bi bi-hdd-network me-1"></i>QR #1 — Hospital LAN</span>
                            <span class="badge bg-white text-success">Inside Only</span>
                        </div>
                        <div class="card-body text-center">
                            <div class="small text-muted mb-2">Scan on Ward Android Tablets &amp; Staff Phones inside Hospital Wi-Fi (works 100% offline).</div>
                            <div id="masQrLan" class="d-inline-block p-2 bg-white border rounded-3 mb-2" style="min-height:218px;min-width:218px;"><?= $qr_lan_svg ?></div>
                            <div class="small font-monospace text-break bg-light p-2 rounded border text-start" id="masQrLanJson" style="font-size:11px;"><?= esc($qr_lan_json) ?></div>
                        </div>
                    </div>
                </div>

                <!-- QR #2: Outside / Live -->
                <div class="col-md-6">
                    <div class="card shadow-sm border-primary h-100">
                        <div class="card-header bg-primary text-white fw-bold d-flex justify-content-between align-items-center">
                            <span><i class="bi bi-cloud-check me-1"></i>QR #2 — Outside / Live</span>
                            <span class="badge bg-white text-primary">Remote / 4G</span>
                        </div>
                        <div class="card-body text-center">
                            <div class="small text-muted mb-2">Scan on Doctors &amp; Admins phones to add outside access alongside LAN config.</div>
                            <div id="masQrLive" class="d-inline-block p-2 bg-white border rounded-3 mb-2" style="min-height:218px;min-width:218px;"><?= $qr_live_svg ?></div>
                            <div class="small font-monospace text-break bg-light p-2 rounded border text-start" id="masQrLiveJson" style="font-size:11px;"><?= esc($qr_live_json) ?></div>
                        </div>
                    </div>
                </div>

                <!-- Quick Instructions -->
                <div class="col-12">
                    <div class="alert alert-light border small mb-0">
                        <div class="fw-bold text-dark mb-1"><i class="bi bi-info-circle text-primary me-1"></i>How Dual Connectivity Works in E-Atria Mobile APK</div>
                        <ul class="mb-0 ps-3">
                            <li><strong>Inside Hospital Wi-Fi:</strong> App pings <code>lan_url/api/v1/care-verify/health</code> (1.5s timeout). If reachable, it runs directly over Hospital LAN IP — zero internet or hosts file needed.</li>
                            <li><strong>Outside Hospital:</strong> If QR #2 is scanned (or restored via optional Google Sign-In), the app automatically switches to <code>live_url</code> over 4G/5G.</li>
                            <li><strong>Ward-Only Tablets:</strong> Simply scan only <strong>QR #1</strong> so the tablet stays strictly locked to the internal Hospital LAN.</li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
(function () {
    const CURRENT_PORT = <?= json_encode((string) ($current_port ?? '80')) ?>;

    document.querySelectorAll('.mas-ip-chip').forEach(btn => {
        btn.addEventListener('click', () => {
            const ip = btn.getAttribute('data-ip');
            if (ip) {
                const suffix = (CURRENT_PORT && CURRENT_PORT !== '80' && CURRENT_PORT !== '443') ? (':' + CURRENT_PORT) : '';
                document.getElementById('masLanUrl').value = 'http://' + ip + suffix;
            }
        });
    });

    document.getElementById('masConfigForm').addEventListener('submit', function (e) {
        e.preventDefault();
        const btn = document.getElementById('masSaveBtn');
        const alertBox = document.getElementById('masAlertBox');
        btn.disabled = true;

        const fd = new FormData(this);
        fetch('<?= base_url('setting/admin/mobile-app-setup/save') ?>', {
            method: 'POST',
            headers: { 'X-Requested-With': 'XMLHttpRequest' },
            credentials: 'same-origin',
            body: fd
        })
        .then(r => r.json())
        .then(res => {
            alertBox.className = 'alert alert-' + (res.status == 1 ? 'success' : 'danger') + ' py-2 px-3 small';
            alertBox.textContent = res.message || 'Saved.';
            if (res.qr_lan_svg) document.getElementById('masQrLan').innerHTML = res.qr_lan_svg;
            if (res.qr_live_svg) document.getElementById('masQrLive').innerHTML = res.qr_live_svg;
            if (res.qr_lan_json) document.getElementById('masQrLanJson').textContent = res.qr_lan_json;
            if (res.qr_live_json) document.getElementById('masQrLiveJson').textContent = res.qr_live_json;
        })
        .catch(err => {
            alertBox.className = 'alert alert-danger py-2 px-3 small';
            alertBox.textContent = err.message || 'Save failed.';
        })
        .finally(() => {
            btn.disabled = false;
        });
    });
})();
</script>
