<?php

namespace app\tests\unit;

use app\domain\repositories\CohortRepositoryInterface;
use app\domain\valueObjects\CohortFilter;
use app\infrastructure\services\CohortService;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

/**
 * Characterization tests for CohortService::buildLabel().
 *
 * Only tests branches that do not trigger Strain::getName() or
 * ActiveSubstance::getName() (both require a live DB). Cases that need
 * those lookups are covered by integration tests once the DB is available.
 */
class CohortServiceBuildLabelTest extends TestCase
{
    private CohortService $service;
    private CohortRepositoryInterface&MockObject $repo;

    protected function setUp(): void
    {
        $this->repo    = $this->createMock(CohortRepositoryInterface::class);
        $this->service = new CohortService($this->repo);
    }

    // --- "All controls" shortcut ---

    public function testAllControlsWithNoOtherCriteriaReturnsAllControls(): void
    {
        self::assertSame('All controls', $this->service->buildLabel(CohortFilter::allControls()));
    }

    // --- empty filter ---

    public function testEmptyFilterReturnsAll(): void
    {
        self::assertSame('All', $this->service->buildLabel(new CohortFilter()));
    }

    // --- sex ---

    public function testSexIsCapitalised(): void
    {
        self::assertSame('Female', $this->service->buildLabel(new CohortFilter(sex: 'female')));
    }

    public function testMaleSexLabel(): void
    {
        self::assertSame('Male', $this->service->buildLabel(new CohortFilter(sex: 'male')));
    }

    // --- controlOnly with other criteria ---

    public function testControlOnlyWithSexAddsControlWord(): void
    {
        $filter = new CohortFilter(sex: 'female', controlOnly: true);

        self::assertSame('Female, Control', $this->service->buildLabel($filter));
    }

    // --- year and site ---

    public function testYearOnlyLabel(): void
    {
        self::assertSame('2023', $this->service->buildLabel(new CohortFilter(year: 2023)));
    }

    public function testSiteOnlyLabel(): void
    {
        self::assertSame('TJL', $this->service->buildLabel(new CohortFilter(site: 'TJL')));
    }

    public function testSexYearSiteCombination(): void
    {
        $filter = new CohortFilter(sex: 'male', site: 'TJL', year: 2023);

        self::assertSame('Male, 2023, TJL', $this->service->buildLabel($filter));
    }

    // --- ageOfStart and dosage (repo call needed) ---

    public function testAgeOfStartBuildsPrefixedLabel(): void
    {
        $this->repo
            ->expects(self::once())
            ->method('findLabelDetailsByFilter')
            ->willReturn([
                ['age_of_start' => '6', 'age_unit' => 'months', 'dosage' => '5mg'],
            ]);

        $filter = new CohortFilter(ageOfStart: 6.0);

        self::assertSame('from 6 months', $this->service->buildLabel($filter));
    }

    public function testDosageOnlyLabel(): void
    {
        $this->repo
            ->expects(self::once())
            ->method('findLabelDetailsByFilter')
            ->willReturn([
                ['age_of_start' => '6', 'age_unit' => 'months', 'dosage' => '10mg'],
            ]);

        $filter = new CohortFilter(dosage: '10mg');

        self::assertSame('10mg', $this->service->buildLabel($filter));
    }

    public function testDosageAndAgeOfStartCombined(): void
    {
        $this->repo
            ->method('findLabelDetailsByFilter')
            ->willReturn([
                ['age_of_start' => '6', 'age_unit' => 'months', 'dosage' => '10mg'],
            ]);

        $filter = new CohortFilter(dosage: '10mg', ageOfStart: 6.0);

        self::assertSame('10mg, from 6 months', $this->service->buildLabel($filter));
    }

    public function testMultipleCohortsWithDistinctAgesAreJoined(): void
    {
        $this->repo
            ->method('findLabelDetailsByFilter')
            ->willReturn([
                ['age_of_start' => '6',  'age_unit' => 'months', 'dosage' => '5mg'],
                ['age_of_start' => '12', 'age_unit' => 'months', 'dosage' => '5mg'],
            ]);

        $filter = new CohortFilter(ageOfStart: 6.0);

        self::assertSame('from 6 months, 12 months', $this->service->buildLabel($filter));
    }

    public function testDuplicateAgesAreDeduplicatedInLabel(): void
    {
        $this->repo
            ->method('findLabelDetailsByFilter')
            ->willReturn([
                ['age_of_start' => '6', 'age_unit' => 'months', 'dosage' => '5mg'],
                ['age_of_start' => '6', 'age_unit' => 'months', 'dosage' => '5mg'],
            ]);

        $filter = new CohortFilter(ageOfStart: 6.0);

        self::assertSame('from 6 months', $this->service->buildLabel($filter));
    }
}
