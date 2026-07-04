<?php

namespace app\domain\valueObjects;

final class CohortFilter
{
    public function __construct(
        public readonly ?int    $cohortId = null,
        public readonly ?int    $strainId = null,
        public readonly ?string $sex = null,
        public readonly bool    $controlOnly = false,
        public readonly ?int    $activeSubstanceId = null,
        public readonly ?string $site = null,
        public readonly ?string $dosage = null,
        public readonly ?int    $year = null,
        public readonly ?float  $ageOfStart = null,
        public readonly ?string $remarks = null,
    ) {}

    public static function fromQueryParams(array $params): self
    {
        $p = $params['Cohort'] ?? [];

        $rawSubstance = $p['active_substance_id'] ?? null;
        $controlOnly = ($rawSubstance === '0' || $rawSubstance === 0);

        $dosage = isset($p['dosage']) && $p['dosage'] !== ''
            ? str_replace(',', '.', $p['dosage'])
            : null;

        return new self(
            cohortId:          self::intOrNull($p['id'] ?? null),
            strainId:          self::intOrNull($p['strain_id'] ?? null),
            sex:               self::strOrNull($p['sex'] ?? null),
            controlOnly:       $controlOnly,
            activeSubstanceId: $controlOnly ? null : self::intOrNull($rawSubstance),
            site:              self::strOrNull($p['site'] ?? null),
            dosage:            $dosage,
            year:              self::intOrNull($p['year'] ?? null),
            ageOfStart:        self::floatOrNull($p['age_of_start'] ?? null),
            remarks:           self::strOrNull($p['remarks'] ?? null),
        );
    }

    public static function allControls(): self
    {
        return new self(controlOnly: true);
    }

    public function isUnfiltered(): bool
    {
        return $this->cohortId === null
            && $this->strainId === null
            && $this->sex === null
            && !$this->controlOnly
            && $this->activeSubstanceId === null
            && $this->site === null
            && $this->dosage === null
            && $this->year === null
            && $this->ageOfStart === null
            && $this->remarks === null;
    }

    private static function intOrNull(mixed $v): ?int
    {
        return ($v !== null && $v !== '') ? (int)$v : null;
    }

    private static function strOrNull(mixed $v): ?string
    {
        return ($v !== null && $v !== '') ? (string)$v : null;
    }

    private static function floatOrNull(mixed $v): ?float
    {
        return ($v !== null && $v !== '') ? (float)$v : null;
    }
}
