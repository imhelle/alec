<?php

namespace app\tests\unit;

use app\domain\valueObjects\CohortFilter;
use PHPUnit\Framework\TestCase;

class CohortFilterTest extends TestCase
{
    // --- fromQueryParams ---

    public function testEmptyParamsProducesAllNullFilter(): void
    {
        $filter = CohortFilter::fromQueryParams([]);

        self::assertNull($filter->cohortId);
        self::assertNull($filter->strainId);
        self::assertNull($filter->sex);
        self::assertFalse($filter->controlOnly);
        self::assertNull($filter->activeSubstanceId);
        self::assertNull($filter->site);
        self::assertNull($filter->dosage);
        self::assertNull($filter->year);
        self::assertNull($filter->ageOfStart);
        self::assertNull($filter->remarks);
    }

    public function testScalarFieldsAreConvertedToCorrectTypes(): void
    {
        $filter = CohortFilter::fromQueryParams([
            'Cohort' => [
                'id'         => '10',
                'strain_id'  => '5',
                'sex'        => 'female',
                'site'       => 'TJL',
                'year'       => '2020',
                'age_of_start' => '6',
                'remarks'    => 'some note',
            ],
        ]);

        self::assertSame(10, $filter->cohortId);
        self::assertSame(5, $filter->strainId);
        self::assertSame('female', $filter->sex);
        self::assertSame('TJL', $filter->site);
        self::assertSame(2020, $filter->year);
        self::assertSame(6.0, $filter->ageOfStart);
        self::assertSame('some note', $filter->remarks);
    }

    public function testActiveSubstanceIdZeroSetsControlOnly(): void
    {
        $filter = CohortFilter::fromQueryParams([
            'Cohort' => ['active_substance_id' => '0'],
        ]);

        self::assertTrue($filter->controlOnly);
        self::assertNull($filter->activeSubstanceId);
    }

    public function testActiveSubstanceIdNonZeroSetsSubstanceId(): void
    {
        $filter = CohortFilter::fromQueryParams([
            'Cohort' => ['active_substance_id' => '3'],
        ]);

        self::assertFalse($filter->controlOnly);
        self::assertSame(3, $filter->activeSubstanceId);
    }

    public function testDosageCommaIsNormalisedToDot(): void
    {
        $filter = CohortFilter::fromQueryParams([
            'Cohort' => ['dosage' => '5,0'],
        ]);

        self::assertSame('5.0', $filter->dosage);
    }

    public function testEmptyStringValuesProduceNull(): void
    {
        $filter = CohortFilter::fromQueryParams([
            'Cohort' => [
                'sex'        => '',
                'strain_id'  => '',
                'site'       => '',
                'year'       => '',
                'age_of_start' => '',
                'remarks'    => '',
            ],
        ]);

        self::assertNull($filter->sex);
        self::assertNull($filter->strainId);
        self::assertNull($filter->site);
        self::assertNull($filter->year);
        self::assertNull($filter->ageOfStart);
        self::assertNull($filter->remarks);
    }

    // --- allControls ---

    public function testAllControlsNamedConstructor(): void
    {
        $filter = CohortFilter::allControls();

        self::assertTrue($filter->controlOnly);
        self::assertNull($filter->strainId);
        self::assertNull($filter->sex);
        self::assertNull($filter->activeSubstanceId);
        self::assertNull($filter->site);
        self::assertNull($filter->dosage);
        self::assertNull($filter->year);
        self::assertNull($filter->ageOfStart);
        self::assertNull($filter->cohortId);
        self::assertNull($filter->remarks);
    }

    // --- isUnfiltered ---

    public function testDefaultFilterIsUnfiltered(): void
    {
        self::assertTrue((new CohortFilter())->isUnfiltered());
    }

    public function testFilterWithAnySexIsNotUnfiltered(): void
    {
        self::assertFalse((new CohortFilter(sex: 'male'))->isUnfiltered());
    }

    public function testControlOnlyFilterIsNotUnfiltered(): void
    {
        self::assertFalse(CohortFilter::allControls()->isUnfiltered());
    }

    public function testFilterWithYearIsNotUnfiltered(): void
    {
        self::assertFalse((new CohortFilter(year: 2023))->isUnfiltered());
    }
}
