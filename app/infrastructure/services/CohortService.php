<?php

namespace app\infrastructure\services;

use app\domain\repositories\CohortRepositoryInterface;
use app\domain\services\CohortServiceInterface;
use app\domain\valueObjects\CohortFilter;
use app\models\ActiveSubstance;
use app\models\Strain;

class CohortService implements CohortServiceInterface
{
    public function __construct(private readonly CohortRepositoryInterface $cohortRepository) {}

    public function getActiveCount(): int
    {
        return $this->cohortRepository->countActive();
    }

    public function buildLabel(CohortFilter $filter): string
    {
        if ($filter->controlOnly && $this->hasNoOtherCriteria($filter)) {
            return 'All controls';
        }

        $labelArray = [];

        if ($filter->strainId !== null) {
            $labelArray[] = Strain::getName($filter->strainId);
        }
        if ($filter->sex !== null) {
            $labelArray[] = ucfirst($filter->sex);
        }
        if ($filter->controlOnly) {
            $labelArray[] = 'Control';
        }
        if ($filter->activeSubstanceId !== null) {
            $labelArray[] = ActiveSubstance::getName($filter->activeSubstanceId);
        }
        if ($filter->ageOfStart !== null || $filter->dosage !== null) {
            $cohorts = $this->cohortRepository->findLabelDetailsByFilter($filter);
            $ages = [];
            $dosages = [];
            foreach ($cohorts as $cohort) {
                $age = $cohort['age_of_start'] . ' ' . $cohort['age_unit'];
                $ages[$age] = $age;
                $dosages[$cohort['dosage']] = $cohort['dosage'];
            }
            if ($filter->dosage !== null) {
                $labelArray[] = implode(', ', $dosages);
            }
            if ($filter->ageOfStart !== null) {
                $labelArray[] = 'from ' . implode(', ', $ages);
            }
        }
        if ($filter->year !== null) {
            $labelArray[] = $filter->year;
        }
        if ($filter->site !== null) {
            $labelArray[] = $filter->site;
        }

        return $labelArray ? implode(', ', $labelArray) : 'All';
    }

    public function buildLabelById(int $cohortId): string
    {
        $details = $this->cohortRepository->findLabelDetailsById($cohortId);

        if (empty($details)) {
            return '';
        }

        if (!$details['substance_name']) {
            $details['substance_name'] = 'Control';
        }

        $details['pubmed_id'] = 'PMID ' . $details['pubmed_id'];
        $details['sex'] = ucfirst($details['sex']);

        return implode(', ', array_filter($details));
    }

    public function getLifespans(CohortFilter $filter): array
    {
        return $this->cohortRepository->findLifespansByFilter($filter);
    }

    public function getLifespansArray(int $id): array
    {
        return $this->cohortRepository->findLifespanAgesById($id);
    }

    private function hasNoOtherCriteria(CohortFilter $filter): bool
    {
        return $filter->cohortId === null
            && $filter->strainId === null
            && $filter->sex === null
            && $filter->activeSubstanceId === null
            && $filter->site === null
            && $filter->dosage === null
            && $filter->year === null
            && $filter->ageOfStart === null
            && $filter->remarks === null;
    }
}
