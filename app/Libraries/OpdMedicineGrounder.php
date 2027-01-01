<?php

namespace App\Libraries;

use CodeIgniter\Database\BaseConnection;

/**
 * Strict Medicine Master Grounding Engine for AI OPD Scribe.
 *
 * Matches AI-extracted rx_candidates ONLY against real rows in HMIS
 * `opd_med_master` (primary) and `med_product_master` (secondary fallback).
 * Zero fabricated medicines are ever returned as matched.
 */
class OpdMedicineGrounder
{
    private BaseConnection $db;

    /** @var array<int, array{usage_count:int, last_rx_id:int}>|null */
    private ?array $usageStatsCache = null;

    public function __construct(?BaseConnection $db = null)
    {
        $this->db = $db ?? db_connect();
    }

    /**
     * Load recent/frequent med_id usage counts from `opd_prescrption_prescribed`
     * so salt-based AI suggestions automatically prefer the hospital's last-used brand.
     *
     * @return array<int, array{usage_count:int, last_rx_id:int}>
     */
    private function getUsageStatsMap(): array
    {
        if ($this->usageStatsCache !== null) {
            return $this->usageStatsCache;
        }
        $this->usageStatsCache = [];

        $rxTable = $this->db->tableExists('opd_prescrption_prescribed')
            ? 'opd_prescrption_prescribed'
            : ($this->db->tableExists('opd_prescription_prescribed') ? 'opd_prescription_prescribed' : null);

        if ($rxTable === null) {
            return $this->usageStatsCache;
        }

        try {
            $fields = $this->db->getFieldNames($rxTable);
            if (! in_array('med_id', $fields, true)) {
                return $this->usageStatsCache;
            }
            $rows = $this->db->table($rxTable)
                ->select('med_id, COUNT(*) as cnt, MAX(id) as last_id')
                ->where('med_id >', 0)
                ->groupBy('med_id')
                ->orderBy('last_id', 'DESC')
                ->limit(1500)
                ->get()
                ->getResultArray();

            foreach ($rows as $r) {
                $mid = (int) ($r['med_id'] ?? 0);
                if ($mid > 0) {
                    $this->usageStatsCache[$mid] = [
                        'usage_count' => (int) ($r['cnt'] ?? 0),
                        'last_rx_id'  => (int) ($r['last_id'] ?? 0),
                    ];
                }
            }
        } catch (\Throwable $e) {
            // Fail-safe
        }

        return $this->usageStatsCache;
    }

    /**
     * Ground a list of AI rx_candidates against the hospital's Medicine Master.
     *
     * @param array<int, array<string, mixed>> $candidates
     * @return array<int, array<string, mixed>>
     */
    public function groundList(array $candidates): array
    {
        $results = [];
        foreach ($candidates as $cand) {
            if (! is_array($cand)) {
                continue;
            }
            $results[] = $this->groundSingle($cand);
        }
        return $results;
    }

    /**
     * @param array<string, mixed> $cand
     * @return array<string, mixed>
     */
    public function groundSingle(array $cand): array
    {
        $sourceType  = strtolower(trim((string) ($cand['source_type'] ?? 'spoken')));
        $spoken      = trim((string) ($cand['spoken_text'] ?? ''));
        $brandHint   = trim((string) ($cand['brand_hint'] ?? ''));
        $saltHint    = trim((string) ($cand['salt_hint'] ?? ''));
        $strength    = trim((string) ($cand['strength_hint'] ?? ''));
        $formulation = strtoupper(trim((string) ($cand['formulation_hint'] ?? '')));
        $indication  = trim((string) ($cand['indication'] ?? ''));

        // For AI-suggested salt drafts, prioritize salt_hint search when brand_hint is empty
        $primaryQuery = $brandHint !== '' ? $brandHint : ($saltHint !== '' ? $saltHint : $spoken);
        $matches = [];

        if ($primaryQuery !== '') {
            $matches = $this->searchOpdMedMaster($primaryQuery, $saltHint, $strength, $formulation);
        }
        if (empty($matches) && $saltHint !== '' && strcasecmp($saltHint, $primaryQuery) !== 0) {
            $matches = $this->searchOpdMedMaster($saltHint, $saltHint, $strength, $formulation);
        }
        if (empty($matches)) {
            $matches = $this->searchPharmacyProductMaster($primaryQuery, $saltHint, $strength);
        }

        // Rank & classify
        $status = 'unmatched';
        $best = null;
        if (count($matches) === 1) {
            $status = 'matched';
            $best = $matches[0];
        } elseif (count($matches) > 1) {
            $topScore = (int) ($matches[0]['match_score'] ?? 0);
            $secondScore = (int) ($matches[1]['match_score'] ?? 0);
            if ($topScore >= 85 && ($topScore - $secondScore) >= 10) {
                $status = 'matched';
                $best = $matches[0];
            } else {
                $status = 'ambiguous';
                $best = $matches[0];
            }
        }

        return [
            'ai_candidate' => [
                'source_type'      => $sourceType !== '' ? $sourceType : 'spoken',
                'spoken_text'      => $spoken,
                'brand_hint'       => $brandHint,
                'salt_hint'        => $saltHint,
                'strength_hint'    => $strength,
                'formulation_hint' => $formulation,
                'dosage'           => trim((string) ($cand['dosage'] ?? '')),
                'frequency'        => trim((string) ($cand['frequency'] ?? '')),
                'when'             => trim((string) ($cand['when'] ?? '')),
                'duration'         => trim((string) ($cand['duration'] ?? '')),
                'remark'           => trim((string) ($cand['remark'] ?? '')),
                'indication'       => $indication,
            ],
            'status'       => $status, // matched | ambiguous | unmatched
            'matched_item' => $best,
            'alternatives' => array_slice($matches, 0, 5),
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function searchOpdMedMaster(string $query, string $saltHint, string $strength, string $formulation): array
    {
        if (! $this->db->tableExists('opd_med_master')) {
            return [];
        }

        $fields = $this->db->getFieldNames('opd_med_master');
        if (! in_array('id', $fields, true) || ! in_array('item_name', $fields, true)) {
            return [];
        }

        $sel = ['id', 'item_name'];
        foreach (['formulation', 'genericname', 'salt_name', 'company_name', 'dosage', 'dosage_when', 'dosage_freq', 'no_of_days', 'qty', 'remark'] as $col) {
            if (in_array($col, $fields, true)) {
                $sel[] = $col;
            }
        }

        $tokens = $this->tokenize($query);
        $firstToken = $tokens[0] ?? '';
        $saltTokens = $this->tokenize($saltHint);
        $firstSalt = $saltTokens[0] ?? '';

        $builder = $this->db->table('opd_med_master')->select(implode(',', $sel));
        $builder->groupStart()->like('item_name', $query, 'both');
        if ($firstToken !== '' && strlen($firstToken) >= 3) {
            $builder->orLike('item_name', $firstToken, 'after');
            $builder->orLike('item_name', substr($firstToken, 0, 4), 'after');
        }
        if (in_array('genericname', $fields, true)) {
            if ($saltHint !== '') {
                $builder->orLike('genericname', $saltHint, 'both');
            }
            if ($firstSalt !== '' && strlen($firstSalt) >= 4) {
                $builder->orLike('genericname', $firstSalt, 'both');
            }
        }
        if (in_array('salt_name', $fields, true)) {
            if ($saltHint !== '') {
                $builder->orLike('salt_name', $saltHint, 'both');
            }
            if ($firstSalt !== '' && strlen($firstSalt) >= 4) {
                $builder->orLike('salt_name', $firstSalt, 'both');
            }
        }
        $builder->groupEnd();

        $rows = $builder->limit(60)->get()->getResultArray();
        if (empty($rows)) {
            return [];
        }

        $usageMap = $this->getUsageStatsMap();
        $scored = [];
        $qNorm = $this->normalize($query);
        $sNorm = $this->normalize($saltHint);
        $strNorm = $this->normalize($strength);
        $qSound = $firstToken !== '' ? soundex($firstToken) : '';

        foreach ($rows as $row) {
            $medId = (int) ($row['id'] ?? 0);
            $name = trim((string) ($row['item_name'] ?? ''));
            $generic = trim((string) ($row['genericname'] ?? ''));
            $saltCol = trim((string) ($row['salt_name'] ?? ''));
            $combinedSalt = trim($generic . ' ' . $saltCol);
            $form = strtoupper(trim((string) ($row['formulation'] ?? '')));

            $nNorm = $this->normalize($name);
            $gNorm = $this->normalize($combinedSalt);

            $score = 0;
            if ($qNorm !== '' && $nNorm === $qNorm) {
                $score += 100;
            } elseif ($qNorm !== '' && str_starts_with($nNorm, $qNorm)) {
                $score += 85;
            } elseif ($qNorm !== '' && str_contains($nNorm, $qNorm)) {
                $score += 70;
            } elseif ($firstToken !== '' && str_starts_with($nNorm, strtolower($firstToken))) {
                $score += 60;
            } else {
                $nameTokens = $this->tokenize($name);
                if ($qSound !== '' && ! empty($nameTokens[0]) && soundex($nameTokens[0]) === $qSound) {
                    $score += 50;
                }
            }

            if ($sNorm !== '' && $gNorm !== '') {
                if ($gNorm === $sNorm || str_contains($this->normalize($generic), $sNorm)) {
                    $score += 55;
                } elseif (str_contains($gNorm, $sNorm)) {
                    $score += 45;
                } elseif ($firstSalt !== '' && str_contains($gNorm, strtolower($firstSalt))) {
                    $score += 35;
                }
            }

            if ($strNorm !== '' && (str_contains($nNorm, $strNorm) || str_contains($gNorm, $strNorm))) {
                $score += 20;
            }

            if ($formulation !== '' && $form !== '' && (str_contains($form, $formulation) || str_starts_with($form, substr($formulation, 0, 3)))) {
                $score += 10;
            }

            if ($score < 35) {
                continue;
            }

            // Boost brands recently/frequently prescribed by this hospital
            $usageCount = (int) ($usageMap[$medId]['usage_count'] ?? 0);
            $lastRxId   = (int) ($usageMap[$medId]['last_rx_id'] ?? 0);
            if ($usageCount > 0) {
                $score += min(25, 10 + (int) floor(log($usageCount + 1, 2) * 3));
            }

            $scored[] = [
                'med_id'         => $medId,
                'item_name'      => $name,
                'formulation'    => $form,
                'genericname'    => $generic !== '' ? $generic : $saltCol,
                'company_name'   => trim((string) ($row['company_name'] ?? '')),
                'default_dosage' => trim((string) ($row['dosage'] ?? '')),
                'default_freq'   => trim((string) ($row['dosage_freq'] ?? '')),
                'default_days'   => trim((string) ($row['no_of_days'] ?? '')),
                'source'         => 'opd_med_master',
                'usage_count'    => $usageCount,
                'last_rx_id'     => $lastRxId,
                'match_score'    => $score,
            ];
        }

        usort($scored, static function ($a, $b): int {
            $cmp = ($b['match_score'] <=> $a['match_score']);
            if ($cmp !== 0) {
                return $cmp;
            }
            return ($b['last_rx_id'] <=> $a['last_rx_id']);
        });
        return array_slice($scored, 0, 5);
    }

    /**
     * Secondary read-only fallback against Hospital Pharmacy Drug Master (`med_product_master`).
     *
     * @return array<int, array<string, mixed>>
     */
    private function searchPharmacyProductMaster(string $query, string $saltHint, string $strength): array
    {
        if (! $this->db->tableExists('med_product_master')) {
            return [];
        }

        $fields = $this->db->getFieldNames('med_product_master');
        $nameCol = in_array('item_name', $fields, true) ? 'item_name' : (in_array('product_name', $fields, true) ? 'product_name' : null);
        if ($nameCol === null || ! in_array('id', $fields, true)) {
            return [];
        }

        $sel = ['id', $nameCol . ' as item_name'];
        foreach (['formulation', 'genericname', 'company_name'] as $col) {
            if (in_array($col, $fields, true)) {
                $sel[] = $col;
            }
        }

        $builder = $this->db->table('med_product_master')->select(implode(',', $sel));
        $builder->groupStart();
        if ($query !== '') {
            $builder->like($nameCol, $query, 'both');
        }
        if ($saltHint !== '' && in_array('genericname', $fields, true)) {
            $builder->orLike('genericname', $saltHint, 'both');
        }
        $builder->groupEnd();

        $rows = $builder->limit(15)->get()->getResultArray();
        $out = [];
        $strNorm = $this->normalize($strength);
        foreach ($rows as $row) {
            $name = trim((string) ($row['item_name'] ?? ''));
            $generic = trim((string) ($row['genericname'] ?? ''));
            $score = 55;
            if ($strNorm !== '' && (str_contains($this->normalize($name), $strNorm) || str_contains($this->normalize($generic), $strNorm))) {
                $score += 15;
            }
            $out[] = [
                'med_id'         => (int) ($row['id'] ?? 0),
                'item_name'      => $name,
                'formulation'    => strtoupper(trim((string) ($row['formulation'] ?? ''))),
                'genericname'    => $generic,
                'company_name'   => trim((string) ($row['company_name'] ?? '')),
                'default_dosage' => '',
                'default_freq'   => '',
                'default_days'   => '',
                'source'         => 'med_product_master',
                'match_score'    => $score,
            ];
        }

        usort($out, static fn($a, $b) => ($b['match_score'] <=> $a['match_score']));
        return array_slice($out, 0, 5);
    }

    private function normalize(string $text): string
    {
        $text = mb_strtolower(trim($text));
        $text = preg_replace('/(\d)\s*(mcg|mg|ml|g|iu|units|tab|cap)\b/i', '$1$2', $text) ?? $text;
        $text = preg_replace('/[^a-z0-9]+/', ' ', $text) ?? $text;
        return trim(preg_replace('/\s+/', ' ', $text) ?? $text);
    }

    /**
     * @return array<int, string>
     */
    private function tokenize(string $text): array
    {
        $norm = $this->normalize($text);
        if ($norm === '') {
            return [];
        }
        return array_values(array_filter(explode(' ', $norm), static fn($t) => strlen($t) >= 2));
    }
}
