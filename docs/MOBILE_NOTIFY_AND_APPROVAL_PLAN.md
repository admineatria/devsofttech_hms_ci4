# E-Atria HMIS Mobile Notification & Permission Approval Plan

> **Architecture:** Zero Firebase / Google OAuth keys in HMIS. All push alerts, audit logs, 1-tap approvals, and 6-digit OTP verifications relay exclusively through `https://abdm-bridge.e-atria.in` using the hospital's existing `EATRIA_BRIDGE_URL`, `EATRIA_BRIDGE_TOKEN`, and `ABDM_HFR_ID`.

---

## Already Implemented (Live)

| Module | Trigger Event | Mode | Target | Controller / Method |
|---|---|---|---|---|
| **Charges Billing** | Discount > limit (`MOBILE_APPROVAL_DISCOUNT_LIMIT`, default ₹500) | `permission` (1-tap / OTP) | `admin` | `App\Controllers\Billing\Charges::updateDiscount()` |
| **IPD Billing** | Discharge discount > limit | `permission` (1-tap / OTP) | `admin` | `App\Controllers\Billing\Ipd::updateDischargeDiscount()` |
| **Charges Billing** | Invoice deleted / cancelled / refund created | `alert` (high) | `admin` | `App\Controllers\Billing\Charges::delete()`, `cancel_invoice()` |
| **Auth Security** | Repeated failed login rate limit exceeded | `alert` (high) | `admin` | `App\Filters\LoginThrottleFilter::before()` |

---

## Foundation: Notification Rules & Threshold Settings Panel

Add a **Notification Rules & Limits** tab/section inside **Admin → User Management → Mobile App Notify** (stored in `hospital_setting`) so each hospital can configure thresholds and toggle rules ON/OFF without code changes:

- `MOBILE_APPROVAL_DISCOUNT_LIMIT` — Discount threshold in ₹ (default `500`)
- `MOBILE_APPROVAL_REFUND_LIMIT` — Refund threshold in ₹ (default `1000`)
- Per-rule ON/OFF toggles:
  - Bill Unlock Approval (IPD & Pharmacy)
  - Pharmacy Discount Approval
  - Refund Approval / Alert
  - Post-Payment Bill Correction Approval / Alert
  - Payment Mode Changed to Cash Alert
  - IPD Charge / Package Deletion Alert
  - IPD Admission & Discharge Doctor Alerts
  - OT / Surgery Scheduled Doctor Alert
  - NABH Incident / ADR Alert
  - Critical Lab Value Doctor Alert
  - Finance Payout / Unmatch Alerts
  - User Security & System Ops Alerts

---

## Phase 1 — Financial Leakage & Bill Unlock Controls (High Priority)

Protects against unauthorized bill edits, unapproved discounts, refunds, and cash manipulation:

| # | Module | Trigger Event | Mode | Target | Controller / Method |
|---|---|---|---|---|---|
| 1 | **IPD Billing** | Re-open / Unlock a finalized IPD discharge bill | `permission` (Admin Approval) | `admin` | `Billing\Ipd::updateDischargeToggleStatus()` |
| 2 | **Pharmacy** | Unlock a finalized Pharmacy invoice / IPD medical lock | `permission` (Admin Approval) | `admin` | `Medical::open_invoice_edit()`, `Medical::lock_ipd()` |
| 3 | **Pharmacy** | Pharmacy bill / IPD group discount above limit | `permission` (Admin Approval) | `admin` | `Medical::update_discount()`, `Medical::update_group_discount()` |
| 4 | **Refunds** | Process patient cash refund (above threshold) | `permission` / `alert` | `admin` | `Invoice::refund_process()` |
| 5 | **Charges Billing** | Post-payment bill correction (Credit/Debit adjustment) | `permission` / `alert` | `admin` | `Billing\Charges::update_correction_charges()` |
| 6 | **Payments** | Payment mode changed to Cash (Card/UPI → Cash) | `alert` (high) | `admin` | `Payment::changeToCash()` |
| 7 | **IPD Billing** | IPD charge / nursing charge / package deleted | `alert` (high) | `admin` | `Billing\Ipd::deleteIpdCharge()`, `deleteNursingCharge()`, `deleteIpdPackage()` |

---

## Phase 2 — Clinical, Doctor & NABH Alerts

Uses `user_profiles.doctor_id` to route clinical notifications to the **specific assigned doctor's linked Gmail**:

| # | Module | Trigger Event | Mode | Target | Controller / Method |
|---|---|---|---|---|---|
| 8 | **IPD Admission** | New IPD patient admitted under a Doctor | `alert` (normal) | Assigned `doctor` | `Billing\Ipd::legacyAddNew()` |
| 9 | **IPD Discharge** | Patient discharge finalized | `alert` (normal) | Assigned `doctor` + `admin` | `Billing\Ipd::updateDischargeProcess()` |
| 10 | **OT / Surgery** | Surgery scheduled / OT case posted | `alert` (high) | Assigned `doctor` (Surgeon) | `IpdOt` |
| 11 | **NABH Safety** | Incident report / Sentinel event / ADR logged | `alert` (high) | `admin` + `doctor` | `NabhIms` |
| 12 | **Diagnostics** | Critical lab value flagged / urgent report verified | `alert` (high) | Assigned `doctor` | `Diagnosis` |

---

## Phase 3 — Finance, Pharmacy Store & System Admin Controls

| # | Module | Trigger Event | Mode | Target | Controller / Method |
|---|---|---|---|---|---|
| 13 | **Finance** | Doctor payout approval / Medical store credit request | `permission` / `alert` | `admin` | `Finance::doctorPayoutApprove()`, `Finance::medicalStoreRequestApprove()` |
| 14 | **Finance** | Bank reconciliation unmatched / payout draft deleted | `alert` (high) | `admin` | `Finance::bankReconcileUnmatch()`, `Finance::payoutOpdConsultDraftDelete()` |
| 15 | **Pharmacy Store** | Stock audit reconciliation variance / large medicine return | `alert` (high) | `admin` | `Medical::med_return_new()`, `Medical::stock_audit_reconcile()` |
| 16 | **User Security** | Privileged user created, permissions modified, password reset | `alert` (high) | `admin` | `Setting\UserManagement::store()`, `savePermissions()`, `resetPassword()` |
| 17 | **System Ops** | Server update pulled / DB backup / maintenance action | `log` / `alert` | `admin` | `SystemOps` |
