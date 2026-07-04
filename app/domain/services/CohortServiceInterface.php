<?php

namespace app\domain\services;

use app\domain\valueObjects\CohortFilter;

interface CohortServiceInterface
{
    public function getActiveCount(): int;

    public function buildLabel(CohortFilter $filter): string;

    public function buildLabelById(int $cohortId): string;

    public function getLifespans(CohortFilter $filter): array;

    public function getLifespansArray(int $id): array;
}
