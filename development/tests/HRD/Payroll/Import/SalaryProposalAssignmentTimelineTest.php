<?php

declare(strict_types=1);

namespace Tests\HRD\Payroll\Import;

use app\HRD\Modules\Payroll\Import\SalaryProposalAssignmentTimeline;
use PHPUnit\Framework\TestCase;

final class SalaryProposalAssignmentTimelineTest extends TestCase
{
    public function testFutureAssignmentLeavesImportWindowEndingTheDayBeforeItStarts(): void
    {
        $future = (object) ['id' => 1, 'effective_from' => '2026-03-01', 'effective_until' => null];

        $timeline = SalaryProposalAssignmentTimeline::resolve([$future], '2026-01-01');

        self::assertFalse($timeline['conflict']);
        self::assertNull($timeline['current']);
        self::assertSame('2026-02-28', $timeline['effective_until']);
    }

    public function testSeveralSequentialFutureAssignmentsRemainMergeable(): void
    {
        $timeline = SalaryProposalAssignmentTimeline::resolve([
            (object) ['id' => 2, 'effective_from' => '2026-09-01', 'effective_until' => null],
            (object) ['id' => 1, 'effective_from' => '2026-03-01', 'effective_until' => '2026-08-31'],
        ], '2026-01-01');

        self::assertFalse($timeline['conflict']);
        self::assertSame('2026-02-28', $timeline['effective_until']);
    }

    public function testAssignmentAlreadyEffectiveAtImportDateIsReturnedForUpdate(): void
    {
        $current = (object) ['id' => 1, 'effective_from' => '2025-09-01', 'effective_until' => '2026-04-30'];

        $timeline = SalaryProposalAssignmentTimeline::resolve([
            $current,
            (object) ['id' => 2, 'effective_from' => '2026-05-01', 'effective_until' => null],
        ], '2026-01-01');

        self::assertFalse($timeline['conflict']);
        self::assertSame($current, $timeline['current']);
        self::assertSame('2026-04-30', $timeline['effective_until']);
    }

    public function testOverlappingPeriodsAreStillRejected(): void
    {
        $timeline = SalaryProposalAssignmentTimeline::resolve([
            (object) ['id' => 1, 'effective_from' => '2026-03-01', 'effective_until' => '2026-08-31'],
            (object) ['id' => 2, 'effective_from' => '2026-08-31', 'effective_until' => null],
        ], '2026-01-01');

        self::assertTrue($timeline['conflict']);
        self::assertNull($timeline['current']);
    }
}
