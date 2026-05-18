<?php

namespace app\infrastructure\services;

use app\domain\services\CohortServiceInterface;
use app\models\ActiveSubstance;
use app\models\Cohort;
use app\models\Strain;

class CohortService implements CohortServiceInterface
{
    public function getActiveCount(): int
    {
        return Cohort::getActiveCount();
    }

    /**
     * @param string $query raw SQL query for searching cohorts
     * @return string
     */
    public function buildLabelByQuery(string $query): string
    {
        if ($query == " (`enabled`=1) AND (`active_substance_id` IS NULL)") {
            return 'All controls';
        }
        $label = trim(str_replace(['`', '%', '(', ')', '\''], '', $query));
        $label = str_replace([' AND '], ', ', $label);
        $label = str_replace([' LIKE '], '=', $label);

        preg_match('/strain_id=(\d+)/', $label, $strainMatches);
        preg_match('/active_substance_id=(\d+)/', $label, $substanceMatches);
        preg_match('/age_of_start=(\d+)/', $label, $startMatches);
        preg_match('/year=(\d+)/', $label, $yearMatches);
        preg_match('/sex=([^,]+)/', $label, $sexMatches);
        preg_match('/site=([^,]+)/', $label, $siteMatches);
        preg_match('/dosage=[^,]*(,|$)/', $label, $dosageMatches);

        $labelArray = [];
        if ($strainMatches) {
            $strainName = Strain::getName($strainMatches[1]);
            $labelArray[] = $strainName;
        }
        if ($sexMatches) {
            $labelArray[] = ucfirst($sexMatches[1]);
        }
        if (str_contains($label, 'active_substance_id IS NULL')) {
            $labelArray[] = 'Control';
        }
        if ($substanceMatches) {
            $substanceName = ActiveSubstance::getName($substanceMatches[1]);
            $labelArray[] = $substanceName;
        }
        if ($startMatches || $dosageMatches) {
            $cohorts = Cohort::getDetailsForLabel($query);
            $ages = [];
            $dosages = [];
            foreach ($cohorts as $cohort) {
                $age = $cohort['age_of_start'] . ' ' . $cohort['age_unit'];
                $ages[$age] = $age;
                $dosages[$cohort['dosage']] = $cohort['dosage'];
            }
            if ($dosageMatches) {
                $labelArray[] = implode(', ', $dosages);
            }
            if ($startMatches) {
                $starts = implode(', ', $ages);
                $labelArray[] = "from {$starts}";
            }
        }
        if ($yearMatches) {
            $labelArray[] = $yearMatches[1];
        }
        if ($siteMatches) {
            $labelArray[] = $siteMatches[1];
        }
        $label = implode(', ', $labelArray);
        return !$label ? 'All' : $label;
    }

    public function buildLabelById(int $cohortId): string
    {
        $labelArray = Cohort::getDetailsForLabelById($cohortId);

        if (empty($labelArray)) {
            return '';
        }

        if (!$labelArray['substance_name']) {
            $labelArray['substance_name'] = 'Control';
        }

        $labelArray['pubmed_id'] = 'PMID ' . $labelArray['pubmed_id'];
        $labelArray['sex'] = ucfirst($labelArray['sex']);

        return (implode(', ', array_filter($labelArray)));
    }

    public function getDataFromQuery(string $query): array
    {
        return Cohort::getDataFromQuery($query);
    }

    public function getLifespansArray(int $id): array
    {
        return Cohort::getLifespansArray($id);
    }
}
