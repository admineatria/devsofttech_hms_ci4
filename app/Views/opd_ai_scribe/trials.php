<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>OPD AI Scribe — Beta Trial Logs &amp; Comparison</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { background: #f5f7fb; font-size: 0.9rem; }
        .compare-box { background: #fff; border-radius: 8px; }
    </style>
</head>
<body>
<div class="bg-dark text-white py-2 px-3 d-flex justify-content-between align-items-center">
    <div>
        <span class="badge bg-warning text-dark me-2">BETA AUDIT</span>
        <strong>OPD AI Scribe — Trial Logs &amp; Side-by-Side Comparison</strong>
    </div>
    <a href="<?= esc(base_url('opd-ai/trials')) ?>" class="btn btn-outline-light btn-sm">Refresh List</a>
</div>

<div class="container-fluid py-3">
    <?php if (empty($table_ready)) : ?>
        <div class="alert alert-warning">
            Table <code>opd_ai_scribe_trials</code> is not created yet. Run <code>php spark migrate</code> in <code>HMS_CI4_OLD</code> first.
        </div>
    <?php endif; ?>

    <div class="row g-3">
        <!-- Left: Recent Trial Logs -->
        <div class="col-lg-4">
            <div class="card shadow-sm">
                <div class="card-header fw-semibold py-2">Recent Beta Trials (<?= count($trials ?? []) ?>)</div>
                <div class="list-group list-group-flush" style="max-height: 82vh; overflow-y: auto;">
                    <?php if (empty($trials)) : ?>
                        <div class="p-3 text-muted small">No beta trials recorded yet. Click <strong>AI Consult (Beta)</strong> from the OPD Queue to run a shadow trial.</div>
                    <?php else : ?>
                        <?php foreach ($trials as $t) : ?>
                            <?php $active = ! empty($selected) && (int) $selected['id'] === (int) $t['id']; ?>
                            <a href="<?= esc(base_url('opd-ai/trials/' . (int) $t['id'])) ?>" class="list-group-item list-group-item-action <?= $active ? 'active' : '' ?>">
                                <div class="d-flex justify-content-between">
                                    <strong>#<?= (int) $t['id'] ?> • <?= esc($t['patient_name'] ?: ('OPD #' . $t['opd_id'])) ?></strong>
                                    <span class="small"><?= ! empty($t['doctor_rating']) ? str_repeat('★', (int) $t['doctor_rating']) : 'Unrated' ?></span>
                                </div>
                                <div class="small <?= $active ? 'text-light' : 'text-muted' ?>">
                                    OPD: <?= esc($t['opd_code'] ?: $t['opd_id']) ?> • Dr. <?= esc($t['doctor_name'] ?: '—') ?> • <?= esc($t['created_at']) ?>
                                </div>
                            </a>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Right: Side-by-Side Comparison -->
        <div class="col-lg-8">
            <?php if (empty($selected)) : ?>
                <div class="card shadow-sm">
                    <div class="card-body text-center text-muted py-5">
                        Select a trial from the left list to compare <strong>AI Scribe Draft</strong> side-by-side against the <strong>Doctor's Actual Saved Prescription</strong>.
                    </div>
                </div>
            <?php else : ?>
                <?php
                $syn = json_decode((string) ($selected['ai_final_synthesis_json'] ?? '{}'), true) ?: [];
                $grx = json_decode((string) ($selected['grounded_rx_json'] ?? '[]'), true) ?: [];
                ?>
                <div class="card shadow-sm mb-3">
                    <div class="card-header py-2 d-flex justify-content-between align-items-center">
                        <span>Trial #<?= (int) $selected['id'] ?> — <?= esc($selected['patient_name'] ?? '') ?> (OPD: <?= esc($selected['opd_code'] ?? $selected['opd_id']) ?>)</span>
                        <span class="small text-muted">Model: <?= esc($selected['model_used'] ?: '—') ?> • Latency: <?= (int) ($selected['latency_ms'] ?? 0) ?> ms</span>
                    </div>
                    <div class="card-body py-2">
                        <div class="small mb-2"><strong>Captured Transcript:</strong></div>
                        <div class="p-2 bg-light border rounded small mb-3"><?= nl2br(esc($selected['transcript_text'] ?: '(empty)')) ?></div>

                        <div class="row g-3">
                            <!-- AI DRAFT -->
                            <div class="col-md-6">
                                <div class="border rounded p-2 h-100 bg-white">
                                    <h6 class="text-primary border-bottom pb-1">🤖 AI Scribe Draft (Shadow Trial)</h6>
                                    <div class="small mb-1"><strong>Summary:</strong> <?= esc($syn['clinical_summary'] ?? '—') ?></div>
                                    <div class="small mb-1"><strong>Complaints:</strong> <?= esc($syn['chief_complaints'] ?? '—') ?></div>
                                    <div class="small mb-1"><strong>Diagnosis:</strong>
                                        <?php
                                        $dxs = is_array($syn['provisional_diagnosis'] ?? null) ? $syn['provisional_diagnosis'] : [];
                                        echo esc(implode(', ', array_map(static fn($d) => ($d['name'] ?? '') . (! empty($d['icd10']) ? ' [' . $d['icd10'] . ']' : ''), $dxs)) ?: '—');
                                        ?>
                                    </div>
                                    <div class="small mb-2"><strong>Investigations:</strong> <?= esc(implode(', ', (array) ($syn['investigations'] ?? [])) ?: '—') ?></div>

                                    <div class="small fw-semibold mb-1">AI Grounded Rx (<?= count($grx) ?>):</div>
                                    <?php if (empty($grx)) : ?>
                                        <div class="text-muted small">None</div>
                                    <?php else : ?>
                                        <ul class="small ps-3 mb-0">
                                            <?php foreach ($grx as $g) : ?>
                                                <?php $ai = $g['ai_candidate'] ?? []; $m = $g['matched_item'] ?? null; ?>
                                                <li>
                                                    <span class="badge <?= ($g['status'] ?? '') === 'matched' ? 'bg-success' : (($g['status'] ?? '') === 'ambiguous' ? 'bg-warning text-dark' : 'bg-danger') ?>"><?= esc($g['status'] ?? 'unmatched') ?></span>
                                                    <strong><?= esc($m['item_name'] ?? $ai['brand_hint'] ?? $ai['spoken_text'] ?? '') ?></strong>
                                                    — <?= esc(trim(($ai['dosage'] ?? '') . ' ' . ($ai['frequency'] ?? '') . ' ' . ($ai['duration'] ?? ''))) ?>
                                                </li>
                                            <?php endforeach; ?>
                                        </ul>
                                    <?php endif; ?>
                                </div>
                            </div>

                            <!-- DOCTOR ACTUAL RX -->
                            <div class="col-md-6">
                                <div class="border rounded p-2 h-100 bg-white">
                                    <h6 class="text-success border-bottom pb-1">👨‍⚕️ Doctor's Actual Saved Prescription (Live HMIS)</h6>
                                    <?php if (empty($actual_rx)) : ?>
                                        <div class="text-muted small">Doctor has not saved a live prescription for OPD #<?= (int) $selected['opd_id'] ?> yet.</div>
                                    <?php else : ?>
                                        <div class="small mb-1"><strong>Complaints:</strong> <?= esc($actual_rx['complaints'] ?? '—') ?></div>
                                        <div class="small mb-1"><strong>Diagnosis:</strong> <?= esc(($actual_rx['diagnosis'] ?? '') !== '' ? $actual_rx['diagnosis'] : ($actual_rx['Provisional_diagnosis'] ?? '—')) ?></div>
                                        <div class="small mb-1"><strong>Examination:</strong> <?= esc($actual_rx['Finding_Examinations'] ?? '—') ?></div>
                                        <div class="small mb-2"><strong>Investigations:</strong> <?= esc($actual_rx['investigation'] ?? '—') ?></div>

                                        <div class="small fw-semibold mb-1">Doctor Prescribed Medicines (<?= count($actual_meds ?? []) ?>):</div>
                                        <?php if (empty($actual_meds)) : ?>
                                            <div class="text-muted small">None</div>
                                        <?php else : ?>
                                            <ul class="small ps-3 mb-0">
                                                <?php foreach ($actual_meds as $am) : ?>
                                                    <li>
                                                        <strong><?= esc($am['med_name'] ?? '') ?></strong>
                                                        — <?= esc(trim(($am['dosage'] ?? '') . ' ' . ($am['dosage_freq_str'] ?? $am['dosage_freq'] ?? '') . ' ' . ($am['no_of_days'] ?? ''))) ?>
                                                    </li>
                                                <?php endforeach; ?>
                                            </ul>
                                        <?php endif; ?>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>
</body>
</html>
