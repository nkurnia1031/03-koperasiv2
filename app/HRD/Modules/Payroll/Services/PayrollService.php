<?php

declare(strict_types=1);

namespace app\HRD\Modules\Payroll\Services;

use app\HRD\Contracts\HrConflictException;
use app\HRD\Contracts\HrValidationException;
use app\HRD\Modules\Payroll\Repositories\PayrollRepository;
use app\HRD\Support\TransactionManager;

final class PayrollService
{
    public function __construct(private readonly object $connection,private readonly PayrollRepository $repository,private readonly TransactionManager $transactions,private readonly ?PayrollCalculator $calculator=null){}
    public function periods():array{return $this->repository->periods();}
    public function createPeriod(array $input):int{$start=$this->date((string)($input['start_date']??''));$end=$this->date((string)($input['end_date']??''));$cutoff=$this->date((string)($input['attendance_cutoff']??''));$payment=$this->date((string)($input['payment_date']??''));if(!$start||!$end||!$cutoff||!$payment||$end<$start)throw new HrValidationException('Data periode payroll tidak valid.');$policy=$this->repository->policy($start);if(!$policy)throw new HrValidationException('Kebijakan payroll belum tersedia.');$code=trim((string)($input['code']??''));if($code==='')$code='PAY-'.str_replace('-','',substr($start,0,7));$this->connection->insert('hr_payroll_periods',['code'=>$code,'start_date'=>$start,'end_date'=>$end,'attendance_cutoff'=>$cutoff,'payment_date'=>$payment,'policy_id'=>(int)$policy->id,'status'=>'draft']);return(int)$this->connection->lastInsertId();}
    public function calculate(int $periodId): int
    {
        $period = $this->repository->period($periodId, true);
        if (!$period) throw new HrValidationException('Periode payroll tidak ditemukan.');
        if (!in_array($period->status, ['draft', 'calculating', 'review'], true)) throw new HrConflictException('Periode payroll tidak dapat dihitung ulang.');
        $rows = $this->connection->run('SELECT config FROM hr_payroll_policies WHERE id=? LIMIT 1', (int) $period->policy_id);
        $policy = json_decode((string) (($rows[0]->config ?? '{}')), true) ?: [];
        $count = 0;
        $this->transactions->run(function () use ($period, $policy, &$count): void {
            $this->connection->update('hr_payroll_periods', ['status' => 'calculating'], ['id' => (int) $period->id]);
            foreach ($this->repository->employees() as $employee) {
                $input = ['base_salary' => (float) $employee->base_salary, 'fixed_allowance' => (float) $employee->fixed_allowance, 'other_allowance' => (float) $employee->other_allowance];
                $result = ($this->calculator ?? new PayrollCalculator())->calculate($input, $policy);
                $hash = hash('sha256', json_encode([$input, $policy], JSON_UNESCAPED_UNICODE));
                $existing = $this->repository->payroll((int) $period->id, (int) $employee->id);
                if ($existing) {
                    $this->connection->update('hr_payrolls', ['gross' => $result['gross'], 'deductions' => $result['deductions'], 'net' => $result['net'], 'input_hash' => $hash, 'status' => 'draft', 'calculated_at' => date('Y-m-d H:i:s')], ['id' => (int) $existing->id]);
                    $payrollId = (int) $existing->id;
                    $this->connection->delete('hr_payroll_details', ['payroll_id' => $payrollId]);
                    $this->connection->delete('hr_payroll_input_snapshots', ['payroll_id' => $payrollId]);
                } else {
                    $this->connection->insert('hr_payrolls', ['period_id' => (int) $period->id, 'employee_id' => (int) $employee->id, 'gross' => $result['gross'], 'deductions' => $result['deductions'], 'net' => $result['net'], 'status' => 'draft', 'input_hash' => $hash, 'calculated_at' => date('Y-m-d H:i:s')]);
                    $payrollId = (int) $this->connection->lastInsertId();
                }
                $this->connection->insert('hr_payroll_input_snapshots', ['payroll_id' => $payrollId, 'source' => 'employee_compensation', 'payload' => json_encode($input), 'source_hash' => $hash, 'captured_at' => date('Y-m-d H:i:s')]);
                foreach ($result['details'] as $detail) $this->connection->insert('hr_payroll_details', ['payroll_id' => $payrollId, 'source_type' => $detail['source'], 'description' => $detail['description'], 'amount' => $detail['amount'], 'metadata' => json_encode(['draft_policy' => (int) $period->policy_id])]);
                $count++;
            }
            $this->connection->update('hr_payroll_periods', ['status' => 'review', 'version' => (int) $period->version + 1], ['id' => (int) $period->id]);
        });
        return $count;
    }
    private function date(string $value):?string{return preg_match('/^\d{4}-\d{2}-\d{2}$/',$value)&&checkdate((int)substr($value,5,2),(int)substr($value,8,2),(int)substr($value,0,4))?$value:null;}
}
