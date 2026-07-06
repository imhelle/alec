<?php

namespace app\domain\services;

interface ChartServiceInterface
{
    /**
     * @param array $data
     * @param bool $reduce
     * @return array
     */
    public function getCoordinates(array $data, bool $reduce = true): array;

    /**
     * @param array $data
     * @return float
     */
    public function getMedian(array $data): float;
}
