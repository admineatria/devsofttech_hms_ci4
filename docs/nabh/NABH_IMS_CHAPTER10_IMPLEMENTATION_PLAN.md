# NABH Chapter 10 (IMS.1 – IMS.6) HMIS Gap Analysis & Implementation Plan

**Reference Standard:** NABH Accreditation Standards Guidebook for Small Healthcare Organizations (3rd Ed., Aug 2022) — Chapter 10: Information Management System (IMS).  
**Target Codebase:** `HMS_CI4_OLD` (CodeIgniter 4 HMS)  
**Status:** Saved for Review & Study (No code changes applied yet)

---

## 1. Current Codebase Gap Analysis (19 HMIS Requirements)

Legend: ✅ **Already Built** | 🟡 **Partially Built (Needs Enhancement)** | ❌ **Not Built Yet**

| # | Requirement | NABH Ref | Level | Current Status in HMS | What Exists vs. What Is Missing |
|---|---|---|---|---|---|
| 1 | **Unique Patient ID (UHID) & Consolidated View** | IMS.2a | **CORE** | 🟡 Partial | `patient_master.p_code` UHID exists on OPD/IPD/Lab/Billing. Missing a single **consolidated chronological clinical view per UHID** across OPD, IPD, Lab, Radiology, Consents, and Scans. |
| 2 | **RBAC, Auto Log-off & Copy/Export Control** | IMS.4a, 3f | **CORE** | 🟡 Partial | `app/Libraries/RoleRegistry.php` & `app/Controllers/Setting/RoleManagement.php` exist; PHP session expiration is 2 hours (`7200s`). Missing **configurable idle auto log-off** (e.g. 15 min with countdown), **export/copy restriction** by role, and **record view/access audit log**. |
| 3 | **Tamper-Evident Audit Trail & Correction Policy** | IMS.4b, 2c, 2d | **CORE** | 🟡 Partial | `app/Libraries/ClinicalAuditTrail.php` with SHA-256 hash exists, but is only wired to OPD Rx & IPD OT. Missing coverage for **IPD clinical/discharge/nursing/lab/radiology**, mandatory **amendment reason**, and an **Audit Trail Viewer & Integrity Check UI**. |
| 4 | **Auto Timestamp, Author ID & >1 Hr Alert** | IMS.2c, 2d | Commit | 🟡 Partial | System timestamps exist on most tables. Missing standardized **Author Name + Employee Code / Stamp** on all clinical entries/prints and **>1 hour late-entry flag/alert** after assessment/procedure. |
| 5 | **Mandatory Clinical Field Checks** | IMS.2b, 3a–e | **CORE** / Commit | 🟡 Partial | 13 NABH IPD consent forms & discharge checklist exist (`Report::nabh_audit_report`). Missing hard/soft validation gates on admission reason, plan of care, transfer details, and death cause, plus **missing-sheet note** in IPD record. |
| 6 | **ICD-10 / SNOMED CT Coding + MRD Workflow** | IMS.3a | Commit | ✅ Built (🟡 MRD Queue) | SNOMED CT (`CsnotkTerminologyService.php`), ICD-10 lookup in `Ipd_discharge.php`, and `AbdmCodingPanel.php` exist. Extend coding panel to cover **IPD discharge ICD-10 MRD verification queue**. |
| 7 | **Approved Abbreviations & Error-Prone Guard** | IMS.2e | Commit | ❌ Missing | No approved abbreviation master or prescription-time warning/blocker for error-prone medication abbreviations (`U`, `IU`, `QD`, `QOD`, `MS`, trailing zeros `5.0`, naked decimals `.5`). |
| 8 | **Transfer Form & WHO Death Certificate (MCCD)** | IMS.3c, 3e | Commit | ❌ Missing | No structured Inter-Hospital Transfer record (date, reason, receiving hospital, pre-transfer clinical condition, patient-request flag) and no **WHO/RGI MCCD Cause-of-Death Form (4/4A)** blocking cardiac/respiratory arrest as cause. |
| 9 | **MLC Flag, Mandatory Fields & Extra Access Lock** | IMS.2b, 4d | **CORE** / Commit | ❌ Missing | Only an ABDM label reference exists in `AbdmGateway.php`. No `is_mlc` flag, MLC register fields (MLC No., Police Station, Brought By, Police Intimation), restricted MLC access gate, or legal-hold protection. |
| 10 | **Consent Management (Treatment & Disclosure)** | IMS.4d | Commit | ✅ Built | 13 statutory NABH consent templates (`NABH-IPD-01` to `13`, including `NABH-IPD-13` Release of Information), digital scan archiving (`nabh_ipd_scans`), and ABDM consent workflows exist. |
| 11 | **Release of Information (ROI / RTI) Register** | IMS.4e | Commit | ❌ Missing | No register/workflow for patient, physician, agency, or RTI requests, consent/authority verification, licensed-clinician denial reason, or release tracking. |
| 12 | **MRD Physical File Tracer Card / Movement Log** | IMS.4a | **CORE** | ❌ Missing | No physical file tracking / tracer card log (file issued to, department, purpose, issued/returned timestamps, overdue file alerts). |
| 13 | **Backup, DR, IT Maintenance & Downtime SOP** | IMS.1b, 4c | **CORE** | 🟡 Partial | `SystemOps.php` monitors CPU/RAM/Disk/Services/Updates. Missing **scheduled DB backup & restore-test log**, **IT asset/licence/antivirus maintenance register**, and **downtime forms + back-entry mode** (preserving original clinical timestamps). |
| 14 | **Statutory Reporting (Birth/Death/IDSP/HvPI/PvPI)** | IMS.1d | Commit | ❌ Missing | No dedicated Birth/Death statutory register, Notifiable Disease (IDSP) reporting log, Haemovigilance (HvPI), or Pharmacovigilance (PvPI) adverse event registers with due-date tracking. |
| 15 | **MIS Dashboards & Stakeholder Info** | IMS.1a, 1e | **CORE** | 🟡 Partial | Individual reports exist (`ipd_census_report`, OPD totals, billing). Missing a **unified Management MIS Dashboard** (daily census, bed occupancy %, ALOS, deaths, period trends) and **Stakeholder Info / Circulars Board**. |
| 16 | **Document Control Register** | IMS.5a | **CORE** | ❌ Missing | No version-controlled register for Hospital Policies, SOPs, Forms & Formats (version, owner, approver, review schedule, overdue alerts, obsolete archive). |
| 17 | **Record Retention & Destruction Register** | IMS.5b–d | **CORE** | ❌ Missing | No retention policy config (OP/IP/MLC/Registers), due-for-destruction queue (auto-excluding MLC/legal hold), authority approval workflow, or destruction log. |
| 18 | **Medical Record Audit & CAPA Module** | IMS.6a–e | **CORE** | 🟡 Partial | `Report::nabh_audit_report` checks basic missing fields. Missing **statistical random sampling** (active + discharged + deaths), **IMS.6 scoring checklist**, **reviewer assignment**, and **CAPA tracker** (owner, target date, closure evidence). |
| 19 | **24×7 Emergency Record Access** | IMS.3f | Commit | 🟡 Partial | Web HMS is 24×7 accessible with login. Missing a quick **"Break-Glass" / Emergency Patient Record Lookup** (with mandatory reason + instant audit alert) for authorized emergency clinicians. |

---

## 2. Recommended Phased Implementation Plan

### Phase 1 — NABH CORE Compliance (Highest Priority for Audit Pass)
Directly satisfies all **CORE** elements of IMS.1, IMS.2, IMS.4, IMS.5, and IMS.6.

1. **IMS.4a/4b — Security, Auto Log-off & Clinical Audit Governance**
   - Configurable **Idle Auto Log-off** (`HMS_IDLE_LOGOFF_MINUTES`, default 15–20 min) in Hospital Settings + global JS idle tracker with 60-second warning modal.
   - `clinical_record_access_log` table to log who viewed/printed/exported patient clinical records (with role-based block on bulk export for non-authorized roles).
   - Extend `ClinicalAuditTrail` to IPD admission, nursing notes, vitals, discharge summary, pathology, and radiology; require an **amendment reason** when editing finalized/signed records.
   - **Audit Trail & Integrity Viewer** under Admin/NABH menu with SHA-256 hash verification.
2. **IMS.2a/2b — Consolidated UHID Longitudinal Record View**
   - Unified **"Complete Medical Record (UHID)"** chronological view aggregating all OPD visits, IPD admissions, lab/radiology reports, consents, and uploaded scans in one place, plus a **Missing Sheet Note** log for hybrid physical/digital IPD files.
3. **IMS.5a — Document Control Register**
   - New module (`NabhDocumentControl` controller + `nabh_controlled_documents` & `nabh_document_versions` tables): manage Policies, SOPs, Forms, and Formats with version number, author, approver, effective date, next review date, overdue review highlights, and obsolete/archived status.
4. **IMS.5b–d — Record Retention & Destruction Register**
   - New module (`nabh_retention_policies` & `nabh_destruction_requests` tables): configurable retention periods (e.g., OP 3 yrs, IP 3–5 yrs, Pediatric up to 18 yrs, MLC indefinite/legal hold), auto-generated due-for-destruction list (excluding MLC & legal holds), authority approval workflow, and immutable destruction certificate/log.
5. **IMS.6a–e — Medical Record Audit (Random Sampling) & CAPA Module**
   - Enhance `nabh_audit_report` into a full **Medical Record Audit & CAPA** module (`nabh_mr_audits`, `nabh_mr_audit_items`, `nabh_capa_actions` tables):
     - Statistical sampling engine (simple / systematic random sample of active IPD, discharged IPD, and deaths).
     - Standard IMS.6 checklist scoring (Timeliness, Legibility, Completeness, Consent Forms, Final Diagnosis, Operative/Procedure Notes).
     - CAPA creation linked to deficiencies with responsible owner, due date, action taken, and closure verification.
6. **IMS.4c / IMS.1b — Backup, Restore Test & IT/Downtime Readiness Log**
   - Extend `SystemOps` with: DB backup status & manual/scheduled backup log, Restore Test verification log, IT Asset / Antivirus / Software Licence maintenance tracker, and printable Downtime Forms + Back-Entry timestamp flag.

---

### Phase 2 — Clinical Continuity, Medico-Legal & Statutory Registers (Commitment Elements)
Covers all high-visibility clinical and statutory documentation checked during NABH assessment.

1. **IMS.2b / IMS.4d — MLC (Medico-Legal Case) Management**
   - `is_mlc` flag + `mlc_records` table (MLC No., Police Station, Brought By, Incident Date/Time, Injury Summary, Police Intimation Sent, Legal Hold).
   - Enforce restricted access (authorized clinical/MRD roles only) and automatic exclusion from retention destruction.
2. **IMS.3c / IMS.3e — Inter-Hospital Transfer Form & WHO MCCD Death Certificate**
   - **Transfer Summary** (`ipd_transfers`): date/time, reason for transfer, receiving hospital, pre-transfer clinical condition & vitals, patient-request flag, signed by doctor.
   - **WHO/RGI Cause of Death Certificate (Form 4 / 4A)** (`ipd_death_certificates`): Part I (immediate, antecedent, underlying cause) & Part II, with **automatic validation blocking "cardiac arrest" / "respiratory arrest" as primary cause of death**.
3. **IMS.2e — Approved Abbreviation Master & Error-Prone Guard**
   - `nabh_abbreviations` master table (seeded with hospital-approved abbreviations + ISMP/NABH Do-Not-Use list).
   - Live client/server warning in OPD & IPD medication entry when error-prone abbreviations (`U`, `IU`, `QD`, `QOD`, `MS`, `MSO4`, `5.0`, `.5`) are typed.
4. **IMS.4a / IMS.4e — Release of Information (ROI/RTI) & MRD Physical File Tracer Card**
   - `mrd_roi_requests` register: requester type (Patient / Physician / Agency / RTI), identity & written consent check, MLC check, approval/denial (denial requires licensed clinician + life/safety rationale), release log.
   - `mrd_file_tracer` register: track physical IPD/OPD file check-out, borrower, purpose, check-in, and overdue files.
5. **IMS.1a / IMS.1d / IMS.1e — Statutory Registers & Management MIS Dashboard**
   - Statutory registers (`statutory_reports_log`): Birth Register, Death Register, Notifiable Diseases (IDSP), Haemovigilance (HvPI), Pharmacovigilance (PvPI) with frequency, responsible person, and overdue alerts.
   - Unified **Management MIS Dashboard**: Daily Census, Bed Occupancy %, ALOS, OPD/IPD volume, Discharges, Deaths, and period-over-period trends.
6. **IMS.2d / IMS.3f — Entry Timeliness (>1 Hr Flag) & Emergency Break-Glass Access**
   - Flag clinical notes entered >1 hour after procedure/assessment timestamp.
   - Quick Emergency Patient Lookup ("Break-Glass") with mandatory emergency reason logged to `clinical_record_access_log`.

---

### Phase 3 — Optional AI NABH Compliance Assistants & Guardrails
Leverages existing `Setting/AiSettings` with strict safety rules:
- **AI Guardrail Layer**: `ai_audit_logs` table logging every prompt/user/UHID/output, role check before invocation, draft-only watermark (never auto-saves/modifies clinical records), PII masking for non-clinical analytics.
- **Built-in NABH AI Helpers**:
  1. Record Completeness Checker (per UHID / IPD)
  2. Abbreviation & Legibility Checker
  3. ICD-10 / SNOMED CT MRD Coding Assistant
  4. Discharge / Transfer / WHO Death Certificate Draft Assistant
  5. Audit Log Anomaly & Monthly MR Audit Summary Generator

---

## 3. Proposed Menu Organization

All new IMS governance screens can live under a dedicated **"NABH / MRD (IMS)"** submenu:

- **MRD & Records**: Consolidated UHID Record, Physical File Tracer Card, MLC Register, ROI / RTI Register, MRD Coding Queue
- **Clinical Governance**: Medical Record Audit & CAPA, Approved Abbreviations Master, Clinical Audit Trail Viewer
- **Document & Retention**: Document Control Register (Policies/SOPs/Forms), Record Retention & Destruction Register
- **Statutory & MIS**: Management MIS Dashboard, Birth/Death/IDSP/HvPI/PvPI Registers, IT Backup & Downtime Readiness Log
