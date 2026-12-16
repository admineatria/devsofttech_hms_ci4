<?php
/**
 * Reusable Record-Scoped Mobile Approval Gate View
 * Used when a staff user opens a locked record (e.g. verified lab report re-edit,
 * archived old report reprint) without an active record-scoped grant.
 */
$gateTitle = $gate_title ?? 'Record Locked — Approval Required';
$gateSummary = $gate_summary ?? 'Department Head approval is required for this patient record.';
$eligibleApprover = $eligible_approver ?? null;
$patientLabel = $patient_label ?? '';
$recordLabel = $record_label ?? '';
$actionType = $action_type ?? 'record_access';
$moduleScope = $module_scope ?? 'diagnosis';
$entityType = $entity_type ?? 'lab_request';
$entityId = (string) ($entity_id ?? '');
$patientId = (int) ($patient_id ?? 0);
$referenceId = $reference_id ?? ($entityType . '-' . $entityId);
$requiredPermission = $required_permission ?? '';
$reloadUrl = $reload_url ?? current_url();
?>
<div class="container py-4" style="max-width: 640px;">
    <div class="card border-0 shadow-sm">
        <div class="card-header <?= $eligibleApprover ? 'bg-warning-subtle text-dark' : 'bg-danger text-white' ?> py-3 d-flex align-items-center gap-2">
            <i class="bi <?= $eligibleApprover ? 'bi-lock-fill text-warning' : 'bi-shield-x' ?> fs-5"></i>
            <h5 class="mb-0 fw-bold"><?= esc($gateTitle) ?></h5>
        </div>
        <div class="card-body p-4">
            <p class="mb-2 fw-semibold text-dark"><?= esc($gateSummary) ?></p>
            <div class="small text-muted mb-3">
                <?php if ($patientLabel !== '') : ?>
                    <span class="me-3"><i class="bi bi-person-badge"></i> <strong>Patient:</strong> <?= esc($patientLabel) ?></span>
                <?php endif ?>
                <?php if ($recordLabel !== '') : ?>
                    <span><i class="bi bi-file-earmark-lock"></i> <strong>Record:</strong> <?= esc($recordLabel) ?></span>
                <?php endif ?>
            </div>

            <?php if (! empty($eligibleApprover)) : ?>
                <div class="alert alert-light border small mb-3">
                    <div><i class="bi bi-person-check-fill text-success me-1"></i> <strong>Department Approver:</strong> <?= esc((string) ($eligibleApprover['approver_name'] ?? '')) ?></div>
                    <div class="text-muted">Mobile App Notify: <code><?= esc((string) ($eligibleApprover['approver_email'] ?? '')) ?></code></div>
                    <div class="text-muted mt-1">Scope: This approval unlocks <strong>only this specific record</strong> and automatically re-locks after finalization.</div>
                </div>

                <div class="mb-3">
                    <label class="form-label small fw-semibold" for="rag_reason_input">Reason for Access / Edit</label>
                    <input type="text" class="form-control form-control-sm" id="rag_reason_input" maxlength="200" placeholder="e.g. Typo correction in value / patient requested duplicate copy">
                </div>

                <button type="button" class="btn btn-primary" id="btn_rag_request_approval">
                    <i class="bi bi-phone-vibrate"></i> Request Approval on Mobile App
                </button>
                <div class="small text-danger mt-2" id="rag_error_box"></div>

                <script>
                (function() {
                    var btn = document.getElementById('btn_rag_request_approval');
                    if (!btn) return;
                    btn.addEventListener('click', function() {
                        if (typeof window.requestMobileApproval !== 'function') {
                            document.getElementById('rag_error_box').textContent = 'Mobile approval modal is not loaded on this page.';
                            return;
                        }
                        var reasonVal = (document.getElementById('rag_reason_input').value || '').trim();
                        window.requestMobileApproval({
                            action_type: <?= json_encode($actionType) ?>,
                            reference_id: <?= json_encode($referenceId) ?>,
                            module_scope: <?= json_encode($moduleScope) ?>,
                            required_permission: <?= json_encode($requiredPermission) ?>,
                            strict_approver: 1,
                            approver_email: <?= json_encode((string) ($eligibleApprover['approver_email'] ?? '')) ?>,
                            summary: <?= json_encode($gateSummary) ?> + (reasonVal ? (' — Reason: ' + reasonVal) : ''),
                            details: {
                                module: <?= json_encode($moduleScope) ?>,
                                patient_id: <?= $patientId ?>,
                                entity_type: <?= json_encode($entityType) ?>,
                                entity_id: <?= json_encode($entityId) ?>,
                                reason: reasonVal || 'Record access requested'
                            },
                            onApproved: function(requestUuid) {
                                $.ajax({
                                    url: '<?= base_url('notify-approval/grant-record-access') ?>',
                                    method: 'POST',
                                    dataType: 'json',
                                    data: {
                                        approval_request_uuid: requestUuid,
                                        patient_id: <?= $patientId ?>,
                                        module_scope: <?= json_encode($moduleScope) ?>,
                                        entity_type: <?= json_encode($entityType) ?>,
                                        entity_id: <?= json_encode($entityId) ?>,
                                        action_type: <?= json_encode($actionType) ?>,
                                        reference_id: <?= json_encode($referenceId) ?>,
                                        required_permission: <?= json_encode($requiredPermission) ?>,
                                        reason: reasonVal
                                    }
                                }).done(function(res) {
                                    if (res && res.ok) {
                                        window.location.href = <?= json_encode($reloadUrl) ?>;
                                    } else {
                                        document.getElementById('rag_error_box').textContent = (res && res.message) || 'Unable to unlock record.';
                                    }
                                }).fail(function(xhr) {
                                    var r = xhr.responseJSON || {};
                                    document.getElementById('rag_error_box').textContent = r.message || 'Unable to grant record access.';
                                });
                            }
                        });
                    });
                })();
                </script>
            <?php else : ?>
                <div class="alert alert-danger mb-0">
                    <strong>Access Denied:</strong> You do not have permission for this record, and your assigned Department Approver does not hold the required authority (or no Department Approver is mapped to your account).
                </div>
            <?php endif ?>
        </div>
    </div>
</div>
