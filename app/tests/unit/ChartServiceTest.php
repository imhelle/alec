<?php

namespace app\tests\unit;

use app\infrastructure\services\ChartService;
use PHPUnit\Framework\TestCase;

class ChartServiceTest extends TestCase
{
    private ChartService $service;

    protected function setUp(): void
    {
        $this->service = new ChartService();
    }

    // --- getMedian ---

    public function testMedianOfEmptyArrayReturnsZero(): void
    {
        self::assertSame(0.0, $this->service->getMedian([]));
    }

    public function testMedianOfSingleElement(): void
    {
        self::assertSame(100.0, $this->service->getMedian([100]));
    }

    public function testMedianOfOddCountPicksMiddle(): void
    {
        // data sorted descending as repository returns it
        self::assertSame(80.0, $this->service->getMedian([100, 80, 60]));
    }

    public function testMedianOfEvenCountAveragesMiddlePair(): void
    {
        // middleIndex = floor((4-1)/2) = 1 → low=80, high=60 → (80+60)/2 = 70
        self::assertSame(70.0, $this->service->getMedian([100, 80, 60, 40]));
    }

    public function testMedianOfTwoElementsAveragesBoth(): void
    {
        self::assertSame(80.0, $this->service->getMedian([100, 60]));
    }

    // --- getCoordinates ---

    public function testCoordinatesOfEmptyDataAppendsOriginOnly(): void
    {
        $result = $this->service->getCoordinates([]);

        self::assertCount(1, $result);
        self::assertSame(['x' => 0, 'y' => 100], $result[0]);
    }

    public function testCoordinatesOfSingleElement(): void
    {
        $result = $this->service->getCoordinates([100], reduce: false);

        self::assertCount(2, $result);
        self::assertSame(['x' => 100, 'y' => 100.0], $result[0]);
        self::assertSame(['x' => 0, 'y' => 100], $result[1]);
    }

    public function testCoordinatesComputesSurvivalPercentages(): void
    {
        // 3 animals: y = counter/total * 100
        $result = $this->service->getCoordinates([100, 80, 60], reduce: false);

        self::assertCount(4, $result);
        self::assertEqualsWithDelta((1 / 3) * 100, $result[0]['y'], 0.0001);
        self::assertSame(100, $result[0]['x']);
        self::assertEqualsWithDelta((2 / 3) * 100, $result[1]['y'], 0.0001);
        self::assertSame(80, $result[1]['x']);
        self::assertSame(100.0, $result[2]['y']);
        self::assertSame(60, $result[2]['x']);
        self::assertSame(['x' => 0, 'y' => 100], $result[3]);
    }

    public function testCoordinatesXValuesAreCastToInt(): void
    {
        $result = $this->service->getCoordinates(['42.9'], reduce: false);

        self::assertSame(42, $result[0]['x']);
    }

    public function testReduceCollapsesBeyond1000Points(): void
    {
        $data = array_fill(0, 2001, 50);
        $result = $this->service->getCoordinates($data);

        // 2001 data points + 1 appended = 2002
        // pass 1: 2002 → 1001  (still > 1000)
        // pass 2: 1001 → 501   (≤ 1000, stops)
        self::assertCount(501, $result);
    }

    public function testNoReduceKeepsAllPoints(): void
    {
        $data = array_fill(0, 2001, 50);
        $result = $this->service->getCoordinates($data, reduce: false);

        self::assertCount(2002, $result); // 2001 + 1 appended
    }

    public function testReduceDoesNothingWhenBelow1000Points(): void
    {
        $data = array_fill(0, 500, 50);
        $reduced  = $this->service->getCoordinates($data);
        $verbatim = $this->service->getCoordinates($data, reduce: false);

        self::assertSame($reduced, $verbatim);
    }
}
