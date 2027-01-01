<link href="<?= base_url('assets/vendor/bootstrap-icons/bootstrap-icons.css') ?>" rel="stylesheet">
<style>
@keyframes bi-spin { 0% { transform: rotate(0deg); } 100% { transform: rotate(360deg); } }
.spin { display: inline-block; animation: bi-spin 1s infinite linear; }

/* High-Visibility Focus & Hover Effect for +ADD / Update Button */
#btn_add_medicine {
    transition: all 0.15s ease-in-out;
    position: relative;
}
#btn_add_medicine:focus,
#btn_add_medicine:focus-visible {
    outline: 3px solid #ffc107 !important;
    outline-offset: 2px !important;
    box-shadow: 0 0 0 0.35rem rgba(13, 110, 253, 0.45) !important;
    background-color: #004085 !important;
    border-color: #003366 !important;
    color: #ffffff !important;
    transform: scale(1.03);
}
#btn_add_medicine.btn-success:focus,
#btn_add_medicine.btn-success:focus-visible {
    outline: 3px solid #ffc107 !important;
    outline-offset: 2px !important;
    box-shadow: 0 0 0 0.35rem rgba(25, 135, 84, 0.45) !important;
    background-color: #0f5132 !important;
    border-color: #0b4128 !important;
    color: #ffffff !important;
    transform: scale(1.03);
}
#btn_add_medicine:hover {
    box-shadow: 0 4px 10px rgba(0,0,0,0.2) !important;
    transform: translateY(-1px);
}
</style>
<section class="content-header">
    <?php
        $opdDateRaw = (string) ($opd_master[0]->apointment_date ?? '');
        $opdDateOnly = $opdDateRaw !== '' ? date('Y-m-d', strtotime($opdDateRaw)) : '';
        $opdDateDisplay = $opdDateRaw !== '' ? date('d-m-Y', strtotime($opdDateRaw)) : '';
        $doctorName = trim((string) ($opd_master[0]->doc_name ?? 'Doctor'));
        $doctorId = (int) ($opd_master[0]->doc_id ?? $opd_master[0]->doctor_id ?? 0);

        $appointmentBackUrl = $opdDateOnly !== ''
            ? base_url('Opd/get_appointment_data') . '/' . $opdDateOnly
            : base_url('opd/appointment');

        $doctorListUrl = ($opdDateOnly !== '' && $doctorId > 0)
            ? base_url('Opd/get_appointment_list') . '/' . $doctorId . '/' . $opdDateOnly
            : '';
    ?>
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
        <h1 class="mb-0">Consult</h1>
        <div class="d-flex align-items-center flex-wrap gap-1">
            <a href="javascript:load_form('<?= esc($appointmentBackUrl) ?>','OPD Appointment List');" class="btn btn-sm btn-outline-primary">OPD Appointment</a>
            <span class="text-muted">→</span>

            <?php if ($doctorListUrl !== '') { ?>
                <a href="javascript:load_form('<?= esc($doctorListUrl) ?>','OPD Appointment List');" class="btn btn-sm btn-outline-primary"><?= esc($opdDateDisplay !== '' ? $opdDateDisplay : 'Date') ?></a>
            <?php } else { ?>
                <button type="button" class="btn btn-sm btn-outline-secondary" disabled><?= esc($opdDateDisplay !== '' ? $opdDateDisplay : 'Date') ?></button>
            <?php } ?>

            <span class="text-muted">→</span>
            <button type="button" class="btn btn-sm btn-primary" disabled><?= esc($doctorName !== '' ? $doctorName : 'Doctor') ?></button>
        </div>
    </div>
</section>

<section class="content">
    <style>
        .rx-right-panel .card-body {
            background: linear-gradient(180deg, #eaf1fb 0%, #f2f6fc 100%);
            border-top: 1px solid #d7e3f4;
        }
        .rx-sticky-actions {
            position: sticky;
            top: 0;
            z-index: 10;
            background: #fff;
            border: 1px solid #dee2e6;
            border-radius: .5rem;
            padding: .75rem;
            margin-bottom: 1rem;
        }
        .rx-meta-box {
            background: #f8f9fa;
            border: 1px solid #dee2e6;
            border-radius: .5rem;
            padding: .75rem;
        }
        .rx-patient-photo {
            width: 96px;
            height: 96px;
            border-radius: 50%;
            object-fit: cover;
            border: 2px solid #d7e3f4;
            background: #fff;
        }
        .rx-meta-line {
            margin-bottom: .2rem;
            line-height: 1.35;
        }
        .rx-meta-photo-col {
            text-align: center;
        }
        .rx-meta-photo-actions {
            margin-top: .4rem;
        }
        .rx-counter {
            color: #6c757d;
            text-align: right;
            margin-top: .25rem;
        }
        .rx-save-status {
            display: flex;
            align-items: center;
            gap: .4rem;
            min-width: 0;
            max-width: 320px;
            white-space: nowrap;
        }
        #rx_status_text {
            display: inline-block;
            min-width: 0;
            max-width: 240px;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }
        .rx-tab-btn.active {
            background: #0d6efd;
            color: #fff;
            border-color: #0d6efd;
        }
        .rx-panel {
            display: block;
            border: 1px solid #cad9ef;
            background: #ffffff;
            border-radius: .6rem;
            margin-top: .85rem;
            padding: .85rem;
            box-shadow: inset 0 1px 0 rgba(255, 255, 255, .6);
        }
        .rx-panel h6 {
            color: #274c77;
            margin-bottom: .65rem;
        }
        .rx-consult-visibility-panel {
            display: none;
            border: 1px solid #dbe3f8;
            background: #f7faff;
            border-radius: .5rem;
            padding: .65rem;
            margin-bottom: .75rem;
        }
        .rx-consult-visibility-panel .form-check {
            min-width: 240px;
            margin-right: .75rem;
            margin-bottom: .35rem;
        }
        .rx-foldable {
            border: 1px solid #dbe3f8;
            border-radius: .5rem;
            background: #ffffff;
            padding: 0;
            margin-bottom: .5rem;
            overflow: hidden;
        }
        /* Allow absolutely-positioned autocomplete dropdowns to overflow the foldable panel */
        .rx-foldable.dropdown-open {
            overflow: visible;
        }
        #panel_notes .small > label,
        #panel_notes .d-flex.flex-wrap.gap-2.small > label,
        #panel_notes .me-2 {
            display: inline-flex;
            align-items: center;
            gap: .35rem;
            line-height: 1.3;
        }
        #panel_notes input[type="checkbox"] {
            margin: 0;
            margin-top: 1px;
            flex-shrink: 0;
        }
        .rx-foldable .rx-fold-heading {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: .5rem;
            padding: .45rem .7rem;
            background: #f0f4ff;
            border-bottom: 1px solid #dbe3f8;
            cursor: pointer;
            user-select: none;
            transition: background .12s;
        }
        .rx-foldable.is-collapsed .rx-fold-heading {
            border-bottom: none;
        }
        .rx-foldable .rx-fold-heading:hover {
            background: #e4eaff;
        }
        .rx-foldable .rx-fold-title {
            font-weight: 600;
            color: #334155;
            margin: 0;
            letter-spacing: .01em;
        }
        .rx-foldable .rx-fold-body {
            padding: .6rem .7rem;
            transition: padding .15s;
        }
        .rx-foldable.is-collapsed .rx-fold-body {
            display: none;
        }
        .rx-fold-chevron {
            display: inline-block;
            width: 18px;
            height: 18px;
            line-height: 18px;
            text-align: center;
            border-radius: 50%;
            background: #fff;
            border: 1px solid #c7d3f5;
            font-size: .7rem;
            color: #4f6fbd;
            transition: transform .18s ease;
            flex-shrink: 0;
        }
        .rx-foldable.is-collapsed .rx-fold-chevron {
            transform: rotate(-90deg);
        }
        .rx-list-table td,
        .rx-list-table th {
            vertical-align: middle;
        }
        .rx-chip-wrap {
            min-height: 40px;
            border: 1px solid #dee2e6;
            border-radius: .375rem;
            padding: .35rem;
            background: #fff;
        }
        .rx-chip {
            display: inline-flex;
            align-items: center;
            background: #eef5ff;
            border: 1px solid #b6d4fe;
            color: #0a58ca;
            border-radius: 999px;
            padding: .2rem .55rem;
            margin: .15rem;
            font-size: .85rem;
        }
        .rx-chip button {
            border: 0;
            background: transparent;
            color: #0a58ca;
            margin-left: .35rem;
            line-height: 1;
        }
        .rx-recent-chip-box {
            display: flex;
            flex-wrap: wrap;
            gap: .35rem;
            margin-top: .35rem;
        }
        .rx-recent-chip-label {
            font-size: .78rem;
            color: #6c757d;
            margin-top: .3rem;
        }
        .rx-predefined-advice-box {
            background: #f8f4e8;
            border: 1px solid #efe2bf;
            border-radius: .375rem;
            padding: .5rem;
        }
        .rx-predefined-advice-list {
            max-height: 180px;
            overflow-y: auto;
            border-top: 1px solid #efe2bf;
            margin-top: .5rem;
            padding-top: .25rem;
        }
        .rx-alert-item {
            border-left: 4px solid #0d6efd;
            background: #f8fbff;
            padding: .5rem .6rem;
            margin-bottom: .5rem;
            border-radius: .25rem;
        }
        .rx-ai-btn {
            float: right;
            margin-top: -2px;
        }
        .rx-label-actions {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: .5rem;
            flex-wrap: wrap;
            margin-bottom: .25rem;
        }
        .rx-label-actions .rx-label-title {
            font-weight: 600;
            color: #344054;
        }
        .rx-complaint-actions {
            display: inline-flex;
            align-items: center;
            gap: .35rem;
        }
        .rx-complaint-actions .rx-ai-btn {
            float: none;
            margin-top: 0;
        }
        .btn-complaints-rewrite {
            border-color: #2b6cb0;
            color: #2b6cb0;
            background: #eef6ff;
        }
        .btn-complaints-rewrite:hover {
            background: #2b6cb0;
            color: #fff;
        }
        /* SNOMED extract chips */
        .snomed-chip {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            background: #eff6ff;
            border: 1px solid #bfdbfe;
            border-radius: 999px;
            padding: 3px 8px 3px 10px;
            font-size: .8rem;
            transition: background .15s, border-color .15s;
        }
        .snomed-chip.chip-confirmed {
            background: #dcfce7;
            border-color: #86efac;
        }
        .snomed-chip.chip-rejected { display: none; }
        .snomed-chip .chip-term { font-weight: 600; color: #1d4ed8; }
        .snomed-chip .chip-code { font-family: monospace; color: #6b7280; font-size: .7rem; }
        .snomed-chip .chip-meta { color: #059669; font-size: .75rem; }
        .snomed-chip .chip-conf { background: #e0e7ff; color: #3730a3; border-radius: 3px; padding: 0 4px; font-size: .68rem; margin-left: 2px; }
        .chip-btn { background: none; border: none; padding: 0 2px; cursor: pointer; line-height: 1; font-size: .9rem; }
        .chip-btn-confirm { color: #16a34a; }
        .chip-btn-confirm:hover { color: #15803d; }
        .chip-btn-reject  { color: #dc2626; }
        .chip-btn-reject:hover  { color: #b91c1c; }
        .chip-btn:disabled { opacity: .4; cursor: default; }
        .btn-complaints-mic {
            border-color: #13795b;
            color: #13795b;
            background: #ecfdf3;
            min-width: 120px;
        }
        .btn-medical-stt {
            border-color: #0f766e;
            color: #0f766e;
            background: #ecfeff;
            min-width: 120px;
        }
        .btn-medical-stt:hover {
            background: #0f766e;
            color: #fff;
        }
        .btn-complaints-mic:hover {
            background: #13795b;
            color: #fff;
        }
        .rx-scan-banner {
            display: none;
            border: 1px solid #b6d4fe;
            background: #eef5ff;
            color: #0a58ca;
            border-radius: .35rem;
            padding: .45rem .65rem;
            margin-top: .5rem;
            font-size: .86rem;
            position: sticky;
            top: 62px;
            z-index: 9;
        }
        .rx-scan-banner .btn {
            padding: .1rem .45rem;
            font-size: .78rem;
        }
        .rx-scan-highlight {
            border-color: #86b7fe !important;
            box-shadow: 0 0 0 0.15rem rgba(13, 110, 253, 0.12);
        }
        .rx-jump-bookmarks {
            position: fixed;
            right: 14px;
            top: 52%;
            transform: translateY(-50%);
            z-index: 1100;
            display: flex;
            flex-direction: column;
            gap: .35rem;
            border: 1px solid #d7e3f4;
            background: rgba(248, 251, 255, .96);
            border-radius: .6rem;
            padding: .45rem;
            box-shadow: 0 8px 24px rgba(15, 23, 42, .12);
        }
        .rx-jump-bookmarks .rx-jump-drag-handle {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 100%;
            border: 1px dashed #b9cff4;
            border-radius: .45rem;
            background: #eef4ff;
            color: #355f98;
            font-size: .72rem;
            padding: .12rem .35rem;
            margin-bottom: .1rem;
            cursor: grab;
            user-select: none;
            touch-action: none;
        }
        .rx-jump-bookmarks.is-dragging .rx-jump-drag-handle {
            cursor: grabbing;
            background: #dce9ff;
        }
        .rx-jump-bookmarks .rx-jump-link {
            display: inline-flex;
            align-items: center;
            gap: .35rem;
            border-radius: 999px;
            padding: .2rem .6rem;
            font-size: .8rem;
            justify-content: flex-start;
            white-space: nowrap;
        }
        .rx-jump-bookmarks .rx-jump-link i {
            font-size: .82rem;
        }
        @media (max-width: 991.98px) {
            .rx-jump-bookmarks {
                right: 8px;
                top: auto;
                bottom: 10px;
                transform: none;
                max-height: 62vh;
                overflow-y: auto;
            }
            .rx-jump-bookmarks .rx-jump-link {
                padding: .2rem .45rem;
                font-size: .75rem;
            }
        }
        .rx-prefilled-morbidity {
            background: #f8fbff;
            border: 1px solid #d6e8ff;
            border-radius: .25rem;
            padding: .1rem .35rem;
        }
        .rx-history-list {
            max-height: 560px;
            overflow-y: auto;
            padding-right: .15rem;
        }
        .rx-old-prescribed-list {
            max-height: 560px;
            overflow-y: auto;
            padding-right: .15rem;
        }
        .rx-history-image-wrap {
            width: 84px;
            flex: 0 0 84px;
        }
        .rx-history-preview {
            width: 84px;
            height: 72px;
            object-fit: cover;
            border: 1px solid #dfe3e7;
            border-radius: 4px;
            display: block;
        }
        .rx-history-item.expanded .rx-history-image-wrap {
            width: 100%;
            flex: 0 0 100%;
            max-width: 100%;
        }
        .rx-history-item.expanded .rx-history-preview {
            width: 100%;
            height: 320px;
            object-fit: contain;
            background: #f8f9fa;
        }
        .rx-history-scan-modal-body {
            max-height: calc(100vh - 140px);
            min-height: 70vh;
            overflow: auto;
            background: #f8f9fa;
            padding: .75rem;
        }
        .rx-history-scan-modal-dialog {
            width: min(96vw, 1600px);
            max-width: min(96vw, 1600px);
        }
        .rx-history-scan-modal-img {
            display: block;
            max-width: 100%;
            max-height: calc(100vh - 190px);
            width: auto;
            height: auto;
            margin: 0 auto;
        }
        @media (min-width: 992px) {
            .rx-two-panel {
                --rx-panel-height: calc(100vh - 170px);
            }
            .rx-left-panel,
            .rx-right-panel {
                height: var(--rx-panel-height);
                overflow-y: auto;
                overscroll-behavior: contain;
                padding-right: .25rem;
            }
        }
    </style>

    <form class="form1">
        <?= csrf_field() ?>
        <input type="hidden" id="opd_id" value="<?= esc($opd_id) ?>">
        <input type="hidden" id="patient_id" value="<?= esc($patient_master[0]->id ?? 0) ?>">
        <input type="hidden" id="opd_session_id" value="<?= esc($opd_prescription[0]->id ?? 0) ?>">

        <div class="rx-sticky-actions d-flex justify-content-between align-items-center">
            <div class="rx-save-status">
                <span id="rx_status_badge" class="badge bg-secondary">Not Saved</span>
                <span id="rx_status_text" class="ms-2 text-muted">No local changes</span>
            </div>
            <div>
                <?php
                    $historyBackUrl = base_url('Opd_prescription/Prescription') . '/' . (int) ($opd_id ?? 0);
                    $historyUrl = base_url('billing/patient/show_profile_opd') . '/' . (int) ($patient_master[0]->id ?? 0) . '/1?' . http_build_query([
                        'back_url' => $historyBackUrl,
                        'back_title' => 'Consult',
                    ]);
                    $profileImageUrl = base_url('billing/patient/show_profile_image') . '/' . (int) ($patient_master[0]->id ?? 0) . '/1?' . http_build_query([
                        'back_url' => $historyBackUrl,
                        'back_title' => 'Consult',
                    ]);
                    $patientRelation = trim((string) ($patient_master[0]->p_relative ?? ''));
                    $patientRelativeName = trim((string) ($patient_master[0]->p_rname ?? ''));
                    $patientName = trim((string) ($patient_master[0]->p_fname ?? ''));
                    $patientNameWithRelation = $patientName;
                    $relationLabel = trim($patientRelation . ($patientRelativeName !== '' ? (' ' . $patientRelativeName) : ''));
                    if ($relationLabel !== '') {
                        $patientNameWithRelation .= ' (' . $relationLabel . ')';
                    }
                    $patientAbhaAddress = trim((string) ($patient_master[0]->abha_address ?? $patient_master[0]->abha_id ?? $patient_master[0]->abha ?? ''));
                    if ($patientAbhaAddress === '') {
                        $db = \Config\Database::connect();
                        if ($db->tableExists('record_links')) {
                            $rl = $db->table('record_links')
                                ->select('abha_id')
                                ->where('care_context_reference LIKE', 'OPD-' . (int) ($patient_master[0]->id ?? 0) . '-%')
                                ->where('abha_id !=', '')
                                ->orderBy('id', 'DESC')
                                ->get(1)->getRowArray();
                            if (! empty($rl['abha_id'])) {
                                $patientAbhaAddress = trim((string) $rl['abha_id']);
                            }
                        }
                    }
                    $rawPmAbhaId = trim((string) ($patient_master[0]->abha_id ?? ''));
                    $validPmAbhaNum = (strpos($rawPmAbhaId, '@') === false && strlen(preg_replace('/\D/', '', $rawPmAbhaId)) === 14) ? preg_replace('/\D/', '', $rawPmAbhaId) : '';
                    $pmDob = (string) ($patient_master[0]->dob ?? '');
                    $pmAge = (int) ($patient_master[0]->age ?? 0);
                    $validPmAbhaYob = '';
                    if (! empty($pmDob) && strpos($pmDob, '0000') !== 0 && strtotime($pmDob) !== false) {
                        $validPmAbhaYob = date('Y', strtotime($pmDob));
                    } elseif ($pmAge > 0) {
                        $validPmAbhaYob = (string) ((int) date('Y') - $pmAge);
                    }
                ?>
                <a href="javascript:load_form('<?= esc($historyUrl, 'js') ?>','Consult History');"
                   class="btn btn-info btn-sm"
                   title="Patient History"
                   aria-label="Patient History">
                    <i class="bi bi-clock-history"></i>
                </a>
                <div class="btn-group btn-group-sm">
                    <button type="button" class="btn btn-outline-secondary dropdown-toggle" data-bs-toggle="dropdown" aria-expanded="false">More Tools</button>
                    <div class="dropdown-menu dropdown-menu-end p-2" style="min-width:280px;">
                        <div class="mb-2">
                            <select class="form-select form-select-sm" id="speech_mode_select">
                                <option value="auto">Mic Mode: Auto</option>
                                <option value="browser">Mic Mode: Browser</option>
                                <option value="server">Mic Mode: Server</option>
                            </select>
                        </div>
                        <div class="d-grid gap-1">
                            <button type="button" class="btn btn-outline-warning btn-sm text-start" id="btn_new_opd_session_reset" title="Start clean OPD session view (clear Advice/Investigation/Medicine list)">New OPD Session</button>
                            <button type="button" class="btn btn-outline-secondary btn-sm text-start" id="btn_restore_draft">Restore Draft</button>
                            <button type="button" class="btn btn-outline-success btn-sm text-start" id="btn_local_clinical_assist" title="Local rule-based support using complaints + vitals">Clinical Assist (Local)</button>
                            <button type="button" class="btn btn-outline-primary btn-sm text-start" id="btn_ai_full_draft" title="Use complete OPD data to generate draft notes">AI Draft (Full Form)</button>
                            <button type="button" class="btn btn-outline-primary btn-sm text-start" id="btn_quick_preview_fhir">Preview FHIR JSON</button>
                            <button type="button" class="btn btn-outline-success btn-sm text-start fw-semibold" onclick="openAbdmHipLinkModal(<?= (int)($patient_master[0]->id ?? 0) ?>, $('#abha_address').val(), { name: '<?= esc($patientName) ?>', gender: '<?= esc($patient_master[0]->gender == 1 ? 'M' : ($patient_master[0]->gender == 2 ? 'F' : 'O')) ?>', yob: '<?= esc($validPmAbhaYob) ?>', phone: '<?= esc($patient_master[0]->mphone1 ?? '') ?>', abha_number: '<?= esc($validPmAbhaNum) ?>' })">
                                <i class="bi bi-link-45deg me-1"></i>Link Records to ABHA (HIP)
                            </button>
                        </div>
                    </div>
                </div>
                <button type="button" class="btn btn-primary btn-sm" id="btn_save_rx">Save Consult</button>
                <button type="button" class="btn btn-outline-primary btn-sm" id="btn_toggle_consult_view_settings">Customize Sections</button>
                <button type="button" class="btn btn-outline-secondary btn-sm" id="btn_manage_autotype_keywords">Manage Keywords</button>
                <div class="btn-group btn-group-sm">
                    <button type="button" class="btn btn-outline-dark dropdown-toggle" data-bs-toggle="dropdown" aria-expanded="false">🖨 Print</button>
                    <ul class="dropdown-menu dropdown-menu-end">
                        <li><h6 class="dropdown-header">OPD Head</h6></li>
                        <li><a class="dropdown-item" href="<?= base_url('opd_print/opd_PDF_print') ?>/<?= esc($opd_id) ?>" target="_blank">Print OPD HEAD in Letter Head</a></li>
                        <li><a class="dropdown-item" href="<?= base_url('opd_print/opd_Cont_print') ?>/<?= esc($opd_id) ?>" target="_blank">Print Cont. Paper</a></li>
                        <li><a class="dropdown-item" href="<?= base_url('opd_print/opd_blank_print') ?>/<?= esc($opd_id) ?>" target="_blank">Print OPD HEAD in Blank Page</a></li>
                        <li><hr class="dropdown-divider"></li>
                        <li><h6 class="dropdown-header">Prescription (Rx)</h6></li>
                        <li><button type="button" class="dropdown-item text-danger" id="btn_print0">Print Rx in Plain Paper</button></li>
                        <li><button type="button" class="dropdown-item text-success" id="btn_print1">Print Rx Blank LetterHead</button></li>
                        <li><button type="button" class="dropdown-item text-warning" id="btn_print2">Print Rx With OPD Head LetterHead</button></li>
                    </ul>
                </div>
            </div>
        </div>
        <div id="rx_scan_banner" class="rx-scan-banner"></div>
        <div class="rx-jump-bookmarks" aria-label="Consult section bookmarks">
            <div class="rx-jump-drag-handle" title="Drag to move bookmark panel"><i class="bi bi-grip-vertical"></i>&nbsp;Move</div>
            <button type="button" class="btn btn-outline-primary btn-sm rx-jump-link" data-target="#rx_sec_vitals" title="Jump to Vitals">
                <i class="bi bi-bookmark-fill"></i><span>Vitals</span>
            </button>
            <button type="button" class="btn btn-outline-primary btn-sm rx-jump-link" data-target="#rx_sec_complaints" title="Jump to Complaints">
                <i class="bi bi-bookmark-fill"></i><span>Complaints</span>
            </button>
            <button type="button" class="btn btn-outline-primary btn-sm rx-jump-link" data-target="#rx_sec_diagnosis" title="Jump to Diagnosis">
                <i class="bi bi-bookmark-fill"></i><span>Diagnosis</span>
            </button>
            <button type="button" class="btn btn-outline-primary btn-sm rx-jump-link" data-target="#panel_medicine" title="Jump to Prescribe Medicine">
                <i class="bi bi-bookmark-fill"></i><span>Prescribe Medicine</span>
            </button>
            <button type="button" class="btn btn-outline-primary btn-sm rx-jump-link" data-target="#panel_investigation" title="Jump to Advise Investigation">
                <i class="bi bi-bookmark-fill"></i><span>Advise Investigation</span>
            </button>
            <button type="button" class="btn btn-outline-primary btn-sm rx-jump-link" data-target="#panel_advice" title="Jump to Advice">
                <i class="bi bi-bookmark-fill"></i><span>Advice</span>
            </button>
        </div>

        <div class="row g-3 rx-two-panel">
            <div class="col-lg-3 rx-left-panel">
                <div class="rx-meta-box mb-3">
                    <div class="row g-2 align-items-start">
                        <div class="col-8">
                            <div class="rx-meta-line"><strong>Patient Name:</strong> <span class="fw-bold text-primary"><?= esc($patientName !== '' ? $patientName : '-') ?></span></div>
                            <?php if ($relationLabel !== '') { ?>
                            <div class="rx-meta-line text-body-secondary"><?= esc($relationLabel) ?></div>
                            <?php } ?>
                            <div class="rx-meta-line"><strong>UHID:</strong> <?= esc($patient_master[0]->p_code ?? '') ?></div>
                            <div class="rx-meta-line"><strong>Age:</strong> <?= esc($patient_master[0]->str_age ?? '') ?></div>
                            <div class="rx-meta-line"><strong>Gender:</strong> <?= esc($patient_master[0]->xgender ?? '') ?></div>
                            <?php if ($patientAbhaAddress !== '') : ?>
                            <div class="rx-meta-line d-flex align-items-center justify-content-between">
                                <span><strong>ABHA:</strong> <?= esc($patientAbhaAddress) ?></span>
                                <button type="button" class="btn btn-outline-success btn-xs py-0 px-2" style="font-size:0.75rem;" title="Link Records to ABHA (Method 4)" onclick="openAbdmHipLinkModal(<?= (int)($patient_master[0]->id ?? 0) ?>, $('#abha_address').val(), { name: '<?= esc($patientName) ?>', gender: '<?= esc($patient_master[0]->gender == 1 ? 'M' : ($patient_master[0]->gender == 2 ? 'F' : 'O')) ?>', yob: '<?= esc($validPmAbhaYob) ?>', phone: '<?= esc($patient_master[0]->mphone1 ?? '') ?>', abha_number: '<?= esc($validPmAbhaNum) ?>' })">
                                    <i class="bi bi-link-45deg"></i> Link
                                </button>
                            </div>
                            <?php endif; ?>
                            <input type="hidden" id="abha_address" value="<?= esc($patientAbhaAddress) ?>">
                            <div class="rx-meta-line"><strong>OPD:</strong> <?= esc($opd_master[0]->opd_code ?? '') ?></div>
                            <div class="rx-meta-line"><strong>Date:</strong> <?= esc($opd_master[0]->apointment_date ?? '') ?></div>
                            <div class="rx-meta-line mb-0"><strong>Doctor:</strong> <?= esc($opd_master[0]->doc_name ?? '') ?></div>
                        </div>
                        <div class="col-4 rx-meta-photo-col">
                            <img src="<?= esc($patient_profile_file_path ?? '/assets/images/no_image.svg') ?>" alt="Patient Profile" class="rx-patient-photo">
                            <div class="rx-meta-photo-actions">
                                <a href="javascript:load_form('<?= esc($profileImageUrl, 'js') ?>','Profile Image');" class="btn btn-success btn-sm">
                                    <i class="bi bi-camera-fill"></i> Edit Picture
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="card">
                    <div class="card-header"><strong>Quick Tips</strong></div>
                    <div class="card-body">
                        <ul class="mb-0 ps-3">
                            <li>Use <strong>Ctrl+S</strong> to save quickly.</li>
                            <li>Draft auto-saves locally every few seconds.</li>
                            <li>Unsaved changes are warned before leaving.</li>
                        </ul>
                    </div>
                </div>
                <div class="card mt-3">
                    <div class="card-header"><strong>Patient History Alerts</strong></div>
                    <div class="card-body">
                        <?php if (!empty($history_alerts ?? [])) { ?>
                            <?php foreach (($history_alerts ?? []) as $historyAlert) { ?>
                                <div class="rx-alert-item">
                                    <strong><?= esc($historyAlert['type'] ?? 'History') ?>:</strong>
                                    <div><?= esc($historyAlert['message'] ?? '') ?></div>
                                </div>
                            <?php } ?>
                        <?php } else { ?>
                            <div class="text-muted">No significant prior alerts found.</div>
                        <?php } ?>
                    </div>
                </div>
                <div class="card mt-3">
                    <div class="card-header"><strong>Remarks</strong></div>
                    <div class="card-body">
                        <?php if (!empty($left_remarks ?? [])) { ?>
                            <?php foreach (($left_remarks ?? []) as $remarkRow) { ?>
                                <div class="rx-alert-item">
                                    <div><?= esc($remarkRow['remark'] ?? '') ?></div>
                                    <small class="text-muted"><?= esc($remarkRow['insert_by'] ?? '') ?> <?= esc($remarkRow['insert_time'] ?? '') ?></small>
                                </div>
                            <?php } ?>
                        <?php } else { ?>
                            <div class="text-muted">No remarks available.</div>
                        <?php } ?>
                    </div>
                </div>
                <div class="card mt-3" id="old_prescribed_card">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <strong>Old Prescription</strong>
                        <button type="button" class="btn btn-outline-secondary btn-sm" id="btn_reload_old_prescribed">Reload</button>
                    </div>
                    <div class="card-body p-2 rx-old-prescribed-list" id="old_prescribed">
                        <div class="text-muted">Loading old prescriptions...</div>
                    </div>
                </div>
                <div class="card mt-3" id="ai_full_draft_preview_card" style="display:none;">
                    <div class="card-header"><strong>AI Draft Preview (Full Form)</strong></div>
                    <div class="card-body" id="ai_full_draft_preview_body">
                        <div class="text-muted">No AI draft preview yet.</div>
                    </div>
                </div>
                <div class="card mt-3" id="local_clinical_assist_card" style="display:none;">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <strong>Clinical Assist Preview (Local Rules)</strong>
                        <button type="button" class="btn btn-outline-success btn-sm" id="btn_apply_local_clinical_assist">Apply Suggestions</button>
                    </div>
                    <div class="card-body" id="local_clinical_assist_body">
                        <div class="text-muted">No local assist generated yet.</div>
                    </div>
                </div>
                <div class="card mt-3" id="fhir_history_card" style="display:none;">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <strong>FHIR Export History (Latest 5)</strong>
                        <div class="d-flex gap-1">
                            <button type="button" class="btn btn-outline-primary btn-sm" id="btn_preview_fhir">Preview FHIR JSON</button>
                            <button type="button" class="btn btn-outline-success btn-sm" id="btn_download_fhir">Download FHIR JSON</button>
                        </div>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-sm mb-0" id="tbl_fhir_history">
                                <thead>
                                    <tr><th>Generated At</th><th>Generated By</th><th>Session</th><th width="80">JSON</th></tr>
                                </thead>
                                <tbody>
                                    <tr><td colspan="4" class="text-muted px-2 py-2">No FHIR export found</td></tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
                <div class="card mt-3" id="patient_scan_history_card">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <strong>Patient Scan History (All OPDs)</strong>
                        <button type="button" class="btn btn-outline-secondary btn-sm" id="btn_reload_patient_scan_history">Reload</button>
                    </div>
                    <div class="card-body" id="patient_scan_history_body">
                        <div class="text-muted">Loading scan history...</div>
                    </div>
                </div>
            </div>

            <div class="col-lg-9 rx-right-panel">
                <div class="card mb-3">
                    <div class="card-body">
                        <div id="rx_consult_visibility_panel" class="rx-consult-visibility-panel">
                            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
                                <strong class="small text-primary">Doctor Section Visibility</strong>
                                <div class="d-flex gap-1">
                                    <button type="button" class="btn btn-outline-secondary btn-sm" id="btn_reset_consult_view_settings">Reset Default</button>
                                </div>
                            </div>
                            <div class="d-flex flex-wrap">
                                <label class="form-check">
                                    <input class="form-check-input rx-consult-visibility-item" type="checkbox" data-rx-key="pain_scale">
                                    <span class="form-check-label">Pain Measurement Scale</span>
                                </label>
                                <label class="form-check">
                                    <input class="form-check-input rx-consult-visibility-item" type="checkbox" data-rx-key="complication">
                                    <span class="form-check-label">Complication</span>
                                </label>
                                <label class="form-check">
                                    <input class="form-check-input rx-consult-visibility-item" type="checkbox" data-rx-key="addiction">
                                    <span class="form-check-label">Addiction (if any)</span>
                                </label>
                                <label class="form-check">
                                    <input class="form-check-input rx-consult-visibility-item" type="checkbox" data-rx-key="drug_allergy">
                                    <span class="form-check-label">Drug Allergy / ADR (NABH)</span>
                                </label>
                                <label class="form-check">
                                    <input class="form-check-input rx-consult-visibility-item" type="checkbox" data-rx-key="vitals">
                                    <span class="form-check-label">Vitals</span>
                                </label>
                                <label class="form-check">
                                    <input class="form-check-input rx-consult-visibility-item" type="checkbox" data-rx-key="complaints">
                                    <span class="form-check-label">Complaints</span>
                                </label>
                                <label class="form-check">
                                    <input class="form-check-input rx-consult-visibility-item" type="checkbox" data-rx-key="examination">
                                    <span class="form-check-label">Examination</span>
                                </label>
                                <label class="form-check">
                                    <input class="form-check-input rx-consult-visibility-item" type="checkbox" data-rx-key="diagnosis">
                                    <span class="form-check-label">Diagnosis</span>
                                </label>
                                <label class="form-check">
                                    <input class="form-check-input rx-consult-visibility-item" type="checkbox" data-rx-key="provisional_diagnosis">
                                    <span class="form-check-label">Provisional Diagnosis</span>
                                </label>
                                <label class="form-check">
                                    <input class="form-check-input rx-consult-visibility-item" type="checkbox" data-rx-key="prescription">
                                    <span class="form-check-label">Prescription</span>
                                </label>
                            </div>
                            <div class="small text-muted">Tip: Click section collapse button to fold/unfold. Settings are saved per doctor.</div>
                        </div>
                        <div id="panel_notes" class="rx-panel">
                            <div class="mb-3">
                                <h6 class="mb-2">General Examination</h6>
                                <div class="mb-3" id="rx_sec_vitals">
                                    <h6 class="mb-2">Vitals</h6>
                                    <small class="text-muted d-block mb-2">Use normalized units: Pulse/RR in /min, SpO2 in %, BP in mmHg, Temp in deg C, Height in cm, Weight in kg.</small>
                                    <div class="row g-2">
                                        <div class="col-md-2"><input class="form-control form-control-sm rx-instant" id="pulse" placeholder="Pulse (/min) e.g. 72" value="<?= esc($opd_prescription[0]->pulse ?? '') ?>"></div>
                                        <div class="col-md-2"><input class="form-control form-control-sm rx-instant" id="spo2" placeholder="SpO2 (%) e.g. 98" value="<?= esc($opd_prescription[0]->spo2 ?? '') ?>"></div>
                                        <div class="col-md-2"><input class="form-control form-control-sm rx-instant" id="bp" placeholder="BP Systolic (mmHg)" value="<?= esc($opd_prescription[0]->bp ?? '') ?>"></div>
                                        <div class="col-md-2"><input class="form-control form-control-sm rx-instant" id="diastolic" placeholder="BP Diastolic (mmHg)" value="<?= esc($opd_prescription[0]->diastolic ?? '') ?>"></div>
                                        <div class="col-md-2"><input class="form-control form-control-sm rx-instant" id="temp" placeholder="Temp (deg C) e.g. 37" value="<?= esc($opd_prescription[0]->temp ?? '') ?>"></div>
                                        <div class="col-md-2"><input class="form-control form-control-sm rx-instant" id="rr_min" placeholder="RR (/min) e.g. 18" value="<?= esc($opd_prescription[0]->rr_min ?? '') ?>"></div>
                                        <div class="col-md-2"><input class="form-control form-control-sm rx-instant" id="height" placeholder="Height (cm)" value="<?= esc($opd_prescription[0]->height ?? '') ?>"></div>
                                        <div class="col-md-2"><input class="form-control form-control-sm rx-instant" id="weight" placeholder="Weight (kg)" value="<?= esc($opd_prescription[0]->weight ?? '') ?>"></div>
                                        <div class="col-md-2"><input class="form-control form-control-sm rx-instant" id="waist" placeholder="Waist" value="<?= esc($opd_prescription[0]->waist ?? '') ?>"></div>
                                        <div class="col-md-2"><input class="form-control form-control-sm rx-instant" id="pallor" placeholder="Pallor" value="<?= esc($opd_prescription[0]->pallor ?? '') ?>"></div>
                                        <div class="col-md-2"><input class="form-control form-control-sm rx-instant" id="icterus" placeholder="Icterus" value="<?= esc($opd_prescription[0]->Icterus ?? '') ?>"></div>
                                        <div class="col-md-2"><input class="form-control form-control-sm rx-instant" id="cyanosis" placeholder="Cyanosis" value="<?= esc($opd_prescription[0]->cyanosis ?? '') ?>"></div>
                                        <div class="col-md-2"><input class="form-control form-control-sm rx-instant" id="clubbing" placeholder="Clubbing" value="<?= esc($opd_prescription[0]->clubbing ?? '') ?>"></div>
                                        <div class="col-md-2"><input class="form-control form-control-sm rx-instant" id="edema" placeholder="Edema" value="<?= esc($opd_prescription[0]->edema ?? '') ?>"></div>
                                    </div>
                                </div>
                                <div class="row g-3 mt-2">
                                    <div class="col-md-12" id="rx_sec_pain_scale">
                                        <h6 class="mb-2">Pain Measurement Scale</h6>
                                        <input type="hidden" id="pain_value" value="<?= esc($opd_prescription[0]->pain_value ?? '') ?>">
                                        <?php $painValue = (string) ($opd_prescription[0]->pain_value ?? ''); ?>
                                        <div class="btn-group flex-wrap" role="group" aria-label="Pain Measurement Scale">
                                            <input type="radio" class="btn-check pain-option" name="options-pain" id="pain_0" value="0" <?= $painValue === '0' ? 'checked' : '' ?>>
                                            <label class="btn btn-sm btn-outline-success" for="pain_0">No Pain</label>

                                            <input type="radio" class="btn-check pain-option" name="options-pain" id="pain_1" value="1" <?= $painValue === '1' ? 'checked' : '' ?>>
                                            <label class="btn btn-sm btn-outline-primary" for="pain_1">Mild Pain</label>

                                            <input type="radio" class="btn-check pain-option" name="options-pain" id="pain_2" value="2" <?= $painValue === '2' ? 'checked' : '' ?>>
                                            <label class="btn btn-sm btn-outline-info" for="pain_2">Moderate</label>

                                            <input type="radio" class="btn-check pain-option" name="options-pain" id="pain_3" value="3" <?= $painValue === '3' ? 'checked' : '' ?>>
                                            <label class="btn btn-sm btn-outline-warning" for="pain_3">Intense</label>

                                            <input type="radio" class="btn-check pain-option" name="options-pain" id="pain_4" value="4" <?= $painValue === '4' ? 'checked' : '' ?>>
                                            <label class="btn btn-sm btn-outline-danger" for="pain_4">Worst Pain Possible</label>
                                        </div>
                                    </div>
                                    <div class="col-md-6" id="rx_sec_complication">
                                        <div class="border rounded p-2 h-100">
                                            <h6 class="mb-2">Complication</h6>
                                            <div class="small">
                                                <label class="d-block mb-1"><input type="checkbox" id="pregnancy" <?= !empty($opd_prescription[0]->pregnancy) ? 'checked' : '' ?>> Pregnancy</label>
                                                <label class="d-block mb-1"><input type="checkbox" id="lactation" <?= !empty($opd_prescription[0]->lactation) ? 'checked' : '' ?>> Lactation</label>
                                                <label class="d-block mb-1"><input type="checkbox" id="liver_insufficiency" <?= !empty($opd_prescription[0]->liver_insufficiency) ? 'checked' : '' ?>> Liver Insufficiency</label>
                                                <label class="d-block mb-1"><input type="checkbox" id="renal_insufficiency" <?= !empty($opd_prescription[0]->renal_insufficiency) ? 'checked' : '' ?>> Renal Insufficiency</label>
                                                <label class="d-block mb-1"><input type="checkbox" id="pulmonary_insufficiency" <?= !empty($opd_prescription[0]->pulmonary_insufficiency) ? 'checked' : '' ?>> Pulmonary Insufficiency</label>
                                                <label class="d-block mb-1"><input type="checkbox" id="corona_suspected" <?= !empty($opd_prescription[0]->corona_suspected) ? 'checked' : '' ?>> Corona Suspected</label>
                                                <label class="d-block"><input type="checkbox" id="dengue" <?= !empty($opd_prescription[0]->dengue) ? 'checked' : '' ?>> Dengue</label>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-md-6" id="rx_sec_addiction">
                                        <div class="border rounded p-2 h-100">
                                            <h6 class="mb-2">Addiction(if any)</h6>
                                            <div class="small">
                                                <label class="d-block mb-1"><input type="checkbox" id="is_smoking" <?= !empty(($addiction_flags['is_smoking'] ?? ($patient_master[0]->is_smoking ?? 0))) ? 'checked' : '' ?>> Smoking</label>
                                                <label class="d-block mb-1"><input type="checkbox" id="is_alcohol" <?= !empty(($addiction_flags['is_alcohol'] ?? ($patient_master[0]->is_alcohol ?? 0))) ? 'checked' : '' ?>> Alcohol</label>
                                                <label class="d-block"><input type="checkbox" id="is_drug_abuse" <?= !empty(($addiction_flags['is_drug_abuse'] ?? ($patient_master[0]->is_drug_abuse ?? 0))) ? 'checked' : '' ?>> Drug Abuse</label>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-md-12" id="rx_sec_drug_allergy">
                                        <div class="border rounded p-2">
                                            <h6 class="mb-2">Drug Allergy / ADR (NABH)</h6>
                                            <div class="row g-2">
                                                <div class="col-md-4">
                                                    <label class="form-label mb-1">Drug Allergy Status</label>
                                                    <?php $allergyStatus = strtolower(trim((string) ($opd_prescription[0]->drug_allergy_status ?? ''))); ?>
                                                    <select class="form-select form-select-sm rx-instant" id="drug_allergy_status">
                                                        <option value="Allergies Not Known" <?= ($allergyStatus === '' || in_array($allergyStatus, ['allergies not known', 'not known'], true)) ? 'selected' : '' ?>>Allergies Not Known</option>
                                                        <option value="Known" <?= $allergyStatus === 'known' ? 'selected' : '' ?>>Known</option>
                                                        <option value="No Known Drug Allergy" <?= in_array($allergyStatus, ['no known drug allergy', 'none'], true) ? 'selected' : '' ?>>No Known Drug Allergy</option>
                                                    </select>
                                                    <div id="drug_allergy_status_error" class="invalid-feedback d-block" style="display:none;"></div>
                                                </div>
                                                <div class="col-md-8">
                                                    <label class="form-label mb-1">Drug Allergy Details <span class="small text-muted">(when status = Known)</span></label>
                                                    <textarea class="form-control form-control-sm rx-instant rx-field" id="drug_allergy_details" rows="2" maxlength="4000" placeholder="e.g. Penicillin rash, NSAID gastritis (multiple lines allowed)"><?= esc($opd_prescription[0]->drug_allergy_details ?? '') ?></textarea>
                                                    <div class="rx-counter" id="counter_drug_allergy_details">0/4000</div>
                                                    <div id="drug_allergy_details_error" class="invalid-feedback d-block" style="display:none;"></div>
                                                </div>
                                                <div class="col-md-6">
                                                    <label class="form-label mb-1">ADR History</label>
                                                    <textarea class="form-control form-control-sm rx-instant rx-field" id="adr_history" rows="2" maxlength="4000" placeholder="Previous adverse drug reaction details (multiple lines allowed)"><?= esc($opd_prescription[0]->adr_history ?? '') ?></textarea>
                                                    <div class="rx-counter" id="counter_adr_history">0/4000</div>
                                                </div>
                                                <div class="col-md-6">
                                                    <label class="form-label mb-1">Current Medications</label>
                                                    <textarea class="form-control form-control-sm rx-instant rx-field" id="current_medications" rows="2" maxlength="4000" placeholder="Current/ongoing medicines (multiple lines allowed)"><?= esc($opd_prescription[0]->current_medications ?? '') ?></textarea>
                                                    <div class="rx-counter" id="counter_current_medications">0/4000</div>
                                                    <?php if (!empty($nabh_prefilled_from_history ?? false)) { ?>
                                                        <div class="small text-muted mt-1">Prefilled from patient history.</div>
                                                    <?php } ?>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-md-12">
                                        <div class="border rounded p-2">
                                            <h6 class="mb-2">Co-Morbidities</h6>
                                            <?php if (!empty($co_morbidities ?? [])) { ?>
                                                <div class="d-flex flex-wrap gap-2 small">
                                                    <?php foreach (($co_morbidities ?? []) as $morbidityRow) { ?>
                                                        <label class="me-2 <?= (!empty($co_morbidities_prefilled_from_history ?? false) && !empty($morbidityRow['selected'])) ? 'rx-prefilled-morbidity' : '' ?>">
                                                            <input type="checkbox" name="morbidities" class="morbidities-item" value="<?= esc($morbidityRow['id'] ?? 0) ?>" data-name="<?= esc($morbidityRow['name'] ?? '') ?>" <?= !empty($morbidityRow['selected']) ? 'checked' : '' ?>>
                                                            <?= esc($morbidityRow['name'] ?? '') ?>
                                                        </label>
                                                    <?php } ?>
                                                </div>
                                                <?php if (!empty($co_morbidities_prefilled_from_history ?? false)) { ?>
                                                    <div class="small text-muted mt-1">Prefilled from patient history.</div>
                                                <?php } ?>
                                            <?php } else { ?>
                                                <div class="text-muted small">No co-morbidities master data found.</div>
                                            <?php } ?>
                                        </div>
                                    </div>
                                    <?php $isFemalePatient = strtolower((string) ($patient_master[0]->xgender ?? '')) === 'female'; ?>
                                    <?php if ($isFemalePatient) { ?>
                                        <div class="col-md-12">
                                            <div class="border rounded p-2">
                                                <h6 class="mb-2">Women Specific Patient History</h6>
                                                <div class="row g-2">
                                                    <div class="col-md-6">
                                                        <label class="form-label mb-1">OBSTETRIC HISTORY</label>
                                                        <textarea class="form-control form-control-sm rx-field" id="obstetric_history" rows="2" maxlength="4000" placeholder="Past pregnancies, deliveries, abortions, complications..."><?= esc($opd_prescription[0]->obstetric_history ?? '') ?></textarea>
                                                        <div class="rx-counter" id="counter_obstetric_history">0/4000</div>
                                                    </div>
                                                    <div class="col-md-6">
                                                        <label class="form-label mb-1">MENSTRUAL HISTORY</label>
                                                        <textarea class="form-control form-control-sm rx-field" id="menstrual_history" rows="2" maxlength="4000" placeholder="Cycle pattern, flow, dysmenorrhea, menopause status..."><?= esc($opd_prescription[0]->menstrual_history ?? '') ?></textarea>
                                                        <div class="rx-counter" id="counter_menstrual_history">0/4000</div>
                                                    </div>
                                                    <div class="col-md-6">
                                                        <label class="form-label mb-1">MEDICAL / SURGICAL HISTORY</label>
                                                        <textarea class="form-control form-control-sm rx-field" id="medical_surgical_history" rows="2" maxlength="4000" placeholder="Past illnesses, surgeries, hospitalizations..."><?= esc($opd_prescription[0]->medical_surgical_history ?? '') ?></textarea>
                                                        <div class="rx-counter" id="counter_medical_surgical_history">0/4000</div>
                                                    </div>
                                                    <div class="col-md-6">
                                                        <label class="form-label mb-1">FAMILY HISTORY</label>
                                                        <textarea class="form-control form-control-sm rx-field" id="family_history" rows="2" maxlength="4000" placeholder="Family diseases, hereditary conditions..."><?= esc($opd_prescription[0]->family_history ?? '') ?></textarea>
                                                        <div class="rx-counter" id="counter_family_history">0/4000</div>
                                                    </div>
                                                    <div class="col-md-6">
                                                        <label class="form-label mb-1">ALLERGIC HISTORY</label>
                                                        <textarea class="form-control form-control-sm rx-field" id="allergic_history" rows="2" maxlength="4000" placeholder="Drug, food, environmental allergies..."><?= esc($opd_prescription[0]->allergic_history ?? '') ?></textarea>
                                                        <div class="rx-counter" id="counter_allergic_history">0/4000</div>
                                                    </div>
                                                    <div class="col-md-6">
                                                        <label class="form-label mb-1">VACCINATION</label>
                                                        <textarea class="form-control form-control-sm rx-field" id="vaccination_history" rows="2" maxlength="4000" placeholder="Immunization status and recent vaccines..."><?= esc($opd_prescription[0]->vaccination_history ?? '') ?></textarea>
                                                        <div class="rx-counter" id="counter_vaccination_history">0/4000</div>
                                                    </div>
                                                </div>

                                                <hr class="my-2">
                                                <div class="row g-2 mb-2">
                                                    <div class="col-md-4">
                                                        <input type="number" min="0" step="1" class="form-control form-control-sm rx-instant" id="women_lmp" placeholder="LMP (No. of days before)" value="<?= esc($opd_prescription[0]->women_lmp ?? '') ?>">
                                                    </div>
                                                    <div class="col-md-4">
                                                        <input type="text" class="form-control form-control-sm rx-instant" id="women_last_baby" placeholder="Last Baby" value="<?= esc($opd_prescription[0]->women_last_baby ?? '') ?>">
                                                    </div>
                                                    <div class="col-md-4">
                                                        <input type="text" class="form-control form-control-sm rx-instant" id="women_pregnancy_related" placeholder="Pregnancy Related" value="<?= esc($opd_prescription[0]->women_pregnancy_related ?? '') ?>">
                                                    </div>
                                                </div>
                                                <textarea class="form-control form-control-sm rx-field" id="women_related_problems" rows="2" maxlength="4000" placeholder="Additional women related notes..."><?= esc($opd_prescription[0]->women_related_problems ?? '') ?></textarea>
                                                <div class="rx-counter" id="counter_women_related_problems">0/4000</div>
                                            </div>
                                        </div>
                                    <?php } ?>
                                </div>
                            </div>
                            <div class="mb-3" id="rx_sec_complaints">
                                <div class="d-flex align-items-center justify-content-between mb-2">
                                    <h6 class="mb-0">Chief Complaints</h6>
                                        <button type="button" class="btn btn-sm btn-outline-secondary btn-save-autotype-keyword"
                                            data-section="complaints" data-target="complaints"
                                            title="Save as custom keyword">+keyword</button>
                                </div>

                                <!-- Inline complaint table -->
                                <table class="table table-sm table-bordered align-middle mb-1" id="complaint_table">
                                    <thead class="table-light">
                                        <tr>
                                            <th style="width:28px">#</th>
                                            <th>Complaint</th>
                                            <th style="width:110px">Frequency</th>
                                            <th style="width:100px">Severity</th>
                                            <th style="width:120px">Duration</th>
                                            <th style="width:105px">Date</th>
                                            <th style="width:75px;text-align:center;">Action</th>
                                        </tr>
                                    </thead>
                                    <tbody id="complaint_tbody"></tbody>
                                    <tfoot>
                                        <tr>
                                            <td></td>
                                            <td colspan="5" class="p-1 position-relative">
                                                <input type="text" class="form-control form-control-sm" id="complaint_lookup"
                                                       autocomplete="off" placeholder="Type complaint to search autotext (e.g. Fever, Cough, Chest pain)…">
                                                <div id="complaint_dropdown" class="border rounded bg-white shadow-sm"
                                                     style="display:none;position:absolute;left:0;right:0;top:100%;z-index:1060;max-height:260px;overflow-y:auto;"></div>
                                            </td>
                                            <td class="text-center">
                                                <button type="button" class="btn btn-sm btn-outline-primary" id="btn_opd_add_complaint" title="Add Complaint" style="height:26px;line-height:1;padding:0 8px;">+ Add</button>
                                            </td>
                                        </tr>
                                    </tfoot>
                                </table>

                                <!-- Quick Autotext Chips -->
                                <div class="my-2">
                                    <span class="text-muted small fw-bold me-2"><i class="bi bi-clock-history me-1"></i> Quick Autotext Chips:</span>
                                    <div id="opd_recent_complaint_chips" class="d-inline-flex flex-wrap gap-1 align-items-center">
                                        <!-- Autotext chips loaded via JS -->
                                    </div>
                                </div>

                                <!-- Fixed dropdowns for table cell inputs -->
                                <div id="opd_row_complaint_dd" style="display:none;position:fixed;z-index:1095;min-width:240px;background:#fff;border:1px solid #dee2e6;border-radius:.375rem;box-shadow:0 6px 16px rgba(0,0,0,.15);max-height:240px;overflow-y:auto;"></div>
                                <div id="complaint_dur_dd" style="display:none;position:fixed;z-index:1090;min-width:160px;background:#fff;border:1px solid #dee2e6;border-radius:.375rem;box-shadow:0 4px 12px rgba(0,0,0,.12);max-height:180px;overflow-y:auto;"></div>
                                <div id="complaint_sev_dd" style="display:none;position:fixed;z-index:1090;min-width:140px;background:#fff;border:1px solid #dee2e6;border-radius:.375rem;box-shadow:0 4px 12px rgba(0,0,0,.12);max-height:180px;overflow-y:auto;"></div>

                                <input type="hidden" id="complaint_snomed_json" value="<?= esc($opd_prescription[0]->complaint_snomed_json ?? '[]') ?>">
                                <!-- Hidden fields for save-payload compatibility -->
                                <input type="hidden" id="complaint_onset"         value="<?= esc($opd_prescription[0]->complaint_onset ?? '') ?>">
                                <input type="hidden" id="complaint_duration_days" value="<?= esc($opd_prescription[0]->complaint_duration_days ?? '') ?>">
                                <input type="hidden" id="complaint_severity"      value="<?= strtolower(trim((string)($opd_prescription[0]->complaint_severity ?? ''))) ?>">
                                <input type="hidden" id="complaints"              value="<?= esc($opd_prescription[0]->complaints ?? '') ?>">
                                <div class="rx-recent-chip-label">Recent complaints</div>
                                <div class="rx-recent-chip-box" id="recent_chips_complaints"><span class="text-muted small">Loading...</span></div>
                            </div>

                            <div class="mb-3" id="rx_sec_examination">
                                <label class="form-label">Examination
                                </label>
                                <div class="d-flex flex-wrap gap-1 mb-1">
                                    <button type="button" class="btn btn-sm btn-medical-stt" data-target="finding_examinations" data-label="🎙 Med Mic">🎙 Med Mic</button>
                                    <button type="button" class="btn btn-outline-secondary btn-sm btn-field-past" data-section="finding_examinations" data-target="finding_examinations">Past Data</button>
                                    <button type="button" class="btn btn-outline-secondary btn-sm btn-template-load" data-section="finding_examinations" data-target="finding_examinations">Load Template</button>
                                    <button type="button" class="btn btn-outline-secondary btn-sm btn-template-save" data-section="finding_examinations" data-target="finding_examinations">Save as Template</button>
                                    <button type="button" class="btn btn-outline-secondary btn-sm btn-save-autotype-keyword" data-section="finding_examinations" data-target="finding_examinations">Save keyword</button>
                                    <button type="button" class="btn btn-outline-secondary btn-sm btn-field-clear" data-target="finding_examinations">Clear</button>
                                </div>
                                <textarea class="form-control rx-field" id="finding_examinations" rows="4" maxlength="4000"><?= esc($opd_prescription[0]->Finding_Examinations ?? '') ?></textarea>
                                <div class="rx-counter" id="counter_finding_examinations">0/4000</div>
                            </div>

                            <div class="mb-3" id="rx_sec_diagnosis">
                                <div class="d-flex align-items-center justify-content-between mb-2">
                                    <h6 class="mb-0">Diagnosis</h6>
                                    <div class="d-flex gap-1">
                                        <button type="button" class="btn btn-sm btn-outline-secondary" id="btn_opd_manage_diagnosis_master">Master CRUD</button>
                                        <button type="button" class="btn btn-sm btn-outline-secondary btn-save-autotype-keyword"
                                            data-section="diagnosis" data-target="diagnosis"
                                            title="Save as custom keyword">+keyword</button>
                                    </div>
                                </div>

                                <!-- Inline diagnosis table -->
                                <table class="table table-sm table-bordered align-middle mb-1" id="diagnosis_table">
                                    <thead class="table-light">
                                        <tr>
                                            <th style="width:28px">#</th>
                                            <th>Diagnosis</th>
                                            <th style="width:120px">Duration</th>
                                            <th style="width:110px">Date</th>
                                            <th style="width:66px"></th>
                                        </tr>
                                    </thead>
                                    <tbody id="diagnosis_tbody"></tbody>
                                    <tfoot>
                                        <tr>
                                            <td></td>
                                            <td colspan="3" class="p-1 position-relative">
                                                <input type="text" class="form-control form-control-sm" id="diagnosis_lookup"
                                                       autocomplete="off" placeholder="Type diagnosis to add…">
                                                <div id="diagnosis_dropdown" class="border rounded bg-white shadow-sm"
                                                     style="display:none;position:absolute;left:0;right:0;top:100%;z-index:1060;max-height:260px;overflow-y:auto;"></div>
                                            </td>
                                            <td></td>
                                        </tr>
                                    </tfoot>
                                </table>

                                <!-- Fixed dropdown for duration -->
                                <div id="diagnosis_dur_dd" style="display:none;position:fixed;z-index:1090;min-width:160px;background:#fff;border:1px solid #dee2e6;border-radius:.375rem;box-shadow:0 4px 12px rgba(0,0,0,.12);max-height:180px;overflow-y:auto;"></div>

                                <!-- Hidden fields for save-payload compatibility -->
                                <input type="hidden" id="diagnosis_json"         value="<?= esc($opd_prescription[0]->diagnosis_json ?? '[]') ?>">
                                <input type="hidden" id="diagnosis"              value="<?= esc($opd_prescription[0]->diagnosis ?? '') ?>">
                                <input type="hidden" id="diagnosis_snomed_id"    value="<?= esc($opd_prescription[0]->diagnosis_snomed_id ?? '') ?>">
                                <input type="hidden" id="diagnosis_snomed_term"  value="<?= esc($opd_prescription[0]->diagnosis_snomed_term ?? '') ?>">
                                <input type="hidden" id="diagnosis_snomed_source" value="<?= esc($opd_prescription[0]->diagnosis_snomed_source ?? '') ?>">
                                <div class="rx-recent-chip-label">Recent diagnosis</div>
                                <div class="rx-recent-chip-box" id="recent_chips_diagnosis"><span class="text-muted small">Loading...</span></div>
                            </div>

                            <div class="mb-3" id="rx_sec_provisional_diagnosis">
                                <label class="form-label">Provisional Diagnosis
                                </label>
                                <div class="d-flex flex-wrap gap-1 mb-1">
                                    <button type="button" class="btn btn-sm btn-medical-stt" data-target="provisional_diagnosis" data-label="🎙 Med Mic">🎙 Med Mic</button>
                                    <button type="button" class="btn btn-outline-secondary btn-sm btn-field-past" data-section="provisional_diagnosis" data-target="provisional_diagnosis">Past Data</button>
                                    <button type="button" class="btn btn-outline-secondary btn-sm btn-template-load" data-section="provisional_diagnosis" data-target="provisional_diagnosis">Load Template</button>
                                    <button type="button" class="btn btn-outline-secondary btn-sm btn-template-save" data-section="provisional_diagnosis" data-target="provisional_diagnosis">Save as Template</button>
                                    <button type="button" class="btn btn-outline-secondary btn-sm btn-save-autotype-keyword" data-section="provisional_diagnosis" data-target="provisional_diagnosis">Save keyword</button>
                                    <button type="button" class="btn btn-outline-secondary btn-sm btn-field-clear" data-target="provisional_diagnosis">Clear</button>
                                </div>
                                <textarea class="form-control rx-field" id="provisional_diagnosis" rows="4" maxlength="4000"><?= esc($opd_prescription[0]->Provisional_diagnosis ?? '') ?></textarea>
                                <div class="rx-recent-chip-label">Selected provisional diagnosis</div>
                                <div class="rx-recent-chip-box" id="provisional_diagnosis_selected_chips"><span class="text-muted small">No provisional diagnosis selected</span></div>
                                <div class="rx-recent-chip-label">Recent provisional diagnosis</div>
                                <div class="rx-recent-chip-box" id="recent_chips_provisional_diagnosis"><span class="text-muted small">Loading...</span></div>
                                <input type="hidden" id="provisional_diagnosis_snomed_id" value="<?= esc($opd_prescription[0]->provisional_diagnosis_snomed_id ?? '') ?>">
                                <input type="hidden" id="provisional_diagnosis_snomed_term" value="<?= esc($opd_prescription[0]->provisional_diagnosis_snomed_term ?? '') ?>">
                                <input type="hidden" id="provisional_diagnosis_snomed_source" value="<?= esc($opd_prescription[0]->provisional_diagnosis_snomed_source ?? '') ?>">
                                <div class="rx-counter" id="counter_provisional_diagnosis">0/4000</div>
                            </div>

                            <div class="mb-3" id="rx_sec_prescription">
                                <label class="form-label">Prescription
                                </label>
                                <div class="d-flex flex-wrap gap-1 mb-1">
                                    <button type="button" class="btn btn-outline-secondary btn-sm btn-field-past" data-section="prescriber_remarks" data-target="prescriber_remarks">Past Data</button>
                                    <button type="button" class="btn btn-outline-secondary btn-sm btn-template-load" data-section="prescriber_remarks" data-target="prescriber_remarks">Load Template</button>
                                    <button type="button" class="btn btn-outline-secondary btn-sm btn-template-save" data-section="prescriber_remarks" data-target="prescriber_remarks">Save as Template</button>
                                    <button type="button" class="btn btn-outline-secondary btn-sm btn-field-clear" data-target="prescriber_remarks">Clear</button>
                                </div>
                                <textarea class="form-control rx-field" id="prescriber_remarks" rows="3" maxlength="4000"><?= esc($opd_prescription[0]->Prescriber_Remarks ?? '') ?></textarea>
                                <div class="rx-counter" id="counter_prescriber_remarks">0/4000</div>
                            </div>

                            <div class="d-none">
                                <textarea class="form-control rx-field" id="investigation" rows="2" maxlength="4000"><?= esc($opd_prescription[0]->investigation ?? '') ?></textarea>
                                <div class="rx-counter" id="counter_investigation">0/4000</div>
                            </div>
                        </div>

                        <div id="panel_advice" class="rx-panel">
                            <div class="mb-3">
                                <label class="form-label"><strong>Advice Add</strong></label>
                                <div class="d-flex flex-wrap gap-1 mb-1">
                                    <button type="button" class="btn btn-outline-secondary btn-sm btn-field-past" data-section="advice" data-target="advice">Past Data</button>
                                    <button type="button" class="btn btn-outline-secondary btn-sm btn-template-load" data-section="advice" data-target="advice">Load Template</button>
                                    <button type="button" class="btn btn-outline-secondary btn-sm btn-template-save" data-section="advice" data-target="advice">Save as Template</button>
                                    <button type="button" class="btn btn-outline-secondary btn-sm btn-field-clear" data-target="advice">Clear</button>
                                </div>
                                <textarea class="form-control rx-field" id="advice" rows="3" maxlength="4000"><?= esc($opd_prescription[0]->advice ?? '') ?></textarea>
                                <div class="rx-counter" id="counter_advice">0/4000</div>
                            </div>

                            <div class="rx-predefined-advice-box mb-3">
                                <div class="d-flex justify-content-between align-items-center">
                                    <label class="form-label mb-0" style="color:#4e9acb;"><strong>Pre define Advise</strong></label>
                                    <div class="d-flex align-items-center gap-2">
                                        <button type="button" class="btn btn-link btn-sm p-0" id="btn_reload_predefined_advice">Refresh</button>
                                        <button type="button" class="btn btn-outline-secondary btn-sm py-0 px-2" id="btn_toggle_predefined_advice" aria-expanded="false">Show</button>
                                    </div>
                                </div>
                                <div id="predefined_advice_body" class="d-none">
                                    <div id="predefined_advice_list" class="small rx-predefined-advice-list">
                                        <div class="text-muted">Loading predefined advice...</div>
                                    </div>
                                </div>
                            </div>

                            <div class="row g-2 mb-3 d-none">
                                <div class="col-md-10">
                                    <input type="text" class="form-control" id="advice_text" list="advice_suggest" placeholder="Type advice (e.g., Rest, Hydration, Follow-up)">
                                    <datalist id="advice_suggest"></datalist>
                                </div>
                                <div class="col-md-2 d-grid">
                                    <button type="button" class="btn btn-primary" id="btn_add_advice">Add</button>
                                </div>
                            </div>
                            <div class="table-responsive">
                                <table class="table table-bordered table-sm rx-list-table" id="tbl_advice">
                                    <thead><tr><th>Advice</th><th width="90">Action</th></tr></thead>
                                    <tbody><tr><td colspan="2" class="text-muted">No advice added</td></tr></tbody>
                                </table>
                            </div>

                            <div class="row g-2 mt-3 mb-2">
                                <div class="col-md-6">
                                    <label class="form-label"><strong>Next Visit</strong></label>
                                    <input type="text" class="form-control rx-instant" id="next_visit" value="<?= esc($opd_prescription[0]->next_visit ?? '') ?>" placeholder="e.g. 5 Days">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label"><strong>Refer To</strong></label>
                                    <input type="text" class="form-control rx-instant" id="refer_to" value="<?= esc($opd_prescription[0]->refer_to ?? '') ?>" placeholder="Doctor / Department">
                                </div>
                            </div>

                            <div class="d-flex flex-wrap gap-2 mb-2">
                                <?php $nextVisitOptions = is_array($next_visit_options ?? null) ? $next_visit_options : []; ?>
                                <?php foreach ($nextVisitOptions as $nextVisitOpt) : ?>
                                    <?php $nextVisitValue = trim((string) ($nextVisitOpt['value'] ?? '')); ?>
                                    <?php if ($nextVisitValue === '') { continue; } ?>
                                    <button type="button" class="btn btn-outline-secondary btn-sm rx-next-visit-chip" data-value="<?= esc($nextVisitValue) ?>"><?= esc($nextVisitValue) ?></button>
                                <?php endforeach; ?>
                            </div>
                        </div>

                        <div id="panel_investigation" class="rx-panel">
                            <div class="mb-2">
                                <label class="form-label"><strong>Advise Investigation</strong></label>
                            </div>
                            <div class="d-none">
                                <textarea class="form-control form-control-sm" id="advise_investigation_notes" rows="2" placeholder="Optional notes for investigation advice..."></textarea>
                            </div>

                            <div class="mb-2">
                                <div class="d-flex flex-wrap gap-2 align-items-center" id="inv_profile_chip_wrap">
                                    <button type="button" class="btn btn-outline-primary btn-sm inv-profile-chip" data-profile="cardiac">Cardiac Profile</button>
                                    <button type="button" class="btn btn-outline-success btn-sm inv-profile-chip" data-profile="viral_infection">Viral Infection</button>
                                    <button type="button" class="btn btn-outline-secondary btn-sm" id="btn_create_inv_profile">Profile Master</button>
                                    <select class="form-select form-select-sm" id="inv_custom_profile_select" style="max-width:260px;">
                                        <option value="">Load profile...</option>
                                    </select>
                                    <button type="button" class="btn btn-outline-secondary btn-sm" id="btn_apply_custom_inv_profile">Apply</button>
                                    <button type="button" class="btn btn-outline-warning btn-sm" id="btn_toggle_legacy_inv_panel"><i class="bi bi-star"></i> Custom Investigation</button>
                                </div>
                            </div>

                            <div class="border rounded p-2 mb-3 bg-light-subtle" id="investigation_category_box">
                                <div class="row g-2 mb-2">
                                    <div class="col-md-3"><label class="form-label mb-1">Pathology Test</label></div>
                                    <div class="col-md-9"><select class="form-select form-select-sm inv-cat-select" id="inv_cat_pathology" data-category="pathology" multiple="multiple" style="width:100%;"></select></div>
                                </div>
                                <div class="row g-2 mb-2">
                                    <div class="col-md-3"><label class="form-label mb-1">Radiology</label></div>
                                    <div class="col-md-9"><select class="form-select form-select-sm inv-cat-select" id="inv_cat_radiology" data-category="radiology" multiple="multiple" style="width:100%;"></select></div>
                                </div>
                                <div class="row g-2 mb-2">
                                    <div class="col-md-3"><label class="form-label mb-1">UltraSound</label></div>
                                    <div class="col-md-9"><select class="form-select form-select-sm inv-cat-select" id="inv_cat_ultrasound" data-category="ultrasound" multiple="multiple" style="width:100%;"></select></div>
                                </div>
                                <div class="row g-2 mb-2">
                                    <div class="col-md-3"><label class="form-label mb-1">Cardic Test</label></div>
                                    <div class="col-md-9"><select class="form-select form-select-sm inv-cat-select" id="inv_cat_cardic" data-category="cardic" multiple="multiple" style="width:100%;"></select></div>
                                </div>
                                <div class="row g-2 align-items-end">
                                    <div class="col-md-3"><label class="form-label mb-1">Others</label></div>
                                    <div class="col-md-9"><textarea class="form-control form-control-sm" id="inv_cat_others" rows="3" placeholder="Type other investigations, comma separated"></textarea></div>
                                </div>
                            </div>

                            <div id="legacy_inv_shortcuts_panel" class="border rounded p-2 mb-3" style="display:none;">
                                <div class="small fw-semibold mb-2">Legacy Investigation Shortcuts</div>
                                <div id="legacy_inv_shortcuts_grouped"></div>
                            </div>

                            <div class="row g-2 mb-3 d-none">
                                <div class="col-md-10">
                                    <select class="form-select" id="investigation_name_select2" style="width:100%;">
                                        <option value="">Search investigation...</option>
                                    </select>
                                        <div class="d-flex flex-wrap gap-1 mt-1 align-items-center" id="inv_quick_filter_bar">
                                            <button type="button" class="btn btn-outline-warning btn-sm px-2 py-0" id="btn_inv_fav_toggle" title="Search favourites only">
                                                <i class="bi bi-star"></i> Fav
                                            </button>
                                            <select id="inv_spec_filter" class="form-select form-select-sm py-0" style="max-width:160px;height:26px;">
                                                <option value="0">All Specs</option>
                                            </select>
                                            <span class="small text-muted" id="inv_filter_hint" style="display:none;">Filter active — type anything to search</span>
                                        </div>
                                        <input type="text" class="form-control d-none mt-2" id="investigation_name" list="investigation_suggest" placeholder="Type investigation name">
                                        <datalist id="investigation_suggest"></datalist>
                                </div>
                                <div class="col-md-2 d-grid gap-1">
                                    <button type="button" class="btn btn-primary" id="btn_add_investigation">Add</button>
                                    <button type="button" class="btn btn-outline-danger" id="btn_clear_investigation">Remove All</button>
                                </div>
                            </div>
                            <div class="table-responsive d-none">
                                <table class="table table-bordered table-sm rx-list-table" id="tbl_investigation">
                                    <thead><tr><th>Test Name</th><th>Code</th><th width="90">Action</th></tr></thead>
                                    <tbody><tr><td colspan="3" class="text-muted">No investigation added</td></tr></tbody>
                                </table>
                            </div>
                        </div>

                        <div id="panel_medicine" class="rx-panel">
                            <input type="hidden" id="med_item_id" value="0">
                            <div class="row g-2 mb-2">
                                <div class="col-md-8 d-flex align-items-center gap-2">
                                    <button type="button" class="btn btn-outline-secondary btn-sm" id="btn_open_rx_group_modal">Rx Group</button>
                                    <button type="button" class="btn btn-outline-success btn-sm" id="btn_create_rx_group_modal" title="Create new Rx-Group">+ Rx-Group</button>
                                    <span class="small text-muted" id="rx_group_selected_name">No Rx-Group selected</span>
                                </div>
                                <div class="col-md-4 text-md-end small text-muted">
                                    Select group and preview medicines before add.
                                </div>
                            </div>
                            <div class="card border mb-3 shadow-sm">
                                <div class="card-header bg-primary bg-gradient text-white py-2 d-flex justify-content-between align-items-center">
                                    <span class="fw-bold"><i class="fa fa-prescription me-2"></i>Prescribed Medicines</span>
                                </div>
                                <div class="card-body p-3 bg-light-subtle">
                                    <!-- Row 1: Medicine Name & Formulation Type & Dose -->
                                    <div class="row g-3 align-items-end mb-2">
                                        <div class="col-md-7 position-relative">
                                            <label class="form-label fw-semibold mb-1 text-dark">Medicine Name <span class="text-danger">*</span></label>
                                            <input type="text" class="form-control form-control-lg shadow-sm" id="med_name" autocomplete="off" placeholder="Type medicine name (e.g. Paracetamol 500mg, Amoxicillin)...">
                                            <div id="med_name_dd" style="display:none;position:absolute;left:0;right:0;top:100%;z-index:1080;background:#fff;border:1px solid #dee2e6;border-radius:.375rem;box-shadow:0 6px 16px rgba(0,0,0,.15);max-height:280px;overflow-y:auto;"></div>
                                        </div>
                                        <div class="col-md-2">
                                            <label class="form-label fw-semibold mb-1 text-dark">Form / Type</label>
                                            <select class="form-select shadow-sm" id="med_type">
                                                <option value="">Select Type</option>
                                                <optgroup label="Oral Solid">
                                                    <option value="TAB">TAB (Tablet)</option>
                                                    <option value="CAP">CAP (Capsule)</option>
                                                    <option value="SACHET">SACHET (Granules / Powder)</option>
                                                    <option value="POWDER">POWDER (Oral Powder)</option>
                                                    <option value="LOZENGE">LOZENGE (Chewable / Troche)</option>
                                                </optgroup>
                                                <optgroup label="Oral Liquid">
                                                    <option value="SYR">SYR (Syrup)</option>
                                                    <option value="SUSP">SUSP (Suspension)</option>
                                                    <option value="SOLN">SOLN (Oral Solution)</option>
                                                    <option value="DROPS">DROPS (Oral Drops)</option>
                                                </optgroup>
                                                <optgroup label="Dermatology &amp; Topical">
                                                    <option value="CREAM">CREAM (Cream)</option>
                                                    <option value="OINT">OINT (Ointment)</option>
                                                    <option value="GEL">GEL (Gel)</option>
                                                    <option value="LOTION">LOTION (Lotion)</option>
                                                    <option value="SHAMPOO">SHAMPOO (Medicated Shampoo)</option>
                                                    <option value="SOAP">SOAP (Medicated Soap / Bar)</option>
                                                    <option value="OIL">OIL (Medicated Oil)</option>
                                                    <option value="SPRAY">SPRAY (Topical Spray)</option>
                                                    <option value="DUSTING POWDER">DUSTING POWDER</option>
                                                    <option value="PAINT">PAINT (Gum / Throat Paint)</option>
                                                    <option value="PATCH">PATCH (Transdermal Patch)</option>
                                                </optgroup>
                                                <optgroup label="Respiratory &amp; ENT">
                                                    <option value="RESPULES">RESPULES (Nebulizer)</option>
                                                    <option value="INHALER">INHALER (MDI / Rotacaps)</option>
                                                    <option value="NASAL SPRAY">NASAL SPRAY</option>
                                                    <option value="NASAL DROP">NASAL DROP</option>
                                                    <option value="EAR DROP">EAR DROP</option>
                                                    <option value="GARGLE">GARGLE / MOUTHWASH</option>
                                                </optgroup>
                                                <optgroup label="Ophthalmic (Eye)">
                                                    <option value="EYE DROP">EYE DROP</option>
                                                    <option value="EYE OINT">EYE OINT (Eye Ointment)</option>
                                                </optgroup>
                                                <optgroup label="Parenteral (Injections &amp; Infusions)">
                                                    <option value="INJ">INJ (Injection)</option>
                                                    <option value="IV FLUID">IV FLUID (Infusion)</option>
                                                </optgroup>
                                                <optgroup label="Rectal &amp; Vaginal">
                                                    <option value="SUPPOSITORY">SUPPOSITORY (Rectal)</option>
                                                    <option value="PESSARY">PESSARY (Vaginal Tablet)</option>
                                                </optgroup>
                                            </select>
                                        </div>
                                        <div class="col-md-3 position-relative">
                                            <label class="form-label fw-semibold mb-1 text-dark">Dose / Strength</label>
                                            <input type="text" class="form-control shadow-sm" id="med_dosage" autocomplete="off" placeholder="e.g. 1 Tab / 5ml / 500mg">
                                            <select id="med_dosage_master" class="d-none"></select>
                                            <div id="med_dosage_dd" style="display:none;position:absolute;left:0;right:0;top:100%;z-index:1080;background:#fff;border:1px solid #dee2e6;border-radius:.375rem;box-shadow:0 4px 12px rgba(0,0,0,.12);max-height:220px;overflow-y:auto;"></div>
                                        </div>
                                    </div>

                                    <!-- Row 2: ABDM Standard Clinical Prescribing Parameters -->
                                    <div class="row g-3 align-items-end mb-2">
                                        <div class="col-md-3 position-relative">
                                            <label class="form-label fw-semibold mb-1 text-dark">Frequency (Times/Day) <span class="text-danger">*</span></label>
                                            <input type="text" class="form-control shadow-sm" id="med_freq" autocomplete="off" placeholder="OD, BD, TDS, QID, HS, SOS...">
                                            <select id="med_freq_master" class="d-none"></select>
                                            <div id="med_freq_dd" style="display:none;position:absolute;left:0;right:0;top:100%;z-index:1080;background:#fff;border:1px solid #dee2e6;border-radius:.375rem;box-shadow:0 4px 12px rgba(0,0,0,.12);max-height:200px;overflow-y:auto;"></div>
                                        </div>
                                        <div class="col-md-3">
                                            <label class="form-label fw-semibold mb-1 text-dark">Relation to Food (When)</label>
                                            <select class="form-select shadow-sm" id="med_when">
                                                <option value="">Select Timing / Food Relation</option>
                                            </select>
                                        </div>
                                        <div class="col-md-3">
                                            <label class="form-label fw-semibold mb-1 text-dark">Route of Administration <span class="text-danger">*</span></label>
                                            <select class="form-select shadow-sm" id="med_where">
                                                <option value="">Select Route</option>
                                            </select>
                                        </div>
                                        <div class="col-md-3 position-relative">
                                            <label class="form-label fw-semibold mb-1 text-dark">Duration</label>
                                            <input type="text" class="form-control shadow-sm" id="med_days" autocomplete="off" placeholder="e.g. 5 Days / 1 Month">
                                            <div id="med_days_dd" style="display:none;position:absolute;left:0;right:0;top:100%;z-index:1080;background:#fff;border:1px solid #dee2e6;border-radius:.375rem;box-shadow:0 4px 12px rgba(0,0,0,.12);max-height:200px;overflow-y:auto;"></div>
                                        </div>
                                    </div>

                                    <!-- Row 3: Advice & Action Buttons -->
                                    <div class="row g-3 align-items-end">
                                        <input type="hidden" id="med_qty">
                                        <div class="col-md-8 position-relative">
                                            <label class="form-label fw-semibold mb-1 text-dark">Medicine Advice / Remarks</label>
                                            <input type="text" class="form-control shadow-sm" id="med_remark" autocomplete="off" placeholder="Special instructions (e.g. Take with warm water, avoid dairy)">
                                            <div id="med_remark_dd" style="display:none;position:absolute;left:0;right:0;top:100%;z-index:1080;background:#fff;border:1px solid #dee2e6;border-radius:.375rem;box-shadow:0 4px 12px rgba(0,0,0,.12);max-height:220px;overflow-y:auto;"></div>
                                        </div>
                                        <div class="col-md-4 d-flex gap-2">
                                            <button type="button" class="btn btn-primary flex-fill fw-bold shadow-sm" id="btn_add_medicine">
                                                <i class="fa fa-plus-circle me-1"></i> +ADD / Update
                                            </button>
                                            <button type="button" class="btn btn-outline-secondary" id="btn_cancel_medicine_edit" style="display:none;">Cancel</button>
                                        </div>
                                    </div>

                                    <!-- Categorized Quick Chips Bar -->
                                    <div class="d-flex flex-wrap align-items-center gap-1 mt-3 pt-2 border-top">
                                        <span class="badge bg-secondary me-1"><i class="fa fa-bolt me-1"></i>Quick Select:</span>
                                        
                                        <span class="text-muted small fw-semibold ms-1 me-1">Frequency:</span>
                                        <button type="button" class="btn btn-outline-primary btn-sm med-chip py-0 px-2" data-target="med_freq" data-value="OD">OD</button>
                                        <button type="button" class="btn btn-outline-primary btn-sm med-chip py-0 px-2" data-target="med_freq" data-value="BD">BD</button>
                                        <button type="button" class="btn btn-outline-primary btn-sm med-chip py-0 px-2" data-target="med_freq" data-value="TDS">TDS</button>
                                        <button type="button" class="btn btn-outline-primary btn-sm med-chip py-0 px-2" data-target="med_freq" data-value="QID">QID</button>
                                        <button type="button" class="btn btn-outline-primary btn-sm med-chip py-0 px-2" data-target="med_freq" data-value="HS">HS</button>
                                        <button type="button" class="btn btn-outline-primary btn-sm med-chip py-0 px-2" data-target="med_freq" data-value="SOS">SOS</button>

                                        <span class="text-muted small fw-semibold ms-2 me-1">Timing:</span>
                                        <button type="button" class="btn btn-outline-info btn-sm med-chip py-0 px-2" data-target="med_when" data-value="AF">After Food (AF)</button>
                                        <button type="button" class="btn btn-outline-info btn-sm med-chip py-0 px-2" data-target="med_when" data-value="BF">Before Food (BF)</button>
                                        <button type="button" class="btn btn-outline-info btn-sm med-chip py-0 px-2" data-target="med_when" data-value="WF">With Food (WF)</button>
                                        <button type="button" class="btn btn-outline-info btn-sm med-chip py-0 px-2" data-target="med_when" data-value="ES">Empty Stomach (ES)</button>

                                        <span class="text-muted small fw-semibold ms-2 me-1">Route:</span>
                                        <button type="button" class="btn btn-outline-success btn-sm med-chip py-0 px-2" data-target="med_where" data-value="Oral (PO)">Oral</button>
                                        <button type="button" class="btn btn-outline-success btn-sm med-chip py-0 px-2" data-target="med_where" data-value="Intravenous (IV)">IV / Inj</button>
                                        <button type="button" class="btn btn-outline-success btn-sm med-chip py-0 px-2" data-target="med_where" data-value="Topical">Topical</button>

                                        <span class="text-muted small fw-semibold ms-2 me-1">Duration:</span>
                                        <button type="button" class="btn btn-outline-dark btn-sm med-chip py-0 px-2" data-target="med_days" data-value="3 Days">3 Days</button>
                                        <button type="button" class="btn btn-outline-dark btn-sm med-chip py-0 px-2" data-target="med_days" data-value="5 Days">5 Days</button>
                                        <button type="button" class="btn btn-outline-dark btn-sm med-chip py-0 px-2" data-target="med_days" data-value="7 Days">7 Days</button>
                                        <button type="button" class="btn btn-outline-dark btn-sm med-chip py-0 px-2" data-target="med_days" data-value="14 Days">14 Days</button>
                                        <button type="button" class="btn btn-outline-dark btn-sm med-chip py-0 px-2" data-target="med_days" data-value="1 Month">1 Month</button>
                                    </div>
                                </div>
                            </div>
                            <div class="table-responsive">
                                <table class="table table-bordered table-sm rx-list-table" id="tbl_medicine">
                                    <thead>
                                        <tr>
                                            <th>Medicine</th><th>Type</th><th>Dose / Strength</th><th>Relation to Food (When)</th><th>Frequency</th><th>Route</th><th>Duration</th><th>Medicine Advice / Remarks</th><th width="170">Action</th>
                                        </tr>
                                    </thead>
                                    <tbody><tr><td colspan="9" class="text-muted">No medicine added</td></tr></tbody>
                                </table>
                            </div>
                            <div class="d-flex justify-content-end align-items-center mt-2">
                                <button type="button" class="btn btn-sm btn-outline-danger" id="btn_clear_medicine" title="Remove all added medicines"><i class="fa fa-trash me-1"></i>Remove All Medicines</button>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="jsError text-danger mb-2"></div>
            </div>
        </div>
    </form>

    <div class="modal fade" id="autotypeKeywordModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Manage Autotype Keywords</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="border rounded p-2 mb-3 bg-light">
                        <div class="row g-2 align-items-end">
                            <div class="col-md-3">
                                <label class="form-label mb-1">Add In Section</label>
                                <select class="form-select form-select-sm" id="autotype_keyword_add_section">
                                    <option value="complaints">Complaints</option>
                                    <option value="finding_examinations">Finding/Examinations</option>
                                    <option value="provisional_diagnosis">Provisional Diagnosis</option>
                                </select>
                            </div>
                            <div class="col-md-2">
                                <label class="form-label mb-1">Save Scope</label>
                                <select class="form-select form-select-sm" id="autotype_keyword_add_scope">
                                    <option value="doctor">My</option>
                                    <option value="master">Master</option>
                                </select>
                            </div>
                            <div class="col-md-5">
                                <label class="form-label mb-1">Keyword Text</label>
                                <input type="text" class="form-control form-control-sm" id="autotype_keyword_add_text" placeholder="Type full keyword/text...">
                            </div>
                            <div class="col-md-2 d-grid">
                                <button type="button" class="btn btn-primary btn-sm" id="btn_autotype_keyword_add">Add Keyword</button>
                            </div>
                        </div>
                    </div>

                    <div class="row g-2 mb-2">
                        <div class="col-md-4">
                            <label class="form-label mb-1">Section</label>
                            <select class="form-select form-select-sm" id="autotype_keyword_filter_section">
                                <option value="">All sections</option>
                                <option value="complaints">Complaints</option>
                                <option value="finding_examinations">Finding/Examinations</option>
                                <option value="provisional_diagnosis">Provisional Diagnosis</option>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label mb-1">Scope</label>
                            <select class="form-select form-select-sm" id="autotype_keyword_filter_scope">
                                <option value="all">All</option>
                                <option value="doctor">My Keywords</option>
                                <option value="master">Master Keywords</option>
                            </select>
                        </div>
                        <div class="col-md-5">
                            <label class="form-label mb-1">Search</label>
                            <div class="input-group input-group-sm">
                                <input type="text" class="form-control" id="autotype_keyword_filter_search" placeholder="Search keyword...">
                                <button type="button" class="btn btn-outline-secondary" id="btn_autotype_keyword_filter_reload">Reload</button>
                            </div>
                        </div>
                    </div>
                    <div class="small text-muted mb-2" id="autotype_keyword_manager_note">Showing latest keywords.</div>
                    <div class="table-responsive border rounded">
                        <table class="table table-sm table-striped mb-0">
                            <thead>
                                <tr>
                                    <th width="140">Section</th>
                                    <th>Keyword</th>
                                    <th width="90">Scope</th>
                                    <th width="110">Action</th>
                                </tr>
                            </thead>
                            <tbody id="autotype_keyword_manager_rows">
                                <tr><td colspan="4" class="text-muted px-2 py-2">No keyword found.</td></tr>
                            </tbody>
                        </table>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="rxTemplateModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-md">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Load Template</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <label class="form-label">Suggested Templates</label>
                    <div class="d-flex flex-wrap gap-1 mb-2" id="rx_template_suggest_box">
                        <span class="text-muted small">No suggestion available.</span>
                    </div>
                    <label class="form-label">Search Template</label>
                    <input type="text" class="form-control form-control-sm mb-2" id="rx_template_search" placeholder="Search by name or content...">
                    <label class="form-label">Select Template</label>
                    <select class="form-select form-select-sm" id="rx_template_select"></select>
                    <label class="form-label mt-2">Apply Mode</label>
                    <select class="form-select form-select-sm" id="rx_template_apply_mode">
                        <option value="replace">Replace field text</option>
                        <option value="append">Append to existing text</option>
                    </select>
                    <label class="form-label mt-2">Preview</label>
                    <textarea class="form-control form-control-sm" id="rx_template_preview" rows="6" readonly></textarea>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-primary btn-sm" id="btn_apply_template_choice">Apply</button>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="rxTemplateSaveModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-md">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="rxTemplateSaveModalTitle">Save Template</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <label class="form-label">Template Name</label>
                    <input type="text" class="form-control form-control-sm" id="rx_template_save_name" maxlength="100">
                    <label class="form-label mt-2">Template Scope</label>
                    <select class="form-select form-select-sm" id="rx_template_save_scope">
                        <option value="doctor" selected>My Template (Doctor/Consultant only)</option>
                        <option value="master">Master Template (Visible to all users)</option>
                    </select>
                    <label class="form-label mt-2">Preview</label>
                    <textarea class="form-control form-control-sm" id="rx_template_save_preview" rows="6" readonly></textarea>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-primary btn-sm" id="btn_save_template_choice">Save</button>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="invProfileModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-md">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Create Investigation Profile</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <label class="form-label">Profile Name</label>
                    <input type="text" class="form-control form-control-sm" id="inv_profile_name" maxlength="80" placeholder="e.g. Fever Panel">
                    <label class="form-label mt-2">Tests (comma or new line separated)</label>
                    <textarea class="form-control form-control-sm" id="inv_profile_tests" rows="6" placeholder="CBC, ESR, CRP"></textarea>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-primary btn-sm" id="btn_save_inv_profile">Save Profile</button>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="rxGroupSelectModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Select Rx Group</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-2 mb-2">
                        <div class="col-md-6">
                            <input type="text" class="form-control form-control-sm" id="rx_group_search" placeholder="Search Rx-Group...">
                        </div>
                        <div class="col-md-6">
                            <div class="d-flex gap-1 justify-content-md-end">
                                <button type="button" class="btn btn-outline-primary btn-sm rx-group-scope-btn active" data-scope="active">Active</button>
                                <button type="button" class="btn btn-outline-primary btn-sm rx-group-scope-btn" data-scope="favorite">Favorites</button>
                                <button type="button" class="btn btn-outline-primary btn-sm rx-group-scope-btn" data-scope="all">All</button>
                            </div>
                        </div>
                    </div>
                    <div id="rx_group_modal_list" class="d-flex flex-wrap gap-2">
                        <div class="text-muted small">Loading Rx groups...</div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Create Rx-Group Modal -->
    <div class="modal fade" id="rxGroupCreateModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-xl modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Create Rx-Group</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-3">
                        <!-- Left: Group info -->
                        <div class="col-md-5">
                            <div class="fw-semibold mb-2">Group Info</div>
                            <div class="mb-2">
                                <label class="form-label">Rx-Group Name <span class="text-danger">*</span></label>
                                <input type="text" class="form-control form-control-sm" id="crgc_name" maxlength="150" placeholder="e.g. Fever Basic">
                            </div>
                            <div class="mb-2">
                                <label class="form-label">Complaints</label>
                                <input type="text" class="form-control form-control-sm" id="crgc_complaints" maxlength="1000">
                            </div>
                            <div class="mb-2">
                                <label class="form-label">Diagnosis</label>
                                <input type="text" class="form-control form-control-sm" id="crgc_diagnosis" maxlength="1000">
                            </div>
                            <div class="mb-2">
                                <label class="form-label">Investigation</label>
                                <input type="text" class="form-control form-control-sm" id="crgc_investigation" maxlength="1000">
                            </div>
                            <div class="mb-2">
                                <label class="form-label">Finding Examinations</label>
                                <input type="text" class="form-control form-control-sm" id="crgc_finding" maxlength="1000">
                            </div>
                        </div>
                        <!-- Right: Add medicine -->
                        <div class="col-md-7">
                            <div class="fw-semibold mb-2">Add Medicines</div>
                            <div class="mb-2">
                                <input type="text" class="form-control form-control-sm" id="crgc_med_name" list="crgc_med_suggest" autocomplete="off" placeholder="Medicine name">
                                <datalist id="crgc_med_suggest"></datalist>
                            </div>
                            <div class="mb-2">
                                <input type="text" class="form-control form-control-sm" id="crgc_med_type" placeholder="Type (TAB/CAP/SYR...)">
                            </div>
                            <div class="row g-1 mb-2">
                                <div class="col-4"><select class="form-select form-select-sm" id="crgc_med_dose"><option value="">Dose</option></select></div>
                                <div class="col-4"><select class="form-select form-select-sm" id="crgc_med_when"><option value="">When</option></select></div>
                                <div class="col-4"><select class="form-select form-select-sm" id="crgc_med_freq"><option value="">Freq</option></select></div>
                            </div>
                            <div class="row g-1 mb-2">
                                <div class="col-3"><input type="text" class="form-control form-control-sm" id="crgc_med_days" placeholder="Days"></div>
                                <div class="col-3"><input type="text" class="form-control form-control-sm" id="crgc_med_qty" placeholder="Qty"></div>
                                <div class="col-6"><select class="form-select form-select-sm" id="crgc_med_where"><option value="">Route</option></select></div>
                            </div>
                            <div class="mb-2">
                                <input type="text" class="form-control form-control-sm" id="crgc_med_remark" placeholder="Remark">
                            </div>
                            <button type="button" class="btn btn-primary btn-sm" id="btn_crgc_add_med">+ Add Medicine</button>
                        </div>
                    </div>
                    <!-- Current session medicines quick-add -->
                    <div id="crgc_session_meds_wrap" class="mt-3" style="display:none;">
                        <div class="fw-semibold mb-1">Medicines from current consult <small class="text-muted fw-normal">(check to include)</small></div>
                        <div id="crgc_session_meds_list" class="d-flex flex-wrap gap-2"></div>
                    </div>
                    <!-- Medicine list -->
                    <div class="mt-3" id="crgc_med_list_wrap" style="display:none;">
                        <div class="fw-semibold mb-1">Medicines to Add <span class="badge bg-secondary" id="crgc_med_count">0</span></div>
                        <div class="table-responsive">
                            <table class="table table-sm table-bordered mb-0" id="crgc_med_table">
                                <thead><tr><th>Medicine</th><th>Type</th><th>Dose</th><th>When</th><th>Freq</th><th>Days</th><th>Route</th><th width="60"></th></tr></thead>
                                <tbody></tbody>
                            </table>
                        </div>
                    </div>
                    <div class="small text-danger mt-2" id="crgc_msg" style="display:none;"></div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-primary btn-sm" id="btn_crgc_save">Save Rx-Group</button>
                    <button type="button" class="btn btn-success btn-sm" id="btn_crgc_save_apply">Save &amp; Apply</button>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="customInvestigationModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Custome Investigation</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <label class="form-label fw-semibold" for="custom_investigation_select2">Select Investigations</label>
                    <select class="form-select" id="custom_investigation_select2" multiple="multiple" style="width:100%;"></select>
                    <div class="small text-muted mt-2">Search and select multiple tests, then click Add Selected.</div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                    <button type="button" class="btn btn-primary" id="btn_add_custom_investigations">Add Selected</button>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="historyScanPreviewModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog rx-history-scan-modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="historyScanPreviewTitle">OPD Scan</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body rx-history-scan-modal-body text-center">
                    <img src="" alt="OPD history scan" id="historyScanPreviewImage" class="rx-history-scan-modal-img">
                </div>
            </div>
        </div>
    </div>
</section>

<script>
(function() {
    var isDirty = false;
    var isSaving = false;
    var isFhirHistoryLoaded = false;
    var autoSaveTimer = null;
    var latestLocalAssist = null;
    var complaintSuggestions = []; // kept for legacy; replaced by selectedComplaintItems
    var selectedComplaints = []; // kept for legacy; replaced by selectedComplaintItems
    var complaintsMicMode = 'off';
    var complaintsSpeechRecognition = null;
    var complaintsMicActive = false;
    var complaintsMediaRecorder = null;
    var complaintsMediaStream = null;
    var complaintsMediaChunks = [];
    var complaintsBaseText = '';
    var medicalSttTarget = '';
    var medicalSttRecorder = null;
    var medicalSttStream = null;
    var medicalSttChunks = [];
    var medicalSttActive = false;
    var medicalMicMode = 'off';
    var medicalSpeechRecognition = null;
    var medicalBrowserSttActive = false;
    // Always route STT through server-side proxy so HMS attaches ABDM Bridge auth securely
    var complaintsSttServerHealthUrl    = '<?= base_url('stt-proxy/health') ?>';
    var complaintsSttServerTranscribeUrl = '<?= base_url('stt-proxy') ?>';
    var speechModePreferenceKey = 'opd_speech_mode_preference';
    var speechModePreference = (localStorage.getItem(speechModePreferenceKey) || 'browser').toString();
    var draftKey = 'opd_rx_draft_' + ($('#opd_id').val() || '0');
    var templateLoadState = { target: '', section: '', rows: [] };
    var templateSaveState = { section: '', text: '', scope: 'doctor' };
    var predefinedAdviceLoaded = false;
    var rxGroupCache = [];
    var rxGroupPreviewCache = {};
    var activeRxGroupScope = 'active';
    var rxGroupFavoritesKey = 'opd_rx_group_favorites';
    var invCustomProfileKey = 'opd_inv_custom_profiles';
    var legacyInvestigationProfiles = {};
    var legacyInvestigationProfileList = [];
    var legacyInvestigationShortTests = [];
    var investigationBatchActive = false;
    var investigationListLoading = false;
    var investigationListPending = false;
    var activeMedicineScope = 'all';
    var medicineSuggestRows = [];
    var medicineSearchCache = {};
    var medicineSearchCacheTtlMs = 120000;
    var medicineSearchLocalDbKey = 'opd_medicine_search_cache_v3';
    var medicineSearchCacheMaxEntries = 250;
    var medicineSearchLocalDbReady = false;
    var autotypeSuggestCache = {};
    var autotypeSuggestCacheTtlMs = 300000;
    var autotypeSuggestCacheMaxEntries = 240;
    var autotypeSuggestCacheLocalKey = 'opd_autotype_suggest_cache_v1';
    var autotypeSuggestCacheLocalReady = false;
    var autotypeKeywordModalLoading = false;
    var autotypeKeywordSectionLabels = {
        complaints: 'Complaints',
        finding_examinations: 'Finding/Examinations',
        provisional_diagnosis: 'Provisional Diagnosis'
    };
    var medInputTimer = null;
    var crgcMedInputTimer = null;
    var medicineDoseMasterCache = { dose: [], when: [], freq: [], where: [] };
    var investigationProfiles = {
        cardiac: ['ECG', 'Lipid Profile', 'CBC'],
        viral_infection: ['CBC', 'LFT', 'KFT']
    };
    var patientId = <?= (int) ($patient_master[0]->id ?? 0) ?>;
    var doctorViewId = <?= (int) ($doctorId ?? 0) ?>;
    var jumpBookmarkPositionKey = 'opd_jump_bookmark_position_' + doctorViewId;
    autotypeSuggestCacheLocalKey = autotypeSuggestCacheLocalKey + '_' + doctorViewId;
    var consultSectionPreferenceKey = 'opd_consult_section_pref_' + doctorViewId;
    var consultSectionMeta = [
        { key: 'pain_scale', selector: '#rx_sec_pain_scale', title: 'Pain Measurement Scale' },
        { key: 'complication', selector: '#rx_sec_complication', title: 'Complication' },
        { key: 'addiction', selector: '#rx_sec_addiction', title: 'Addiction (if any)' },
        { key: 'drug_allergy', selector: '#rx_sec_drug_allergy', title: 'Drug Allergy / ADR (NABH)' },
        { key: 'vitals', selector: '#rx_sec_vitals', title: 'Vitals' },
        { key: 'complaints', selector: '#rx_sec_complaints', title: 'Complaints' },
        { key: 'examination', selector: '#rx_sec_examination', title: 'Examination' },
        { key: 'diagnosis', selector: '#rx_sec_diagnosis', title: 'Diagnosis' },
        { key: 'provisional_diagnosis', selector: '#rx_sec_provisional_diagnosis', title: 'Provisional Diagnosis' },
        { key: 'prescription', selector: '#rx_sec_prescription', title: 'Prescription' }
    ];

    function getConsultSectionDefaultPrefs() {
        var out = {};
        consultSectionMeta.forEach(function(meta) {
            // Examination is off by default — enable via Customize Sections
            // Examination hidden by default; all sections start collapsed so form loads clean
            out[meta.key] = { visible: meta.key !== 'examination', collapsed: true };
        });
        return out;
    }

    function loadConsultSectionPrefs() {
        var defaults = getConsultSectionDefaultPrefs();
        try {
            var raw = localStorage.getItem(consultSectionPreferenceKey);
            if (!raw) {
                return defaults;
            }
            var parsed = JSON.parse(raw);
            if (!parsed || typeof parsed !== 'object') {
                return defaults;
            }
            consultSectionMeta.forEach(function(meta) {
                if (!parsed[meta.key] || typeof parsed[meta.key] !== 'object') {
                    return;
                }
                defaults[meta.key].visible = parsed[meta.key].visible !== false;
                defaults[meta.key].collapsed = parsed[meta.key].collapsed === true;
            });
            return defaults;
        } catch (e) {
            return defaults;
        }
    }

    function saveConsultSectionPrefs(prefs) {
        try {
            localStorage.setItem(consultSectionPreferenceKey, JSON.stringify(prefs || {}));
        } catch (e) {
            // Ignore private mode/quota errors.
        }
    }

    function ensureFoldableSectionShell(meta) {
        var $sec = $(meta.selector);
        if (!$sec.length) {
            return;
        }
        if ($sec.data('foldableReady') === true) {
            return;
        }

        $sec.addClass('rx-foldable').attr('data-rx-key', meta.key);

        var titleText = meta.title;
        var $titleCandidate = $sec.find('h6:first, label.form-label:first');
        if ($titleCandidate.length) {
            titleText = ($titleCandidate.first().text() || meta.title).toString().trim();
            $titleCandidate.first().remove();
        }

        var $body = $('<div class="rx-fold-body"></div>');
        $body.append($sec.contents());

        var $heading = $('<div class="rx-fold-heading rx-fold-toggle"></div>');
        $heading.append($('<span class="rx-fold-title">').text(titleText || meta.title));
        $heading.append('<span class="rx-fold-chevron">&#9660;</span>');

        $sec.empty().append($heading).append($body);
        $sec.data('foldableReady', true);
    }

    function applyConsultSectionPrefs(prefs) {
        consultSectionMeta.forEach(function(meta) {
            ensureFoldableSectionShell(meta);
            var $sec = $(meta.selector);
            if (!$sec.length) {
                return;
            }

            var cfg = (prefs && prefs[meta.key]) ? prefs[meta.key] : { visible: true, collapsed: true };
            var collapsed = cfg.collapsed === true; // always respect saved value

            $sec.show();
            $sec.toggleClass('is-collapsed', collapsed);
            $sec.removeClass('is-disabled');
        });

        $('.rx-consult-visibility-item').each(function() {
            var key = ($(this).data('rx-key') || '').toString();
            if (!key || !prefs[key]) {
                return;
            }
            $(this).prop('checked', prefs[key].visible !== false);
        });
    }

    function initConsultSectionDesigner() {
        var prefs = loadConsultSectionPrefs();
        applyConsultSectionPrefs(prefs);

        $('#btn_toggle_consult_view_settings').off('click').on('click', function() {
            $('#rx_consult_visibility_panel').stop(true, true).slideToggle(120);
        });

        $('.rx-consult-visibility-item').off('change').on('change', function() {
            var key = ($(this).data('rx-key') || '').toString();
            if (!key || !prefs[key]) {
                return;
            }
            prefs[key].visible = $(this).is(':checked');
            if (!prefs[key].visible) {
                prefs[key].collapsed = true; // collapse on uncheck; doctor can reopen manually
            }
            saveConsultSectionPrefs(prefs);
            applyConsultSectionPrefs(prefs);
        });

        $(document).off('click.rxFoldToggle').on('click.rxFoldToggle', '.rx-fold-toggle', function() {
            var $sec = $(this).closest('.rx-foldable');
            var key = ($sec.data('rx-key') || '').toString();
            if (!key || !prefs[key]) {
                return;
            }
            prefs[key].collapsed = !prefs[key].collapsed;
            saveConsultSectionPrefs(prefs);
            applyConsultSectionPrefs(prefs);
        });

        $('#btn_reset_consult_view_settings').off('click').on('click', function() {
            prefs = getConsultSectionDefaultPrefs();
            saveConsultSectionPrefs(prefs);
            applyConsultSectionPrefs(prefs);
        });
    }

    function clampJumpBookmarkPosition(left, top, panelWidth, panelHeight) {
        var viewportWidth = Math.max($(window).width() || 0, 320);
        var viewportHeight = Math.max($(window).height() || 0, 320);
        var safeLeft = Math.min(Math.max(left, 6), Math.max(6, viewportWidth - panelWidth - 6));
        var safeTop = Math.min(Math.max(top, 6), Math.max(6, viewportHeight - panelHeight - 6));
        return { left: safeLeft, top: safeTop };
    }

    function saveJumpBookmarkPosition(pos) {
        try {
            localStorage.setItem(jumpBookmarkPositionKey, JSON.stringify(pos || {}));
        } catch (e) {
            // Ignore private mode/quota errors.
        }
    }

    function applySavedJumpBookmarkPosition($panel) {
        if (!$panel || !$panel.length) {
            return;
        }
        try {
            var raw = localStorage.getItem(jumpBookmarkPositionKey);
            if (!raw) {
                return;
            }
            var parsed = JSON.parse(raw);
            var left = Number(parsed && parsed.left);
            var top = Number(parsed && parsed.top);
            if (!isFinite(left) || !isFinite(top)) {
                return;
            }
            var panelWidth = $panel.outerWidth() || 180;
            var panelHeight = $panel.outerHeight() || 220;
            var pos = clampJumpBookmarkPosition(left, top, panelWidth, panelHeight);
            $panel.css({ left: pos.left + 'px', top: pos.top + 'px', right: 'auto', bottom: 'auto', transform: 'none' });
        } catch (e) {
            // Ignore parse failures.
        }
    }

    function initJumpBookmarkDrag() {
        var $panel = $('.rx-jump-bookmarks').first();
        if (!$panel.length) {
            return;
        }

        applySavedJumpBookmarkPosition($panel);

        var dragState = { active: false, pointerId: null, startX: 0, startY: 0, baseLeft: 0, baseTop: 0 };

        function getPointerCoords(ev) {
            if (ev && ev.originalEvent && ev.originalEvent.touches && ev.originalEvent.touches.length) {
                return { x: ev.originalEvent.touches[0].clientX, y: ev.originalEvent.touches[0].clientY };
            }
            if (ev && ev.originalEvent && ev.originalEvent.changedTouches && ev.originalEvent.changedTouches.length) {
                return { x: ev.originalEvent.changedTouches[0].clientX, y: ev.originalEvent.changedTouches[0].clientY };
            }
            return { x: ev.clientX, y: ev.clientY };
        }

        function beginDrag(ev) {
            var coords = getPointerCoords(ev);
            var panelOffset = $panel.offset() || { left: 14, top: 100 };
            dragState.active = true;
            dragState.pointerId = (ev.originalEvent && typeof ev.originalEvent.pointerId !== 'undefined') ? ev.originalEvent.pointerId : null;
            dragState.startX = coords.x;
            dragState.startY = coords.y;
            dragState.baseLeft = panelOffset.left;
            dragState.baseTop = panelOffset.top;
            $panel.addClass('is-dragging').css({ left: panelOffset.left + 'px', top: panelOffset.top + 'px', right: 'auto', bottom: 'auto', transform: 'none' });
            ev.preventDefault();
        }

        function moveDrag(ev) {
            if (!dragState.active) {
                return;
            }
            if (dragState.pointerId !== null && ev.originalEvent && typeof ev.originalEvent.pointerId !== 'undefined' && ev.originalEvent.pointerId !== dragState.pointerId) {
                return;
            }
            var coords = getPointerCoords(ev);
            var nextLeft = dragState.baseLeft + (coords.x - dragState.startX);
            var nextTop = dragState.baseTop + (coords.y - dragState.startY);
            var panelWidth = $panel.outerWidth() || 180;
            var panelHeight = $panel.outerHeight() || 220;
            var pos = clampJumpBookmarkPosition(nextLeft, nextTop, panelWidth, panelHeight);
            $panel.css({ left: pos.left + 'px', top: pos.top + 'px', right: 'auto', bottom: 'auto', transform: 'none' });
            ev.preventDefault();
        }

        function endDrag() {
            if (!dragState.active) {
                return;
            }
            dragState.active = false;
            dragState.pointerId = null;
            $panel.removeClass('is-dragging');
            var panelOffset = $panel.offset() || { left: 14, top: 100 };
            saveJumpBookmarkPosition({ left: panelOffset.left, top: panelOffset.top });
        }

        $panel.off('pointerdown.rxJumpDrag touchstart.rxJumpDrag mousedown.rxJumpDrag', '.rx-jump-drag-handle');
        $panel.on('pointerdown.rxJumpDrag touchstart.rxJumpDrag mousedown.rxJumpDrag', '.rx-jump-drag-handle', beginDrag);

        $(document).off('pointermove.rxJumpDrag touchmove.rxJumpDrag mousemove.rxJumpDrag');
        $(document).on('pointermove.rxJumpDrag touchmove.rxJumpDrag mousemove.rxJumpDrag', moveDrag);

        $(document).off('pointerup.rxJumpDrag pointercancel.rxJumpDrag touchend.rxJumpDrag touchcancel.rxJumpDrag mouseup.rxJumpDrag');
        $(document).on('pointerup.rxJumpDrag pointercancel.rxJumpDrag touchend.rxJumpDrag touchcancel.rxJumpDrag mouseup.rxJumpDrag', endDrag);

        $(window).off('resize.rxJumpDrag').on('resize.rxJumpDrag', function() {
            var panelOffset = $panel.offset();
            if (!panelOffset) {
                return;
            }
            var panelWidth = $panel.outerWidth() || 180;
            var panelHeight = $panel.outerHeight() || 220;
            var pos = clampJumpBookmarkPosition(panelOffset.left, panelOffset.top, panelWidth, panelHeight);
            $panel.css({ left: pos.left + 'px', top: pos.top + 'px', right: 'auto', bottom: 'auto', transform: 'none' });
            saveJumpBookmarkPosition({ left: pos.left, top: pos.top });
        });
    }

    function setAbdmStatus(msg, level) {
        var $box = $('#abdm_action_status');
        if (!$box.length) {
            return;
        }
        level = (level || 'muted').toString();
        $box.removeClass('text-muted text-success text-danger text-warning');
        if (level === 'success') {
            $box.addClass('text-success');
        } else if (level === 'danger') {
            $box.addClass('text-danger');
        } else if (level === 'warning') {
            $box.addClass('text-warning');
        } else {
            $box.addClass('text-muted');
        }
        $box.text(msg || 'Ready');
    }

    function abdmCurrentAbha() {
        return ($('#abha_address').val() || '').toString().trim();
    }

    function alignPanelOrderToExample() {
        var $medicine = $('#panel_medicine');
        var $advice = $('#panel_advice');
        var $investigation = $('#panel_investigation');

        if ($medicine.length && $investigation.length) {
            $medicine.insertBefore($investigation);
        }
        if ($investigation.length && $advice.length) {
            $advice.insertAfter($investigation);
        }
    }

    alignPanelOrderToExample();

    function apiGet(url, cb) {
        $.get(url, function(data) {
            cb(data || {});
        }, 'json').fail(function(xhr) {
            console.warn('apiGet failed [' + xhr.status + ']:', url);
            cb({});
        });
    }

    var investigationSearchUrl = '<?= base_url('Opd_prescription/investigation_search') ?>';
    var investigationSearchLatest = {};

    function requestInvestigationSearchLatest(key, queryData, onSuccess, onFailure) {
        var reqKey = (key || 'default').toString();
        var state = investigationSearchLatest[reqKey] || { seq: 0, xhr: null };
        state.seq += 1;
        var seq = state.seq;

        if (state.xhr && state.xhr.readyState !== 4) {
            state.xhr.abort();
        }

        state.xhr = $.ajax({
            url: investigationSearchUrl,
            dataType: 'json',
            data: queryData || {}
        }).done(function(data) {
            var latest = investigationSearchLatest[reqKey];
            if (!latest || latest.seq !== seq) {
                return;
            }
            if (typeof onSuccess === 'function') {
                onSuccess(data || { rows: [] });
            }
        }).fail(function(xhr, textStatus, errorThrown) {
            var latest = investigationSearchLatest[reqKey];
            if (!latest || latest.seq !== seq) {
                return;
            }
            if (textStatus === 'abort') {
                return;
            }
            if (typeof onFailure === 'function') {
                onFailure(xhr, textStatus, errorThrown);
            }
        });

        investigationSearchLatest[reqKey] = state;
        return state.xhr;
    }

    function apiPost(url, payload, cb) {
        var csrf = getCsrfPair();
        payload = payload || {};
        payload[csrf.name] = csrf.value;
        $.post(url, payload, function(data) {
            updateCsrf(data);
            cb(data || {});
        }, 'json');
    }

    function getMedicineSearchCacheKey(query, scope) {
        return (scope || 'all') + '|' + (query || '').trim().toUpperCase();
    }

    function pruneMedicineSearchCacheStore(nowMs) {
        var now = nowMs || Date.now();
        var keys = Object.keys(medicineSearchCache || {});
        if (!keys.length) {
            medicineSearchCache = {};
            return;
        }

        var rows = [];
        keys.forEach(function(k) {
            var item = medicineSearchCache[k] || {};
            var ts = Number(item.ts || 0);
            if (!ts || (now - ts) > medicineSearchCacheTtlMs) {
                return;
            }
            rows.push({ key: k, ts: ts, rows: Array.isArray(item.rows) ? item.rows : [] });
        });

        rows.sort(function(a, b) { return b.ts - a.ts; });
        if (rows.length > medicineSearchCacheMaxEntries) {
            rows = rows.slice(0, medicineSearchCacheMaxEntries);
        }

        var next = {};
        rows.forEach(function(item) {
            next[item.key] = { ts: item.ts, rows: item.rows };
        });
        medicineSearchCache = next;
    }

    function persistMedicineSearchCacheToLocalDb() {
        try {
            pruneMedicineSearchCacheStore(Date.now());
            localStorage.setItem(medicineSearchLocalDbKey, JSON.stringify({
                saved_at: Date.now(),
                entries: medicineSearchCache
            }));
        } catch (e) {
            // Ignore storage quota/private-mode failures; memory cache still works.
        }
    }

    function ensureMedicineSearchLocalDbLoaded() {
        if (medicineSearchLocalDbReady) {
            return;
        }
        medicineSearchLocalDbReady = true;
        try {
            var raw = localStorage.getItem(medicineSearchLocalDbKey);
            if (!raw) {
                return;
            }
            var parsed = JSON.parse(raw);
            var entries = parsed && parsed.entries ? parsed.entries : {};
            if (entries && typeof entries === 'object') {
                medicineSearchCache = entries;
                pruneMedicineSearchCacheStore(Date.now());
            }
        } catch (e) {
            medicineSearchCache = {};
        }
    }

    function fetchMedicineSuggestions(query, scope, done) {
        var q = (query || '').trim();
        if (q.length < 1) {
            done([]);
            return;
        }

        ensureMedicineSearchLocalDbLoaded();

        var useScope = (scope || 'all').toString();
        var cacheKey = getMedicineSearchCacheKey(q, useScope);
        var now = Date.now();
        var hit = medicineSearchCache[cacheKey];
        if (hit && (now - (hit.ts || 0) < medicineSearchCacheTtlMs)) {
            done(hit.rows || []);
            return;
        }

        apiGet('<?= base_url('Opd_prescription/medicine_search') ?>?q=' + encodeURIComponent(q) + '&scope=' + encodeURIComponent(useScope) + '&limit=30', function(data) {
            var rows = (data && data.rows) ? data.rows : [];
            medicineSearchCache[cacheKey] = { ts: Date.now(), rows: rows };
            persistMedicineSearchCacheToLocalDb();
            done(rows);
        });
    }

    function renderMedicineMasterSelectOptions($select, rows, placeholder) {
        var html = '<option value="">' + $('<div>').text(placeholder || 'Select').html() + '</option>';
        (rows || []).forEach(function(row) {
            var id = (row && row.id !== undefined) ? String(row.id) : '';
            var label = (row && row.label !== undefined) ? String(row.label) : '';
            var secLabel = (row && row.secondary_label !== undefined) ? String(row.secondary_label) : '';
            var localLabel = (row && row.local_label !== undefined) ? String(row.local_label) : '';
            if (!label) {
                return;
            }
            var val = label;
            var displayText = label;
            if (secLabel && secLabel.toLowerCase() !== label.toLowerCase()) {
                displayText = label + ' - ' + secLabel;
            }
            html += '<option value="' + $('<div>').text(val).html() + '"' + (localLabel ? ' data-local-label="' + $('<div>').text(localLabel).html() + '"' : '') + '>' + $('<div>').text(displayText).html() + '</option>';
        });
        $select.html(html);
    }

    function ensureMedicineMasterOption($select, value) {
        if (!$select.length) {
            return;
        }
        if (!$select.is('select')) {
            $select.val((value || '').toString().trim());
            return;
        }
        value = (value || '').toString().trim();
        if (!value || value === '0') {
            return;
        }

        if ($select.find('option[value="' + value.replace(/"/g, '&quot;') + '"]').length) {
            return;
        }

        $select.append('<option value="' + $('<div>').text(value).html() + '">' + $('<div>').text(value + ' (Current)').html() + '</option>');
    }

    function setMedicineSelectByLabel(selectId, labelText) {
        var $sel = $('#' + selectId);
        if (!$sel.length) {
            return;
        }

        var probe = (labelText || '').toString().trim().toLowerCase();
        if (!probe) {
            $sel.val('').trigger('change');
            return;
        }

        var matchedVal = '';
        $sel.find('option').each(function() {
            var optVal = ($(this).val() || '').toString().trim().toLowerCase();
            var txt = ($(this).text() || '').toString().trim().toLowerCase();
            if (optVal === probe) {
                matchedVal = ($(this).val() || '').toString();
                return false;
            }
            if (!txt) {
                return;
            }
            if (txt === probe || txt.indexOf(probe) !== -1) {
                matchedVal = ($(this).val() || '').toString();
                return false;
            }
        });

        if (!matchedVal) {
            ensureMedicineMasterOption($sel, labelText);
            matchedVal = labelText;
        }

        $sel.val(matchedVal).trigger('change');
    }

    function loadMedicineDoseMasters(done) {
        apiGet('<?= base_url('Opd_prescription/rx_group_dose_masters') ?>', function(data) {
            medicineDoseMasterCache = {
                dose: (data && data.dose) ? data.dose : [],
                when: (data && data.when) ? data.when : [],
                freq: (data && data.freq) ? data.freq : [],
                where: (data && data.where) ? data.where : []
            };

            renderMedicineMasterSelectOptions($('#med_dosage_master'), medicineDoseMasterCache.dose, 'Dose');
            renderMedicineMasterSelectOptions($('#med_when'), medicineDoseMasterCache.when, 'When');
            renderMedicineMasterSelectOptions($('#med_freq_master'), medicineDoseMasterCache.freq, 'Freq');
            renderMedicineMasterSelectOptions($('#med_where'), medicineDoseMasterCache.where, 'Route');

            if (typeof done === 'function') {
                done();
            }
        });
    }

    function splitCommaTerms(val) {
        return (val || '').toString().split(/,\s*/);
    }

    function getTextareaCaretCoordinates(el, caretPos) {
        var doc = document;
        var div = doc.createElement('div');
        var style = window.getComputedStyle(el);
        var propList = [
            'boxSizing', 'width', 'height', 'overflowX', 'overflowY',
            'borderTopWidth', 'borderRightWidth', 'borderBottomWidth', 'borderLeftWidth',
            'paddingTop', 'paddingRight', 'paddingBottom', 'paddingLeft',
            'fontStyle', 'fontVariant', 'fontWeight', 'fontStretch', 'fontSize',
            'fontSizeAdjust', 'lineHeight', 'fontFamily', 'textAlign', 'textTransform',
            'textIndent', 'textDecoration', 'letterSpacing', 'wordSpacing'
        ];

        div.style.position = 'absolute';
        div.style.visibility = 'hidden';
        div.style.whiteSpace = 'pre-wrap';
        div.style.wordWrap = 'break-word';
        div.style.left = '-9999px';
        propList.forEach(function(prop) {
            div.style[prop] = style[prop];
        });

        div.textContent = el.value.substring(0, caretPos);
        var span = doc.createElement('span');
        span.textContent = el.value.substring(caretPos) || '.';
        div.appendChild(span);
        doc.body.appendChild(div);

        var top = span.offsetTop - el.scrollTop;
        var left = span.offsetLeft - el.scrollLeft;
        doc.body.removeChild(div);

        return { top: top, left: left };
    }

    function positionAutocompleteNearCaret($field) {
        var ac = $field.autocomplete('instance');
        if (!ac || !ac.menu || !ac.menu.element || !$field.length) {
            return;
        }

        var el = $field.get(0);
        if (!el || el.tagName !== 'TEXTAREA') {
            return;
        }

        var offset = $field.offset();
        if (!offset) {
            return;
        }

        var caretPos = Number(el.selectionStart || 0);
        var caret = getTextareaCaretCoordinates(el, caretPos);
        var lineHeight = parseFloat(window.getComputedStyle(el).lineHeight || '20');
        var menuLeft = Math.max(8, offset.left + caret.left);
        var menuTop = Math.max(8, offset.top + caret.top + lineHeight + 6);

        ac.menu.element.css({
            position: 'absolute',
            left: menuLeft + 'px',
            top: menuTop + 'px',
            minWidth: Math.max(260, Math.round($field.innerWidth() * 0.65)) + 'px',
            zIndex: 2000
        });
    }

    function extractLastCommaTerm(term) {
        return splitCommaTerms(term).pop() || '';
    }

    function getAutotypeSuggestCacheKey(endpointUrl, term) {
        return (endpointUrl || '') + '|' + (term || '').toString().trim().toLowerCase();
    }

    function pruneAutotypeSuggestCache(nowMs) {
        var now = nowMs || Date.now();
        var keys = Object.keys(autotypeSuggestCache || {});
        if (!keys.length) {
            autotypeSuggestCache = {};
            return;
        }

        var rows = [];
        keys.forEach(function(k) {
            var item = autotypeSuggestCache[k] || {};
            var ts = Number(item.ts || 0);
            if (!ts || (now - ts) > autotypeSuggestCacheTtlMs) {
                return;
            }
            rows.push({ key: k, ts: ts, rows: Array.isArray(item.rows) ? item.rows : [] });
        });

        rows.sort(function(a, b) { return b.ts - a.ts; });
        if (rows.length > autotypeSuggestCacheMaxEntries) {
            rows = rows.slice(0, autotypeSuggestCacheMaxEntries);
        }

        var next = {};
        rows.forEach(function(item) {
            next[item.key] = { ts: item.ts, rows: item.rows };
        });
        autotypeSuggestCache = next;
    }

    function ensureAutotypeSuggestCacheLoaded() {
        if (autotypeSuggestCacheLocalReady) {
            return;
        }
        autotypeSuggestCacheLocalReady = true;
        try {
            var raw = localStorage.getItem(autotypeSuggestCacheLocalKey);
            if (!raw) {
                return;
            }
            var parsed = JSON.parse(raw);
            var entries = parsed && parsed.entries ? parsed.entries : {};
            if (entries && typeof entries === 'object') {
                autotypeSuggestCache = entries;
                pruneAutotypeSuggestCache(Date.now());
            }
        } catch (e) {
            autotypeSuggestCache = {};
        }
    }

    function persistAutotypeSuggestCache() {
        try {
            pruneAutotypeSuggestCache(Date.now());
            localStorage.setItem(autotypeSuggestCacheLocalKey, JSON.stringify({
                saved_at: Date.now(),
                entries: autotypeSuggestCache
            }));
        } catch (e) {
            // Ignore localStorage write failures.
        }
    }

    function getLastKeywordFromField(targetId) {
        var text = ($('#' + targetId).val() || '').toString();
        var token = extractLastCommaTerm(text).toString().trim();
        if (!token) {
            var parts = text.split(/[;,\n\r]+/);
            token = (parts.pop() || '').toString().trim();
        }
        token = token.replace(/^[-*\s]+/, '').trim();
        return token;
    }

    function isLikelyUsableKeyword(keyword) {
        var text = (keyword || '').toString().trim();
        if (!text || text.length < 2) {
            return false;
        }

        // Require at least one letter/number; blocks comma-only/symbol-only inputs.
        return /[A-Za-z0-9\u00C0-\uFFFF]/.test(text);
    }

    function saveAutotypeKeyword(section, keyword, done, scopeOverride) {
        var scope = (scopeOverride || '').toString().trim().toLowerCase();
        if (scope !== 'doctor' && scope !== 'master') {
            scope = 'doctor';
            var useMaster = window.confirm('Save keyword to Master list for all doctors?\nChoose Cancel to save only for current doctor.');
            if (useMaster) {
                scope = 'master';
            }
        }

        apiPost('<?= base_url('Opd_prescription/autotype_keyword_save') ?>', {
            section: section,
            keyword: keyword,
            scope: scope
        }, function(data) {
            if (data && Number(data.update || 0) === 1) {
                autotypeSuggestCache = {};
                persistAutotypeSuggestCache();
            }
            if (typeof done === 'function') {
                done(data || {});
            }
        });
    }

    function autotypeKeywordApiList(params, done) {
        $.getJSON('<?= base_url('Opd_prescription/autotype_keyword_list') ?>', params || {}, function(data) {
            if (typeof done === 'function') {
                done(data || {});
            }
        }).fail(function() {
            if (typeof done === 'function') {
                done({ rows: [], error_text: 'Unable to fetch keyword list.' });
            }
        });
    }

    function autotypeKeywordApiUpdate(id, keyword, done) {
        apiPost('<?= base_url('Opd_prescription/autotype_keyword_update') ?>', {
            id: id,
            keyword: keyword
        }, function(data) {
            if (typeof done === 'function') {
                done(data || {});
            }
        });
    }

    function autotypeKeywordApiRemove(id, done) {
        apiPost('<?= base_url('Opd_prescription/autotype_keyword_remove') ?>', {
            id: id
        }, function(data) {
            if (typeof done === 'function') {
                done(data || {});
            }
        });
    }

    function renderAutotypeKeywordManagerRows(rows) {
        var $tbody = $('#autotype_keyword_manager_rows');
        $tbody.empty();

        var list = Array.isArray(rows) ? rows : [];
        if (!list.length) {
            $tbody.append('<tr><td colspan="4" class="text-muted px-2 py-2">No keyword found.</td></tr>');
            return;
        }

        list.forEach(function(row) {
            var id = Number(row.id || 0);
            var keyword = (row.keyword || '').toString();
            var section = (row.section_key || '').toString();
            var scopeLabel = (row.scope_label || row.scope || '').toString();
            var canEdit = Number(row.can_edit || 0) === 1;
            var canDelete = Number(row.can_delete || 0) === 1;

            var $tr = $('<tr></tr>');
            $('<td></td>').text(autotypeKeywordSectionLabels[section] || section || '-').appendTo($tr);
            $('<td></td>').text(keyword).appendTo($tr);
            $('<td></td>').text(scopeLabel).appendTo($tr);

            var $action = $('<td></td>');
            var $editBtn = $('<button type="button" class="btn btn-outline-primary btn-sm me-1">Edit</button>');
            var $delBtn = $('<button type="button" class="btn btn-outline-danger btn-sm">Delete</button>');
            $editBtn.attr('data-id', id).attr('data-keyword', keyword).addClass('btn-autotype-keyword-edit');
            $delBtn.attr('data-id', id).attr('data-keyword', keyword).addClass('btn-autotype-keyword-delete');

            if (!canEdit) {
                $editBtn.prop('disabled', true);
            }
            if (!canDelete) {
                $delBtn.prop('disabled', true);
            }

            $action.append($editBtn).append($delBtn).appendTo($tr);
            $tbody.append($tr);
        });
    }

    function getAutotypeKeywordFilters() {
        return {
            section: ($('#autotype_keyword_filter_section').val() || '').toString(),
            scope: ($('#autotype_keyword_filter_scope').val() || 'all').toString(),
            q: ($('#autotype_keyword_filter_search').val() || '').toString().trim()
        };
    }

    function submitModalAutotypeKeyword() {
        var section = ($('#autotype_keyword_add_section').val() || '').toString();
        var scope = ($('#autotype_keyword_add_scope').val() || 'doctor').toString().toLowerCase();
        var keyword = ($('#autotype_keyword_add_text').val() || '').toString().trim();

        if (!section) {
            $('.jsError').removeClass('text-success text-muted').addClass('text-danger').text('Please select section for keyword.');
            return;
        }
        if (!isLikelyUsableKeyword(keyword)) {
            $('.jsError').removeClass('text-success text-muted').addClass('text-danger').text('Please type a meaningful keyword (not only commas/symbols).');
            return;
        }

        saveAutotypeKeyword(section, keyword, function(data) {
            if (Number(data.update || 0) === 1) {
                clearAutotypeSuggestionCaches();
                $('#autotype_keyword_add_text').val('');
                var savedKeyword = ((data && data.keyword) ? data.keyword : keyword).toString();
                $('.jsError').removeClass('text-danger text-muted').addClass('text-success').text((data.error_text || 'Keyword saved') + ': ' + savedKeyword);
                loadAutotypeKeywordManagerRows();
            } else {
                $('.jsError').removeClass('text-success text-muted').addClass('text-danger').text(data.error_text || 'Unable to save keyword.');
            }
        }, scope);
    }

    function loadAutotypeKeywordManagerRows() {
        if (autotypeKeywordModalLoading) {
            return;
        }

        autotypeKeywordModalLoading = true;
        $('#autotype_keyword_manager_note').text('Loading keywords...');
        autotypeKeywordApiList(getAutotypeKeywordFilters(), function(data) {
            autotypeKeywordModalLoading = false;
            var rows = (data && data.rows) ? data.rows : [];
            renderAutotypeKeywordManagerRows(rows);
            $('#autotype_keyword_manager_note').text('Showing ' + rows.length + ' keyword(s).');
            if (data && data.error_text) {
                $('.jsError').removeClass('text-success text-muted').addClass('text-danger').text(data.error_text);
            }
        });
    }

    function clearAutotypeSuggestionCaches() {
        autotypeSuggestCache = {};
        persistAutotypeSuggestCache();
    }

    function bindLegacyCommaAutocomplete(selector, endpointUrl, extractValue, options) {
        var $field = $(selector);
        if (!$field.length || !($.ui && $.ui.autocomplete)) {
            return;
        }
        options = options || {};

        function hasOpenAutocompleteMenu() {
            var ac = $field.autocomplete('instance');
            return !!(ac && ac.menu && ac.menu.element && ac.menu.element.is(':visible'));
        }

        function closeAutocompleteMenu() {
            try {
                if ($field.autocomplete('instance')) {
                    $field.autocomplete('close');
                }
            } catch (e) {
                // Ignore if widget is not fully initialized/destroyed.
            }
        }

        $field
            .on('keydown', function(event) {
                var ac = $(this).autocomplete('instance');
                if (!ac || !ac.menu) {
                    return;
                }

                if (
                    (event.keyCode === $.ui.keyCode.TAB || event.keyCode === $.ui.keyCode.ENTER)
                    && ac.menu.active
                ) {
                    event.preventDefault();
                    ac.menu.select(event);
                }
            })
            .autocomplete({
                minLength: 1,
                source: function(request, response) {
                    var term = extractLastCommaTerm(request.term || '').trim();
                    if (term.length < 1) {
                        closeAutocompleteMenu();
                        response([]);
                        return;
                    }

                    ensureAutotypeSuggestCacheLoaded();
                    var cacheKey = getAutotypeSuggestCacheKey(endpointUrl, term);
                    var hit = autotypeSuggestCache[cacheKey];
                    var now = Date.now();
                    if (hit && (now - Number(hit.ts || 0) < autotypeSuggestCacheTtlMs)) {
                        response(hit.rows || []);
                        return;
                    }

                    $.getJSON(endpointUrl, { q: term }, function(data) {
                        var rows = (data && data.rows) ? data.rows : [];
                        var out = [];
                        (rows || []).forEach(function(row) {
                            var value = '';
                            if (typeof extractValue === 'function') {
                                value = (extractValue(row) || '').toString().trim();
                            } else {
                                value = (row && (row.value || row.label || row.name || row.finding_examinations)) ? (row.value || row.label || row.name || row.finding_examinations).toString().trim() : '';
                            }
                            if (value) {
                                out.push({ label: value, value: value, raw: row || {} });
                            }
                        });
                        autotypeSuggestCache[cacheKey] = { ts: Date.now(), rows: out };
                        persistAutotypeSuggestCache();
                        response(out);
                    }).fail(function() {
                        response([]);
                    });
                },
                focus: function() {
                    return false;
                },
                open: function() {
                    positionAutocompleteNearCaret($(this));
                },
                select: function(event, ui) {
                    var terms = splitCommaTerms(this.value);
                    terms.pop();
                    terms.push((ui.item && ui.item.value) ? ui.item.value : '');
                    terms.push('');
                    this.value = terms.join(', ');
                    if (typeof options.onSelect === 'function') {
                        options.onSelect(ui && ui.item ? ui.item.raw || {} : {}, this.value || '');
                    }
                    markDirty('Suggestion inserted');
                    scheduleAutoSave();
                    refreshCounters();
                    return false;
                }
            });

        $field.on('input', function() {
            if (typeof options.onInput === 'function') {
                options.onInput(this.value || '');
            }
        });

        $field.on('keyup click focus', function() {
            var $self = $(this);
            var ac = $self.autocomplete('instance');
            if (ac && ac.menu && ac.menu.element && ac.menu.element.is(':visible')) {
                positionAutocompleteNearCaret($self);
            }
        });

        $field.on('blur', function() {
            // Delay close so clicking a suggestion does not get cancelled by textarea blur.
            setTimeout(function() {
                if (!hasOpenAutocompleteMenu()) {
                    return;
                }

                var active = document.activeElement;
                if ($(active).closest('.ui-autocomplete').length || $(active).is($field)) {
                    return;
                }

                closeAutocompleteMenu();
            }, 140);
        });

        // Close stale suggestion popup when clicking outside or scrolling away.
        $(document).on('mousedown.autoclose_' + $field.attr('id'), function(event) {
            if (!$(event.target).closest($field).length && !$(event.target).closest('.ui-autocomplete').length) {
                closeAutocompleteMenu();
            }
        });
        $(window).on('scroll.autoclose_' + $field.attr('id') + ' resize.autoclose_' + $field.attr('id'), function() {
            closeAutocompleteMenu();
        });
    }

    function getCsrfPair() {
        var input = document.querySelector('input[name="<?= csrf_token() ?>"]');
        if (!input) {
            return { name: '<?= csrf_token() ?>', value: '<?= csrf_hash() ?>' };
        }
        return { name: input.getAttribute('name'), value: input.value };
    }

    function updateCsrf(data) {
        if (!data || !data.csrfName || !data.csrfHash) {
            return;
        }
        var input = document.querySelector('input[name="' + data.csrfName + '"]');
        if (input) {
            input.value = data.csrfHash;
        }
    }

    function setComplaintsMicMode(mode, note) {
        complaintsMicMode = mode;
        var $btn = $('#btn_complaints_mic');
        if (!$btn.length) {
            return;
        }

        $btn.removeClass('btn-outline-success btn-outline-primary btn-outline-secondary btn-danger');

        if (mode === 'server') {
            $btn.addClass('btn-outline-success').prop('disabled', false).text('🎙 Server Mic');
        } else if (mode === 'browser') {
            $btn.addClass('btn-outline-primary').prop('disabled', false).text('🎤 Browser Mic');
        } else {
            $btn.addClass('btn-outline-secondary').prop('disabled', true).text('⏸ Mic Off');
        }

        if (note) {
            $('.jsError').removeClass('text-danger text-success').addClass('text-muted').text(note);
        }
    }

    function getSpeechModePreference() {
        var pref = (speechModePreference || 'auto').toString().toLowerCase();
        if (pref !== 'auto' && pref !== 'browser' && pref !== 'server') {
            pref = 'auto';
        }
        return pref;
    }

    function applySpeechModePreference() {
        var pref = getSpeechModePreference();

        if ($('#speech_mode_select').length) {
            $('#speech_mode_select').val(pref);
        }

        if (pref === 'browser') {
            if (complaintsSpeechRecognition) {
                setComplaintsMicMode('browser', 'Speech mode set to Browser.');
            } else {
                setComplaintsMicMode('off', 'Browser speech is not supported for Complaints Mic.');
            }

            if (medicalSpeechRecognition) {
                setMedicalMicMode('browser', 'Speech mode set to Browser.');
            } else {
                setMedicalMicMode('off', 'Browser speech is not supported for Med Mic.');
            }
            return;
        }

        checkComplaintsSttServer().then(function(serverUp) {
            if (pref === 'server') {
                if (serverUp) {
                    setComplaintsMicMode('server', 'Speech mode set to Server.');
                    setMedicalMicMode('server', 'Speech mode set to Server.');
                } else {
                    if (complaintsSpeechRecognition) {
                        setComplaintsMicMode('browser', 'Server unavailable. Browser mode active.');
                    } else {
                        setComplaintsMicMode('off', 'Server unavailable and browser speech unsupported.');
                    }

                    if (medicalSpeechRecognition) {
                        setMedicalMicMode('browser', 'Server unavailable. Browser mode active.');
                    } else {
                        setMedicalMicMode('off', 'Server unavailable and browser speech unsupported.');
                    }
                }
                return;
            }

            // Auto mode
            if (serverUp) {
                setComplaintsMicMode('server', 'Complaints Mic ready (server mode).');
                setMedicalMicMode('server', 'Medical Mic ready (server mode).');
            } else {
                if (complaintsSpeechRecognition) {
                    setComplaintsMicMode('browser', 'Complaints Mic ready (browser mode).');
                } else {
                    setComplaintsMicMode('off', 'Complaints Mic unavailable in this browser.');
                }

                if (medicalSpeechRecognition) {
                    setMedicalMicMode('browser', 'Medical Mic ready (browser mode).');
                } else {
                    setMedicalMicMode('off', 'Medical Mic unavailable in this browser.');
                }
            }
        }).catch(function() {
            if (complaintsSpeechRecognition) {
                setComplaintsMicMode('browser', 'Complaints Mic ready (browser mode).');
            } else {
                setComplaintsMicMode('off', 'Complaints Mic unavailable in this browser.');
            }

            if (medicalSpeechRecognition) {
                setMedicalMicMode('browser', 'Medical Mic ready (browser mode).');
            } else {
                setMedicalMicMode('off', 'Medical Mic unavailable in this browser.');
            }
        });
    }

    function setComplaintsMicListening(listening) {
        var $btn = $('#btn_complaints_mic');
        if (!$btn.length) {
            return;
        }

        complaintsMicActive = listening;
        if (listening) {
            $btn.removeClass('btn-outline-success btn-outline-primary btn-outline-secondary').addClass('btn-danger').text('⏹ Stop Mic');
        } else {
            setComplaintsMicMode(complaintsMicMode);
        }
    }

    function appendTranscriptToComplaints(text) {
        var transcript = (text || '').toString().trim();
        if (!transcript) {
            return;
        }

        var current = ($('#complaints').val() || '').toString().trim();
        var nextVal = current ? (current + '\n' + transcript) : transcript;
        $('#complaints').val(nextVal);
        refreshCounters();
        markDirty('Speech text added in complaints');
        scheduleAutoSave();
    }

    function appendTranscriptToField(targetId, text) {
        var transcript = (text || '').toString().trim();
        if (!transcript || !targetId || !$('#' + targetId).length) {
            return;
        }

        var current = ($('#' + targetId).val() || '').toString().trim();
        var nextVal = current ? (current + '\n' + transcript) : transcript;
        $('#' + targetId).val(nextVal);
        refreshCounters();
        markDirty('Medical speech text added');
        scheduleAutoSave();
    }

    function getMedicalContextForField(targetId) {
        if (targetId === 'finding_examinations') {
            return 'examination findings';
        }
        if (targetId === 'diagnosis') {
            return 'diagnosis notes';
        }
        if (targetId === 'provisional_diagnosis') {
            return 'provisional diagnosis notes';
        }
        return 'clinical notes';
    }

    function setMedicalMicButtonState(activeTarget) {
        $('.btn-medical-stt').each(function() {
            var $btn = $(this);
            var target = ($btn.data('target') || '').toString();
            var fallbackLabel = medicalMicMode === 'browser' ? '🎤 Med Mic' : '🎙 Med Mic';
            if (medicalMicMode === 'off') {
                fallbackLabel = '⏸ Med Mic';
            }
            var baseText = ($btn.data('label') || fallbackLabel).toString();

            // Always keep btn-medical-stt so the click handler always fires
            $btn.removeClass('btn-danger').prop('disabled', medicalMicMode === 'off').text(baseText);

            if (activeTarget && target === activeTarget) {
                $btn.addClass('btn-danger').text('⏹ Stop Mic');
            }
        });
    }

    function setMedicalMicMode(mode, note) {
        medicalMicMode = mode;

        var label = '⏸ Med Mic';
        if (mode === 'server') {
            label = '🎙 Med Mic';
        } else if (mode === 'browser') {
            label = '🎤 Med Mic';
        }

        $('.btn-medical-stt').each(function() {
            $(this).data('label', label).attr('data-label', label);
        });

        setMedicalMicButtonState('');

        if (note) {
            $('.jsError').removeClass('text-danger text-success').addClass('text-muted').text(note);
        }
    }

    function stopMedicalSttStream() {
        if (medicalSttStream && medicalSttStream.getTracks) {
            medicalSttStream.getTracks().forEach(function(track) {
                track.stop();
            });
        }
        medicalSttStream = null;
        medicalSttRecorder = null;
        medicalSttChunks = [];
    }

    function sendMedicalAudioToServer(audioBlob, targetId) {
        var formData = new FormData();
        formData.append('audio', audioBlob, (targetId || 'clinical') + '.webm');
        formData.append('lang', 'en-IN');
        formData.append('medical_context', getMedicalContextForField(targetId));

        return fetch(complaintsSttServerTranscribeUrl, {
            method: 'POST',
            mode: 'cors',
            body: formData
        }).then(function(response) {
            if (!response.ok) {
                return response.json().catch(function() {
                    return {};
                }).then(function(payload) {
                    var err = new Error(payload.detail || ('Server response: ' + response.status));
                    err.statusCode = response.status;
                    throw err;
                });
            }
            return response.json();
        }).then(function(payload) {
            var text = String((payload && (payload.text || payload.transcript || payload.result)) || '').trim();
            if (!text) {
                throw new Error('Empty transcript from server');
            }
            return text;
        });
    }

    function startMedicalBrowserStt(targetId) {
        if (!targetId || !$('#' + targetId).length) {
            return;
        }

        if (!medicalSpeechRecognition) {
            $('.jsError').removeClass('text-success text-muted').addClass('text-danger').text('Medical browser speech recognition is not available.');
            return;
        }

        if (medicalSttActive && medicalSttRecorder) {
            $('.jsError').removeClass('text-success text-muted').addClass('text-danger').text('Server Med Mic is running. Stop it first.');
            return;
        }

        if (medicalBrowserSttActive) {
            if (medicalSttTarget === targetId) {
                medicalSpeechRecognition.stop();
                $('.jsError').removeClass('text-danger text-muted').addClass('text-success').text('Processing medical transcript...');
                return;
            }
            $('.jsError').removeClass('text-success text-muted').addClass('text-danger').text('Medical browser mic is already recording another field. Stop it first.');
            return;
        }

        medicalSttTarget = targetId;
        medicalBrowserSttActive = true;
        setMedicalMicButtonState(targetId);
        $('.jsError').removeClass('text-danger text-muted').addClass('text-success').text('Listening medical speech (browser mode)... click same Mic to stop.');

        try {
            medicalSpeechRecognition.start();
        } catch (e) {
            medicalBrowserSttActive = false;
            medicalSttTarget = '';
            setMedicalMicButtonState('');
            $('.jsError').removeClass('text-success text-muted').addClass('text-danger').text('Could not start medical browser speech recognition.');
        }
    }

    function startMedicalServerStt(targetId) {
        if (!targetId || !$('#' + targetId).length) {
            return;
        }

        if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia || typeof MediaRecorder === 'undefined') {
            if (medicalSpeechRecognition) {
                setMedicalMicMode('browser', 'Server recording is unavailable. Switched to browser mode.');
                startMedicalBrowserStt(targetId);
                return;
            }
            setMedicalMicMode('off', 'Medical speech is not available in this browser.');
            return;
        }

        if (medicalBrowserSttActive && medicalSpeechRecognition) {
            $('.jsError').removeClass('text-success text-muted').addClass('text-danger').text('Browser Med Mic is running. Stop it first.');
            return;
        }

        if (medicalSttActive && medicalSttRecorder) {
            if (medicalSttTarget === targetId) {
                medicalSttRecorder.stop();
                $('.jsError').removeClass('text-danger text-muted').addClass('text-success').text('Processing medical transcript...');
                return;
            }
            $('.jsError').removeClass('text-success text-muted').addClass('text-danger').text('Medical mic is already recording another field. Stop it first.');
            return;
        }

        navigator.mediaDevices.getUserMedia({ audio: true }).then(function(stream) {
            medicalSttTarget = targetId;
            medicalSttStream = stream;
            medicalSttRecorder = new MediaRecorder(stream);
            medicalSttChunks = [];

            medicalSttRecorder.ondataavailable = function(event) {
                if (event.data && event.data.size > 0) {
                    medicalSttChunks.push(event.data);
                }
            };

            medicalSttRecorder.onstop = function() {
                var blob = new Blob(medicalSttChunks, {
                    type: (medicalSttRecorder && medicalSttRecorder.mimeType) ? medicalSttRecorder.mimeType : 'audio/webm'
                });
                var targetForTranscript = medicalSttTarget;

                stopMedicalSttStream();
                medicalSttActive = false;
                medicalSttTarget = '';
                setMedicalMicButtonState('');

                if (!blob || !blob.size || blob.size < 1024) {
                    $('.jsError').removeClass('text-success text-muted').addClass('text-danger').text('Recording too short. Please record for at least 1-2 seconds.');
                    return;
                }

                sendMedicalAudioToServer(blob, targetForTranscript).then(function(transcript) {
                    appendTranscriptToField(targetForTranscript, transcript);
                    $('.jsError').removeClass('text-danger text-muted').addClass('text-success').text('Medical speech text added.');
                }).catch(function(error) {
                    if (error && error.statusCode && error.statusCode >= 400 && error.statusCode < 500) {
                        $('.jsError').removeClass('text-success text-muted').addClass('text-danger').text('Medical speech input error: ' + (error.message || 'Invalid request'));
                        return;
                    }
                    if (medicalSpeechRecognition) {
                        setMedicalMicMode('browser', 'Medical server unavailable. Switched to browser mode.');
                    } else {
                        $('.jsError').removeClass('text-success text-muted').addClass('text-danger').text('Medical speech server unavailable. Please try again.');
                    }
                });
            };

            medicalSttActive = true;
            setMedicalMicButtonState(targetId);
            $('.jsError').removeClass('text-danger text-muted').addClass('text-success').text('Recording medical speech... click same Mic to stop.');
            medicalSttRecorder.start();
        }).catch(function() {
            medicalSttActive = false;
            medicalSttTarget = '';
            setMedicalMicButtonState('');
            if (medicalSpeechRecognition) {
                setMedicalMicMode('browser', 'Microphone permission failed for server mode. Switched to browser mode.');
            } else {
                $('.jsError').removeClass('text-success text-muted').addClass('text-danger').text('Microphone permission denied for medical speech.');
            }
        });
    }

    function checkComplaintsSttServer() {
        if (!window.fetch || !window.AbortController) {
            return Promise.resolve(false);
        }

        var controller = new AbortController();
        var timeoutId = window.setTimeout(function() {
            controller.abort();
        }, 3500);

        return fetch(complaintsSttServerHealthUrl, {
            method: 'GET',
            mode: 'cors',
            signal: controller.signal
        }).then(function(response) {
            if (!response || !response.ok) {
                return false;
            }
            // Proxy returns {ok: bool}; direct server returns 200 with any body
            return response.json().then(function(data) {
                return data && data.ok !== false;
            }).catch(function() {
                return true; // direct server: 200 with non-JSON body is fine
            });
        }).catch(function() {
            return false;
        }).finally(function() {
            window.clearTimeout(timeoutId);
        });
    }

    function sendComplaintsAudioToServer(audioBlob) {
        var formData = new FormData();
        formData.append('audio', audioBlob, 'complaints.webm');
        formData.append('lang', 'en-IN');
        formData.append('medical_context', (selectedComplaintItems || []).map(function(i) { return i.term; }).join(', '));

        return fetch(complaintsSttServerTranscribeUrl, {
            method: 'POST',
            mode: 'cors',
            body: formData
        }).then(function(response) {
            if (!response.ok) {
                return response.json().catch(function() {
                    return {};
                }).then(function(payload) {
                    var err = new Error(payload.detail || ('Server response: ' + response.status));
                    err.statusCode = response.status;
                    throw err;
                });
            }
            return response.json();
        }).then(function(payload) {
            var text = String((payload && (payload.text || payload.transcript || payload.result)) || '').trim();
            if (!text) {
                throw new Error('Empty transcript from server');
            }
            return text;
        });
    }

    function stopComplaintsMediaStream() {
        if (complaintsMediaStream && complaintsMediaStream.getTracks) {
            complaintsMediaStream.getTracks().forEach(function(track) {
                track.stop();
            });
        }
        complaintsMediaStream = null;
        complaintsMediaRecorder = null;
        complaintsMediaChunks = [];
    }

    function startComplaintsBrowserStt() {
        if (!complaintsSpeechRecognition) {
            $('.jsError').removeClass('text-success text-muted').addClass('text-danger').text('Browser speech recognition is not available.');
            return;
        }

        if (complaintsMicActive) {
            complaintsSpeechRecognition.stop();
            return;
        }

        setComplaintsMicListening(true);
        $('.jsError').removeClass('text-danger text-muted').addClass('text-success').text('Listening complaints (browser mode)...');

        try {
            complaintsSpeechRecognition.start();
        } catch (e) {
            setComplaintsMicListening(false);
            $('.jsError').removeClass('text-success text-muted').addClass('text-danger').text('Could not start browser speech recognition.');
        }
    }

    function startComplaintsServerStt() {
        if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia || typeof MediaRecorder === 'undefined') {
            if (complaintsSpeechRecognition) {
                setComplaintsMicMode('browser', 'Server recording is unavailable. Switched to browser mode.');
                startComplaintsBrowserStt();
                return;
            }
            setComplaintsMicMode('off', 'Speech is not available in this browser.');
            return;
        }

        if (complaintsMicActive && complaintsMediaRecorder) {
            complaintsMediaRecorder.stop();
            $('.jsError').removeClass('text-danger text-muted').addClass('text-success').text('Processing server transcript...');
            return;
        }

        navigator.mediaDevices.getUserMedia({ audio: true }).then(function(stream) {
            complaintsMediaStream = stream;
            complaintsMediaRecorder = new MediaRecorder(stream);
            complaintsMediaChunks = [];

            complaintsMediaRecorder.ondataavailable = function(event) {
                if (event.data && event.data.size > 0) {
                    complaintsMediaChunks.push(event.data);
                }
            };

            complaintsMediaRecorder.onstop = function() {
                var blob = new Blob(complaintsMediaChunks, {
                    type: (complaintsMediaRecorder && complaintsMediaRecorder.mimeType) ? complaintsMediaRecorder.mimeType : 'audio/webm'
                });

                stopComplaintsMediaStream();
                setComplaintsMicListening(false);

                if (!blob || !blob.size || blob.size < 1024) {
                    $('.jsError').removeClass('text-success text-muted').addClass('text-danger').text('Recording too short. Please record for at least 1-2 seconds.');
                    return;
                }

                sendComplaintsAudioToServer(blob).then(function(transcript) {
                    appendTranscriptToComplaints(transcript);
                    $('.jsError').removeClass('text-danger text-muted').addClass('text-success').text('Complaints speech text added.');
                }).catch(function(error) {
                    if (error && error.statusCode && error.statusCode >= 400 && error.statusCode < 500) {
                        $('.jsError').removeClass('text-success text-muted').addClass('text-danger').text('Speech input error: ' + (error.message || 'Invalid request'));
                        return;
                    }
                    if (complaintsSpeechRecognition) {
                        setComplaintsMicMode('browser', 'Server STT unavailable. Switched to browser mode.');
                    } else {
                        setComplaintsMicMode('off', 'Server STT unavailable and browser speech not supported.');
                    }
                });
            };

            setComplaintsMicListening(true);
            $('.jsError').removeClass('text-danger text-muted').addClass('text-success').text('Recording complaints... click Mic again to stop.');
            complaintsMediaRecorder.start();
        }).catch(function() {
            if (complaintsSpeechRecognition) {
                setComplaintsMicMode('browser', 'Microphone permission failed for server mode. Switched to browser mode.');
            } else {
                setComplaintsMicMode('off', 'Microphone permission denied.');
            }
        });
    }

    function initComplaintsSpeech() {
        // Show checking state while server availability is probed
        var $micBtn = $('#btn_complaints_mic');
        $micBtn.prop('disabled', true).text('…');

        var SpeechRecognition = window.SpeechRecognition || window.webkitSpeechRecognition;
        if (SpeechRecognition) {
            complaintsSpeechRecognition = new SpeechRecognition();
            complaintsSpeechRecognition.lang = 'en-IN';
            complaintsSpeechRecognition.interimResults = true;
            complaintsSpeechRecognition.continuous = false;

            complaintsSpeechRecognition.onresult = function(event) {
                var interimTranscript = '';
                var finalTranscript = '';
                for (var i = event.resultIndex; i < event.results.length; i++) {
                    var t = event.results[i][0].transcript;
                    if (event.results[i].isFinal) {
                        finalTranscript += t;
                    } else {
                        interimTranscript += t;
                    }
                }

                if (interimTranscript) {
                    // Show interim as a non-destructive preview below the textarea
                    $('#complaints_interim_preview').text('🎤 ' + interimTranscript).show();
                }

                if (finalTranscript.trim()) {
                    // Final: clear preview, append once to the base text
                    $('#complaints_interim_preview').hide().text('');
                    appendTranscriptToComplaints(finalTranscript.trim());
                    complaintsBaseText = ($('#complaints').val() || '').toString().trim();
                }
            };

            complaintsSpeechRecognition.onerror = function(event) {
                setComplaintsMicListening(false);
                $('#complaints_interim_preview').hide().text('');
                $('.jsError').removeClass('text-success text-muted').addClass('text-danger').text('Browser speech error: ' + (event.error || 'unknown'));
            };

            complaintsSpeechRecognition.onend = function() {
                setComplaintsMicListening(false);
                $('#complaints_interim_preview').hide().text('');
            };
        }

        setComplaintsMicMode('off', 'Checking speech mode...');

        $('#btn_complaints_mic').on('click', function() {
            if (complaintsMicMode === 'server') {
                startComplaintsServerStt();
            } else if (complaintsMicMode === 'browser') {
                startComplaintsBrowserStt();
            }
        });
    }

    function initMedicalSpeechButtons() {
        var SpeechRecognition = window.SpeechRecognition || window.webkitSpeechRecognition;
        if (SpeechRecognition) {
            medicalSpeechRecognition = new SpeechRecognition();
            medicalSpeechRecognition.lang = 'en-IN';
            medicalSpeechRecognition.interimResults = true;
            medicalSpeechRecognition.continuous = false;

            medicalSpeechRecognition.onresult = function(event) {
                var finalTranscript = '';
                for (var i = event.resultIndex; i < event.results.length; i++) {
                    var t = event.results[i][0].transcript;
                    if (event.results[i].isFinal) {
                        finalTranscript += t;
                    }
                }

                if (finalTranscript.trim() && medicalSttTarget) {
                    appendTranscriptToField(medicalSttTarget, finalTranscript.trim());
                }
            };

            medicalSpeechRecognition.onerror = function(event) {
                medicalBrowserSttActive = false;
                medicalSttTarget = '';
                setMedicalMicButtonState('');
                $('.jsError').removeClass('text-success text-muted').addClass('text-danger').text('Medical browser speech error: ' + (event.error || 'unknown'));
            };

            medicalSpeechRecognition.onend = function() {
                medicalBrowserSttActive = false;
                medicalSttTarget = '';
                setMedicalMicButtonState('');
            };
        }

        setMedicalMicMode('off', 'Checking speech mode...');

        $(document).on('click', '.btn-medical-stt', function() {
            var targetId = ($(this).data('target') || '').toString();
            if (medicalMicMode === 'server') {
                startMedicalServerStt(targetId);
            } else if (medicalMicMode === 'browser') {
                startMedicalBrowserStt(targetId);
            }
        });
    }

    function getCustomInvestigationProfiles() {
        try {
            var parsed = JSON.parse(localStorage.getItem(invCustomProfileKey) || '[]');
            return Array.isArray(parsed) ? parsed : [];
        } catch (e) {
            return [];
        }
    }

    function saveCustomInvestigationProfiles(rows) {
        localStorage.setItem(invCustomProfileKey, JSON.stringify(rows || []));
    }

    function refreshCustomProfileSelect() {
        var $sel = $('#inv_custom_profile_select');
        if (!$sel.length) {
            return;
        }
        $sel.html('<option value="">Load profile...</option>');

        if (!legacyInvestigationProfileList.length) {
            return;
        }

        $sel.append('<optgroup label="Master Profiles"></optgroup>');
        var $group = $sel.find('optgroup[label="Master Profiles"]');
        legacyInvestigationProfileList.forEach(function(row) {
            var key = (row && row.key) ? row.key : '';
            var name = (row && row.name) ? row.name : '';
            if (!key || !name) {
                return;
            }
            $group.append('<option value="legacy:' + $('<div>').text(key).html() + '">' + $('<div>').text(name).html() + '</option>');
        });
    }

    function loadInvestigationShortcutsFromLegacy() {
        apiGet('<?= base_url('Opd_prescription/investigation_shortcuts') ?>', function(data) {
            var profiles = (data && data.profiles) ? data.profiles : [];
            var shortTests = (data && data.short_tests) ? data.short_tests : [];
            var $profileWrap = $('#inv_profile_chip_wrap');

            if ($profileWrap.length) {
                $profileWrap.find('.inv-profile-db').remove();
            }
            legacyInvestigationProfiles = {};
            legacyInvestigationProfileList = [];
            legacyInvestigationShortTests = Array.isArray(shortTests) ? shortTests : [];
            renderLegacyInvestigationShortcuts(legacyInvestigationShortTests);

            if (profiles.length) {
                profiles.forEach(function(p) {
                    var profileCode = (p.profile_code || '').toString();
                    var profileName = (p.profile_name || '').toString();
                    var tests = Array.isArray(p.tests) ? p.tests : [];
                    if (!profileCode || !profileName || !tests.length) {
                        return;
                    }
                    var key = 'db:' + profileCode;
                    legacyInvestigationProfiles[key] = tests;
                    legacyInvestigationProfileList.push({ key: key, name: profileName });
                });
                refreshCustomProfileSelect();
            }

            if ($profileWrap.length && profiles.length) {
                var maxProfiles = Math.min(10, profiles.length);
                var $anchor = $('#btn_create_inv_profile');
                for (var i = 0; i < maxProfiles; i++) {
                    var p = profiles[i] || {};
                    var profileCode = (p.profile_code || '').toString();
                    var profileName = (p.profile_name || '').toString();
                    var tests = Array.isArray(p.tests) ? p.tests : [];
                    if (!profileCode || !profileName || !tests.length) {
                        continue;
                    }
                    var key = 'db:' + profileCode;

                    var $btn = $('<button type="button" class="btn btn-outline-primary btn-sm inv-profile-chip inv-profile-db"></button>')
                        .attr('data-profile', key)
                        .text(profileName);

                    if ($anchor.length) {
                        $btn.insertBefore($anchor);
                    } else {
                        $profileWrap.append($btn);
                    }
                }
            }

        });
    }

    function renderLegacyInvestigationShortcuts(rows) {
        var $wrap = $('#legacy_inv_shortcuts_grouped');
        if (!$wrap.length) {
            return;
        }

        $wrap.empty();
        rows = Array.isArray(rows) ? rows : [];
        if (!rows.length) {
            $wrap.append('<div class="text-muted small">No legacy investigations found.</div>');
            return;
        }

        // Bootstrap 5 equivalents of CI3 Bootstrap 3 colors (btn-default removed in BS5 → btn-secondary)
        var btnColor = ['btn-secondary', 'btn-primary', 'btn-success', 'btn-info', 'btn-danger', 'btn-warning'];
        var shortName = '';
        var counter = 1;
        var btnStyle = 'btn-secondary';
        var hasAny = false;

        rows.forEach(function(row) {
            var rowShortName = (row.short_name || '').toString().trim();
            var testName = (row.name || '').toString().trim();
            var testCode = (row.code || '').toString().trim();

            // Skip if missing name or short_name
            if (!testName || !rowShortName) {
                return;
            }
            hasAny = true;

            // CI3 LOGIC: if (row->short_name <> short_name) { echo '<br />'; pick new color; counter++ }
            if (rowShortName !== shortName) {
                $wrap.append('<br />');
                btnStyle = btnColor[counter % btnColor.length];
                counter++;
            }

            // btn-xs removed in Bootstrap 5 → use btn-sm
            var $btn = $('<button type="button" class="btn btn-sm legacy-inv-chip inv-quick-chip" style="margin: 2px;"></button>')
                .addClass(btnStyle)
                .attr('data-test', testName)
                .attr('data-code', testCode)
                .text(testName);
            $wrap.append($btn);

            // Update short_name for next iteration
            shortName = rowShortName;
        });

        if (!hasAny) {
            $wrap.append('<div class="text-muted small">No legacy investigations found.</div>');
        }
    }

    function initCustomInvestigationModal() {
        var $modal = $('#customInvestigationModal');
        var $sel = $('#custom_investigation_select2');
        if (!$modal.length || !$sel.length || !($.fn && $.fn.select2)) {
            return;
        }

        if ($sel.data('select2')) {
            return;
        }

        $sel.select2({
            width: '100%',
            dropdownParent: $modal,
            multiple: true,
            placeholder: 'Search investigations...',
            ajax: {
                delay: 250,
                transport: function(params, success, failure) {
                    var term = (params.data && params.data.term) ? params.data.term : '';
                    requestInvestigationSearchLatest('custom_investigation_select2', { q: term }, success, failure);
                },
                processResults: function(data) {
                    var rows = (data && data.rows) ? data.rows : [];
                    return {
                        results: rows.map(function(row) {
                            var name = (row.name || '').toString();
                            var code = (row.code || '').toString();
                            return {
                                id: name + (code ? ' [' + code + ']' : ''),
                                text: name + (code ? ' [' + code + ']' : ''),
                                name: name,
                                code: code
                            };
                        })
                    };
                }
            }
        });

        $modal.on('hidden.bs.modal', function() {
            $sel.val(null).trigger('change');
        });
    }

    function initInvestigationPicker() {
        var $select = $('#investigation_name_select2');
        var $fallback = $('#investigation_name');

        if (!$select.length) {
            return;
        }

        if ($.fn && $.fn.select2) {
            $select.select2({
                width: '100%',
                placeholder: 'Search investigation...',
                allowClear: true,
                ajax: {
                    delay: 250,
                    transport: function(params, success, failure) {
                        var term = (params.data && params.data.term) ? params.data.term : '';
                        requestInvestigationSearchLatest('investigation_name_select2', { q: term }, success, failure);
                    },
                    processResults: function(data) {
                        var rows = (data && data.rows) ? data.rows : [];
                        return {
                            results: rows.map(function(row) {
                                var name = (row.name || '').toString();
                                var code = (row.code || '').toString();
                                return {
                                    id: name + (code ? ' [' + code + ']' : ''),
                                    text: name + (code ? ' [' + code + ']' : ''),
                                    name: name,
                                    code: code
                                };
                            })
                        };
                    }
                }
            });
            $fallback.addClass('d-none');
            return;
        }

        $fallback.removeClass('d-none');
    }
        var invFavOnly = false;
        var invSpecId  = 0;

        function loadInvSpecDropdown() {
            $.get('<?= base_url('Opd_prescription/opd_invest_master_specs') ?>', function(data) {
                var specs = (data && data.specs) ? data.specs : [];
                var $sel = $('#inv_spec_filter');
                $sel.find('option:not(:first)').remove();
                specs.forEach(function(sp) {
                    $sel.append($('<option>').val(sp.id).text(sp.SpecName));
                });
            }, 'json');
        }

        function updateInvFilterHint() {
            var active = invFavOnly || invSpecId > 0;
            $('#inv_filter_hint').toggle(active);
            $('#btn_inv_fav_toggle').toggleClass('btn-warning', invFavOnly).toggleClass('btn-outline-warning', !invFavOnly);
        }
        var invFavOnly = false;
        var invSpecId  = 0;

        function loadInvSpecDropdown() {
            $.get('<?= base_url('Opd_prescription/opd_invest_master_specs') ?>', function(data) {
                var specs = (data && data.specs) ? data.specs : [];
                var $sel = $('#inv_spec_filter');
                $sel.find('option:not(:first)').remove();
                specs.forEach(function(sp) {
                    $sel.append($('<option>').val(sp.id).text(sp.SpecName));
                });
            }, 'json');
        }

        function updateInvFilterHint() {
            var active = invFavOnly || invSpecId > 0;
            $('#inv_filter_hint').toggle(active);
            $('#btn_inv_fav_toggle')
                .toggleClass('btn-warning', invFavOnly)
                .toggleClass('btn-outline-warning', !invFavOnly)
                .find('i').toggleClass('bi-star-fill', invFavOnly).toggleClass('bi-star', !invFavOnly);
        }

        function initInvestigationPicker() {
            var $select = $('#investigation_name_select2');
            var $fallback = $('#investigation_name');

            if (!$select.length) {
                return;
            }

            if ($.fn && $.fn.select2) {
                $select.select2({
                    width: '100%',
                    placeholder: 'Search investigation...',
                    allowClear: true,
                    ajax: {
                        delay: 250,
                        transport: function(params, success, failure) {
                            var term = (params.data && params.data.term) ? params.data.term : '';
                            requestInvestigationSearchLatest(
                                'investigation_name_select2',
                                { q: term, fav_only: invFavOnly ? 1 : 0, spec_id: invSpecId },
                                success,
                                failure
                            );
                        },
                        processResults: function(data) {
                            var rows = (data && data.rows) ? data.rows : [];
                            return {
                                results: rows.map(function(row) {
                                    var name = (row.name || '').toString();
                                    var code = (row.code || '').toString();
                                    var isFav = parseInt(row.is_favourite || 0) === 1;
                                    var label = (isFav ? '★ ' : '') + name + (code ? ' [' + code + ']' : '');
                                    return {
                                        id: name + (code ? ' [' + code + ']' : ''),
                                        text: label,
                                        name: name,
                                        code: code
                                    };
                                })
                            };
                        }
                    }
                });
                $fallback.addClass('d-none');
                return;
            }

            $fallback.removeClass('d-none');
        }

    function setStatus(type, message) {
        var $badge = $('#rx_status_badge');
        var $text = $('#rx_status_text');
        var statusMessage = (message || '').toString();
        $badge.removeClass('bg-secondary bg-warning bg-success bg-danger');

        if (type === 'saved') {
            $badge.addClass('bg-success').text('Saved');
        } else if (type === 'dirty') {
            $badge.addClass('bg-warning').text('Unsaved');
        } else if (type === 'saving') {
            $badge.addClass('bg-secondary').text('Saving...');
        } else if (type === 'error') {
            $badge.addClass('bg-danger').text('Error');
        } else {
            $badge.addClass('bg-secondary').text('Not Saved');
        }

        $text.text(statusMessage).attr('title', statusMessage);
    }

    function updateScanBanner() {
        var $banner = $('#rx_scan_banner');
        var finding = ($('#finding_examinations').val() || '');
        var investigation = ($('#investigation').val() || '');
        var scanRegex = /\[SCAN-([A-Z]+)\s([^\]]+)\]/g;
        var latest = null;

        function collectMatches(text, sourceField) {
            if (!text) {
                return;
            }
            var match;
            while ((match = scanRegex.exec(text)) !== null) {
                latest = {
                    type: match[1] || 'SCAN',
                    stamp: match[2] || '',
                    field: sourceField
                };
            }
        }

        collectMatches(finding, 'finding_examinations');
        collectMatches(investigation, 'investigation');

        $('#finding_examinations, #investigation').removeClass('rx-scan-highlight');
        if (!latest) {
            $banner.hide().html('');
            return;
        }

        var fieldLabel = latest.field === 'investigation' ? 'Investigation' : 'Finding';
        var stamp = latest.stamp ? (' at ' + latest.stamp) : '';
        var html = ''
            + '<div class="d-flex justify-content-between align-items-center gap-2">'
            + '<span>New scan text received: ' + $('<div>').text(latest.type + stamp + ' -> ' + fieldLabel).html() + '</span>'
            + '<button type="button" class="btn btn-sm btn-outline-primary" id="btn_jump_scan_field" data-target="' + latest.field + '">Jump to section</button>'
            + '</div>';
        $banner.html(html).show();
        $('#' + latest.field).addClass('rx-scan-highlight');
    }

    $(document).on('click', '#btn_jump_scan_field', function() {
        var target = $(this).data('target');
        if (!target || !$('#' + target).length) {
            return;
        }

        var $field = $('#' + target);
        $('html, body').animate({
            scrollTop: Math.max(0, $field.offset().top - 120)
        }, 250, function() {
            $field.trigger('focus');
        });
    });

    function normalizeNumericInputValue(raw) {
        var text = (raw || '').toString().trim();
        if (!text) {
            return '';
        }

        text = text.replace(/,/g, '.');
        var match = text.match(/-?\d+(?:\.\d+)?/);
        if (!match) {
            return '';
        }

        return match[0];
    }

    function normalizeVitalsInputs(updateDom) {
        var fields = ['bp', 'diastolic', 'pulse', 'temp', 'spo2', 'rr_min', 'height', 'weight'];
        var out = {};

        fields.forEach(function(fieldId) {
            var $field = $('#' + fieldId);
            if (!$field.length) {
                out[fieldId] = '';
                return;
            }

            var normalized = normalizeNumericInputValue($field.val());
            out[fieldId] = normalized;
            if (updateDom) {
                $field.val(normalized);
            }
        });

        return out;
    }

    function getPayload() {
        if (typeof syncComplaintSnomedJson === 'function') {
            syncComplaintSnomedJson();
        }
        var normalizedVitals = normalizeVitalsInputs(true);
        var morbidities = [];
        var morbiditiesText = [];
        $('input[name="morbidities"]:checked').each(function() {
            morbidities.push($(this).val());
            var text = ($(this).data('name') || '').toString().trim();
            if (text) {
                morbiditiesText.push(text);
            }
        });

        return {
            opd_id: $('#opd_id').val(),
            opd_session_id: $('#opd_session_id').val(),
            abha_address: $('#abha_address').val(),
            complaints: $('#complaints').val(),
            complaint_onset: $('#complaint_onset').length ? $('#complaint_onset').val() : '',
            complaint_duration_days: $('#complaint_duration_days').length ? $('#complaint_duration_days').val() : '',
            complaint_severity: $('#complaint_severity').length ? $('#complaint_severity').val() : '',
            complaint_snomed_json: $('#complaint_snomed_json').val() || '[]',
            finding_examinations: $('#finding_examinations').val(),
            diagnosis: $('#diagnosis').val(),
            diagnosis_snomed_id: $('#diagnosis_snomed_id').val(),
            diagnosis_snomed_term: $('#diagnosis_snomed_term').val(),
            diagnosis_snomed_source: $('#diagnosis_snomed_source').val(),
            provisional_diagnosis: $('#provisional_diagnosis').val(),
            provisional_diagnosis_snomed_id: $('#provisional_diagnosis_snomed_id').val(),
            provisional_diagnosis_snomed_term: $('#provisional_diagnosis_snomed_term').val(),
            provisional_diagnosis_snomed_source: $('#provisional_diagnosis_snomed_source').val(),
            prescriber_remarks: $('#prescriber_remarks').val(),
            women_related_problems: $('#women_related_problems').length ? $('#women_related_problems').val() : '',
            women_lmp: $('#women_lmp').length ? $('#women_lmp').val() : '',
            women_last_baby: $('#women_last_baby').length ? $('#women_last_baby').val() : '',
            women_pregnancy_related: $('#women_pregnancy_related').length ? $('#women_pregnancy_related').val() : '',
            obstetric_history: $('#obstetric_history').length ? $('#obstetric_history').val() : '',
            menstrual_history: $('#menstrual_history').length ? $('#menstrual_history').val() : '',
            medical_surgical_history: $('#medical_surgical_history').length ? $('#medical_surgical_history').val() : '',
            family_history: $('#family_history').length ? $('#family_history').val() : '',
            allergic_history: $('#allergic_history').length ? $('#allergic_history').val() : '',
            vaccination_history: $('#vaccination_history').length ? $('#vaccination_history').val() : '',
            drug_allergy_status: $('#drug_allergy_status').length ? $('#drug_allergy_status').val() : '',
            drug_allergy_details: $('#drug_allergy_details').length ? $('#drug_allergy_details').val() : '',
            adr_history: $('#adr_history').length ? $('#adr_history').val() : '',
            current_medications: $('#current_medications').length ? $('#current_medications').val() : '',
            investigation: $('#investigation').val(),
            advice: $('#advice').val(),
            next_visit: $('#next_visit').val(),
            refer_to: $('#refer_to').val(),
            bp: normalizedVitals.bp,
            diastolic: normalizedVitals.diastolic,
            pulse: normalizedVitals.pulse,
            temp: normalizedVitals.temp,
            spo2: normalizedVitals.spo2,
            rr_min: normalizedVitals.rr_min,
            height: normalizedVitals.height,
            weight: normalizedVitals.weight,
            waist: $('#waist').val(),
            pallor: $('#pallor').val(),
            icterus: $('#icterus').val(),
            cyanosis: $('#cyanosis').val(),
            clubbing: $('#clubbing').val(),
            edema: $('#edema').val(),
            pain_value: $('#pain_value').val(),
            pregnancy: $('#pregnancy').is(':checked') ? 1 : 0,
            lactation: $('#lactation').is(':checked') ? 1 : 0,
            liver_insufficiency: $('#liver_insufficiency').is(':checked') ? 1 : 0,
            renal_insufficiency: $('#renal_insufficiency').is(':checked') ? 1 : 0,
            pulmonary_insufficiency: $('#pulmonary_insufficiency').is(':checked') ? 1 : 0,
            corona_suspected: $('#corona_suspected').is(':checked') ? 1 : 0,
            dengue: $('#dengue').is(':checked') ? 1 : 0,
            is_smoking: $('#is_smoking').is(':checked') ? 1 : 0,
            is_alcohol: $('#is_alcohol').is(':checked') ? 1 : 0,
            is_drug_abuse: $('#is_drug_abuse').is(':checked') ? 1 : 0,
            morbidities_list: morbidities.join('-'),
            morbidities_text: morbiditiesText.join(', ')
        };
    }

    function saveDraftLocal() {
        try {
            localStorage.setItem(draftKey, JSON.stringify(getPayload()));
        } catch (e) {
        }
    }

    function loadDraftLocal() {
        try {
            var raw = localStorage.getItem(draftKey);
            if (!raw) {
                return false;
            }
            var data = JSON.parse(raw);
            if (!data) {
                return false;
            }

            $('#complaints').val(data.complaints || '');
            if ($('#complaint_onset').length) {
                $('#complaint_onset').val(data.complaint_onset || '');
            }
            if ($('#complaint_duration_days').length) {
                $('#complaint_duration_days').val(data.complaint_duration_days || '');
            }
            if ($('#complaint_severity').length) {
                $('#complaint_severity').val(data.complaint_severity || '');
            }
            $('#finding_examinations').val(data.finding_examinations || '');
            $('#diagnosis').val(data.diagnosis || '');
            $('#diagnosis_snomed_id').val(data.diagnosis_snomed_id || '');
            $('#diagnosis_snomed_term').val(data.diagnosis_snomed_term || '');
            $('#diagnosis_snomed_source').val(data.diagnosis_snomed_source || '');
            $('#provisional_diagnosis').val(data.provisional_diagnosis || '');
            $('#provisional_diagnosis_snomed_id').val(data.provisional_diagnosis_snomed_id || '');
            $('#provisional_diagnosis_snomed_term').val(data.provisional_diagnosis_snomed_term || '');
            $('#provisional_diagnosis_snomed_source').val(data.provisional_diagnosis_snomed_source || '');
            $('#prescriber_remarks').val(data.prescriber_remarks || '');
            if ($('#women_related_problems').length) {
                $('#women_related_problems').val(data.women_related_problems || '');
            }
            if ($('#women_lmp').length) {
                $('#women_lmp').val(data.women_lmp || '');
            }
            if ($('#women_last_baby').length) {
                $('#women_last_baby').val(data.women_last_baby || '');
            }
            if ($('#women_pregnancy_related').length) {
                $('#women_pregnancy_related').val(data.women_pregnancy_related || '');
            }
            if ($('#obstetric_history').length) {
                $('#obstetric_history').val(data.obstetric_history || '');
            }
            if ($('#menstrual_history').length) {
                $('#menstrual_history').val(data.menstrual_history || '');
            }
            if ($('#medical_surgical_history').length) {
                $('#medical_surgical_history').val(data.medical_surgical_history || '');
            }
            if ($('#family_history').length) {
                $('#family_history').val(data.family_history || '');
            }
            if ($('#allergic_history').length) {
                $('#allergic_history').val(data.allergic_history || '');
            }
            if ($('#vaccination_history').length) {
                $('#vaccination_history').val(data.vaccination_history || '');
            }
            if ($('#drug_allergy_status').length) {
                $('#drug_allergy_status').val(data.drug_allergy_status || '');
            }
            if ($('#drug_allergy_details').length) {
                $('#drug_allergy_details').val(data.drug_allergy_details || '');
            }
            if ($('#adr_history').length) {
                $('#adr_history').val(data.adr_history || '');
            }
            if ($('#current_medications').length) {
                $('#current_medications').val(data.current_medications || '');
            }
            $('#investigation').val(data.investigation || '');
            $('#advice').val(data.advice || '');
            $('#next_visit').val(data.next_visit || '');
            $('#refer_to').val(data.refer_to || '');
            $('#pain_value').val(data.pain_value || '');
            $('input[name="options-pain"][value="' + (data.pain_value || '') + '"]').prop('checked', true);
            $('#pregnancy').prop('checked', (data.pregnancy || 0) == 1);
            $('#lactation').prop('checked', (data.lactation || 0) == 1);
            $('#liver_insufficiency').prop('checked', (data.liver_insufficiency || 0) == 1);
            $('#renal_insufficiency').prop('checked', (data.renal_insufficiency || 0) == 1);
            $('#pulmonary_insufficiency').prop('checked', (data.pulmonary_insufficiency || 0) == 1);
            $('#corona_suspected').prop('checked', (data.corona_suspected || 0) == 1);
            $('#dengue').prop('checked', (data.dengue || 0) == 1);
            $('#is_smoking').prop('checked', (data.is_smoking || 0) == 1);
            $('#is_alcohol').prop('checked', (data.is_alcohol || 0) == 1);
            $('#is_drug_abuse').prop('checked', (data.is_drug_abuse || 0) == 1);
            if ((data.morbidities_list || '') !== '') {
                var selectedMorbidities = String(data.morbidities_list).split('-');
                $('input[name="morbidities"]').prop('checked', false);
                selectedMorbidities.forEach(function(morId) {
                    $('input[name="morbidities"][value="' + morId + '"]').prop('checked', true);
                });
            }
            refreshCounters();
            markDirty('Draft restored from local storage');
            return true;
        } catch (e) {
            return false;
        }
    }

    function clearDraftLocal() {
        try {
            localStorage.removeItem(draftKey);
        } catch (e) {
        }
    }

    function refreshCounters() {
        $('.rx-field').each(function() {
            var id = $(this).attr('id');
            var max = parseInt($(this).attr('maxlength') || '0', 10);
            var len = ($(this).val() || '').length;
            $('#counter_' + id).text(len + '/' + max);
        });
    }

    function markDirty(message) {
        isDirty = true;
        setStatus('dirty', message || 'Unsaved changes present');
        saveDraftLocal();
    }

    function clearNabhFieldErrors() {
        $('#drug_allergy_status,#drug_allergy_details').removeClass('is-invalid');
        $('#drug_allergy_status_error,#drug_allergy_details_error').text('').hide();
    }

    function markNabhFieldError(selector, message) {
        clearNabhFieldErrors();
        if (!selector || !$(selector).length) {
            return;
        }
        $(selector).addClass('is-invalid').trigger('focus');

        if (selector === '#drug_allergy_status') {
            $('#drug_allergy_status_error').text(message || 'This field is required.').show();
        } else if (selector === '#drug_allergy_details') {
            $('#drug_allergy_details_error').text(message || 'This field is required.').show();
        }
    }

    function savePrescription(autoMode, done) {
        if (isSaving) {
            return;
        }

        clearNabhFieldErrors();

        var allergyStatus = ($('#drug_allergy_status').length ? ($('#drug_allergy_status').val() || '').trim() : '');
        var allergyDetails = ($('#drug_allergy_details').length ? ($('#drug_allergy_details').val() || '').trim() : '');
        var allergyStatusNorm = allergyStatus.toLowerCase().replace(/\s+/g, ' ');

        if (allergyStatus === '') {
            allergyStatus = 'Allergies Not Known';
            allergyStatusNorm = 'allergies not known';
            if ($('#drug_allergy_status').length) {
                $('#drug_allergy_status').val('Allergies Not Known');
            }
        }

        if ((allergyStatusNorm === 'known' || allergyStatusNorm === 'yes' || allergyStatusNorm === 'present') && allergyDetails === '') {
            var msgDetails = 'Drug Allergy Details are required when Drug Allergy Status is Known.';
            setStatus('error', 'Drug Allergy Details are required');
            $('.jsError').removeClass('text-muted text-success').addClass('text-danger').text(msgDetails);
            markNabhFieldError('#drug_allergy_details', msgDetails);
            if (typeof done === 'function') {
                done(false, { update: 0, error_text: msgDetails });
            }
            return;
        }

        isSaving = true;
        setStatus('saving', autoMode ? 'Auto-saving...' : 'Saving prescription...');
        $('.jsError').removeClass('text-success text-danger').addClass('text-muted').text('');

        var payload = getPayload();
        apiPost('<?= base_url('Opd_prescription/opd_prescription_save') ?>', payload, function(data) {
            if (data.update == 0) {
                isSaving = false;
                setStatus('error', data.error_text || 'Unable to save prescription');
                $('.jsError').removeClass('text-muted text-success').addClass('text-danger').text(data.error_text || 'Unable to save prescription');
                if (typeof done === 'function') {
                    done(false, data);
                }
                return;
            }
            $('#opd_session_id').val(data.opd_session_id || 0);
            isSaving = false;
            isDirty = false;
            clearDraftLocal();
            if ($('#fhir_history_card').is(':visible')) {
                loadFhirHistory();
                isFhirHistoryLoaded = true;
            }
            var savedTime = data.saved_at ? (' at ' + data.saved_at) : '';
            setStatus('saved', (autoMode ? 'Auto-saved successfully' : 'Saved successfully') + savedTime);
            $('.jsError').removeClass('text-muted text-danger').addClass('text-success').text(data.error_text || 'Saved');
            if (data.abdm_warnings && data.abdm_warnings.length > 0) {
                var warnHtml = '<strong>ABDM Readiness Warnings (data saved locally):</strong><ul class="mb-0 ps-3">';
                $.each(data.abdm_warnings, function(i, w) { warnHtml += '<li>' + $('<div>').text(w).html() + '</li>'; });
                warnHtml += '</ul>';
                var $warn = $('<div class="alert alert-warning alert-dismissible fade show mt-2" role="alert">' + warnHtml + '<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>');
                $('.jsError').after($warn);
                setTimeout(function() { $warn.alert('close'); }, 8000);
            }
            if (typeof done === 'function') {
                done(true, data);
            }

            // Background tip: check if SNOMED coding suggestions arrived quickly
            var tipSessionId = data.opd_session_id || 0;
            if (tipSessionId > 0) {
                setTimeout(function() {
                    var sid = parseInt($('#opd_session_id').val() || tipSessionId, 10);
                    if (sid <= 0) return;
                    $.get('<?= base_url('AbdmCodingPanel/tip_check') ?>', { session_id: sid })
                        .done(function(tip) {
                            if (tip && tip.has_suggestions && !$('#snomedCodingTip').length) {
                                var $tip = $('<div id="snomedCodingTip" class="alert alert-info alert-dismissible fade show mt-2 py-2" role="alert">'
                                    + '💡 <strong>SNOMED Coding suggestions ready</strong> — '
                                    + '<a href="' + (tip.review_url || '#') + '" target="_blank">Review ' + (tip.count || '') + ' suggestion(s) in Coding Panel</a>'
                                    + '<button type="button" class="btn-close" data-bs-dismiss="alert"></button>'
                                    + '</div>');
                                $('.jsError').after($tip);
                            }
                        });
                }, 4000); // poll 4s after save — cron runs in bg so may not be instant
            }
        });
    }

    $('#drug_allergy_status,#drug_allergy_details').on('input change', function() {
        if (this.id === 'drug_allergy_details' && ($(this).val() || '').trim() !== '') {
            var curStatus = ($('#drug_allergy_status').val() || '').trim().toLowerCase();
            if (curStatus === '' || curStatus === 'allergies not known' || curStatus === 'not known') {
                $('#drug_allergy_status').val('Known');
            }
        }
        $(this).removeClass('is-invalid');
        if (this.id === 'drug_allergy_status') {
            $('#drug_allergy_status_error').text('').hide();
        }
        if (this.id === 'drug_allergy_details') {
            $('#drug_allergy_details_error').text('').hide();
        }
    });

    $('#bp,#diastolic,#pulse,#temp,#spo2,#rr_min,#height,#weight').on('blur change', function() {
        var normalized = normalizeNumericInputValue($(this).val());
        $(this).val(normalized);
    });

    function ensureSession(done) {
        var sid = parseInt($('#opd_session_id').val() || '0', 10);
        if (sid > 0) {
            done(sid);
            return;
        }
        savePrescription(false, function(ok, data) {
            if (!ok) {
                return;
            }
            var newSid = parseInt((data && data.opd_session_id) ? data.opd_session_id : '0', 10);
            if (newSid > 0) {
                done(newSid);
            }
        });
    }

    function scheduleAutoSave() {
        if (autoSaveTimer) {
            clearTimeout(autoSaveTimer);
        }
        autoSaveTimer = setTimeout(function() {
            if (isDirty) {
                savePrescription(true);
            }
        }, 8000);
    }

    $('#btn_save_rx').off('click.opdRx').on('click.opdRx', function(e) {
        e.preventDefault();
        savePrescription(false);
    });

    function openLegacyPrescriptionPrint(printType) {
        if (typeof syncComplaintSnomedJson === 'function') {
            syncComplaintSnomedJson();
        }
        var openPrint = function() {
            var opdId = $('#opd_id').val() || '0';
            var sessionId = $('#opd_session_id').val() || '0';
            var url = '<?= base_url('Opd_prescription/opd_prescription_print') ?>/' + opdId + '/' + sessionId + '/' + (parseInt(printType || '0', 10) || 0);
            window.open(url, '_blank');
        };

        if (isDirty || parseInt($('#opd_session_id').val() || '0', 10) <= 0) {
            savePrescription(false, function(ok) {
                if (!ok) {
                    return;
                }
                openPrint();
            });
            return;
        }

        openPrint();
    }

    $('#btn_print0').off('click.opdRx').on('click.opdRx', function(e) {
        e.preventDefault();
        openLegacyPrescriptionPrint(0);
    });

    $('#btn_print1').off('click.opdRx').on('click.opdRx', function(e) {
        e.preventDefault();
        openLegacyPrescriptionPrint(1);
    });

    $('#btn_print2').off('click.opdRx').on('click.opdRx', function(e) {
        e.preventDefault();
        openLegacyPrescriptionPrint(2);
    });

    function renderAiFullDraftPreview(drafts) {
        var labels = {
            finding_examinations: 'Examination',
            diagnosis: 'Diagnosis',
            provisional_diagnosis: 'Provisional Diagnosis',
            prescriber_remarks: 'Prescription',
            investigation: 'Investigation',
            advice: 'Advice'
        };

        var html = '';
        Object.keys(labels).forEach(function(key) {
            var txt = (typeof drafts[key] === 'string') ? drafts[key].trim() : '';
            if (!txt) {
                return;
            }
            html += '<div class="border rounded p-2 mb-2">'
                + '<div class="small fw-bold mb-1">' + $('<div>').text(labels[key]).html() + '</div>'
                + '<div class="small" style="white-space:pre-wrap;">' + $('<div>').text(txt).html() + '</div>'
                + '</div>';
        });

        if (!html) {
            html = '<div class="text-muted">No AI draft text generated.</div>';
        }

        $('#ai_full_draft_preview_body').html(html);
        $('#ai_full_draft_preview_card').show();
    }

    function renderLocalClinicalAssistPreview(assist) {
        assist = assist || {};
        var html = '';

        var disclaimer = (assist.disclaimer || '').toString().trim();
        if (disclaimer) {
            html += '<div class="alert alert-warning py-2 px-2 small mb-2">' + $('<div>').text(disclaimer).html() + '</div>';
        }

        var vitalChecks = Array.isArray(assist.vital_checks) ? assist.vital_checks : [];
        if (vitalChecks.length) {
            html += '<div class="border rounded p-2 mb-2">'
                + '<div class="small fw-bold mb-1">Vital Checks</div>'
                + '<ul class="small mb-0 ps-3">'
                + vitalChecks.map(function(v) { return '<li>' + $('<div>').text(v || '').html() + '</li>'; }).join('')
                + '</ul></div>';
        }

        var redFlags = Array.isArray(assist.red_flags) ? assist.red_flags : [];
        if (redFlags.length) {
            html += '<div class="border border-danger rounded p-2 mb-2">'
                + '<div class="small fw-bold text-danger mb-1">Red Flags</div>'
                + '<ul class="small mb-0 ps-3">'
                + redFlags.map(function(v) { return '<li>' + $('<div>').text(v || '').html() + '</li>'; }).join('')
                + '</ul></div>';
        }

        [['suggested_diagnosis', 'Suggested Diagnosis'], ['suggested_investigation', 'Suggested Investigation'], ['suggested_advice', 'Suggested Advice']].forEach(function(row) {
            var txt = (assist[row[0]] || '').toString().trim();
            if (!txt) {
                return;
            }
            html += '<div class="border rounded p-2 mb-2">'
                + '<div class="small fw-bold mb-1">' + $('<div>').text(row[1]).html() + '</div>'
                + '<div class="small" style="white-space:pre-wrap;">' + $('<div>').text(txt).html() + '</div>'
                + '</div>';
        });

        if (!html) {
            html = '<div class="text-muted">No local assist suggestion generated.</div>';
        }

        $('#local_clinical_assist_body').html(html);
        $('#local_clinical_assist_card').show();
    }

    $('#btn_ai_full_draft').on('click', function() {
        var payload = getPayload();
        if (!(payload.complaints || payload.finding_examinations || payload.diagnosis)) {
            $('.jsError').removeClass('text-success text-muted').addClass('text-danger').text('Add complaints/finding/diagnosis first, then use AI Draft.');
            return;
        }

        var $btn = $(this);
        var oldText = $btn.text();
        $btn.prop('disabled', true).text('Drafting...');

        apiPost('<?= base_url('Opd_prescription/ai_full_draft') ?>', payload, function(data) {
            $btn.prop('disabled', false).text(oldText);

            if (data.update != 1 || !data.drafts) {
                $('.jsError').removeClass('text-success text-muted').addClass('text-danger').text(data.error_text || 'Unable to prepare full AI draft.');
                return;
            }

            var drafts = data.drafts || {};
            renderAiFullDraftPreview(drafts);
            $('.jsError').removeClass('text-danger text-muted').addClass('text-success').text(data.error_text || 'AI draft preview shown in left panel. Controls unchanged.');
        });
    });

    $('#btn_local_clinical_assist').on('click', function() {
        var payload = getPayload();
        if (!(payload.complaints || payload.finding_examinations)) {
            $('.jsError').removeClass('text-success text-muted').addClass('text-danger').text('Enter complaints or findings first for clinical assist.');
            return;
        }

        var $btn = $(this);
        var oldText = $btn.text();
        $btn.prop('disabled', true).text('Checking...');

        apiPost('<?= base_url('Opd_prescription/local_clinical_assist') ?>', payload, function(data) {
            $btn.prop('disabled', false).text(oldText);

            if (data.update != 1 || !data.assist) {
                $('.jsError').removeClass('text-success text-muted').addClass('text-danger').text(data.error_text || 'Unable to prepare local clinical assist.');
                return;
            }

            latestLocalAssist = data.assist || {};
            renderLocalClinicalAssistPreview(latestLocalAssist);
            $('.jsError').removeClass('text-danger text-muted').addClass('text-success').text(data.error_text || 'Local clinical assist prepared.');
        });
    });

    $('#btn_apply_local_clinical_assist').on('click', function() {
        if (!latestLocalAssist) {
            $('.jsError').removeClass('text-success text-muted').addClass('text-danger').text('Generate local clinical assist first.');
            return;
        }

        var appendLines = function($field, value) {
            var incoming = (value || '').toString().trim();
            if (!incoming) {
                return;
            }
            var existing = ($field.val() || '').toString().trim();
            $field.val(existing ? (existing + '\n' + incoming) : incoming);
        };

        appendLines($('#diagnosis'), latestLocalAssist.suggested_diagnosis || '');
        appendLines($('#investigation'), latestLocalAssist.suggested_investigation || '');
        appendLines($('#advice'), latestLocalAssist.suggested_advice || '');

        refreshCounters();
        markDirty('Local clinical assist suggestions applied');
        $('.jsError').removeClass('text-danger text-muted').addClass('text-success').text('Local assist suggestions added. Doctor can edit before final save.');
    });

    $('#btn_download_fhir').on('click', function() {
        var openBundle = function(sessionId) {
            if (parseInt(sessionId || '0', 10) <= 0) {
                return;
            }

            var url = '<?= base_url('Opd_prescription/fhir_bundle') ?>/' + ($('#opd_id').val() || '0') + '/' + sessionId;
            window.open(url, '_blank');
        };

        if (isDirty || parseInt($('#opd_session_id').val() || '0', 10) <= 0) {
            savePrescription(false, function(ok, data) {
                if (!ok) {
                    return;
                }
                openBundle((data && data.opd_session_id) ? data.opd_session_id : $('#opd_session_id').val());
            });
            return;
        }

        openBundle($('#opd_session_id').val());
    });

    $('#btn_preview_fhir').on('click', function() {
        var openBundlePreview = function(sessionId) {
            var opdId = $('#opd_id').val() || '0';
            var sid = parseInt(sessionId || '0', 10);
            var url = sid > 0
                ? '<?= base_url('Opd_prescription/fhir_bundle_preview') ?>/' + opdId + '/' + sid
                : '<?= base_url('Opd_prescription/fhir_bundle_preview') ?>/' + opdId;
            window.open(url, '_blank');
        };

        if (isDirty || parseInt($('#opd_session_id').val() || '0', 10) <= 0) {
            savePrescription(false, function(ok, data) {
                if (!ok) {
                    return;
                }
                openBundlePreview((data && data.opd_session_id) ? data.opd_session_id : $('#opd_session_id').val());
            });
            return;
        }

        openBundlePreview($('#opd_session_id').val());
    });

    $('#btn_quick_preview_fhir').on('click', function() {
        var openBundlePreview = function(sessionId) {
            var opdId = $('#opd_id').val() || '0';
            var sid = parseInt(sessionId || '0', 10);
            var url = sid > 0
                ? '<?= base_url('Opd_prescription/fhir_bundle_preview') ?>/' + opdId + '/' + sid
                : '<?= base_url('Opd_prescription/fhir_bundle_preview') ?>/' + opdId;
            window.open(url, '_blank');
        };

        if (isDirty || parseInt($('#opd_session_id').val() || '0', 10) <= 0) {
            savePrescription(false, function(ok, data) {
                if (!ok) {
                    return;
                }
                openBundlePreview((data && data.opd_session_id) ? data.opd_session_id : $('#opd_session_id').val());
            });
            return;
        }

        openBundlePreview($('#opd_session_id').val());
    });

    $('#btn_restore_draft').on('click', function() {
        if (!loadDraftLocal()) {
            setStatus('normal', 'No draft found');
            $('.jsError').removeClass('text-success text-danger').addClass('text-muted').text('No local draft found');
        }
    });

    $('#btn_new_opd_session_reset').on('click', function() {
        if (!window.confirm('Start new OPD session view? This will clear Advice/Investigation/Medicine list from screen.')) {
            return;
        }

        $('#opd_session_id').val('0');
        $('#advice_text,#investigation_name').val('');
        clearMedicineForm(true);
        renderAdvice([]);
        renderInvestigation([]);
        renderMedicine([]);

        isDirty = false;
        setStatus('normal', 'New OPD session view started');
        $('.jsError').removeClass('text-danger text-muted').addClass('text-success').text('Advice, Investigation, and Medicine lists cleared for new session testing.');
    });

    $(document).on('click', '.btn-field-clear', function() {
        var target = $(this).data('target');
        if (!target || !$('#' + target).length) {
            return;
        }
        $('#' + target).val('');
        refreshCounters();
        markDirty('Section cleared');
    });

    $(document).on('click', '.btn-template-save', function() {
        var target = ($(this).data('target') || '').toString();
        var section = ($(this).data('section') || '').toString();
        if (!target || !section || !$('#' + target).length) {
            return;
        }

        var text = ($('#' + target).val() || '').trim();
        if (!text) {
            $('.jsError').removeClass('text-success text-muted').addClass('text-danger').text('Type text first, then save as template.');
            return;
        }

        templateSaveState = { section: section, text: text, scope: 'doctor' };
        var sectionLabel = section.replace(/_/g, ' ').replace(/\b\w/g, function(ch) { return ch.toUpperCase(); });
        $('#rxTemplateSaveModalTitle').text('Save Template - ' + sectionLabel);
        $('#rx_template_save_name').val(section.replace(/_/g, ' '));
        $('#rx_template_save_scope').val('doctor');
        $('#rx_template_save_preview').val(text);

        if (window.bootstrap && window.bootstrap.Modal) {
            window.bootstrap.Modal.getOrCreateInstance(document.getElementById('rxTemplateSaveModal')).show();
        } else {
            $('#rxTemplateSaveModal').show();
        }
    });

    $('#btn_save_template_choice').on('click', function() {
        var section = (templateSaveState.section || '').toString();
        var text = (templateSaveState.text || '').toString().trim();
        var templateName = ($('#rx_template_save_name').val() || '').toString().trim();
        var templateScope = ($('#rx_template_save_scope').val() || 'doctor').toString().trim().toLowerCase();

        if (!section || !text) {
            $('.jsError').removeClass('text-success text-muted').addClass('text-danger').text('Nothing to save for this section.');
            return;
        }
        if (!templateName) {
            $('.jsError').removeClass('text-success text-muted').addClass('text-danger').text('Template name is required.');
            return;
        }

        apiPost('<?= base_url('Opd_prescription/section_template_save') ?>', {
            section: section,
            template_name: templateName,
            template_text: text,
            template_scope: templateScope
        }, function(data) {
            if (data.update != 1) {
                $('.jsError').removeClass('text-success text-muted').addClass('text-danger').text(data.error_text || 'Unable to save template.');
                return;
            }

            $('.jsError').removeClass('text-danger text-muted').addClass('text-success').text(data.error_text || 'Template saved');
            if (window.bootstrap && window.bootstrap.Modal) {
                var modalEl = document.getElementById('rxTemplateSaveModal');
                var modalInst = window.bootstrap.Modal.getOrCreateInstance(modalEl);
                modalInst.hide();
            } else {
                $('#rxTemplateSaveModal').hide();
            }
        });
    });

    function normalizeTemplateText(raw) {
        return (raw || '').toString().toLowerCase().replace(/[^a-z0-9\s]/g, ' ').replace(/\s+/g, ' ').trim();
    }

    function tokenSet(raw) {
        var text = normalizeTemplateText(raw);
        if (!text) {
            return {};
        }

        var stopWords = {
            'the': true, 'and': true, 'for': true, 'with': true, 'from': true, 'that': true,
            'this': true, 'are': true, 'was': true, 'were': true, 'has': true, 'have': true,
            'had': true, 'not': true, 'but': true, 'you': true, 'your': true, 'into': true,
            'can': true, 'will': true, 'may': true, 'all': true, 'any': true
        };

        var out = {};
        text.split(' ').forEach(function(word) {
            if (!word || word.length < 3 || stopWords[word]) {
                return;
            }
            out[word] = true;
        });

        return out;
    }

    function scoreTemplateRow(row, contextTokens) {
        row = row || {};
        var nameText = normalizeTemplateText(row.template_name || '');
        var bodyText = normalizeTemplateText(row.template_text || '');
        var score = 0;

        Object.keys(contextTokens || {}).forEach(function(token) {
            if (nameText.indexOf(token) !== -1) {
                score += 5;
            }
            if (bodyText.indexOf(token) !== -1) {
                score += 2;
            }
        });

        if ((row.template_text || '').toString().length > 40) {
            score += 1;
        }

        return score;
    }

    function buildTemplateContextText(targetField) {
        var targetVal = ($('#' + targetField).val() || '').toString();
        var complaintVal = ($('#complaints').val() || '').toString();
        var diagnosisVal = ($('#diagnosis').val() || '').toString();
        var provisionalVal = ($('#provisional_diagnosis').val() || '').toString();
        var adviceVal = ($('#advice').val() || '').toString();
        return [targetVal, complaintVal, diagnosisVal, provisionalVal, adviceVal].join(' ');
    }

    function rankTemplateRows(rows, targetField) {
        var list = Array.isArray(rows) ? rows.slice() : [];
        if (!list.length) {
            return [];
        }

        var contextTokens = tokenSet(buildTemplateContextText(targetField));

        list.sort(function(a, b) {
            var as = scoreTemplateRow(a, contextTokens);
            var bs = scoreTemplateRow(b, contextTokens);
            if (bs !== as) {
                return bs - as;
            }

            var ad = parseInt(a.doc_id || '0', 10);
            var bd = parseInt(b.doc_id || '0', 10);
            if (ad !== bd) {
                return bd - ad;
            }

            var an = (a.template_name || '').toString().toLowerCase();
            var bn = (b.template_name || '').toString().toLowerCase();
            if (an < bn) {
                return -1;
            }
            if (an > bn) {
                return 1;
            }
            return 0;
        });

        return list;
    }

    function renderTemplateQuickSuggestions(rows) {
        var $box = $('#rx_template_suggest_box');
        $box.empty();

        var list = Array.isArray(rows) ? rows : [];
        if (!list.length) {
            $box.html('<span class="text-muted small">No suggestion available.</span>');
            return;
        }

        list.slice(0, 3).forEach(function(row, idx) {
            var name = (row.template_name || ('Template ' + (idx + 1))).toString();
            var src = parseInt(row.doc_id || '0', 10) === 0 ? 'Master' : 'My';
            $box.append('<button type="button" class="btn btn-outline-primary btn-sm btn-template-quick" data-idx="' + idx + '">' + $('<div>').text(src + ': ' + name).html() + '</button>');
        });
    }

    function renderTemplateSelectOptions(searchQuery) {
        var list = Array.isArray(templateLoadState.rows) ? templateLoadState.rows : [];
        var query = (searchQuery || '').toString().trim().toLowerCase();
        var $sel = $('#rx_template_select');
        $sel.empty();

        var added = 0;
        list.forEach(function(row, idx) {
            var name = (row.template_name || ('Template ' + (idx + 1))).toString();
            var src = parseInt(row.doc_id || '0', 10) === 0 ? '[Master] ' : '[My] ';
            var previewText = (row.template_text || '').toString();
            var haystack = (name + ' ' + previewText + ' ' + src).toLowerCase();
            if (query && haystack.indexOf(query) === -1) {
                return;
            }
            $sel.append('<option value="' + idx + '">' + $('<div>').text(src + name).html() + '</option>');
            added++;
        });

        if (!added) {
            $sel.append('<option value="">No templates match search</option>');
            $('#rx_template_preview').val('');
            return;
        }

        var firstVal = ($sel.find('option:first').val() || '').toString();
        var firstIdx = parseInt(firstVal, 10);
        if (!isNaN(firstIdx) && firstIdx >= 0) {
            $sel.val(String(firstIdx));
            var firstRow = list[firstIdx] || {};
            $('#rx_template_preview').val(firstRow.template_text || '');
        }
    }

    $(document).on('click', '.btn-template-load', function() {
        var target = ($(this).data('target') || '').toString();
        var section = ($(this).data('section') || '').toString();
        if (!target || !section || !$('#' + target).length) {
            return;
        }

        var url = '<?= base_url('Opd_prescription/section_template_list') ?>?section=' + encodeURIComponent(section);
        apiGet(url, function(data) {
            var rows = (data && data.rows) ? data.rows : [];
            if (!rows.length) {
                $('.jsError').removeClass('text-success text-muted').addClass('text-danger').text('No template found for this section.');
                return;
            }

            var rankedRows = rankTemplateRows(rows, target);
            templateLoadState = { target: target, section: section, rows: rankedRows };
            $('#rx_template_search').val('');
            renderTemplateSelectOptions('');

            renderTemplateQuickSuggestions(rankedRows);

            var existingText = ($('#' + target).val() || '').toString().trim();
            $('#rx_template_apply_mode').val(existingText ? 'append' : 'replace');

            if (window.bootstrap && window.bootstrap.Modal) {
                window.bootstrap.Modal.getOrCreateInstance(document.getElementById('rxTemplateModal')).show();
            } else {
                $('#rxTemplateModal').show();
            }
        });
    });

    $('#rx_template_select').on('change', function() {
        var idx = parseInt($(this).val() || '-1', 10);
        if (isNaN(idx) || idx < 0) {
            $('#rx_template_preview').val('');
            return;
        }
        var row = (templateLoadState.rows || [])[idx] || {};
        $('#rx_template_preview').val(row.template_text || '');
    });

    $('#rx_template_search').on('input', function() {
        renderTemplateSelectOptions($(this).val() || '');
    });

    $('#btn_apply_template_choice').on('click', function() {
        var idx = parseInt($('#rx_template_select').val() || '0', 10);
        var row = (templateLoadState.rows || [])[idx] || null;
        if (!row || !templateLoadState.target || !$('#' + templateLoadState.target).length) {
            $('.jsError').removeClass('text-success text-muted').addClass('text-danger').text('Invalid template selection.');
            return;
        }

        var mode = ($('#rx_template_apply_mode').val() || 'replace').toString();
        var selectedText = (row.template_text || '').toString().trim();
        var $target = $('#' + templateLoadState.target);
        var currentText = ($target.val() || '').toString().trim();
        var finalText = selectedText;

        if (mode === 'append' && currentText !== '') {
            if (selectedText !== '' && currentText.toLowerCase() !== selectedText.toLowerCase()) {
                finalText = currentText + '\n' + selectedText;
            } else {
                finalText = currentText;
            }
        }

        $target.val(finalText);
        refreshCounters();
        markDirty(mode === 'append' ? 'Template appended' : 'Template loaded');
        $('.jsError').removeClass('text-danger text-muted').addClass('text-success').text(mode === 'append' ? 'Template appended' : 'Template loaded');

        var templateId = parseInt(row.id || '0', 10);
        if (templateId > 0 && (templateLoadState.section || '').toString() !== '') {
            apiPost('<?= base_url('Opd_prescription/section_template_track_usage') ?>', {
                template_id: templateId,
                section: templateLoadState.section
            }, function() {
            });
        }

        if (window.bootstrap && window.bootstrap.Modal) {
            var modalEl = document.getElementById('rxTemplateModal');
            var modalInst = window.bootstrap.Modal.getOrCreateInstance(modalEl);
            modalInst.hide();
        } else {
            $('#rxTemplateModal').hide();
        }
    });

    $(document).on('click', '.btn-template-quick', function() {
        var idx = parseInt($(this).data('idx') || '0', 10);
        if (idx < 0) {
            return;
        }
        if (!$('#rx_template_select option[value="' + idx + '"]').length) {
            $('#rx_template_search').val('');
            renderTemplateSelectOptions('');
        }
        $('#rx_template_select').val(String(idx)).trigger('change');
    });

    $(document).on('click', '.btn-field-past', function() {
        var target = ($(this).data('target') || '').toString();
        var section = ($(this).data('section') || '').toString();
        if (!target || !section || !$('#' + target).length) {
            return;
        }

        var url = '<?= base_url('Opd_prescription/section_past_data') ?>?section=' + encodeURIComponent(section) + '&opd_id=' + encodeURIComponent($('#opd_id').val() || '0');
        apiGet(url, function(data) {
            if ((data.update || 0) != 1) {
                $('.jsError').removeClass('text-success text-muted').addClass('text-danger').text(data.error_text || 'No past data found.');
                return;
            }

            $('#' + target).val(data.past_text || '');
            refreshCounters();
            markDirty('Past data loaded');
            $('.jsError').removeClass('text-danger text-muted').addClass('text-success').text(data.error_text || 'Past data loaded');
        });
    });

    function renderRecentEntryChips(section, rows) {
        var $box = $('#recent_chips_' + section);
        if (!$box.length) {
            return;
        }

        rows = Array.isArray(rows) ? rows : [];
        $box.empty();

        if (!rows.length) {
            $box.html('<span class="text-muted small">' + (section === 'complaints' ? 'No old Complaint' : 'No recent entry') + '</span>');
            return;
        }

        var seen = {};
        rows.forEach(function(entry) {
            var values = ['complaints', 'diagnosis', 'provisional_diagnosis'].indexOf(section) !== -1
                ? (entry || '').toString().split(/[,;\n\r]+/)
                : [entry];

            values.forEach(function(part) {
                var val = (part || '').toString().trim().replace(/^[,;\s]+|[,;\s]+$/g, '');
                var key = val.toLowerCase();
                if (!val || seen[key]) {
                    return;
                }
                seen[key] = true;

                $box.append('<button type="button" class="btn btn-outline-secondary btn-sm btn-recent-entry-chip" data-section="' + $('<div>').text(section).html() + '" data-value="' + $('<div>').text(val).html() + '">' + $('<div>').text(val).html() + '</button>');
            });
        });
    }

    function appendRecentEntryToField(targetId, value) {
        var $target = $('#' + targetId);
        if (!$target.length) {
            return false;
        }

        var incoming = (value || '').toString().trim();
        if (!incoming) {
            return false;
        }

        var current = ($target.val() || '').toString();
        var existingTokens = current.toLowerCase().split(/[\n;,]+/).map(function(token) {
            return (token || '').toString().trim();
        }).filter(function(token) {
            return token !== '';
        });

        if (existingTokens.indexOf(incoming.toLowerCase()) !== -1) {
            return false;
        }

        var next = current.trim();
        if (next !== '') {
            if (next.slice(-1) !== '\n') {
                next += '\n';
            }
            next += incoming;
        } else {
            next = incoming;
        }

        $target.val(next);
        refreshCounters();
        markDirty('Recent entry added');
        return true;
    }

    function getClinicalTextParts(value) {
        return (value || '').toString().split(/[,;\n\r]+/).map(function(part) {
            return (part || '').toString().trim().replace(/^[,;\s]+|[,;\s]+$/g, '');
        }).filter(function(part) {
            return part !== '';
        });
    }

    function syncProvisionalDiagnosisChips() {
        var $box = $('#provisional_diagnosis_selected_chips');
        if (!$box.length) {
            return;
        }

        var seen = {};
        var parts = getClinicalTextParts($('#provisional_diagnosis').val()).filter(function(part) {
            var key = complaintTextKey(part);
            if (seen[key]) {
                return false;
            }
            seen[key] = true;
            return true;
        });

        // Do NOT overwrite $('#provisional_diagnosis').val() here so the doctor's
        // exact formatting (single-line comma-separated vs multi-line) is preserved on blur/save.
        $box.empty();
        if (!parts.length) {
            $box.html('<span class="text-muted small">No provisional diagnosis selected</span>');
            return;
        }

        parts.forEach(function(part) {
            var escaped = $('<div>').text(part).html();
            $box.append('<button type="button" class="btn btn-outline-secondary btn-sm btn-selected-provisional-diagnosis" data-value="' + escaped + '">' + escaped + ' <span class="text-danger ms-1">&times;</span></button>');
        });
    }

    function addProvisionalDiagnosisItem(value) {
        var incoming = (value || '').toString().trim();
        if (!incoming) {
            return false;
        }

        var current = ($('#provisional_diagnosis').val() || '').toString();
        var parts = getClinicalTextParts(current);
        var incomingParts = getClinicalTextParts(incoming);
        var seen = {};
        var addedParts = [];
        parts.forEach(function(part) {
            seen[complaintTextKey(part)] = true;
        });
        incomingParts.forEach(function(part) {
            var key = complaintTextKey(part);
            if (!seen[key]) {
                addedParts.push(part);
                seen[key] = true;
            }
        });

        if (!addedParts.length) {
            return false;
        }

        var trimmedCurrent = current.trim();
        var next;
        if (trimmedCurrent === '') {
            next = addedParts.join(', ');
        } else if (trimmedCurrent.indexOf('\n') === -1) {
            next = trimmedCurrent.replace(/[,\s]+$/, '') + ', ' + addedParts.join(', ');
        } else {
            next = trimmedCurrent.replace(/\s+$/, '') + '\n' + addedParts.join('\n');
        }

        $('#provisional_diagnosis').val(next);
        syncProvisionalDiagnosisChips();
        refreshCounters();
        markDirty('Provisional diagnosis added');
        return true;
    }

    $(document).on('click', '.btn-selected-provisional-diagnosis', function() {
        var removeKey = complaintTextKey($(this).data('value') || '');
        if (!removeKey) {
            return;
        }

        var current = ($('#provisional_diagnosis').val() || '').toString();
        var isSingleLine = current.trim().indexOf('\n') === -1;
        var parts = getClinicalTextParts(current).filter(function(part) {
            return complaintTextKey(part) !== removeKey;
        });
        $('#provisional_diagnosis').val(parts.join(isSingleLine ? ', ' : '\n'));

        if (complaintTextKey($('#provisional_diagnosis_snomed_term').val()) === removeKey || !parts.length) {
            $('#provisional_diagnosis_snomed_id').val('');
            $('#provisional_diagnosis_snomed_term').val('');
            $('#provisional_diagnosis_snomed_source').val('');
        }

        syncProvisionalDiagnosisChips();
        refreshCounters();
        markDirty('Provisional diagnosis removed');
    });

    $('#provisional_diagnosis').on('blur', function() {
        syncProvisionalDiagnosisChips();
    });

    function loadRecentEntryChips() {
        var opdId = parseInt($('#opd_id').val() || '0', 10);
        if (opdId <= 0) {
            return;
        }

        ['complaints', 'diagnosis', 'provisional_diagnosis', 'investigation'].forEach(function(section) {
            var $box = $('#recent_chips_' + section);
            if ($box.length) {
                $box.html('<span class="text-muted small">Loading...</span>');
            }
        });

        var url = '<?= base_url('Opd_prescription/section_recent_entries') ?>?opd_id=' + encodeURIComponent(opdId);
        apiGet(url, function(data) {
            var sections = (data && data.sections) ? data.sections : {};
            renderRecentEntryChips('complaints', sections.complaints || []);
            renderRecentEntryChips('diagnosis', sections.diagnosis || []);
            renderRecentEntryChips('provisional_diagnosis', sections.provisional_diagnosis || []);
            renderRecentEntryChips('investigation', sections.investigation || []);
        });
    }

    $(document).on('click', '.btn-recent-entry-chip', function() {
        var section = ($(this).data('section') || '').toString().trim();
        var value = ($(this).data('value') || '').toString().trim();
        if (!section || !value) {
            return;
        }

        if (section === 'investigation') {
            batchAddInvestigations([value]);
            return;
        }

        if (section === 'complaints') {
            addComplaintItem({ name: value, concept_id: '', source: 'local', hierarchy: '' });
            return;
        }

        if (section === 'diagnosis') {
            addDiagnosisItem({ name: value, concept_id: '', source: 'local' });
            return;
        }

        if (section === 'provisional_diagnosis') {
            addProvisionalDiagnosisItem(value);
            return;
        }
    });

    $('#btn_toggle_fhir_history').on('click', function() {
        var $card = $('#fhir_history_card');
        $card.toggle();
        if ($card.is(':visible')) {
            if (!isFhirHistoryLoaded) {
                loadFhirHistory();
                isFhirHistoryLoaded = true;
            }
            $(this).text('📄 Hide FHIR');
        } else {
            $(this).text('📄 FHIR History');
        }
    });

    // ─── SNOMED Complaint State ──────────────────────────────────────────
    // Each item: { term: string, concept_id: string, source: 'snomed'|'local'|'keyword', hierarchy: string }
    var selectedComplaintItems = [];
    var _activeComplaintIdx = -1;
    var _durDdIdx = -1;
    var _sevDdIdx = -1;
    var _complaintSearchTimer = null;
    var _complaintSearchCache = {};

    function complaintTextKey(value) {
        return (value || '').toString().trim().replace(/\s+/g, ' ').toUpperCase();
    }

    function syncComplaintSnomedJson() {
        $('#complaint_tbody tr[data-idx]').each(function() {
            var $tr = $(this);
            var idx = parseInt($tr.attr('data-idx'), 10);
            if (!isNaN(idx) && idx >= 0 && idx < selectedComplaintItems.length) {
                var $nameInp = $tr.find('.complaint-name-input');
                var $freqInp = $tr.find('.complaint-freq-input');
                var $sevInp  = $tr.find('.complaint-sev-input');
                var $durInp  = $tr.find('.complaint-dur-input');
                var $dateInp = $tr.find('.complaint-date-input');
                if ($nameInp.length) selectedComplaintItems[idx].term      = ($nameInp.val() || '').toString().trim();
                if ($freqInp.length) selectedComplaintItems[idx].frequency = ($freqInp.val() || '').toString().trim();
                if ($sevInp.length)  selectedComplaintItems[idx].severity  = ($sevInp.val()  || '').toString().trim();
                if ($durInp.length)  selectedComplaintItems[idx].duration  = ($durInp.val()  || '').toString().trim();
                if ($dateInp.length) selectedComplaintItems[idx].date      = ($dateInp.val() || '').toString().trim();
            }
        });
        var json = JSON.stringify(selectedComplaintItems.map(function(item) {
            return {
                term:       item.term,
                concept_id: item.concept_id || '',
                source:     item.source     || '',
                hierarchy:  item.hierarchy  || '',
                frequency:  item.frequency  || '',
                severity:   item.severity   || '',
                duration:   item.duration   || '',
                date:       item.date       || ''
            };
        }));
        $('#complaint_snomed_json').val(json);
        $('#complaints').val(selectedComplaintItems.map(function(item) {
            return (item.term || '').toString().trim();
        }).filter(function(term) {
            return term !== '';
        }).join(', '));
        // Keep first-complaint data in legacy hidden fields for payload compatibility
        var first = selectedComplaintItems[0];
        $('#complaint_duration_days').val(first ? (first.duration || '') : '');
        $('#complaint_severity').val(first ? (first.severity || '') : '');
    }

    function renderComplaintTable() {
        var $tbody = $('#complaint_tbody');
        $tbody.empty();

        selectedComplaintItems.forEach(function(item, idx) {
            var isSnomed = !!(item.concept_id);
            var $tr = $('<tr>').attr('data-idx', idx);

            // # column
            $tr.append($('<td class="text-center text-muted" style="font-size:.75rem">').text(idx + 1));

            // Complaint name — editable input (SNOMED = blue, local = default)
            var titleText = item.concept_id ? 'SNOMED: ' + item.concept_id : '';
            var $nameInput = $('<input type="text" class="form-control form-control-sm complaint-name-input" autocomplete="off" placeholder="Complaint…">')
                .val(item.term || '')
                .attr('data-idx', idx)
                .attr('title', titleText);
            
            // Apply SNOMED styling if applicable
            if (isSnomed) {
                $nameInput.css({ color: '#0d6efd', fontWeight: '600' });
            }
            
            $tr.append($('<td class="p-1">').append($nameInput));

            // Frequency input
            $tr.append(
                $('<td class="p-1">').append(
                    $('<input type="text" class="form-control form-control-sm complaint-freq-input" autocomplete="off" placeholder="daily…">')
                        .val(item.frequency || '').attr('data-idx', idx)
                )
            );

            // Severity input
            $tr.append(
                $('<td class="p-1">').append(
                    $('<input type="text" class="form-control form-control-sm complaint-sev-input" autocomplete="off" placeholder="mild…">')
                        .val(item.severity || '').attr('data-idx', idx)
                )
            );

            // Duration input
            $tr.append(
                $('<td class="p-1">').append(
                    $('<input type="text" class="form-control form-control-sm complaint-dur-input" autocomplete="off" placeholder="2 days…">')
                        .val(item.duration || '').attr('data-idx', idx)
                )
            );

            // Date input
            $tr.append(
                $('<td class="p-1">').append(
                    $('<input type="date" class="form-control form-control-sm complaint-date-input">')
                        .val(item.date || '').attr('data-idx', idx)
                )
            );

            // Action column: Update button (green square) + Remove button (red square)
            var $tdAction = $('<td class="p-1 text-center text-nowrap">');
            var $updateBtn = $('<button type="button" class="btn btn-sm btn-outline-success btn-update-opd-complaint p-0 me-1" title="Save / Update this complaint" style="width:26px;height:26px;line-height:24px;font-size:.88rem;">')
                .attr('data-idx', idx)
                .html('<i class="bi bi-arrow-repeat"></i>');
            var $removeBtn = $('<button type="button" class="btn btn-sm btn-outline-danger btn-remove-complaint p-0" title="Remove this complaint" style="width:26px;height:26px;line-height:24px;font-size:.88rem;">')
                .attr('data-idx', idx)
                .html('<i class="bi bi-trash"></i>');
            $tdAction.append($updateBtn).append($removeBtn);
            $tr.append($tdAction);

            $tbody.append($tr);
        });

        syncComplaintSnomedJson();
    }
    // backward-compat alias so existing call sites keep working
    var renderComplaintChips = renderComplaintTable;

    function addComplaintItem(row) {
        var term = ((row && row.name) || (row && row.term) || '').toString().trim();
        if (!term) {
            return false;
        }

        var conceptId = ((row && row.concept_id) || '').toString().trim();
        var source    = ((row && row.source) || (conceptId ? 'snomed' : 'local')).toString();
        var hierarchy = ((row && row.hierarchy) || '').toString();

        // Deduplicate by normalized term (case-insensitive)
        var newKey = complaintTextKey(term);
        var exists = selectedComplaintItems.some(function(item) {
            return complaintTextKey(item.term) === newKey;
        });
        if (exists) {
            return false;
        }

        selectedComplaintItems.push({ term: term, concept_id: conceptId, source: source, hierarchy: hierarchy,
            frequency: '', severity: '', duration: '', date: '' });
        var newIdx = selectedComplaintItems.length - 1;
        renderComplaintTable();
        appendComplaintToTextarea(term);
        refreshCounters();
        markDirty('Complaint added');
        // Focus the new row's Frequency input
        setTimeout(function() {
            $('#complaint_tbody').find('.complaint-freq-input[data-idx="' + newIdx + '"]').trigger('focus');
        }, 60);
        return true;
    }

    // ─── Per-complaint inline editor — stubs (table replaced the panel) ─────
    function openComplaintInlineEditor(idx) {
        setTimeout(function() {
            $('#complaint_tbody').find('.complaint-freq-input[data-idx="' + idx + '"]').trigger('focus');
        }, 60);
    }
    function closeComplaintInlineEditor() { /* no-op: table is always visible */ }
    function saveActiveComplaintDetail()  { /* no-op: table inputs save on blur */ }
    $('#btn_complaint_detail_done').on('click', function() { /* no-op */ });

    // ─── Helper: position a fixed dropdown below an input ────────────────────
    function _positionDd($dd, $input) {
        var r = $input[0].getBoundingClientRect();
        $dd.css({ top: (r.bottom + 2) + 'px', left: r.left + 'px', width: Math.max(r.width, 160) + 'px' });
    }

    // ─── Smart Duration dropdown ──────────────────────────────────────────────
    var _DURATION_UNITS = ['hours', 'days', 'weeks', 'months', 'years'];

    function getDurationSuggestions(input) {
        input = (input || '').toString().trim();
        var numMatch = input.match(/^(\d+\.?\d*)\s*(.*)/);
        if (numMatch) {
            var n = numMatch[1], unitHint = (numMatch[2] || '').trim().toLowerCase();
            return _DURATION_UNITS
                .filter(function(u) { return !unitHint || u.startsWith(unitHint); })
                .map(function(u) { return n + ' ' + u; });
        }
        if (!input) {
            return ['1 day', '2 days', '3 days', '1 week', '2 weeks', '1 month', '3 months'];
        }
        return ['1 day','2 days','3 days','5 days','1 week','2 weeks','3 weeks','1 month','2 months','3 months','6 months','1 year']
            .filter(function(s) { return s.indexOf(input.toLowerCase()) !== -1; });
    }

    function highlightSmartDdItem($dd, idx) {
        var $items = $dd.find('.smart-dd-item');
        $items.css({ background: '', color: '', fontWeight: '' });
        if (idx >= 0 && idx < $items.length) {
            $items.eq(idx).css({ background: '#0d6efd', color: '#ffffff', fontWeight: '600' });
        }
    }

    function buildSmartDdItem(text, onSelect) {
        return $('<div class="px-3 py-2 border-bottom smart-dd-item" style="cursor:pointer;font-size:.875rem"></div>')
            .text(text)
            .on('mouseenter', function() {
                highlightSmartDdItem($(this).parent(), $(this).index());
            })
            .on('mouseleave', function() {
                $(this).css({ background: '', color: '', fontWeight: '' });
            })
            .on('mousedown', function(e) { e.preventDefault(); })
            .on('click', function() { onSelect(text); });
    }

    // ─── Complaint Name: event delegation with autosearch for editing complaint text ──────────
    var _opdRowComplaintDdIdx = -1;
    var _opdRowComplaintSearchTimer = null;
    var _opdRowComplaintSearchCache = {};

    function highlightOpdRowComplaintItem(idx) {
        var $dd = $('#opd_row_complaint_dd');
        var $items = $dd.find('.opd-row-complaint-item');
        $items.each(function() {
            var $el = $(this);
            $el.css({ background: '', borderLeft: '' });
            var $lbl = $el.find('.opd-row-complaint-label');
            $lbl.css('color', $lbl.attr('data-default-color') || '#212529');
            $el.find('.opd-row-complaint-sub').removeClass('text-white-50').addClass('text-muted');
        });
        if (!$items.length || idx < 0 || idx >= $items.length) {
            _opdRowComplaintDdIdx = -1;
            return;
        }
        _opdRowComplaintDdIdx = idx;
        var $target = $items.eq(idx);
        $target.css({ background: '#0d6efd', borderLeft: '4px solid #084298' });
        $target.find('.opd-row-complaint-label').css('color', '#ffffff');
        $target.find('.opd-row-complaint-sub').removeClass('text-muted').addClass('text-white-50');
    }

    function renderOpdRowComplaintDropdown(rows, $inp, idx) {
        var $dd = $('#opd_row_complaint_dd').empty();
        _opdRowComplaintDdIdx = -1;
        if (!rows || !rows.length) {
            $dd.append('<div class="px-3 py-2 text-muted small">No matching complaints found</div>');
            _positionDd($dd, $inp);
            $dd.show();
            return;
        }

        rows.forEach(function(row, itemIdx) {
            var term = ((row.name || row.term) || '').toString();
            var conceptId = (row.concept_id || '').toString();
            var source = (row.source || (conceptId ? 'snomed' : 'local')).toString();
            var hierarchy = (row.hierarchy || '').toString();
            var isSnomed = source === 'snomed';
            var nameColor = isSnomed ? '#0d6efd' : '#212529';

            var $item = $('<div class="px-3 py-2 border-bottom opd-row-complaint-item" data-idx="' + itemIdx + '" style="cursor:pointer;font-size:.85rem;line-height:1.3;transition:background .1s"></div>');
            $item.append($('<div class="fw-semibold text-truncate opd-row-complaint-label" data-default-color="' + nameColor + '" style="color:' + nameColor + '">').text(term));
            if (isSnomed && hierarchy) {
                $item.append($('<div class="text-muted opd-row-complaint-sub" style="font-size:.72rem">').text(hierarchy));
            }

            $item.on('mouseenter', function() { highlightOpdRowComplaintItem(itemIdx); })
                 .on('mouseleave', function() { highlightOpdRowComplaintItem(-1); })
                 .on('mousedown', function(e) { e.preventDefault(); })
                 .on('click', function() {
                     $inp.val(term);
                     if (isSnomed) {
                         $inp.css({ color: '#0d6efd', fontWeight: '600' });
                     } else {
                         $inp.css({ color: '', fontWeight: '' });
                     }
                     if (idx >= 0 && idx < selectedComplaintItems.length) {
                         selectedComplaintItems[idx].term = term;
                         selectedComplaintItems[idx].concept_id = conceptId;
                         selectedComplaintItems[idx].source = source;
                         selectedComplaintItems[idx].hierarchy = hierarchy;
                         syncComplaintSnomedJson();
                         markDirty('Complaint updated');
                     }
                     $dd.hide().empty();
                     _opdRowComplaintDdIdx = -1;
                     $inp.closest('tr').find('.complaint-freq-input').trigger('focus');
                 });

            $dd.append($item);
        });

        _positionDd($dd, $inp);
        $dd.show();
    }

    $(document).on('input focus', '.complaint-name-input', function(e) {
        var $inp = $(this);
        var q = ($inp.val() || '').trim();
        var idx = parseInt($inp.attr('data-idx'), 10);

        if (idx >= 0 && idx < selectedComplaintItems.length) {
            selectedComplaintItems[idx].term = $inp.val();
            syncComplaintSnomedJson();
        }

        if (q.length < 1) {
            $('#opd_row_complaint_dd').hide().empty();
            _opdRowComplaintDdIdx = -1;
            return;
        }

        var cacheKey = q.toUpperCase();
        if (_opdRowComplaintSearchCache[cacheKey]) {
            renderOpdRowComplaintDropdown(_opdRowComplaintSearchCache[cacheKey], $inp, idx);
            return;
        }

        if (_opdRowComplaintSearchTimer) clearTimeout(_opdRowComplaintSearchTimer);
        _opdRowComplaintSearchTimer = setTimeout(function() {
            if (!$inp.is(':focus')) return;
            apiGet('<?= base_url('Opd_prescription/complaints_search') ?>?q=' + encodeURIComponent(q), function(data) {
                if (!$inp.is(':focus')) return;
                var rows = data.rows || [];
                _opdRowComplaintSearchCache[cacheKey] = rows;
                renderOpdRowComplaintDropdown(rows, $inp, idx);
            });
        }, 220);
    });

    $(document).on('keydown', '.complaint-name-input', function(e) {
        var $dd = $('#opd_row_complaint_dd');
        var $items = $dd.find('.opd-row-complaint-item');
        if (e.key === 'ArrowDown' || e.key === 'ArrowUp') {
            if (!$dd.is(':visible') || !$items.length) return;
            e.preventDefault();
            var nextRowIdx = e.key === 'ArrowDown'
                ? Math.min(_opdRowComplaintDdIdx + 1, $items.length - 1)
                : Math.max(_opdRowComplaintDdIdx - 1, 0);
            highlightOpdRowComplaintItem(nextRowIdx);
        } else if (e.key === 'Enter') {
            if ($dd.is(':visible') && _opdRowComplaintDdIdx >= 0 && _opdRowComplaintDdIdx < $items.length) {
                e.preventDefault();
                $items.eq(_opdRowComplaintDdIdx).trigger('click');
            } else {
                $(this).closest('tr').find('.complaint-freq-input').trigger('focus');
            }
            $dd.hide();
            _opdRowComplaintDdIdx = -1;
        } else if (e.key === 'Escape') {
            $dd.hide();
            _opdRowComplaintDdIdx = -1;
        }
    });

    $(document).on('blur', '.complaint-name-input', function() {
        var idx = parseInt($(this).attr('data-idx'), 10);
        if (idx >= 0 && idx < selectedComplaintItems.length) {
            selectedComplaintItems[idx].term = ($(this).val() || '').trim();
            syncComplaintSnomedJson();
            markDirty('Complaint name updated');
        }
        setTimeout(function() {
            $('#opd_row_complaint_dd').hide();
            _opdRowComplaintDdIdx = -1;
        }, 200);
    });

    // ─── Frequency: event delegation on table rows ────────────────────
    var _FREQUENCY_OPTIONS = ['daily', 'twice daily', 'weekly', 'intermittent', 'continuous', 'occasional'];

    var _freqDdIdx = -1;

    $(document).on('input focus', '.complaint-freq-input', function(e) {
        if (e && e.type === 'input') {
            var idxInp = parseInt($(this).attr('data-idx'), 10);
            if (!isNaN(idxInp) && idxInp >= 0 && idxInp < selectedComplaintItems.length) {
                selectedComplaintItems[idxInp].frequency = ($(this).val() || '').trim();
                syncComplaintSnomedJson();
                markDirty('Complaint detail updated');
                scheduleAutoSave();
            }
        }
        _freqDdIdx = -1;
        var $inp = $(this);
        var q    = ($inp.val() || '').trim().toLowerCase();
        var sugs = q ? _FREQUENCY_OPTIONS.filter(function(s) { return s.indexOf(q) !== -1; }) : _FREQUENCY_OPTIONS;
        var idx  = parseInt($inp.attr('data-idx'), 10);
        $('#_freq_dd').remove();
        if (!sugs.length) { return; }
        var $dd = $('<div style="position:fixed;z-index:1095;min-width:160px;background:#fff;border:1px solid #dee2e6;border-radius:.375rem;box-shadow:0 4px 12px rgba(0,0,0,.12);max-height:180px;overflow-y:auto;" id="_freq_dd"></div>');
        sugs.forEach(function(s) {
            $dd.append(buildSmartDdItem(s, function(val) {
                $inp.val(val);
                if (idx >= 0 && idx < selectedComplaintItems.length) {
                    selectedComplaintItems[idx].frequency = val;
                    syncComplaintSnomedJson();
                    markDirty('Complaint detail updated');
                    scheduleAutoSave();
                    syncComplaintSnomedJson();
                }
                $('#_freq_dd').remove();
                _freqDdIdx = -1;
                $inp.closest('tr').find('.complaint-sev-input').trigger('focus');
            }));
        });
        var r = $inp[0].getBoundingClientRect();
        $dd.css({ top: (r.bottom + 2) + 'px', left: r.left + 'px', width: Math.max(r.width, 160) + 'px' });
        $('body').append($dd);
    });
    $(document).on('keydown', '.complaint-freq-input', function(e) {
        var $dd = $('#_freq_dd');
        var $items = $dd.find('div');
        if ($dd.is(':visible') && (e.key === 'ArrowDown' || e.key === 'ArrowUp')) {
            e.preventDefault();
            _freqDdIdx = e.key === 'ArrowDown' ? Math.min(_freqDdIdx + 1, $items.length - 1) : Math.max(_freqDdIdx - 1, 0);
            highlightSmartDdItem($dd, _freqDdIdx);
            return;
        }
        if (e.key === 'Enter') {
            e.preventDefault();
            if ($dd.is(':visible') && _freqDdIdx >= 0 && _freqDdIdx < $items.length) {
                $items.eq(_freqDdIdx).trigger('click');
            } else {
                $('#_freq_dd').remove(); _freqDdIdx = -1;
                $(this).closest('tr').find('.complaint-sev-input').trigger('focus');
            }
            return;
        }
        if (e.key === 'Escape') { $('#_freq_dd').remove(); _freqDdIdx = -1; }
    });
    $(document).on('blur', '.complaint-freq-input', function() {
        var idx = parseInt($(this).attr('data-idx'), 10);
        if (idx >= 0 && idx < selectedComplaintItems.length) {
            selectedComplaintItems[idx].frequency = ($(this).val() || '').trim();
            syncComplaintSnomedJson();
            markDirty('Complaint detail updated');
            scheduleAutoSave();
            syncComplaintSnomedJson();
        }
        setTimeout(function() { $('#_freq_dd').remove(); }, 150);
    });
    $(document).on('click', function(e) {
        if (!$(e.target).closest('.complaint-name-input, #opd_row_complaint_dd').length) {
            $('#opd_row_complaint_dd').hide();
        }
        if (!$(e.target).closest('.complaint-freq-input, #_freq_dd').length) {
            $('#_freq_dd').remove();
        }
    });

    // Date input save
    $(document).on('change', '.complaint-date-input', function() {
        var idx = parseInt($(this).attr('data-idx'), 10);
        if (idx >= 0 && idx < selectedComplaintItems.length) {
            selectedComplaintItems[idx].date = ($(this).val() || '').trim();
            syncComplaintSnomedJson();
            markDirty('Complaint date updated');
        }
    });

    // ─── Duration: event delegation on table rows ────────────────────────────
    $(document).on('input focus', '.complaint-dur-input', function(e) {
        if (e && e.type === 'input') {
            var idxInp = parseInt($(this).attr('data-idx'), 10);
            if (!isNaN(idxInp) && idxInp >= 0 && idxInp < selectedComplaintItems.length) {
                selectedComplaintItems[idxInp].duration = ($(this).val() || '').trim();
                syncComplaintSnomedJson();
                markDirty('Complaint detail updated');
                scheduleAutoSave();
            }
        }
        _durDdIdx = -1;
        var $inp = $(this);
        var sugs = getDurationSuggestions($inp.val());
        var idx  = parseInt($inp.attr('data-idx'), 10);
        var $dd  = $('#complaint_dur_dd').empty();
        if (!sugs.length) { $dd.hide(); return; }
        sugs.forEach(function(s) {
            $dd.append(buildSmartDdItem(s, function(val) {
                $inp.val(val);
                if (idx >= 0 && idx < selectedComplaintItems.length) {
                    selectedComplaintItems[idx].duration = val;
                    syncComplaintSnomedJson();
                    markDirty('Complaint detail updated');
                    scheduleAutoSave();
                    syncComplaintSnomedJson();
                }
                $dd.hide().empty();
                // Done with this row — move to lookup for next complaint
                $('#complaint_lookup').val('').trigger('focus');
            }));
        });
        _positionDd($dd, $inp);
        $dd.show();
    });
    $(document).on('blur', '.complaint-dur-input', function() {
        var idx = parseInt($(this).attr('data-idx'), 10);
        if (idx >= 0 && idx < selectedComplaintItems.length) {
            selectedComplaintItems[idx].duration = ($(this).val() || '').trim();
            syncComplaintSnomedJson();
            markDirty('Complaint detail updated');
        }
        setTimeout(function() { $('#complaint_dur_dd').hide(); _durDdIdx = -1; }, 150);
    });
    $(document).on('keydown', '.complaint-dur-input', function(e) {
        var $dd = $('#complaint_dur_dd');
        var $items = $dd.find('div');
        if ($dd.is(':visible') && (e.key === 'ArrowDown' || e.key === 'ArrowUp')) {
            e.preventDefault();
            _durDdIdx = e.key === 'ArrowDown' ? Math.min(_durDdIdx + 1, $items.length - 1) : Math.max(_durDdIdx - 1, 0);
            highlightSmartDdItem($dd, _durDdIdx);
            return;
        }
        if (e.key === 'Enter') {
            e.preventDefault();
            if ($dd.is(':visible') && _durDdIdx >= 0 && _durDdIdx < $items.length) {
                $items.eq(_durDdIdx).trigger('click');
            } else {
                // Done with this row — move to lookup for next complaint
                $('#complaint_lookup').val('').trigger('focus');
            }
            _durDdIdx = -1;
        }
        if (e.key === 'Escape') { $dd.hide(); _durDdIdx = -1; }
        if (e.key === 'Tab')    { /* natural tab moves to sev input */ }
    });

    // ─── Severity: event delegation on table rows ────────────────────────────
    var _SEVERITY_OPTIONS = ['mild', 'moderate', 'severe', 'profound'];

    function getSeveritySuggestions(input) {
        var q = (input || '').toString().trim().toLowerCase();
        if (!q) return _SEVERITY_OPTIONS;
        return _SEVERITY_OPTIONS.filter(function(s) { return s.startsWith(q); });
    }

    $(document).on('input focus', '.complaint-sev-input', function(e) {
        if (e && e.type === 'input') {
            var idxInp = parseInt($(this).attr('data-idx'), 10);
            if (!isNaN(idxInp) && idxInp >= 0 && idxInp < selectedComplaintItems.length) {
                selectedComplaintItems[idxInp].severity = ($(this).val() || '').trim();
                syncComplaintSnomedJson();
                markDirty('Complaint detail updated');
                scheduleAutoSave();
            }
        }
        _sevDdIdx = -1;
        var $inp = $(this);
        var sugs = getSeveritySuggestions($inp.val());
        var idx  = parseInt($inp.attr('data-idx'), 10);
        var $dd  = $('#complaint_sev_dd').empty();
        if (!sugs.length) { $dd.hide(); return; }
        sugs.forEach(function(s) {
            $dd.append(buildSmartDdItem(s, function(val) {
                $inp.val(val);
                if (idx >= 0 && idx < selectedComplaintItems.length) {
                    selectedComplaintItems[idx].severity = val;
                    syncComplaintSnomedJson();
                    markDirty('Complaint detail updated');
                    scheduleAutoSave();
                    syncComplaintSnomedJson();
                }
                $dd.hide().empty();
                // Move focus to Duration input in same row
                $inp.closest('tr').find('.complaint-dur-input').trigger('focus');
            }));
        });
        _positionDd($dd, $inp);
        $dd.show();
    });
    $(document).on('blur', '.complaint-sev-input', function() {
        var idx = parseInt($(this).attr('data-idx'), 10);
        if (idx >= 0 && idx < selectedComplaintItems.length) {
            selectedComplaintItems[idx].severity = ($(this).val() || '').trim();
            syncComplaintSnomedJson();
            markDirty('Complaint detail updated');
        }
        setTimeout(function() { $('#complaint_sev_dd').hide(); _sevDdIdx = -1; }, 150);
    });
    $(document).on('keydown', '.complaint-sev-input', function(e) {
        var $dd = $('#complaint_sev_dd');
        var $items = $dd.find('div');
        if ($dd.is(':visible') && (e.key === 'ArrowDown' || e.key === 'ArrowUp')) {
            e.preventDefault();
            _sevDdIdx = e.key === 'ArrowDown' ? Math.min(_sevDdIdx + 1, $items.length - 1) : Math.max(_sevDdIdx - 1, 0);
            highlightSmartDdItem($dd, _sevDdIdx);
            return;
        }
        if (e.key === 'Enter') {
            e.preventDefault();
            if ($dd.is(':visible') && _sevDdIdx >= 0 && _sevDdIdx < $items.length) {
                $items.eq(_sevDdIdx).trigger('click');
            } else {
                $(this).closest('tr').find('.complaint-dur-input').trigger('focus');
            }
            _sevDdIdx = -1;
        }
        if (e.key === 'Escape') { $dd.hide(); _sevDdIdx = -1; }
    });

    function appendComplaintToTextarea(value) {
        var current = ($('#complaints').val() || '').trim();
        if (current === '') {
            $('#complaints').val(value);
            return;
        }
        if (current.toUpperCase().indexOf(value.toUpperCase()) !== -1) {
            return;
        }
        $('#complaints').val(current + ', ' + value);
    }

    // Build the SNOMED dropdown HTML for a result row
    function buildComplaintDropdownItem(row, itemIdx) {
        var term      = ((row.name || row.term) || '').toString();
        var conceptId = (row.concept_id || '').toString();
        var source    = (row.source || '').toString();
        var hierarchy = (row.hierarchy || '').toString();
        var isSnomed  = source === 'snomed';

        var nameColor = isSnomed ? '#0d6efd' : '#212529';

        var $item = $('<div class="px-3 py-2 border-bottom complaint-dd-item" data-idx="' + itemIdx + '" style="cursor:pointer;font-size:.88rem;transition:background .1s"></div>');

        $item.append(
            $('<div class="fw-semibold text-truncate complaint-dd-label" data-default-color="' + nameColor + '" style="color:' + nameColor + '">').text(term)
        );

        if (isSnomed && hierarchy) {
            $item.append(
                $('<span class="text-muted complaint-dd-sub" style="font-size:.72rem">').text(hierarchy)
            );
        }

        $item.data('row', row);

        $item.on('mouseenter', function() {
            _complaintDdIdx = itemIdx;
            _highlightComplaintDdItem($('#complaint_dropdown'), itemIdx);
        }).on('mouseleave', function() {
            _complaintDdIdx = -1;
            _highlightComplaintDdItem($('#complaint_dropdown'), -1);
        }).on('mousedown', function(e) {
            e.preventDefault(); // prevent blur before click registers
        }).on('click', function() {
            addComplaintItem($(this).data('row'));
            $('#complaint_lookup').val('').trigger('focus');
            closeComplaintDropdown();
        });

        return $item;
    }

    function openComplaintDropdown(rows) {
        var $dd = $('#complaint_dropdown');
        $dd.empty();
        $dd.closest('.rx-foldable').addClass('dropdown-open');

        if (!rows || !rows.length) {
            $dd.append('<div class="px-3 py-2 text-muted small">No results found</div>').show();
            return;
        }

        rows.forEach(function(row, idx) {
            $dd.append(buildComplaintDropdownItem(row, idx));
        });
        $dd.show();
    }

    function closeComplaintDropdown() {
        if (_complaintSearchTimer) { clearTimeout(_complaintSearchTimer); _complaintSearchTimer = null; }
        var $dd = $('#complaint_dropdown');
        $dd.closest('.rx-foldable').removeClass('dropdown-open');
        $dd.hide().empty();
    }

    $('#complaint_lookup').on('input', function() {
        var q = ($(this).val() || '').trim();
        if (_complaintSearchTimer) {
            clearTimeout(_complaintSearchTimer);
        }
        if (q.length < 1) {
            closeComplaintDropdown();
            return;
        }

        // Check cache
        var cacheKey = q.toUpperCase();
        if (_complaintSearchCache[cacheKey]) {
            openComplaintDropdown(_complaintSearchCache[cacheKey]);
            return;
        }

        _complaintSearchTimer = setTimeout(function() {
            if (!$('#complaint_lookup').is(':focus')) { return; }
            apiGet('<?= base_url('Opd_prescription/complaints_search') ?>?q=' + encodeURIComponent(q), function(data) {
                if (!$('#complaint_lookup').is(':focus')) { return; }
                var rows = data.rows || [];
                _complaintSearchCache[cacheKey] = rows;
                openComplaintDropdown(rows);
            });
        }, 260);
    });

    // Close dropdowns when clicking outside
    $(document).on('click', function(e) {
        if (!$(e.target).closest('#rx_sec_complaints .input-group, #complaint_dropdown').length) {
            closeComplaintDropdown();
        }
        if (!$(e.target).closest('.complaint-dur-input, #complaint_dur_dd').length) {
            $('#complaint_dur_dd').hide(); _durDdIdx = -1;
        }
        if (!$(e.target).closest('.complaint-sev-input, #complaint_sev_dd').length) {
            $('#complaint_sev_dd').hide(); _sevDdIdx = -1;
        }
    });

    // Keyboard navigation for complaint dropdown
    var _complaintDdIdx = -1;
    function _highlightComplaintDdItem($dd, idx) {
        var $items = $dd.find('.complaint-dd-item');
        $items.each(function() {
            var $el = $(this);
            $el.css({ background: '', borderLeft: '' }).removeClass('active-dd-item');
            var $lbl = $el.find('.complaint-dd-label');
            $lbl.css('color', $lbl.attr('data-default-color') || '#212529');
            $el.find('.complaint-dd-sub').removeClass('text-white-50').addClass('text-muted');
        });
        if (idx >= 0 && idx < $items.length) {
            var $target = $items.eq(idx);
            $target.css({ background: '#0d6efd', borderLeft: '4px solid #084298' }).addClass('active-dd-item');
            $target.find('.complaint-dd-label').css('color', '#ffffff');
            $target.find('.complaint-dd-sub').removeClass('text-muted').addClass('text-white-50');
            var container = $dd[0];
            var elem = $target[0];
            if (container && elem) {
                var cTop = container.scrollTop;
                var cBottom = cTop + container.clientHeight;
                var eTop = elem.offsetTop;
                var eBottom = eTop + elem.offsetHeight;
                if (eTop < cTop) {
                    container.scrollTop = eTop;
                } else if (eBottom > cBottom) {
                    container.scrollTop = eBottom - container.clientHeight;
                }
            }
        }
    }
    $('#complaint_lookup').on('keydown', function(e) {
        var $dd = $('#complaint_dropdown');
        var $items = $dd.find('.complaint-dd-item');
        if (e.key === 'ArrowDown' || e.key === 'ArrowUp') {
            if (!$dd.is(':visible')) { return; }
            e.preventDefault();
            _complaintDdIdx = e.key === 'ArrowDown'
                ? Math.min(_complaintDdIdx + 1, $items.length - 1)
                : Math.max(_complaintDdIdx - 1, 0);
            _highlightComplaintDdItem($dd, _complaintDdIdx);
        } else if (e.key === 'Escape') {
            _complaintDdIdx = -1;
            closeComplaintDropdown();
        } else if (e.key === 'Enter') {
            e.preventDefault();
            // Pick dropdown item only when user explicitly arrow-keyed to one
            if ($dd.is(':visible') && _complaintDdIdx >= 0 && _complaintDdIdx < $items.length) {
                $items.eq(_complaintDdIdx).trigger('click');
            } else {
                // Add whatever is typed as free text
                var val = ($(this).val() || '').trim();
                if (val) {
                    addComplaintItem({ name: val, concept_id: '', source: 'local', hierarchy: '' });
                    $(this).val('');
                    closeComplaintDropdown();
                }
            }
            _complaintDdIdx = -1;
        }
    });

    // Close complaint dropdown when focus leaves the input (Tab, click away, etc.)
    $('#complaint_lookup').on('blur', function() {
        setTimeout(function() {
            if ($('#complaint_lookup').is(':focus')) { return; }
            closeComplaintDropdown();
        }, 200);
    });

    // Reset index when dropdown opens
    var _origOpenComplaintDropdown = openComplaintDropdown;
    openComplaintDropdown = function(rows) {
        _complaintDdIdx = -1;
        _origOpenComplaintDropdown(rows);
    };

    $(document).on('click', '.btn-remove-complaint', function() {
        var idx = parseInt($(this).attr('data-idx'), 10);
        if (isNaN(idx) || idx < 0 || idx >= selectedComplaintItems.length) {
            return;
        }
        selectedComplaintItems.splice(idx, 1);
        renderComplaintChips();
        syncComplaintSnomedJson();
        markDirty('Complaint removed');
        savePrescription(true);
    });

    $(document).on('click', '.btn-update-opd-complaint', function() {
        var $btn = $(this);
        var idx = parseInt($btn.attr('data-idx'), 10);
        var item = selectedComplaintItems[idx];
        if (!item) return;

        var $tr = $('#complaint_tbody tr[data-idx="' + idx + '"]');
        if ($tr.length) {
            item.term = ($tr.find('.complaint-name-input').val() || '').trim();
            item.frequency = ($tr.find('.complaint-freq-input').val() || '').trim();
            item.severity = ($tr.find('.complaint-sev-input').val() || '').trim();
            item.duration = ($tr.find('.complaint-dur-input').val() || '').trim();
            item.date = ($tr.find('.complaint-date-input').val() || '').trim();
        }

        if (!item.term) {
            setStatus('error', 'Please enter a complaint name');
            $tr.find('.complaint-name-input').trigger('focus');
            return;
        }

        syncComplaintSnomedJson();
        markDirty('Complaint updated');

        var origHtml = '<i class="bi bi-arrow-repeat"></i>';
        $btn.prop('disabled', true).html('<i class="bi bi-arrow-repeat spin"></i>');
        savePrescription(false, function(ok) {
            $btn.prop('disabled', false);
            if (ok) {
                $btn.removeClass('btn-outline-success').addClass('btn-success').html('<i class="bi bi-check-lg text-white"></i>');
                setTimeout(function() {
                    $btn.removeClass('btn-success').addClass('btn-outline-success').html(origHtml);
                }, 1200);
            } else {
                $btn.html(origHtml);
            }
        });
    });

    $(document).on('click', '#btn_opd_add_complaint', function() {
        var inputVal = ($('#complaint_lookup').val() || '').trim();
        if (inputVal === '') {
            $('#complaint_lookup').trigger('focus');
            return;
        }
        addComplaintItem({ term: inputVal, source: 'local' });
        $('#complaint_lookup').val('');
        closeComplaintDropdown();
    });

    function renderOpdRecentChips() {
        var $box = $('#opd_recent_complaint_chips');
        if (!$box.length) return;
        var commonComplaints = [
            'Fever', 'Cough', 'Abdominal Pain', 'Chest Pain', 'Breathlessness',
            'Headache', 'Vomiting', 'Loose Stools', 'Giddiness', 'Weakness'
        ];
        $box.empty();
        commonComplaints.forEach(function(item) {
            var $chip = $('<button type="button" class="btn btn-xs btn-outline-secondary py-0 px-2 rounded-pill me-1 mb-1" style="font-size:.78rem;"></button>')
                .text('+ ' + item)
                .on('click', function() {
                    var exists = selectedComplaintItems.some(function(c) {
                        return complaintTextKey(c.term) === complaintTextKey(item);
                    });
                    if (exists) {
                        setStatus('muted', '"' + item + '" already added');
                        return;
                    }
                    addComplaintItem({ term: item, source: 'local' });
                });
            $box.append($chip);
        });
    }

    // Init from saved JSON on page load
    (function initComplaintItemsFromSaved() {
        var raw = ($('#complaint_snomed_json').val() || '').toString().trim();
        var seen = {};
        function pushComplaintItem(item) {
            var term = (item && item.term ? item.term : '').toString().trim();
            var key = complaintTextKey(term);
            if (!term || seen[key]) {
                return;
            }
            seen[key] = true;
            selectedComplaintItems.push({
                term:       term,
                concept_id: (item.concept_id || '').toString(),
                source:     (item.source     || '').toString(),
                hierarchy:  (item.hierarchy  || '').toString(),
                frequency:  (item.frequency  || '').toString(),
                severity:   (item.severity   || '').toString(),
                duration:   (item.duration   || '').toString(),
                date:       (item.date       || '').toString()
            });
        }

        if (!raw || raw === '[]' || raw === '') {
            var legacyComplaints = ($('#complaints').val() || '').toString().trim();
            if (legacyComplaints !== '') {
                (legacyComplaints.split(/[,;\n\r]+/) || []).forEach(function(part) {
                    var term = (part || '').toString().trim();
                    if (term && !/^Complaint\s*(Onset|Duration|Severity)\s*:/i.test(term)) {
                        pushComplaintItem({ term: term, source: 'local' });
                    }
                });
            }
            renderComplaintChips();
            renderOpdRecentChips();
            return;
        }
        try {
            var saved = JSON.parse(raw);
            if (Array.isArray(saved)) {
                saved.forEach(function(item) {
                    if (item && item.term) {
                        pushComplaintItem(item);
                    }
                });
            }
        } catch (e) {
            // Ignore malformed JSON; will start fresh
        }
        renderComplaintChips();
        renderOpdRecentChips();
    })();

    // ─── Diagnosis Table ──────────────────────────────────────────────────────
    var selectedDiagnosisItems = [];
    var _diagDurDdIdx = -1;
    var _diagSearchTimer = null;
    var _diagSearchCache = {};

    function syncDiagnosisJson() {
        var json = JSON.stringify(selectedDiagnosisItems.map(function(item) {
            return { term: item.term, concept_id: item.concept_id || '', source: item.source || '', duration: item.duration || '', date: item.date || '' };
        }));
        $('#diagnosis_json').val(json);
        // Reconstruct plain-text diagnosis for backward compat (print templates etc.)
        $('#diagnosis').val(selectedDiagnosisItems.map(function(i) { return (i.term || '').toString().trim(); }).filter(function(term) { return term !== ''; }).join(', '));
    }

    function renderDiagnosisTable() {
        var $tbody = $('#diagnosis_tbody');
        $tbody.empty();

        selectedDiagnosisItems.forEach(function(item, idx) {
            var isSnomed = !!(item.concept_id);
            var $tr = $('<tr>').attr('data-idx', idx);

            // # column
            $tr.append($('<td class="text-center text-muted" style="font-size:.75rem">').text(idx + 1));

            // Diagnosis name — editable input (SNOMED = blue, local = default)
            var titleText = item.concept_id ? 'SNOMED/ICD: ' + item.concept_id : '';
            var $nameInput = $('<input type="text" class="form-control form-control-sm diagnosis-name-input" autocomplete="off" placeholder="Diagnosis…">')
                .val(item.term || '')
                .attr('data-idx', idx)
                .attr('title', titleText);
            
            // Apply SNOMED styling if applicable
            if (isSnomed) {
                $nameInput.css({ color: '#0d6efd', fontWeight: '600' });
            }
            
            $tr.append($('<td class="p-1">').append($nameInput));

            // Duration input
            $tr.append(
                $('<td class="p-1">').append(
                    $('<input type="text" class="form-control form-control-sm diag-dur-input" autocomplete="off" placeholder="1 month…">')
                        .val(item.duration || '').attr('data-idx', idx)
                )
            );

            // Date input
            $tr.append(
                $('<td class="p-1">').append(
                    $('<input type="date" class="form-control form-control-sm diag-date-input">')
                        .val(item.date || '').attr('data-idx', idx)
                )
            );

            // Action column: Update button (green square) + Remove button (red square) — mirrors Complaint
            var $tdAction = $('<td class="p-1 text-center text-nowrap">');
            var $updateBtn = $('<button type="button" class="btn btn-sm btn-outline-success btn-update-opd-diagnosis p-0 me-1" title="Save / Update this diagnosis" style="width:26px;height:26px;line-height:24px;font-size:.88rem;">')
                .attr('data-idx', idx)
                .html('<i class="bi bi-arrow-repeat"></i>');
            var $removeBtn = $('<button type="button" class="btn btn-sm btn-outline-danger btn-remove-diagnosis p-0" title="Remove this diagnosis" style="width:26px;height:26px;line-height:24px;font-size:.88rem;">')
                .attr('data-idx', idx)
                .html('<i class="bi bi-trash"></i>');
            $tdAction.append($updateBtn).append($removeBtn);
            $tr.append($tdAction);

            $tbody.append($tr);
        });

        syncDiagnosisJson();
    }

    function addDiagnosisItem(row) {
        var term = ((row && row.name) || (row && row.term) || '').toString().trim();
        if (!term) return false;

        var conceptId = ((row && (row.snomed_concept_id || row.concept_id)) || '').toString().trim();
        var source    = ((row && row.source) || (conceptId ? 'snomed' : 'local')).toString();

        var newKey = complaintTextKey(term);
        var exists = selectedDiagnosisItems.some(function(item) {
            return complaintTextKey(item.term) === newKey;
        });
        if (exists) return false;

        var today = new Date().toISOString().slice(0, 10); // yyyy-mm-dd
        selectedDiagnosisItems.push({ term: term, concept_id: conceptId, source: source, duration: '', date: today });
        var newIdx = selectedDiagnosisItems.length - 1;
        renderDiagnosisTable();
        markDirty('Diagnosis added');
        setTimeout(function() {
            $('#diagnosis_tbody').find('.diag-dur-input[data-idx="' + newIdx + '"]').trigger('focus');
        }, 60);
        return true;
    }

    // ─── Diagnosis Name: event delegation for editing diagnosis text ──────────
    $(document).on('input', '.diagnosis-name-input', function() {
        var idx = parseInt($(this).attr('data-idx'), 10);
        if (idx >= 0 && idx < selectedDiagnosisItems.length) {
            selectedDiagnosisItems[idx].term = ($(this).val() || '').trim();
            syncDiagnosisJson();
        }
    });
    $(document).on('blur', '.diagnosis-name-input', function() {
        var idx = parseInt($(this).attr('data-idx'), 10);
        if (idx >= 0 && idx < selectedDiagnosisItems.length) {
            selectedDiagnosisItems[idx].term = ($(this).val() || '').trim();
            syncDiagnosisJson();
            markDirty('Diagnosis name updated');
        }
    });
    $(document).on('keydown', '.diagnosis-name-input', function(e) {
        if (e.key === 'Enter') {
            e.preventDefault();
            // Move to duration input in same row
            $(this).closest('tr').find('.diag-dur-input').trigger('focus');
        }
    });

    $(document).on('click', '.btn-update-opd-diagnosis', function() {
        var $btn = $(this);
        var idx = parseInt($btn.attr('data-idx'), 10);
        var item = selectedDiagnosisItems[idx];
        if (!item) return;

        var $tr = $('#diagnosis_tbody tr[data-idx="' + idx + '"]');
        if ($tr.length) {
            item.term = ($tr.find('.diagnosis-name-input').val() || '').trim();
            item.duration = ($tr.find('.diag-dur-input').val() || '').trim();
            item.date = ($tr.find('.diag-date-input').val() || '').trim();
        }

        if (!item.term) {
            setStatus('error', 'Please enter a diagnosis name');
            $tr.find('.diagnosis-name-input').trigger('focus');
            return;
        }

        syncDiagnosisJson();
        markDirty('Diagnosis updated');

        var origHtml = '<i class="bi bi-arrow-repeat"></i>';
        $btn.prop('disabled', true).html('<i class="bi bi-arrow-repeat spin"></i>');
        savePrescription(false, function(ok) {
            $btn.prop('disabled', false);
            if (ok) {
                $btn.removeClass('btn-outline-success').addClass('btn-success').html('<i class="bi bi-check-lg text-white"></i>');
                setTimeout(function() {
                    $btn.removeClass('btn-success').addClass('btn-outline-success').html(origHtml);
                }, 1200);
            } else {
                $btn.html(origHtml);
            }
        });
    });

    // Duration delegation for diagnosis table
    $(document).on('input focus', '.diag-dur-input', function() {
        _diagDurDdIdx = -1;
        var $inp = $(this);
        var sugs = getDurationSuggestions($inp.val());
        var idx  = parseInt($inp.attr('data-idx'), 10);
        var $dd  = $('#diagnosis_dur_dd').empty();
        if (!sugs.length) { $dd.hide(); return; }
        sugs.forEach(function(s) {
            $dd.append(buildSmartDdItem(s, function(val) {
                $inp.val(val);
                if (idx >= 0 && idx < selectedDiagnosisItems.length) {
                    selectedDiagnosisItems[idx].duration = val;
                    syncDiagnosisJson();
                }
                $dd.hide().empty();
                // Done with this row — move to lookup for next diagnosis
                $('#diagnosis_lookup').val('').trigger('focus');
            }));
        });
        _positionDd($dd, $inp);
        $dd.show();
    });
    $(document).on('blur', '.diag-dur-input', function() {
        var idx = parseInt($(this).attr('data-idx'), 10);
        if (idx >= 0 && idx < selectedDiagnosisItems.length) {
            selectedDiagnosisItems[idx].duration = ($(this).val() || '').trim();
            syncDiagnosisJson();
            markDirty('Diagnosis detail updated');
        }
        setTimeout(function() { $('#diagnosis_dur_dd').hide(); _diagDurDdIdx = -1; }, 150);
    });
    $(document).on('keydown', '.diag-dur-input', function(e) {
        var $dd = $('#diagnosis_dur_dd');
        var $items = $dd.find('div');
        if ($dd.is(':visible') && (e.key === 'ArrowDown' || e.key === 'ArrowUp')) {
            e.preventDefault();
            _diagDurDdIdx = e.key === 'ArrowDown' ? Math.min(_diagDurDdIdx + 1, $items.length - 1) : Math.max(_diagDurDdIdx - 1, 0);
            highlightSmartDdItem($dd, _diagDurDdIdx);
            return;
        }
        if (e.key === 'Enter') {
            e.preventDefault();
            if ($dd.is(':visible') && _diagDurDdIdx >= 0) { $items.eq(_diagDurDdIdx).trigger('click'); }
            else { $('#diagnosis_lookup').val('').trigger('focus'); }
            _diagDurDdIdx = -1;
        }
        if (e.key === 'Escape') { $dd.hide(); _diagDurDdIdx = -1; }
    });

    // Date change: save and move to lookup
    $(document).on('change', '.diag-date-input', function() {
        var idx = parseInt($(this).attr('data-idx'), 10);
        if (idx >= 0 && idx < selectedDiagnosisItems.length) {
            selectedDiagnosisItems[idx].date = ($(this).val() || '').trim();
            syncDiagnosisJson();
            markDirty('Diagnosis detail updated');
        }
    });
    $(document).on('blur', '.diag-date-input', function() {
        var idx = parseInt($(this).attr('data-idx'), 10);
        if (idx >= 0 && idx < selectedDiagnosisItems.length) {
            selectedDiagnosisItems[idx].date = ($(this).val() || '').trim();
            syncDiagnosisJson();
        }
    });

    // Remove diagnosis row
    $(document).on('click', '.btn-remove-diagnosis', function() {
        var idx = parseInt($(this).attr('data-idx'), 10);
        if (isNaN(idx) || idx < 0 || idx >= selectedDiagnosisItems.length) return;
        selectedDiagnosisItems.splice(idx, 1);
        renderDiagnosisTable();
        markDirty('Diagnosis removed');
    });

    // Diagnosis search dropdown
    var _diagDdIdx = -1;

    function highlightDiagnosisDdItem(idx) {
        var $dd = $('#diagnosis_dropdown');
        var $items = $dd.find('.diagnosis-dd-item');
        $items.each(function() {
            var $el = $(this);
            $el.css({ background: '', borderLeft: '' }).removeClass('active-dd-item');
            var $lbl = $el.find('.diag-dd-label');
            $lbl.css('color', $lbl.attr('data-default-color') || '#212529');
        });
        if (!$items.length || idx < 0 || idx >= $items.length) {
            _diagDdIdx = -1;
            return;
        }
        _diagDdIdx = idx;
        var $target = $items.eq(idx);
        $target.css({ background: '#0d6efd', borderLeft: '4px solid #084298' }).addClass('active-dd-item');
        $target.find('.diag-dd-label').css('color', '#ffffff');

        var container = $dd[0];
        var elem = $target[0];
        if (container && elem) {
            var cTop = container.scrollTop;
            var cBottom = cTop + container.clientHeight;
            var eTop = elem.offsetTop;
            var eBottom = eTop + elem.offsetHeight;
            if (eTop < cTop) {
                container.scrollTop = eTop;
            } else if (eBottom > cBottom) {
                container.scrollTop = eBottom - container.clientHeight;
            }
        }
    }

    function openDiagnosisDropdown(rows) {
        var $dd = $('#diagnosis_dropdown').empty();
        _diagDdIdx = -1;
        $dd.closest('.rx-foldable').addClass('dropdown-open');
        if (!rows || !rows.length) {
            $dd.append('<div class="px-3 py-2 text-muted small">No results found</div>').show();
            return;
        }
        rows.forEach(function(row, idx) {
            var term = (row.name || row.term || '').toString();
            var isSnomed = (row.source || '') === 'snomed' || !!(row.snomed_concept_id);
            var nameColor = isSnomed ? '#0d6efd' : '#212529';
            var $item = $('<div class="px-3 py-2 border-bottom diagnosis-dd-item" data-idx="' + idx + '" style="cursor:pointer;font-size:.88rem;transition:background .1s">');
            $item.append($('<div class="fw-semibold text-truncate diag-dd-label" data-default-color="' + nameColor + '" style="color:' + nameColor + '">').text(term));
            $item.on('mouseenter', function() { highlightDiagnosisDdItem(idx); })
                 .on('mouseleave', function() { highlightDiagnosisDdItem(-1); })
                 .on('mousedown', function(e) { e.preventDefault(); })
                 .on('click', function() {
                     addDiagnosisItem(row);
                     $('#diagnosis_lookup').val('').trigger('focus');
                     $dd.closest('.rx-foldable').removeClass('dropdown-open');
                     $dd.hide().empty();
                     _diagDdIdx = -1;
                 });
            $dd.append($item);
        });
        $dd.show();
    }

    $('#diagnosis_lookup').on('input', function() {
        var q = ($(this).val() || '').trim();
        if (_diagSearchTimer) clearTimeout(_diagSearchTimer);
        if (q.length < 1) { var $dd2=$('#diagnosis_dropdown'); $dd2.closest('.rx-foldable').removeClass('dropdown-open'); $dd2.hide().empty(); _diagDdIdx = -1; return; }
        var cacheKey = q.toUpperCase();
        if (_diagSearchCache[cacheKey]) { openDiagnosisDropdown(_diagSearchCache[cacheKey]); return; }
        _diagSearchTimer = setTimeout(function() {
            if (!$('#diagnosis_lookup').is(':focus')) { return; }
            apiGet('<?= base_url('Opd_prescription/diagnosis_search') ?>?q=' + encodeURIComponent(q), function(data) {
                if (!$('#diagnosis_lookup').is(':focus')) { return; }
                var rows = data.rows || [];
                _diagSearchCache[cacheKey] = rows;
                openDiagnosisDropdown(rows);
            });
        }, 260);
    });

    // Arrow key nav in diagnosis search dropdown
    $('#diagnosis_lookup').on('keydown', function(e) {
        var $dd = $('#diagnosis_dropdown');
        var $items = $dd.find('.diagnosis-dd-item');
        if ($dd.is(':visible') && $items.length && (e.key === 'ArrowDown' || e.key === 'ArrowUp')) {
            e.preventDefault();
            var nextIdx = e.key === 'ArrowDown'
                ? (_diagDdIdx < 0 ? 0 : Math.min(_diagDdIdx + 1, $items.length - 1))
                : (_diagDdIdx <= 0 ? 0 : _diagDdIdx - 1);
            highlightDiagnosisDdItem(nextIdx);
            return;
        }
        if (e.key === 'Enter') {
            e.preventDefault();
            // Pick dropdown item only when user explicitly arrow-keyed to one
            if ($dd.is(':visible') && _diagDdIdx >= 0 && _diagDdIdx < $items.length) {
                $items.eq(_diagDdIdx).trigger('click');
            } else {
                // Add whatever is typed as free text
                var val = ($(this).val() || '').trim();
                if (val) {
                    addDiagnosisItem({ name: val, concept_id: '', source: 'local' });
                    $(this).val('');
                    if (_diagSearchTimer) { clearTimeout(_diagSearchTimer); _diagSearchTimer = null; }
                    $dd.closest('.rx-foldable').removeClass('dropdown-open');
                    $dd.hide().empty();
                    _diagDdIdx = -1;
                }
            }
            _diagDdIdx = -1;
        }
        if (e.key === 'Escape') {
            if (_diagSearchTimer) { clearTimeout(_diagSearchTimer); _diagSearchTimer = null; }
            $dd.closest('.rx-foldable').removeClass('dropdown-open');
            $dd.hide().empty();
            _diagDdIdx = -1;
        }
    });
    $('#diagnosis_lookup').on('blur', function() {
        setTimeout(function() {
            if ($('#diagnosis_lookup').is(':focus')) { return; }
            if (_diagSearchTimer) { clearTimeout(_diagSearchTimer); _diagSearchTimer = null; }
            var $dd = $('#diagnosis_dropdown');
            $dd.closest('.rx-foldable').removeClass('dropdown-open');
            $dd.hide().empty();
            _diagDdIdx = -1;
        }, 200);
    });

    // Hide diagnosis dur dd on outside click
    // Close diagnosis dropdown when clicking outside the search area
    $(document).on('click', function(e) {
        if (!$(e.target).closest('#rx_sec_diagnosis tfoot, #diagnosis_dropdown').length) {
            var $dd = $('#diagnosis_dropdown');
            if ($dd.is(':visible')) {
                $dd.closest('.rx-foldable').removeClass('dropdown-open');
                $dd.hide().empty();
                _diagDdIdx = -1;
            }
        }
        if (!$(e.target).closest('.diag-dur-input, #diagnosis_dur_dd').length) {
            $('#diagnosis_dur_dd').hide(); _diagDurDdIdx = -1;
        }
    });

    // Init from saved JSON on page load
    (function initDiagnosisItemsFromSaved() {
        var raw = ($('#diagnosis_json').val() || '').toString().trim();
        var seen = {};
        function pushDiagnosisItem(item) {
            var term = (item && item.term ? item.term : '').toString().trim();
            var key = complaintTextKey(term);
            if (!term || seen[key]) {
                return;
            }
            seen[key] = true;
            selectedDiagnosisItems.push({
                term:       term,
                concept_id: (item.concept_id || '').toString(),
                source:     (item.source     || '').toString(),
                duration:   (item.duration   || '').toString(),
                date:       (item.date       || '').toString()
            });
        }

        if (!raw || raw === '[]') {
            // Try to parse legacy plain text diagnosis field
            var legacy = ($('#diagnosis').val() || '').toString().trim();
            if (legacy) {
                legacy.split(/[,;\n\r]+/).forEach(function(t) {
                    var term = t.trim();
                    if (term) pushDiagnosisItem({ term: term, source: 'local' });
                });
            }
            renderDiagnosisTable();
            return;
        }
        try {
            var saved = JSON.parse(raw);
            if (Array.isArray(saved)) {
                saved.forEach(function(item) {
                    if (item && item.term) {
                        pushDiagnosisItem(item);
                    }
                });
            }
        } catch(e) { /* ignore */ }
        renderDiagnosisTable();
    })();

    // ─── Dose / Strength Smart Autocomplete ──────────────────────────────
    var medDosageHighlightIdx = -1;

    function getDosageCategory(formType, medName) {
        var ft = (formType || '').toString().trim().toUpperCase();
        var mn = (medName || '').toString().trim().toUpperCase();
        if (!ft) {
            if (/\b(TAB|TABLET|TABLETS)\b/i.test(mn)) ft = 'TAB';
            else if (/\b(CAP|CAPSULE|CAPSULES)\b/i.test(mn)) ft = 'CAP';
            else if (/\b(SYP|SYRUP|SUSP|SUSPENSION|SOLN|LIQUID)\b/i.test(mn)) ft = 'SYR';
            else if (/\b(INJ|INJECTION|INFUSION)\b/i.test(mn)) ft = 'INJ';
            else if (/\b(DROP|DROPS|EYE DROP|EAR DROP|NASAL DROP)\b/i.test(mn)) ft = 'DROPS';
            else if (/\b(OINT|OINTMENT|GEL|CREAM|LOTION)\b/i.test(mn)) ft = 'CREAM';
            else if (/\b(INHALER|PUFF|MDI|ROTACAP)\b/i.test(mn)) ft = 'INHALER';
            else if (/\b(RESPULE|RESPULES)\b/i.test(mn)) ft = 'RESPULES';
            else if (/\b(SACHET|GRANULES|POWDER)\b/i.test(mn)) ft = 'SACHET';
        }

        if (ft === 'TAB' || ft === 'TABLET' || ft === 'LOZENGE') return 'tablet';
        if (ft === 'CAP' || ft === 'CAPSULE') return 'capsule';
        if (ft === 'SYR' || ft === 'SUSP' || ft === 'SOLN' || ft === 'SYRUP' || ft === 'SUSPENSION') return 'syrup';
        if (ft.indexOf('DROP') !== -1 || ft === 'DROPS') return 'drops';
        if (ft === 'INHALER') return 'inhaler';
        if (ft === 'RESPULES') return 'respules';
        if (ft.indexOf('SPRAY') !== -1) return 'spray';
        if (ft === 'SACHET' || ft === 'POWDER') return 'sachet';
        if (ft === 'INJ' || ft === 'INFUSION' || ft === 'INJECTION') return 'injection';
        if (['CREAM', 'OINT', 'GEL', 'LOTION', 'SHAMPOO', 'SOAP', 'OIL', 'DUSTING POWDER', 'PAINT', 'PATCH'].indexOf(ft) !== -1) return 'topical';
        if (ft === 'SUPPOSITORY' || ft === 'ENEMA' || ft === 'PESSARY') return 'suppository';
        if (ft === 'GARGLE') return 'gargle';
        return 'general';
    }

    var _DOSAGE_PRESETS_BY_CAT = {
        tablet: ['1 Tab', '1/2 Tab', '2 Tab', '1/4 Tab', '1.5 Tab', '500 mg', '650 mg', '250 mg', '100 mg', '50 mg', '10 mg', '5 mg', '20 mg', '40 mg'],
        capsule: ['1 Cap', '2 Cap', '500 mg', '250 mg', '100 mg', '20 mg', '40 mg', '150 mg', '300 mg'],
        syrup: ['5 ml (1 tsp)', '10 ml (2 tsp)', '2.5 ml (1/2 tsp)', '15 ml (1 tbsp)', '2 ml', '1 ml', '3 ml', '7.5 ml', '1 tsp', '2 tsp', '1 tbsp', '20 ml'],
        drops: ['1 Drop', '2 Drops', '3 Drops', '4 Drops', '1-2 Drops', '2-3 Drops', '0.5 ml', '1 ml'],
        inhaler: ['1 Puff', '2 Puffs', '1-2 Puffs', '3 Puffs'],
        respules: ['1 Respule', '1/2 Respule', '2 Respules', '1 Respule in 2.5 ml Saline'],
        spray: ['1 Spray each nostril', '2 Sprays each nostril', '1 Spray', '2 Sprays'],
        sachet: ['1 Sachet in half glass water', '1 Sachet', '1/2 Sachet', '1 Scoop', '5 g', '10 g', '1 tsp'],
        injection: ['1 Amp', '1 Vial', '1 ml', '2 ml', '5 ml', '10 ml', '100 ml', '500 ml', '100 mg', '250 mg', '500 mg', '1 g', '1000 IU', '5000 IU'],
        topical: ['Apply Thinly', '1 Application', '1 Fingertip Unit (FTU)', 'Apply Generously', '1 Patch', 'Few Drops'],
        suppository: ['1 Suppository', '1 Pessary', '1 Enema'],
        gargle: ['10 ml with warm water', '15 ml with equal parts water', '5 ml', '10 ml'],
        general: ['1 Tab', '1/2 Tab', '2 Tab', '1 Cap', '5 ml (1 tsp)', '10 ml (2 tsp)', '2.5 ml (1/2 tsp)', '500 mg', '650 mg', '250 mg', '1 Puff', '1 Sachet', '1 Drop', '1 Amp']
    };

    function highlightMedDosageItem(idx, updateInput) {
        var $items = $('#med_dosage_dd .med-dosage-dd-item');
        if (!$items.length) return;
        if (idx < 0) idx = 0;
        if (idx >= $items.length) idx = $items.length - 1;
        medDosageHighlightIdx = idx;

        $items.css({ 'background': '', 'color': '', 'font-weight': '' }).removeClass('active-dd-item');
        var $target = $items.eq(medDosageHighlightIdx);
        $target.css({ 'background': '#0d6efd', 'color': '#ffffff', 'font-weight': '600' }).addClass('active-dd-item');

        if (updateInput) {
            var val = $target.text().trim();
            if (val) {
                $('#med_dosage').val(val);
            }
        }

        var container = document.getElementById('med_dosage_dd');
        var elem = $target[0];
        if (container && elem) {
            var cTop = container.scrollTop;
            var cBottom = cTop + container.clientHeight;
            var eTop = elem.offsetTop;
            var eBottom = eTop + elem.offsetHeight;
            if (eTop < cTop) {
                container.scrollTop = eTop;
            } else if (eBottom > cBottom) {
                container.scrollTop = eBottom - container.clientHeight;
            }
        }
    }

    function getMedDosageSuggestions(input) {
        var raw = (input || '').toString().trim();
        var q = raw.toLowerCase();
        var formType = ($('#med_type').val() || '').toString();
        var medName = ($('#med_name').val() || '').toString();
        var cat = getDosageCategory(formType, medName);

        var suggestions = [], seen = {};
        function add(val) {
            if (!val) return;
            var s = val.toString().trim();
            var k = s.toLowerCase();
            if (s && !seen[k]) {
                seen[k] = true;
                suggestions.push(s);
            }
        }

        var isHalf = (q === '1/2' || q === '0.5' || q === 'half' || q === '.5');
        var isQuarter = (q === '1/4' || q === '0.25' || q === '.25');
        var isOneAndHalf = (q === '1.5' || q === '1 1/2');
        var isTwoAndHalf = (q === '2.5' || q === '2 1/2');

        if (isHalf) {
            if (cat === 'tablet') { add('1/2 Tab'); add('1/4 Tab'); add('1 Tab'); }
            else if (cat === 'capsule') { add('1/2 Cap'); add('1 Cap'); }
            else if (cat === 'syrup') { add('2.5 ml (1/2 tsp)'); add('1/2 tsp (2.5 ml)'); add('2.5 ml'); add('5 ml (1 tsp)'); }
            else if (cat === 'sachet') { add('1/2 Sachet'); add('1 Sachet'); }
            else if (cat === 'respules') { add('1/2 Respule'); add('1 Respule'); }
            else if (cat === 'drops') { add('0.5 ml'); add('1 Drop'); }
            else { add('1/2 Tab'); add('2.5 ml (1/2 tsp)'); add('1/2 Sachet'); add('1/2 Cap'); }
        } else if (isQuarter) {
            if (cat === 'tablet') { add('1/4 Tab'); add('1/2 Tab'); }
            else if (cat === 'syrup') { add('1.25 ml (1/4 tsp)'); }
            else { add('1/4 Tab'); }
        } else if (isOneAndHalf) {
            if (cat === 'tablet') { add('1.5 Tab'); }
            else if (cat === 'syrup') { add('7.5 ml (1.5 tsp)'); }
            else { add('1.5 Tab'); add('7.5 ml'); }
        } else if (isTwoAndHalf) {
            if (cat === 'tablet') { add('2.5 Tab'); }
            else if (cat === 'syrup') { add('2.5 ml (1/2 tsp)'); add('12.5 ml'); }
            else { add('2.5 ml'); add('2.5 Tab'); }
        }

        var numMatch = q.match(/^(\d+(?:\.\d+)?)/);
        if (numMatch) {
            var n = parseFloat(numMatch[1]);
            var nStr = numMatch[1];

            if (cat === 'tablet') {
                if (n === 1) {
                    add('1 Tab');
                    add('1/2 Tab');
                    add('1/4 Tab');
                    add('1.5 Tab');
                    add('10 mg');
                    add('100 mg');
                    add('1000 mg (1 g)');
                } else if (n === 2) {
                    add('2 Tab');
                    add('2.5 Tab');
                    add('20 mg');
                    add('200 mg');
                    add('250 mg');
                } else if (n === 3) {
                    add('3 Tab');
                    add('30 mg');
                    add('300 mg');
                } else if (n === 4) {
                    add('4 Tab');
                    add('1/4 Tab');
                    add('40 mg');
                    add('400 mg');
                } else if (n === 5) {
                    add('500 mg');
                    add('50 mg');
                    add('5 mg');
                    add('1/2 Tab');
                    add('5 Tab');
                } else if (n === 6) {
                    add('650 mg');
                    add('60 mg');
                    add('6 Tab');
                } else {
                    if (n < 10) add(nStr + ' Tab');
                    add(nStr + ' mg');
                    add(nStr + ' mcg');
                    add(nStr + ' g');
                }
            } else if (cat === 'capsule') {
                if (n === 1) {
                    add('1 Cap');
                    add('2 Cap');
                    add('100 mg');
                    add('150 mg');
                    add('10 mg');
                } else if (n === 2) {
                    add('2 Cap');
                    add('20 mg');
                    add('200 mg');
                    add('250 mg');
                } else if (n === 5) {
                    add('500 mg');
                    add('50 mg');
                    add('5 Cap');
                } else {
                    if (n < 10) add(nStr + ' Cap');
                    add(nStr + ' mg');
                    add(nStr + ' mcg');
                }
            } else if (cat === 'syrup') {
                if (n === 1) {
                    add('1 tsp (5 ml)');
                    add('1 tbsp (15 ml)');
                    add('1/2 tsp (2.5 ml)');
                    add('1 ml');
                    add('10 ml (2 tsp)');
                    add('15 ml (1 tbsp)');
                } else if (n === 2) {
                    add('2 ml');
                    add('2.5 ml (1/2 tsp)');
                    add('2 tsp (10 ml)');
                    add('20 ml');
                } else if (n === 3) {
                    add('3 ml');
                    add('3.5 ml');
                    add('30 ml');
                } else if (n === 4) {
                    add('4 ml');
                    add('4.5 ml');
                } else if (n === 5) {
                    add('5 ml (1 tsp)');
                    add('5 ml');
                    add('2.5 ml (1/2 tsp)');
                    add('15 ml (1 tbsp)');
                    add('50 ml');
                } else if (n === 7 || n === 7.5) {
                    add('7.5 ml (1.5 tsp)');
                    add('7 ml');
                } else if (n === 10) {
                    add('10 ml (2 tsp)');
                    add('10 ml');
                } else if (n === 15) {
                    add('15 ml (1 tbsp)');
                    add('15 ml');
                } else if (n === 20) {
                    add('20 ml');
                } else {
                    add(nStr + ' ml');
                    if (n <= 4) add(nStr + ' tsp (' + (n * 5) + ' ml)');
                    if (n <= 2) add(nStr + ' tbsp (' + (n * 15) + ' ml)');
                }
            } else if (cat === 'drops') {
                if (n === 1) {
                    add('1 Drop');
                    add('1-2 Drops');
                    add('0.5 ml');
                    add('1 ml');
                } else if (n === 2) {
                    add('2 Drops');
                    add('2-3 Drops');
                    add('2 ml');
                } else if (n === 3) {
                    add('3 Drops');
                    add('3-4 Drops');
                } else if (n === 4) {
                    add('4 Drops');
                    add('4-5 Drops');
                } else if (n === 5) {
                    add('5 Drops');
                } else {
                    add(n === 1 ? '1 Drop' : (nStr + ' Drops'));
                    add(nStr + ' ml');
                }
            } else if (cat === 'inhaler') {
                if (n === 1) {
                    add('1 Puff');
                    add('2 Puffs');
                    add('1-2 Puffs');
                } else if (n === 2) {
                    add('2 Puffs');
                    add('1-2 Puffs');
                } else {
                    add(n === 1 ? '1 Puff' : (nStr + ' Puffs'));
                }
            } else if (cat === 'respules') {
                if (n === 1) {
                    add('1 Respule');
                    add('1/2 Respule');
                    add('2 Respules');
                    add('1 Respule in 2.5 ml Saline');
                } else {
                    add(n === 1 ? '1 Respule' : (nStr + ' Respules'));
                }
            } else if (cat === 'spray') {
                if (n === 1) {
                    add('1 Spray each nostril');
                    add('2 Sprays each nostril');
                    add('1 Spray');
                    add('2 Sprays');
                } else {
                    add(nStr + ' Sprays each nostril');
                    add(nStr + ' Sprays');
                }
            } else if (cat === 'sachet') {
                if (n === 1) {
                    add('1 Sachet in half glass water');
                    add('1 Sachet');
                    add('1/2 Sachet');
                    add('1 Scoop');
                    add('5 g');
                    add('10 g');
                } else {
                    add(nStr + ' Sachets');
                    add(nStr + ' g');
                }
            } else if (cat === 'injection') {
                if (n === 1) {
                    add('1 Amp');
                    add('1 Vial');
                    add('1 ml');
                    add('10 ml');
                    add('100 ml');
                    add('100 mg');
                    add('1 g');
                    add('1000 IU');
                } else if (n === 2) {
                    add('2 ml');
                    add('2 Amp');
                    add('2 Vial');
                    add('250 mg');
                    add('2 g');
                } else if (n === 5) {
                    add('5 ml');
                    add('500 mg');
                    add('500 ml (IV)');
                    add('5000 IU');
                } else {
                    add(nStr + ' ml');
                    add(nStr + ' Amp');
                    add(nStr + ' Vial');
                    add(nStr + ' mg');
                }
            } else if (cat === 'topical') {
                if (n === 1) {
                    add('1 Application');
                    add('1 Fingertip Unit (FTU)');
                    add('1 Patch');
                    add('Apply Thinly');
                } else {
                    add(nStr + ' Applications');
                    add(nStr + ' Patches');
                }
            } else if (cat === 'suppository') {
                add(nStr + ' Suppository');
                add(nStr + ' Pessary');
                add(nStr + ' Enema');
            } else if (cat === 'gargle') {
                add(nStr + '0 ml in half cup warm water');
                add(nStr + ' ml');
            } else {
                if (n === 1) {
                    add('1 Tab');
                    add('1/2 Tab');
                    add('1 Cap');
                    add('1 tsp (5 ml)');
                    add('1 ml');
                    add('1 Puff');
                    add('1 Sachet');
                    add('1 Drop');
                    add('1 Amp');
                    add('100 mg');
                    add('500 mg');
                } else if (n === 2) {
                    add('2 Tab');
                    add('2 Cap');
                    add('2 tsp (10 ml)');
                    add('2 ml');
                    add('2.5 ml (1/2 tsp)');
                    add('2 Puffs');
                    add('2 Drops');
                    add('250 mg');
                } else if (n === 5) {
                    add('5 ml (1 tsp)');
                    add('500 mg');
                    add('50 mg');
                    add('5 mg');
                    add('5 Drops');
                    add('5 g');
                } else {
                    add(nStr + ' Tab');
                    add(nStr + ' ml');
                    add(nStr + ' mg');
                    add(nStr + ' Cap');
                }
            }
        }

        var presets = _DOSAGE_PRESETS_BY_CAT[cat] || _DOSAGE_PRESETS_BY_CAT.general;
        presets.forEach(function(p) {
            if (!q || p.toLowerCase().indexOf(q) !== -1) {
                add(p);
            }
        });

        if (medicineDoseMasterCache && Array.isArray(medicineDoseMasterCache.dose)) {
            medicineDoseMasterCache.dose.forEach(function(item) {
                var label = (item.label || item.name || '').toString().trim();
                if (label) {
                    if (!q || label.toLowerCase().indexOf(q) !== -1) {
                        add(label);
                    }
                }
            });
        }

        return suggestions.slice(0, 12);
    }

    function renderMedDosageDropdown(sugs) {
        var $dd = $('#med_dosage_dd').empty();
        medDosageHighlightIdx = -1;
        if (!sugs.length) { $dd.hide(); return; }

        sugs.forEach(function(s, idx) {
            var $row = $('<div class="px-3 py-2 border-bottom med-dosage-dd-item" data-idx="' + idx + '" style="cursor:pointer;font-size:.875rem"></div>')
                .text(s);

            $row.on('mouseenter', function() { highlightMedDosageItem(idx); })
                .on('mouseleave', function() { $(this).css('background',''); })
                .on('mousedown', function(e) { e.preventDefault(); })
                .on('click', function() {
                    $('#med_dosage').val(s).trigger('change');
                    $dd.hide().empty();
                    medDosageHighlightIdx = -1;
                    setTimeout(function() { $('#med_freq').focus(); }, 30);
                });

            $dd.append($row);
        });

        $dd.show();
    }

    $('#med_dosage').on('input focus', function() {
        var q = ($(this).val() || '').trim();
        var sugs = getMedDosageSuggestions(q);
        renderMedDosageDropdown(sugs);
    }).on('blur', function() {
        setTimeout(function() { $('#med_dosage_dd').hide(); medDosageHighlightIdx = -1; }, 200);
    }).on('keydown', function(e) {
        var $dd = $('#med_dosage_dd');
        var isVisible = $dd.is(':visible');
        var $items = $('#med_dosage_dd .med-dosage-dd-item');

        if (e.key === 'ArrowDown') {
            if (!isVisible) {
                var sugs = getMedDosageSuggestions(($(this).val() || '').trim());
                renderMedDosageDropdown(sugs);
                highlightMedDosageItem(0, true);
                return;
            }
            e.preventDefault();
            var nextIdx = medDosageHighlightIdx + 1;
            if (nextIdx >= $items.length) nextIdx = 0;
            highlightMedDosageItem(nextIdx, true);
        } else if (e.key === 'ArrowUp') {
            if (!isVisible) return;
            e.preventDefault();
            var prevIdx = medDosageHighlightIdx - 1;
            if (prevIdx < 0) prevIdx = $items.length - 1;
            highlightMedDosageItem(prevIdx, true);
        } else if (e.key === 'Enter' || e.key === 'Tab') {
            if (e.key === 'Tab' && e.shiftKey) {
                $dd.hide().empty();
                medDosageHighlightIdx = -1;
                return;
            }
            e.preventDefault();
            if (isVisible && medDosageHighlightIdx >= 0) {
                var $target = $items.eq(medDosageHighlightIdx);
                if ($target.length) {
                    $('#med_dosage').val($target.text().trim()).trigger('change');
                }
            }
            $dd.hide().empty();
            medDosageHighlightIdx = -1;
            setTimeout(function() { $('#med_freq').focus(); }, 30);
        } else if (e.key === 'Escape') {
            $dd.hide().empty();
            medDosageHighlightIdx = -1;
        }
    });

    // ─── Medicine Frequency Smart Autocomplete ──────────────────────────────
    var _FREQ_PRESET_MAP = [
        { code: 'OD', desc: 'Once Daily (1 dose/day)' },
        { code: 'BD', desc: 'Twice Daily (2 doses/day)' },
        { code: 'TDS', desc: 'Thrice Daily (3 doses/day)' },
        { code: 'QID', desc: 'Four Times Daily (4 doses/day)' },
        { code: 'HS', desc: 'At Bedtime / Night' },
        { code: 'SOS', desc: 'As Needed (If Required)' },
        { code: 'STAT', desc: 'Immediately (Single Dose)' },
        { code: 'Q4H', desc: 'Every 4 Hours' },
        { code: 'Q6H', desc: 'Every 6 Hours' },
        { code: 'Q8H', desc: 'Every 8 Hours' },
        { code: 'Q12H', desc: 'Every 12 Hours' },
        { code: 'Weekly', desc: 'Once a Week' },
        { code: 'Alt Day', desc: 'Alternate Days (Every 48 Hours)' }
    ];

    var medFreqHighlightIdx = -1;

    function highlightMedFreqItem(idx, updateInput) {
        var $items = $('#med_freq_dd .med-freq-dd-item');
        if (!$items.length) return;
        if (idx < 0) idx = 0;
        if (idx >= $items.length) idx = $items.length - 1;
        medFreqHighlightIdx = idx;

        $items.css({ 'background': '', 'color': '', 'font-weight': '' }).removeClass('active-dd-item');
        var $target = $items.eq(medFreqHighlightIdx);
        $target.css({ 'background': '#0d6efd', 'color': '#ffffff', 'font-weight': '600' }).addClass('active-dd-item');

        if (updateInput) {
            var val = $target.find('strong').text().trim() || $target.text().trim();
            if (val) {
                $('#med_freq').val(val).trigger('change');
            }
        }

        var container = document.getElementById('med_freq_dd');
        var elem = $target[0];
        if (container && elem) {
            var cTop = container.scrollTop;
            var cBottom = cTop + container.clientHeight;
            var eTop = elem.offsetTop;
            var eBottom = eTop + elem.offsetHeight;
            if (eTop < cTop) {
                container.scrollTop = eTop;
            } else if (eBottom > cBottom) {
                container.scrollTop = eBottom - container.clientHeight;
            }
        }
    }

    function getMedFreqSuggestions(input) {
        var q = (input || '').toString().trim().toLowerCase();
        var suggestions = [], seen = {};

        var numMap = { '1': 'OD', '2': 'BD', '3': 'TDS', '4': 'QID' };
        if (numMap[q]) {
            var targetCode = numMap[q];
            _FREQ_PRESET_MAP.forEach(function(item) {
                if (item.code === targetCode) {
                    seen[item.code] = true;
                    suggestions.push(item);
                }
            });
        }

        _FREQ_PRESET_MAP.forEach(function(item) {
            if (!seen[item.code]) {
                if (!q || item.code.toLowerCase().indexOf(q) !== -1 || item.desc.toLowerCase().indexOf(q) !== -1) {
                    seen[item.code] = true;
                    suggestions.push(item);
                }
            }
        });

        $('#med_freq_master option').each(function() {
            var val = ($(this).val() || '').toString();
            var txt = ($(this).text() || '').toString();
            if (!val) return;
            if (!seen[val]) {
                if (!q || val.toLowerCase().indexOf(q) !== -1 || txt.toLowerCase().indexOf(q) !== -1) {
                    seen[val] = true;
                    suggestions.push({ code: val, desc: txt.indexOf('-') !== -1 ? txt.split('-')[1].trim() : '' });
                }
            }
        });

        return suggestions.slice(0, 14);
    }

    function renderMedFreqDropdown(sugs) {
        var $dd = $('#med_freq_dd').empty();
        medFreqHighlightIdx = -1;
        if (!sugs.length) { $dd.hide(); return; }

        sugs.forEach(function(s, idx) {
            var code = s.code || s;
            var desc = s.desc || '';
            var $row = $('<div class="px-3 py-2 border-bottom d-flex justify-content-between align-items-center med-freq-dd-item" data-idx="' + idx + '" style="cursor:pointer;font-size:.875rem"></div>');
            var labelHtml = '<strong>' + $('<div>').text(code).html() + '</strong>';
            if (desc) {
                labelHtml += ' <span class="text-muted ms-2">(' + $('<div>').text(desc).html() + ')</span>';
            }
            $row.html(labelHtml);

            $row.on('mouseenter', function() { highlightMedFreqItem(idx, false); })
                .on('mouseleave', function() { $(this).css({ 'background': '', 'color': '', 'font-weight': '' }); })
                .on('mousedown', function(e) { e.preventDefault(); })
                .on('click', function() {
                    $('#med_freq').val(code).trigger('change');
                    $dd.hide().empty();
                    medFreqHighlightIdx = -1;
                    setTimeout(function() { $('#med_when').focus(); }, 30);
                });

            $dd.append($row);
        });

        $dd.show();
    }

    $('#med_freq').on('input focus', function() {
        var q = ($(this).val() || '').trim();
        var sugs = getMedFreqSuggestions(q);
        renderMedFreqDropdown(sugs);
    }).on('blur', function() {
        setTimeout(function() { $('#med_freq_dd').hide(); medFreqHighlightIdx = -1; }, 200);
    }).on('keydown', function(e) {
        var $dd = $('#med_freq_dd');
        var isVisible = $dd.is(':visible');
        var $items = $('#med_freq_dd .med-freq-dd-item');

        if (e.key === 'ArrowDown') {
            if (!isVisible) {
                var sugs = getMedFreqSuggestions(($(this).val() || '').trim());
                renderMedFreqDropdown(sugs);
                highlightMedFreqItem(0, true);
                return;
            }
            e.preventDefault();
            var nextIdx = medFreqHighlightIdx < 0 ? 0 : (medFreqHighlightIdx + 1) % $items.length;
            highlightMedFreqItem(nextIdx, true);
        } else if (e.key === 'ArrowUp') {
            if (!isVisible) return;
            e.preventDefault();
            var prevIdx = medFreqHighlightIdx < 0 ? ($items.length - 1) : (medFreqHighlightIdx - 1 + $items.length) % $items.length;
            highlightMedFreqItem(prevIdx, true);
        } else if (e.key === 'Enter' || e.key === 'Tab') {
            if (e.key === 'Tab' && e.shiftKey) {
                $dd.hide().empty();
                medFreqHighlightIdx = -1;
                return;
            }
            e.preventDefault();
            if (isVisible && medFreqHighlightIdx >= 0) {
                var $target = $items.eq(medFreqHighlightIdx);
                if ($target.length) {
                    var code = $target.find('strong').text().trim() || $target.text().trim();
                    $('#med_freq').val(code).trigger('change');
                }
            }
            $dd.hide().empty();
            medFreqHighlightIdx = -1;
            setTimeout(function() { $('#med_when').focus(); }, 30);
        } else if (e.key === 'Escape') {
            $dd.hide().empty();
            medFreqHighlightIdx = -1;
        }
    });

    // ─── Sequential Enter-key Navigation between Formulation, Timing & Route ───
    $('#med_type').on('keydown', function(e) {
        if (e.key === 'Enter') {
            e.preventDefault();
            $('#med_dosage').focus();
        }
    });

    $('#med_when').on('keydown', function(e) {
        if (e.key === 'Enter') {
            e.preventDefault();
            $('#med_where').focus();
        }
    });

    $('#med_where').on('keydown', function(e) {
        if (e.key === 'Enter') {
            e.preventDefault();
            $('#med_days').focus();
        }
    });

    // ─── Duration Smart Autocomplete ──────────────────────────────
    var _DURATION_PRESETS = [
        '1 Day', '2 Days', '3 Days', '4 Days', '5 Days', '6 Days', '7 Days',
        '10 Days', '14 Days', '15 Days', '21 Days', '1 Month', '2 Months', '3 Months'
    ];
    var medDaysHighlightIdx = -1;

    function highlightMedDaysItem(idx, updateInput) {
        var $items = $('#med_days_dd .med-days-dd-item');
        if (!$items.length) return;
        if (idx < 0) idx = 0;
        if (idx >= $items.length) idx = $items.length - 1;
        medDaysHighlightIdx = idx;

        $items.css({ 'background': '', 'color': '', 'font-weight': '' }).removeClass('active-dd-item');
        var $target = $items.eq(medDaysHighlightIdx);
        $target.css({ 'background': '#0d6efd', 'color': '#ffffff', 'font-weight': '600' }).addClass('active-dd-item');

        if (updateInput) {
            var val = $target.text().trim();
            if (val) {
                $('#med_days').val(val);
            }
        }

        var container = document.getElementById('med_days_dd');
        var elem = $target[0];
        if (container && elem) {
            var cTop = container.scrollTop;
            var cBottom = cTop + container.clientHeight;
            var eTop = elem.offsetTop;
            var eBottom = eTop + elem.offsetHeight;
            if (eTop < cTop) {
                container.scrollTop = eTop;
            } else if (eBottom > cBottom) {
                container.scrollTop = eBottom - container.clientHeight;
            }
        }
    }

    function getMedDaysSuggestions(input) {
        var q = (input || '').toString().trim().toLowerCase();
        var suggestions = [], seen = {};

        var numMatch = q.match(/^(\d+)/);
        if (numMatch) {
            var n = parseInt(numMatch[1], 10);
            var unitDays = n === 1 ? '1 Day' : (n + ' Days');
            var unitWeeks = n === 1 ? '1 Week' : (n + ' Weeks');
            var unitMonths = n === 1 ? '1 Month' : (n + ' Months');

            [unitDays, unitWeeks, unitMonths].forEach(function(s) {
                if (!seen[s]) { seen[s] = true; suggestions.push(s); }
            });
        }

        _DURATION_PRESETS.forEach(function(p) {
            if (!q || p.toLowerCase().indexOf(q) !== -1) {
                if (!seen[p]) { seen[p] = true; suggestions.push(p); }
            }
        });

        return suggestions.slice(0, 10);
    }

    function renderMedDaysDropdown(sugs) {
        var $dd = $('#med_days_dd').empty();
        medDaysHighlightIdx = -1;
        if (!sugs.length) { $dd.hide(); return; }

        sugs.forEach(function(s, idx) {
            var $row = $('<div class="px-3 py-2 border-bottom med-days-dd-item" data-idx="' + idx + '" style="cursor:pointer;font-size:.875rem"></div>')
                .text(s);

            $row.on('mouseenter', function() { highlightMedDaysItem(idx); })
                .on('mouseleave', function() { $(this).css('background',''); })
                .on('mousedown', function(e) { e.preventDefault(); })
                .on('click', function() {
                    $('#med_days').val(s).trigger('change');
                    $dd.hide().empty();
                    medDaysHighlightIdx = -1;
                });

            $dd.append($row);
        });

        $dd.show();
    }

    $('#med_days').on('input focus', function() {
        var q = ($(this).val() || '').trim();
        var sugs = getMedDaysSuggestions(q);
        renderMedDaysDropdown(sugs);
    }).on('blur', function() {
        setTimeout(function() { $('#med_days_dd').hide(); medDaysHighlightIdx = -1; }, 200);
    }).on('keydown', function(e) {
        var $dd = $('#med_days_dd');
        var isVisible = $dd.is(':visible');
        var $items = $('#med_days_dd .med-days-dd-item');

        if (e.key === 'ArrowDown') {
            if (!isVisible) {
                var sugs = getMedDaysSuggestions(($(this).val() || '').trim());
                renderMedDaysDropdown(sugs);
                highlightMedDaysItem(0, true);
                return;
            }
            e.preventDefault();
            var nextIdx = medDaysHighlightIdx + 1;
            if (nextIdx >= $items.length) nextIdx = 0;
            highlightMedDaysItem(nextIdx, true);
        } else if (e.key === 'ArrowUp') {
            if (!isVisible) return;
            e.preventDefault();
            var prevIdx = medDaysHighlightIdx - 1;
            if (prevIdx < 0) prevIdx = $items.length - 1;
            highlightMedDaysItem(prevIdx, true);
        } else if (e.key === 'Enter' || e.key === 'Tab') {
            if (e.key === 'Tab' && e.shiftKey) {
                $dd.hide().empty();
                medDaysHighlightIdx = -1;
                return;
            }
            e.preventDefault();
            if (isVisible && medDaysHighlightIdx >= 0) {
                var $target = $items.eq(medDaysHighlightIdx);
                if ($target.length) {
                    $('#med_days').val($target.text().trim()).trigger('change');
                }
            }
            $dd.hide().empty();
            medDaysHighlightIdx = -1;
            setTimeout(function() { $('#med_remark').focus(); }, 30);
        } else if (e.key === 'Escape') {
            $dd.hide().empty();
            medDaysHighlightIdx = -1;
        }
    });

    // ─── Medicine Advice / Remarks Smart Autocomplete ──────────────────────────────
    var _REMARK_PRESETS = [
        'Take with warm water',
        'Take with milk',
        'Avoid sour food and dairy products',
        'Take after meals',
        'Take on an empty stomach early morning',
        'Chew well before swallowing',
        'Dissolve in half glass of water',
        'Apply locally twice daily',
        'Instill 1-2 drops in affected eye',
        'Instill 1-2 drops in affected ear',
        'Use via nebulizer',
        'Store in refrigerator (2-8°C)',
        'Shake well before use',
        'Do not crush or chew tablet',
        'Avoid alcohol while taking this medicine',
        'Complete full course of antibiotics',
        'Avoid heavy and spicy food',
        'Drink plenty of fluids / water'
    ];
    var medRemarkHighlightIdx = -1;

    function highlightMedRemarkItem(idx, updateInput) {
        var $items = $('#med_remark_dd .med-remark-dd-item');
        if (!$items.length) return;
        if (idx < 0) idx = 0;
        if (idx >= $items.length) idx = $items.length - 1;
        medRemarkHighlightIdx = idx;

        $items.css({ 'background': '', 'color': '', 'font-weight': '' }).removeClass('active-dd-item');
        var $target = $items.eq(medRemarkHighlightIdx);
        $target.css({ 'background': '#0d6efd', 'color': '#ffffff', 'font-weight': '600' }).addClass('active-dd-item');

        if (updateInput) {
            var val = $target.text().trim();
            if (val) {
                $('#med_remark').val(val);
            }
        }

        var container = document.getElementById('med_remark_dd');
        var elem = $target[0];
        if (container && elem) {
            var cTop = container.scrollTop;
            var cBottom = cTop + container.clientHeight;
            var eTop = elem.offsetTop;
            var eBottom = eTop + elem.offsetHeight;
            if (eTop < cTop) {
                container.scrollTop = eTop;
            } else if (eBottom > cBottom) {
                container.scrollTop = eBottom - container.clientHeight;
            }
        }
    }

    function getMedRemarkSuggestions(input) {
        var q = (input || '').toString().trim().toLowerCase();
        var suggestions = [];

        _REMARK_PRESETS.forEach(function(p) {
            if (!q || p.toLowerCase().indexOf(q) !== -1) {
                suggestions.push(p);
            }
        });

        return suggestions.slice(0, 10);
    }

    function renderMedRemarkDropdown(sugs) {
        var $dd = $('#med_remark_dd').empty();
        medRemarkHighlightIdx = -1;
        if (!sugs.length) { $dd.hide(); return; }

        sugs.forEach(function(s, idx) {
            var $row = $('<div class="px-3 py-2 border-bottom med-remark-dd-item" data-idx="' + idx + '" style="cursor:pointer;font-size:.875rem"></div>')
                .text(s);

            $row.on('mouseenter', function() { highlightMedRemarkItem(idx, false); })
                .on('mouseleave', function() { $(this).css({ 'background': '', 'color': '', 'font-weight': '' }); })
                .on('mousedown', function(e) { e.preventDefault(); })
                .on('click', function() {
                    $('#med_remark').val(s).trigger('change');
                    $dd.hide().empty();
                    medRemarkHighlightIdx = -1;
                    setTimeout(function() { $('#btn_add_medicine').focus(); }, 30);
                });

            $dd.append($row);
        });

        $dd.show();
    }

    $('#med_remark').on('input focus', function() {
        var q = ($(this).val() || '').trim();
        var sugs = getMedRemarkSuggestions(q);
        renderMedRemarkDropdown(sugs);
    }).on('blur', function() {
        setTimeout(function() { $('#med_remark_dd').hide(); medRemarkHighlightIdx = -1; }, 200);
    }).on('keydown', function(e) {
        var $dd = $('#med_remark_dd');
        var isVisible = $dd.is(':visible');
        var $items = $('#med_remark_dd .med-remark-dd-item');

        if (e.key === 'ArrowDown') {
            if (!isVisible) {
                var sugs = getMedRemarkSuggestions(($(this).val() || '').trim());
                renderMedRemarkDropdown(sugs);
                highlightMedRemarkItem(0, true);
                return;
            }
            e.preventDefault();
            var nextIdx = medRemarkHighlightIdx < 0 ? 0 : (medRemarkHighlightIdx + 1) % $items.length;
            highlightMedRemarkItem(nextIdx, true);
        } else if (e.key === 'ArrowUp') {
            if (!isVisible) return;
            e.preventDefault();
            var prevIdx = medRemarkHighlightIdx < 0 ? ($items.length - 1) : (medRemarkHighlightIdx - 1 + $items.length) % $items.length;
            highlightMedRemarkItem(prevIdx, true);
        } else if (e.key === 'Enter' || e.key === 'Tab') {
            if (e.key === 'Tab' && e.shiftKey) {
                $dd.hide().empty();
                medRemarkHighlightIdx = -1;
                return;
            }
            e.preventDefault();
            if (isVisible && medRemarkHighlightIdx >= 0) {
                var $target = $items.eq(medRemarkHighlightIdx);
                if ($target.length) {
                    $('#med_remark').val($target.text().trim()).trigger('change');
                }
            }
            $dd.hide().empty();
            medRemarkHighlightIdx = -1;
            setTimeout(function() { $('#btn_add_medicine').focus(); }, 30);
        } else if (e.key === 'Escape') {
            $dd.hide().empty();
            medRemarkHighlightIdx = -1;
        }
    });

    function renderFhirHistory(rows) {
        var $tb = $('#tbl_fhir_history tbody');
        $tb.empty();
        if (!rows || rows.length === 0) {
            $tb.html('<tr><td colspan="4" class="text-muted px-2 py-2">No FHIR export found</td></tr>');
            return;
        }

        rows.forEach(function(row) {
            var generatedAt = $('<div>').text(row.generated_at || '').html();
            var generatedBy = $('<div>').text(row.generated_by || 'system').html();
            var sessionId = parseInt(row.opd_session_id || 0, 10);
            var downloadUrl = row.download_url || '';
            var previewUrl = row.preview_url || row.preview_latest_url || '';
            var btn = '';
            if (previewUrl) {
                btn += '<a class="btn btn-sm btn-outline-primary me-1" target="_blank" href="' + $('<div>').text(previewUrl).html() + '">Preview</a>';
            }
            btn += '<a class="btn btn-sm btn-outline-success" target="_blank" href="' + $('<div>').text(downloadUrl).html() + '">JSON</a>';
            $tb.append('<tr><td>' + generatedAt + '</td><td>' + generatedBy + '</td><td>' + sessionId + '</td><td>' + btn + '</td></tr>');
        });
    }

    function loadFhirHistory() {
        var opdId = $('#opd_id').val() || 0;
        var sid = $('#opd_session_id').val() || 0;
        apiGet('<?= base_url('Opd_prescription/fhir_bundle_history') ?>/' + opdId + '/' + sid, function(data) {
            renderFhirHistory(data.rows || []);
        });
    }

    function loadPatientScanHistory() {
        var opdId = parseInt($('#opd_id').val() || '0', 10);
        if (opdId <= 0) {
            $('#patient_scan_history_body').html('<div class="text-muted">No scan history found.</div>');
            return;
        }

        $('#patient_scan_history_body').html('<div class="text-muted">Loading scan history...</div>');
        $.get('<?= base_url('Opd_prescription/patient_scan_history') ?>/' + opdId, function(html) {
            $('#patient_scan_history_body').html(html || '<div class="text-muted">No scan history found.</div>');
            $('#patient_scan_history_body .js-history-report').each(function() {
                var raw = ($(this).text() || '').toString();
                $(this).html(formatAiReportHtml(raw));
            });
        }).fail(function() {
            $('#patient_scan_history_body').html('<div class="text-danger">Unable to load scan history.</div>');
        });
    }

    function formatEcgReportHtml(report) {
        var text = (report || '').toString().replace(/\s+/g, ' ').trim();
        if (!text) {
            return '';
        }

        function readVal(regex) {
            var m = text.match(regex);
            return m && m[1] ? m[1].trim() : '';
        }

        var metrics = [];
        var vent = readVal(/Vent\.?\s*Rate\s*\(?BPM\)?\s*[:=]?\s*(\d{2,3})/i);
        var pr = readVal(/PR\s*Int\.?\s*\(?ms\)?\s*[:=]?\s*(\d{2,4})/i);
        var pqrs = readVal(/P\/QRS\/T\s*Int\.?\s*\(?ms\)?\s*[:=]?\s*([0-9\s]+(?:\/[0-9\s]+)?)/i);
        var qt = readVal(/QT\/QTe?\s*Int\s*\(?ms\)?\s*[:=]?\s*([0-9\s\/.-]{3,20})/i);
        var axis = readVal(/P\/QRS\/T\s*Axis\s*\(?Deg\)?\.?\s*[:=]?\s*([0-9\s+\/-]{2,30})/i);

        if (vent) { metrics.push('Ventricular Rate: ' + vent + ' bpm'); }
        if (pr) { metrics.push('PR Interval: ' + pr + ' ms'); }
        if (pqrs) { metrics.push('P/QRS/T Int: ' + pqrs); }
        if (qt) { metrics.push('QT/QTc: ' + qt); }
        if (axis) { metrics.push('Axis: ' + axis); }

        var findings = [];
        ['Normal Sinus Rhythm', 'Left Axis Deviation', 'Borderline Normal ECG', 'Sinus Tachycardia', 'Sinus Bradycardia'].forEach(function(k) {
            if (text.toLowerCase().indexOf(k.toLowerCase()) !== -1) {
                findings.push(k);
            }
        });

        var note = readVal(/Note\s*:\s*(.{0,140})/i);

        var html = '';
        if (metrics.length) {
            html += '<div class="mb-1"><span class="fw-semibold text-dark">ECG Metrics:</span></div>';
            metrics.forEach(function(v) {
                html += '<div class="small text-muted ms-1">- ' + $('<div>').text(v).html() + '</div>';
            });
        }
        if (findings.length) {
            html += '<div class="mt-1 mb-1"><span class="fw-semibold text-dark">Findings:</span></div>';
            findings.forEach(function(v) {
                html += '<div class="small text-muted ms-1">- ' + $('<div>').text(v).html() + '</div>';
            });
        }
        if (note) {
            html += '<div class="mt-1"><span class="fw-semibold text-dark">Note:</span> <span class="text-muted">' + $('<div>').text(note).html() + '</span></div>';
        }

        if (html !== '') {
            return html;
        }

        // Fallback split for noisy ECG OCR blocks without consistent separators.
        var broken = text
            .replace(/(Vent\.?\s*Rate\s*\(?BPM\)?)/ig, '\n$1')
            .replace(/(ECG\s*Analysis\s*Result\s*[:>]*)/ig, '\n$1')
            .replace(/(PR\s*Int\.?\s*\(?ms\)?)/ig, '\n$1')
            .replace(/(P\/QRS\/T\s*Int\.?\s*\(?ms\)?)/ig, '\n$1')
            .replace(/(QT\/QTe?\s*Int\s*\(?ms\)?)/ig, '\n$1')
            .replace(/(P\/QRS\/T\s*Axis\s*\(?Deg\)?\.?)/ig, '\n$1')
            .replace(/(RVI?\/SVS?\s*Amp\.?\s*\(?mV\)?)/ig, '\n$1')
            .replace(/(RV5\/SV1\s*Amp\s*\(?mV\)?)/ig, '\n$1')
            .replace(/(Note\s*:)/ig, '\n$1')
            .replace(/(ST\s*LEVEL\s*\(?mV\)?)/ig, '\n$1');

        var lines = broken.split('\n').map(function(x) {
            return x.trim();
        }).filter(function(x) {
            return x.length > 0;
        });

        return lines.slice(0, 14).map(function(line) {
            return '<div class="small text-muted mb-1">' + $('<div>').text(line).html() + '</div>';
        }).join('');
    }

    function formatAiReportHtml(report) {
        report = (report || '').toString().trim();
        if (!report) {
            return '<span class="text-muted">No AI report.</span>';
        }

        var normalized = report.replace(/\s+/g, ' ').replace(/\s*\|\s*/g, '|').trim();
        if (/\becg\b|vent\.?\s*rate|p\/qrs\/t\s*int|qt\/qte?\s*int/i.test(normalized)) {
            return formatEcgReportHtml(normalized);
        }

        var pieces = normalized.split('|').map(function(p) {
            return p.trim();
        }).filter(function(p) {
            return p.length > 0;
        });

        if (pieces.length <= 1) {
            pieces = normalized.split(/(?=(?:Summary|Impression|Findings|Red flags|Suggested tests|Suitability|Confidence|Ventricular rate|PR interval|QRS duration|QT\/QTc|Axis|Risk level|Alert)\s*:)/i)
                .map(function(p) { return p.trim(); })
                .filter(function(p) { return p.length > 0; });
        }

        if (!pieces.length) {
            pieces = [normalized];
        }

        var html = '';
        pieces.slice(0, 16).forEach(function(seg) {
            var m = seg.match(/^([A-Za-z][A-Za-z0-9\s\/.()%-]{1,50})\s*:\s*(.+)$/);
            if (m) {
                html += '<div class="mb-1">'
                    + '<span class="fw-semibold text-dark">' + $('<div>').text(m[1].trim() + ':').html() + '</span> '
                    + '<span class="text-muted">' + $('<div>').text(m[2].trim()).html() + '</span>'
                    + '</div>';
                return;
            }

            html += '<div class="mb-1 text-muted">' + $('<div>').text(seg).html() + '</div>';
        });

        return html;
    }

    $('.rx-field').on('input', function() {
        refreshCounters();
        updateScanBanner();
        markDirty('Editing in progress');
        scheduleAutoSave();
    });

    function pollScanLookupStatus(queueId, onTick, onDone) {
        if (!queueId || queueId <= 0) {
            if (typeof onDone === 'function') {
                onDone({ ok: 0, status: 'unknown', error_text: 'Missing queue id' });
            }
            return;
        }

        var tries = 0;
        var maxTries = 10;
        var timer = setInterval(function() {
            tries++;
            $.getJSON('<?= base_url('AbdmGateway/scan_share_lookup_status') ?>/' + queueId, function(resp) {
                if (typeof onTick === 'function') {
                    onTick(resp, tries, maxTries);
                }

                if (!resp || parseInt(resp.ok || 0, 10) !== 1) {
                    if (tries >= maxTries) {
                        clearInterval(timer);
                        if (typeof onDone === 'function') {
                            onDone(resp || { ok: 0, status: 'failed', error_text: 'Status lookup failed' });
                        }
                    }
                    return;
                }

                var status = (resp.status || '').toString().toLowerCase();
                if (parseInt(resp.done || 0, 10) === 1 || status === 'sent' || status === 'failed') {
                    clearInterval(timer);
                    if (typeof onDone === 'function') {
                        onDone(resp);
                    }
                    return;
                }

                if (tries >= maxTries) {
                    clearInterval(timer);
                    if (typeof onDone === 'function') {
                        onDone(resp);
                    }
                }
            }).fail(function() {
                if (tries >= maxTries) {
                    clearInterval(timer);
                    if (typeof onDone === 'function') {
                        onDone({ ok: 0, status: 'failed', error_text: 'Status polling failed' });
                    }
                }
            });
        }, 3000);
    }

    $('#btn_abdm_scan_lookup').on('click', function() {
        var qrPayload = ($('#abdm_qr_payload').val() || '').toString().trim();
        if (!qrPayload) {
            setAbdmStatus('Paste QR payload first.', 'warning');
            return;
        }
        setAbdmStatus('Queuing Scan & Share lookup...', 'muted');
        apiPost('<?= base_url('AbdmGateway/scan_share_lookup') ?>', {
            qr_payload: qrPayload
        }, function(data) {
            if (data.ok != 1) {
                setAbdmStatus(data.error_text || 'Scan lookup failed.', 'danger');
                return;
            }
            if (data.abha_id_hint) {
                $('#abha_address').val(data.abha_id_hint).trigger('input');
            }
            var queueId = parseInt(data.queue_id || '0', 10);
            setAbdmStatus('Scan lookup queued. Queue ID: ' + (queueId || '-') + '. Checking status...', 'success');

            pollScanLookupStatus(queueId, function(scanResp, currentTry, maxTry) {
                if (!scanResp || parseInt(scanResp.ok || 0, 10) !== 1) {
                    setAbdmStatus('Scan lookup status check (' + currentTry + '/' + maxTry + ')...', 'warning');
                    return;
                }
                var st = (scanResp.status || 'pending').toString();
                setAbdmStatus('Scan lookup status: ' + st.toUpperCase() + ' (' + currentTry + '/' + maxTry + ')', st === 'failed' ? 'danger' : 'muted');
            }, function(finalResp) {
                if (!finalResp || parseInt(finalResp.ok || 0, 10) !== 1) {
                    setAbdmStatus((finalResp && finalResp.error_text) ? finalResp.error_text : 'Scan lookup status unresolved. Please check Bridge Log.', 'danger');
                    return;
                }
                var fs = (finalResp.status || '').toString().toLowerCase();
                if (fs === 'sent') {
                    setAbdmStatus('Scan lookup sent successfully. Queue ID: ' + queueId, 'success');
                } else if (fs === 'failed') {
                    setAbdmStatus('Scan lookup failed: ' + (finalResp.last_error || 'Unknown bridge error'), 'danger');
                } else {
                    setAbdmStatus('Scan lookup is still ' + fs.toUpperCase() + '. You can recheck from Bridge Log.', 'warning');
                }
            });
        });
    });

    $('#btn_abdm_validate_abha').on('click', function() {
        var abha = abdmCurrentAbha();
        if (!abha) {
            setAbdmStatus('Enter ABHA first.', 'warning');
            return;
        }
        setAbdmStatus('Queuing ABHA validation...', 'muted');
        apiPost('<?= base_url('AbdmGateway/abha_validate') ?>', {
            abha_id: abha
        }, function(data) {
            if (data.ok != 1) {
                setAbdmStatus(data.error_text || 'ABHA validation queue failed.', 'danger');
                return;
            }
            setAbdmStatus('ABHA validation queued. Queue ID: ' + (data.queue_id || '-'), 'success');
        });
    });

    $('#btn_abdm_consent_request').on('click', function() {
        var abha = abdmCurrentAbha();
        if (!abha) {
            setAbdmStatus('Enter ABHA first.', 'warning');
            return;
        }
        setAbdmStatus('Requesting consent...', 'muted');
        apiPost('<?= base_url('AbdmGateway/consent_request') ?>', {
            patient_id: patientId,
            abha_id: abha,
            purpose_code: ($('#abdm_purpose_code').val() || '').toString().trim(),
            expires_at: ($('#abdm_consent_expires_at').val() || '').toString().trim().replace('T', ' ')
        }, function(data) {
            if (data.ok != 1) {
                setAbdmStatus(data.error_text || 'Consent request failed.', 'danger');
                return;
            }
            if (data.consent_handle) {
                $('#abdm_consent_handle').val(data.consent_handle);
            }
            setAbdmStatus('Consent requested. Handle: ' + (data.consent_handle || '-'), 'success');
        });
    });

    $('#btn_abdm_share_fhir').on('click', function() {
        var abha = abdmCurrentAbha();
        if (!abha) {
            setAbdmStatus('Enter ABHA first.', 'warning');
            return;
        }
        setAbdmStatus('Checking consent and queuing FHIR share...', 'muted');
        apiPost('<?= base_url('AbdmGateway/share_prescription_bundle') ?>', {
            opd_id: ($('#opd_id').val() || '0').toString(),
            opd_session_id: ($('#opd_session_id').val() || '0').toString(),
            patient_id: patientId,
            abha_id: abha,
            consent_handle: ($('#abdm_consent_handle').val() || '').toString().trim()
        }, function(data) {
            if (data.ok != 1) {
                setAbdmStatus(data.error_text || 'FHIR share queue failed.', 'danger');
                return;
            }
            setAbdmStatus('FHIR share queued. Queue ID: ' + (data.queue_id || '-'), 'success');
        });
    });

    $('#btn_abdm_claim_status').on('click', function() {
        var docId = parseInt(($('#abdm_claim_document_id').val() || '0').toString(), 10) || 0;
        if (docId <= 0) {
            setAbdmStatus('Enter Claim Document ID first.', 'warning');
            return;
        }
        setAbdmStatus('Queuing claim status request...', 'muted');
        apiPost('<?= base_url('AbdmGateway/nhcx_claim_status_request') ?>', {
            document_id: docId
        }, function(data) {
            if (data.ok != 1) {
                setAbdmStatus(data.error_text || 'Claim status queue failed.', 'danger');
                return;
            }
            setAbdmStatus('Claim status queued. Queue ID: ' + (data.queue_id || '-'), 'success');
        });
    });

    $('.rx-instant, #pregnancy, #lactation, #liver_insufficiency, #renal_insufficiency, #pulmonary_insufficiency, #corona_suspected, #dengue, #is_smoking, #is_alcohol, #is_drug_abuse, input[name="morbidities"], input[name="options-pain"]').on('input change', function() {
        markDirty('Clinical details updated');
        scheduleAutoSave();
    });

    $('input[name="options-pain"]').on('change', function() {
        $('#pain_value').val($(this).val() || '');
    });

    $('.rx-field').on('blur', function() {
        if (isDirty) {
            scheduleAutoSave();
        }
    });

    $(document).on('keydown', function(e) {
        if ((e.ctrlKey || e.metaKey) && (e.key === 's' || e.key === 'S')) {
            e.preventDefault();
            savePrescription(false);
        }
    });

    window.addEventListener('beforeunload', function(e) {
        if (!isDirty) {
            return;
        }
        e.preventDefault();
        e.returnValue = '';
    });

    // Force browser mic by default in production-safe mode until server STT is stable.
    speechModePreference = 'browser';
    localStorage.setItem(speechModePreferenceKey, 'browser');

    refreshCounters();
    setStatus('normal', 'No local changes');
    renderComplaintChips();
    syncProvisionalDiagnosisChips();
    initComplaintsSpeech();
    initMedicalSpeechButtons();
    applySpeechModePreference();

    $('#speech_mode_select').val(getSpeechModePreference());
    $('#speech_mode_select').on('change', function() {
        var nextPref = (($(this).val() || 'auto').toString().toLowerCase());
        if (nextPref !== 'auto' && nextPref !== 'browser' && nextPref !== 'server') {
            nextPref = 'auto';
        }

        speechModePreference = nextPref;
        localStorage.setItem(speechModePreferenceKey, nextPref);

        if (complaintsMicActive && complaintsMediaRecorder) {
            complaintsMediaRecorder.stop();
        }
        if (complaintsMicActive && complaintsSpeechRecognition) {
            complaintsSpeechRecognition.stop();
        }
        if (medicalSttActive && medicalSttRecorder) {
            medicalSttRecorder.stop();
        }
        if (medicalBrowserSttActive && medicalSpeechRecognition) {
            medicalSpeechRecognition.stop();
        }

        applySpeechModePreference();
    });
    setTimeout(loadPatientScanHistory, 50);

    $(document).on('click', '.btn-ai-rewrite', function() {
        var target = $(this).data('target');
        var mode = $(this).data('mode') || 'autotype';
        if (!target || !$('#' + target).length) {
            return;
        }

        var text = ($('#' + target).val() || '').trim();
        if (!text) {
            $('.jsError').removeClass('text-success text-muted').addClass('text-danger').text('Type text first, then use AI assist.');
            return;
        }

        apiPost('<?= base_url('Opd_prescription/clinical_autotype') ?>', {
            text: text,
            mode: mode
        }, function(data) {
            if (data.update != 1) {
                $('.jsError').removeClass('text-success text-muted').addClass('text-danger').text(data.error_text || 'Unable to process AI text.');
                return;
            }

            $('#' + target).val(data.draft_text || text);
            refreshCounters();
            markDirty('AI text updated');
            $('.jsError').removeClass('text-danger text-muted').addClass('text-success').text(data.error_text || 'AI text ready');
        });
    });

    $(document).on('click', '.btn-scan-extract', function() {
        var file = $(this).data('file') || '';
        var type = $(this).data('type') || 'general';
        if (!file) {
            return;
        }

        $('#scan_extracted_text').val('Processing scan text...');
        apiPost('<?= base_url('Opd_prescription/scan_text_extract') ?>', {
            file_path: file,
            scan_type: type
        }, function(data) {
            if (data.update != 1) {
                $('#scan_extracted_text').val('');
                $('.jsError').removeClass('text-success text-muted').addClass('text-danger').text(data.error_text || 'Unable to extract scan text.');
                return;
            }

            $('#scan_extracted_text').val(data.extracted_text || '');
            $('.jsError').removeClass('text-danger text-muted').addClass('text-success').text(data.error_text || 'Scan text extracted');
        });
    });

    $('#btn_reload_patient_scan_history').on('click', function() {
        loadPatientScanHistory();
    });

    $(document).on('click', '.btn-use-history-report', function() {
        var txt = ($(this).data('report') || '').toString().trim();
        if (!txt) {
            return;
        }
        $('#scan_extracted_text').val(txt);
        $('.jsError').removeClass('text-danger text-muted').addClass('text-success').text('History scan report loaded.');
    });

    $(document).on('click', '.btn-history-run-ai', function() {
        var $btn = $(this);
        var fileId = parseInt($btn.data('file-id') || '0', 10);
        if (fileId <= 0) {
            return;
        }

        var $item = $btn.closest('.rx-history-item');
        $btn.prop('disabled', true).text('Running...');

        apiPost('<?= base_url('Opd/scan_ai_process_file') ?>', {
            file_id: fileId,
            apply_to_opd: 0
        }, function(data) {
            $btn.prop('disabled', false).text('Run AI');

            var status = (data.ai_status || '').toString().toLowerCase();
            var $statusBadge = $item.find('.js-history-ai-status');
            $statusBadge.removeClass('bg-secondary bg-warning bg-success bg-danger text-dark');

            if (status === 'completed') {
                $statusBadge.addClass('bg-success').text('AI Ready');
            } else if (status === 'failed') {
                $statusBadge.addClass('bg-danger').text('AI Failed');
            } else if (status === 'pending' || status === 'processing') {
                $statusBadge.addClass('bg-warning text-dark').text('AI ' + (status.charAt(0).toUpperCase() + status.slice(1)));
            } else {
                $statusBadge.addClass('bg-secondary').text('AI Not Run');
            }

            if ((data.document_type || '').toString().trim() !== '') {
                $item.find('.js-history-doc-type').text(data.document_type);
            }

            if ((data.content_description || '').toString().trim() !== '') {
                var report = (data.content_description || '').toString();
                $item.find('.js-history-report').html(formatAiReportHtml(report));
                $item.find('.btn-use-history-report').data('report', report);
            }

            var alertText = (data.ai_alert_text || '').toString().trim();
            var alertFlag = parseInt(data.ai_alert_flag || '0', 10) === 1;
            var $alert = $item.find('.js-history-alert');
            if (alertFlag && alertText !== '') {
                $alert.removeClass('d-none').text('⚠ ' + alertText);
            } else {
                $alert.addClass('d-none').text('');
            }

            if (parseInt(data.update || '0', 10) === 1) {
                $('.jsError').removeClass('text-danger text-muted').addClass('text-success').text('AI report updated for selected history scan.');
            } else {
                $('.jsError').removeClass('text-success text-muted').addClass('text-danger').text((data.error_text || 'Unable to run AI for this history scan.').toString());
            }
        });
    });

    $(document).on('click', '.btn-history-toggle-image', function() {
        var $item = $(this).closest('.rx-history-item');
        $item.toggleClass('expanded');
        $(this).text($item.hasClass('expanded') ? 'Minimize' : 'Expand');
    });

    $(document).on('click', '.js-history-scan-link', function(e) {
        var modalEl;
        var modalInst;
        var src;
        var title;

        e.preventDefault();

        src = ($(this).data('scan-src') || $(this).attr('href') || '').toString().trim();
        if (!src) {
            return;
        }

        title = ($(this).data('scan-title') || 'OPD Scan').toString().trim();
        $('#historyScanPreviewImage').attr('src', src);
        $('#historyScanPreviewTitle').text(title || 'OPD Scan');

        if (window.bootstrap && window.bootstrap.Modal) {
            modalEl = document.getElementById('historyScanPreviewModal');
            modalInst = window.bootstrap.Modal.getOrCreateInstance(modalEl);
            modalInst.show();
        } else {
            window.open(src, '_blank');
        }
    });

    $('#historyScanPreviewModal').on('hidden.bs.modal', function() {
        $('#historyScanPreviewImage').attr('src', '');
    });

    $(document).on('click', '.btn-use-current-scan-report', function() {
        var txt = ($(this).data('report') || '').toString().trim();
        if (!txt) {
            return;
        }
        $('#scan_extracted_text').val(txt);
        $('.jsError').removeClass('text-danger text-muted').addClass('text-success').text('Current scan report loaded.');
    });

    function switchPanel(panelId) {
        $('.rx-tab-btn').removeClass('active');
        $('.rx-tab-btn[data-panel="' + panelId + '"]').addClass('active');
        $('.rx-panel').removeClass('active');
        $('#' + panelId).addClass('active');

        if (panelId === 'panel_advice') {
            loadAdviceList();
        } else if (panelId === 'panel_investigation') {
            loadInvestigationList();
        } else if (panelId === 'panel_medicine') {
            loadMedicineList();
        }
    }

    $('.rx-tab-btn').on('click', function() {
        switchPanel($(this).data('panel'));
    });

    function renderAdvice(rows) {
        var $tb = $('#tbl_advice tbody');
        $tb.empty();
        if (!rows || rows.length === 0) {
            $tb.html('<tr><td colspan="2" class="text-muted">No advice added</td></tr>');
            return;
        }
        rows.forEach(function(row) {
            var txt = row.advice_txt || row.advice || row.advice_txt_hindi || '';
            $tb.append('<tr><td>' + $('<div>').text(txt).html() + '</td><td><button type="button" class="btn btn-sm btn-danger btn-del-advice" data-id="' + (row.id || 0) + '">Remove</button></td></tr>');
        });
    }

    function loadAdviceList() {
        var opdId = $('#opd_id').val();
        var sid = parseInt($('#opd_session_id').val() || '0', 10);
        if (sid <= 0) {
            renderAdvice([]);
            return;
        }
        apiGet('<?= base_url('Opd_prescription/advice_list') ?>/' + opdId + '/' + sid, function(data) {
            renderAdvice(data.rows || []);
        });
    }

    function renderPredefinedAdvice(rows) {
        var $box = $('#predefined_advice_list');
        if (!$box.length) {
            return;
        }

        if (!rows || rows.length === 0) {
            $box.html('<div class="text-muted">No predefined advice found.</div>');
            return;
        }

        var html = '<div class="list-group list-group-flush">';
        rows.forEach(function(row) {
            var id = parseInt(row.id || '0', 10);
            var label = $('<div>').text(row.label || '').html();
            html += '<div class="list-group-item px-0 py-2 border-0 border-bottom">';
            html += '  <div class="d-flex justify-content-between align-items-start gap-2">';
            html += '      <span>' + label + '</span>';
            html += '      <button type="button" class="btn btn-link btn-sm p-0 btn-add-predefined-advice" data-id="' + id + '" data-text="' + label + '">+Add</button>';
            html += '  </div>';
            html += '</div>';
        });
        html += '</div>';
        $box.html(html);
    }

    function loadPredefinedAdvice(q) {
        var query = (q || '').toString().trim();
        var url = '<?= base_url('Opd_prescription/advice_search') ?>';
        if (query !== '') {
            url += '?q=' + encodeURIComponent(query);
        }
        apiGet(url, function(data) {
            predefinedAdviceLoaded = true;
            renderPredefinedAdvice(data.rows || []);
        });
    }

    $('#btn_toggle_predefined_advice').on('click', function() {
        var $body = $('#predefined_advice_body');
        var isOpen = !$body.hasClass('d-none');

        if (isOpen) {
            $body.addClass('d-none');
            $(this).text('Show').attr('aria-expanded', 'false');
            return;
        }

        $body.removeClass('d-none');
        $(this).text('Hide').attr('aria-expanded', 'true');

        if (!predefinedAdviceLoaded) {
            loadPredefinedAdvice('');
        }
    });

    $('#btn_reload_predefined_advice').on('click', function() {
        loadPredefinedAdvice('');
    });

    $(document).off('click.addPredefinedAdvice', '.btn-add-predefined-advice').on('click.addPredefinedAdvice', '.btn-add-predefined-advice', function() {
        var txt = ($(this).data('text') || '').toString().trim();
        var adviceId = parseInt($(this).data('id') || '0', 10);
        if (!txt) {
            return;
        }

        ensureSession(function(sid) {
            apiPost('<?= base_url('Opd_prescription/advice_add') ?>', {
                opd_id: $('#opd_id').val(),
                opd_session_id: sid,
                advice_text: txt,
                advice_id: adviceId
            }, function(data) {
                if (data.update == 1) {
                    $('#opd_session_id').val(data.opd_session_id || sid);
                    loadAdviceList();
                }
            });
        });
    });

    $('#advice_text').on('input', function() {
        var q = ($(this).val() || '').trim();
        if (q.length < 1) {
            return;
        }
        apiGet('<?= base_url('Opd_prescription/advice_search') ?>?q=' + encodeURIComponent(q), function(data) {
            var html = '';
            (data.rows || []).forEach(function(row) {
                html += '<option value="' + $('<div>').text(row.label || '').html() + '" data-id="' + (row.id || 0) + '"></option>';
            });
            $('#advice_suggest').html(html);
            renderPredefinedAdvice(data.rows || []);
        });
    });

    $('#btn_add_advice').on('click', function() {
        var txt = ($('#advice_text').val() || '').trim();
        if (!txt) {
            return;
        }
        ensureSession(function(sid) {
            apiPost('<?= base_url('Opd_prescription/advice_add') ?>', {
                opd_id: $('#opd_id').val(),
                opd_session_id: sid,
                advice_text: txt,
                advice_id: 0
            }, function(data) {
                if (data.update == 1) {
                    $('#opd_session_id').val(data.opd_session_id || sid);
                    $('#advice_text').val('');
                    loadAdviceList();
                }
            });
        });
    });

    $(document).on('click', '.rx-next-visit-chip', function() {
        var value = ($(this).data('value') || '').toString().trim();
        if (!value) {
            return;
        }
        $('#next_visit').val(value).trigger('input').trigger('change');
    });

    $(document).off('click.delAdvice', '.btn-del-advice').on('click.delAdvice', '.btn-del-advice', function() {
        var id = $(this).data('id');
        apiPost('<?= base_url('Opd_prescription/advice_remove') ?>/' + id, {}, function() {
            loadAdviceList();
        });
    });

    function renderInvestigation(rows) {
        var $tb = $('#tbl_investigation tbody');
        $tb.empty();
        if (!rows || rows.length === 0) {
            $tb.html('<tr><td colspan="3" class="text-muted">No investigation added</td></tr>');
            return;
        }
        rows.forEach(function(row) {
            var name = row.investigation_name || row.name || '';
            var code = row.investigation_code || row.code || '';
            $tb.append('<tr><td>' + $('<div>').text(name).html() + '</td><td>' + $('<div>').text(code).html() + '</td><td><button type="button" class="btn btn-sm btn-danger btn-del-invest" data-id="' + (row.id || 0) + '">Remove</button></td></tr>');
        });
    }

    function getExistingInvestigationNames() {
        var map = {};
        $('#tbl_investigation tbody tr').each(function() {
            var txt = ($(this).find('td:first').text() || '').trim().toLowerCase();
            if (txt) {
                map[txt] = true;
            }
        });
        return map;
    }

    function normalizeInvestigationKey(name) {
        return (name || '').toString().trim().toLowerCase();
    }

    function batchAddInvestigations(tests) {
        tests = Array.isArray(tests) ? tests : [];
        if (!tests.length) {
            return;
        }

        var rows = tests.map(function(testName) {
            return { name: (testName || '').toString(), code: '' };
        });
        batchAddInvestigationRows(rows);
    }

    function batchAddInvestigationRows(rows) {
        rows = Array.isArray(rows) ? rows : [];
        if (!rows.length) {
            return;
        }

        if (investigationBatchActive) {
            $('.jsError').removeClass('text-success text-muted').addClass('text-danger').text('Please wait, previous profile is still being added.');
            return;
        }

        var existing = getExistingInvestigationNames();
        var localSeen = {};
        var queue = rows.filter(function(row) {
            var key = normalizeInvestigationKey((row && row.name) ? row.name : '');
            if (!key) {
                return false;
            }
            if (existing[key] || localSeen[key]) {
                return false;
            }
            localSeen[key] = true;
            return true;
        });

        if (!queue.length) {
            $('.jsError').removeClass('text-success text-muted').addClass('text-danger').text('All selected tests are already added.');
            return;
        }

        investigationBatchActive = true;
        ensureSession(function(sid) {
            apiPost('<?= base_url('Opd_prescription/investigation_add_bulk') ?>', {
                opd_id: $('#opd_id').val(),
                opd_session_id: sid,
                tests: queue
            }, function(data) {
                investigationBatchActive = false;
                if (data.update == 1) {
                    $('#opd_session_id').val(data.opd_session_id || sid);
                    loadInvestigationList();
                    var addedCount = parseInt(data.added_count || '0', 10);
                    var skippedCount = parseInt(data.skipped_count || '0', 10);
                    var msg = addedCount + ' test(s) added.';
                    if (skippedCount > 0) {
                        msg += ' ' + skippedCount + ' duplicate/empty skipped.';
                    }
                    $('.jsError').removeClass('text-danger text-muted').addClass('text-success').text(msg);
                    if (addedCount > 0) {
                        markDirty('Investigation shortcuts applied');
                    }
                    return;
                }
                $('.jsError').removeClass('text-success text-muted').addClass('text-danger').text(data.error_text || 'Unable to add investigations.');
            });
        });
    }

    function normalizeInvestigationCategoryLabel(label) {
        var txt = (label || '').toString().trim().toLowerCase();
        if (!txt) {
            return 'Pathology';
        }
        if (/\bx\s*[-]?\s*ray\b/i.test(txt) || txt.indexOf('xray') !== -1 || txt.indexOf('radiology') !== -1 || txt === 'x') {
            return 'X-Ray';
        }
        if (txt.indexOf('ultra') !== -1 || txt.indexOf('ultra sound') !== -1 || txt.indexOf('ultrasound') !== -1 || txt.indexOf('usg') !== -1 || txt.indexOf('sonography') !== -1) {
            return 'Ultra Sound';
        }
        if (txt.indexOf('card') !== -1 || txt.indexOf('cardio') !== -1 || txt.indexOf('ecg') !== -1 || txt.indexOf('echo') !== -1 || txt.indexOf('tmt') !== -1) {
            return 'Cardic Test';
        }
        return 'Pathology';
    }

    function normalizeInvestigationTextKey(value) {
        return (value || '')
            .toString()
            .toLowerCase()
            .replace(/[()\[\]{}.,]/g, ' ')
            .replace(/[-_/]+/g, ' ')
            .replace(/\s+/g, ' ')
            .trim();
    }

    function buildInvestigationCategoryMap() {
        var map = {};
        (legacyInvestigationShortTests || []).forEach(function(row) {
            var name = (row && row.name ? row.name : '').toString().trim().toLowerCase();
            var code = (row && row.code ? row.code : '').toString().trim().toLowerCase();
            var category = normalizeInvestigationCategoryLabel(row && row.short_name ? row.short_name : '');
            if (name) {
                map['n:' + name] = category;
                map['n:' + normalizeInvestigationTextKey(name)] = category;
            }
            if (code) {
                map['c:' + code] = category;
            }
        });
        return map;
    }

    function detectInvestigationCategory(row, categoryMap) {
        var name = (row && row.name ? row.name : '').toString().trim();
        var code = (row && row.code ? row.code : '').toString().trim();
        var shortName = (row && row.short_name ? row.short_name : '').toString().trim();
        var categoryName = (row && row.category_name ? row.category_name : '').toString().trim();
        var nameNorm = normalizeInvestigationTextKey(name);

        // Name-based category must win for explicit tests like X-Ray Chest,
        // even when master short/category fields are generic.
        if (/\bx\s*[-]?\s*ray\b|\bpa\s*view\b|\bradiograph\b/i.test(nameNorm)) {
            return 'X-Ray';
        }
        if (/\bultra\s*sound\b|\bultrasound\b|\busg\b|\bsonography\b/i.test(nameNorm)) {
            return 'Ultra Sound';
        }
        if (/\becg\b|\becho\b|\btmt\b|\bcardi/i.test(nameNorm)) {
            return 'Cardic Test';
        }

        if (categoryName) {
            return normalizeInvestigationCategoryLabel(categoryName);
        }

        if (shortName) {
            return normalizeInvestigationCategoryLabel(shortName);
        }

        var byCodeKey = 'c:' + code.toLowerCase();
        if (code && categoryMap[byCodeKey]) {
            return categoryMap[byCodeKey];
        }

        var byNameKey = 'n:' + name.toLowerCase();
        if (name && categoryMap[byNameKey]) {
            return categoryMap[byNameKey];
        }

        var byNameNormKey = 'n:' + nameNorm;
        if (nameNorm && categoryMap[byNameNormKey]) {
            return categoryMap[byNameNormKey];
        }

        return normalizeInvestigationCategoryLabel(name);
    }

    function clearInvestigationCategorySelections() {
        ['#inv_cat_pathology', '#inv_cat_radiology', '#inv_cat_ultrasound', '#inv_cat_cardic'].forEach(function(sel) {
            var $sel = $(sel);
            if (!$sel.length) {
                return;
            }
            $sel.val(null).trigger('change.select2');
            $sel.find('option').remove();
        });
        $('#inv_cat_others').val('');
    }

    function appendInvestigationProfileToNotes(rows) {
        rows = Array.isArray(rows) ? rows : [];
        if (!rows.length) {
            $('.jsError').removeClass('text-success text-muted').addClass('text-danger').text('No tests found in selected profile.');
            return;
        }

        clearInvestigationCategorySelections();

        var categoryOrder = ['Pathology', 'X-Ray', 'Ultra Sound', 'Cardic Test'];
        var grouped = {
            'Pathology': [],
            'X-Ray': [],
            'Ultra Sound': [],
            'Cardic Test': []
        };
        var seen = {};
        var categoryMap = buildInvestigationCategoryMap();

        rows.forEach(function(row) {
            var name = (row && row.name ? row.name : row).toString().trim();
            var code = (row && row.code ? row.code : '').toString().trim();
            if (!name) {
                return;
            }
            var uniq = (code + '|' + name).toLowerCase();
            if (seen[uniq]) {
                return;
            }
            seen[uniq] = true;

            var category = detectInvestigationCategory({
                name: name,
                code: code,
                short_name: (row && row.short_name ? row.short_name : ''),
                category_name: (row && row.category_name ? row.category_name : '')
            }, categoryMap);
            if (!grouped[category]) {
                grouped[category] = [];
                categoryOrder.push(category);
            }
            grouped[category].push(name);
        });

        fillCategorySelectorsFromRows(rows, categoryMap, categoryOrder, grouped);
        buildInvestigationNotesFromCategories();
        $('.jsError').removeClass('text-danger text-muted').addClass('text-success').text('Investigation profile applied to category builder.');
        markDirty('Investigation profile applied');
    }

    function ensureSelect2Option($sel, name, code) {
        if (!$sel.length || !name) {
            return;
        }
        var optionId = (name + ' [' + (code || '') + ']').trim();
        var label = code ? (name + ' [' + code + ']') : name;
        var exists = $sel.find('option').filter(function() {
            return ($(this).val() || '') === optionId;
        }).length > 0;
        if (!exists) {
            var opt = new Option(label, optionId, true, true);
            $(opt).attr('data-name', name).attr('data-code', code || '');
            $sel.append(opt);
        }
    }

    function getSelectedCategoryNames(selector) {
        var $sel = $(selector);
        if (!$sel.length) {
            return [];
        }
        var out = [];
        var seen = {};
        $sel.find('option:selected').each(function() {
            var name = ($(this).attr('data-name') || $(this).text() || '').toString().trim();
            name = name.replace(/\s*\[[^\]]*\]\s*$/, '').trim();
            if (!name) {
                return;
            }
            var key = name.toLowerCase();
            if (seen[key]) {
                return;
            }
            seen[key] = true;
            out.push(name);
        });
        return out;
    }

    function buildInvestigationNotesFromCategories() {
        var pathology = getSelectedCategoryNames('#inv_cat_pathology');
        var radiology = getSelectedCategoryNames('#inv_cat_radiology');
        var ultrasound = getSelectedCategoryNames('#inv_cat_ultrasound');
        var cardic = getSelectedCategoryNames('#inv_cat_cardic');
        var othersRaw = ($('#inv_cat_others').val() || '').toString().trim();

        var lines = [];
        if (pathology.length) {
            lines.push('Pathology : ' + pathology.join(', '));
        }
        if (radiology.length) {
            lines.push('X-Ray : ' + radiology.join(', '));
        }
        if (ultrasound.length) {
            lines.push('Ultra Sound : ' + ultrasound.join(', '));
        }
        if (cardic.length) {
            lines.push('Cardic Test : ' + cardic.join(', '));
        }
        if (othersRaw !== '') {
            lines.push('Others : ' + othersRaw);
        }

        $('#advise_investigation_notes').val(lines.join('\n').trim()).trigger('input');
    }

    function fillCategorySelectorsFromRows(rows, categoryMap) {
        var idMap = {
            'Pathology': '#inv_cat_pathology',
            'X-Ray': '#inv_cat_radiology',
            'Ultra Sound': '#inv_cat_ultrasound',
            'Cardic Test': '#inv_cat_cardic'
        };

        rows.forEach(function(row) {
            var name = (row && row.name ? row.name : row).toString().trim();
            var code = (row && row.code ? row.code : '').toString().trim();
            if (!name) {
                return;
            }

            var category = detectInvestigationCategory({
                name: name,
                code: code,
                short_name: (row && row.short_name ? row.short_name : ''),
                category_name: (row && row.category_name ? row.category_name : '')
            }, categoryMap || buildInvestigationCategoryMap());

            var target = idMap[category] || '#inv_cat_pathology';
            ensureSelect2Option($(target), name, code);
        });

        Object.keys(idMap).forEach(function(k) {
            var sel = idMap[k];
            if ($(sel).length) {
                $(sel).trigger('change.select2');
            }
        });
    }

    function parseInvestigationCategoryLabel(rawLabel) {
        var label = (rawLabel || '').toString().trim().toLowerCase();
        if (!label) {
            return '';
        }
        if (label.indexOf('pathology') === 0) {
            return 'pathology';
        }
        if (label.indexOf('x-ray') === 0 || label.indexOf('radiology') === 0 || label.indexOf('xray') === 0) {
            return 'radiology';
        }
        if (label.indexOf('ultra sound') === 0 || label.indexOf('ultrasound') === 0 || label.indexOf('usg') === 0) {
            return 'ultrasound';
        }
        if (label.indexOf('cardic') === 0 || label.indexOf('cardiac') === 0 || label.indexOf('cardio') === 0) {
            return 'cardic';
        }
        if (label.indexOf('other') === 0) {
            return 'others';
        }
        return '';
    }

    function hydrateCategoryBuilderFromNotes(textRaw) {
        var text = (textRaw || '').toString();
        if (text.trim() === '') {
            return;
        }

        clearInvestigationCategorySelections();

        var mapSel = {
            pathology: '#inv_cat_pathology',
            radiology: '#inv_cat_radiology',
            ultrasound: '#inv_cat_ultrasound',
            cardic: '#inv_cat_cardic'
        };

        var lines = text.split(/\r?\n/);
        lines.forEach(function(line) {
            var m = /^\s*([^:]+)\s*:\s*(.*)$/.exec(line || '');
            if (!m) {
                return;
            }

            var key = parseInvestigationCategoryLabel(m[1] || '');
            var body = (m[2] || '').toString().trim();

            if (key === 'others') {
                $('#inv_cat_others').val(body);
                return;
            }

            var target = mapSel[key] || '';
            if (!target || body === '') {
                return;
            }

            body.split(',').map(function(v) {
                return (v || '').toString().trim();
            }).filter(function(v) {
                return v !== '';
            }).forEach(function(name) {
                ensureSelect2Option($(target), name, '');
            });
        });

        Object.keys(mapSel).forEach(function(k) {
            var sel = mapSel[k];
            if ($(sel).length) {
                $(sel).trigger('change.select2');
            }
        });
    }

    function loadInvestigationList() {
        var opdId = $('#opd_id').val();
        var sid = parseInt($('#opd_session_id').val() || '0', 10);
        if (sid <= 0) {
            investigationListLoading = false;
            investigationListPending = false;
            renderInvestigation([]);
            return;
        }

        if (investigationListLoading) {
            investigationListPending = true;
            return;
        }

        investigationListLoading = true;
        apiGet('<?= base_url('Opd_prescription/investigation_list') ?>/' + opdId + '/' + sid, function(data) {
            investigationListLoading = false;
            renderInvestigation(data.rows || []);
            if (investigationListPending) {
                investigationListPending = false;
                loadInvestigationList();
            }
        });
    }

    $('#investigation_name').on('input', function() {
        var q = ($(this).val() || '').trim();
        if (q.length < 1) {
            return;
        }
        requestInvestigationSearchLatest('investigation_name_datalist', { q: q }, function(data) {
            var html = '';
            (data.rows || []).forEach(function(row) {
                var text = (row.name || '') + ((row.code || '') ? ' [' + row.code + ']' : '');
                html += '<option value="' + $('<div>').text(text).html() + '" data-code="' + $('<div>').text(row.code || '').html() + '" data-name="' + $('<div>').text(row.name || '').html() + '"></option>';
            });
            $('#investigation_suggest').html(html);
        }, function() {
            $('#investigation_suggest').html('');
        });
    });

    $('#btn_add_investigation').on('click', function() {
        var name = '';
        var code = '';

        if ($.fn && $.fn.select2 && $('#investigation_name_select2').length) {
            var selected = $('#investigation_name_select2').select2('data') || [];
            if (selected.length) {
                name = (selected[0].name || selected[0].text || '').toString().trim();
                code = (selected[0].code || '').toString().trim();
            }
        }

        if (!name) {
            var val = ($('#investigation_name').val() || '').trim();
            if (!val) {
                return;
            }
            var m = /^(.*)\s\[(.*)\]$/.exec(val);
            if (m) {
                name = m[1].trim();
                code = m[2].trim();
            } else {
                name = val;
            }
        }

        if (!name) {
            return;
        }

        var existing = getExistingInvestigationNames();
        var key = normalizeInvestigationKey(name);
        if (key && existing[key]) {
            $('.jsError').removeClass('text-success text-muted').addClass('text-danger').text('This investigation is already added.');
            return;
        }

        batchAddInvestigationRows([{ name: name, code: code }]);
        $('#investigation_name').val('');
        if ($.fn && $.fn.select2 && $('#investigation_name_select2').length) {
            $('#investigation_name_select2').val(null).trigger('change');
        }
    });

    $('#btn_clear_investigation').on('click', function() {
        var ids = [];
        $('#tbl_investigation tbody .btn-del-invest').each(function() {
            var id = parseInt($(this).data('id') || '0', 10);
            if (id > 0) {
                ids.push(id);
            }
        });

        if (!ids.length) {
            return;
        }

        apiPost('<?= base_url('Opd_prescription/investigation_remove_bulk') ?>', {
            ids: ids
        }, function(data) {
            if (data.update == 1) {
                loadInvestigationList();
                $('.jsError').removeClass('text-danger text-muted').addClass('text-success').text('All investigations removed.');
                markDirty('Investigation list cleared');
                return;
            }
            $('.jsError').removeClass('text-success text-muted').addClass('text-danger').text(data.error_text || 'Unable to remove investigations.');
        });
    });

    $(document).off('click', '.inv-quick-chip');
    $(document).off('click', '.inv-profile-chip');

    $(document).off('click.invQuickChip', '.inv-quick-chip').on('click.invQuickChip', '.inv-quick-chip', function() {
        var test = ($(this).data('test') || '').toString().trim();
        var code = ($(this).data('code') || '').toString().trim();
        if (!test) {
            return;
        }
        if (code) {
            batchAddInvestigationRows([{ name: test, code: code }]);
            return;
        }
        batchAddInvestigations([test]);
    });

    $(document).off('click.invProfileChip', '.inv-profile-chip').on('click.invProfileChip', '.inv-profile-chip', function() {
        var key = ($(this).data('profile') || '').toString().trim();
        if (legacyInvestigationProfiles[key] && legacyInvestigationProfiles[key].length) {
            appendInvestigationProfileToNotes(legacyInvestigationProfiles[key]);
            return;
        }

        var tests = investigationProfiles[key] || [];
        if (!tests.length) {
            $('.jsError').removeClass('text-success text-muted').addClass('text-danger').text('No tests found in selected profile.');
            return;
        }
        appendInvestigationProfileToNotes(tests.map(function(name) {
            return { name: (name || '').toString().trim(), code: '' };
        }));
    });

    $('#btn_create_inv_profile').on('click', function() {
        if (typeof window.load_form === 'function') {
            window.load_form('<?= base_url('Opd_prescription/opd_invest_profile_master') ?>', 'Investigation Profile Master');
            return;
        }
        window.location.href = '<?= base_url('Opd_prescription/opd_invest_profile_master') ?>';
    });

    $('#btn_save_inv_profile').on('click', function() {
        var name = ($('#inv_profile_name').val() || '').toString().trim();
        var raw = ($('#inv_profile_tests').val() || '').toString();
        var tests = raw.split(/\r?\n|,/).map(function(v) { return v.trim(); }).filter(function(v) { return v !== ''; });

        if (!name || !tests.length) {
            $('.jsError').removeClass('text-success text-muted').addClass('text-danger').text('Profile name and tests are required.');
            return;
        }

        var rows = getCustomInvestigationProfiles();
        rows.push({ name: name, tests: tests });
        saveCustomInvestigationProfiles(rows);
        refreshCustomProfileSelect();
        $('.jsError').removeClass('text-danger text-muted').addClass('text-success').text('Custom profile saved.');

        if (window.bootstrap && window.bootstrap.Modal) {
            window.bootstrap.Modal.getOrCreateInstance(document.getElementById('invProfileModal')).hide();
        } else {
            $('#invProfileModal').hide();
        }
    });

    $('#btn_apply_custom_inv_profile').on('click', function() {
        var selected = ($('#inv_custom_profile_select').val() || '').toString();
        if (!selected) {
            $('.jsError').removeClass('text-success text-muted').addClass('text-danger').text('Select a profile first.');
            return;
        }

        if (selected.indexOf('legacy:') === 0) {
            var legacyKey = selected.substring(7);
            var legacyRows = legacyInvestigationProfiles[legacyKey] || [];
            if (!legacyRows.length) {
                $('.jsError').removeClass('text-success text-muted').addClass('text-danger').text('Selected profile has no tests.');
                return;
            }
            appendInvestigationProfileToNotes(legacyRows);
            return;
        }

        $('.jsError').removeClass('text-success text-muted').addClass('text-danger').text('Invalid profile selection.');
    });

    function initInvestigationCategoryBuilders() {
        if (!($.fn && $.fn.select2)) {
            return;
        }

        $('.inv-cat-select').each(function() {
            var $sel = $(this);
            var category = ($sel.data('category') || '').toString();
            $sel.select2({
                width: '100%',
                multiple: true,
                placeholder: 'Search and select...',
                minimumInputLength: 1,
                allowClear: true,
                language: {
                    inputTooShort: function() {
                        return 'Type at least 1 character';
                    }
                },
                ajax: {
                    delay: 250,
                    transport: function(params, success, failure) {
                        var term = (params.data && params.data.term) ? params.data.term : '';
                        if ((term || '').trim().length < 1) {
                            success({ rows: [] });
                            return;
                        }
                        var key = 'investigation_category_' + (category || 'all');
                        requestInvestigationSearchLatest(key, { q: term, category: category }, success, failure);
                    },
                    processResults: function(data) {
                        var rows = (data && data.rows) ? data.rows : [];
                        return {
                            results: rows.map(function(row) {
                                var name = (row.name || '').toString();
                                var code = (row.code || '').toString();
                                var text = code ? (name + ' [' + code + ']') : name;
                                return { id: text, text: text, name: name, code: code };
                            })
                        };
                    }
                },
                templateSelection: function(item) {
                    return item.text || item.id || '';
                }
            }).on('select2:select', function(e) {
                var d = (e && e.params && e.params.data) ? e.params.data : null;
                if (!d) {
                    return;
                }
                var name = (d.name || d.text || '').toString().replace(/\s*\[[^\]]*\]\s*$/, '').trim();
                var code = (d.code || '').toString().trim();
                var val = (d.id || d.text || '').toString();
                $sel.find('option').each(function() {
                    if (($(this).val() || '') === val) {
                        $(this).attr('data-name', name).attr('data-code', code);
                    }
                });
                buildInvestigationNotesFromCategories();
            }).on('change', function() {
                buildInvestigationNotesFromCategories();
            });
        });

        $('#btn_build_inv_notes').on('click', function() {
            buildInvestigationNotesFromCategories();
            $('.jsError').removeClass('text-danger text-muted').addClass('text-success').text('Investigation advice text updated from category builder.');
            markDirty('Investigation advice rebuilt');
        });

        $('#inv_cat_others').on('input', function() {
            buildInvestigationNotesFromCategories();
        });
    }

    $('#btn_toggle_legacy_inv_panel').on('click', function() {
        var $panel = $('#legacy_inv_shortcuts_panel');
        if (!$panel.length) {
            return;
        }
        $panel.stop(true, true).slideToggle(140);
    });

    $('#btn_add_custom_investigations').on('click', function() {
        var selected = [];
        if ($.fn && $.fn.select2 && $('#custom_investigation_select2').length) {
            selected = $('#custom_investigation_select2').select2('data') || [];
        }

        if (!selected.length) {
            $('.jsError').removeClass('text-success text-muted').addClass('text-danger').text('Select at least one investigation.');
            return;
        }

        var rows = selected.map(function(item) {
            return {
                name: (item.name || item.text || '').toString().trim(),
                code: (item.code || '').toString().trim()
            };
        }).filter(function(item) {
            return item.name !== '';
        });

        if (!rows.length) {
            return;
        }

        batchAddInvestigationRows(rows);

        if (window.bootstrap && window.bootstrap.Modal) {
            window.bootstrap.Modal.getOrCreateInstance(document.getElementById('customInvestigationModal')).hide();
        } else {
            $('#customInvestigationModal').modal('hide');
        }
    });

    $('#advise_investigation_notes').on('input', function() {
        $('#investigation').val($(this).val() || '');
        refreshCounters();
        markDirty('Investigation notes updated');
    });

    refreshCustomProfileSelect();
    loadInvestigationShortcutsFromLegacy();
    initCustomInvestigationModal();
    initInvestigationPicker();
    initInvestigationCategoryBuilders();
        loadInvSpecDropdown();

        $('#btn_inv_fav_toggle').on('click', function() {
            invFavOnly = !invFavOnly;
            updateInvFilterHint();
            // Trigger Select2 to re-search with current term
            if ($.fn && $.fn.select2 && $('#investigation_name_select2').length) {
                $('#investigation_name_select2').trigger('input.select2');
            }
        });

        $('#inv_spec_filter').on('change', function() {
            invSpecId = parseInt($(this).val() || '0', 10);
            updateInvFilterHint();
            if ($.fn && $.fn.select2 && $('#investigation_name_select2').length) {
                $('#investigation_name_select2').trigger('input.select2');
            }
        });

        loadMedicineDoseMasters();
        var savedInvestigationNotes = ($('#investigation').val() || '').toString();
        $('#advise_investigation_notes').val(savedInvestigationNotes);
        hydrateCategoryBuilderFromNotes(savedInvestigationNotes);

    $(document).off('click.investRemoveSingle', '.btn-del-invest').on('click.investRemoveSingle', '.btn-del-invest', function() {
        var id = $(this).data('id');
        apiPost('<?= base_url('Opd_prescription/investigation_remove') ?>/' + id, {}, function() {
            loadInvestigationList();
        });
    });

    function renderMedicine(rows) {
        currentSessionMedicineRows = rows || [];
        var $tb = $('#tbl_medicine tbody');
        $tb.empty();
        if (!rows || rows.length === 0) {
            $tb.html('<tr><td colspan="10" class="text-muted">No medicine added</td></tr>');
            return;
        }
        function esc(v) {
            return $('<div>').text(v || '').html();
        }
        rows.forEach(function(row) {
            var rowId = parseInt(row.id || 0, 10);
            var dosageText = row.dosage_label || row.dosage || '';
            var whenText = row.dosage_when_label || row.dosage_when || '';
            var freqText = row.dosage_freq_label || row.dosage_freq || '';
            var whereText = row.dosage_where_label || row.dosage_where || '';
            $tb.append('<tr>' +
                '<td>' + esc(row.med_name) + '</td>' +
                '<td>' + esc(row.med_type) + '</td>' +
                '<td>' + esc(dosageText) + '</td>' +
                '<td>' + esc(whenText) + '</td>' +
                '<td>' + esc(freqText) + '</td>' +
                '<td>' + esc(whereText) + '</td>' +
                '<td>' + esc(row.no_of_days) + '</td>' +
                '<td>' + esc(row.remark) + '</td>' +
                '<td>' +
                    '<button type="button" class="btn btn-sm btn-outline-primary btn-edit-med me-1" data-id="' + rowId + '" data-name="' + esc(row.med_name) + '" data-type="' + esc(row.med_type) + '" data-dose="' + esc(row.dosage) + '" data-when="' + esc(row.dosage_when) + '" data-freq="' + esc(row.dosage_freq) + '" data-where="' + esc(row.dosage_where) + '" data-days="' + esc(row.no_of_days) + '" data-qty="' + esc(row.qty) + '" data-remark="' + esc(row.remark) + '">Edit</button>' +
                    '<button type="button" class="btn btn-sm btn-danger btn-del-med" data-id="' + rowId + '">Remove</button>' +
                '</td>' +
            '</tr>');
        });
    }

    function clearMedicineForm(resetEdit) {
        $('#med_name,#med_type,#med_days,#med_qty,#med_remark').val('');
        $('#med_dosage,#med_when,#med_freq,#med_where').val('');
        $('#med_name').removeData('med-id');
        $('#substitute_box').hide();
        $('#substitute_rows').empty();
        $('#substitute_empty').show();
        $('#substitute_note').text('');
        if (resetEdit !== false) {
            $('#med_item_id').val('0');
            $('#btn_add_medicine').text('Add').removeClass('btn-warning').addClass('btn-primary');
            $('#btn_cancel_medicine_edit').hide();
        }
    }

    function normalizeMedFormType(raw, medName) {
        var rawForm = (raw || '').toString().trim().toUpperCase();
        if (rawForm && /^\d+$/.test(rawForm)) {
            rawForm = '';
        }
        var map = {
            'TABLETS': 'TAB', 'TABLET': 'TAB', 'TABS': 'TAB', 'TA': 'TAB', '1 TAB': 'TAB',
            'CAPSULES': 'CAP', 'CAPSULE': 'CAP', 'CAPS': 'CAP',
            'SYRUP': 'SYR', 'SYRUPS': 'SYR', 'SYP': 'SYR',
            'INJECTIONS': 'INJ', 'INJECTION': 'INJ', '1 AMP': 'INJ', 'AMP': 'INJ', 'AMPOULE': 'INJ', 'VIAL': 'INJ', 'IV': 'INJ', 'IM': 'INJ',
            'I V FLUD': 'IV FLUID', 'IV FLUIDS': 'IV FLUID', 'I V FLUD IN 24 HRS': 'IV FLUID', 'INFUSION': 'IV FLUID', 'IV INFUSION': 'IV FLUID',
            'OINTMENT': 'OINT', 'OINTMENTS': 'OINT',
            'CREAMS': 'CREAM',
            'GELS': 'GEL', 'JELLY': 'GEL',
            'EYE DROPS': 'EYE DROP',
            'EAR DROPS': 'EAR DROP',
            'NASAL DROPS': 'NASAL DROP',
            'NASAL SPRAYS': 'NASAL SPRAY',
            'DROPS (PAEDIATRIC)': 'DROPS', 'ORAL DROPS': 'DROPS', 'DROP': 'DROPS',
            'POWDERS': 'POWDER', 'ORAL POWDER': 'POWDER',
            'LOTIONS': 'LOTION',
            'SPRAYS': 'SPRAY',
            'PATCHES': 'PATCH',
            'SACHETS': 'SACHET', '1 SACHET': 'SACHET', 'GRANULES': 'SACHET',
            'LOZENGES': 'LOZENGE', 'TROCHE': 'LOZENGE',
            'SUSPENSION': 'SUSP', 'SUSPENSIONS': 'SUSP',
            'SOLUTION': 'SOLN', 'SOLUTIONS': 'SOLN', 'ORAL SOLUTION': 'SOLN',
            'SHAMPOOS': 'SHAMPOO',
            'SOAPS': 'SOAP', 'SOAP BAR': 'SOAP',
            'OILS': 'OIL',
            'INHALERS': 'INHALER', 'ROTACAP': 'INHALER', 'ROTACAPS': 'INHALER', 'INHALTION': 'INHALER', 'INHALATION': 'INHALER', 'MDI': 'INHALER',
            'RESPULE': 'RESPULES', 'NEBULISER': 'RESPULES', 'NEBULIZER': 'RESPULES',
            'MOUTHWASH': 'GARGLE', 'MOUTH WASH': 'GARGLE', 'GARGLES': 'GARGLE',
            'SUPPOSITORIES': 'SUPPOSITORY',
            'PESSARIES': 'PESSARY', 'VAGINAL PESSARY': 'PESSARY', 'VAGINAL TAB': 'PESSARY', 'VAGINAL TABLET': 'PESSARY'
        };
        if (rawForm && map[rawForm]) {
            return map[rawForm];
        }
        if (!rawForm && medName) {
            var m = (medName || '').toString().trim().toUpperCase().match(/\((SYRUPS?|SYR|SYP|TABLETS?|TABS?|CAPSULES?|CAPS?|INJECTIONS?|INJ|DROPS?|OINTMENTS?|OINT|CREAMS?|GELS?|SUSPENSIONS?|SUSP|SOLUTIONS?|SOLN|LOTIONS?|POWDERS?|SACHETS?|INHALERS?|RESPULES?)\)/i);
            if (m && m[1]) {
                var ext = m[1].toUpperCase();
                return map[ext] || ext;
            }
        }
        return rawForm;
    }

    function setMedTypeSelectValue($select, raw, medName) {
        if (!$select || !$select.length) return '';
        var norm = normalizeMedFormType(raw, medName);
        if (!norm) {
            $select.val('');
            return '';
        }
        var safeVal = norm.replace(/"/g, '&quot;');
        if (!$select.find('option[value="' + safeVal + '"]').length) {
            $select.append('<option value="' + $('<div>').text(norm).html() + '">' + $('<div>').text(norm).html() + '</option>');
        }
        $select.val(norm);
        return norm;
    }

    function setMedicineEditMode(row) {
        $('#med_item_id').val(row.id || 0);
        $('#med_name').val(row.name || '');
        $('#med_name').removeData('med-id');
        setMedTypeSelectValue($('#med_type'), row.type || '', row.name || '');
        ensureMedicineMasterOption($('#med_dosage'), row.dose || '');
        ensureMedicineMasterOption($('#med_when'), row.when || '');
        ensureMedicineMasterOption($('#med_freq_master'), row.freq || '');
        ensureMedicineMasterOption($('#med_where'), row.where || '');
        $('#med_dosage').val((row.dose || '').toString());
        $('#med_when').val((row.when || '').toString());
        $('#med_freq').val((row.freq || '').toString());
        $('#med_where').val((row.where || '').toString());
        $('#med_days').val(row.days || '');
        $('#med_qty').val(row.qty || '');
        $('#med_remark').val(row.remark || '');
        $('#btn_add_medicine').text('Update').removeClass('btn-primary').addClass('btn-warning');
        $('#btn_cancel_medicine_edit').show();
        $('#med_name').focus();
    }

    function renderMedicineSubstitutes(rows) {
        var list = rows || [];
        var $box = $('#substitute_box');
        var $rows = $('#substitute_rows');
        var $empty = $('#substitute_empty');
        $rows.empty();

        if (!list.length) {
            $empty.show();
            $box.show();
            return;
        }

        $empty.hide();
        list.forEach(function(row) {
            var medId = parseInt(row.id || 0, 10);
            var name = (row.med_name || '').toString();
            var type = (row.med_type || '').toString();
            var company = (row.company_name || '').toString();
            var text = name + (type ? ' [' + type + ']' : '');
            if (company) {
                text += ' - ' + company;
            }

            var card = '<div class="border rounded px-2 py-1 d-flex align-items-center gap-2">'
                + '<div class="small">' + $('<div>').text(text).html() + '</div>'
                + '<button type="button" class="btn btn-sm btn-outline-info btn-substitute-use" '
                    + 'data-id="' + medId + '" '
                    + 'data-name="' + $('<div>').text(name).html() + '" '
                    + 'data-type="' + $('<div>').text(type).html() + '">Use</button>'
                + '<button type="button" class="btn btn-sm btn-outline-success btn-substitute-add" '
                    + 'data-id="' + medId + '" '
                    + 'data-name="' + $('<div>').text(name).html() + '" '
                    + 'data-type="' + $('<div>').text(type).html() + '">+ Add</button>'
                + '</div>';
            $rows.append(card);
        });
        $box.show();
    }

    function loadMedicineSubstitutes(medId, medName) {
        medId = parseInt(medId || '0', 10);
        medName = (medName || '').toString().trim();
        if (medId <= 0 && medName === '') {
            $('#substitute_box').hide();
            return;
        }

        $('#substitute_note').text('loading...');
        $('#substitute_empty').show();
        $('#substitute_rows').empty();
        $('#substitute_box').show();

        var url = '<?= base_url('Opd_prescription/medicine_substitutes') ?>?med_id=' + encodeURIComponent(medId)
            + '&med_name=' + encodeURIComponent(medName);
        apiGet(url, function(data) {
            var rows = (data && data.rows) ? data.rows : [];
            $('#substitute_note').text(rows.length ? (rows.length + ' option(s)') : '');
            renderMedicineSubstitutes(rows);
        });
    }

    function loadMedicineList() {
        var sid = $('#opd_session_id').val() || 0;
        if (parseInt(sid, 10) <= 0) {
            renderMedicine([]);
            return;
        }
        apiGet('<?= base_url('Opd_prescription/medicine_list') ?>/' + sid, function(data) {
            renderMedicine(data.rows || []);
        });
    }

    function renderRxGroupModal(rows) {
        var $box = $('#rx_group_modal_list');
        if (!$box.length) {
            return;
        }

        rows = rows || [];
        var q = ($('#rx_group_search').val() || '').toString().trim().toLowerCase();
        var favMap = getRxGroupFavoriteMap();

        var filtered = rows.filter(function(row) {
            var id = parseInt(row.id || '0', 10);
            var name = (row.rx_group_name || '').toString().trim();
            if (id <= 0 || !name) {
                return false;
            }

            if (q && name.toLowerCase().indexOf(q) === -1) {
                return false;
            }

            if (activeRxGroupScope === 'favorite') {
                return !!favMap[id];
            }

            if (activeRxGroupScope === 'active') {
                return parseInt(row.med_count || '0', 10) > 0;
            }

            return true;
        });

        if (!filtered.length) {
            $box.html('<div class="text-muted small">No Rx groups found.</div>');
            return;
        }

        var html = '';
        filtered.forEach(function(row) {
            var id = parseInt(row.id || '0', 10);
            var name = (row.rx_group_name || '').toString().trim();
            if (id <= 0 || !name) {
                return;
            }

            var medCount = parseInt(row.med_count || '0', 10);
            var badge = medCount > 0 ? (' (' + medCount + ')') : '';
            html += '<div class="btn-group btn-group-sm mb-1">';
            html += '  <button type="button" class="btn btn-outline-warning js-rx-group-fav" data-id="' + id + '" title="Toggle favorite">' + (favMap[id] ? '★' : '☆') + '</button>';
            html += '  <button type="button" class="btn btn-outline-secondary js-rx-group-add" data-id="' + id + '" data-name="' + $('<div>').text(name).html() + '">' + $('<div>').text(name + badge).html() + '</button>';
            html += '  <button type="button" class="btn btn-outline-secondary dropdown-toggle dropdown-toggle-split js-rx-group-preview-toggle" data-id="' + id + '" data-bs-toggle="dropdown" aria-expanded="false"></button>';
            html += '  <ul class="dropdown-menu p-2" style="min-width:320px; max-width:420px;">';
            html += '      <li class="small text-muted js-rx-group-preview" data-id="' + id + '">Loading medicines...</li>';
            html += '      <li><hr class="dropdown-divider"></li>';
            html += '      <li><button type="button" class="dropdown-item js-rx-group-add" data-id="' + id + '" data-name="' + $('<div>').text(name).html() + '">+ Add this group</button></li>';
            html += '  </ul>';
            html += '</div>';
        });

        $box.html(html || '<div class="text-muted small">No Rx groups found.</div>');
    }

    function loadRxGroupCatalog() {
        apiGet('<?= base_url('Opd_prescription/save_rx_group_list') ?>/0', function(data) {
            rxGroupCache = data.rows || [];
            renderRxGroupModal(rxGroupCache);
        });
    }

    function getRxGroupFavoriteMap() {
        try {
            var raw = localStorage.getItem(rxGroupFavoritesKey);
            var list = raw ? JSON.parse(raw) : [];
            if (!Array.isArray(list)) {
                return {};
            }

            var out = {};
            list.forEach(function(item) {
                var id = parseInt(item || '0', 10);
                if (id > 0) {
                    out[id] = true;
                }
            });
            return out;
        } catch (e) {
            return {};
        }
    }

    function saveRxGroupFavoriteMap(map) {
        try {
            var ids = Object.keys(map || {}).filter(function(key) {
                return !!map[key];
            }).map(function(key) {
                return parseInt(key, 10);
            }).filter(function(id) {
                return id > 0;
            });
            localStorage.setItem(rxGroupFavoritesKey, JSON.stringify(ids));
        } catch (e) {}
    }

    function loadRxGroupPreview(rxGroupId, done) {
        rxGroupId = parseInt(rxGroupId || '0', 10);
        if (rxGroupId <= 0) {
            if (typeof done === 'function') {
                done([]);
            }
            return;
        }

        if (Array.isArray(rxGroupPreviewCache[rxGroupId])) {
            if (typeof done === 'function') {
                done(rxGroupPreviewCache[rxGroupId]);
            }
            return;
        }

        apiGet('<?= base_url('Opd_prescription/rx_group_medicine_list') ?>/' + rxGroupId, function(data) {
            var rows = data.rows || [];
            rxGroupPreviewCache[rxGroupId] = rows;
            if (typeof done === 'function') {
                done(rows);
            }
        });
    }

    $(document).on('click', '.js-rx-group-preview-toggle', function() {
        var rxGroupId = parseInt($(this).data('id') || '0', 10);
        var $target = $('.js-rx-group-preview[data-id="' + rxGroupId + '"]');
        if (!$target.length) {
            return;
        }

        $target.html('<span class="text-muted">Loading medicines...</span>');
        loadRxGroupPreview(rxGroupId, function(rows) {
            if (!rows.length) {
                $target.html('<span class="text-muted">No medicines in this group.</span>');
                return;
            }

            var html = '<div style="max-height:180px; overflow:auto;">';
            rows.forEach(function(row, index) {
                var med = ((row.med_type || '') + ' ' + (row.med_name || '')).trim();
                var dose = [row.dosage || '', row.dosage_when || '', row.dosage_freq || ''].join(' ').replace(/\s+/g, ' ').trim();
                html += '<div class="small mb-1">' + (index + 1) + '. ' + $('<div>').text(med).html();
                if (dose) {
                    html += ' <span class="text-muted">(' + $('<div>').text(dose).html() + ')</span>';
                }
                html += '</div>';
            });
            html += '</div>';
            $target.html(html);
        });
    });

    $(document).on('click', '.js-rx-group-fav', function() {
        var id = parseInt($(this).data('id') || '0', 10);
        if (id <= 0) {
            return;
        }

        var favMap = getRxGroupFavoriteMap();
        favMap[id] = !favMap[id];
        saveRxGroupFavoriteMap(favMap);
        renderRxGroupModal(rxGroupCache);
    });

    function applyRxGroupToSession(rxGroupId, rxGroupName) {
        rxGroupId = parseInt(rxGroupId || '0', 10);
        rxGroupName = (rxGroupName || '').toString().trim();
        if (rxGroupId <= 0) {
            return;
        }

        ensureSession(function(sid) {
            apiPost('<?= base_url('Opd_prescription/rx_group_apply_to_session') ?>', {
                opd_id: $('#opd_id').val(),
                opd_session_id: sid,
                rx_group_id: rxGroupId
            }, function(data) {
                if (parseInt(data.update || '0', 10) !== 1) {
                    $('.jsError').removeClass('text-success text-muted').addClass('text-danger').text((data.error_text || 'Unable to apply Rx-Group.').toString());
                    return;
                }

                $('#opd_session_id').val(data.opd_session_id || sid);
                loadMedicineList();
                if (rxGroupName) {
                    $('#rx_group_selected_name').text('Selected: ' + rxGroupName);
                }

                try {
                    var modalEl = document.getElementById('rxGroupSelectModal');
                    var modalInst = modalEl ? bootstrap.Modal.getInstance(modalEl) : null;
                    if (modalInst) {
                        modalInst.hide();
                    }
                } catch (e) {}

                $('.jsError').removeClass('text-danger text-muted').addClass('text-success').text((data.error_text || 'Rx-Group applied.').toString());
            });
        });
    }

    $(document).on('click', '.js-rx-group-add', function() {
        applyRxGroupToSession($(this).data('id'), $(this).data('name'));
    });

    $('#btn_open_rx_group_modal').on('click', function() {
        loadRxGroupCatalog();
        try {
            var modalEl = document.getElementById('rxGroupSelectModal');
            if (!modalEl) {
                return;
            }
            var modalInst = bootstrap.Modal.getOrCreateInstance(modalEl);
            modalInst.show();
        } catch (e) {}
    });

    // ---- Create Rx-Group from consult page ----
    var crgcMedicineList = [];
    var crgcMedSuggestRows = [];
    var currentSessionMedicineRows = [];

    function populateCrgcDoseMasters() {
        var cache = medicineDoseMasterCache || { dose: [], when: [], freq: [], where: [] };
        function fill(selectId, rows, placeholder) {
            var $sel = $('#' + selectId);
            $sel.html('<option value="">' + placeholder + '</option>');
            (rows || []).forEach(function(r) {
                var val = (r.dose_sign || r.dose_sign_desc || r.name || '').toString().trim();
                var label = (r.dose_sign_desc || r.dose_sign || r.name || '').toString().trim();
                if (val) {
                    $sel.append('<option value="' + $('<div>').text(val).html() + '">' + $('<div>').text(label).html() + '</option>');
                }
            });
        }
        fill('crgc_med_dose', cache.dose, 'Dose');
        fill('crgc_med_when', cache.when, 'When');
        fill('crgc_med_freq', cache.freq, 'Freq');
        fill('crgc_med_where', cache.where, 'Route');
    }

    function renderCrgcMedicineTable() {
        var $tbody = $('#crgc_med_table tbody');
        $tbody.empty();
        if (!crgcMedicineList.length) {
            $('#crgc_med_list_wrap').hide();
            $('#crgc_med_count').text('0');
            return;
        }
        $('#crgc_med_list_wrap').show();
        $('#crgc_med_count').text(crgcMedicineList.length);
        crgcMedicineList.forEach(function(m, idx) {
            $tbody.append('<tr>'
                + '<td>' + $('<div>').text(m.med_name).html() + '</td>'
                + '<td>' + $('<div>').text(m.med_type).html() + '</td>'
                + '<td>' + $('<div>').text(m.dosage).html() + '</td>'
                + '<td>' + $('<div>').text(m.dosage_when).html() + '</td>'
                + '<td>' + $('<div>').text(m.dosage_freq).html() + '</td>'
                + '<td>' + $('<div>').text(m.no_of_days).html() + '</td>'
                + '<td>' + $('<div>').text(m.dosage_where).html() + '</td>'
                + '<td><button type="button" class="btn btn-danger btn-sm py-0 px-1 crgc-med-remove" data-idx="' + idx + '">✕</button></td>'
                + '</tr>');
        });
    }

    function clearCrgcMedForm() {
        $('#crgc_med_name').val('').removeData('med-id').removeData('med-type');
        $('#crgc_med_type,#crgc_med_days,#crgc_med_qty,#crgc_med_remark').val('');
        $('#crgc_med_dose,#crgc_med_when,#crgc_med_freq,#crgc_med_where').val('');
        $('#crgc_med_suggest').html('');
        crgcMedSuggestRows = [];
    }

    function openCreateRxGroupModal() {
        var complaints = ($('#complaints').val() || '').trim();
        var diagnosis = ($('#diagnosis').val() || '').trim();
        $('#crgc_name').val('');
        $('#crgc_complaints').val(complaints);
        $('#crgc_diagnosis').val(diagnosis);
        $('#crgc_investigation').val('');
        $('#crgc_finding').val('');
        $('#crgc_msg').hide().text('');
        crgcMedicineList = [];
        clearCrgcMedForm();
        renderCrgcMedicineTable();
        populateCrgcDoseMasters();
        // Show current session medicines as quick-add checkboxes
        renderCrgcSessionMedsList();
        try {
            bootstrap.Modal.getOrCreateInstance(document.getElementById('rxGroupCreateModal')).show();
        } catch (e) {}
    }

    function renderCrgcSessionMedsList() {
        var rows = currentSessionMedicineRows || [];
        var $wrap = $('#crgc_session_meds_wrap');
        var $list = $('#crgc_session_meds_list');
        $list.empty();
        if (!rows.length) {
            $wrap.hide();
            return;
        }
        $wrap.show();
        rows.forEach(function(row, idx) {
            var label = [row.med_type, row.med_name].filter(Boolean).join(' ');
            var dose = [row.dosage_label || row.dosage, row.dosage_when_label || row.dosage_when, row.dosage_freq_label || row.dosage_freq].filter(Boolean).join(' ');
            if (dose) { label += ' (' + dose + ')'; }
            var checked = true; // pre-checked by default
            var id = 'crgc_smed_' + idx;
            $list.append(
                '<div class="form-check form-check-inline border rounded px-2 py-1">'
                + '<input class="form-check-input crgc-smed-cb" type="checkbox" id="' + id + '" data-idx="' + idx + '"' + (checked ? ' checked' : '') + '>'
                + '<label class="form-check-label small" for="' + id + '">'
                + $('<div>').text(label).html()
                + '</label></div>'
            );
        });
        // Pre-populate crgcMedicineList from checked rows
        crgcMedicineList = rows.map(function(row) {
            return {
                med_id: parseInt(row.med_id || row.id || 0, 10),
                med_name: (row.med_name || '').trim(),
                med_type: (row.med_type || '').trim(),
                genericname: '',
                dosage: (row.dosage || '').trim(),
                dosage_when: (row.dosage_when || '').trim(),
                dosage_freq: (row.dosage_freq || '').trim(),
                dosage_where: (row.dosage_where || '').trim(),
                no_of_days: (row.no_of_days || '').trim(),
                qty: (row.qty || '').trim(),
                remark: (row.remark || '').trim()
            };
        });
        renderCrgcMedicineTable();
    }

    // When a session-medicine checkbox is toggled, add/remove from crgcMedicineList
    $(document).on('change', '.crgc-smed-cb', function() {
        var rows = currentSessionMedicineRows || [];
        var checked = [];
        $('.crgc-smed-cb:checked').each(function() {
            var idx = parseInt($(this).data('idx') || '0', 10);
            if (rows[idx]) { checked.push(idx); }
        });
        // Rebuild from checked session rows, then keep any manually added medicines
        var sessionNames = rows.map(function(r) { return (r.med_name || '').trim().toUpperCase(); });
        var manual = crgcMedicineList.filter(function(m) {
            return sessionNames.indexOf((m.med_name || '').trim().toUpperCase()) === -1;
        });
        var fromSession = checked.map(function(idx) {
            var row = rows[idx];
            return {
                med_id: parseInt(row.med_id || row.id || 0, 10),
                med_name: (row.med_name || '').trim(),
                med_type: (row.med_type || '').trim(),
                genericname: '',
                dosage: (row.dosage || '').trim(),
                dosage_when: (row.dosage_when || '').trim(),
                dosage_freq: (row.dosage_freq || '').trim(),
                dosage_where: (row.dosage_where || '').trim(),
                no_of_days: (row.no_of_days || '').trim(),
                qty: (row.qty || '').trim(),
                remark: (row.remark || '').trim()
            };
        });
        crgcMedicineList = fromSession.concat(manual);
        renderCrgcMedicineTable();
    });

    // Medicine name autocomplete inside create modal
    $('#crgc_med_name').on('input', function() {
        var q = ($(this).val() || '').trim();
        if (crgcMedInputTimer) {
            clearTimeout(crgcMedInputTimer);
            crgcMedInputTimer = null;
        }
        if (q.length < 1) {
            crgcMedSuggestRows = [];
            $('#crgc_med_suggest').html('');
            return;
        }
        crgcMedInputTimer = setTimeout(function() {
            fetchMedicineSuggestions(q, 'all', function(rows) {
            crgcMedSuggestRows = rows || [];
            var html = '';
            crgcMedSuggestRows.forEach(function(row) {
                html += '<option value="' + $('<div>').text(getMedicineSuggestionLabel(row)).html() + '"'
                    + ' data-type="' + $('<div>').text(row.med_type || '').html() + '"></option>';
            });
            $('#crgc_med_suggest').html(html);

            // Auto-fill type if exact name match (Chrome fires input on datalist pick)
            var matched = findMedicineSuggestionRow(crgcMedSuggestRows, $('#crgc_med_name').val() || '');
            if (matched) {
                $('#crgc_med_type').val(matched.med_type || '');
                $('#crgc_med_name').data('med-id', parseInt(matched.id || 0, 10));
            }
            });
        }, 180);
    });

    $('#crgc_med_name').on('change', function() {
        var matched = findMedicineSuggestionRow(crgcMedSuggestRows, $('#crgc_med_name').val() || '');
        if (matched) {
            $('#crgc_med_type').val(matched.med_type || '');
            $('#crgc_med_name').data('med-id', parseInt(matched.id || 0, 10));
        }
    });

    $('#btn_crgc_add_med').on('click', function() {
        var medInputValue = ($('#crgc_med_name').val() || '').trim();
        var matchedRow = findMedicineSuggestionRow(crgcMedSuggestRows, medInputValue);
        var medName = matchedRow ? (matchedRow.med_name || '').toString().trim() : medInputValue;

        if (matchedRow) {
            $('#crgc_med_name').data('med-id', parseInt(matchedRow.id || 0, 10));
            if (!($('#crgc_med_type').val() || '').trim()) {
                $('#crgc_med_type').val((matchedRow.med_type || '').toString());
            }
        }

        if (!medName) {
            $('#crgc_med_name').focus();
            return;
        }
        crgcMedicineList.push({
            med_id: parseInt($('#crgc_med_name').data('med-id') || 0, 10),
            med_name: medName,
            med_type: ($('#crgc_med_type').val() || '').trim(),
            genericname: '',
            dosage: ($('#crgc_med_dose').val() || '').trim(),
            dosage_when: ($('#crgc_med_when').val() || '').trim(),
            dosage_freq: ($('#crgc_med_freq').val() || '').trim(),
            dosage_where: ($('#crgc_med_where').val() || '').trim(),
            no_of_days: ($('#crgc_med_days').val() || '').trim(),
            qty: ($('#crgc_med_qty').val() || '').trim(),
            remark: ($('#crgc_med_remark').val() || '').trim()
        });
        renderCrgcMedicineTable();
        clearCrgcMedForm();
        $('#crgc_med_name').focus();
    });

    $(document).on('click', '.crgc-med-remove', function() {
        var idx = parseInt($(this).data('idx') || '0', 10);
        crgcMedicineList.splice(idx, 1);
        renderCrgcMedicineTable();
    });

    function saveCrgcMedicines(rxId, medicines, done) {
        if (!medicines.length) {
            done();
            return;
        }
        var med = medicines[0];
        var rest = medicines.slice(1);
        var payload = {
            item_id: 0,
            med_id: med.med_id || 0,
            med_name: med.med_name,
            med_type: med.med_type,
            genericname: med.genericname || '',
            dosage: med.dosage,
            dosage_when: med.dosage_when,
            dosage_freq: med.dosage_freq,
            no_of_days: med.no_of_days,
            qty: med.qty,
            dosage_where: med.dosage_where,
            remark: med.remark
        };
        apiPost('<?= base_url('Opd_prescription/rx_group_medicine_save') ?>/' + rxId, payload, function() {
            saveCrgcMedicines(rxId, rest, done);
        });
    }

    function saveCreateRxGroup(andApply) {
        var name = ($('#crgc_name').val() || '').trim();
        if (!name) {
            $('#crgc_msg').text('Rx-Group Name is required.').show();
            return;
        }
        $('#crgc_msg').hide();
        $('#btn_crgc_save,#btn_crgc_save_apply').prop('disabled', true);

        var payload = {
            id: 0,
            rx_group_name: name,
            complaints: ($('#crgc_complaints').val() || '').trim(),
            diagnosis: ($('#crgc_diagnosis').val() || '').trim(),
            investigation: ($('#crgc_investigation').val() || '').trim(),
            finding_examinations: ($('#crgc_finding').val() || '').trim()
        };

        apiPost('<?= base_url('Opd_prescription/rx_group_save') ?>', payload, function(data) {
            if (parseInt(data.update || '0', 10) !== 1) {
                $('#btn_crgc_save,#btn_crgc_save_apply').prop('disabled', false);
                $('#crgc_msg').text(data.error_text || 'Unable to save Rx-Group.').show();
                return;
            }
            var newId = parseInt(data.insertid || '0', 10);
            var newName = name;
            var medicinesToSave = crgcMedicineList.slice();

            saveCrgcMedicines(newId, medicinesToSave, function() {
                $('#btn_crgc_save,#btn_crgc_save_apply').prop('disabled', false);
                loadRxGroupCatalog();
                try {
                    bootstrap.Modal.getInstance(document.getElementById('rxGroupCreateModal')).hide();
                } catch (e) {}
                var msgPart = medicinesToSave.length > 0 ? ' with ' + medicinesToSave.length + ' medicine(s).' : '.';
                $('.jsError').removeClass('text-danger text-muted').addClass('text-success').text('Rx-Group "' + newName + '" created' + msgPart);
                if (andApply && newId > 0) {
                    applyRxGroupToSession(newId, newName);
                }
            });
        });
    }

    $('#btn_create_rx_group_modal').on('click', function() {
        openCreateRxGroupModal();
    });

    $('#btn_crgc_save').on('click', function() {
        saveCreateRxGroup(false);
    });

    $('#btn_crgc_save_apply').on('click', function() {
        saveCreateRxGroup(true);
    });

    $('#rx_group_search').on('input', function() {
        renderRxGroupModal(rxGroupCache);
    });

    $(document).on('click', '.rx-group-scope-btn', function() {
        activeRxGroupScope = ($(this).data('scope') || 'active').toString();
        $('.rx-group-scope-btn').removeClass('active');
        $(this).addClass('active');
        renderRxGroupModal(rxGroupCache);
    });

    function getMedicineSuggestionLabel(row) {
        var name = (row && row.med_name ? row.med_name : '').toString().trim();
        var type = (row && row.med_type ? row.med_type : '').toString().trim();
        if (!name) {
            return '';
        }
        return type ? (name + ' (' + type + ')') : name;
    }

    function findMedicineSuggestionRow(rows, inputValue) {
        var probe = (inputValue || '').toString().trim().toUpperCase();
        if (!probe) {
            return null;
        }

        for (var i = 0; i < rows.length; i++) {
            var row = rows[i] || {};
            var rowName = (row.med_name || '').toString().trim().toUpperCase();
            if (rowName && rowName === probe) {
                return row;
            }
        }

        for (var j = 0; j < rows.length; j++) {
            var label = getMedicineSuggestionLabel(rows[j]).toUpperCase();
            if (label && label === probe) {
                return rows[j];
            }
        }

        return null;
    }

    function autoSelectDefaultRoute(medType, $select) {
        if (!$select.length) return;
        if ($select.val()) return;
        var type = (medType || '').toString().trim().toUpperCase();
        var targetText = 'ORAL';
        if (['INJ', 'INJECTION', 'IV', 'IM', 'INFUSION', 'IV FLUID'].indexOf(type) !== -1) {
            targetText = 'INJ';
        } else if (['CREAM', 'OINT', 'OINTMENT', 'GEL', 'LOTION', 'PATCH', 'SHAMPOO', 'SOAP', 'OIL', 'SPRAY', 'DUSTING POWDER', 'PAINT', 'EYE OINT', 'GARGLE'].indexOf(type) !== -1) {
            targetText = 'TOPICAL';
        } else if (['EYE DROP', 'EAR DROP', 'NASAL DROP', 'DROPS'].indexOf(type) !== -1) {
            targetText = 'DROP';
        } else if (['RESPULES', 'INHALER', 'NASAL SPRAY'].indexOf(type) !== -1) {
            targetText = 'INHAL';
        } else if (['SUPPOSITORY', 'PESSARY'].indexOf(type) !== -1) {
            targetText = 'RECT';
        }

        var matchedVal = '';
        $select.find('option').each(function() {
            var txt = ($(this).text() || '').toUpperCase();
            var val = ($(this).val() || '').toUpperCase();
            if (txt.indexOf(targetText) !== -1 || val.indexOf(targetText) !== -1) {
                matchedVal = $(this).val();
                return false;
            }
        });

        if (!matchedVal && targetText === 'ORAL') {
            $select.find('option').each(function() {
                var txt = ($(this).text() || '').toUpperCase();
                if (txt.indexOf('ORAL') !== -1 || txt.indexOf('MOUTH') !== -1 || txt.indexOf('PO') !== -1) {
                    matchedVal = $(this).val();
                    return false;
                }
            });
        }

        if (!matchedVal) {
            var label = targetText === 'ORAL' ? 'Oral (PO)' : (targetText === 'INJ' ? 'Injection' : (targetText === 'TOPICAL' ? 'Topical' : (targetText === 'INHAL' ? 'Inhalation' : (targetText === 'RECT' ? 'Rectal' : 'Drop'))));
            ensureMedicineMasterOption($select, label);
            matchedVal = label;
        }

        if (matchedVal) {
            $select.val(matchedVal).trigger('change');
        }
    }

    function autoCalculateMedQty() {
        var freqStr = ($('#med_freq').val() || '').toString().trim().toUpperCase();
        var daysStr = ($('#med_days').val() || '').toString().trim();
        var days = parseInt(daysStr, 10) || 0;
        if (days <= 0) return;

        var multiplier = 1;
        if (freqStr === 'OD' || freqStr === 'ONCE A DAY' || freqStr === 'HS' || freqStr === 'STAT') {
            multiplier = 1;
        } else if (freqStr === 'BD' || freqStr === 'BID' || freqStr === 'TWICE A DAY' || freqStr === '2 TIMES A DAY') {
            multiplier = 2;
        } else if (freqStr === 'TDS' || freqStr === 'TID' || freqStr === 'THRICE A DAY' || freqStr === '3 TIMES A DAY') {
            multiplier = 3;
        } else if (freqStr === 'QID' || freqStr === '4 TIMES A DAY') {
            multiplier = 4;
        } else if (freqStr.indexOf('ALTERNATE') !== -1 || freqStr.indexOf('QOD') !== -1) {
            multiplier = 0.5;
        } else {
            var numMatch = freqStr.match(/(\d+)\s*(?:TIMES|X)/);
            if (numMatch) {
                multiplier = parseInt(numMatch[1], 10) || 1;
            }
        }

        var totalQty = Math.ceil(multiplier * days);
        if (totalQty > 0) {
            $('#med_qty').val(totalQty);
        }
    }

    $(document).on('click', '.med-chip', function(e) {
        e.preventDefault();
        var targetId = $(this).data('target');
        var val = $(this).data('value');
        if (!targetId || !val) return;
        var $el = $('#' + targetId);
        if ($el.is('select')) {
            ensureMedicineMasterOption($el, val);
            $el.val(val).trigger('change');
        } else {
            $el.val(val).trigger('input').trigger('change');
        }
        autoCalculateMedQty();
    });

    $('#med_freq, #med_days').on('input change', function() {
        autoCalculateMedQty();
    });

    $('#med_type').on('input change', function() {
        if (!$('#med_where').val()) {
            autoSelectDefaultRoute($(this).val(), $('#med_where'));
        }
        if ($('#med_dosage_dd').is(':visible') || $('#med_dosage').is(':focus')) {
            var q = ($('#med_dosage').val() || '').trim();
            renderMedDosageDropdown(getMedDosageSuggestions(q));
        }
    });

    var isApplyingMedicineSelection = false;
    var medMasterSyncTimer = null;

    function updateLocalMedicineMasterCache(medId, medName, defaults) {
        var upperName = (medName || '').toString().trim().toUpperCase();
        (medicineSuggestRows || []).forEach(function(r) {
            if ((medId > 0 && parseInt(r.id || 0, 10) === medId) || (upperName && (r.med_name || '').toString().trim().toUpperCase() === upperName)) {
                if (defaults.med_type) { r.med_type = defaults.med_type; }
                if (defaults.dosage !== undefined && defaults.dosage !== '') { r.dosage = defaults.dosage; }
                if (defaults.dosage_when !== undefined && defaults.dosage_when !== '') { r.dosage_when = defaults.dosage_when; }
                if (defaults.dosage_freq !== undefined && defaults.dosage_freq !== '') { r.dosage_freq = defaults.dosage_freq; }
                if (defaults.dosage_where !== undefined && defaults.dosage_where !== '') { r.dosage_where = defaults.dosage_where; }
                if (defaults.no_of_days !== undefined && defaults.no_of_days !== '') { r.no_of_days = defaults.no_of_days; }
                if (defaults.qty !== undefined && defaults.qty !== '') { r.qty = defaults.qty; }
                if (defaults.remark !== undefined && defaults.remark !== '') { r.remark = defaults.remark; }
            }
        });
        medicineSearchCache = {};
        try {
            localStorage.removeItem(medicineSearchLocalDbKey);
        } catch (e) {}
    }

    function scheduleSyncMedicineMasterDefaults() {
        if (isApplyingMedicineSelection) {
            return;
        }
        var medName = ($('#med_name').val() || '').toString().trim();
        var medId = parseInt($('#med_name').data('med-id') || '0', 10);
        if (!medName && medId <= 0) {
            return;
        }
        if (medMasterSyncTimer) {
            clearTimeout(medMasterSyncTimer);
        }
        medMasterSyncTimer = setTimeout(function() {
            medMasterSyncTimer = null;
            var curName = ($('#med_name').val() || '').toString().trim();
            var curId = parseInt($('#med_name').data('med-id') || '0', 10);
            if (!curName && curId <= 0) {
                return;
            }
            var defaults = {
                med_id: curId,
                med_name: curName,
                med_type: ($('#med_type').val() || '').toString().trim(),
                dosage: ($('#med_dosage').val() || '').toString().trim(),
                dosage_when: ($('#med_when').val() || '').toString().trim(),
                dosage_freq: ($('#med_freq').val() || '').toString().trim(),
                dosage_where: ($('#med_where').val() || '').toString().trim(),
                no_of_days: ($('#med_days').val() || '').toString().trim(),
                qty: ($('#med_qty').val() || '').toString().trim(),
                remark: ($('#med_remark').val() || '').toString().trim()
            };
            updateLocalMedicineMasterCache(curId, curName, defaults);
            apiPost('<?= base_url('Opd_prescription/medicine_sync_master_defaults') ?>', defaults, function() {});
        }, 350);
    }

    function applyMedicineSelection(rowData) {
        isApplyingMedicineSelection = true;
        var medName = (rowData.med_name || '').toString().trim();
        if (medName) { $('#med_name').val(medName); }
        var resolvedMedType = setMedTypeSelectValue($('#med_type'), (rowData.med_type || '').toString(), medName);

        var dosage = (rowData.dosage || '').toString().trim();
        var whenValue = (rowData.dosage_when || '').toString().trim();
        var freqValue = (rowData.dosage_freq || '').toString().trim();
        var whereValue = (rowData.dosage_where || '').toString().trim();
        var daysValue = (rowData.no_of_days || '').toString().trim();
        var qtyValue = (rowData.qty || '').toString().trim();
        var remarkValue = (rowData.remark || '').toString().trim();
        if (/^\d+$/.test(dosage)) { dosage = ''; }
        if (/^\d+$/.test(whenValue)) { whenValue = ''; }
        if (/^\d+$/.test(freqValue)) { freqValue = ''; }
        if (/^\d+$/.test(whereValue)) { whereValue = ''; }

        if (dosage) {
            ensureMedicineMasterOption($('#med_dosage'), dosage);
            $('#med_dosage').val(dosage).trigger('change');
        } else {
            $('#med_dosage').val('').trigger('change');
        }
        if (whenValue) {
            ensureMedicineMasterOption($('#med_when'), whenValue);
            setMedicineSelectByLabel('med_when', whenValue);
        } else {
            $('#med_when').val('').trigger('change');
        }
        if (freqValue) {
            ensureMedicineMasterOption($('#med_freq_master'), freqValue);
            $('#med_freq').val(freqValue).trigger('change');
        } else {
            $('#med_freq').val('').trigger('change');
        }
        if (whereValue) {
            ensureMedicineMasterOption($('#med_where'), whereValue);
            setMedicineSelectByLabel('med_where', whereValue);
        } else {
            $('#med_where').val('').trigger('change');
            autoSelectDefaultRoute(resolvedMedType || rowData.med_type || $('#med_type').val(), $('#med_where'));
        }
        if (daysValue) {
            $('#med_days').val(daysValue);
        } else {
            $('#med_days').val('');
        }
        if (qtyValue) {
            $('#med_qty').val(qtyValue);
        } else {
            autoCalculateMedQty();
        }
        if (remarkValue) {
            $('#med_remark').val(remarkValue);
        } else {
            $('#med_remark').val('');
        }

        isApplyingMedicineSelection = false;
        var medId = parseInt(rowData.id || 0, 10);
        var isFav = parseInt(rowData.is_favorite || 0, 10) === 1;
        if (medId > 0) {
            $('#med_name').data('med-id', medId);
            $('#btn_toggle_med_favorite')
                .data('med-id', medId)
                .text(isFav ? '★' : '☆')
                .removeClass('btn-outline-warning btn-warning')
                .addClass(isFav ? 'btn-warning' : 'btn-outline-warning')
                .show();
            loadMedicineSubstitutes(medId, medName);
        }
    }

    $('#med_type, #med_dosage, #med_freq, #med_when, #med_where, #med_days, #med_remark').on('change blur', function() {
        scheduleSyncMedicineMasterDefaults();
    });

    var medNameHighlightIdx = -1;

    function highlightMedNameItem(idx) {
        var $items = $('#med_name_dd .med-name-dd-item');
        if (!$items.length) return;
        if (idx < 0) idx = 0;
        if (idx >= $items.length) idx = $items.length - 1;
        medNameHighlightIdx = idx;

        $items.css('background', '').removeClass('active-dd-item');
        var $target = $items.eq(medNameHighlightIdx);
        $target.css('background', '#e2ebff').addClass('active-dd-item');

        var container = document.getElementById('med_name_dd');
        var elem = $target[0];
        if (container && elem) {
            var cTop = container.scrollTop;
            var cBottom = cTop + container.clientHeight;
            var eTop = elem.offsetTop;
            var eBottom = eTop + elem.offsetHeight;
            if (eTop < cTop) {
                container.scrollTop = eTop;
            } else if (eBottom > cBottom) {
                container.scrollTop = eBottom - container.clientHeight;
            }
        }
    }

    function renderMedNameDropdown(rows) {
        var $dd = $('#med_name_dd').empty();
        medicineSuggestRows = rows || [];
        medNameHighlightIdx = -1;
        if (!medicineSuggestRows.length) {
            $dd.hide();
            return;
        }

        medicineSuggestRows.forEach(function(row, idx) {
            var medName = (row.med_name || '').toString().trim();
            var medType = (row.med_type || '').toString().trim();
            var genericName = (row.genericname || row.med_salt || '').toString().trim();
            if (['-', '--', '0', 'NA', 'N/A', 'NOT_FOUND'].indexOf(genericName.toUpperCase()) !== -1) {
                genericName = '';
            }
            var isFav = parseInt(row.is_favorite || 0, 10) === 1;

            var $item = $('<div class="px-3 py-2 border-bottom d-flex justify-content-between align-items-center med-name-dd-item" data-idx="' + idx + '" style="cursor:pointer;"></div>');
            var $left = $('<div></div>');
            $left.append('<strong class="text-primary fs-6">' + $('<div>').text(medName).html() + '</strong>');
            if (medType) {
                $left.append('<span class="badge bg-secondary ms-2">' + $('<div>').text(medType).html() + '</span>');
            }
            if (genericName) {
                $left.append('<small class="text-muted d-block">' + $('<div>').text(genericName).html() + '</small>');
            }
            $item.append($left);
            if (isFav) {
                $item.append('<span class="text-warning fw-bold">★</span>');
            }

            $item.on('mouseenter', function() {
                highlightMedNameItem(idx);
            });
            $item.on('mouseleave', function() {
                $(this).css('background', '');
            });
            $item.on('mousedown', function(e) { e.preventDefault(); });
            $item.on('click', function() {
                applyMedicineSelection(row);
                $dd.hide().empty();
                medNameHighlightIdx = -1;
                setTimeout(function() { $('#med_type').focus(); }, 30);
            });

            $dd.append($item);
        });

        $dd.show();
    }

    $('#med_name').on('input focus', function() {
        var q = ($(this).val() || '').trim();
        if (medInputTimer) {
            clearTimeout(medInputTimer);
            medInputTimer = null;
        }
        if (q.length < 1) {
            medicineSuggestRows = [];
            $('#med_name_dd').hide().empty();
            medNameHighlightIdx = -1;
            return;
        }
        medInputTimer = setTimeout(function() {
            fetchMedicineSuggestions(q, activeMedicineScope, function(rows) {
                renderMedNameDropdown(rows);
            });
        }, 120);
    }).on('blur', function() {
        setTimeout(function() { $('#med_name_dd').hide(); medNameHighlightIdx = -1; }, 200);
    }).on('keydown', function(e) {
        var $dd = $('#med_name_dd');
        var isVisible = $dd.is(':visible') && medicineSuggestRows.length > 0;

        if (e.key === 'ArrowDown') {
            if (!isVisible) {
                var q = ($(this).val() || '').trim();
                if (q.length >= 1) {
                    fetchMedicineSuggestions(q, activeMedicineScope, function(rows) {
                        renderMedNameDropdown(rows);
                        highlightMedNameItem(0);
                    });
                }
                return;
            }
            e.preventDefault();
            var nextIdx = medNameHighlightIdx + 1;
            if (nextIdx >= medicineSuggestRows.length) nextIdx = 0;
            highlightMedNameItem(nextIdx);
        } else if (e.key === 'ArrowUp') {
            if (!isVisible) return;
            e.preventDefault();
            var prevIdx = medNameHighlightIdx - 1;
            if (prevIdx < 0) prevIdx = medicineSuggestRows.length - 1;
            highlightMedNameItem(prevIdx);
        } else if (e.key === 'Enter' || e.key === 'Tab') {
            if (e.key === 'Tab' && e.shiftKey) {
                $dd.hide().empty();
                medNameHighlightIdx = -1;
                return;
            }
            if (isVisible) {
                e.preventDefault();
                var shouldSelect = medNameHighlightIdx >= 0 || e.key === 'Enter';
                if (shouldSelect) {
                    var targetIdx = medNameHighlightIdx >= 0 ? medNameHighlightIdx : 0;
                    if (medicineSuggestRows[targetIdx]) {
                        applyMedicineSelection(medicineSuggestRows[targetIdx]);
                    }
                }
                $dd.hide().empty();
                medNameHighlightIdx = -1;
                setTimeout(function() { $('#med_type').focus(); }, 30);
            } else if (e.key === 'Enter') {
                e.preventDefault();
                setTimeout(function() { $('#med_type').focus(); }, 30);
            }
        } else if (e.key === 'Escape') {
            $dd.hide().empty();
            medNameHighlightIdx = -1;
        }
    });

    $('#med_name').on('change', function() {
        var val = ($(this).val() || '').trim();
        var matchedRow = findMedicineSuggestionRow(medicineSuggestRows, val);
        if (matchedRow) {
            applyMedicineSelection(matchedRow);
            return;
        }
        $('#med_name').removeData('med-id');
        $('#btn_toggle_med_favorite').hide().data('med-id', 0).text('☆').removeClass('btn-warning').addClass('btn-outline-warning');
        $('#substitute_box').hide();
    });

    if (!$('#btn_toggle_med_favorite').length) {
        $('#med_name').closest('.col-md-4').append('<button type="button" class="btn btn-sm btn-outline-warning mt-1" id="btn_toggle_med_favorite" style="display:none;">☆</button>');
    }



    $('#btn_toggle_med_favorite').on('click', function() {
        var medId = parseInt($(this).data('med-id') || '0', 10);
        if (medId <= 0) {
            $('.jsError').removeClass('text-success text-muted').addClass('text-danger').text('Select medicine from suggestion to mark favorite.');
            return;
        }

        var $btn = $(this);
        apiPost('<?= base_url('Opd_prescription/medicine_favorite_toggle') ?>', { med_id: medId }, function(data) {
            if (parseInt(data.update || 0, 10) !== 1) {
                $('.jsError').removeClass('text-success text-muted').addClass('text-danger').text(data.error_text || 'Unable to update favorite.');
                return;
            }

            var isFav = parseInt(data.is_favorite || 0, 10) === 1;
            $btn.text(isFav ? '★' : '☆')
                .removeClass('btn-outline-warning btn-warning')
                .addClass(isFav ? 'btn-warning' : 'btn-outline-warning');

            $('.jsError').removeClass('text-danger text-muted').addClass('text-success').text(data.error_text || (isFav ? 'Added to favorites' : 'Removed from favorites'));
            if (($('#med_name').val() || '').trim().length >= 1) {
                $('#med_name').trigger('input');
            }
        });
    });

    $('#btn_add_medicine').on('click', function() {
        var medId = parseInt($('#med_item_id').val() || '0', 10);
        var medInputValue = ($('#med_name').val() || '').trim();
        var matchedRow = findMedicineSuggestionRow(medicineSuggestRows, medInputValue);
        var medName = matchedRow ? (matchedRow.med_name || '').toString().trim() : medInputValue;

        if (matchedRow) {
            $('#med_name').data('med-id', parseInt(matchedRow.id || 0, 10));
            if (!($('#med_type').val() || '').trim()) {
                setMedTypeSelectValue($('#med_type'), (matchedRow.med_type || '').toString(), medName);
            }
        }

        if (!medName) {
            return;
        }

        if (!($('#med_where').val() || '').trim()) {
            autoSelectDefaultRoute($('#med_type').val(), $('#med_where'));
        }
        if (!($('#med_qty').val() || '').trim()) {
            autoCalculateMedQty();
        }

        ensureSession(function(sid) {
            var payload = {
                opd_id: $('#opd_id').val(),
                opd_session_id: sid,
                med_id: parseInt($('#med_name').data('med-id') || '0', 10),
                med_name: medName,
                med_type: $('#med_type').val(),
                dosage: $('#med_dosage').val(),
                dosage_when: $('#med_when').val(),
                dosage_freq: $('#med_freq').val(),
                dosage_where: $('#med_where').val(),
                no_of_days: $('#med_days').val(),
                qty: $('#med_qty').val(),
                remark: $('#med_remark').val()
            };
            var url = medId > 0
                ? '<?= base_url('Opd_prescription/medicine_update') ?>/' + medId
                : '<?= base_url('Opd_prescription/medicine_add') ?>';

            apiPost(url, payload, function(data) {
                if (data.update == 1) {
                    $('#opd_session_id').val(data.opd_session_id || sid);
                    clearMedicineForm(true);
                    loadMedicineList();
                    updateLocalMedicineMasterCache(payload.med_id, payload.med_name, payload);
                    $('.jsError').removeClass('text-danger text-muted').addClass('text-success').text(data.error_text || 'Medicine saved.');
                    // Keep typing flow fast: move cursor back to medicine field.
                    setTimeout(function() {
                        var $medName = $('#med_name');
                        $medName.trigger('focus');
                        $medName.trigger('select');
                    }, 20);
                } else {
                    $('.jsError').removeClass('text-success text-muted').addClass('text-danger').text(data.error_text || 'Unable to save medicine.');
                }
            });
        });
    });

    $('#btn_cancel_medicine_edit').on('click', function() {
        clearMedicineForm(true);
    });

    $(document).on('click', '.btn-edit-med', function() {
        setMedicineEditMode({
            id: $(this).data('id') || 0,
            name: $(this).data('name') || '',
            type: $(this).data('type') || '',
            dose: $(this).data('dose') || '',
            when: $(this).data('when') || '',
            freq: $(this).data('freq') || '',
            where: $(this).data('where') || '',
            days: $(this).data('days') || '',
            qty: $(this).data('qty') || '',
            remark: $(this).data('remark') || ''
        });
    });

    $(document).on('click', '.btn-del-med', function() {
        var id = $(this).data('id');
        apiPost('<?= base_url('Opd_prescription/medicine_remove') ?>/' + id, {}, function() {
            if (parseInt($('#med_item_id').val() || '0', 10) === parseInt(id || '0', 10)) {
                clearMedicineForm(true);
            }
            loadMedicineList();
        });
    });

    $(document).on('click', '#btn_clear_medicine', function() {
        var ids = [];
        $('#tbl_medicine tbody .btn-del-med').each(function() {
            var id = parseInt($(this).data('id') || '0', 10);
            if (id > 0) {
                ids.push(id);
            }
        });

        if (!ids.length) {
            return;
        }

        if (!confirm('Are you sure you want to remove all prescribed medicines?')) {
            return;
        }

        var idx = 0;
        function removeNext() {
            if (idx >= ids.length) {
                clearMedicineForm(true);
                loadMedicineList();
                $('.jsError').removeClass('text-danger text-muted').addClass('text-success').text('All medicines removed.');
                markDirty('Medicine list cleared');
                return;
            }

            var id = ids[idx++];
            apiPost('<?= base_url('Opd_prescription/medicine_remove') ?>/' + id, {}, function() {
                removeNext();
            });
        }
        removeNext();
    });

    $(document).on('click', '.med-chip', function() {
        var target = $(this).data('target');
        var value = $(this).data('value') || '';
        if (!target || !$('#' + target).length) {
            return;
        }
        var $target = $('#' + target);
        if ($target.is('select')) {
            setMedicineSelectByLabel(target, value);
            $target.focus();
            return;
        }
        $target.val(value).trigger('change').focus();
    });

    $(document).on('click', '.btn-substitute-use', function() {
        var medId = parseInt($(this).data('id') || '0', 10);
        var medName = ($(this).data('name') || '').toString();
        var medType = ($(this).data('type') || '').toString();
        if (!medName) {
            return;
        }

        $('#med_name').val(medName).data('med-id', medId).trigger('change');
        if (!($('#med_type').val() || '').trim()) {
            setMedTypeSelectValue($('#med_type'), medType, medName);
        }
    });

    $(document).on('click', '.rx-jump-link', function() {
        var targetSelector = ($(this).data('target') || '').toString();
        if (targetSelector === '') {
            return;
        }

        var $target = $(targetSelector);
        if (!$target.length) {
            $('.jsError').removeClass('text-success text-muted').addClass('text-danger').text('Jump target not found on this consult page.');
            return;
        }

        var $foldWrap = $target.closest('.rx-foldable');
        if ($foldWrap.length && $foldWrap.hasClass('is-collapsed')) {
            $foldWrap.removeClass('is-collapsed');
        }

        var targetEl = $target.get(0);
        if (targetEl && typeof targetEl.scrollIntoView === 'function') {
            targetEl.scrollIntoView({ behavior: 'smooth', block: 'start', inline: 'nearest' });
        }

        setTimeout(function() {
            var $scrollWrap = $target.closest('.rx-right-panel');
            if ($scrollWrap.length) {
                $scrollWrap.stop().animate({ scrollTop: Math.max(0, ($scrollWrap.scrollTop() || 0) - 18) }, 120);
            } else {
                var stickyHeight = $('.rx-sticky-actions:visible').outerHeight() || 0;
                var jumpTop = ($target.offset() ? $target.offset().top : 0) - stickyHeight - 10;
                $('html, body').stop().animate({ scrollTop: Math.max(0, jumpTop) }, 120);
            }
        }, 180);

        $target.addClass('rx-scan-highlight');
        setTimeout(function() {
            $target.removeClass('rx-scan-highlight');
        }, 1300);
    });

    $(document).on('click', '.btn-substitute-add', function() {
        var medId = parseInt($(this).data('id') || '0', 10);
        var medName = ($(this).data('name') || '').toString().trim();
        var medType = ($(this).data('type') || '').toString().trim();
        if (!medName) {
            return;
        }

        var $btn = $(this);
        if ($btn.prop('disabled')) {
            return;
        }

        $('#med_name').val(medName).data('med-id', medId).trigger('change');
        if (medType) {
            medType = setMedTypeSelectValue($('#med_type'), medType, medName);
        }

        $btn.prop('disabled', true).text('Adding...');
        ensureSession(function(sid) {
            apiPost('<?= base_url('Opd_prescription/medicine_add') ?>', {
                opd_id: $('#opd_id').val(),
                opd_session_id: sid,
                med_id: medId,
                med_name: medName,
                med_type: medType,
                dosage: $('#med_dosage').val(),
                dosage_when: $('#med_when').val(),
                dosage_freq: $('#med_freq').val(),
                dosage_where: $('#med_where').val(),
                no_of_days: $('#med_days').val(),
                qty: $('#med_qty').val(),
                remark: $('#med_remark').val()
            }, function(data) {
                $btn.prop('disabled', false).text('+ Add');
                if (parseInt(data.update || 0, 10) !== 1) {
                    $('.jsError').removeClass('text-success text-muted').addClass('text-danger').text(data.error_text || 'Unable to add substitute medicine.');
                    return;
                }

                $('#opd_session_id').val(data.opd_session_id || sid);
                loadMedicineList();
                $('.jsError').removeClass('text-danger text-muted').addClass('text-success').text('Substitute medicine added.');
            });
        });
    });

    function buildOldMedicinePayload($btn) {
        return {
            med_id: parseInt($btn.data('med-id') || '0', 10),
            med_name: ($btn.data('med-name') || '').toString().trim(),
            med_type: ($btn.data('med-type') || '').toString().trim(),
            dosage: ($btn.data('dosage') || '').toString().trim(),
            dosage_when: ($btn.data('dosage-when') || '').toString().trim(),
            dosage_freq: ($btn.data('dosage-freq') || '').toString().trim(),
            no_of_days: ($btn.data('no-of-days') || '').toString().trim(),
            qty: ($btn.data('qty') || '').toString().trim(),
            remark: ($btn.data('remark') || '').toString().trim()
        };
    }

    function addOldMedicineToCurrentRx(payload, done) {
        if (!payload || !payload.med_name) {
            if (typeof done === 'function') {
                done(false);
            }
            return;
        }

        ensureSession(function(sid) {
            apiPost('<?= base_url('Opd_prescription/medicine_add') ?>', {
                opd_id: $('#opd_id').val(),
                opd_session_id: sid,
                med_id: parseInt(payload.med_id || 0, 10),
                med_name: payload.med_name,
                med_type: payload.med_type,
                dosage: payload.dosage,
                dosage_when: payload.dosage_when,
                dosage_freq: payload.dosage_freq,
                no_of_days: payload.no_of_days,
                qty: payload.qty,
                remark: payload.remark
            }, function(data) {
                var ok = parseInt(data.update || 0, 10) === 1;
                if (ok) {
                    $('#opd_session_id').val(data.opd_session_id || sid);
                }
                if (typeof done === 'function') {
                    done(ok);
                }
            });
        });
    }

    $(document).on('click', '.btn-old-rx-add-one', function() {
        var $btn = $(this);
        if ($btn.prop('disabled')) {
            return;
        }

        var payload = buildOldMedicinePayload($btn);
        if (!payload.med_name) {
            $('.jsError').removeClass('text-success text-muted').addClass('text-danger').text('Old medicine name is missing.');
            return;
        }

        $btn.prop('disabled', true).text('Adding...');
        addOldMedicineToCurrentRx(payload, function(ok) {
            $btn.prop('disabled', false).text('Add');
            if (ok) {
                loadMedicineList();
                $('.jsError').removeClass('text-danger text-muted').addClass('text-success').text('Medicine added from old prescription.');
            }
        });
    });

    $(document).on('click', '.btn-old-rx-add-all', function() {
        var $btn = $(this);
        if ($btn.prop('disabled')) {
            return;
        }

        var $card = $btn.closest('.old-rx-card');
        var $allButtons = $card.find('.btn-old-rx-add-one');
        if (!$allButtons.length) {
            $('.jsError').removeClass('text-success text-muted').addClass('text-danger').text('No medicine row found in selected old prescription.');
            return;
        }

        var queue = [];
        $allButtons.each(function() {
            var payload = buildOldMedicinePayload($(this));
            if (payload.med_name) {
                queue.push(payload);
            }
        });

        if (!queue.length) {
            $('.jsError').removeClass('text-success text-muted').addClass('text-danger').text('No valid medicine found to add.');
            return;
        }

        $btn.prop('disabled', true).text('+...');
        var addedCount = 0;

        var processNext = function(index) {
            if (index >= queue.length) {
                $btn.prop('disabled', false).text('+ All');
                loadMedicineList();
                $('.jsError').removeClass('text-danger text-muted').addClass('text-success').text(addedCount + ' medicine(s) added from old prescription.');
                return;
            }

            addOldMedicineToCurrentRx(queue[index], function(ok) {
                if (ok) {
                    addedCount++;
                }
                processNext(index + 1);
            });
        };

        processNext(0);
    });

    function loadOldPrescribedPanel() {
        var patientId = parseInt($('#patient_id').val() || '0', 10);
        var opdId = parseInt($('#opd_id').val() || '0', 10);
        if (patientId <= 0 || opdId <= 0) {
            $('#old_prescribed').html('<div class="text-muted">Old prescription not available.</div>');
            return;
        }

        $('#old_prescribed').html('<div class="text-muted">Loading old prescriptions...</div>');
        $.get('<?= base_url('Opd_prescription/show_old_Prescribed') ?>/' + patientId + '/' + opdId, function(html) {
            $('#old_prescribed').html(html || '<div class="text-muted">No old prescriptions found.</div>');
        }).fail(function() {
            $('#old_prescribed').html('<div class="text-danger">Unable to load old prescriptions.</div>');
        });
    }

    $('#btn_reload_old_prescribed').on('click', function() {
        loadOldPrescribedPanel();
    });

    $(document).on('click', '.btn-save-autotype-keyword', function() {
        var section = ($(this).data('section') || '').toString();
        var targetId = ($(this).data('target') || '').toString();
        if (!section || !targetId) {
            return;
        }

        var keyword = getLastKeywordFromField(targetId);
        if (!isLikelyUsableKeyword(keyword)) {
            $('.jsError').removeClass('text-success text-muted').addClass('text-danger').text('Type a meaningful keyword in this field, then click Save keyword.');
            return;
        }

        saveAutotypeKeyword(section, keyword, function(data) {
            if (Number(data.update || 0) === 1) {
                var savedKeyword = ((data && data.keyword) ? data.keyword : keyword).toString();
                $('.jsError').removeClass('text-danger text-muted').addClass('text-success').text((data.error_text || 'Keyword saved') + ': ' + savedKeyword);
                loadAutotypeKeywordManagerRows();
            } else {
                $('.jsError').removeClass('text-success text-muted').addClass('text-danger').text(data.error_text || 'Unable to save keyword.');
            }
        });
    });

    $('#btn_manage_autotype_keywords').on('click', function() {
        var firstSection = ($('#autotype_keyword_filter_section').val() || 'complaints').toString();
        if (!firstSection) {
            firstSection = 'complaints';
        }
        $('#autotype_keyword_add_section').val(firstSection);
        loadAutotypeKeywordManagerRows();
        if (window.bootstrap && window.bootstrap.Modal) {
            window.bootstrap.Modal.getOrCreateInstance(document.getElementById('autotypeKeywordModal')).show();
        } else {
            $('#autotypeKeywordModal').show();
        }
    });

    $('#btn_autotype_keyword_add').on('click', function() {
        submitModalAutotypeKeyword();
    });

    $('#autotype_keyword_add_text').on('keydown', function(e) {
        if ((e.key || '').toLowerCase() === 'enter') {
            e.preventDefault();
            submitModalAutotypeKeyword();
        }
    });

    $('#btn_autotype_keyword_filter_reload').on('click', function() {
        loadAutotypeKeywordManagerRows();
    });

    $('#autotype_keyword_filter_section, #autotype_keyword_filter_scope').on('change', function() {
        loadAutotypeKeywordManagerRows();
    });

    $('#autotype_keyword_filter_search').on('keydown', function(e) {
        if ((e.key || '').toLowerCase() === 'enter') {
            e.preventDefault();
            loadAutotypeKeywordManagerRows();
        }
    });

    $(document).on('click', '.btn-autotype-keyword-edit', function() {
        var id = Number($(this).data('id') || 0);
        var oldKeyword = ($(this).data('keyword') || '').toString();
        if (id <= 0) {
            return;
        }

        var next = window.prompt('Edit keyword', oldKeyword);
        if (next === null) {
            return;
        }
        next = next.toString().trim();
        if (next.length < 2) {
            $('.jsError').removeClass('text-success text-muted').addClass('text-danger').text('Keyword must be at least 2 characters.');
            return;
        }

        autotypeKeywordApiUpdate(id, next, function(data) {
            if (Number(data.update || 0) === 1) {
                clearAutotypeSuggestionCaches();
                $('.jsError').removeClass('text-danger text-muted').addClass('text-success').text(data.error_text || 'Keyword updated.');
                loadAutotypeKeywordManagerRows();
            } else {
                $('.jsError').removeClass('text-success text-muted').addClass('text-danger').text(data.error_text || 'Unable to update keyword.');
            }
        });
    });

    $(document).on('click', '.btn-autotype-keyword-delete', function() {
        var id = Number($(this).data('id') || 0);
        var keyword = ($(this).data('keyword') || '').toString();
        if (id <= 0) {
            return;
        }

        if (!window.confirm('Delete keyword: ' + keyword + ' ?')) {
            return;
        }

        autotypeKeywordApiRemove(id, function(data) {
            if (Number(data.update || 0) === 1) {
                clearAutotypeSuggestionCaches();
                $('.jsError').removeClass('text-danger text-muted').addClass('text-success').text(data.error_text || 'Keyword removed.');
                loadAutotypeKeywordManagerRows();
            } else {
                $('.jsError').removeClass('text-success text-muted').addClass('text-danger').text(data.error_text || 'Unable to remove keyword.');
            }
        });
    });

    initConsultSectionDesigner();
    initJumpBookmarkDrag();

    bindLegacyCommaAutocomplete('#complaints', '<?= base_url('Opd_prescription/complaints_search') ?>', function(row) {
        return (row && row.name) ? row.name : '';
    });
    bindLegacyCommaAutocomplete('#diagnosis', '<?= base_url('Opd_prescription/provisional_diagnosis_search') ?>', function(row) {
        return (row && row.name) ? row.name : '';
    }, {
        onSelect: function(row) {
            $('#diagnosis_snomed_id').val((row && row.snomed_concept_id) ? row.snomed_concept_id : '');
            $('#diagnosis_snomed_term').val((row && row.snomed_term) ? row.snomed_term : '');
            $('#diagnosis_snomed_source').val((row && row.source) ? row.source : '');
        },
        onInput: function(value) {
            var text = (value || '').toString().trim();
            var selectedTerm = ($('#diagnosis_snomed_term').val() || '').toString().trim();
            if (text.indexOf(',') !== -1 || text === '' || (selectedTerm && text !== selectedTerm)) {
                $('#diagnosis_snomed_id').val('');
                $('#diagnosis_snomed_term').val('');
                $('#diagnosis_snomed_source').val('');
            }
        }
    });
    bindLegacyCommaAutocomplete('#provisional_diagnosis', '<?= base_url('Opd_prescription/provisional_diagnosis_search') ?>', function(row) {
        return (row && row.name) ? row.name : '';
    }, {
        onSelect: function(row) {
            $('#provisional_diagnosis_snomed_id').val((row && row.snomed_concept_id) ? row.snomed_concept_id : '');
            $('#provisional_diagnosis_snomed_term').val((row && row.snomed_term) ? row.snomed_term : '');
            $('#provisional_diagnosis_snomed_source').val((row && row.source) ? row.source : '');
        },
        onInput: function(value) {
            var text = (value || '').toString().trim();
            var selectedTerm = ($('#provisional_diagnosis_snomed_term').val() || '').toString().trim();
            if (text.indexOf(',') !== -1 || text === '' || (selectedTerm && text !== selectedTerm)) {
                $('#provisional_diagnosis_snomed_id').val('');
                $('#provisional_diagnosis_snomed_term').val('');
                $('#provisional_diagnosis_snomed_source').val('');
            }
        }
    });
    bindLegacyCommaAutocomplete('#finding_examinations', '<?= base_url('Opd_prescription/finding_exam_search') ?>', function(row) {
        return (row && row.finding_examinations) ? row.finding_examinations : '';
    });

    loadAdviceList();
    loadRecentEntryChips();
    loadInvestigationList();
    loadMedicineList();
    loadOldPrescribedPanel();
    loadRxGroupCatalog();
    updateScanBanner();

    /* ══ OPD Final Diagnosis Master CRUD Modal Handler ══════════════════ */
    var opdDiagMasterRows = [];
    var _opdDiagMasterNameTimer = null;
    var _opdDiagMasterNameXhr = null;
    var _opdDiagMasterNameCache = {};
    var _opdDiagMasterNameDdIdx = -1;

    function closeOpdDiagMasterNameDd() {
        if (_opdDiagMasterNameTimer) { clearTimeout(_opdDiagMasterNameTimer); _opdDiagMasterNameTimer = null; }
        if (_opdDiagMasterNameXhr) { try { _opdDiagMasterNameXhr.abort(); } catch(e){} _opdDiagMasterNameXhr = null; }
        $('#opd_diagnosis_master_name_dropdown').hide().empty();
        _opdDiagMasterNameDdIdx = -1;
    }

    function openOpdDiagMasterNameDd(rows) {
        var $dd = $('#opd_diagnosis_master_name_dropdown');
        if (!rows || !rows.length) { $dd.hide().empty(); return; }

        var html = '';
        rows.forEach(function(item, idx) {
            var name = item.name || item.term || '';
            var snomedId = item.snomed_concept_id || item.concept_id || '';
            var source = item.source || 'snomed';
            var badgeClass = (source === 'disease_master' || source === 'local') ? 'bg-primary' : 'bg-info text-dark';
            var badgeText = snomedId ? ('SNOMED: ' + snomedId) : (source === 'disease_master' ? 'Master' : 'Local');

            html += '<div class="dropdown-item py-1 px-2 opd-diag-master-dd-item" data-idx="' + idx + '" style="cursor:pointer; font-size:13px;">'
                + '<div class="d-flex justify-content-between align-items-center">'
                + '<span>' + $('<div>').text(name).html() + '</span>'
                + '<span class="badge ' + badgeClass + ' ms-2" style="font-size:10px;">' + $('<div>').text(badgeText).html() + '</span>'
                + '</div>'
                + '</div>';
        });

        $dd.html(html).show();
        _opdDiagMasterNameDdIdx = -1;

        $dd.find('.opd-diag-master-dd-item')
            .on('mouseenter', function() {
                _opdDiagMasterNameDdIdx = parseInt($(this).data('idx'), 10);
                $dd.find('.opd-diag-master-dd-item').css({ background: '', color: '' });
                $(this).css({ background: '#0d6efd', color: '#ffffff' });
            })
            .on('mouseleave', function() {
                $(this).css({ background: '', color: '' });
            })
            .on('click', function() {
            var idx = parseInt($(this).data('idx'), 10);
            if (rows[idx]) {
                var sel = rows[idx];
                var selName = sel.name || sel.term || '';
                var selSnomedId = sel.snomed_concept_id || sel.concept_id || '';
                var selSnomedTerm = sel.snomed_term || sel.fsn || selName;

                $('#opd_diagnosis_master_name').val(selName);
                $('#opd_diagnosis_master_snomed_id').val(selSnomedId);
                $('#opd_diagnosis_master_snomed_term').val(selSnomedTerm);
                $('#opd_diagnosis_master_status').text(selSnomedId ? ('SNOMED concept ' + selSnomedId + ' selected.') : 'Diagnosis selected.').css('color', '#0f5132');
            }
            closeOpdDiagMasterNameDd();
        });
    }

    function clearOpdDiagMasterForm() {
        closeOpdDiagMasterNameDd();
        $('#opd_diagnosis_master_code').val('0');
        $('#opd_diagnosis_master_name').val('');
        $('#opd_diagnosis_master_snomed_id').val('');
        $('#opd_diagnosis_master_snomed_term').val('');
        $('#opd_diagnosis_master_active').val('1');
    }

    function renderOpdDiagMasterRows() {
        var $tbody = $('#opd_diagnosis_master_rows');
        if (!opdDiagMasterRows.length) {
            $tbody.html('<tr><td colspan="4" class="text-center text-muted">No records.</td></tr>');
            return;
        }

        var html = '';
        opdDiagMasterRows.forEach(function(row) {
            var code = parseInt(row.Code || '0', 10);
            var active = typeof row.is_active === 'undefined' || parseInt(row.is_active || '0', 10) === 1;
            html += '<tr>'
                + '<td>' + $('<div>').text(row.Name || '').html() + '</td>'
                + '<td>' + $('<div>').text(row.snomed_concept_id || '').html() + '</td>'
                + '<td>' + (active ? 'Active' : 'Inactive') + '</td>'
                + '<td><button type="button" class="btn btn-outline-primary btn-sm py-0 px-1 btn-opd-diag-master-edit" data-code="' + code + '">Edit</button> '
                + (active ? '<button type="button" class="btn btn-outline-danger btn-sm py-0 px-1 btn-opd-diag-master-remove" data-code="' + code + '">Deactivate</button>' : '')
                + '</td></tr>';
        });
        $tbody.html(html);
    }

    function fetchOpdDiagMasterRows() {
        var filterVal = ($('#opd_diagnosis_master_search').val() || '').toString().trim();
        $.get('<?= base_url('Opd_prescription/disease_master_data') ?>', { start: 0, length: 100, filter: filterVal }, function(data) {
            opdDiagMasterRows = (data && data.data) ? data.data : [];
            renderOpdDiagMasterRows();
        }, 'json');
    }

    $(document).on('click', '#btn_opd_manage_diagnosis_master', function() {
        clearOpdDiagMasterForm();
        $('#opd_diagnosis_master_search').val('');
        $('#opd_diagnosis_master_status').text('');
        fetchOpdDiagMasterRows();
        var modalEl = document.getElementById('opdDiagnosisMasterModal');
        if (modalEl) {
            var modalObj = bootstrap.Modal.getInstance(modalEl) || new bootstrap.Modal(modalEl);
            modalObj.show();
        }
    });

    $(document).on('click', '.btn-opd-diag-master-edit', function() {
        var code = parseInt($(this).data('code') || '0', 10);
        var row = opdDiagMasterRows.find(function(item) { return parseInt(item.Code || '0', 10) === code; });
        if (!row) return;
        $('#opd_diagnosis_master_code').val(String(code));
        $('#opd_diagnosis_master_name').val(row.Name || '');
        $('#opd_diagnosis_master_snomed_id').val(row.snomed_concept_id || '');
        $('#opd_diagnosis_master_snomed_term').val(row.snomed_term || '');
        $('#opd_diagnosis_master_active').val(typeof row.is_active === 'undefined' || parseInt(row.is_active || '0', 10) === 1 ? '1' : '0');
    });

    $(document).on('click', '.btn-opd-diag-master-remove', function() {
        var code = parseInt($(this).data('code') || '0', 10);
        if (code <= 0 || !window.confirm('Deactivate this diagnosis?')) return;
        var csrfName = '<?= csrf_token() ?>';
        var csrfHash = '<?= csrf_hash() ?>';
        var payload = {};
        payload[csrfName] = csrfHash;
        $.post('<?= base_url('Opd_prescription/disease_master_remove') ?>/' + code, payload, function(data) {
            $('#opd_diagnosis_master_status').text((data && data.error_text) ? data.error_text : 'Diagnosis deactivated.').css('color', '#0f5132');
            fetchOpdDiagMasterRows();
        }, 'json');
    });

    $('#btn_opd_diagnosis_master_refresh').on('click', fetchOpdDiagMasterRows);
    $('#opd_diagnosis_master_search').on('input', fetchOpdDiagMasterRows);
    $('#btn_opd_diagnosis_master_clear').on('click', clearOpdDiagMasterForm);
    $('#btn_opd_diagnosis_master_save').on('click', function() {
        var name = ($('#opd_diagnosis_master_name').val() || '').toString().trim();
        if (name === '') {
            $('#opd_diagnosis_master_status').text('Name is required.').css('color', '#842029');
            return;
        }
        var csrfName = '<?= csrf_token() ?>';
        var csrfHash = '<?= csrf_hash() ?>';
        var payload = {
            Code: parseInt($('#opd_diagnosis_master_code').val() || '0', 10),
            Name: name,
            snomed_concept_id: ($('#opd_diagnosis_master_snomed_id').val() || '').toString().trim(),
            snomed_term: ($('#opd_diagnosis_master_snomed_term').val() || '').toString().trim(),
            is_active: parseInt($('#opd_diagnosis_master_active').val() || '1', 10)
        };
        payload[csrfName] = csrfHash;
        $.post('<?= base_url('Opd_prescription/disease_master_save') ?>', payload, function(data) {
            if (!data || parseInt(data.update || '0', 10) !== 1) {
                $('#opd_diagnosis_master_status').text((data && data.error_text) ? data.error_text : 'Unable to save diagnosis.').css('color', '#842029');
                return;
            }
            $('#opd_diagnosis_master_status').text(data.error_text || 'Diagnosis saved.').css('color', '#0f5132');
            clearOpdDiagMasterForm();
            fetchOpdDiagMasterRows();
        }, 'json').fail(function() {
            $('#opd_diagnosis_master_status').text('Unable to save diagnosis.').css('color', '#842029');
        });
    });

    $('#opd_diagnosis_master_name').on('input.opdDiagSrch', function() {
        var q = (this.value || '').trim();
        if (_opdDiagMasterNameTimer) clearTimeout(_opdDiagMasterNameTimer);
        if (_opdDiagMasterNameXhr) { try { _opdDiagMasterNameXhr.abort(); } catch(e){} _opdDiagMasterNameXhr = null; }
        if (q.length < 1) { closeOpdDiagMasterNameDd(); return; }
        var cacheKey = q.toUpperCase();
        if (_opdDiagMasterNameCache[cacheKey]) { openOpdDiagMasterNameDd(_opdDiagMasterNameCache[cacheKey]); return; }
        _opdDiagMasterNameTimer = setTimeout(function() {
            _opdDiagMasterNameXhr = $.ajax({
                url: '<?= base_url('Opd_prescription/provisional_diagnosis_search') ?>',
                data: { q: q },
                dataType: 'json',
                success: function(data) {
                    _opdDiagMasterNameXhr = null;
                    var rows = (data && data.rows) ? data.rows : [];
                    _opdDiagMasterNameCache[cacheKey] = rows;
                    openOpdDiagMasterNameDd(rows);
                },
                error: function() { _opdDiagMasterNameXhr = null; }
            });
        }, 250);
    }).on('keydown.opdDiagSrch', function(e) {
        var $dd = $('#opd_diagnosis_master_name_dropdown');
        var $items = $dd.find('.opd-diag-master-dd-item');
        if (e.key === 'ArrowDown' || e.key === 'ArrowUp') {
            if (!$dd.is(':visible') || !$items.length) return;
            e.preventDefault();
            _opdDiagMasterNameDdIdx = e.key === 'ArrowDown'
                ? Math.min(_opdDiagMasterNameDdIdx + 1, $items.length - 1)
                : Math.max(_opdDiagMasterNameDdIdx - 1, 0);
            $items.css({ background: '', color: '' }).eq(_opdDiagMasterNameDdIdx).css({ background: '#0d6efd', color: '#ffffff' });
        } else if (e.key === 'Enter') {
            if ($dd.is(':visible') && _opdDiagMasterNameDdIdx >= 0 && _opdDiagMasterNameDdIdx < $items.length) {
                e.preventDefault();
                $items.eq(_opdDiagMasterNameDdIdx).trigger('click');
            }
        } else if (e.key === 'Escape') {
            closeOpdDiagMasterNameDd();
        }
    }).on('blur.opdDiagSrch', function() {
        setTimeout(function() { closeOpdDiagMasterNameDd(); }, 200);
    });
})();
</script>

<!-- Final Diagnosis Master Modal for OPD Consult -->
<div class="modal fade" id="opdDiagnosisMasterModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header py-2">
                <h5 class="modal-title fs-6 fw-bold">Final Diagnosis Master</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="row g-2 mb-2">
                    <div class="col-md-9">
                        <input type="text" class="form-control form-control-sm" id="opd_diagnosis_master_search" placeholder="Search diagnosis or SNOMED term">
                    </div>
                    <div class="col-md-3 d-grid">
                        <button type="button" class="btn btn-outline-secondary btn-sm" id="btn_opd_diagnosis_master_refresh">Refresh List</button>
                    </div>
                </div>
                <div class="table-responsive" style="max-height:240px;overflow-y:auto;">
                    <table class="table table-sm table-bordered align-middle mb-0">
                        <thead class="table-light"><tr><th>Name</th><th>SNOMED ID</th><th>Status</th><th style="width:140px;">Action</th></tr></thead>
                        <tbody id="opd_diagnosis_master_rows"><tr><td colspan="4" class="text-center text-muted">No records.</td></tr></tbody>
                    </table>
                </div>
                <hr class="my-2">
                <input type="hidden" id="opd_diagnosis_master_code" value="0">
                <div class="row g-2">
                    <div class="col-md-6 position-relative">
                        <label class="form-label mb-1 small fw-semibold">Name <small class="text-muted">(Type to search SNOMED)</small></label>
                        <input type="text" class="form-control form-control-sm" id="opd_diagnosis_master_name" autocomplete="off" placeholder="Search diagnosis or SNOMED term">
                        <div id="opd_diagnosis_master_name_dropdown" class="dropdown-menu shadow-sm w-100" style="display:none; position:absolute; top:100%; left:0; z-index:1060; max-height:200px; overflow-y:auto;"></div>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label mb-1 small fw-semibold">SNOMED ID</label>
                        <input type="text" class="form-control form-control-sm" id="opd_diagnosis_master_snomed_id">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label mb-1 small fw-semibold">Status</label>
                        <select class="form-select form-select-sm" id="opd_diagnosis_master_active"><option value="1">Active</option><option value="0">Inactive</option></select>
                    </div>
                    <div class="col-12">
                        <label class="form-label mb-1 small fw-semibold">SNOMED Term</label>
                        <input type="text" class="form-control form-control-sm" id="opd_diagnosis_master_snomed_term">
                    </div>
                </div>
                <div class="mt-2 d-flex gap-2">
                    <button type="button" class="btn btn-primary btn-sm" id="btn_opd_diagnosis_master_save">Save</button>
                    <button type="button" class="btn btn-outline-secondary btn-sm" id="btn_opd_diagnosis_master_clear">New</button>
                </div>
                <div id="opd_diagnosis_master_status" class="small text-muted mt-2"></div>
            </div>
        </div>
    </div>
</div>

<?= view('partials/abdm_hip_link_modal') ?>
