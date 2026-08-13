<?php

declare(strict_types=1);

namespace app\HRD\Modules\Payroll\Services;

use app\HRD\Contracts\HrConflictException;
use app\HRD\Contracts\HrValidationException;
use app\HRD\Modules\BusinessTrip\Services\PayrollClaimService;
use app\HRD\Modules\Overtime\Services\OvertimePayrollSyncService;
use app\HRD\Modules\Payroll\Repositories\PayrollRepository;
use app\HRD\Support\TransactionManager;

final class PayrollService
{
    public function __construct(private readonly object $connection,private readonly PayrollRepository $repository,private readonly TransactionManager $transactions,private readonly ?PayrollCalculator $calculator=null){}
    public function periods():array{return $this->repository->periods();}
    public function uatPolicy():array
    {
        $policy=$this->repository->activePolicy(date('Y-m-d'));
        $config=json_decode((string)($policy->config??'{}'),true)?:[];
        return [
            'policy'=>$policy,
            'components'=>$this->repository->components(),
            'bpjs_enabled'=>(bool)($config['bpjs']['enabled']??false),
            'pph21_enabled'=>(bool)($config['pph21']['enabled']??false),
            'finalization_enabled'=>(bool)($config['finalization_enabled']??false),
            'config'=>$config,
        ];
    }
    public function createPeriod(array $input):int
    {
        $start=$this->date((string)($input['start_date']??''));
        $end=$this->date((string)($input['end_date']??''));
        $cutoff=$this->date((string)($input['attendance_cutoff']??''));
        $payment=$this->date((string)($input['payment_date']??''));
        if(!$start||!$end||!$cutoff||!$payment||$end<$start||$cutoff<$start||$cutoff>$end||$payment<$end){
            throw new HrValidationException('Data periode payroll tidak valid. Pastikan tanggal dan cutoff berada pada rentang yang benar.');
        }
        $policy=$this->repository->policy($start);
        if(!$policy)throw new HrValidationException('Kebijakan payroll belum tersedia.');
        $code=trim((string)($input['code']??''));
        if($code==='')$code='PAY-'.str_replace('-','',substr($start,0,7));

        return (int)$this->transactions->run(function()use($code,$start,$end,$cutoff,$payment,$policy):int{
            if($this->repository->periodByCode($code,true))throw new HrConflictException('Kode periode payroll sudah digunakan.');
            $overlap=$this->repository->overlappingPeriod($start,$end);
            if($overlap){
                throw new HrConflictException('Periode payroll bertumpang tindih dengan '.$overlap->code.' ('.$overlap->start_date.' s/d '.$overlap->end_date.').');
            }
            $this->connection->insert('hr_payroll_periods',['code'=>$code,'start_date'=>$start,'end_date'=>$end,'attendance_cutoff'=>$cutoff,'payment_date'=>$payment,'policy_id'=>(int)$policy->id,'status'=>'draft']);
            return(int)$this->connection->lastInsertId();
        });
    }
    public function calculate(int $periodId): int
    {
        $period = $this->repository->period($periodId, true);
        if (!$period) throw new HrValidationException('Periode payroll tidak ditemukan.');
        if (!in_array($period->status, ['draft', 'calculating', 'review'], true)) throw new HrConflictException('Periode payroll tidak dapat dihitung ulang.');
        $rows = $this->connection->run('SELECT config FROM hr_payroll_policies WHERE id=? LIMIT 1', (int) $period->policy_id);
        $policy = json_decode((string) (($rows[0]->config ?? '{}')), true) ?: [];
        $yearMonth = substr((string) $period->start_date, 0, 7);
        if (!empty($policy['pph21']['enabled']) && ($policy['pph21']['method'] ?? 'ter_monthly') === 'ter_monthly' && substr($yearMonth, 5, 2) === '12') {
            throw new HrConflictException('Payroll Desember memerlukan rekonsiliasi PPh21 tahunan Pasal 17 sebelum dapat dihitung.');
        }
        $overtimeSync = new OvertimePayrollSyncService($this->connection);
        $tripClaims = new PayrollClaimService($this->connection);
        $count = 0;
        $this->transactions->run(function () use ($period, $policy, &$count, $overtimeSync, $tripClaims, $yearMonth): void {
            $this->connection->update('hr_payroll_periods', ['status' => 'calculating'], ['id' => (int) $period->id]);
            foreach ($this->repository->employees() as $employee) {
                $input = ['base_salary' => (float) $employee->base_salary, 'fixed_allowance' => (float) $employee->fixed_allowance, 'other_allowance' => (float) $employee->other_allowance, 'tax_status'=>(string)($employee->tax_status??''), 'attendance_minutes'=>$this->repository->attendanceMinutes((int)$employee->id,(string)$period->start_date,(string)$period->end_date)];
                $result = ($this->calculator ?? new PayrollCalculator())->calculate($input, $policy);
                $existing = $this->repository->payroll((int) $period->id, (int) $employee->id);
                $overtimeClaims = array_values(array_filter($overtimeSync->getApprovedForMonth($yearMonth), static fn($item): bool => (int) $item->employeeId === (int) $employee->id));
                $tripClaimsForEmployee = array_values(array_filter($tripClaims->getPendingClaims((string) $period->start_date, (string) $period->end_date), static fn($item): bool => (int) $item->employeeId === (int) $employee->id));
                $claimEarnings = 0.0;
                $claimDetails = [];
                foreach ($overtimeClaims as $claim) {
                    $claimEarnings += (float) $claim->amount;
                    $claimDetails[] = [
                        'source' => 'overtime_approved',
                        'description' => 'Lembur approved ' . $claim->requestNumber,
                        'amount' => (float) $claim->amount,
                        'snapshot' => get_object_vars($claim),
                    ];
                }
                foreach ($tripClaimsForEmployee as $claim) {
                    $claimEarnings += (float) $claim->payableAmount;
                    $claimDetails[] = [
                        'source' => 'trip_verified',
                        'description' => 'Klaim dinas verified ' . $claim->tripNumber,
                        'amount' => (float) $claim->payableAmount,
                        'snapshot' => [
                            'employeeId' => $claim->employeeId,
                            'tripId' => $claim->tripId,
                            'tripNumber' => $claim->tripNumber,
                            'payableAmount' => $claim->payableAmount,
                            'postingReference' => $claim->postingReference,
                            'verifiedAt' => $claim->verifiedAt,
                        ],
                    ];
                }
                $hash = hash('sha256', json_encode([
                    'compensation' => $input,
                    'policy' => $policy,
                    'overtime' => array_map(static fn($claim): array => ['id' => $claim->id, 'amount' => $claim->amount], $overtimeClaims),
                    'trip' => array_map(static fn($claim): array => ['id' => $claim->tripId, 'amount' => $claim->payableAmount], $tripClaimsForEmployee),
                ], JSON_UNESCAPED_UNICODE));
                $result['gross'] = round($result['gross'] + $claimEarnings, 2);
                $result['net'] = round($result['net'] + $claimEarnings, 2);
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
                foreach ($claimDetails as $detail) {
                    $sourceId = $detail['source'] === 'overtime_approved'
                        ? (int)($detail['snapshot']['id'] ?? 0)
                        : (int)($detail['snapshot']['tripId'] ?? 0);
                    $this->connection->insert('hr_payroll_details', ['payroll_id' => $payrollId, 'source_type' => $detail['source'], 'source_id' => $sourceId ?: null, 'description' => $detail['description'], 'amount' => $detail['amount'], 'metadata' => json_encode(['draft_policy' => (int) $period->policy_id, 'snapshot' => $detail['snapshot']], JSON_UNESCAPED_UNICODE)]);
                }
                $this->connection->insert('hr_payroll_input_snapshots', ['payroll_id' => $payrollId, 'source' => 'overtime_approved', 'payload' => json_encode($overtimeClaims, JSON_UNESCAPED_UNICODE), 'source_hash' => hash('sha256', json_encode($overtimeClaims, JSON_UNESCAPED_UNICODE)), 'captured_at' => date('Y-m-d H:i:s')]);
                $this->connection->insert('hr_payroll_input_snapshots', ['payroll_id' => $payrollId, 'source' => 'trip_verified', 'payload' => json_encode($tripClaimsForEmployee, JSON_UNESCAPED_UNICODE), 'source_hash' => hash('sha256', json_encode($tripClaimsForEmployee, JSON_UNESCAPED_UNICODE)), 'captured_at' => date('Y-m-d H:i:s')]);
                $count++;
            }
            $this->connection->update('hr_payroll_periods', ['status' => 'review', 'version' => (int) $period->version + 1], ['id' => (int) $period->id]);
        });
        return $count;
    }
    private function date(string $value):?string{return preg_match('/^\d{4}-\d{2}-\d{2}$/',$value)&&checkdate((int)substr($value,5,2),(int)substr($value,8,2),(int)substr($value,0,4))?$value:null;}
}
