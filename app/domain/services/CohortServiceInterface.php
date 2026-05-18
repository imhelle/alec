<?php

namespace app\domain\services;

interface CohortServiceInterface
{
    /**
     * @return int
     */
    public function getActiveCount(): int;

    /**
     * @param string $query
     * @return string
     */
    public function buildLabelByQuery(string $query): string;

    /**
     * @param int $cohortId
     * @return string
     */
    public function buildLabelById(int $cohortId): string;

    /**
     * @param string $query
     * @return array
     */
    public function getDataFromQuery(string $query): array;

    /**
     * @param int $id
     * @return array
     */
    public function getLifespansArray(int $id): array;
}
