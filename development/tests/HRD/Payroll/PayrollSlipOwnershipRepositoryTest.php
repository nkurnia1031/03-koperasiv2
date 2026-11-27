<?php

declare(strict_types=1);

namespace Tests\HRD\Payroll;

use app\HRD\Modules\Payroll\Repositories\PayrollRepository;
use PHPUnit\Framework\TestCase;

final class PayrollSlipOwnershipRepositoryTest extends TestCase
{
    public function testEmployeeSlipHistoryIsScopedToOwnAccountAndLatestFinalRevision(): void
    {
        $connection = new PayrollSlipOwnershipTestConnection();
        $repository = new PayrollRepository($connection);

        $repository->finalizedSlipsForAccount(123);

        self::assertCount(1, $connection->queries);
        self::assertStringContainsString('e.idAnggota=?', $connection->queries[0]['sql']);
        self::assertStringContainsString("s.status='final'", $connection->queries[0]['sql']);
        self::assertStringContainsString('JOIN hr_payroll_finalizations f ON f.id=s.finalization_id AND f.period_id=s.period_id', $connection->queries[0]['sql']);
        self::assertStringContainsString('NOT EXISTS', $connection->queries[0]['sql']);
        self::assertSame([123], $connection->queries[0]['params']);
    }

    public function testEmployeeSlipDetailRequiresTheSignedInAccountAndPeriod(): void
    {
        $connection = new PayrollSlipOwnershipTestConnection();
        $repository = new PayrollRepository($connection);

        $repository->finalizedSlipForAccountPeriod(123, 5);

        self::assertCount(1, $connection->queries);
        self::assertStringContainsString('e.idAnggota=? AND s.period_id=?', $connection->queries[0]['sql']);
        self::assertStringContainsString("s.status='final'", $connection->queries[0]['sql']);
        self::assertStringContainsString('ORDER BY COALESCE(f.revision_no,0) DESC,f.id DESC', $connection->queries[0]['sql']);
        self::assertSame([123, 5], $connection->queries[0]['params']);
    }
}

final class PayrollSlipOwnershipTestConnection
{
    /** @var list<array{sql:string,params:list<mixed>}> */
    public array $queries = [];

    public function run(string $sql, mixed ...$params): array
    {
        $this->queries[] = ['sql' => $sql, 'params' => $params];

        return [];
    }
}
