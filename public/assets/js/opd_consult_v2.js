/**
 * OPD Consult v2 (AI Co-Pilot Full-Screen Clinical Panel)
 * - Keyboard-first autocomplete (↑ ↓ Enter Esc) across Complaints, Exam, Diagnosis, Medicine, Investigations & Advice
 * - Fixed Medicine Master Search (scope=all) + Quick Chips + Investigation Panels + NABH Pain Scale + Co-Morbidities
 * - Right-Hand AI Co-Pilot Panel combining Voice Transcript + Doctor's Manually Typed Notes with 1-Click Apply
 * - Automatic Session Persistence (`POST /opd-ai/api/autosave/{opdId}`)
 */
(function () {
    'use strict';

    const cfg = window.OPD_CONSULT_V2_CONFIG || {};
    const opdId = cfg.opdId || 0;
    let sessionId = cfg.sessionId || 0;
    const baseUrl = (cfg.baseUrl || '').replace(/\/+$/, '');
    const workletUrl = cfg.workletUrl || (baseUrl + '/assets/js/opd_ai_scribe_audio_worklet.js');
    const patientContext = cfg.patientContext || {};
    let csrfName = cfg.csrfName || '';
    let csrfHash = cfg.csrfHash || '';

    // AI Scribe & Persistence State
    let ws = null;
    let audioCtx = null;
    let mediaStream = null;
    let workletNode = null;
    let fallbackScriptNode = null;
    let isListening = false;
    let aiSessionId = '';
    let activeTrialId = 0;
    let lastModelUsed = '';
    let lastLatencyMs = 0;
    let preConsultBrief = null;
    let finalSynthesis = null;
    let groundedRx = [];
    let autosaveTimer = null;

    // VAD state
    const VAD_THRESHOLD = 0.012;
    const HANGOVER_MS = 950;
    const PRE_ROLL_MAX = 3;
    let isSpeaking = false;
    let lastSpeechTs = 0;
    let preRollQueue = [];

    const $ = (id) => document.getElementById(id);

    function esc(s) {
        return String(s || '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;');
    }

    function updateCsrf(data) {
        if (data && data.csrfName && data.csrfHash) {
            csrfName = data.csrfName;
            csrfHash = data.csrfHash;
        }
    }

    function setSaveStatus(text, cls) {
        const el = $('v2SaveIndicator');
        if (!el) return;
        el.textContent = text;
        el.className = 'ms-2 badge ' + (cls || 'bg-dark border border-secondary');
    }

    function setAiStatus(text) {
        const el = $('v2AiStatus');
        if (el) el.textContent = text;
    }

    function showBanner(msg, isError) {
        const b = $('v2AlertBanner');
        if (!b) return;
        if (!msg) { b.classList.add('d-none'); return; }
        b.className = 'alert py-2 px-3 small ' + (isError ? 'alert-danger' : 'alert-success');
        b.textContent = msg;
        b.classList.remove('d-none');
        if (!isError) setTimeout(() => b.classList.add('d-none'), 4000);
    }

    async function getJson(path) {
        const resp = await fetch(baseUrl + '/' + path.replace(/^\/+/, ''), {
            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            credentials: 'same-origin',
        });
        return resp.json().catch(() => ({}));
    }

    async function postJson(path, body) {
        const headers = { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' };
        if (csrfHash) headers['X-CSRF-TOKEN'] = csrfHash;
        const payload = Object.assign({}, body || {});
        if (csrfName && csrfHash) payload[csrfName] = csrfHash;
        const resp = await fetch(baseUrl + '/' + path.replace(/^\/+/, ''), {
            method: 'POST',
            headers,
            credentials: 'same-origin',
            body: JSON.stringify(payload),
        });
        const data = await resp.json().catch(() => ({}));
        updateCsrf(data);
        if (!resp.ok || data.ok === false) {
            throw new Error(data.error || data.error_text || ('HTTP ' + resp.status));
        }
        return data;
    }

    async function postForm(path, fields) {
        const fd = new URLSearchParams();
        Object.keys(fields || {}).forEach((k) => {
            if (fields[k] !== undefined && fields[k] !== null) {
                fd.append(k, String(fields[k]));
            }
        });
        if (csrfName && csrfHash) fd.append(csrfName, csrfHash);
        const headers = { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8', 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' };
        if (csrfHash) headers['X-CSRF-TOKEN'] = csrfHash;
        const resp = await fetch(baseUrl + '/' + path.replace(/^\/+/, ''), {
            method: 'POST',
            headers,
            credentials: 'same-origin',
            body: fd.toString(),
        });
        const data = await resp.json().catch(() => ({}));
        updateCsrf(data);
        return data;
    }

    // ==================== KEYBOARD NAVIGATION HELPER (↑ ↓ Enter Esc) ====================
    function attachMenuKeyboardNav(inputEl, menuEl, onSelect) {
        let activeIdx = -1;

        function getItems() {
            return Array.from(menuEl.querySelectorAll('.v2-ac-item'));
        }

        function setActive(idx) {
            const items = getItems();
            items.forEach((it, i) => it.classList.toggle('active', i === idx));
            activeIdx = idx;
            if (items[idx]) {
                items[idx].scrollIntoView({ block: 'nearest' });
            }
        }

        inputEl.addEventListener('keydown', (e) => {
            if (menuEl.style.display !== 'block') return;
            const items = getItems();
            if (!items.length) return;

            if (e.key === 'ArrowDown') {
                e.preventDefault();
                setActive((activeIdx + 1) % items.length);
            } else if (e.key === 'ArrowUp') {
                e.preventDefault();
                setActive(activeIdx <= 0 ? items.length - 1 : activeIdx - 1);
            } else if (e.key === 'Enter') {
                const chosen = activeIdx >= 0 ? items[activeIdx] : items[0];
                if (chosen) {
                    e.preventDefault();
                    onSelect(chosen);
                    activeIdx = -1;
                }
            } else if (e.key === 'Escape') {
                menuEl.style.display = 'none';
                activeIdx = -1;
            }
        });

        menuEl.addEventListener('mousedown', (e) => {
            const item = e.target.closest('.v2-ac-item');
            if (!item) return;
            e.preventDefault();
            onSelect(item);
            activeIdx = -1;
        });

        document.addEventListener('click', (e) => {
            if (!inputEl.contains(e.target) && !menuEl.contains(e.target)) {
                menuEl.style.display = 'none';
                activeIdx = -1;
            }
        });

        return {
            reset: () => {
                activeIdx = 0;
                const items = getItems();
                if (items.length) setActive(0);
            },
        };
    }

    // ==================== MANUAL DIRTY TRACKING ====================
    function bindDirtyTracking() {
        document.querySelectorAll('[data-ai-field]').forEach((el) => {
            el.dataset.userEdited = (el.value || '').trim() !== '' ? 'true' : 'false';
            el.addEventListener('input', () => {
                el.dataset.userEdited = 'true';
                const badge = document.querySelector('[data-ai-badge="' + el.dataset.aiField + '"]');
                if (badge) { badge.textContent = ''; badge.className = ''; }
            });
        });
    }

    function setFieldIfNotEdited(fieldKey, value, appendMode) {
        if (value === null || value === undefined) return;
        const val = String(value).trim();
        if (!val) return;
        const el = document.querySelector('[data-ai-field="' + fieldKey + '"]');
        if (!el || el.dataset.userEdited === 'true') return;

        if (appendMode && el.value.trim() !== '') {
            if (!el.value.toLowerCase().includes(val.toLowerCase())) {
                el.value = el.value.trim() + ', ' + val;
            }
        } else {
            el.value = val;
        }
        const badge = document.querySelector('[data-ai-badge="' + fieldKey + '"]');
        if (badge) {
            badge.textContent = '✨ AI';
            badge.className = 'badge bg-info-subtle text-info-emphasis border border-info-subtle ms-1';
        }
    }

    function getSelectedCoMorbidities() {
        const list = [];
        document.querySelectorAll('.v2-comorb-chk:checked').forEach((chk) => {
            if (chk.value) list.push(chk.value);
        });
        return list;
    }

    function getClinicalFlags() {
        const flags = {};
        document.querySelectorAll('.v2-flag-chk').forEach((chk) => {
            if (chk.dataset.flagKey) {
                flags[chk.dataset.flagKey] = chk.checked ? 1 : 0;
            }
        });
        return flags;
    }

    // ==================== STRUCTURED CHIEF COMPLAINTS (ABDM FHIR COMPATIBLE) ====================
    let complaintRows = [];

    function syncComplaintsHiddenField() {
        const parts = complaintRows
            .filter((r) => (r.complaint || '').trim() !== '')
            .map((r) => {
                const meta = [r.frequency, r.severity, r.duration].map((x) => (x || '').trim()).filter(Boolean);
                return r.complaint.trim() + (meta.length ? ' (' + meta.join(', ') + ')' : '');
            });
        if ($('v2_complaints')) {
            $('v2_complaints').value = parts.join(', ');
        }
    }

    function renderComplaintsTable() {
        const tbody = $('v2ComplaintsBody');
        if (!tbody) return;
        if (!complaintRows.length) {
            tbody.innerHTML = '<tr><td colspan="7" class="text-muted text-center small py-1">No complaints added yet. Type below, click quick chips, or speak.</td></tr>';
            syncComplaintsHiddenField();
            return;
        }
        tbody.innerHTML = complaintRows.map((r, idx) =>
            '<tr>' +
            '<td class="text-muted text-center">' + (idx + 1) + '</td>' +
            '<td><input type="text" class="form-control form-control-sm v2-c-field" data-idx="' + idx + '" data-k="complaint" value="' + esc(r.complaint) + '"></td>' +
            '<td><input type="text" class="form-control form-control-sm v2-c-field" data-idx="' + idx + '" data-k="frequency" placeholder="daily..." value="' + esc(r.frequency || '') + '"></td>' +
            '<td><input type="text" class="form-control form-control-sm v2-c-field" data-idx="' + idx + '" data-k="severity" placeholder="mild..." value="' + esc(r.severity || '') + '"></td>' +
            '<td><input type="text" class="form-control form-control-sm v2-c-field" data-idx="' + idx + '" data-k="duration" placeholder="2 days..." value="' + esc(r.duration || '') + '"></td>' +
            '<td><input type="date" class="form-control form-control-sm v2-c-field" data-idx="' + idx + '" data-k="date" value="' + esc(r.date || '') + '"></td>' +
            '<td class="text-center"><button type="button" class="btn btn-outline-danger btn-sm py-0 px-1 v2-c-del" data-idx="' + idx + '">×</button></td>' +
            '</tr>'
        ).join('');

        tbody.querySelectorAll('.v2-c-field').forEach((inp) => {
            inp.addEventListener('input', () => {
                const i = parseInt(inp.dataset.idx, 10);
                if (complaintRows[i]) {
                    complaintRows[i][inp.dataset.k] = inp.value;
                    syncComplaintsHiddenField();
                }
            });
        });
        tbody.querySelectorAll('.v2-c-del').forEach((btn) => {
            btn.addEventListener('click', () => {
                complaintRows.splice(parseInt(btn.dataset.idx, 10), 1);
                renderComplaintsTable();
            });
        });
        syncComplaintsHiddenField();
    }

    function addComplaintRow(rawText, fromAi) {
        const txt = String(rawText || '').trim();
        if (!txt) return;
        // Parse optional "Fever x 3 days" or "Fever (3 days)"
        let name = txt;
        let dur = '';
        const xMatch = txt.match(/^(.+?)\s+(?:x|for|since)\s+(.+)$/i);
        if (xMatch) {
            name = xMatch[1].trim();
            dur = xMatch[2].trim();
        }
        const exists = complaintRows.some((r) => r.complaint.trim().toLowerCase() === name.toLowerCase());
        if (exists) return;
        complaintRows.push({ complaint: name, frequency: '', severity: '', duration: dur, date: '', from_ai: !!fromAi });
        renderComplaintsTable();
        if (fromAi) {
            const badge = document.querySelector('[data-ai-badge="chief_complaints"]');
            if (badge) {
                badge.textContent = '✨ AI';
                badge.className = 'badge bg-info-subtle text-info-emphasis border border-info-subtle ms-1';
            }
        }
    }

    function hydrateInitialComplaints() {
        complaintRows = [];
        const rawJson = cfg.savedComplaintsJson || '';
        if (rawJson) {
            try {
                const parsed = JSON.parse(rawJson);
                if (Array.isArray(parsed)) {
                    parsed.forEach((item) => {
                        if (typeof item === 'string' && item.trim()) {
                            complaintRows.push({ complaint: item.trim(), frequency: '', severity: '', duration: '', date: '' });
                        } else if (item && (item.complaint || item.name || item.term)) {
                            complaintRows.push({
                                complaint: String(item.complaint || item.name || item.term).trim(),
                                frequency: String(item.frequency || '').trim(),
                                severity: String(item.severity || '').trim(),
                                duration: String(item.duration || '').trim(),
                                date: String(item.date || '').trim(),
                            });
                        }
                    });
                }
            } catch (e) {}
        }
        if (!complaintRows.length && $('v2_complaints') && $('v2_complaints').value.trim()) {
            $('v2_complaints').value.split(/[,;\n]+/).forEach((c) => {
                if (c.trim()) complaintRows.push({ complaint: c.trim(), frequency: '', severity: '', duration: '', date: '' });
            });
        }
        renderComplaintsTable();
    }

    function setupComplaintSearch() {
        const input = $('v2ComplaintSearch');
        const menu = $('v2ComplaintMenu');
        if (!input || !menu) return;

        const nav = attachMenuKeyboardNav(input, menu, (item) => {
            addComplaintRow(item.dataset.val || '', false);
            input.value = '';
            menu.style.display = 'none';
            input.focus();
        });

        input.addEventListener('keydown', (e) => {
            if (e.key === 'Enter' && menu.style.display !== 'block' && input.value.trim() !== '') {
                e.preventDefault();
                addComplaintRow(input.value.trim(), false);
                input.value = '';
            }
        });

        let timer = null;
        input.addEventListener('input', () => {
            const q = input.value.trim();
            if (q.length < 2) { menu.style.display = 'none'; return; }
            if (timer) clearTimeout(timer);
            timer = setTimeout(async () => {
                try {
                    const data = await getJson('Opd_prescription/complaints_search?q=' + encodeURIComponent(q));
                    const rows = Array.isArray(data.rows) ? data.rows : [];
                    if (!rows.length) { menu.style.display = 'none'; return; }
                    menu.innerHTML = rows.slice(0, 12).map((r) => {
                        const lbl = r.label || r.name || r.title || r.complaint || String(r);
                        return '<div class="v2-ac-item" data-val="' + esc(lbl) + '">' + esc(lbl) + '</div>';
                    }).join('');
                    menu.style.display = 'block';
                    nav.reset();
                } catch (e) { menu.style.display = 'none'; }
            }, 180);
        });

        if ($('v2BtnAddComplaint')) {
            $('v2BtnAddComplaint').addEventListener('click', () => {
                if (input.value.trim()) {
                    addComplaintRow(input.value.trim(), false);
                    input.value = '';
                    menu.style.display = 'none';
                    input.focus();
                }
            });
        }
    }

    function collectFormState() {
        syncComplaintsHiddenField();
        const out = {};
        document.querySelectorAll('[data-ai-field]').forEach((el) => {
            out[el.dataset.aiField] = (el.value || '').trim();
        });
        out.pain_scale = ($('v2_pain_value') && $('v2_pain_value').value) || '';
        out.co_morbidities = getSelectedCoMorbidities();
        out.clinical_flags = getClinicalFlags();
        return out;
    }

    // ==================== AUTO-SAVE SESSION PERSISTENCE ====================
    function scheduleAutosave(statusLabel) {
        if (autosaveTimer) clearTimeout(autosaveTimer);
        autosaveTimer = setTimeout(() => persistAiSession(statusLabel || 'in_progress'), 1800);
    }

    async function persistAiSession(statusLabel) {
        try {
            const res = await postJson('opd-ai/api/autosave/' + opdId, {
                trial_id: activeTrialId,
                session_id: aiSessionId,
                mode: 'consult_v2',
                status: statusLabel || 'in_progress',
                source_screen: 'consult_v2',
                language_hint: ($('v2Language') && $('v2Language').value) || 'hi-en',
                pre_consult_brief: preConsultBrief,
                transcript_text: ($('v2Transcript') && $('v2Transcript').value) || '',
                ai_live_notes: collectFormState(),
                ai_final_synthesis: finalSynthesis || {},
                grounded_rx: groundedRx || [],
                model_used: lastModelUsed,
                latency_ms: lastLatencyMs,
            });
            if (res.trial_id) {
                activeTrialId = res.trial_id;
                setSaveStatus('AI Session #' + activeTrialId + ' Saved', 'bg-success');
            }
        } catch (e) {}
    }

    function restoreSavedAiSession() {
        const s = cfg.savedAiSession;
        if (!s || !s.trial_id) return;
        activeTrialId = s.trial_id;
        aiSessionId = s.session_id || '';
        lastModelUsed = s.model_used || '';
        lastLatencyMs = s.latency_ms || 0;

        if (s.pre_consult_brief) renderBrief(s.pre_consult_brief);
        if (s.transcript_text && $('v2Transcript')) $('v2Transcript').value = s.transcript_text;
        if (s.ai_final_synthesis && Object.keys(s.ai_final_synthesis).length) {
            renderSynthesisAndCoPilot(s.ai_final_synthesis, s.grounded_rx || []);
        }
        if ($('v2SessionBadge')) {
            $('v2SessionBadge').textContent = 'Restored #' + activeTrialId;
            $('v2SessionBadge').classList.remove('d-none');
        }
        setSaveStatus('Session #' + activeTrialId + ' Restored', 'bg-info text-dark');
    }

    // ==================== TEXTAREA AUTOCOMPLETE (Keyboard-First) ====================
    function setupTextareaAutocomplete(el) {
        const endpoint = el.dataset.acEndpoint;
        const menu = document.querySelector('[data-ac-menu="' + el.id + '"]');
        if (!endpoint || !menu) return;

        const nav = attachMenuKeyboardNav(el, menu, (item) => {
            const picked = item.dataset.val || '';
            const parts = (el.value || '').split(',');
            parts[parts.length - 1] = ' ' + picked;
            el.value = parts.map((p) => p.trim()).filter(Boolean).join(', ') + ', ';
            el.dataset.userEdited = 'true';
            menu.style.display = 'none';
            el.focus();
        });

        let timer = null;
        el.addEventListener('input', () => {
            const full = el.value || '';
            const parts = full.split(',');
            const q = (parts[parts.length - 1] || '').trim();
            if (q.length < 2) { menu.style.display = 'none'; return; }
            if (timer) clearTimeout(timer);
            timer = setTimeout(async () => {
                try {
                    const data = await getJson(endpoint + '?q=' + encodeURIComponent(q));
                    const rows = Array.isArray(data.rows) ? data.rows : [];
                    if (!rows.length) { menu.style.display = 'none'; return; }
                    menu.innerHTML = rows.slice(0, 12).map((r) => {
                        const label = r.label || r.name || r.title || r.complaint || r.diagnosis || String(r);
                        return '<div class="v2-ac-item" data-val="' + esc(label) + '">' + esc(label) + '</div>';
                    }).join('');
                    menu.style.display = 'block';
                    nav.reset();
                } catch (e) { menu.style.display = 'none'; }
            }, 180);
        });
    }

    // ==================== PREDEFINED DOSE / FREQUENCY / WHEN / ROUTE / DURATION MASTERS ====================
    let doseMasterCache = { dose: [], when: [], freq: [], where: [] };

    const DOSE_PRESETS = [
        '1 Tab', '1/2 Tab', '2 Tab', '1 Cap', '2 Cap',
        '5 ml (1 tsp)', '10 ml (2 tsp)', '2.5 ml (1/2 tsp)', '15 ml (1 tbsp)',
        '2 Drops', '5 Drops', '10 Drops', '1 Puff', '2 Puffs',
        '1 Sachet', '1 Amp', '1 Vial', 'Apply Locally',
        '250 mg', '500 mg', '650 mg'
    ];

    const FREQ_PRESETS = [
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

    const DURATION_PRESETS = [
        '1 Day', '2 Days', '3 Days', '4 Days', '5 Days', '6 Days', '7 Days',
        '1 Week', '10 Days', '14 Days', '15 Days', '21 Days',
        '1 Month', '2 Months', '3 Months'
    ];

    function setSelectSmart(selectEl, rawValue) {
        if (!selectEl || !rawValue) return;
        const needle = String(rawValue).trim();
        if (!needle) return;
        const needleLow = needle.toLowerCase();
        const opts = Array.from(selectEl.options);
        // Match by data-master-id, exact value, exact text, or prefix/substring (e.g. "BF" -> "BF - Before Food")
        let match = opts.find((o) => (o.dataset && o.dataset.masterId && o.dataset.masterId === needle) || o.value.toLowerCase() === needleLow || o.textContent.toLowerCase() === needleLow);
        if (!match) {
            match = opts.find((o) => o.textContent.toLowerCase().startsWith(needleLow + ' ') || o.textContent.toLowerCase().startsWith(needleLow + '-') || o.textContent.toLowerCase().includes(needleLow));
        }
        if (match) {
            selectEl.value = match.value;
        } else {
            const opt = document.createElement('option');
            opt.value = needle;
            opt.textContent = needle;
            selectEl.appendChild(opt);
            selectEl.value = needle;
        }
    }

    const WHEN_DESC_MAP = {
        'BF': 'Before Food',
        'AF': 'After Food',
        'BB': 'Before Breakfast',
        'AB': 'After Breakfast',
        'BL': 'Before Lunch',
        'AL': 'After Lunch',
        'BD': 'Before Dinner',
        'AD': 'After Dinner',
        'WF': 'With Food',
        'WT': 'With Tea',
        'ES': 'Empty Stomach',
        'EMPTY STOMACH': 'Morning Empty Stomach',
        'HS': 'At Bedtime',
        'BBATH': 'Before Bath',
        'SOS': 'As Needed'
    };

    function formatWhenDisplay(rawLabel) {
        const s = String(rawLabel || '').trim();
        if (!s) return '';
        if (s.includes(' - ') || s.includes('(')) return s;
        const desc = WHEN_DESC_MAP[s.toUpperCase()];
        return desc ? (s + ' - ' + desc) : s;
    }

    function matchFormTypeOption(selectEl, rawType) {
        if (!selectEl || !rawType) return;
        const up = String(rawType).toUpperCase().trim();
        if (!up) return;
        const aliases = {
            'TABLET': 'TAB', 'TABLETS': 'TAB', 'TABS': 'TAB',
            'CAPSULE': 'CAP', 'CAPSULES': 'CAP', 'CAPS': 'CAP',
            'SYRUP': 'SYR', 'SUSPENSION': 'SUSP', 'SOLUTION': 'SOLN',
            'INJECTION': 'INJ', 'OINTMENT': 'OINT', 'EYE DROPS': 'EYE DROP',
            'EAR DROPS': 'EAR DROP', 'NASAL DROPS': 'NASAL DROP', 'MOUTHWASH': 'GARGLE'
        };
        const canonical = aliases[up] || up;
        const opts = Array.from(selectEl.options);
        const match = opts.find((o) => o.value.toUpperCase() === canonical)
            || opts.find((o) => o.value && (canonical.includes(o.value.toUpperCase()) || o.textContent.toUpperCase().includes(canonical)));
        if (match) selectEl.value = match.value;
    }

    async function loadPredefinedDoseMasters() {
        try {
            const data = await getJson('Opd_prescription/rx_group_dose_masters');
            doseMasterCache = {
                dose: Array.isArray(data.dose) ? data.dose : [],
                when: Array.isArray(data.when) ? data.when : [],
                freq: Array.isArray(data.freq) ? data.freq : [],
                where: Array.isArray(data.where) ? data.where : [],
            };
            const fillSelect = (id, placeholder, rows, formatter) => {
                const sel = $(id);
                if (!sel || !rows.length) return;
                const prev = sel.value;
                sel.innerHTML = '<option value="">' + esc(placeholder) + '</option>' + rows.map((r) => {
                    const rawLbl = String(r.label || r.name || '').trim();
                    const dispLbl = formatter ? formatter(rawLbl) : rawLbl;
                    return '<option value="' + esc(rawLbl) + '" data-master-id="' + esc(r.id || '') + '">' + esc(dispLbl) + '</option>';
                }).join('');
                if (prev) setSelectSmart(sel, prev);
            };
            fillSelect('v2MedWhen', 'When', doseMasterCache.when, formatWhenDisplay);
            fillSelect('v2MedRoute', 'Select Route', doseMasterCache.where, null);
        } catch (e) {}
    }

    function setupStandardRxDropdowns() {
        // 1. Dose / Strength Smart Dropdown (↑ ↓ Enter Tab Esc)
        const doseInput = $('v2MedDose');
        const doseMenu = $('v2MedDoseMenu');
        if (doseInput && doseMenu) {
            const nav = attachMenuKeyboardNav(doseInput, doseMenu, (item) => {
                doseInput.value = item.dataset.val || '';
                doseMenu.style.display = 'none';
                if ($('v2MedFreq')) $('v2MedFreq').focus();
            });
            const renderDose = () => {
                const q = doseInput.value.trim().toLowerCase();
                const seen = new Set();
                const items = [];
                const push = (v) => {
                    const s = String(v || '').trim();
                    if (!s || seen.has(s.toLowerCase())) return;
                    if (!q || s.toLowerCase().includes(q)) { seen.add(s.toLowerCase()); items.push(s); }
                };
                if (/^\d+(\.\d+)?$/.test(q)) {
                    push(q + ' Tab'); push(q + ' Cap'); push(q + ' ml'); push(q + ' mg'); push(q + ' Drops');
                }
                DOSE_PRESETS.forEach(push);
                doseMasterCache.dose.forEach((d) => push(d.label || d.name));
                if (!items.length) { doseMenu.style.display = 'none'; return; }
                doseMenu.innerHTML = items.slice(0, 12).map((s) =>
                    '<div class="v2-ac-item" data-val="' + esc(s) + '">' + esc(s) + '</div>'
                ).join('');
                doseMenu.style.display = 'block';
                nav.reset();
            };
            doseInput.addEventListener('focus', renderDose);
            doseInput.addEventListener('input', renderDose);
        }

        // 2. Frequency Smart Dropdown (Bold Code + Blue Description, exact legacy look!)
        const freqInput = $('v2MedFreq');
        const freqMenu = $('v2MedFreqMenu');
        if (freqInput && freqMenu) {
            const nav = attachMenuKeyboardNav(freqInput, freqMenu, (item) => {
                freqInput.value = item.dataset.code || '';
                freqMenu.style.display = 'none';
                if ($('v2MedWhen')) $('v2MedWhen').focus();
            });
            const renderFreq = () => {
                const q = freqInput.value.trim().toLowerCase();
                const list = FREQ_PRESETS.filter((f) => !q || f.code.toLowerCase().includes(q) || f.desc.toLowerCase().includes(q));
                doseMasterCache.freq.forEach((mf) => {
                    const lbl = String(mf.label || mf.name || '').trim();
                    if (lbl && !list.some((x) => x.code.toLowerCase() === lbl.toLowerCase()) && (!q || lbl.toLowerCase().includes(q))) {
                        list.push({ code: lbl, desc: '' });
                    }
                });
                if (!list.length) { freqMenu.style.display = 'none'; return; }
                freqMenu.innerHTML = list.slice(0, 12).map((f) =>
                    '<div class="v2-ac-item d-flex justify-content-between align-items-center gap-2" data-code="' + esc(f.code) + '">' +
                    '<strong>' + esc(f.code) + '</strong>' +
                    (f.desc ? '<span class="text-primary small">(' + esc(f.desc) + ')</span>' : '') +
                    '</div>'
                ).join('');
                freqMenu.style.display = 'block';
                nav.reset();
            };
            freqInput.addEventListener('focus', renderFreq);
            freqInput.addEventListener('input', renderFreq);
        }

        // 3. Duration Smart Dropdown (1 -> 1 Day, 1 Week, 1 Month, 10 Days, 14 Days...)
        const daysInput = $('v2MedDays');
        const daysMenu = $('v2MedDaysMenu');
        if (daysInput && daysMenu) {
            const nav = attachMenuKeyboardNav(daysInput, daysMenu, (item) => {
                daysInput.value = item.dataset.val || '';
                daysMenu.style.display = 'none';
                if ($('v2MedRemark')) $('v2MedRemark').focus();
            });
            const renderDays = () => {
                const q = daysInput.value.trim().toLowerCase();
                const list = DURATION_PRESETS.filter((d) => !q || d.toLowerCase().includes(q));
                if (!list.length) { daysMenu.style.display = 'none'; return; }
                daysMenu.innerHTML = list.slice(0, 12).map((d) =>
                    '<div class="v2-ac-item" data-val="' + esc(d) + '">' + esc(d) + '</div>'
                ).join('');
                daysMenu.style.display = 'block';
                nav.reset();
            };
            daysInput.addEventListener('focus', renderDays);
            daysInput.addEventListener('input', renderDays);
        }

        // Smooth Enter-key navigation across select boxes: Form/Type -> Dose -> Freq -> When -> Route -> Duration -> Remark -> +ADD Rx
        const enterJump = (fromId, toId) => {
            const el = $(fromId);
            if (!el) return;
            el.addEventListener('keydown', (e) => {
                if (e.key === 'Enter') {
                    e.preventDefault();
                    const nxt = $(toId);
                    if (nxt) nxt.focus();
                }
            });
        };
        enterJump('v2MedType', 'v2MedDose');
        enterJump('v2MedWhen', 'v2MedRoute');
        enterJump('v2MedRoute', 'v2MedDays');

        // Pressing Enter on Remark directly adds the medicine!
        if ($('v2MedRemark')) {
            $('v2MedRemark').addEventListener('keydown', (e) => {
                if (e.key === 'Enter') {
                    e.preventDefault();
                    $('v2BtnAddMed').click();
                }
            });
        }
    }

    // ==================== MEDICINE SEARCH (FIXED scope=all + Keyboard Nav) ====================
    function setupMedicineSearch() {
        const input = $('v2MedSearch');
        const menu = $('v2MedMenu');
        if (!input || !menu) return;

        const nav = attachMenuKeyboardNav(input, menu, (item) => {
            if (!menu._rows) return;
            const r = menu._rows[parseInt(item.dataset.idx, 10)];
            if (!r) return;
            input.value = r.med_name || '';
            $('v2MedId').value = r.id || '0';
            // Reset all fields first so previous medicine values NEVER leak, then load this medicine's own saved defaults
            if ($('v2MedType')) $('v2MedType').value = '';
            if (r.med_type && $('v2MedType')) {
                matchFormTypeOption($('v2MedType'), r.med_type);
            }
            if ($('v2MedDose')) $('v2MedDose').value = r.dosage ? String(r.dosage).trim() : '';
            if ($('v2MedFreq')) $('v2MedFreq').value = r.dosage_freq ? String(r.dosage_freq).trim() : '';
            if ($('v2MedWhen')) {
                $('v2MedWhen').value = '';
                if (r.dosage_when) setSelectSmart($('v2MedWhen'), r.dosage_when);
            }
            if ($('v2MedRoute')) {
                $('v2MedRoute').value = '';
                if (r.dosage_where) setSelectSmart($('v2MedRoute'), r.dosage_where);
            }
            if ($('v2MedDays')) $('v2MedDays').value = r.no_of_days ? String(r.no_of_days).trim() : '';
            if ($('v2MedRemark')) $('v2MedRemark').value = r.remark ? String(r.remark).trim() : '';
            menu.style.display = 'none';
            // Focus Form/Type first so doctor can verify/change or press Enter straight to Dose
            if ($('v2MedType')) {
                $('v2MedType').focus();
            } else if ($('v2MedDose')) {
                $('v2MedDose').focus();
            }
        });

        let timer = null;
        input.addEventListener('input', () => {
            $('v2MedId').value = '0';
            const q = input.value.trim();
            if (q.length < 2) { menu.style.display = 'none'; return; }
            if (timer) clearTimeout(timer);
            timer = setTimeout(async () => {
                try {
                    const data = await getJson('Opd_prescription/medicine_search?scope=all&limit=15&q=' + encodeURIComponent(q));
                    const rows = Array.isArray(data.rows) ? data.rows : [];
                    if (!rows.length) { menu.style.display = 'none'; return; }
                    menu.innerHTML = rows.map((r, i) =>
                        '<div class="v2-ac-item" data-idx="' + i + '">' +
                        '<div class="fw-semibold">' + esc(r.med_name || '') + (r.med_type ? ' <span class="badge bg-light text-dark border">' + esc(r.med_type) + '</span>' : '') + '</div>' +
                        (r.med_salt ? '<div class="text-muted small">' + esc(r.med_salt) + '</div>' : '') +
                        '</div>'
                    ).join('');
                    menu._rows = rows;
                    menu.style.display = 'block';
                    nav.reset();
                } catch (e) { menu.style.display = 'none'; }
            }, 180);
        });
    }

    function resetMedForm() {
        if ($('v2MedEditId')) $('v2MedEditId').value = '0';
        if ($('v2MedSearch')) $('v2MedSearch').value = '';
        if ($('v2MedId')) $('v2MedId').value = '0';
        if ($('v2MedType')) $('v2MedType').value = '';
        if ($('v2MedDose')) $('v2MedDose').value = '';
        if ($('v2MedFreq')) $('v2MedFreq').value = '';
        if ($('v2MedWhen')) $('v2MedWhen').value = '';
        if ($('v2MedRoute')) $('v2MedRoute').value = '';
        if ($('v2MedDays')) $('v2MedDays').value = '';
        if ($('v2MedRemark')) $('v2MedRemark').value = '';
        if ($('v2BtnAddMed')) {
            $('v2BtnAddMed').textContent = '+ ADD Rx';
            $('v2BtnAddMed').classList.remove('btn-success');
            $('v2BtnAddMed').classList.add('btn-primary');
        }
        if ($('v2BtnCancelEditMed')) $('v2BtnCancelEditMed').classList.add('d-none');
        document.querySelectorAll('#v2LiveRxBody tr.table-warning').forEach((tr) => tr.classList.remove('table-warning'));
    }

    function startEditMedicineRow(m, trEl) {
        if (!m || !m.id) return;
        if ($('v2MedEditId')) $('v2MedEditId').value = String(m.id);
        if ($('v2MedId')) $('v2MedId').value = String(m.med_id || 0);
        if ($('v2MedSearch')) $('v2MedSearch').value = m.med_name || '';
        if ($('v2MedType')) setSelectSmart($('v2MedType'), m.med_type || '');
        if ($('v2MedDose')) $('v2MedDose').value = m.dosage || '';
        if ($('v2MedFreq')) $('v2MedFreq').value = m.dosage_freq_str || m.dosage_freq || '';
        if ($('v2MedWhen')) setSelectSmart($('v2MedWhen'), m.dosage_when_str || m.dosage_when || '');
        if ($('v2MedRoute')) setSelectSmart($('v2MedRoute'), m.dosage_where_str || m.dosage_where || '');
        if ($('v2MedDays')) $('v2MedDays').value = m.no_of_days || '';
        if ($('v2MedRemark')) $('v2MedRemark').value = m.remark || '';

        if ($('v2BtnAddMed')) {
            $('v2BtnAddMed').textContent = '💾 Update Rx';
            $('v2BtnAddMed').classList.remove('btn-primary');
            $('v2BtnAddMed').classList.add('btn-success');
        }
        if ($('v2BtnCancelEditMed')) $('v2BtnCancelEditMed').classList.remove('d-none');
        document.querySelectorAll('#v2LiveRxBody tr.table-warning').forEach((tr) => tr.classList.remove('table-warning'));
        if (trEl) trEl.classList.add('table-warning');
        if ($('v2MedSearch')) {
            $('v2MedSearch').scrollIntoView({ behavior: 'smooth', block: 'center' });
            $('v2MedSearch').focus();
        }
    }

    async function loadLiveRxList() {
        const tbody = $('v2LiveRxBody');
        if (!tbody) return;
        if (!sessionId) {
            tbody.innerHTML = '<tr><td colspan="7" class="text-muted text-center small py-3">No medicines prescribed yet.</td></tr>';
            return;
        }
        try {
            const data = await getJson('Opd_prescription/medicine_list/' + sessionId);
            const rows = Array.isArray(data.rows) ? data.rows : [];
            if (!rows.length) {
                tbody.innerHTML = '<tr><td colspan="7" class="text-muted text-center small py-3">No medicines added yet. Type above or apply from AI Co-Pilot on the right.</td></tr>';
                return;
            }
            tbody._rows = rows;
            const editingId = parseInt(($('v2MedEditId') && $('v2MedEditId').value) || '0', 10) || 0;
            tbody.innerHTML = rows.map((m, idx) =>
                '<tr class="' + (editingId === parseInt(m.id, 10) ? 'table-warning' : '') + '">' +
                '<td class="text-muted">' + (idx + 1) + '</td>' +
                '<td><strong>' + esc(m.med_name || '') + '</strong> ' + (m.med_type ? '<span class="badge bg-light text-dark border">' + esc(m.med_type) + '</span>' : '') + '</td>' +
                '<td>' + esc(m.dosage || '—') + '</td>' +
                '<td>' + esc([m.dosage_freq_str || m.dosage_freq, m.dosage_when_str || m.dosage_when].filter(Boolean).join(' • ') || '—') + '</td>' +
                '<td>' + esc(m.no_of_days || '—') + '</td>' +
                '<td class="small text-muted">' + esc(m.remark || '') + '</td>' +
                '<td class="text-end text-nowrap">' +
                    '<button type="button" class="btn btn-outline-primary btn-sm py-0 px-1 me-1 v2-btn-edit-med" data-idx="' + idx + '" title="Edit medicine">✎</button>' +
                    '<button type="button" class="btn btn-outline-danger btn-sm py-0 px-1 v2-btn-del-med" data-id="' + esc(m.id) + '" title="Remove medicine">×</button>' +
                '</td>' +
                '</tr>'
            ).join('');

            tbody.querySelectorAll('.v2-btn-edit-med').forEach((btn) => {
                btn.addEventListener('click', () => {
                    const rowObj = (tbody._rows || [])[parseInt(btn.dataset.idx, 10)];
                    startEditMedicineRow(rowObj, btn.closest('tr'));
                });
            });

            tbody.querySelectorAll('.v2-btn-del-med').forEach((btn) => {
                btn.addEventListener('click', async () => {
                    if (!btn.dataset.id) return;
                    if (String($('v2MedEditId') && $('v2MedEditId').value) === String(btn.dataset.id)) {
                        resetMedForm();
                    }
                    await postForm('Opd_prescription/medicine_remove/' + btn.dataset.id, {});
                    loadLiveRxList();
                });
            });
        } catch (e) {
            tbody.innerHTML = '<tr><td colspan="7" class="text-danger small text-center">Failed to load Rx list.</td></tr>';
        }
    }

    async function addMedicineToLiveRx(medObj) {
        const res = await postForm('Opd_prescription/medicine_add', {
            opd_id: opdId,
            opd_session_id: sessionId,
            med_id: medObj.med_id || 0,
            med_name: medObj.med_name || '',
            med_type: medObj.med_type || 'TAB',
            dosage: medObj.dosage || '1 Tab',
            dosage_freq: medObj.dosage_freq || 'BD',
            dosage_when: medObj.dosage_when || 'After Food (AF)',
            dosage_where: medObj.dosage_where || 'Oral',
            no_of_days: medObj.no_of_days || '5 Days',
            remark: medObj.remark || '',
        });
        if (res.opd_session_id) sessionId = parseInt(res.opd_session_id, 10) || sessionId;
        await loadLiveRxList();
        return res;
    }

    // ==================== INVESTIGATIONS, SHORTCUT PANELS & ADVICE ====================
    async function loadInvestigationShortcuts() {
        const box = $('v2InvShortcutPanels');
        if (!box) return;
        try {
            const data = await getJson('Opd_prescription/investigation_shortcuts');
            const profiles = Array.isArray(data.profiles) ? data.profiles : (Array.isArray(data.rows) ? data.rows : []);
            if (!profiles.length) {
                box.innerHTML = '<span class="text-muted small">No quick panels configured.</span>';
                return;
            }
            box.innerHTML = profiles.slice(0, 14).map((p, idx) =>
                '<span class="v2-qchip v2-inv-panel-chip" data-pidx="' + idx + '">' + esc(p.profile_name || p.name || 'Panel') + '</span>'
            ).join('');
            box._profiles = profiles;
            box.querySelectorAll('.v2-inv-panel-chip').forEach((chip) => {
                chip.addEventListener('click', async () => {
                    const p = box._profiles[parseInt(chip.dataset.pidx, 10)];
                    if (!p || !Array.isArray(p.tests)) return;
                    chip.classList.add('active');
                    for (const t of p.tests) {
                        const nm = t.name || t.investigation_name || t.label || '';
                        if (nm) await addInvestigationByName(nm, t.code || t.id || 0);
                    }
                    showBanner('Added panel: ' + (p.profile_name || 'Investigations'), false);
                });
            });
        } catch (e) {
            box.innerHTML = '';
        }
    }

    async function loadLiveInvestigations() {
        const box = $('v2LiveInvList');
        if (!box) return;
        try {
            const data = await getJson('Opd_prescription/investigation_list/' + opdId + '/' + sessionId);
            const rows = Array.isArray(data.rows) ? data.rows : [];
            if (!rows.length) {
                box.innerHTML = '<span class="text-muted">No investigations added.</span>';
                return;
            }
            box.innerHTML = rows.map((r) => {
                const name = r.investigation_name || r.test_name || r.name || r.label || '';
                return '<span class="v2-qchip">' + esc(name) +
                    ' <button type="button" class="btn-close" style="font-size:0.55rem;" data-inv-del="' + esc(r.id) + '"></button></span>';
            }).join('');
            box.querySelectorAll('[data-inv-del]').forEach((b) => {
                b.addEventListener('click', async () => {
                    await postForm('Opd_prescription/investigation_remove/' + b.dataset.invDel, {});
                    loadLiveInvestigations();
                });
            });
        } catch (e) {}
    }

    async function addInvestigationByName(name, invId) {
        const res = await postForm('Opd_prescription/investigation_add', {
            opd_id: opdId,
            opd_session_id: sessionId,
            investigation_id: invId || 0,
            investigation_name: name,
            name: name,
        });
        if (res.opd_session_id) sessionId = parseInt(res.opd_session_id, 10) || sessionId;
        loadLiveInvestigations();
    }

    function setupInvAndAdviceSearch() {
        const invInput = $('v2InvSearch');
        const invMenu = $('v2InvMenu');
        if (invInput && invMenu) {
            const nav = attachMenuKeyboardNav(invInput, invMenu, async (item) => {
                invMenu.style.display = 'none';
                invInput.value = '';
                await addInvestigationByName(item.dataset.name, item.dataset.id);
                invInput.focus();
            });
            let t = null;
            invInput.addEventListener('input', () => {
                const q = invInput.value.trim();
                if (q.length < 2) { invMenu.style.display = 'none'; return; }
                if (t) clearTimeout(t);
                t = setTimeout(async () => {
                    const data = await getJson('Opd_prescription/investigation_search?q=' + encodeURIComponent(q));
                    const rows = Array.isArray(data.rows) ? data.rows : [];
                    if (!rows.length) { invMenu.style.display = 'none'; return; }
                    invMenu.innerHTML = rows.slice(0, 12).map((r) =>
                        '<div class="v2-ac-item" data-id="' + esc(r.id || 0) + '" data-name="' + esc(r.label || r.name || '') + '">' + esc(r.label || r.name || '') + '</div>'
                    ).join('');
                    invMenu.style.display = 'block';
                    nav.reset();
                }, 180);
            });
        }

        const advInput = $('v2AdviceSearch');
        const advMenu = $('v2AdviceMenu');
        if (advInput && advMenu) {
            const nav = attachMenuKeyboardNav(advInput, advMenu, (item) => {
                advMenu.style.display = 'none';
                advInput.value = '';
                appendAdviceText(item.dataset.label || '');
                advInput.focus();
            });
            let t = null;
            advInput.addEventListener('input', () => {
                const q = advInput.value.trim();
                if (q.length < 2) { advMenu.style.display = 'none'; return; }
                if (t) clearTimeout(t);
                t = setTimeout(async () => {
                    const data = await getJson('Opd_prescription/advice_search?q=' + encodeURIComponent(q));
                    const rows = Array.isArray(data.rows) ? data.rows : [];
                    if (!rows.length) { advMenu.style.display = 'none'; return; }
                    advMenu.innerHTML = rows.slice(0, 12).map((r) =>
                        '<div class="v2-ac-item" data-label="' + esc(r.label || r.advice || '') + '">' + esc(r.label || r.advice || '') + '</div>'
                    ).join('');
                    advMenu.style.display = 'block';
                    nav.reset();
                }, 180);
            });
        }
    }

    function appendAdviceText(line) {
        const ta = $('v2_advice');
        if (!ta || !line) return;
        const cur = ta.value.trim();
        if (cur.toLowerCase().includes(line.toLowerCase())) return;
        ta.value = cur ? (cur + '\n' + line) : line;
    }

    // ==================== SAVE VITALS & SAVE CONSULT ====================
    async function saveVitals() {
        setSaveStatus('Saving Vitals...', 'bg-warning text-dark');
        const res = await postForm('Opd_prescription/vitals_save', {
            opd_id: opdId,
            opd_session_id: sessionId,
            bp: $('v2_bp').value.trim(),
            diastolic: $('v2_diastolic').value.trim(),
            pulse: $('v2_pulse').value.trim(),
            temp: $('v2_temp').value.trim(),
            spo2: $('v2_spo2').value.trim(),
            rr_min: $('v2_rr_min').value.trim(),
            weight: $('v2_weight').value.trim(),
            height: $('v2_height').value.trim(),
            waist: ($('v2_waist') && $('v2_waist').value.trim()) || '',
        });
        if (res.opd_session_id) sessionId = parseInt(res.opd_session_id, 10) || sessionId;
        if (res.update == 1) {
            setSaveStatus('Vitals Saved ✓', 'bg-success');
            showBanner('Vitals saved successfully.', false);
        } else {
            setSaveStatus('Vitals Error', 'bg-danger');
            showBanner(res.error_text || 'Failed to save vitals.', true);
        }
    }

    async function saveFullConsult() {
        const allergyStatus = $('v2_drug_allergy_status').value.trim();
        const allergyDetails = $('v2_drug_allergy_details').value.trim();
        if (allergyStatus.toLowerCase() === 'known' && !allergyDetails) {
            showBanner('NABH Rule: Please enter Drug Allergy Details when Drug Allergy Status is Known.', true);
            $('v2_drug_allergy_details').focus();
            return;
        }

        const coMorbs = getSelectedCoMorbidities();
        let histText = $('v2_history').value.trim();
        if (coMorbs.length && !histText.toLowerCase().includes(coMorbs[0].toLowerCase())) {
            histText = (coMorbs.join(', ') + (histText ? ' | ' + histText : '')).trim();
        }

        syncComplaintsHiddenField();
        const flags = getClinicalFlags();
        const firstC = complaintRows[0] || {};
        setSaveStatus('Saving Consult...', 'bg-warning text-dark');
        const res = await postForm('Opd_prescription/opd_prescription_save', Object.assign({
            opd_id: opdId,
            opd_session_id: sessionId,
            complaints: $('v2_complaints').value.trim(),
            complaint_onset: firstC.date || '',
            complaint_duration_days: firstC.duration || '',
            complaint_severity: firstC.severity || '',
            complaint_snomed_json: JSON.stringify(complaintRows),
            medical_surgical_history: histText,
            finding_examinations: $('v2_examination').value.trim(),
            diagnosis: $('v2_diagnosis').value.trim(),
            provisional_diagnosis: $('v2_diagnosis').value.trim(),
            drug_allergy_status: allergyStatus,
            drug_allergy_details: allergyDetails,
            pain_value: ($('v2_pain_value') && $('v2_pain_value').value.trim()) || '',
            advice: $('v2_advice').value.trim(),
            next_visit: $('v2_next_visit').value.trim(),
            refer_to: $('v2_refer_to').value.trim(),
            bp: $('v2_bp').value.trim(),
            diastolic: $('v2_diastolic').value.trim(),
            pulse: $('v2_pulse').value.trim(),
            temp: $('v2_temp').value.trim(),
            spo2: $('v2_spo2').value.trim(),
            rr_min: $('v2_rr_min').value.trim(),
            weight: $('v2_weight').value.trim(),
            height: $('v2_height').value.trim(),
            waist: ($('v2_waist') && $('v2_waist').value.trim()) || '',
            pallor: ($('v2_pallor') && $('v2_pallor').value.trim()) || '',
            icterus: ($('v2_icterus') && $('v2_icterus').value.trim()) || '',
            cyanosis: ($('v2_cyanosis') && $('v2_cyanosis').value.trim()) || '',
            clubbing: ($('v2_clubbing') && $('v2_clubbing').value.trim()) || '',
            edema: ($('v2_edema') && $('v2_edema').value.trim()) || '',
        }, flags));

        if (res.opd_session_id) sessionId = parseInt(res.opd_session_id, 10) || sessionId;
        if (res.update == 1) {
            setSaveStatus('Consult Saved ✓', 'bg-success');
            showBanner(res.error_text || 'OPD Consultation saved to live HMIS & ABDM FHIR ready.', false);
            persistAiSession('saved');
        } else {
            setSaveStatus('Save Failed', 'bg-danger');
            showBanner(res.error_text || 'Unable to save consultation.', true);
        }
    }

    // ==================== RIGHT-HAND AI CO-PILOT RENDERER ====================
    function renderBrief(brief) {
        preConsultBrief = brief;
        const box = $('v2BriefBox');
        if (!box || !brief) return;
        let html = '';
        if (brief.headline) html += '<div class="fw-semibold text-primary mb-1">' + esc(brief.headline) + '</div>';
        if (Array.isArray(brief.bullets) && brief.bullets.length) {
            html += '<ul class="mb-1 ps-3">' + brief.bullets.map((b) => '<li>' + esc(b) + '</li>').join('') + '</ul>';
        }
        if (Array.isArray(brief.alerts) && brief.alerts.length) {
            html += '<div class="alert alert-danger py-1 px-2 mb-0 mt-1"><strong>Alerts:</strong> ' + brief.alerts.map(esc).join(' | ') + '</div>';
        }
        box.innerHTML = html || '<span class="text-muted">No summary available.</span>';
    }

    function applyLivePatch(msg) {
        if (msg.model) lastModelUsed = msg.model;
        if (msg.latency_ms) {
            lastLatencyMs = msg.latency_ms;
            setAiStatus('Live ' + msg.latency_ms + 'ms');
        }
        if (msg.full_transcript && $('v2Transcript')) {
            $('v2Transcript').value = msg.full_transcript;
        }
        const patch = msg.patch || {};
        if (Array.isArray(patch.chief_complaints) && patch.chief_complaints.length) {
            patch.chief_complaints.forEach((c) => addComplaintRow(c, true));
        }
        const hist = patch.history_allergies || {};
        if (Array.isArray(hist.medical_history) && hist.medical_history.length) {
            setFieldIfNotEdited('past_medical_history', hist.medical_history.join(', '), true);
        }
        if (Array.isArray(hist.drug_allergies) && hist.drug_allergies.length) {
            setFieldIfNotEdited('drug_allergy_details', hist.drug_allergies.join(', '), true);
            setFieldIfNotEdited('drug_allergy_status', 'Known', false);
        }
        if (patch.examination_notes) {
            setFieldIfNotEdited('finding_examinations', patch.examination_notes, true);
        }
        const vit = patch.vitals || {};
        Object.keys(vit).forEach((k) => {
            if (vit[k]) setFieldIfNotEdited('vital_' + k, vit[k], false);
        });
        scheduleAutosave('in_progress');
    }

    function renderSynthesisAndCoPilot(synthesis, grounded) {
        finalSynthesis = synthesis || {};
        groundedRx = Array.isArray(grounded) ? grounded : [];

        // Auto-fill empty fields only (never overwrite what doctor manually typed!)
        if (synthesis.chief_complaints) {
            String(synthesis.chief_complaints).split(/[,;\n]+/).forEach((c) => addComplaintRow(c, true));
        }
        setFieldIfNotEdited('past_medical_history', synthesis.past_medical_history, false);
        setFieldIfNotEdited('finding_examinations', synthesis.finding_examinations, false);
        if (synthesis.next_visit && !$('v2_next_visit').value.trim()) {
            $('v2_next_visit').value = synthesis.next_visit;
        }

        if ($('v2AiSummaryInline')) {
            $('v2AiSummaryInline').innerHTML = synthesis.clinical_summary
                ? '<div class="p-2 rounded bg-white border">' + esc(synthesis.clinical_summary) + '</div>'
                : '<span class="text-muted">No clinical summary returned.</span>';
        }

        // Suggested Diagnosis Chips
        const dxs = Array.isArray(synthesis.provisional_diagnosis) ? synthesis.provisional_diagnosis : [];
        if ($('v2AiDxSection')) $('v2AiDxSection').classList.toggle('d-none', !dxs.length);
        if ($('v2AiDiagnosisChips')) {
            $('v2AiDiagnosisChips').innerHTML = dxs.map((d) => {
                const label = d.name + (d.icd10 ? ' [' + d.icd10 + ']' : '');
                return '<span class="v2-qchip v2-qchip-ai" data-add-dx="' + esc(label) + '">+ ' + esc(label) + '</span>';
            }).join('');
            $('v2AiDiagnosisChips').querySelectorAll('[data-add-dx]').forEach((chip) => {
                chip.addEventListener('click', () => {
                    const ta = $('v2_diagnosis');
                    const val = chip.dataset.addDx;
                    if (ta && !ta.value.toLowerCase().includes(val.toLowerCase())) {
                        ta.value = ta.value.trim() ? (ta.value.trim() + ', ' + val) : val;
                        ta.dataset.userEdited = 'true';
                    }
                    chip.remove();
                });
            });
        }

        // Suggested Investigations Chips
        const invs = Array.isArray(synthesis.investigations) ? synthesis.investigations : [];
        if ($('v2AiInvSection')) $('v2AiInvSection').classList.toggle('d-none', !invs.length);
        if ($('v2AiInvChips')) {
            $('v2AiInvChips').innerHTML = invs.map((inv) =>
                '<span class="v2-qchip v2-qchip-ai" data-add-inv="' + esc(inv) + '">+ ' + esc(inv) + '</span>'
            ).join('');
            $('v2AiInvChips').querySelectorAll('[data-add-inv]').forEach((chip) => {
                chip.addEventListener('click', async () => {
                    await addInvestigationByName(chip.dataset.addInv, 0);
                    chip.remove();
                });
            });
        }

        // Suggested Advice Chips
        const advs = Array.isArray(synthesis.advice) ? synthesis.advice : [];
        if ($('v2AiAdvSection')) $('v2AiAdvSection').classList.toggle('d-none', !advs.length);
        if ($('v2AiAdviceChips')) {
            $('v2AiAdviceChips').innerHTML = advs.map((a) =>
                '<span class="v2-qchip v2-qchip-ai" data-add-adv="' + esc(a) + '">+ ' + esc(a) + '</span>'
            ).join('');
            $('v2AiAdviceChips').querySelectorAll('[data-add-adv]').forEach((chip) => {
                chip.addEventListener('click', () => {
                    appendAdviceText(chip.dataset.addAdv);
                    chip.remove();
                });
            });
        }

        if (Array.isArray(synthesis.safety_alerts) && synthesis.safety_alerts.length) {
            showBanner('AI Safety Alert: ' + synthesis.safety_alerts.join(' | '), true);
        }

        // Right-Hand Grounded Rx Cards
        const tray = $('v2AiRxTray');
        const cardsBox = $('v2AiRxCards');
        const addAllBtn = $('v2BtnAddAllAiRx');
        if (tray && cardsBox) {
            if (!groundedRx.length) {
                tray.classList.add('d-none');
                if (addAllBtn) addAllBtn.classList.add('d-none');
            } else {
                tray.classList.remove('d-none');
                if (addAllBtn) addAllBtn.classList.remove('d-none');
                cardsBox.innerHTML = groundedRx.map((row, idx) => {
                    const ai = row.ai_candidate || {};
                    const st = row.status || 'unmatched';
                    const m = row.matched_item || null;
                    const alts = Array.isArray(row.alternatives) ? row.alternatives : [];

                    const srcBadge = ai.source_type === 'ai_suggested'
                        ? '<span class="badge bg-primary-subtle text-primary-emphasis border border-primary-subtle">AI Salt Draft</span>'
                        : '<span class="badge bg-secondary-subtle text-secondary-emphasis">Doctor Spoken</span>';

                    const drugTitle = ai.brand_hint || (ai.salt_hint ? (ai.salt_hint + (ai.strength_hint ? ' ' + ai.strength_hint : '')) : ai.spoken_text);
                    let masterHtml = '<div class="text-danger small mt-1">Not in Hospital Medicine Master (Blocked)</div>';
                    if (st === 'matched' && m) {
                        const used = m.usage_count > 0 ? ' <span class="badge bg-info-subtle text-info-emphasis">★ Used ' + m.usage_count + 'x</span>' : '';
                        masterHtml = '<div class="mt-1 p-2 rounded bg-light border">' +
                            '<div class="fw-semibold text-success">✓ ' + esc(m.item_name) + ' <span class="badge bg-white text-dark border">' + esc(m.formulation) + '</span>' + used + '</div>' +
                            '<div class="text-muted" style="font-size:0.75rem;">Salt: ' + esc(m.genericname || '') + '</div>' +
                            '</div>';
                    } else if (st === 'ambiguous' && alts.length) {
                        const opts = alts.map((a, aIdx) =>
                            '<option value="' + aIdx + '">' + esc(a.item_name) + ' [' + esc(a.formulation) + ']' + (a.usage_count > 0 ? ' ★' + a.usage_count + 'x' : '') + '</option>'
                        ).join('');
                        masterHtml = '<select class="form-select form-select-sm mt-1 v2-ai-alt-sel" data-rx-idx="' + idx + '">' + opts + '</select>';
                    }

                    const canAdd = (st === 'matched' || st === 'ambiguous') && (m || alts.length);
                    return '<div class="p-2 mb-2 rounded-3 bg-white border shadow-sm">' +
                        '<div class="d-flex justify-content-between align-items-start gap-2">' +
                        '<div><strong>' + esc(drugTitle) + '</strong> ' + srcBadge +
                        (ai.indication ? '<div class="text-muted" style="font-size:0.76rem;">For: ' + esc(ai.indication) + '</div>' : '') +
                        '</div>' +
                        (canAdd ? '<button type="button" class="btn btn-success btn-sm py-0 px-2 v2-btn-accept-rx" data-rx-idx="' + idx + '">+ Apply</button>' : '') +
                        '</div>' +
                        masterHtml +
                        '<div class="text-muted mt-1" style="font-size:0.78rem;">' + esc([ai.dosage, ai.frequency, ai.when, ai.duration].filter(Boolean).join(' • ')) + '</div>' +
                        '</div>';
                }).join('');

                cardsBox.querySelectorAll('.v2-ai-alt-sel').forEach((sel) => {
                    sel.addEventListener('change', (e) => {
                        const rIdx = parseInt(e.target.dataset.rxIdx, 10);
                        const aIdx = parseInt(e.target.value, 10);
                        if (groundedRx[rIdx] && groundedRx[rIdx].alternatives[aIdx]) {
                            groundedRx[rIdx].matched_item = groundedRx[rIdx].alternatives[aIdx];
                            groundedRx[rIdx].status = 'matched';
                        }
                    });
                });

                cardsBox.querySelectorAll('.v2-btn-accept-rx').forEach((btn) => {
                    btn.addEventListener('click', async () => {
                        await acceptGroundedRxRow(parseInt(btn.dataset.rxIdx, 10), btn);
                    });
                });
            }
        }
    }

    async function acceptGroundedRxRow(idx, btnEl) {
        const row = groundedRx[idx];
        if (!row) return;
        const m = row.matched_item || (row.alternatives && row.alternatives[0]);
        const ai = row.ai_candidate || {};
        if (!m) return;
        if (btnEl) { btnEl.disabled = true; btnEl.textContent = '...'; }
        await addMedicineToLiveRx({
            med_id: m.med_id || 0,
            med_name: m.item_name || '',
            med_type: m.formulation || 'TAB',
            dosage: ai.dosage || m.default_dosage || '1 Tab',
            dosage_freq: ai.frequency || m.default_freq || 'BD',
            dosage_when: ai.when || 'After Food (AF)',
            no_of_days: ai.duration || m.default_days || '5 Days',
            remark: ai.remark || '',
        });
        if (btnEl) { btnEl.textContent = '✓ Added'; btnEl.className = 'btn btn-outline-success btn-sm py-0 px-2'; }
    }

    // ==================== AUDIO + WSS STREAMING ====================
    function handlePcmChunk(pcmBuffer, rms) {
        if (!isListening || !ws || ws.readyState !== WebSocket.OPEN) return;
        const bar = $('v2VadBar');
        if (bar) bar.style.width = Math.min(100, Math.round(rms * 450)) + '%';

        const now = Date.now();
        if (rms >= VAD_THRESHOLD) {
            if (!isSpeaking) {
                isSpeaking = true;
                while (preRollQueue.length) ws.send(preRollQueue.shift());
            }
            lastSpeechTs = now;
            ws.send(pcmBuffer);
        } else if (isSpeaking) {
            ws.send(pcmBuffer);
            if (now - lastSpeechTs >= HANGOVER_MS) {
                isSpeaking = false;
                ws.send(JSON.stringify({ type: 'utterance_end' }));
            }
        } else {
            preRollQueue.push(pcmBuffer);
            if (preRollQueue.length > PRE_ROLL_MAX) preRollQueue.shift();
        }
    }

    function attachScriptProcessorFallback(ctx, srcNode) {
        const processor = ctx.createScriptProcessor(4096, 1, 1);
        const ratio = (ctx.sampleRate || 48000) / 16000;
        const acc = [];
        processor.onaudioprocess = (e) => {
            if (!isListening) return;
            const ch = e.inputBuffer.getChannelData(0);
            const outLen = Math.floor(ch.length / ratio);
            for (let i = 0; i < outLen; i++) {
                const idx = i * ratio;
                const i0 = Math.floor(idx);
                const i1 = Math.min(i0 + 1, ch.length - 1);
                acc.push(ch[i0] * (1 - (idx - i0)) + ch[i1] * (idx - i0));
            }
            while (acc.length >= 1600) {
                const slice = acc.splice(0, 1600);
                const pcm16 = new Int16Array(slice.length);
                let sumSq = 0;
                for (let i = 0; i < slice.length; i++) {
                    const s = Math.max(-1, Math.min(1, slice[i]));
                    sumSq += s * s;
                    pcm16[i] = s < 0 ? s * 0x8000 : s * 0x7FFF;
                }
                handlePcmChunk(pcm16.buffer, Math.sqrt(sumSq / slice.length));
            }
        };
        srcNode.connect(processor);
        processor.connect(ctx.destination);
        fallbackScriptNode = processor;
    }

    let videoRecorder = null;
    let isVideoRecording = false;
    let videoSessionKey = '';
    let videoChunkIndex = 0;
    let videoUploadChain = Promise.resolve();
    let videoTimerHandle = null;
    let videoStartTs = 0;
    let lastRecordedVideoUrl = '';

    function formatRecTime(sec) {
        const m = String(Math.floor(sec / 60)).padStart(2, '0');
        const s = String(sec % 60).padStart(2, '0');
        return m + ':' + s;
    }

    function enqueueVideoChunkUpload(blob, isFinal) {
        if (!blob || blob.size === 0) return;
        const idx = videoChunkIndex++;
        const mime = (videoRecorder && videoRecorder.mimeType) || blob.type || 'video/webm';
        videoUploadChain = videoUploadChain.then(async () => {
            try {
                const fd = new FormData();
                fd.append('chunk', blob, 'chunk_' + idx + '.webm');
                fd.append('session_key', videoSessionKey);
                fd.append('chunk_index', String(idx));
                fd.append('is_final', isFinal ? '1' : '0');
                fd.append('mime_type', mime);
                fd.append('patient_id', String(cfg.patientId || 0));
                if (csrfName && csrfHash) fd.append(csrfName, csrfHash);

                const res = await fetch(baseUrl + '/opd-v2/video-chunk/' + opdId, {
                    method: 'POST',
                    body: fd,
                    credentials: 'same-origin',
                    headers: { 'X-Requested-With': 'XMLHttpRequest' },
                });
                const json = await res.json().catch(() => ({}));
                if (json && json.csrfHash) csrfHash = json.csrfHash;
                if (json && json.ok) {
                    lastRecordedVideoUrl = json.video_url || lastRecordedVideoUrl;
                    if ($('v2VideoChunkBadge')) {
                        const mb = ((json.bytes_total || 0) / (1024 * 1024)).toFixed(1);
                        $('v2VideoChunkBadge').textContent = (idx + 1) + ' ch · ' + mb + ' MB';
                    }
                }
            } catch (e) {
                console.warn('Video chunk upload failed:', e);
            }
        });
    }

    function stopVideoRecording() {
        if (videoTimerHandle) {
            clearInterval(videoTimerHandle);
            videoTimerHandle = null;
        }
        if (videoRecorder && videoRecorder.state !== 'inactive') {
            try { videoRecorder.stop(); } catch (e) {}
        }
        const hadVideo = isVideoRecording;
        videoRecorder = null;
        isVideoRecording = false;
        if ($('v2VideoRecBox')) $('v2VideoRecBox').classList.add('d-none');
        if ($('v2VideoLivePreview')) $('v2VideoLivePreview').srcObject = null;

        if (hadVideo) {
            videoUploadChain.then(() => {
                if (lastRecordedVideoUrl && $('v2SessionVideoList')) {
                    const wrap = $('v2SessionVideosWrap');
                    if (wrap) wrap.classList.remove('d-none');
                    const div = document.createElement('div');
                    div.className = 'mb-2';
                    div.innerHTML = '<div class="text-success fw-semibold" style="font-size:0.72rem;">Just Recorded • ' + videoSessionKey + '</div>'
                        + '<video controls preload="metadata" style="width:100%;max-height:170px;border-radius:6px;background:#000;" src="' + lastRecordedVideoUrl + '"></video>';
                    $('v2SessionVideoList').prepend(div);
                    if ($('v2SessionVideosCount')) {
                        $('v2SessionVideosCount').textContent = String($('v2SessionVideoList').children.length);
                    }
                }
            });
        }
    }

    function stopAudioHardware() {
        stopVideoRecording();
        try { if (workletNode) workletNode.disconnect(); } catch (e) {}
        try { if (fallbackScriptNode) fallbackScriptNode.disconnect(); } catch (e) {}
        try { if (audioCtx) audioCtx.close(); } catch (e) {}
        try { if (mediaStream) mediaStream.getTracks().forEach((t) => t.stop()); } catch (e) {}
        workletNode = null; fallbackScriptNode = null; audioCtx = null; mediaStream = null;
        isSpeaking = false; preRollQueue = [];
        if ($('v2VadDot')) $('v2VadDot').classList.remove('live');
        if ($('v2VadBar')) $('v2VadBar').style.width = '0%';
    }

    async function startListening(withVideo) {
        if (isListening) return;
        const recordVideo = withVideo === true;
        let step = 'session';
        try {
            setAiStatus(recordVideo ? 'Starting Video...' : 'Connecting...');
            const langHint = ($('v2Language') && $('v2Language').value) || 'hi-en';
            const sess = await postJson('opd-ai/api/session/' + opdId, {
                language_hint: langHint,
                include_pre_consult_brief: !preConsultBrief,
            });
            aiSessionId = sess.session_id || '';
            if (sess.pre_consult_brief) renderBrief(sess.pre_consult_brief);

            step = recordVideo ? 'camera+microphone' : 'microphone';
            const constraints = {
                audio: { echoCancellation: true, noiseSuppression: true, autoGainControl: true, channelCount: 1 },
            };
            if (recordVideo) {
                constraints.video = { width: { ideal: 640 }, height: { ideal: 480 }, frameRate: { ideal: 15 } };
            }
            mediaStream = await navigator.mediaDevices.getUserMedia(constraints);

            if (recordVideo && typeof MediaRecorder !== 'undefined') {
                step = 'video-recorder';
                videoSessionKey = 'opd' + opdId + '_s' + (sessionId || 0) + '_' + Math.floor(Date.now() / 1000);
                videoChunkIndex = 0;
                lastRecordedVideoUrl = '';
                const preferredMimes = ['video/webm;codecs=vp8,opus', 'video/webm;codecs=vp9,opus', 'video/webm', 'video/mp4'];
                let chosenMime = '';
                for (const m of preferredMimes) {
                    if (MediaRecorder.isTypeSupported(m)) { chosenMime = m; break; }
                }
                const recOpts = { videoBitsPerSecond: 450000, audioBitsPerSecond: 64000 };
                if (chosenMime) recOpts.mimeType = chosenMime;
                videoRecorder = new MediaRecorder(mediaStream, recOpts);
                videoRecorder.ondataavailable = (evt) => {
                    if (evt.data && evt.data.size > 0) {
                        enqueueVideoChunkUpload(evt.data, !isVideoRecording);
                    }
                };
                videoRecorder.start(15000); // Continuous 15-second chunks
                isVideoRecording = true;
                videoStartTs = Date.now();
                if ($('v2VideoLivePreview')) $('v2VideoLivePreview').srcObject = mediaStream;
                if ($('v2VideoRecBox')) $('v2VideoRecBox').classList.remove('d-none');
                if ($('v2VideoTimer')) $('v2VideoTimer').textContent = '00:00';
                if ($('v2VideoChunkBadge')) $('v2VideoChunkBadge').textContent = 'Recording...';
                videoTimerHandle = setInterval(() => {
                    if ($('v2VideoTimer')) $('v2VideoTimer').textContent = formatRecTime(Math.floor((Date.now() - videoStartTs) / 1000));
                }, 1000);
            }

            step = 'audio';
            audioCtx = new (window.AudioContext || window.webkitAudioContext)();
            if (audioCtx.state === 'suspended') await audioCtx.resume();
            const src = audioCtx.createMediaStreamSource(mediaStream);

            let okWorklet = false;
            if (audioCtx.audioWorklet && typeof AudioWorkletNode !== 'undefined') {
                try {
                    await audioCtx.audioWorklet.addModule(workletUrl);
                    workletNode = new AudioWorkletNode(audioCtx, 'opd-scribe-audio-processor', { processorOptions: { targetSampleRate: 16000 } });
                    src.connect(workletNode);
                    workletNode.port.onmessage = (evt) => handlePcmChunk(evt.data.pcm, evt.data.rms);
                    okWorklet = true;
                } catch (e) {}
            }
            if (!okWorklet) attachScriptProcessorFallback(audioCtx, src);

            step = 'websocket';
            ws = new WebSocket(sess.ws_url);
            ws.binaryType = 'arraybuffer';
            ws.onopen = () => {
                isListening = true;
                setAiStatus(recordVideo ? 'Listening + REC' : 'Listening');
                if ($('v2VadDot')) $('v2VadDot').classList.add('live');
                $('v2BtnListen').classList.add('d-none');
                if ($('v2BtnListenVideo')) $('v2BtnListenVideo').classList.add('d-none');
                $('v2BtnPause').classList.remove('d-none');
                ws.send(JSON.stringify({ type: 'config', sample_rate: 16000, language_hint: langHint, patient_context: patientContext }));
            };
            ws.onmessage = async (evt) => {
                let msg = null;
                try { msg = JSON.parse(evt.data); } catch (e) { return; }
                if (!msg || !msg.type) return;
                if (msg.type === 'live_patch') {
                    applyLivePatch(msg);
                } else if (msg.type === 'final_synthesis') {
                    lastModelUsed = msg.model || lastModelUsed;
                    lastLatencyMs = msg.latency_ms || lastLatencyMs;
                    if (msg.full_transcript && $('v2Transcript')) $('v2Transcript').value = msg.full_transcript;
                    setAiStatus('Grounding Rx...');
                    const gRes = await postJson('opd-ai/api/ground-medicines', { rx_candidates: (msg.synthesis && msg.synthesis.rx_candidates) || [] });
                    renderSynthesisAndCoPilot(msg.synthesis, gRes.grounded || []);
                    setAiStatus('Draft Ready');
                    persistAiSession('synthesized');
                }
            };
            ws.onclose = () => {
                stopAudioHardware();
                if (isListening) {
                    isListening = false;
                    setAiStatus('Idle');
                    $('v2BtnListen').classList.remove('d-none');
                    if ($('v2BtnListenVideo')) $('v2BtnListenVideo').classList.remove('d-none');
                    $('v2BtnPause').classList.add('d-none');
                }
            };
        } catch (err) {
            stopAudioHardware();
            setAiStatus('Error (' + step + ')');
            showBanner('AI Scribe [' + step + ']: ' + ((err && (err.message || err.name)) || err), true);
        }
    }

    function pauseListening() {
        isListening = false;
        stopAudioHardware();
        if (ws && ws.readyState === WebSocket.OPEN) ws.send(JSON.stringify({ type: 'utterance_end' }));
        setAiStatus('Paused');
        $('v2BtnListen').classList.remove('d-none');
        if ($('v2BtnListenVideo')) $('v2BtnListenVideo').classList.remove('d-none');
        $('v2BtnPause').classList.add('d-none');
    }

    window.addEventListener('beforeunload', (e) => {
        if (isListening || isVideoRecording) {
            e.preventDefault();
            e.returnValue = 'Voice/Video recording is active. Are you sure you want to leave?';
        }
    });

    async function synthesizeDraft() {
        if (isListening) pauseListening();
        setAiStatus('Synthesizing...');
        const transcriptVal = ($('v2Transcript') && $('v2Transcript').value.trim()) || '';
        const formState = collectFormState();

        if (ws && ws.readyState === WebSocket.OPEN) {
            ws.send(JSON.stringify({ type: 'finalize', transcript_override: transcriptVal, current_form_state: formState }));
            return;
        }
        try {
            const res = await postJson('opd-ai/api/finalize/' + opdId, {
                transcript: transcriptVal,
                current_form_state: formState,
            });
            lastModelUsed = res.model || lastModelUsed;
            lastLatencyMs = res.latency_ms || lastLatencyMs;
            renderSynthesisAndCoPilot(res.synthesis || {}, res.grounded_rx || []);
            setAiStatus('Draft Ready');
            persistAiSession('synthesized');
        } catch (err) {
            setAiStatus('Error');
            showBanner('Draft Synthesis failed: ' + err.message, true);
        }
    }

    // ==================== BOOTSTRAP ====================
    document.addEventListener('DOMContentLoaded', () => {
        bindDirtyTracking();
        hydrateInitialComplaints();
        setupComplaintSearch();
        document.querySelectorAll('[data-ac-endpoint]').forEach(setupTextareaAutocomplete);
        setupMedicineSearch();
        setupStandardRxDropdowns();
        setupInvAndAdviceSearch();
        loadLiveRxList();
        loadLiveInvestigations();
        loadInvestigationShortcuts();
        loadPredefinedDoseMasters();
        restoreSavedAiSession();

        // Pain Measurement Scale Pills
        document.querySelectorAll('#v2PainScaleGroup .pain-pill').forEach((btn) => {
            btn.addEventListener('click', () => {
                document.querySelectorAll('#v2PainScaleGroup .pain-pill').forEach((b) => b.classList.remove('active'));
                btn.classList.add('active');
                if ($('v2_pain_value')) $('v2_pain_value').value = btn.dataset.pain || '';
            });
        });

        // Quick Complaint Chips (adds structured row!)
        document.querySelectorAll('.v2-quick-complaint').forEach((chip) => {
            chip.addEventListener('click', () => {
                addComplaintRow(chip.dataset.val || '', false);
            });
        });

        // Quick Append Chips
        document.querySelectorAll('.v2-quick-append').forEach((chip) => {
            chip.addEventListener('click', () => {
                const target = $(chip.dataset.target);
                const val = chip.dataset.val || '';
                if (!target || !val) return;
                const cur = target.value.trim();
                if (!cur.toLowerCase().includes(val.toLowerCase())) {
                    target.value = cur ? (cur.replace(/,\s*$/, '') + ', ' + val) : val;
                    target.dataset.userEdited = 'true';
                }
            });
        });

        // Quick Set Chips (Freq, Timing, Route, Duration, Next Visit)
        document.querySelectorAll('.v2-quick-set').forEach((chip) => {
            chip.addEventListener('click', () => {
                const target = $(chip.dataset.target);
                if (!target) return;
                if (target.tagName === 'SELECT') {
                    setSelectSmart(target, chip.dataset.val || '');
                } else {
                    target.value = chip.dataset.val || '';
                }
            });
        });

        $('v2BtnListen').addEventListener('click', () => startListening(false));
        if ($('v2BtnListenVideo')) $('v2BtnListenVideo').addEventListener('click', () => startListening(true));
        $('v2BtnPause').addEventListener('click', pauseListening);
        $('v2BtnSynthesize').addEventListener('click', synthesizeDraft);
        $('v2BtnSaveVitals').addEventListener('click', saveVitals);
        $('v2BtnSaveAll').addEventListener('click', saveFullConsult);

        $('v2BtnBrief').addEventListener('click', async () => {
            $('v2BtnBrief').disabled = true;
            try {
                const res = await postJson('opd-ai/api/pre-consult-brief/' + opdId, {});
                renderBrief(res.brief || {});
                scheduleAutosave('in_progress');
            } catch (e) {
                showBanner('Pre-Consult Brief error: ' + e.message, true);
            } finally {
                $('v2BtnBrief').disabled = false;
            }
        });

        $('v2BtnFreshAi').addEventListener('click', () => {
            activeTrialId = 0;
            finalSynthesis = null;
            groundedRx = [];
            if ($('v2Transcript')) $('v2Transcript').value = '';
            if ($('v2AiRxTray')) $('v2AiRxTray').classList.add('d-none');
            if ($('v2SessionBadge')) $('v2SessionBadge').classList.add('d-none');
            setSaveStatus('Fresh Session', 'bg-dark border border-secondary');
        });

        $('v2BtnAddMed').addEventListener('click', async () => {
            const name = $('v2MedSearch').value.trim();
            if (!name) { $('v2MedSearch').focus(); return; }
            const editId = parseInt(($('v2MedEditId') && $('v2MedEditId').value) || '0', 10) || 0;
            const payload = {
                med_id: parseInt($('v2MedId').value || '0', 10),
                med_name: name,
                med_type: $('v2MedType').value.trim(),
                dosage: $('v2MedDose').value.trim(),
                dosage_freq: $('v2MedFreq').value.trim(),
                dosage_when: $('v2MedWhen').value.trim(),
                dosage_where: $('v2MedRoute').value.trim(),
                no_of_days: $('v2MedDays').value.trim(),
                remark: $('v2MedRemark').value.trim(),
            };
            if (editId > 0) {
                const res = await postForm('Opd_prescription/medicine_update/' + editId, payload);
                if (res && res.update === 0) {
                    showBanner(res.error_text || 'Unable to update medicine.', true);
                    return;
                }
                resetMedForm();
                await loadLiveRxList();
            } else {
                await addMedicineToLiveRx(payload);
                resetMedForm();
            }
            $('v2MedSearch').focus();
        });

        if ($('v2BtnCancelEditMed')) {
            $('v2BtnCancelEditMed').addEventListener('click', () => {
                resetMedForm();
                $('v2MedSearch').focus();
            });
        }

        $('v2BtnAddAllAiRx').addEventListener('click', async () => {
            const btns = document.querySelectorAll('.v2-btn-accept-rx:not(:disabled)');
            for (const b of btns) {
                await acceptGroundedRxRow(parseInt(b.dataset.rxIdx, 10), b);
            }
        });

        // 1-Click Add Individual Medicine from History & Scans Drawer (Scanned Docs & Past Visits)
        document.querySelectorAll('.v2-btn-add-hist-med').forEach((btn) => {
            btn.addEventListener('click', async () => {
                const medName = (btn.dataset.medName || '').trim();
                if (!medName) return;
                btn.disabled = true;
                const origText = btn.textContent;
                btn.textContent = 'Adding...';
                try {
                    const isScan = btn.dataset.medSource === 'scan';
                    let medPayload = {
                        med_id: parseInt(btn.dataset.medId || '0', 10) || 0,
                        med_name: medName,
                        med_type: btn.dataset.medType || '',
                        dosage: btn.dataset.medDose || '',
                        dosage_freq: btn.dataset.medFreq || '',
                        no_of_days: btn.dataset.medDays || '',
                        remark: btn.dataset.medRemark || '',
                        salt: btn.dataset.medSalt || '',
                    };
                    if (isScan) {
                        const normRes = await postJson('opd-v2/normalize-history-meds', { medicines: [medPayload] });
                        if (normRes && Array.isArray(normRes.medicines) && normRes.medicines.length) {
                            medPayload = normRes.medicines[0];
                        }
                    }
                    await addMedicineToLiveRx(medPayload);
                    btn.classList.add('added');
                    btn.textContent = '✓ ' + (medPayload.med_name || medName).slice(0, 28);
                } catch (e) {
                    btn.disabled = false;
                    btn.textContent = origText;
                    showBanner('Could not add medicine: ' + (e.message || e), true);
                }
            });
        });

        // 1-Click Add All Extracted Medicines from a Scanned Prescription (normalized & master-grounded)
        document.querySelectorAll('.v2-btn-add-scan-all-meds').forEach((btn) => {
            btn.addEventListener('click', async () => {
                const sIdx = parseInt(btn.dataset.scanIdx, 10);
                const scan = (patientContext.scanned_documents || [])[sIdx];
                const meds = (scan && scan.structured && Array.isArray(scan.structured.medications)) ? scan.structured.medications : [];
                if (!meds.length) return;
                btn.disabled = true;
                btn.textContent = 'Matching & Adding...';
                try {
                    const rawList = meds.map((m) => ({
                        med_name: String(m.brand || m.name || m.salt || '').trim(),
                        salt: String(m.salt || '').trim(),
                        dosage: String(m.dose || m.dosage || '').trim(),
                        dosage_freq: String(m.freq || m.frequency || '').trim(),
                        dosage_when: String(m.when || '').trim(),
                        no_of_days: String(m.duration || m.days || '').trim(),
                        remark: String(m.instructions || m.remark || '').trim(),
                    })).filter((m) => m.med_name !== '');

                    let normalized = rawList;
                    const normRes = await postJson('opd-v2/normalize-history-meds', { medicines: rawList });
                    if (normRes && Array.isArray(normRes.medicines) && normRes.medicines.length) {
                        normalized = normRes.medicines;
                    }

                    for (const nm of normalized) {
                        await addMedicineToLiveRx(nm);
                    }
                    btn.textContent = '✓ Added All';
                } catch (e) {
                    btn.disabled = false;
                    btn.textContent = '+ Add All';
                    showBanner('Could not add medicines: ' + (e.message || e), true);
                }
            });
        });

        // ==================== ORIGINAL SCAN / X-RAY / ECG LIGHTBOX VIEWER ====================
        (function setupScanImageViewer() {
            const modalEl = $('v2ScanViewerModal');
            if (!modalEl || !window.bootstrap) return;

            const viewerModal = new bootstrap.Modal(modalEl);
            const titleEl = $('v2ScanViewerTitle');
            const imgEl = $('v2ScanViewerImg');
            const pdfEl = $('v2ScanViewerPdf');
            const openLink = $('v2ScanOpenNewTab');
            const prevBtn = $('v2ScanPrevBtn');
            const nextBtn = $('v2ScanNextBtn');
            const zoomInBtn = $('v2ScanZoomInBtn');
            const zoomOutBtn = $('v2ScanZoomOutBtn');
            const zoomResetBtn = $('v2ScanZoomResetBtn');
            const rotateBtn = $('v2ScanRotateBtn');

            // Collect unique scan items in drawer order
            const scanList = [];
            const seenIdx = new Set();
            document.querySelectorAll('button.v2-btn-view-scan').forEach((btn) => {
                const idx = btn.dataset.scanIdx;
                if (seenIdx.has(idx)) return;
                seenIdx.add(idx);
                scanList.push({
                    idx: idx,
                    url: btn.dataset.scanUrl || '',
                    title: btn.dataset.scanTitle || 'Scanned Document',
                    isPdf: btn.dataset.scanPdf === '1',
                });
            });

            let currentPos = 0;
            let zoomLevel = 1;
            let rotateDeg = 0;

            function applyTransform() {
                if (!imgEl) return;
                imgEl.style.transform = 'scale(' + zoomLevel + ') rotate(' + rotateDeg + 'deg)';
                if (zoomResetBtn) zoomResetBtn.textContent = Math.round(zoomLevel * 100) + '%';
            }

            function renderAt(pos) {
                if (!scanList.length) return;
                currentPos = ((pos % scanList.length) + scanList.length) % scanList.length;
                const item = scanList[currentPos];
                zoomLevel = 1;
                rotateDeg = 0;
                if (titleEl) titleEl.textContent = '📄 ' + item.title + ' (' + (currentPos + 1) + '/' + scanList.length + ')';
                if (openLink) openLink.href = item.url;

                if (item.isPdf) {
                    imgEl.classList.add('d-none');
                    pdfEl.classList.remove('d-none');
                    pdfEl.src = item.url;
                } else {
                    pdfEl.classList.add('d-none');
                    pdfEl.src = '';
                    imgEl.classList.remove('d-none');
                    imgEl.src = item.url;
                    applyTransform();
                }

                if (prevBtn) prevBtn.disabled = scanList.length <= 1;
                if (nextBtn) nextBtn.disabled = scanList.length <= 1;
            }

            document.querySelectorAll('.v2-btn-view-scan').forEach((el) => {
                el.addEventListener('click', () => {
                    const idx = el.dataset.scanIdx;
                    const found = scanList.findIndex((s) => String(s.idx) === String(idx));
                    renderAt(found >= 0 ? found : 0);
                    viewerModal.show();
                });
            });

            if (prevBtn) prevBtn.addEventListener('click', () => renderAt(currentPos - 1));
            if (nextBtn) nextBtn.addEventListener('click', () => renderAt(currentPos + 1));
            if (zoomInBtn) zoomInBtn.addEventListener('click', () => { zoomLevel = Math.min(4, +(zoomLevel + 0.25).toFixed(2)); applyTransform(); });
            if (zoomOutBtn) zoomOutBtn.addEventListener('click', () => { zoomLevel = Math.max(0.5, +(zoomLevel - 0.25).toFixed(2)); applyTransform(); });
            if (zoomResetBtn) zoomResetBtn.addEventListener('click', () => { zoomLevel = 1; rotateDeg = 0; applyTransform(); });
            if (rotateBtn) rotateBtn.addEventListener('click', () => { rotateDeg = (rotateDeg + 90) % 360; applyTransform(); });
        })();

        // ==================== PATIENT PROFILE PHOTO WEBCAM CAPTURE + FACE CROP ====================
        (function setupPatientPhotoCapture() {
            const avatarBtn = $('v2PatientAvatarBtn');
            const avatarWrap = $('v2PatientAvatarWrap');
            const modalEl = $('v2PhotoModal');
            if (!avatarBtn || !modalEl || !window.bootstrap) return;

            const photoModal = new bootstrap.Modal(modalEl);
            const videoEl = $('v2PhotoVideo');
            const cropWrap = $('v2PhotoCropWrap');
            const cropStage = $('v2PhotoCropStage');
            const canvasEl = $('v2PhotoCanvas');
            const zoomSlider = $('v2PhotoZoomSlider');
            const zoomLabel = $('v2PhotoZoomLabel');
            const errEl = $('v2PhotoErr');
            const capBtn = $('v2PhotoCaptureBtn');
            const retakeBtn = $('v2PhotoRetakeBtn');
            const saveBtn = $('v2PhotoSaveBtn');
            const fileInp = $('v2PhotoFileInput');

            let photoStream = null;
            let sourceImg = null;
            let cropZoom = 1;
            let panX = 0;
            let panY = 0;
            let dragging = false;
            let dragStartX = 0;
            let dragStartY = 0;
            let dragOrigX = 0;
            let dragOrigY = 0;

            const STAGE_SIZE = 280;

            function stopPhotoCam() {
                if (photoStream) {
                    try { photoStream.getTracks().forEach((t) => t.stop()); } catch (e) {}
                    photoStream = null;
                }
                if (videoEl) videoEl.srcObject = null;
            }

            function clampPan() {
                if (!sourceImg) return;
                const baseScale = Math.max(STAGE_SIZE / sourceImg.width, STAGE_SIZE / sourceImg.height);
                const drawW = sourceImg.width * baseScale * cropZoom;
                const drawH = sourceImg.height * baseScale * cropZoom;
                const maxX = Math.max(0, (drawW - STAGE_SIZE) / 2);
                const maxY = Math.max(0, (drawH - STAGE_SIZE) / 2);
                panX = Math.max(-maxX, Math.min(maxX, panX));
                panY = Math.max(-maxY, Math.min(maxY, panY));
            }

            function renderCropCanvas() {
                if (!sourceImg || !canvasEl) return;
                clampPan();
                const ctx = canvasEl.getContext('2d');
                ctx.clearRect(0, 0, STAGE_SIZE, STAGE_SIZE);
                ctx.fillStyle = '#0f172a';
                ctx.fillRect(0, 0, STAGE_SIZE, STAGE_SIZE);

                const baseScale = Math.max(STAGE_SIZE / sourceImg.width, STAGE_SIZE / sourceImg.height);
                const drawW = sourceImg.width * baseScale * cropZoom;
                const drawH = sourceImg.height * baseScale * cropZoom;
                const dx = (STAGE_SIZE - drawW) / 2 + panX;
                const dy = (STAGE_SIZE - drawH) / 2 + panY;
                ctx.drawImage(sourceImg, dx, dy, drawW, drawH);
                if (zoomLabel) zoomLabel.textContent = cropZoom.toFixed(1) + 'x';
            }

            function exportCroppedDataUri() {
                if (!sourceImg) return '';
                const OUT = 420;
                const outCanvas = document.createElement('canvas');
                outCanvas.width = OUT;
                outCanvas.height = OUT;
                const ctx = outCanvas.getContext('2d');
                const ratio = OUT / STAGE_SIZE;
                const baseScale = Math.max(STAGE_SIZE / sourceImg.width, STAGE_SIZE / sourceImg.height);
                const drawW = sourceImg.width * baseScale * cropZoom * ratio;
                const drawH = sourceImg.height * baseScale * cropZoom * ratio;
                const dx = ((STAGE_SIZE - sourceImg.width * baseScale * cropZoom) / 2 + panX) * ratio;
                const dy = ((STAGE_SIZE - sourceImg.height * baseScale * cropZoom) / 2 + panY) * ratio;
                ctx.drawImage(sourceImg, dx, dy, drawW, drawH);
                return outCanvas.toDataURL('image/jpeg', 0.9);
            }

            function enterCropMode(img) {
                sourceImg = img;
                cropZoom = 1;
                panX = 0;
                panY = 0;
                if (zoomSlider) zoomSlider.value = '1';
                stopPhotoCam();
                videoEl.classList.add('d-none');
                if (cropWrap) cropWrap.classList.remove('d-none');
                capBtn.classList.add('d-none');
                retakeBtn.classList.remove('d-none');
                saveBtn.classList.remove('d-none');
                renderCropCanvas();
            }

            async function startPhotoCam() {
                if (errEl) { errEl.classList.add('d-none'); errEl.textContent = ''; }
                sourceImg = null;
                if (cropWrap) cropWrap.classList.add('d-none');
                videoEl.classList.remove('d-none');
                capBtn.classList.remove('d-none');
                retakeBtn.classList.add('d-none');
                saveBtn.classList.add('d-none');

                if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
                    errEl.textContent = 'Webcam unavailable (HTTPS required). Use "Upload / Mobile Cam" button below.';
                    errEl.classList.remove('d-none');
                    return;
                }
                try {
                    photoStream = await navigator.mediaDevices.getUserMedia({ video: { facingMode: 'user', width: { ideal: 640 }, height: { ideal: 480 } }, audio: false });
                    videoEl.srcObject = photoStream;
                } catch (e) {
                    errEl.textContent = 'Camera error: ' + (e.message || e.name) + '. You can use "Upload / Mobile Cam" below.';
                    errEl.classList.remove('d-none');
                }
            }

            if (cropStage) {
                const startDrag = (clientX, clientY) => {
                    if (!sourceImg) return;
                    dragging = true;
                    dragStartX = clientX;
                    dragStartY = clientY;
                    dragOrigX = panX;
                    dragOrigY = panY;
                };
                const moveDrag = (clientX, clientY) => {
                    if (!dragging || !sourceImg) return;
                    panX = dragOrigX + (clientX - dragStartX);
                    panY = dragOrigY + (clientY - dragStartY);
                    renderCropCanvas();
                };
                const endDrag = () => { dragging = false; };

                cropStage.addEventListener('mousedown', (e) => { e.preventDefault(); startDrag(e.clientX, e.clientY); });
                window.addEventListener('mousemove', (e) => moveDrag(e.clientX, e.clientY));
                window.addEventListener('mouseup', endDrag);

                cropStage.addEventListener('touchstart', (e) => {
                    if (e.touches.length === 1) startDrag(e.touches[0].clientX, e.touches[0].clientY);
                }, { passive: true });
                cropStage.addEventListener('touchmove', (e) => {
                    if (e.touches.length === 1 && dragging) {
                        e.preventDefault();
                        moveDrag(e.touches[0].clientX, e.touches[0].clientY);
                    }
                }, { passive: false });
                cropStage.addEventListener('touchend', endDrag);

                cropStage.addEventListener('wheel', (e) => {
                    if (!sourceImg) return;
                    e.preventDefault();
                    const delta = e.deltaY < 0 ? 0.15 : -0.15;
                    cropZoom = Math.max(1, Math.min(4, +(cropZoom + delta).toFixed(2)));
                    if (zoomSlider) zoomSlider.value = String(cropZoom);
                    renderCropCanvas();
                }, { passive: false });
            }

            if (zoomSlider) {
                zoomSlider.addEventListener('input', () => {
                    cropZoom = parseFloat(zoomSlider.value || '1') || 1;
                    renderCropCanvas();
                });
            }

            avatarBtn.addEventListener('click', () => {
                photoModal.show();
                startPhotoCam();
            });

            modalEl.addEventListener('hidden.bs.modal', stopPhotoCam);

            capBtn.addEventListener('click', () => {
                if (!videoEl.videoWidth) return;
                const tmp = document.createElement('canvas');
                tmp.width = videoEl.videoWidth;
                tmp.height = videoEl.videoHeight;
                tmp.getContext('2d').drawImage(videoEl, 0, 0, tmp.width, tmp.height);
                const img = new Image();
                img.onload = () => enterCropMode(img);
                img.src = tmp.toDataURL('image/jpeg', 0.95);
            });

            retakeBtn.addEventListener('click', startPhotoCam);

            if (fileInp) {
                fileInp.addEventListener('change', () => {
                    const f = fileInp.files && fileInp.files[0];
                    if (!f) return;
                    const reader = new FileReader();
                    reader.onload = (ev) => {
                        const img = new Image();
                        img.onload = () => enterCropMode(img);
                        img.src = ev.target.result;
                    };
                    reader.readAsDataURL(f);
                });
            }

            saveBtn.addEventListener('click', async () => {
                if (!sourceImg || !cfg.patientId) return;
                const croppedUri = exportCroppedDataUri();
                if (!croppedUri) return;
                saveBtn.disabled = true;
                saveBtn.textContent = 'Saving...';
                try {
                    const res = await postForm('opd-v2/save-photo/' + cfg.patientId, { image_data: croppedUri });
                    if (res && res.ok && res.photo_url) {
                        const bustUrl = res.photo_url + '?t=' + Date.now();
                        const imgEl = $('v2PatientAvatarImg');
                        const hoverImgEl = $('v2PatientAvatarHoverImg');
                        const initEl = $('v2PatientAvatarInitials');
                        if (imgEl) { imgEl.src = bustUrl; imgEl.classList.remove('d-none'); }
                        if (hoverImgEl) hoverImgEl.src = bustUrl;
                        if (initEl) initEl.classList.add('d-none');
                        if (avatarWrap) avatarWrap.classList.add('has-photo');
                        photoModal.hide();
                    } else {
                        errEl.textContent = (res && res.error) || 'Could not save photo.';
                        errEl.classList.remove('d-none');
                    }
                } catch (e) {
                    errEl.textContent = 'Save failed: ' + (e.message || e);
                    errEl.classList.remove('d-none');
                } finally {
                    saveBtn.disabled = false;
                    saveBtn.textContent = '✂️ Crop & Save to Profile';
                }
            });
        })();

        document.querySelectorAll('.v2-btn-repeat-visit').forEach((btn) => {
            btn.addEventListener('click', async () => {
                const vIdx = parseInt(btn.dataset.visitIdx, 10);
                const visit = (patientContext.past_visits || [])[vIdx];
                if (!visit || !Array.isArray(visit.medicines)) return;
                btn.disabled = true;
                btn.textContent = 'Copying...';
                for (const m of visit.medicines) {
                    await addMedicineToLiveRx({
                        med_id: m.med_id || 0,
                        med_name: m.med_name || '',
                        med_type: m.med_type || 'TAB',
                        dosage: m.dosage || '1 Tab',
                        dosage_freq: m.frequency || 'BD',
                        no_of_days: m.duration || '5 Days',
                        remark: m.remark || '',
                    });
                }
                btn.textContent = '✓ Copied';
            });
        });

        // ==================== SEARCHABLE RX GROUP TEMPLATES + FAVORITES & MOST-USED ====================
        (function setupSearchableRxGroups() {
            const allGroups = Array.isArray(cfg.rxGroups) ? cfg.rxGroups : [];
            const searchInp = $('v2RxGroupSearch');
            const menuEl = $('v2RxGroupMenu');
            const hiddenId = $('v2RxGroupSelectedId');
            const applyBtn = $('v2BtnApplyRxGroup');
            const chipsBox = $('v2TopRxGroupChips');
            if (!allGroups.length || !searchInp || !menuEl) return;

            const docKey = String(cfg.doctorId || '0');
            const FAV_KEY = 'v2_rx_grp_favs_' + docKey;
            const USE_KEY = 'v2_rx_grp_usage_' + docKey;

            const loadJson = (k, def) => {
                try { return JSON.parse(localStorage.getItem(k) || '') || def; } catch (e) { return def; }
            };
            const saveJson = (k, v) => {
                try { localStorage.setItem(k, JSON.stringify(v)); } catch (e) {}
            };

            let favSet = new Set(loadJson(FAV_KEY, []).map(String));
            let usageMap = loadJson(USE_KEY, {});

            function getSortedGroups(query) {
                const q = String(query || '').trim().toLowerCase();
                return allGroups
                    .filter((g) => !q || String(g.name || '').toLowerCase().includes(q))
                    .slice()
                    .sort((a, b) => {
                        const aFav = favSet.has(String(a.id)) ? 1 : 0;
                        const bFav = favSet.has(String(b.id)) ? 1 : 0;
                        if (aFav !== bFav) return bFav - aFav;
                        const aUse = parseInt(usageMap[String(a.id)] || '0', 10);
                        const bUse = parseInt(usageMap[String(b.id)] || '0', 10);
                        if (aUse !== bUse) return bUse - aUse;
                        return String(a.name || '').localeCompare(String(b.name || ''));
                    });
            }

            async function applyRxGroupById(rxGroupId, groupName) {
                if (!rxGroupId) return;
                const key = String(rxGroupId);
                usageMap[key] = (parseInt(usageMap[key] || '0', 10) || 0) + 1;
                saveJson(USE_KEY, usageMap);
                renderTopChips();

                const res = await postForm('Opd_prescription/rx_group_apply_to_session', {
                    opd_id: opdId,
                    opd_session_id: sessionId,
                    rx_group_id: rxGroupId,
                });
                if (res.opd_session_id) sessionId = parseInt(res.opd_session_id, 10) || sessionId;
                await loadLiveRxList();
                showBanner('Applied Rx Group: ' + (groupName || ('#' + rxGroupId)), false);
            }

            function renderTopChips() {
                if (!chipsBox) return;
                const top = getSortedGroups('').filter((g) => favSet.has(String(g.id)) || (usageMap[String(g.id)] || 0) > 0).slice(0, 6);
                if (!top.length) {
                    chipsBox.innerHTML = '';
                    return;
                }
                chipsBox.innerHTML = '<span class="text-muted fw-semibold me-1">Top Rx Groups:</span>' + top.map((g) => {
                    const isFav = favSet.has(String(g.id));
                    const cnt = parseInt(usageMap[String(g.id)] || '0', 10);
                    return '<span class="v2-qchip v2-qchip-recent v2-rx-top-chip" data-gid="' + esc(g.id) + '" data-gname="' + esc(g.name) + '">' +
                        (isFav ? '★ ' : '') + esc(g.name) + (cnt > 0 ? ' <small class="opacity-75">(' + cnt + ')</small>' : '') + '</span>';
                }).join('');
                chipsBox.querySelectorAll('.v2-rx-top-chip').forEach((ch) => {
                    ch.addEventListener('click', () => applyRxGroupById(parseInt(ch.dataset.gid, 10), ch.dataset.gname));
                });
            }

            const nav = attachMenuKeyboardNav(searchInp, menuEl, (item) => {
                const gid = parseInt(item.dataset.gid || '0', 10);
                const gname = item.dataset.gname || '';
                if (hiddenId) hiddenId.value = String(gid);
                searchInp.value = gname;
                menuEl.style.display = 'none';
                applyRxGroupById(gid, gname);
            });

            function renderMenu() {
                const list = getSortedGroups(searchInp.value);
                if (!list.length) {
                    menuEl.innerHTML = '<div class="px-3 py-2 text-muted small">No matching Rx Group found.</div>';
                    menuEl.style.display = 'block';
                    return;
                }
                menuEl.innerHTML = list.slice(0, 25).map((g) => {
                    const isFav = favSet.has(String(g.id));
                    const cnt = parseInt(usageMap[String(g.id)] || '0', 10);
                    return '<div class="v2-ac-item d-flex justify-content-between align-items-center gap-2" data-gid="' + esc(g.id) + '" data-gname="' + esc(g.name) + '">' +
                        '<div>' + (isFav ? '<span class="text-warning me-1">★</span>' : '') + '<span>' + esc(g.name) + '</span>' +
                        (cnt > 0 ? ' <span class="badge bg-info-subtle text-info-emphasis ms-1">Used ' + cnt + 'x</span>' : '') + '</div>' +
                        '<button type="button" class="btn btn-link btn-sm p-0 text-decoration-none v2-rx-fav-toggle" data-fav-id="' + esc(g.id) + '" title="Pin / Unpin Favorite" style="font-size:1rem;color:' + (isFav ? '#f59e0b' : '#94a3b8') + ';">' + (isFav ? '★' : '☆') + '</button>' +
                        '</div>';
                }).join('');
                menuEl.style.display = 'block';
                nav.reset();
            }

            // Star toggle without selecting the row
            menuEl.addEventListener('mousedown', (e) => {
                const star = e.target.closest('.v2-rx-fav-toggle');
                if (!star) return;
                e.preventDefault();
                e.stopPropagation();
                const id = String(star.dataset.favId || '');
                if (favSet.has(id)) favSet.delete(id);
                else favSet.add(id);
                saveJson(FAV_KEY, Array.from(favSet));
                renderTopChips();
                renderMenu();
            }, true);

            searchInp.addEventListener('focus', renderMenu);
            searchInp.addEventListener('input', () => {
                if (hiddenId) hiddenId.value = '0';
                renderMenu();
            });

            if (applyBtn) {
                applyBtn.addEventListener('click', () => {
                    const gid = parseInt((hiddenId && hiddenId.value) || '0', 10);
                    if (gid > 0) {
                        applyRxGroupById(gid, searchInp.value.trim());
                    } else {
                        const first = getSortedGroups(searchInp.value)[0];
                        if (first) applyRxGroupById(parseInt(first.id, 10), first.name);
                    }
                });
            }

            renderTopChips();
        })();
    });
})();
