<?php

declare(strict_types=1);

namespace Tests\HRD\Payroll\Components;

use app\HRD\Modules\Payroll\Components\Repositories\SalaryComponentRepository;
use PHPUnit\Framework\TestCase;

final class SalaryComponentArchiveHistoryTest extends TestCase
{
    public function testArchiveHistoryReturnsRedactedAssignmentAuditContext(): void
    {
        $connection = new SalaryComponentArchiveHistoryFakeConnection([
            (object) [
                'actor_id' => 0,
                'event_name' => 'hr.payroll.compensation.archive_cleanup',
                'aggregate_type' => 'salary_compensation',
                'aggregate_id' => 101,
                'before_payload' => json_encode([
                    'employee_id' => 71,
                    'component_code' => 'transport_allowance',
                    'component_name' => 'Tunjangan Transport',
                    'status' => 'active',
                    'amount' => 150000,
                ], JSON_THROW_ON_ERROR),
                'after_payload' => json_encode([
                    'employee_id' => 71,
                    'component_code' => 'transport_allowance',
                    'component_name' => 'Tunjangan Transport',
                    'status' => 'cancelled',
                    'migration' => '20261013010000',
                ], JSON_THROW_ON_ERROR),
                'created_at' => '2026-10-13 10:00:00',
            ],
        ]);

        $history = (new SalaryComponentRepository($connection))->archiveHistory();

        self::assertSame([
            [
                'event_type' => 'Penugasan',
                'reference' => 'Karyawan #71 · Tunjangan Transport (transport_allowance) · Penugasan #101',
                'before_status' => 'Aktif',
                'after_status' => 'Dibatalkan',
                'actor' => 'Sistem (migration)',
                'recorded_at' => '2026-10-13 10:00:00',
                'source' => 'Migration 20261013010000',
            ],
        ], $history);
        self::assertStringContainsString('hr.payroll.compensation.archive_cleanup', $connection->lastSql);
        self::assertStringNotContainsString('amount', strtolower($connection->lastSql));
    }

    public function testArchiveHistoryIdentifiesLevelAndNamedActor(): void
    {
        $connection = new SalaryComponentArchiveHistoryFakeConnection([
            (object) [
                'actor_id' => 22,
                'event_name' => 'hr.payroll.component_level.archive_cleanup',
                'aggregate_type' => 'salary_component_level',
                'aggregate_id' => 501,
                'before_payload' => json_encode([
                    'component_code' => 'position_allowance',
                    'level_code' => 'staff',
                    'level_name' => 'Staff',
                    'active' => 1,
                ], JSON_THROW_ON_ERROR),
                'after_payload' => json_encode([
                    'component_code' => 'position_allowance',
                    'level_code' => 'staff',
                    'level_name' => 'Staff',
                    'status' => 'archived',
                    'migration' => '20261013010000',
                ], JSON_THROW_ON_ERROR),
                'created_at' => '2026-10-13 10:01:00',
            ],
        ]);

        $history = (new SalaryComponentRepository($connection))->archiveHistory();

        self::assertSame('Level komponen', $history[0]['event_type']);
        self::assertSame('Level Staff (position_allowance) · Level #501', $history[0]['reference']);
        self::assertSame('Pengguna #22', $history[0]['actor']);
        self::assertSame('Aktif', $history[0]['before_status']);
        self::assertSame('Diarsipkan', $history[0]['after_status']);
    }

    public function testArchiveHistorySupportsOffsetAndCountsAllRowsForPagination(): void
    {
        $connection = new SalaryComponentArchiveHistoryFakeConnection([], 32);
        $repository = new SalaryComponentRepository($connection);

        self::assertSame([], $repository->archiveHistory(25, 25));
        self::assertStringContainsString('LIMIT 25 OFFSET 25', $connection->lastSql);
        self::assertSame(32, $repository->archiveHistoryCount());
        self::assertStringContainsString('COUNT(*)', $connection->lastSql);
    }
}

final class SalaryComponentArchiveHistoryFakeConnection
{
    public string $lastSql = '';

    /** @param list<object> $rows */
    public function __construct(private readonly array $rows, private readonly int $count = 0)
    {
    }

    public function run(string $sql, mixed ...$params): array
    {
        $this->lastSql = $sql;

        if (str_contains(strtoupper($sql), 'COUNT(*)')) {
            return [(object) ['total' => $this->count]];
        }

        return $this->rows;
    }
}
