<?php

namespace Config;

use CodeIgniter\Config\BaseConfig;

/**
 * ABDM Connector Configuration
 *
 * Controls which adapter the AbdmConnectorFactory instantiates.
 * Runtime gateway URL, API key, and HFR ID are managed from
 * Admin Panel -> ABDM Gateway Config (`hospital_setting` table).
 *
 * Optional .env overrides:
 *   abdm.connector            = eatria_bridge   # or direct_abdm
 *   EATRIA_BRIDGE_URL         = https://abdm-bridge.e-atria.in/api
 *   EATRIA_BRIDGE_TOKEN       = <api-key from gateway admin panel>
 *   EATRIA_BRIDGE_TIMEOUT     = 30
 */
class AbdmConnector extends BaseConfig
{
    /**
     * Which adapter to use.
     * 'eatria_bridge' -> EAtriaBridgeConnector (sync HTTP to abdm-bridge.e-atria.in — recommended)
     * 'direct_abdm'   -> DirectAbdmConnector   (calls NHA ABDM APIs directly — future)
     */
    public string $connector = 'eatria_bridge';

    // ------------------------------------------------------------------
    // Legacy BridgeSyncService fallback settings (optional)
    // Used only if an async queue route is configured in hospital_setting or .env.
    // ------------------------------------------------------------------
    public string $bridgeSyncUrl = '';
    public string $bridgeSyncToken = '';
    public string $bridgeSourceCode = '';
    public int $bridgeTimeoutSec = 20;

    /**
     * Legacy ABDM bridge URL fallback.
     * Prefer Admin Panel -> ABDM Gateway Config (EATRIA_BRIDGE_URL).
     */
    public string $abdmBridgeUrl = 'https://abdm-bridge.e-atria.in/api/v1/bridge';

    /**
     * Legacy ABDM bridge token fallback.
     * Prefer Admin Panel -> ABDM Gateway Config (EATRIA_BRIDGE_TOKEN).
     */
    public string $abdmBridgeToken = '';

    // ------------------------------------------------------------------
    // EAtriaBridgeConnector settings
    // Used when $connector = 'eatria_bridge'.
    //
    // Override via .env:
    //   EATRIA_BRIDGE_URL     = https://abdm-bridge.e-atria.in/api
    //   EATRIA_BRIDGE_TOKEN   = <api-key from gateway admin panel>
    //   EATRIA_BRIDGE_TIMEOUT = 30
    // ------------------------------------------------------------------

    /**
     * e-Atria ABDM gateway base URL (without trailing slash).
     * Set in .env: EATRIA_BRIDGE_URL = https://abdm-bridge.e-atria.in/api
     */
    public string $eatriaBridgeUrl = 'https://abdm-bridge.e-atria.in/api';

    /**
     * Bearer API key issued by the gateway admin panel for this HMS hospital.
     * Copy the API Key shown in HMS API Configuration → API Key.
     * Set in .env: EATRIA_BRIDGE_TOKEN = <your-api-key>
     * Do NOT commit real tokens to source control.
     */
    public string $eatriaBridgeToken = '';

    /**
     * HTTP timeout in seconds for e-Atria gateway calls.
     * Set in .env: EATRIA_BRIDGE_TIMEOUT = 30
     */
    public int $eatriaBridgeTimeoutSec = 30;

    // ------------------------------------------------------------------
    // DirectAbdmConnector settings
    // Unused when $connector = 'eatria_bridge'.
    // ------------------------------------------------------------------

    /** ABDM M3 base URL. Sandbox: https://dev.abdm.gov.in/api/v3 */
    public string $directAbdmBaseUrl = 'https://dev.abdm.gov.in/api/v3';

    /**
     * ABDM M3 client ID.
     * Set in .env: abdm.directClientId = YOUR_CLIENT_ID
     */
    public string $directAbdmClientId = '';

    /**
     * ABDM M3 client secret.
     * Set in .env: abdm.directClientSecret = YOUR_CLIENT_SECRET
     * Do NOT commit real credentials to source control.
     */
    public string $directAbdmClientSecret = '';

    /** HTTP timeout in seconds for direct ABDM API calls. */
    public int $directAbdmTimeoutSec = 30;

    // ------------------------------------------------------------------
    // FHIR record encryption key (AES-256-GCM)
    // Set in .env: ABDM_FHIR_ENCRYPTION_KEY = <64-char hex string>
    // Generate: php -r "echo bin2hex(random_bytes(32));"
    // REQUIRED on production; falls back to a derived key in development.
    // ------------------------------------------------------------------
    // ABDM_FHIR_ENCRYPTION_KEY =

    // ------------------------------------------------------------------
    // Automated Care-Context Linking Grace / Cooling Period
    // Prevents premature data push while staff/doctors may still modify
    // prescriptions, lab reports, radiology reports, or discharge summaries.
    // Manual push from ABDM Task Board always bypasses this cooling period.
    // ------------------------------------------------------------------
    public bool $autoLinkEnabled = true;

    /** Default cooling period for OPD, Lab, Radiology, and all other HI types (in minutes). 0 = immediate 1-minute cron linking. */
    public int $autoLinkDelayMinutes = 1;

    /** Cooling period for IPD Discharge Summary & IPD Billing Invoice (in hours). 24 = auto-link via cron after 24 hours; manual link always works immediately. */
    public int $autoLinkDelayDischargeHours = 24;
}

