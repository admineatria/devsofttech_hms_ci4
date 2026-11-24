# NABH Chapter 10 (IMS.1 – IMS.6) HMIS Implementation & AI Reference Guide

**Repository:** `HMS_CI4_OLD` (CodeIgniter 4)  
**Standard:** NABH Accreditation Standards — Chapter 10: Information Management System (`IMS.1` – `IMS.6`)  
**Commits:**
- Phase 1 (CORE Compliance): `e769059`
- Phase 2 (Clinical Continuity, MLC, MCCD, ROI, MIS, Break-Glass): `11c1da4`
- Phase 3 (AI Compliance Assistants & Guardrail Layer): `668154f`

---

## 1. Architecture Overview (For Developers & AI Agents)

All NABH / MRD (IMS) governance screens are consolidated in:
- **Controller:** `app/Controllers/NabhIms.php`
- **Routes:** `app/Config/Routes.php` under `$routes->group('nabh-ims', ...)`
- **Sidebar Menu:** `app/Views/partials/sidebar.php` under **Reports → NABH / MRD (IMS)**
- **Header Shortcut:** `app/Views/partials/header.php` (red ⚡ **24×7 Emergency Break-Glass** icon)
- **Global Shell Scripts:** `app/Views/welcome_message.php` (Idle Auto Log-off modal + Global IMS.2e Error-Prone Abbreviation Guard)
- **Views:** `app/Views/nabh/*.php`
- **AI Guardrail Service:** `app/Libraries/NabhAiGuardrailService.php`
- **Tamper-Evident Audit Service:** `app/Libraries/ClinicalAuditTrail.php`

### Hard Rules (Never Violate When Extending)
1. **Patient Name Column:** Always use `patient_master.p_fname`. Never select or reference `patient_master.p_lname` (dropped column).
2. **Audit Immutability:** `clinical_audit_trail` is append-only with SHA-256 hash verification (`ClinicalAuditTrail::verifyRowHash()`). Never mutate or delete rows.
3. **MLC / Permanent Protection:** Never allow destruction proposals for `MLC` or any `nabh_retention_policies` row where `is_permanent = 1`.
4. **WHO MCCD Rule (IMS.3e):** Always block modes of dying (`cardiac arrest`, `respiratory arrest`, `cardiopulmonary arrest`, `asystole`, `heart stopped`, `natural death`, `old age`) as cause of death in `NabhIms::death_cert_save()`.
5. **AI Section C Guardrails (Phase 3):**
   - Every AI output MUST carry `NabhAiGuardrailService::DRAFT_BANNER` (`DRAFT-ONLY`).
   - AI assistants MUST NEVER auto-save or mutate clinical tables.
   - Mask PII (`maskPii()`) before external LLM transmission or analytics.
   - Log every invocation to `ai_audit_logs` AND `clinical_audit_trail` (`nabh_ai_assistant`).
6. **SPA Event Namespacing:** Because `load_form()` injects views into `#main` without a full page reload, all delegated jQuery listeners in `app/Views/nabh/*.php` MUST use `.off('event.namespace').on('event.namespace', ...)` to prevent duplicate firing and CSRF mismatches.

---

## 2. Database Migrations & Tables

Run `php spark migrate` on deployment (all tables are also idempotently auto-ensured on first visit via `ensureImsTables()`, `ensurePhase2Tables()`, and `ensurePhase3Tables()`):

| Migration | Tables Created / Altered |
|---|---|
| `2026-11-24-000001_CreateNabhImsCoreTables.php` | `clinical_record_access_log`, `clinical_audit_trail.reason`, `nabh_missing_sheet_notes`, `nabh_controlled_documents`, `nabh_retention_policies`, `nabh_destruction_requests`, `nabh_mr_audits`, `nabh_mr_audit_items`, `nabh_capa_actions`, `nabh_it_backup_logs`, `nabh_it_assets_maintenance` |
| `2026-11-24-000002_CreateNabhImsPhase2Tables.php` | `mlc_records`, `ipd_transfers`, `ipd_death_certificates`, `nabh_abbreviations`, `mrd_roi_requests`, `mrd_file_tracer`, `statutory_reports_log` |
| `2026-11-24-000003_CreateNabhAiAuditLogsTable.php` | `ai_audit_logs` |

---

## 3. Complete Route & Module Map

| Phase | Module | NABH Ref | Route (`GET`) | Key `POST` / Print Endpoints |
|---|---|---|---|---|
| **P1-S1** | Audit Trail & Access Log | IMS.4a, 4b | `/nabh-ims/audit-trail` | `/nabh-ims/audit-trail/verify` (SHA-256 scan) |
| **P1-S1** | Idle Auto Log-off | IMS.4a | `/setting/admin/hospital-profile` | `HMS_IDLE_LOGOFF_MINUTES` (default `20` min) |
| **P1-S2** | UHID Complete Record | IMS.2a, 2b | `/nabh-ims/patient-record`, `/patient-record/{id}` | `/patient-record/search`, `/patient-record/missing-sheet` |
| **P1-S3** | Document Control Register | IMS.5a | `/nabh-ims/document-control` | `/document-control/save`, `/document-control/status` |
| **P1-S4** | Retention & Destruction | IMS.5b–d | `/nabh-ims/retention` | `/retention/policy-save`, `/propose`, `/approve`, `/complete` |
| **P1-S5** | MR Audit & CAPA | IMS.6a–e | `/nabh-ims/mr-audit` | `/mr-audit/create-sample`, `/items/{id}`, `/item-save`, `/capa-save`, `/capa-update` |
| **P1-S6** | IT Backup & Downtime | IMS.4c, 1b | `/nabh-ims/it-readiness` | `/it-readiness/backup-save`, `/asset-save`, `/downtime-form/{opd\|ipd}` |
| **P2-S1** | MLC Register | IMS.2b, 4d | `/nabh-ims/mlc-register` | `/mlc-register/save`, `/mlc-register/print/{id}` |
| **P2-S2** | Transfers & WHO MCCD | IMS.3c, 3e | `/nabh-ims/transfer-death` | `/transfer-save`, `/transfer-print/{id}`, `/death-save`, `/death-print/{id}` |
| **P2-S3** | Abbreviations Guard | IMS.2e | `/nabh-ims/abbreviations` | `/abbreviations/save`, `/abbreviations/toggle` |
| **P2-S4** | ROI / RTI & File Tracer | IMS.4a, 4e | `/nabh-ims/mrd-desk` | `/roi-save`, `/roi-decide`, `/tracer-issue`, `/tracer-return` |
| **P2-S5** | MIS & Statutory Registers | IMS.1a, 1d, 1e | `/nabh-ims/mis-statutory` | `/mis-statutory/save`, `/mis-statutory/submit` |
| **P2-S6** | Break-Glass & Timeliness | IMS.2d, 3f | `/nabh-ims/break-glass` | `/break-glass/search`, `/break-glass/access` |
| **P3** | AI NABH Assistants | Section C | `/nabh-ims/ai-assistants` | `/ai-assistants/run` |

---

## 4. Extending AI Assistants With an External LLM

`app/Libraries/NabhAiGuardrailService.php` currently runs a zero-failure local clinical rule engine (`engine_mode = 'rule_engine'`) so all 5 assistants work offline and without external API keys. To optionally connect an LLM endpoint from `Setting/AiSettings` (`DIAGNOSIS_AI_SERVER_URL` + `DIAGNOSIS_AI_PARSE_TOKEN`):
1. Always pass user/clinical text through `$this->maskPii()` BEFORE making any outbound HTTP call.
2. Keep the local deterministic checks (e.g., WHO MCCD arrest blocking, ISMP Do-Not-Use regexes, UHID database counts) as the authoritative grounding input.
3. Wrap the returned text in `self::DRAFT_BANNER` and log `engine_mode = 'ai_llm'` to `ai_audit_logs`.
