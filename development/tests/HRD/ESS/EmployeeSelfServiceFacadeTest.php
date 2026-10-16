<?php

declare(strict_types=1);

namespace Tests\HRD\ESS;

use app\HRD\Modules\ESS\Repositories\EssRepository;
use app\HRD\Modules\ESS\Services\EmployeeSelfServiceFacade;
use app\HRD\Modules\Workflow\Services\WorkflowServiceFactory;
use PHPUnit\Framework\TestCase;

final class EmployeeSelfServiceFacadeTest extends TestCase
{
    public function testEachActorIsMappedToOwnEmployeeBeforeAnyPersonalQuery(): void
    {
        $connection = new EssFakeConnection();
        $facade = new EmployeeSelfServiceFacade(new EssRepository($connection), WorkflowServiceFactory::make($connection));

        $first = $facade->home(101);
        $second = $facade->home(202);

        self::assertSame(11, $first['employee']->id);
        self::assertSame(22, $second['employee']->id);
        self::assertSame(11, $first['today']->employee_id);
        self::assertSame(22, $second['today']->employee_id);
        self::assertContains(11, $connection->attendanceEmployeeIds);
        self::assertContains(22, $connection->attendanceEmployeeIds);
    }

    public function testActorWithoutActiveEmployeeProfileGetsNoPersonalDomainData(): void
    {
        $connection = new EssFakeConnection();
        $facade = new EmployeeSelfServiceFacade(new EssRepository($connection), WorkflowServiceFactory::make($connection));

        $home = $facade->home(999);

        self::assertNull($home['employee']);
        self::assertNull($home['today']);
        self::assertSame([], $home['leaveBalances']);
        self::assertSame([], $connection->attendanceEmployeeIds);
    }
}

final class EssFakeConnection
{
    /** @var list<int> */
    public array $attendanceEmployeeIds = [];

    public function run(string $sql, mixed ...$params): array
    {
        if (str_contains($sql, 'FROM hr_employees e')) {
            $actorId = (int) ($params[0] ?? 0);
            $employees = [
                101 => (object) ['id' => 11, 'nama' => 'Karyawan Satu', 'employee_number' => 'EMP-001', 'employment_type' => 'permanent'],
                202 => (object) ['id' => 22, 'nama' => 'Karyawan Dua', 'employee_number' => 'EMP-002', 'employment_type' => 'contract'],
            ];
            return isset($employees[$actorId]) ? [$employees[$actorId]] : [];
        }
        if (str_contains($sql, 'FROM hr_attendances WHERE employee_id')) {
            $employeeId = (int) ($params[0] ?? 0);
            $this->attendanceEmployeeIds[] = $employeeId;
            return [(object) ['employee_id' => $employeeId, 'check_in_at' => null, 'check_out_at' => null]];
        }
        if (str_contains($sql, 'FROM hr_leave_balances')) return [];
        if (str_contains($sql, 'COUNT(*) total')) return [(object) ['total' => 0]];
        if (str_contains($sql, 'FROM hr_payrolls')) return [];
        if (str_contains($sql, 'FROM hr_notifications')) return [];
        if (str_contains($sql, 'FROM hr_account_roles')) return [];
        return [];
    }
}
