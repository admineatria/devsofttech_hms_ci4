<?php

namespace App\Libraries;

/**
 * Single source of truth for permission grouping, display titles, help text,
 * and wildcard expansion shared by Role Master and Additional User Permissions.
 */
class PermissionCatalog
{
    /**
     * @var array<string, string>
     */
    private const GROUP_TITLES = [
        'admin'                   => 'Admin',
        'users'                   => 'Users',
        'billing'                 => 'Billing',
        'beta'                    => 'Beta',
        'template'                => 'Templates',
        'pharmacy'                => 'Pharmacy',
        'finance'                 => 'Finance',
        'opd'                     => 'OPD Doctor Panel',
        'billing.access'          => 'Billing Access',
        'billing.opd'             => 'Billing: OPD',
        'billing.charges'         => 'Billing: Charges',
        'billing.ipd'             => 'Billing: IPD',
        'billing.patient'         => 'Billing: Patient',
        'billing.payment_request' => 'Billing: Payment Requests',
        'billing.refund'          => 'Billing: Refunds',
        'billing.items'           => 'Billing: Item Masters',
        'billing.packages'        => 'Billing: Package Masters',
        'ipd_nursing'             => 'IPD Nursing',
        'ipd_discharge'           => 'IPD Discharge',
        'ipd_ot'                  => 'IPD Surgery / OT',
        'abdm'                    => 'ABDM',
        'diagnosis'               => 'Diagnosis',
        'doctor_work'             => 'Doctor Work',
        'hospital_stock'          => 'Hospital Stock',
        'media'                   => 'Media',
        'reports'                 => 'Reports',
        'settings'                => 'Settings',
        'other'                   => 'Other',
    ];

    /**
     * @var list<string>
     */
    private const GROUP_ORDER = [
        'admin',
        'users',
        'settings',
        'billing.access',
        'billing.opd',
        'billing.charges',
        'billing.ipd',
        'billing.patient',
        'billing.payment_request',
        'billing.refund',
        'billing.items',
        'billing.packages',
        'opd',
        'doctor_work',
        'diagnosis',
        'ipd_nursing',
        'ipd_discharge',
        'ipd_ot',
        'pharmacy',
        'finance',
        'hospital_stock',
        'reports',
        'template',
        'abdm',
        'media',
        'beta',
        'other',
    ];

    /**
     * @var array<string, string>
     */
    private const GROUP_HELP = [
        'admin'                   => 'Controls access to the administrative area and core application settings. Grant only to trusted system administrators.',
        'users'                   => 'Controls user-account lifecycle actions such as creating, editing, deleting, and managing privileged users and roles.',
        'template'                => 'Controls access to clinical, diagnostic, discharge, document, and print-template configuration areas.',
        'pharmacy'                => 'Controls pharmacy access, invoice administration, old-invoice editing, purchase status changes, and user discount limits. The base discount is configured by hospital setting PHARMACY_NORMAL_MAX_DISCOUNT_PERCENT.',
        'finance'                 => 'Controls Accounts and Finance workflows including cash submission, verification, bank reconciliation, compliance, vendors, purchase orders, GRNs, invoices, and payouts.',
        'opd'                     => 'Controls access to the OPD doctor panel used for clinical work on outpatient visits.',
        'billing'                 => 'Controls all billing workflows including OPD registration, charges, IPD billing, refunds, payment requests, and billing item/package masters.',
        'billing.access'          => 'Provides the main entry permission for billing workflows. More specific billing permissions below restrict individual operations.',
        'billing.patient'         => 'Controls exceptional patient billing actions, including editing a patient name after the normal time restriction.',
        'billing.opd'             => 'Controls OPD registration editing and payment confirmation actions.',
        'billing.charges'         => 'Controls charges invoice viewing, editing, date changes, payment, cancellation, and correction actions.',
        'billing.ipd'             => 'Controls IPD billing access, admissions, invoices, cash reports, bill printing, discharge edits, status management, and exports.',
        'billing.payment_request' => 'Controls viewing and processing of organization payment requests.',
        'billing.refund'          => 'Controls viewing and processing of billing refund requests.',
        'billing.items'           => 'Controls access to billing item masters and permission to maintain them.',
        'billing.packages'        => 'Controls access to billing package masters and permission to maintain them.',
        'ipd_nursing'             => 'Controls IPD patient list viewing, bedside nursing records, bed transfers, and nursing charges.',
        'ipd_discharge'           => 'Controls viewing, creating, and printing IPD discharge summaries and managing discharge master templates.',
        'ipd_ot'                  => 'Controls IPD Surgery/OT workflows including pre-op examinations, OT requests, scheduling, safety checklists, and post-op handovers.',
        'abdm'                    => 'Controls ABDM access, ABHA operations, task board, gateway actions, and Bridge communication logs.',
        'diagnosis'               => 'Controls entry to the diagnosis module and access to diagnosis reports.',
        'doctor_work'             => 'Controls doctor workflows including appointments, Rx groups, medicines, advice, clinical templates, and immunization records.',
        'hospital_stock'          => 'Controls hospital stock masters, indents, approvals, issues, purchases, receiving, reports, and alerts.',
        'media'                   => 'Controls optional image preparation actions such as rotating or cropping before upload.',
        'reports'                 => 'Controls access to operational, collection, insurance, NABH audit, billing, IPD census, surgery, and document issue reports.',
        'settings'                => 'Controls access to operational settings such as bed management and charges configuration.',
        'beta'                    => 'Provides access to features designated for beta testing before general availability.',
        'other'                   => 'Contains permissions that do not yet belong to a dedicated module heading.',
    ];

    /**
     * All known permissions from AuthGroups config/settings.
     *
     * @return array<string, string>
     */
    public static function allPermissions(): array
    {
        return (array) setting('AuthGroups.permissions');
    }

    /**
     * All valid scope wildcards (e.g. billing.* => All Billing permissions).
     *
     * @return array<string, string>
     */
    public static function wildcards(?array $permissions = null): array
    {
        $permissions ??= self::allPermissions();
        $wildcards = [];
        foreach (array_keys($permissions) as $permission) {
            $scope = strstr($permission, '.', true);
            if ($scope !== false && ! isset($wildcards[$scope . '.*'])) {
                $wildcards[$scope . '.*'] = 'All ' . self::formatScopeLabel($scope) . ' permissions';
            }
        }

        return $wildcards;
    }

    /**
     * Expand a list of raw role permissions (which may include scope.* wildcards)
     * into concrete known permission keys.
     *
     * @param list<string> $rawPermissions
     * @param array<string, string>|null $knownPermissions
     *
     * @return list<string>
     */
    public static function expand(array $rawPermissions, ?array $knownPermissions = null): array
    {
        $knownKeys = array_keys($knownPermissions ?? self::allPermissions());
        $expanded = [];

        foreach ($rawPermissions as $grant) {
            $grant = strtolower(trim((string) $grant));
            if ($grant === '') {
                continue;
            }
            if (str_ends_with($grant, '.*')) {
                $prefix = substr($grant, 0, -1);
                foreach ($knownKeys as $permission) {
                    if (str_starts_with($permission, $prefix)) {
                        $expanded[] = $permission;
                    }
                }
            } elseif (in_array($grant, $knownKeys, true)) {
                $expanded[] = $grant;
            }
        }

        return array_values(array_unique($expanded));
    }

    /**
     * Remove individual permissions that are already covered by a selected scope.* wildcard.
     *
     * @param list<string> $permissions
     *
     * @return list<string>
     */
    public static function normalize(array $permissions): array
    {
        $wildcards = [];
        foreach ($permissions as $perm) {
            if (str_ends_with($perm, '.*')) {
                $wildcards[substr($perm, 0, -1)] = true;
            }
        }

        if ($wildcards === []) {
            return array_values(array_unique($permissions));
        }

        $result = [];
        foreach ($permissions as $perm) {
            if (str_ends_with($perm, '.*')) {
                $result[] = $perm;
                continue;
            }
            $scope = strstr($perm, '.', true);
            if ($scope !== false && isset($wildcards[$scope . '.'])) {
                continue;
            }
            $result[] = $perm;
        }

        return array_values(array_unique($result));
    }

    /**
     * Group permissions into ordered UI sections with titles, help text, and scope metadata.
     *
     * @param array<string, string>|null $permissions
     *
     * @return array<string, array{
     *   key: string,
     *   title: string,
     *   help: string,
     *   scope: string,
     *   wildcard: string|null,
     *   wildcard_label: string|null,
     *   permissions: array<string, string>
     * }>
     */
    public static function grouped(?array $permissions = null): array
    {
        $permissions ??= self::allPermissions();
        $wildcards = self::wildcards($permissions);
        $buckets = [];

        foreach ($permissions as $permissionKey => $permissionLabel) {
            $parts = explode('.', $permissionKey);
            $scope = $parts[0] ?? 'other';
            $groupKey = $scope;
            if ($scope === 'billing' && isset($parts[1])) {
                $groupKey = $scope . '.' . $parts[1];
            }

            if (! isset($buckets[$groupKey])) {
                $buckets[$groupKey] = [
                    'key'            => $groupKey,
                    'title'          => self::GROUP_TITLES[$groupKey] ?? self::formatScopeLabel($groupKey),
                    'help'           => self::GROUP_HELP[$groupKey] ?? 'Review these permissions before granting access for this module.',
                    'scope'          => $scope,
                    'wildcard'       => isset($wildcards[$scope . '.*']) ? $scope . '.*' : null,
                    'wildcard_label' => $wildcards[$scope . '.*'] ?? null,
                    'permissions'    => [],
                ];
            }

            $buckets[$groupKey]['permissions'][$permissionKey] = $permissionLabel;
        }

        $ordered = [];
        foreach (self::GROUP_ORDER as $groupKey) {
            if (isset($buckets[$groupKey]) && ! empty($buckets[$groupKey]['permissions'])) {
                $ordered[$groupKey] = $buckets[$groupKey];
                unset($buckets[$groupKey]);
            }
        }

        foreach ($buckets as $groupKey => $bucket) {
            if (! empty($bucket['permissions'])) {
                $ordered[$groupKey] = $bucket;
            }
        }

        return $ordered;
    }

    /**
     * Group permissions by top-level scope for Role Master (where wildcards are per-scope).
     *
     * @param array<string, string>|null $permissions
     *
     * @return array<string, array{
     *   scope: string,
     *   title: string,
     *   help: string,
     *   wildcard: string|null,
     *   wildcard_label: string|null,
     *   subgroups: array<string, array{key: string, title: string, permissions: array<string, string>}>
     * }>
     */
    public static function groupedByScope(?array $permissions = null): array
    {
        $groups = self::grouped($permissions);
        $byScope = [];

        foreach ($groups as $groupKey => $group) {
            $scope = $group['scope'];
            if (! isset($byScope[$scope])) {
                $byScope[$scope] = [
                    'scope'          => $scope,
                    'title'          => self::GROUP_TITLES[$scope] ?? self::formatScopeLabel($scope),
                    'help'           => self::GROUP_HELP[$scope] ?? $group['help'],
                    'wildcard'       => $group['wildcard'],
                    'wildcard_label' => $group['wildcard_label'],
                    'subgroups'      => [],
                ];
            }
            $byScope[$scope]['subgroups'][$groupKey] = [
                'key'         => $groupKey,
                'title'       => $group['title'],
                'permissions' => $group['permissions'],
            ];
        }

        return $byScope;
    }

    private static function formatScopeLabel(string $scope): string
    {
        $map = [
            'opd'    => 'OPD',
            'ipd'    => 'IPD',
            'abdm'   => 'ABDM',
            'ot'     => 'OT',
            'billing'=> 'Billing',
        ];
        $parts = preg_split('/[._-]+/', $scope) ?: [$scope];
        $formatted = [];
        foreach ($parts as $part) {
            $lower = strtolower($part);
            $formatted[] = $map[$lower] ?? ucfirst($lower);
        }

        return implode(' ', $formatted);
    }
}
