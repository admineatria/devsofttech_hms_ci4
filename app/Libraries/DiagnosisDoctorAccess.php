<?php

namespace App\Libraries;

use App\Models\UserProfileModel;
use CodeIgniter\Database\BaseConnection;

/**
 * Resolves which Diagnosis modalities (Lab & Radiology) the current user
 * can view and write reports for, based on either:
 *   1. Admin role or `diagnosis.access` / `diagnosis.*` permission (all modalities), OR
 *   2. Doctor assignment in "Diagnosis Doctors Assign" (`hospital_setting` ABDM_DOC_* keys)
 *      matched against the logged-in user's linked `user_profiles.doctor_id`.
 */
class DiagnosisDoctorAccess
{
    /**
     * Modality slug => lab_type numeric ID used by Diagnosis controller.
     *
     * @var array<string, int>
     */
    public const MODALITY_LAB_TYPES = [
        'ultrasound' => 1,
        'mri'        => 2,
        'xray'       => 3,
        'ctscan'     => 4,
        'pathology'  => 5,
        'echo'       => 6,
        'biopsy'     => 30,
    ];

    /**
     * `hospital_setting.s_name` => modality slugs unlocked for the assigned doctor.
     *
     * @var array<string, list<string>>
     */
    private const SETTING_TO_MODALITIES = [
        'ABDM_DOC_PATHOLOGY'  => ['pathology', 'biopsy'],
        'ABDM_DOC_BIOPSY'     => ['biopsy'],
        'ABDM_DOC_XRAY'       => ['xray'],
        'ABDM_DOC_CTSCAN'     => ['ctscan'],
        'ABDM_DOC_ULTRASOUND' => ['ultrasound'],
        'ABDM_DOC_MRI'        => ['mri'],
        'ABDM_DOC_ECHO'       => ['echo'],
        'ABDM_DOC_RADIOLOGY'  => ['xray', 'ctscan', 'ultrasound', 'mri', 'echo'],
    ];

    /**
     * Return the list of modality slugs the user can access.
     *
     * @return list<string>
     */
    public static function allowedModalities($user = null, ?BaseConnection $db = null): array
    {
        if ($user === null && function_exists('auth')) {
            $user = auth()->user();
        }
        if (! $user) {
            return [];
        }

        $allModalities = array_keys(self::MODALITY_LAB_TYPES);

        if (method_exists($user, 'inGroup') && $user->inGroup('superadmin', 'admin', 'developer')) {
            return $allModalities;
        }

        if (method_exists($user, 'can') && ($user->can('diagnosis.access') || $user->can('diagnosis.*'))) {
            return $allModalities;
        }

        $userId = (int) ($user->id ?? 0);
        if ($userId <= 0) {
            return [];
        }

        $linkedDoctorId = 0;
        try {
            $profile = model(UserProfileModel::class)->getProfile($userId);
            $linkedDoctorId = (int) ($profile['doctor_id'] ?? 0);
        } catch (\Throwable $e) {
            $linkedDoctorId = 0;
        }

        if ($linkedDoctorId <= 0) {
            return [];
        }

        $db ??= db_connect();
        if (! $db->tableExists('hospital_setting')) {
            return [];
        }

        $rows = $db->table('hospital_setting')
            ->select('s_name, s_value')
            ->whereIn('s_name', array_keys(self::SETTING_TO_MODALITIES))
            ->get()
            ->getResultArray();

        $allowed = [];
        foreach ($rows as $row) {
            $settingName = trim((string) ($row['s_name'] ?? ''));
            $assignedDoctorId = (int) ($row['s_value'] ?? 0);
            if ($assignedDoctorId === $linkedDoctorId && isset(self::SETTING_TO_MODALITIES[$settingName])) {
                foreach (self::SETTING_TO_MODALITIES[$settingName] as $modality) {
                    $allowed[$modality] = true;
                }
            }
        }

        return array_keys($allowed);
    }

    public static function canAccessAny($user = null, ?BaseConnection $db = null): bool
    {
        return self::allowedModalities($user, $db) !== [];
    }

    public static function canAccessModality(string $modality, $user = null, ?BaseConnection $db = null): bool
    {
        return in_array(strtolower(trim($modality)), self::allowedModalities($user, $db), true);
    }

    public static function canAccessLabType(int $labType, $user = null, ?BaseConnection $db = null): bool
    {
        $slug = array_search($labType, self::MODALITY_LAB_TYPES, true);
        if ($slug === false) {
            return self::canAccessAny($user, $db);
        }

        return self::canAccessModality((string) $slug, $user, $db);
    }
}
