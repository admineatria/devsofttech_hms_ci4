<section class="content">
    <div class="pagetitle">
        <h1>System Operations</h1>
        <nav>
            <ol class="breadcrumb">
                <li class="breadcrumb-item">Admin</li>
                <li class="breadcrumb-item active">System Operations</li>
            </ol>
        </nav>
    </div>

    <style>
        .ops-card { border: 1px solid #e2e8f0; border-radius: 14px; background: #fff; box-shadow: 0 8px 24px rgba(0,0,0,.04); }
        .ops-card .card-header { background: linear-gradient(135deg, #0d6efd, #0dcaf0); color: white; border-radius: 14px 14px 0 0; }
        .ops-pill { display:inline-block; padding:4px 10px; border-radius:999px; font-size:12px; font-weight:600; }
        .ops-pill.success { background:#d1fae5; color:#065f46; }
        .ops-pill.warning { background:#fef3c7; color:#92400e; }
        .ops-pill.danger { background:#fee2e2; color:#991b1b; }
        .ops-health { display:inline-flex; align-items:center; gap:6px; padding:6px 10px; border-radius:999px; font-size:12px; font-weight:600; background:#f8fafc; color:#1f2937; }
        .ops-health::before { content:''; width:8px; height:8px; border-radius:50%; background:#22c55e; display:inline-block; }
        .ops-health.warning::before { background:#f59e0b; }
        .ops-health.danger::before { background:#ef4444; }
        .ops-timeline { border-left:2px solid #e2e8f0; margin:0; padding-left:16px; }
        .ops-timeline li { position:relative; padding-bottom:12px; }
        .ops-timeline li::before { content:''; position:absolute; left:-22px; top:4px; width:10px; height:10px; border-radius:50%; background:#0d6efd; }
    </style>

    <div id="systemOpsPanel">
        <?= view('Setting/Admin/system_ops_panel', ['status' => $status, 'history' => $history]) ?>
    </div>

    <!-- Detail Modal: outside #systemOpsPanel so panel refresh never destroys it -->
    <div class="modal fade" id="detailModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Operation Details</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <pre id="detailContent" style="max-height:400px; overflow-y:auto; background:#f8f9fa; padding:12px; border-radius:4px; white-space:pre-wrap; word-break:break-word;"></pre>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>

    <script>
        function setHealthState(state) {
            if (typeof $ === 'undefined') return;
            var badge = $('#serverHealthBadge');
            if (!badge.length) return;
            badge.removeClass('warning danger').addClass(state === 'warning' ? 'warning' : (state === 'danger' ? 'danger' : ''));
            badge.text(state === 'warning' ? 'Warning' : (state === 'danger' ? 'Critical' : 'Healthy'));
        }

        function refreshPanel(forceCheck) {
            if (typeof $ === 'undefined') return;
            // Skip refresh while detail modal is open to avoid destroying its DOM
            if ($('#detailModal').hasClass('show')) return;
            var url = '<?= base_url('setting/admin/system-ops/panel') ?>' + (forceCheck ? '?force_check=1' : '');
            $.ajax({
                url: url,
                type: 'GET',
                dataType: 'html',
                success: function (html) {
                    $('#systemOpsPanel').html(html);
                },
                error: function () {
                    if (typeof notify === 'function') {
                        notify('warning', 'Refresh', 'Unable to refresh system status right now.');
                    }
                }
            });
        }

        var sysOpsCsrf = {
            name: '<?= csrf_token() ?>',
            hash: '<?= csrf_hash() ?>'
        };

        function postAction(url, data, button) {
            if (typeof $ === 'undefined') return;
            var originalHtml = '';
            if (button) {
                originalHtml = button.innerHTML;
                button.disabled = true;
                button.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span>Working... Please wait';
            }
            var payload = Object.assign({}, data || {});
            payload[sysOpsCsrf.name] = sysOpsCsrf.hash;

            $.ajax({
                url: url,
                type: 'POST',
                dataType: 'json',
                headers: {
                    'X-CSRF-TOKEN': sysOpsCsrf.hash
                },
                data: payload,
                success: function (response) {
                    if (response && response.csrfName && response.csrfHash) {
                        sysOpsCsrf.name = response.csrfName;
                        sysOpsCsrf.hash = response.csrfHash;
                    }
                    if (response && response.ok) {
                        var msg = response.message || 'Completed';
                        if (response.commit) {
                            msg += ' (Commit ' + response.commit + ')';
                        }
                        notify('success', 'Success', msg);
                    } else {
                        notify('error', 'Attention', (response && response.message) ? response.message : 'Action could not be completed');
                    }
                },
                error: function (xhr, status, err) {
                    var errMsg = 'Request failed';
                    if (xhr && xhr.responseJSON && (xhr.responseJSON.message || xhr.responseJSON.error)) {
                        errMsg = xhr.responseJSON.message || xhr.responseJSON.error;
                    } else if (xhr && xhr.status) {
                        errMsg = 'HTTP ' + xhr.status + (err ? ' (' + err + ')' : '');
                    }
                    notify('error', 'Attention', errMsg);
                },
                complete: function () {
                    if (button) {
                        button.disabled = false;
                        button.innerHTML = originalHtml;
                    }
                    setTimeout(function(){ refreshPanel(true); }, 1500);
                }
            });
        }

        if (typeof $ !== 'undefined') {
            setHealthState('healthy');
            setInterval(function(){ refreshPanel(false); }, 30000);

            // Populate detail modal from data-detail attribute on the triggering button
            $(document).on('show.bs.modal', '#detailModal', function(e) {
                var btn = e.relatedTarget;
                var detail = btn ? ($(btn).data('detail') || '') : '';
                $('#detailContent').text(detail);
            });

            // Clean up backdrop on modal hidden (prevents stuck overlay after panel refresh)
            $(document).on('hidden.bs.modal', '#detailModal', function() {
                $('.modal-backdrop').remove();
                $('body').removeClass('modal-open').css('padding-right', '');
            });

            $(document).off('click', '#btnCheckUpdates')
                .on('click', '#btnCheckUpdates', function() {
                    var btn = this;
                    btn.disabled = true;
                    btn.innerHTML = '<span class="spinner-border spinner-border-sm"></span>';
                    refreshPanel(true);
                });

            $(document).off('click', '#btnRunPostDeploy')
                .on('click', '#btnRunPostDeploy', function(){
                    if (!confirm('Run pending database migrations, post-update scripts, and clear cache now?')) return;
                    postAction('<?= base_url('setting/admin/system-ops/runPostDeploy') ?>', {}, this);
                });

            $(document).off('click', '#btnUpdateGitPull')
                .on('click', '#btnUpdateGitPull', function(){
                    var $btn = $(this);
                    var sha = $btn.data('latest-sha') || '';
                    var dateStr = $btn.data('latest-date') || '';
                    var msg = $btn.data('latest-msg') || '';
                    var promptText = 'Run Quick Update (Git Pull + DB Migrate + Post Scripts)?\n';
                    if (sha) promptText += '\nCommit: ' + sha;
                    if (dateStr) promptText += '\nUpdated: ' + dateStr;
                    if (msg) promptText += '\nDetails: ' + msg;
                    promptText += '\n\nThis will pull changed files, run database migrations, execute pending post-update scripts, and clear cache.';
                    if (!confirm(promptText)) return;
                    postAction('<?= base_url('setting/admin/system-ops/updateGit') ?>', {}, this);
                });

            $(document).off('click', '#btnUpdateDirectGithub')
                .on('click', '#btnUpdateDirectGithub', function(){
                    var $btn = $(this);
                    var sha = $btn.data('latest-sha') || '';
                    var dateStr = $btn.data('latest-date') || '';
                    var msg = $btn.data('latest-msg') || '';
                    var promptText = 'Deploy latest HMS code from GitHub (Full ZIP)?\n';
                    if (sha) promptText += '\nCommit: ' + sha;
                    if (dateStr) promptText += '\nUpdated: ' + dateStr;
                    if (msg) promptText += '\nDetails: ' + msg;
                    promptText += '\n\nThis will download the full repository ZIP and update application files.';
                    if (!confirm(promptText)) return;
                    postAction('<?= base_url('setting/admin/system-ops/updateDirect') ?>', {}, this);
                });
        }
    </script>
</section>
