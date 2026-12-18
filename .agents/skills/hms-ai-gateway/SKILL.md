---
name: hms-ai-gateway
description: Use whenever building, extending, or debugging any AI feature in E-Atria HMS (OPD, IPD, Discharge Summary, Pathology, Radiology, Pharmacy, Billing, NABH, Voice STT, Translation, or Document OCR) via the E-Atria AI Service (https://ai.e-atria.net).
---

# E-Atria HMS AI Service Integration Skill (`hms-ai-gateway`)

All AI features across E-Atria HMS MUST call the hosted **E-Atria AI Service** (`https://ai.e-atria.net`) through the centralized PHP client `App\Libraries\AiGatewayService`. Never hardcode API keys, legacy server IPs, or ad-hoc per-controller cURL calls.

---

## 1. Client Configuration & Authentication

- **Default Service URL**: `https://ai.e-atria.net` (`AiGatewayService::DEFAULT_GATEWAY_URL`)
- **Optional Override**: Admin can override via **Admin Panel → AI Settings** (`DIAGNOSIS_AI_SERVER_URL`) if pointing to a custom AI endpoint.
- **Authentication**: Automatic `Authorization: Bearer <token>` using the hospital's existing ABDM Bridge token (`EATRIA_BRIDGE_TOKEN` / `ABDM_BRIDGE_TOKEN`).
- **Browser Safety**: Never call the AI service directly from browser JavaScript with tokens — always proxy through an authenticated HMS CI4 controller endpoint (e.g., `Home::sttProxy`).

---

## 2. Available `AiGatewayService` Methods & API Contract

| Method (`AiGatewayService`) | Service Endpoint | Purpose |
| :--- | :--- | :--- |
| `health()` | `GET /v1/health` | Service status check |
| `verifyAuth()` | `GET /v1/auth/verify` | Verify hospital authorization |
| `getGatewayUsage()` | `GET /v1/usage` | Hospital 24h AI usage stats |
| `radiologyDiagnosis(...)` | `POST /v1/radiology/report` | Imaging draft report (X-Ray/CT/MRI/USG/Echo/DICOM) |
| `dicomPreview($filePath)` | `POST /v1/radiology/dicom-preview` | DICOM `.dcm` to JPEG preview |
| `ocrFile($filePath, $mime)` | `POST /v1/pathology/ocr` | Image / PDF text extraction |
| `parseLabValues($ocrText, $panelName)` | `POST /v1/pathology/parse-lab-values` | OCR text → structured lab JSON values |
| `extractLabReport($filePath, $panelName)` | `POST /v1/pathology/extract` | Single-call Image/PDF → OCR + lab values |
| `transcribeAudio(...)` | `POST /v1/stt/transcribe` | Medical voice dictation → text |
| `translateText($text, $targetLang)` | `POST /v1/opd/translate` | OPD advice translation |
| `clinicalDraft($prompt, $maxTokens, $jsonMode)` | `POST /v1/opd/clinical-draft` | Structured clinical draft text/JSON |
| `searchMedicineWithGoogleAi($name, $form, $limit)` | `POST /v1/medicine/google-search` | Live Google Search grounded Indian pharmacy lookup |

---

## 3. Standard Pattern for Adding AI to Any HMS Module

1. Add a typed method in `app/Libraries/AiGatewayService.php` reusing `requestJson(...)` or `requestMultipart(...)`.
2. Call `(new \App\Libraries\AiGatewayService($this->db))->yourMethod(...)` from the module's CI4 controller.
3. Ensure clinician/human review before saving AI-generated clinical content (NABH compliance).
4. Verify with `php -l` and release via `hms-release-push`.
*(Note: Backend AI service code is maintained separately outside the HMS repository in `D:\Workplace\EAtria_AI_Gateway`.)*
