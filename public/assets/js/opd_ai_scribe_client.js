/**
 * Live Ambient AI OPD Scribe — Browser WSS + VAD + Grounded Rx Client (Beta Shadow Mode).
 */
(function () {
    'use strict';

    const cfg = window.OPD_AI_SCRIBE_CONFIG || {};
    const opdId = cfg.opdId || 0;
    const baseUrl = (cfg.baseUrl || '').replace(/\/+$/, '');
    const workletUrl = cfg.workletUrl || (baseUrl + '/assets/js/opd_ai_scribe_audio_worklet.js');
    const patientContext = cfg.patientContext || {};
    let csrfName = cfg.csrfName || '';
    let csrfHash = cfg.csrfHash || '';

    // State
    let ws = null;
    let audioCtx = null;
    let mediaStream = null;
    let workletNode = null;
    let fallbackScriptNode = null;
    let isListening = false;
    let sessionId = '';
    let scribeToken = '';
    let activeTrialId = 0;
    let autosaveTimer = null;
    let lastModelUsed = '';
    let lastLatencyMs = 0;
    let preConsultBrief = null;
    let liveNotesState = { chief_complaints: [], medical_history: [], drug_allergies: [], vitals: {}, examination_notes: '' };
    let finalSynthesis = null;
    let groundedRx = [];

    // Client-side VAD parameters
    const VAD_THRESHOLD = 0.012;
    const HANGOVER_MS = 950;
    const PRE_ROLL_MAX = 3; // 300ms pre-roll (3 x 100ms chunks)
    let isSpeaking = false;
    let lastSpeechTs = 0;
    let preRollQueue = [];

    // DOM helpers
    const $ = (id) => document.getElementById(id);

    function setStatus(text, badgeClass) {
        const el = $('scribeStatusBadge');
        if (!el) return;
        el.textContent = text;
        el.className = 'badge ' + (badgeClass || 'bg-secondary');
    }

    function updateCsrf(data) {
        if (data && data.csrfName && data.csrfHash) {
            csrfName = data.csrfName;
            csrfHash = data.csrfHash;
        }
    }

    async function postJson(path, body) {
        const headers = { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' };
        if (csrfHash) {
            headers['X-CSRF-TOKEN'] = csrfHash;
        }
        const payload = Object.assign({}, body || {});
        if (csrfName && csrfHash) {
            payload[csrfName] = csrfHash;
        }
        const resp = await fetch(baseUrl + path, {
            method: 'POST',
            headers,
            credentials: 'same-origin',
            body: JSON.stringify(payload),
        });
        const data = await resp.json().catch(() => ({}));
        updateCsrf(data);
        if (!resp.ok || data.ok === false) {
            throw new Error(data.error || ('Request failed (HTTP ' + resp.status + ')'));
        }
        return data;
    }

    // Track manual doctor edits so AI NEVER overwrites user-edited fields
    function bindDirtyTracking() {
        document.querySelectorAll('[data-ai-field]').forEach((el) => {
            el.dataset.userEdited = 'false';
            el.addEventListener('input', () => {
                el.dataset.userEdited = 'true';
                const badge = document.querySelector('[data-ai-badge="' + el.dataset.aiField + '"]');
                if (badge) {
                    badge.textContent = 'Edited';
                    badge.className = 'badge bg-light text-dark border ms-1';
                }
            });
        });
    }

    function setFieldIfNotEdited(fieldKey, value, appendMode) {
        if (value === null || value === undefined) return;
        const val = String(value).trim();
        if (!val) return;

        const el = document.querySelector('[data-ai-field="' + fieldKey + '"]');
        if (!el) return;
        if (el.dataset.userEdited === 'true') {
            return; // Respect manual doctor edit
        }

        if (appendMode && el.value.trim() !== '') {
            const existing = el.value.trim();
            if (!existing.toLowerCase().includes(val.toLowerCase())) {
                el.value = existing + ', ' + val;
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

    function collectCurrentFormState() {
        const state = {};
        document.querySelectorAll('[data-ai-field]').forEach((el) => {
            state[el.dataset.aiField] = (el.value || '').trim();
        });
        return state;
    }

    function applyLivePatch(msg) {
        if (msg.latency_ms) {
            lastLatencyMs = msg.latency_ms;
            const latEl = $('scribeLatencyBadge');
            if (latEl) latEl.textContent = 'Live: ' + msg.latency_ms + ' ms';
        }
        if (msg.model) lastModelUsed = msg.model;

        if (msg.full_transcript && $('scribeTranscript')) {
            $('scribeTranscript').value = msg.full_transcript;
        }

        const patch = msg.patch || {};
        if (Array.isArray(patch.chief_complaints) && patch.chief_complaints.length) {
            patch.chief_complaints.forEach((c) => {
                if (!liveNotesState.chief_complaints.includes(c)) liveNotesState.chief_complaints.push(c);
            });
            setFieldIfNotEdited('chief_complaints', patch.chief_complaints.join(', '), true);
        }

        const hist = patch.history_allergies || {};
        if (Array.isArray(hist.medical_history) && hist.medical_history.length) {
            setFieldIfNotEdited('past_medical_history', hist.medical_history.join(', '), true);
        }
        if (Array.isArray(hist.drug_allergies) && hist.drug_allergies.length) {
            setFieldIfNotEdited('drug_allergy_details', hist.drug_allergies.join(', '), true);
            setFieldIfNotEdited('drug_allergy_status', 'Known', false);
        } else if (hist.allergy_status) {
            setFieldIfNotEdited('drug_allergy_status', hist.allergy_status, false);
        }

        if (patch.examination_notes) {
            setFieldIfNotEdited('finding_examinations', patch.examination_notes, true);
        }

        const vit = patch.vitals || {};
        Object.keys(vit).forEach((k) => {
            if (vit[k] !== null && vit[k] !== undefined && String(vit[k]).trim() !== '') {
                liveNotesState.vitals[k] = String(vit[k]).trim();
                setFieldIfNotEdited('vital_' + k, vit[k], false);
            }
        });
    }

    function escapeHtml(str) {
        return String(str || '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;');
    }

    function renderPreConsultBrief(brief) {
        preConsultBrief = brief;
        const box = $('preConsultBriefBox');
        if (!box || !brief) return;
        let html = '';
        if (brief.headline) {
            html += '<div class="fw-semibold text-primary mb-1">' + escapeHtml(brief.headline) + '</div>';
        }
        if (Array.isArray(brief.bullets) && brief.bullets.length) {
            html += '<ul class="mb-1 ps-3 small">';
            brief.bullets.forEach((b) => { html += '<li>' + escapeHtml(b) + '</li>'; });
            html += '</ul>';
        }
        if (Array.isArray(brief.alerts) && brief.alerts.length) {
            html += '<div class="alert alert-danger py-1 px-2 mb-0 small mt-1"><strong>Alerts:</strong> ' +
                brief.alerts.map(escapeHtml).join(' | ') + '</div>';
        }
        box.innerHTML = html || '<span class="text-muted small">No prior clinical summary available.</span>';
    }

    function renderSynthesisAndGroundedRx(synthesis, grounded) {
        finalSynthesis = synthesis || {};
        groundedRx = Array.isArray(grounded) ? grounded : [];

        // Fill top-level fields if not manually edited
        setFieldIfNotEdited('chief_complaints', synthesis.chief_complaints, false);
        setFieldIfNotEdited('past_medical_history', synthesis.past_medical_history, false);
        setFieldIfNotEdited('finding_examinations', synthesis.finding_examinations, false);
        setFieldIfNotEdited('drug_allergy_status', synthesis.drug_allergy_status, false);
        setFieldIfNotEdited('drug_allergy_details', synthesis.drug_allergy_details, false);

        if ($('aiClinicalSummary')) {
            $('aiClinicalSummary').textContent = synthesis.clinical_summary || '—';
        }

        // Provisional Diagnosis + ICD-10
        const dxBox = $('aiDiagnosisList');
        if (dxBox) {
            const dxList = Array.isArray(synthesis.provisional_diagnosis) ? synthesis.provisional_diagnosis : [];
            dxBox.innerHTML = dxList.length
                ? dxList.map((d) => '<span class="badge bg-primary-subtle text-primary-emphasis border border-primary-subtle me-1 mb-1">' +
                    escapeHtml(d.name) + (d.icd10 ? ' <code>[' + escapeHtml(d.icd10) + ']</code>' : '') + '</span>').join('')
                : '<span class="text-muted small">None extracted</span>';
        }

        // Investigations
        const invBox = $('aiInvestigationsList');
        if (invBox) {
            const invList = Array.isArray(synthesis.investigations) ? synthesis.investigations : [];
            invBox.innerHTML = invList.length
                ? invList.map((i) => '<span class="badge bg-secondary-subtle text-secondary-emphasis me-1 mb-1">' + escapeHtml(i) + '</span>').join('')
                : '<span class="text-muted small">None suggested</span>';
        }

        // Advice & Next Visit
        const advBox = $('aiAdviceList');
        if (advBox) {
            const adv = Array.isArray(synthesis.advice) ? synthesis.advice : [];
            let html = adv.length ? '<ul class="mb-1 ps-3 small">' + adv.map((a) => '<li>' + escapeHtml(a) + '</li>').join('') + '</ul>' : '<span class="text-muted small">—</span>';
            if (synthesis.next_visit) {
                html += '<div class="small mt-1"><strong>Next Visit:</strong> ' + escapeHtml(synthesis.next_visit) + '</div>';
            }
            advBox.innerHTML = html;
        }

        // Safety Alerts
        const alertBox = $('aiSafetyAlerts');
        if (alertBox) {
            const alerts = Array.isArray(synthesis.safety_alerts) ? synthesis.safety_alerts : [];
            if (alerts.length) {
                alertBox.classList.remove('d-none');
                alertBox.innerHTML = '<strong>Clinical Safety Alerts:</strong><ul class="mb-0 ps-3">' +
                    alerts.map((a) => '<li>' + escapeHtml(a) + '</li>').join('') + '</ul>';
            } else {
                alertBox.classList.add('d-none');
            }
        }

        // Grounded Rx Table
        const tbody = $('groundedRxBody');
        if (tbody) {
            if (!groundedRx.length) {
                tbody.innerHTML = '<tr><td colspan="6" class="text-muted text-center small">No medicines extracted from consultation.</td></tr>';
            } else {
                tbody.innerHTML = groundedRx.map((row, idx) => {
                    const ai = row.ai_candidate || {};
                    const st = row.status || 'unmatched';
                    const matched = row.matched_item || null;
                    const alts = Array.isArray(row.alternatives) ? row.alternatives : [];

                    let badge = '<span class="badge bg-danger">Unmatched</span>';
                    if (st === 'matched') badge = '<span class="badge bg-success">Matched</span>';
                    else if (st === 'ambiguous') badge = '<span class="badge bg-warning text-dark">Select Brand</span>';

                    const srcTag = (ai.source_type === 'ai_suggested')
                        ? '<div class="mt-1"><span class="badge bg-primary-subtle text-primary-emphasis border border-primary-subtle">AI Salt Draft</span></div>'
                        : '<div class="mt-1"><span class="badge bg-secondary-subtle text-secondary-emphasis">Doctor Spoken</span></div>';

                    let masterCell = '<span class="text-danger small">Not in Hospital Medicine Master (Blocked)</span>';
                    if (st === 'matched' && matched) {
                        const usedTag = (matched.usage_count > 0)
                            ? ' <span class="badge bg-info-subtle text-info-emphasis border border-info-subtle">★ Used ' + matched.usage_count + 'x</span>'
                            : '';
                        masterCell = '<div class="fw-semibold">' + escapeHtml(matched.item_name) + ' <span class="badge bg-light text-dark border">' + escapeHtml(matched.formulation) + '</span>' + usedTag + '</div>' +
                            '<div class="text-muted small">ID #' + escapeHtml(matched.med_id) + ' | Salt: ' + escapeHtml(matched.genericname || '') + ' (' + escapeHtml(matched.source) + ')</div>';
                    } else if (st === 'ambiguous' && alts.length) {
                        const opts = alts.map((a, aIdx) =>
                            '<option value="' + aIdx + '">' + escapeHtml(a.item_name) + ' [' + escapeHtml(a.formulation) + '] — ' + escapeHtml(a.genericname || '') + (a.usage_count > 0 ? ' (★ Used ' + a.usage_count + 'x)' : '') + ' (#' + a.med_id + ')</option>'
                        ).join('');
                        masterCell = '<select class="form-select form-select-sm grounded-alt-select" data-rx-idx="' + idx + '">' + opts + '</select>';
                    }

                    const drugTitle = ai.brand_hint || (ai.salt_hint ? (ai.salt_hint + (ai.strength_hint ? ' ' + ai.strength_hint : '')) : ai.spoken_text);
                    const subNote = ai.indication || (ai.salt_hint ? (ai.salt_hint + ' ' + (ai.strength_hint || '')) : '');

                    return '<tr>' +
                        '<td>' + badge + srcTag + '</td>' +
                        '<td><div class="fw-semibold">' + escapeHtml(drugTitle) + '</div><div class="text-muted small">' + escapeHtml(subNote) + '</div></td>' +
                        '<td>' + masterCell + '</td>' +
                        '<td>' + escapeHtml(ai.dosage || (matched && matched.default_dosage) || '—') + '</td>' +
                        '<td>' + escapeHtml([ai.frequency, ai.when].filter(Boolean).join(' • ') || '—') + '</td>' +
                        '<td>' + escapeHtml(ai.duration || '—') + (ai.remark ? '<div class="text-muted small">' + escapeHtml(ai.remark) + '</div>' : '') + '</td>' +
                        '</tr>';
                }).join('');

                tbody.querySelectorAll('.grounded-alt-select').forEach((sel) => {
                    sel.addEventListener('change', (e) => {
                        const rxIdx = parseInt(e.target.dataset.rxIdx, 10);
                        const altIdx = parseInt(e.target.value, 10);
                        if (groundedRx[rxIdx] && groundedRx[rxIdx].alternatives && groundedRx[rxIdx].alternatives[altIdx]) {
                            groundedRx[rxIdx].matched_item = groundedRx[rxIdx].alternatives[altIdx];
                            groundedRx[rxIdx].status = 'matched';
                        }
                    });
                });
            }
        }

        if ($('btnSaveTrial')) $('btnSaveTrial').disabled = false;
        scheduleAutosave('synthesized');
    }

    function scheduleAutosave(statusVal) {
        if (autosaveTimer) clearTimeout(autosaveTimer);
        autosaveTimer = setTimeout(async () => {
            try {
                const res = await postJson('/opd-ai/api/autosave/' + opdId, {
                    trial_id: activeTrialId,
                    session_id: sessionId,
                    mode: 'beta_shadow',
                    status: statusVal || 'in_progress',
                    source_screen: 'beta_page',
                    language_hint: ($('scribeLanguage') && $('scribeLanguage').value) || 'hi-en',
                    pre_consult_brief: preConsultBrief,
                    transcript_text: ($('scribeTranscript') && $('scribeTranscript').value) || '',
                    ai_live_notes: collectCurrentFormState(),
                    ai_final_synthesis: finalSynthesis || {},
                    grounded_rx: groundedRx || [],
                    model_used: lastModelUsed,
                    latency_ms: lastLatencyMs,
                });
                if (res.trial_id) activeTrialId = res.trial_id;
            } catch (e) {}
        }, 1800);
    }

    function restoreSavedTrial() {
        const s = cfg.savedTrial;
        if (!s || !s.trial_id) return;
        activeTrialId = s.trial_id;
        sessionId = s.session_id || '';
        lastModelUsed = s.model_used || '';
        lastLatencyMs = s.latency_ms || 0;
        if (s.pre_consult_brief) renderPreConsultBrief(s.pre_consult_brief);
        if (s.transcript_text && $('scribeTranscript')) $('scribeTranscript').value = s.transcript_text;
        if (s.ai_final_synthesis && Object.keys(s.ai_final_synthesis).length) {
            renderSynthesisAndGroundedRx(s.ai_final_synthesis, s.grounded_rx || []);
        }
        setStatus('Session #' + activeTrialId + ' Restored', 'bg-info text-dark');
    }

    async function groundRxCandidates(rxCandidates) {
        if (!Array.isArray(rxCandidates) || !rxCandidates.length) {
            return [];
        }
        const res = await postJson('/opd-ai/api/ground-medicines', { rx_candidates: rxCandidates });
        return res.grounded || [];
    }

    function handlePcmChunk(pcmBuffer, rms) {
        if (!isListening || !ws || ws.readyState !== WebSocket.OPEN) return;
        const meter = $('vadLevelBar');
        if (meter) {
            const pct = Math.min(100, Math.round(rms * 450));
            meter.style.width = pct + '%';
            meter.className = 'progress-bar ' + (rms >= VAD_THRESHOLD ? 'bg-success' : 'bg-secondary');
        }

        const now = Date.now();
        if (rms >= VAD_THRESHOLD) {
            if (!isSpeaking) {
                isSpeaking = true;
                while (preRollQueue.length) {
                    ws.send(preRollQueue.shift());
                }
            }
            lastSpeechTs = now;
            ws.send(pcmBuffer);
        } else {
            if (isSpeaking) {
                ws.send(pcmBuffer);
                if (now - lastSpeechTs >= HANGOVER_MS) {
                    isSpeaking = false;
                    ws.send(JSON.stringify({ type: 'utterance_end' }));
                }
            } else {
                preRollQueue.push(pcmBuffer);
                if (preRollQueue.length > PRE_ROLL_MAX) {
                    preRollQueue.shift();
                }
            }
        }
    }

    function attachScriptProcessorFallback(ctx, srcNode) {
        const processor = ctx.createScriptProcessor(4096, 1, 1);
        const inputRate = ctx.sampleRate || 48000;
        const targetRate = 16000;
        const ratio = inputRate / targetRate;
        const acc = [];
        const chunkSamples = 1600; // 100ms @ 16kHz

        processor.onaudioprocess = (e) => {
            if (!isListening) return;
            const ch = e.inputBuffer.getChannelData(0);
            if (ratio <= 1.001) {
                for (let i = 0; i < ch.length; i++) acc.push(ch[i]);
            } else {
                const outLen = Math.floor(ch.length / ratio);
                for (let i = 0; i < outLen; i++) {
                    const idx = i * ratio;
                    const i0 = Math.floor(idx);
                    const i1 = Math.min(i0 + 1, ch.length - 1);
                    const frac = idx - i0;
                    acc.push(ch[i0] * (1 - frac) + ch[i1] * frac);
                }
            }
            while (acc.length >= chunkSamples) {
                const slice = acc.splice(0, chunkSamples);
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

    async function startListening() {
        if (isListening) return;
        let step = 'session';
        try {
            setStatus('Connecting...', 'bg-warning text-dark');
            const langHint = ($('scribeLanguage') && $('scribeLanguage').value) || 'hi-en';
            const sess = await postJson('/opd-ai/api/session/' + opdId, {
                language_hint: langHint,
                include_pre_consult_brief: !preConsultBrief,
            });

            sessionId = sess.session_id || '';
            scribeToken = sess.scribe_token || '';
            if (sess.pre_consult_brief) {
                renderPreConsultBrief(sess.pre_consult_brief);
            }

            if (!sess.ws_url) {
                throw new Error('AI Gateway did not return a WebSocket URL.');
            }

            // Open Mic (requires HTTPS or localhost)
            step = 'microphone';
            if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
                throw new Error('Microphone API unavailable. Ensure HMS is opened over HTTPS (or localhost).');
            }
            mediaStream = await navigator.mediaDevices.getUserMedia({
                audio: { echoCancellation: true, noiseSuppression: true, autoGainControl: true, channelCount: 1 },
            });

            step = 'audio_context';
            audioCtx = new (window.AudioContext || window.webkitAudioContext)();
            if (audioCtx.state === 'suspended') {
                await audioCtx.resume();
            }
            const src = audioCtx.createMediaStreamSource(mediaStream);

            // Try AudioWorklet first; seamlessly fall back to ScriptProcessorNode (e.g. Firefox/older browsers)
            let workletReady = false;
            if (audioCtx.audioWorklet && typeof AudioWorkletNode !== 'undefined') {
                try {
                    await audioCtx.audioWorklet.addModule(workletUrl);
                    workletNode = new AudioWorkletNode(audioCtx, 'opd-scribe-audio-processor', {
                        processorOptions: { targetSampleRate: 16000 },
                    });
                    src.connect(workletNode);
                    workletNode.port.onmessage = (evt) => {
                        handlePcmChunk(evt.data.pcm, evt.data.rms);
                    };
                    workletReady = true;
                } catch (wErr) {
                    console.warn('AudioWorklet unavailable, using ScriptProcessor fallback:', wErr);
                }
            }
            if (!workletReady) {
                attachScriptProcessorFallback(audioCtx, src);
            }

            // Open WSS to EAtria_AI_Gateway
            step = 'websocket';
            ws = new WebSocket(sess.ws_url);
            ws.binaryType = 'arraybuffer';

            ws.onopen = () => {
                isListening = true;
                setStatus('Listening (Live VAD)', 'bg-success');
                if ($('btnStartListen')) $('btnStartListen').disabled = true;
                if ($('btnStopListen')) $('btnStopListen').disabled = false;
                ws.send(JSON.stringify({
                    type: 'config',
                    sample_rate: 16000,
                    language_hint: langHint,
                    patient_context: patientContext,
                }));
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
                    if (msg.full_transcript && $('scribeTranscript')) {
                        $('scribeTranscript').value = msg.full_transcript;
                    }
                    setStatus('Grounding Medicines...', 'bg-info text-dark');
                    try {
                        const grounded = await groundRxCandidates((msg.synthesis && msg.synthesis.rx_candidates) || []);
                        renderSynthesisAndGroundedRx(msg.synthesis, grounded);
                        setStatus('Synthesis Ready (Beta)', 'bg-primary');
                    } catch (gErr) {
                        setStatus('Ground Error: ' + (gErr.message || gErr.name || gErr), 'bg-danger');
                    }
                } else if (msg.type === 'error') {
                    setStatus('AI Error: ' + (msg.message || 'Unknown'), 'bg-danger');
                }
            };

            ws.onerror = () => {
                setStatus('WSS Connection Error', 'bg-danger');
            };

            ws.onclose = () => {
                stopAudioHardware();
                if (isListening) {
                    isListening = false;
                    setStatus('Disconnected', 'bg-secondary');
                    if ($('btnStartListen')) $('btnStartListen').disabled = false;
                    if ($('btnStopListen')) $('btnStopListen').disabled = true;
                }
            };
        } catch (err) {
            stopAudioHardware();
            const errMsg = (err && (err.message || err.name)) ? ((err.name ? err.name + ': ' : '') + (err.message || '')) : String(err || 'Unknown error');
            console.error('OPD AI Scribe start failed at step=' + step, err);
            setStatus('Error (' + step + ')', 'bg-danger');
            alert('Unable to start Live AI Scribe [' + step + ']: ' + errMsg);
        }
    }

    function stopAudioHardware() {
        try { if (workletNode) workletNode.disconnect(); } catch (e) {}
        try { if (fallbackScriptNode) fallbackScriptNode.disconnect(); } catch (e) {}
        try { if (audioCtx) audioCtx.close(); } catch (e) {}
        try { if (mediaStream) mediaStream.getTracks().forEach((t) => t.stop()); } catch (e) {}
        workletNode = null;
        fallbackScriptNode = null;
        audioCtx = null;
        mediaStream = null;
        isSpeaking = false;
        preRollQueue = [];
    }

    function stopListening() {
        isListening = false;
        stopAudioHardware();
        if (ws && ws.readyState === WebSocket.OPEN) {
            ws.send(JSON.stringify({ type: 'utterance_end' }));
        }
        setStatus('Paused (Ready to Finalize)', 'bg-secondary');
        if ($('btnStartListen')) $('btnStartListen').disabled = false;
        if ($('btnStopListen')) $('btnStopListen').disabled = true;
    }

    async function finalizeAndSynthesize() {
        const transcriptVal = ($('scribeTranscript') && $('scribeTranscript').value.trim()) || '';
        const formState = collectCurrentFormState();

        if (isListening) {
            stopListening();
        }

        setStatus('Synthesizing Clinical Conclusion & Rx...', 'bg-warning text-dark');

        // Use live WSS if open, else clean REST fallback (works even for pasted/typed transcript trials!)
        if (ws && ws.readyState === WebSocket.OPEN) {
            ws.send(JSON.stringify({
                type: 'finalize',
                transcript_override: transcriptVal,
                current_form_state: formState,
            }));
            return;
        }

        try {
            const res = await postJson('/opd-ai/api/finalize/' + opdId, {
                transcript: transcriptVal,
                current_form_state: formState,
            });
            lastModelUsed = res.model || lastModelUsed;
            lastLatencyMs = res.latency_ms || lastLatencyMs;
            renderSynthesisAndGroundedRx(res.synthesis || {}, res.grounded_rx || []);
            setStatus('Synthesis Ready (Beta)', 'bg-primary');
        } catch (err) {
            setStatus('Finalize Failed', 'bg-danger');
            alert('Final synthesis failed: ' + err.message);
        }
    }

    async function saveBetaTrial() {
        try {
            setStatus('Saving Beta Trial Log...', 'bg-info text-dark');
            const ratingEl = $('trialDoctorRating');
            const feedbackEl = $('trialDoctorFeedback');
            const res = await postJson('/opd-ai/api/save-trial/' + opdId, {
                trial_id: activeTrialId,
                session_id: sessionId,
                language_hint: ($('scribeLanguage') && $('scribeLanguage').value) || 'hi-en',
                pre_consult_brief: preConsultBrief,
                transcript_text: ($('scribeTranscript') && $('scribeTranscript').value) || '',
                ai_live_notes: collectCurrentFormState(),
                ai_final_synthesis: finalSynthesis || {},
                grounded_rx: groundedRx || [],
                model_used: lastModelUsed,
                latency_ms: lastLatencyMs,
                doctor_rating: ratingEl ? parseInt(ratingEl.value || '0', 10) : 0,
                doctor_feedback: feedbackEl ? feedbackEl.value.trim() : '',
            });
            setStatus('Trial #' + res.trial_id + ' Saved', 'bg-success');
            const out = $('trialSaveResult');
            if (out) {
                out.innerHTML = '<div class="alert alert-success py-2 px-3 mb-0 small">' +
                    escapeHtml(res.message) +
                    ' <a href="' + escapeHtml(res.compare_url) + '" target="_blank" class="fw-bold ms-2">Open Side-by-Side Comparison →</a></div>';
            }
        } catch (err) {
            setStatus('Save Error', 'bg-danger');
            alert('Failed to save trial log: ' + err.message);
        }
    }

    async function loadPreConsultBrief() {
        const btn = $('btnLoadBrief');
        if (btn) btn.disabled = true;
        try {
            const res = await postJson('/opd-ai/api/pre-consult-brief/' + opdId, {});
            renderPreConsultBrief(res.brief || {});
        } catch (err) {
            if ($('preConsultBriefBox')) {
                $('preConsultBriefBox').innerHTML = '<span class="text-danger small">' + escapeHtml(err.message) + '</span>';
            }
        } finally {
            if (btn) btn.disabled = false;
        }
    }

    document.addEventListener('DOMContentLoaded', () => {
        bindDirtyTracking();
        restoreSavedTrial();
        if ($('btnStartListen')) $('btnStartListen').addEventListener('click', startListening);
        if ($('btnStopListen')) $('btnStopListen').addEventListener('click', stopListening);
        if ($('btnFinalize')) $('btnFinalize').addEventListener('click', finalizeAndSynthesize);
        if ($('btnSaveTrial')) $('btnSaveTrial').addEventListener('click', saveBetaTrial);
        if ($('btnLoadBrief')) $('btnLoadBrief').addEventListener('click', loadPreConsultBrief);
    });
})();
