<?php
if (! function_exists('hospital_setting_value')) {
    helper('common');
}
$canOpenPrescription = false;
$authUser = function_exists('auth') ? auth()->user() : null;
if ($authUser) {
    if (method_exists($authUser, 'can') && $authUser->can('opd.doctor-panel.access')) {
        $canOpenPrescription = true;
    }
}
$opdConsultV2Enabled = hospital_setting_value('HMS_OPD_CONSULT_V2_ENABLED', '0') === '1';
$opdAiConsultBetaEnabled = hospital_setting_value('HMS_OPD_AI_CONSULT_BETA_ENABLED', '0') === '1';
?>
<div class="table-responsive">
    <table class="table table-sm table-striped align-middle mb-0"<?= !empty($tableId) ? ' id="' . esc((string) $tableId, 'attr') . '"' : '' ?>>
        <thead>
        <tr>
            <th>OPD No.</th>
            <th>Current Patient</th>
            <?php if (!empty($showQueue)) : ?><th>Q No.</th><?php endif; ?>
            <th>UHID</th>
            <th>OPD Type</th>
            <th width="620">Action</th>
        </tr>
        </thead>
        <tbody>
        <?php if (!empty($rows)) : ?>
            <?php foreach ($rows as $idx => $row) : ?>
                <?php $hasVitals = isset($row->has_vitals) && (int) $row->has_vitals === 1; ?>
                <?php $isBookedTab = ($tabType ?? '') === 'booking'; ?>
                <?php $isConfirmedForQueue = (int) ($row->is_confirmed_for_queue ?? 0) === 1; ?>
                <?php $hasPrescription = (int) ($row->has_prescription ?? 0) === 1; ?>
                <?php $hasQueueNo = (int) ($row->queue_no ?? 0) > 0; ?>
                <?php $showFullActions = $hasPrescription || $isConfirmedForQueue; ?>
                <?php $serialNo = ((int) $idx) + 1; ?>
                <tr data-opd-id="<?= esc((int) ($row->opd_id ?? 0)) ?>" data-has-vitals="<?= esc((int) ($row->has_vitals ?? 0)) ?>" data-has-prescription="<?= esc($showFullActions ? 1 : 0) ?>">
                    <td><?= esc($row->opd_code ?? '') ?></td>
                    <td><?= esc(($row->P_name ?? '') . ' { ' . ($row->p_rname ?? '') . ' }') ?></td>
                    <?php if (!empty($showQueue)) : ?><td><?= esc($serialNo) ?></td><?php endif; ?>
                    <td><?= esc($row->p_code ?? '') ?></td>
                    <td><?= esc($row->opd_type ?? '') ?> / Amt: <?= esc($row->opd_fee_amount ?? '') ?></td>
                    <td>
                        <?php if ($isBookedTab) : ?>
                            <?php if ($isConfirmedForQueue) : ?>
                                <button type="button" class="btn btn-outline-success btn-sm btn-opd-create-queue" data-opdid="<?= esc((int) ($row->opd_id ?? 0)) ?>" title="Queue">
                                    Queue
                                </button>
                            <?php else : ?>
                                <a class="btn btn-outline-primary btn-sm" title="Go For Payment" href="javascript:load_form('/Opd/invoice/<?= esc((int) ($row->opd_id ?? 0)) ?>','OPD Invoice');">
                                    Go For Payment
                                </a>
                            <?php endif; ?>
                        <?php else : ?>
                            <?php if (!empty($showQueue) && !$hasQueueNo) : ?>
                                <button type="button" class="btn btn-outline-success btn-sm btn-opd-create-queue" data-opdid="<?= esc((int) ($row->opd_id ?? 0)) ?>" title="Queue">
                                    Queue
                                </button>
                            <?php endif; ?>
                            <?php if ($canOpenPrescription && $showFullActions) : ?>
                                <a class="btn btn-outline-primary btn-sm" title="Consult" href="javascript:load_form('/Opd_prescription/Prescription/<?= esc((int) ($row->opd_id ?? 0)) ?>','Consult');">
                                    Consult
                                </a>
                                <?php if ($opdConsultV2Enabled) : ?>
                                    <a class="btn btn-primary btn-sm btn-opd-consult-v2" title="OPD Consult v2 (AI Workspace)" aria-label="OPD Consult v2 (AI Workspace)" href="<?= esc(base_url('opd-v2/consult/' . (int) ($row->opd_id ?? 0))) ?>" target="_blank" rel="noopener">
                                        <i class="bi bi-stars"></i>
                                    </a>
                                <?php endif; ?>
                                <?php if ($opdAiConsultBetaEnabled) : ?>
                                    <a class="btn btn-outline-dark btn-sm" title="AI Consult (Beta Shadow Trial — Does not modify live Rx)" href="<?= esc(base_url('opd-ai/consult/' . (int) ($row->opd_id ?? 0))) ?>" target="_blank" rel="noopener">
                                        AI Consult <span class="badge bg-warning text-dark">Beta</span>
                                    </a>
                                <?php endif; ?>
                            <?php endif; ?>
                            <?php if ($showFullActions) : ?>
                                <button type="button" class="btn <?= $hasVitals ? 'btn-success' : 'btn-warning text-dark' ?> btn-sm btn-opd-vitals" title="<?= $hasVitals ? 'Vitals Filled' : 'Vitals' ?>" data-opdid="<?= esc((int) ($row->opd_id ?? 0)) ?>" data-patient="<?= esc(($row->P_name ?? '') . ' { ' . ($row->p_rname ?? '') . ' }') ?>">
                                    <?= $hasVitals ? 'Vitals ✓' : 'Vitals' ?>
                                </button>
                            <?php endif; ?>
                            <button type="button" class="btn btn-outline-info btn-sm btn-opd-scan" title="Scan" data-opdid="<?= esc((int) ($row->opd_id ?? 0)) ?>">
                                Scan
                            </button>
                            <button type="button" class="btn btn-outline-secondary btn-sm btn-opd-scan" title="Upload Scan" data-opdid="<?= esc((int) ($row->opd_id ?? 0)) ?>">
                                Upload
                            </button>
                            <button type="button" class="btn btn-outline-dark btn-sm btn-opd-scan-list" title="Scan Document List" data-opdid="<?= esc((int) ($row->opd_id ?? 0)) ?>">
                                Scan Doc List
                            </button>
                        <?php endif; ?>

                        <?php if (($tabType ?? '') === 'waiting' && $showFullActions) : ?>
                            <button type="button" class="btn btn-outline-success btn-sm btn-opd-status" data-opd-id="<?= esc((int) ($row->opd_id ?? 0)) ?>" data-opd-status="2" title="Visit Done">
                                Visit Done
                            </button>
                        <?php elseif (($tabType ?? '') === 'visited') : ?>
                            <button type="button" class="btn btn-success btn-sm btn-opd-status" data-opd-id="<?= esc((int) ($row->opd_id ?? 0)) ?>" data-opd-status="2" title="Visit Done">
                                Visit Done
                            </button>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
        <?php else : ?>
            <tr><td colspan="<?= !empty($showQueue) ? '6' : '5' ?>" class="text-muted">No records.</td></tr>
        <?php endif; ?>
        </tbody>
    </table>
</div>


