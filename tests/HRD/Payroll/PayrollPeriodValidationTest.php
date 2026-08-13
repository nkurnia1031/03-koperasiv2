<?php

declare(strict_types=1);

namespace Tests\HRD\Payroll;

use app\HRD\Contracts\HrConflictException;
use app\HRD\Modules\Payroll\Repositories\PayrollRepository;
use app\HRD\Modules\Payroll\Services\PayrollService;
use app\HRD\Support\TransactionManager;
use PHPUnit\Framework\TestCase;

final class PayrollPeriodValidationTest extends TestCase
{
    public function testOverlappingPeriodIsRejectedBeforeInsert(): void
    {
        $connection=new class {
            public function run(string $sql,mixed ...$params):array
            {
                if(str_contains($sql,'hr_payroll_policies'))return [(object)['id'=>1]];
                if(str_contains($sql,'hr_payroll_periods')&&str_contains($sql,'code=?'))return [];
                if(str_contains($sql,'hr_payroll_periods'))return [(object)['id'=>9,'code'=>'PAY-EXISTING','start_date'=>'2026-08-01','end_date'=>'2026-08-31']];
                return [];
            }
            public function beginTransaction():void{}
            public function commit():void{}
            public function inTransaction():bool{return false;}
            public function insert(string $table,array $data):void{self::fail('Insert tidak boleh dipanggil untuk periode bertumpang tindih.');}
            public function lastInsertId():int{return 0;}
        };
        $service=new PayrollService($connection,new PayrollRepository($connection),new TransactionManager($connection));

        $this->expectException(HrConflictException::class);
        $this->expectExceptionMessage('Periode payroll bertumpang tindih');
        $service->createPeriod([
            'code'=>'PAY-OVERLAP',
            'start_date'=>'2026-08-15',
            'end_date'=>'2026-09-14',
            'attendance_cutoff'=>'2026-08-31',
            'payment_date'=>'2026-09-20',
        ]);
    }
}
