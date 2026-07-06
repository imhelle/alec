<?php

namespace app\infrastructure\services;

use app\domain\services\ChartServiceInterface;

class ChartService implements ChartServiceInterface
{
    public function getCoordinates(array $data, bool $reduce = true): array
    {
        $coordinates = [];
        $totalCount = count($data);
        $counter = 1;
        foreach ($data as $drug) {
            $y = (float)(($counter / $totalCount) * 100);
            $coordinates[] = ['x' => (int)$drug, 'y' => $y];
            $counter++;
        }
        $coordinates[] = ['x' => 0, 'y' => 100];
        if ($reduce) {
            $coordinates = $this->reduceCoordinatesArray($coordinates);
        }
        return $coordinates;
    }

    private function reduceCoordinatesArray(array $array): array
    {
        $count = count($array);
        while ($count > 1000) {
            $newArray = [];
            for ($i = 0; $i < $count; $i += 2) {
                if (isset($array[$i + 1])) {
                    $newArray[] = [
                        'x' => ($array[$i]['x'] + $array[$i + 1]['x']) / 2,
                        'y' => ($array[$i]['y'] + $array[$i + 1]['y']) / 2
                    ];
                } else {
                    $newArray[] = $array[$i];
                }
            }
            $array = $newArray;
            $count = count($array);
        }
        return $array;
    }

    public function getMedian(array $data): float
    {
        if (empty($data)) {
            return 0;
        }
        $count = count($data);
        $middleIndex = floor(($count - 1) / 2);
        if ($count % 2) {
            $median = $data[$middleIndex];
        } else {
            $low = $data[$middleIndex];
            $high = $data[$middleIndex + 1];
            $median = (($low + $high) / 2);
        }
        return $median;
    }
}
