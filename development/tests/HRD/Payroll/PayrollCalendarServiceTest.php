<?php

declare(strict_types=1);

namespace Tests\HRD\Payroll;

use app\HRD\Contracts\HrValidationException;
use app\HRD\Modules\Payroll\Services\PayrollCalendarService;
use app\HRD\Support\TransactionManager;
use PHPUnit\Framework\TestCase;

final class PayrollCalendarServiceTest extends TestCase
{
    public function testAdminOverrideStoresPaidNationalHolidayAndAuditActor(): void
    {
        $connection = new PayrollCalendarFakeConnection();
        $id = (new PayrollCalendarService($connection, new TransactionManager($connection)))->override([
            'holiday_date' => '2026-09-17',
            'day_type' => 'national_holiday',
            'name' => 'Hari libur uji',
            'paid_minutes' => 480,
            'override_reason' => 'Koreksi surat keputusan',
        ], 1);

        self::assertSame(901, $id);
        self::assertSame('admin_override', $connection->inserted['source']);
        self::assertSame(480, $connection->inserted['paid_minutes']);
        self::assertSame(1, $connection->inserted['created_by']);
    }

    public function testCompanyWorkdayCannotAccidentallyAddPaidMinutes(): void
    {
        $connection = new PayrollCalendarFakeConnection();
        (new PayrollCalendarService($connection, new TransactionManager($connection)))->override([
            'holiday_date' => '2026-09-18',
            'day_type' => 'company_workday',
            'name' => 'Hari kerja pengganti',
            'paid_minutes' => 480,
            'override_reason' => 'Koreksi jadwal kantor',
        ], 1);

        self::assertSame(0, $connection->inserted['paid_minutes']);
        self::assertSame('company_workday', $connection->inserted['day_type']);
    }

    public function testInvalidOverrideReturnsFieldValidation(): void
    {
        $this->expectException(HrValidationException::class);
        (new PayrollCalendarService(new PayrollCalendarFakeConnection(), new TransactionManager(new PayrollCalendarFakeConnection())))->override([
            'holiday_date' => 'not-a-date',
            'name' => '',
            'override_reason' => '',
        ], 1);
    }
}

final class PayrollCalendarFakeConnection
{
    /** @var array<string,mixed> */
    public array $inserted = [];
    private bool $transaction = false;

    public function run(string $sql, mixed ...$params): array
    {
        return [];
    }

    public function insert(string $table, array $data): void
    {
        $this->inserted = $data;
    }

    public function update(string $table, array $data, array $where): void
    {
        $this->inserted = $data;
    }

    public function lastInsertId(): int
    {
        return 901;
    }

    public function beginTransaction(): void
    {
        $this->transaction = true;
    }

    public function commit(): void
    {
        $this->transaction = false;
    }

    public function rollBack(): void
    {
        $this->transaction = false;
    }

    public function inTransaction(): bool
    {
        return $this->transaction;
    }
}
