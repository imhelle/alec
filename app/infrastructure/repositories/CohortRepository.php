<?php

namespace app\infrastructure\repositories;

use app\domain\repositories\CohortRepositoryInterface;
use app\domain\valueObjects\CohortFilter;
use app\models\ar\Cohort;
use app\models\ar\Lifespan;
use yii\db\ActiveQuery;

class CohortRepository implements CohortRepositoryInterface
{
    public function countActive(): int
    {
        return (int) Cohort::find()->where(['enabled' => 1])->count();
    }

    public function findLifespansByFilter(CohortFilter $filter): array
    {
        $query = Cohort::find()
            ->leftJoin('{{%lifespan}}', '{{%lifespan}}.cohort_id={{%cohort}}.id')
            ->leftJoin('{{%strain}}', '{{%cohort}}.strain_id={{%strain}}.id')
            ->select('{{%lifespan}}.age')
            ->where(['{{%cohort}}.enabled' => 1])
            ->orderBy('age desc');

        $this->applyFilter($query, $filter);

        return $query->column();
    }

    public function findLabelDetailsByFilter(CohortFilter $filter): array
    {
        $query = Cohort::find()
            ->where(['{{%cohort}}.enabled' => 1])
            ->orderBy('age_of_start desc')
            ->select(['age_of_start', 'age_unit', 'dosage'])
            ->asArray();

        $this->applyFilter($query, $filter);

        return $query->all();
    }

    public function findLabelDetailsById(int $cohortId): ?array
    {
        return Cohort::find()
            ->select([
                '{{%study}}.pubmed_id',
                '{{%strain}}.name strain_name',
                '{{%cohort}}.sex',
                '{{%active_substance}}.name substance_name',
                '{{%cohort}}.dosage',
                'site',
            ])
            ->leftJoin('{{%study}}', '{{%cohort}}.study_id={{%study}}.id')
            ->leftJoin('{{%strain}}', '{{%cohort}}.strain_id={{%strain}}.id')
            ->leftJoin('{{%active_substance}}', '{{%cohort}}.active_substance_id={{%active_substance}}.id')
            ->where(['{{%cohort}}.id' => $cohortId])
            ->asArray()
            ->one();
    }

    public function findLifespanAgesById(int $cohortId): array
    {
        $ages = array_map('intval', Lifespan::find()
            ->where(['cohort_id' => $cohortId])
            ->select('age')
            ->column());

        arsort($ages);

        return array_values($ages);
    }

    private function applyFilter(ActiveQuery $query, CohortFilter $filter): void
    {
        if ($filter->cohortId !== null) {
            $query->andWhere(['{{%cohort}}.id' => $filter->cohortId]);
        }
        if ($filter->strainId !== null) {
            $query->andWhere(['{{%cohort}}.strain_id' => $filter->strainId]);
        }
        if ($filter->sex !== null) {
            $query->andWhere(['{{%cohort}}.sex' => $filter->sex]);
        }
        if ($filter->controlOnly) {
            $query->andWhere(['{{%cohort}}.active_substance_id' => null]);
        } elseif ($filter->activeSubstanceId !== null) {
            $query->andWhere(['{{%cohort}}.active_substance_id' => $filter->activeSubstanceId]);
        }
        if ($filter->site !== null) {
            $query->andFilterWhere(['like', '{{%cohort}}.site', $filter->site]);
        }
        if ($filter->dosage !== null) {
            $query->andFilterWhere(['like', '{{%cohort}}.dosage', $filter->dosage]);
        }
        if ($filter->year !== null) {
            $query->andFilterWhere(['like', '{{%cohort}}.year', $filter->year]);
        }
        if ($filter->ageOfStart !== null) {
            $query->andFilterWhere(['like', '{{%cohort}}.age_of_start', $filter->ageOfStart]);
        }
        if ($filter->remarks !== null) {
            $query->andFilterWhere(['like', '{{%cohort}}.remarks', $filter->remarks]);
        }
    }
}
