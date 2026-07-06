<?php

namespace app\domain\repositories;

use app\domain\valueObjects\CohortFilter;

interface CohortRepositoryInterface
{
    public function countActive(): int;

    /** @return int[] sorted descending lifespan ages */
    public function findLifespansByFilter(CohortFilter $filter): array;

    /** @return array<array{age_of_start: float|null, age_unit: string|null, dosage: string|null}> */
    public function findLabelDetailsByFilter(CohortFilter $filter): array;

    /** @return array{pubmed_id:string|null, strain_name:string|null, sex:string|null, substance_name:string|null, dosage:string|null, site:string|null}|null */
    public function findLabelDetailsById(int $cohortId): ?array;

    /** @return int[] sorted descending lifespan ages */
    public function findLifespanAgesById(int $cohortId): array;
}
