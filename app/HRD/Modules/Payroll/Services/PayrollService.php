<?php

declare(strict_types=1);

namespace app\HRD\Modules\Payroll\Services;

use app\HRD\Contracts\HrConflictException;
use app\HRD\Contracts\HrValidationException;
use app\HRD\Modules\BusinessTrip\Services\PayrollClaimService;
use app\HRD\Modules\Overtime\Services\OvertimePayrollSyncService;
use app\HRD\Modules\Payroll\Repositories\PayrollRepository;
use app\HRD\Modules\Payroll\Tax\Repositories\TaxBracketRepository;
use app\HRD\Support\TransactionManager;

final class PayrollService
{
    public function __construct(
        private readonly object $connection,
        private readonly PayrollRepository $repository,
        private readonly TransactionManager $transactions,
        private readonly ?PayrollCalculator $calculator = null,
        private readonly ?EffectiveCompensationResolver $compensationResolver = null
    ){}
    public function periods():array{return $this->repository->periods();}
    public function uatPolicy():array
    {
        $policy=$this->repository->activePolicy(date('Y-m-d'));
        $config=array_replace_recursive(PayrollPolicyService::defaults(),json_decode((string)($policy->config??'{}'),true)?:[]);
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
        $policy = array_replace_recursive(PayrollPolicyService::defaults(), json_decode((string) (($rows[0]->config ?? '{}')), true) ?: []);
        if (!empty($policy['pph21']['enabled']) && ($policy['pph21']['method'] ?? 'ter_monthly') === 'ter_monthly' && substr((string) $period->start_date, 5, 2) === '12') {
            throw new HrConflictException('Payroll Desember memerlukan rekonsiliasi PPh21 tahunan Pasal 17 sebelum dapat dihitung.');
        }
        $overtimeSync = new OvertimePayrollSyncService($this->connection);
        $tripClaims = new PayrollClaimService($this->connection);
        $dailyMinutes = (int) ($policy['work_schedule']['daily_minutes'] ?? PaidMinutesResolver::DAILY_MINUTES);
        $monthlyMinutes = (int) ($policy['work_schedule']['monthly_minutes'] ?? PaidMinutesResolver::MONTHLY_MINUTES);
        $paidMinutes = new PaidMinutesResolver($this->connection, $dailyMinutes, $monthlyMinutes);
        $overtimeClaims = $overtimeSync->getApprovedForPeriod((string) $period->start_date, (string) $period->end_date, (string) $period->attendance_cutoff);
        $tripClaimsForPeriod = $tripClaims->getVerifiedForPayroll((string) $period->start_date, (string) $period->end_date, (string) $period->attendance_cutoff);
        $count = 0;
        $calculator = $this->calculator ?? new PayrollCalculator(new Pph21TerCalculator(new TaxBracketRepository($this->connection)));
        $this->transactions->run(function () use ($period, $policy, &$count, $paidMinutes, $overtimeClaims, $tripClaimsForPeriod, $calculator): void {
            $this->connection->update('hr_payroll_periods', ['status' => 'calculating'], ['id' => (int) $period->id]);
            $resolver = $this->compensationResolver ?? new EffectiveCompensationResolver();
            foreach ($this->repository->employees() as $employee) {
                $resolvedCompensation = $resolver->resolve(
                    $employee,
                    $this->repository->effectiveCompensations((int) $employee->id, (string) $period->start_date),
                    (string) $period->start_date
                );
                if (!empty($resolvedCompensation['missing_base_salary'])) {
                    throw new HrConflictException('Komponen gaji pokok aktif belum diatur untuk karyawan ID ' . (int) $employee->id . '. Atur assignment gaji sebelum menghitung payroll.');
                }
                $paidTime = $paidMinutes->resolve((int) $employee->id, (string) $period->start_date, (string) $period->end_date);
                $employeeOvertime = array_values(array_filter($overtimeClaims, static fn($item): bool => (int) $item->employeeId === (int) $employee->id));
                $overtimeRate = $this->overtimeRate($resolvedCompensation['items']);
                if ($employeeOvertime !== [] && $overtimeRate === null) {
                    throw new HrConflictException('Tarif lembur per jam belum diatur untuk karyawan ID ' . (int) $employee->id . '. Atur komponen Upah Lembur per Jam sebelum menghitung payroll.');
                }
                $input = [
                    'compensation_items' => $resolvedCompensation['items'],
                    'assigned_contribution_categories' => $resolvedCompensation['assigned_contribution_categories'],
                    'shortage_base' => $resolvedCompensation['shortage_base'],
                    'ptkp_status' => (string) ($employee->ptkp_status ?? PtkpStatus::NONE),
                    'payroll_date' => (string) $period->start_date,
                    'attendance_minutes' => $paidTime['sources']['attendance'],
                    'paid_minutes' => $paidTime['paid_minutes'],
                    'paid_minutes_target' => $paidTime['target_minutes'],
                    'paid_time_sources' => $paidTime['sources'],
                ];
                $result = $calculator->calculate($input, $policy);
                $grossUpDetails = array_values(array_filter(
                    $result['details'],
                    static fn (array $detail): bool => ($detail['source'] ?? '') === 'payroll_gross_up'
                ));
                if ($grossUpDetails !== []) {
                    $result['details'] = array_values(array_filter(
                        $result['details'],
                        static fn (array $detail): bool => ($detail['source'] ?? '') !== 'payroll_gross_up'
                    ));
                }
                $existing = $this->repository->payroll((int) $period->id, (int) $employee->id);
                $tripClaimsForEmployee = array_values(array_filter($tripClaimsForPeriod, static fn($item): bool => (int) $item->employeeId === (int) $employee->id));
                $claimEarnings = 0.0;
                $claimDetails = [];
                foreach ($employeeOvertime as $claim) {
                    $claimAmount = round(((float) $claim->eligibleMinutes / 60) * (float) $overtimeRate, 2);
                    $claimEarnings += $claimAmount;
                    $claimDetails[] = [
                        'source' => 'overtime_approved',
                        'description' => 'Lembur approved ' . $claim->requestNumber,
                        'amount' => $claimAmount,
                        'quantity' => round((float) $claim->eligibleMinutes / 60, 2),
                        'rate' => (float) $overtimeRate,
                        'snapshot' => array_merge(get_object_vars($claim), ['hourly_rate' => $overtimeRate]),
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
                $compensationSnapshot = $resolvedCompensation['snapshot'];
                $compensationSnapshot['ptkp_status'] = $input['ptkp_status'];
                $compensationSnapshot['payroll_date'] = $input['payroll_date'];
                $compensationSnapshot['attendance_minutes'] = $input['attendance_minutes'];
                $compensationSnapshot['paid_minutes'] = $input['paid_minutes'];
                $compensationSnapshot['paid_minutes_target'] = $input['paid_minutes_target'];
                $compensationSnapshot['paid_time_sources'] = $input['paid_time_sources'];
                $compensationSnapshot['shortage_base'] = $input['shortage_base'];
                $compensationSnapshot['policy_id'] = (int) $period->policy_id;
                $compensationSnapshot['tax'] = $result['tax'] ?? null;
                $compensationSnapshotJson = json_encode($compensationSnapshot, JSON_UNESCAPED_UNICODE);
                $compensationSourceHash = hash('sha256', (string) $compensationSnapshotJson);
                $hash = hash('sha256', json_encode([
                    'compensation' => $compensationSnapshot,
                    'policy' => $policy,
                    'overtime' => array_map(static fn($claim): array => ['id' => $claim->id, 'minutes' => $claim->eligibleMinutes, 'rate' => $overtimeRate], $employeeOvertime),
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
                $this->connection->insert('hr_payroll_input_snapshots', ['payroll_id' => $payrollId, 'source' => 'employee_compensation', 'payload' => $compensationSnapshotJson, 'source_hash' => $compensationSourceHash, 'captured_at' => date('Y-m-d H:i:s')]);
                foreach ($result['details'] as $detail) {
                    $metadata = ['draft_policy' => (int) $period->policy_id];
                    if (is_array($detail['metadata'] ?? null)) {
                        $metadata = array_merge($metadata, $detail['metadata']);
                    }
                    $this->connection->insert('hr_payroll_details', [
                        'payroll_id' => $payrollId,
                        'component_id' => isset($detail['component_id']) && $detail['component_id'] !== null ? (int) $detail['component_id'] : null,
                        'source_type' => $detail['source'],
                        'source_id' => isset($detail['source_id']) && $detail['source_id'] !== null ? (int) $detail['source_id'] : null,
                        'description' => $detail['description'],
                        'quantity' => $detail['quantity'] ?? null,
                        'rate' => $detail['rate'] ?? null,
                        'amount' => $detail['amount'],
                        'metadata' => json_encode($metadata, JSON_UNESCAPED_UNICODE),
                    ]);
                }
                foreach ($claimDetails as $detail) {
                    $sourceId = $detail['source'] === 'overtime_approved'
                        ? (int)($detail['snapshot']['id'] ?? 0)
                        : (int)($detail['snapshot']['tripId'] ?? 0);
                    $this->connection->insert('hr_payroll_details', ['payroll_id' => $payrollId, 'source_type' => $detail['source'], 'source_id' => $sourceId ?: null, 'description' => $detail['description'], 'quantity' => $detail['quantity'] ?? null, 'rate' => $detail['rate'] ?? null, 'amount' => $detail['amount'], 'metadata' => json_encode(['draft_policy' => (int) $period->policy_id, 'snapshot' => $detail['snapshot']], JSON_UNESCAPED_UNICODE)]);
                }
                foreach ($grossUpDetails as $detail) {
                    $metadata = array_merge(['draft_policy' => (int) $period->policy_id], is_array($detail['metadata'] ?? null) ? $detail['metadata'] : []);
                    $this->connection->insert('hr_payroll_details', [
                        'payroll_id' => $payrollId,
                        'component_id' => null,
                        'source_type' => $detail['source'],
                        'source_id' => null,
                        'description' => $detail['description'],
                        'quantity' => null,
                        'rate' => null,
                        'amount' => $detail['amount'],
                        'metadata' => json_encode($metadata, JSON_UNESCAPED_UNICODE),
                    ]);
                }
                $this->connection->insert('hr_payroll_input_snapshots', ['payroll_id' => $payrollId, 'source' => 'overtime_approved', 'payload' => json_encode(['items' => $employeeOvertime, 'hourly_rate' => $overtimeRate], JSON_UNESCAPED_UNICODE), 'source_hash' => hash('sha256', json_encode(['items' => $employeeOvertime, 'hourly_rate' => $overtimeRate], JSON_UNESCAPED_UNICODE)), 'captured_at' => date('Y-m-d H:i:s')]);
                $this->connection->insert('hr_payroll_input_snapshots', ['payroll_id' => $payrollId, 'source' => 'paid_time', 'payload' => json_encode($paidTime, JSON_UNESCAPED_UNICODE), 'source_hash' => hash('sha256', json_encode($paidTime, JSON_UNESCAPED_UNICODE)), 'captured_at' => date('Y-m-d H:i:s')]);
                $this->connection->insert('hr_payroll_input_snapshots', ['payroll_id' => $payrollId, 'source' => 'trip_verified', 'payload' => json_encode($tripClaimsForEmployee, JSON_UNESCAPED_UNICODE), 'source_hash' => hash('sha256', json_encode($tripClaimsForEmployee, JSON_UNESCAPED_UNICODE)), 'captured_at' => date('Y-m-d H:i:s')]);
                $count++;
            }
            $this->connection->update('hr_payroll_periods', ['status' => 'review', 'version' => (int) $period->version + 1], ['id' => (int) $period->id]);
        });
        return $count;
    }
    /** @param list<array<string,mixed>> $items */
    private function overtimeRate(array $items): ?float
    {
        foreach ($items as $item) {
            if (($item['category'] ?? '') === 'overtime' && ($item['calculation_basis'] ?? '') === 'hourly' && ($item['treatment'] ?? '') === 'employee_earning') {
                $amount = (float) ($item['amount'] ?? 0);
                return $amount > 0 ? $amount : null;
            }
        }
        return null;
    }
    private function date(string $value):?string{return preg_match('/^\d{4}-\d{2}-\d{2}$/',$value)&&checkdate((int)substr($value,5,2),(int)substr($value,8,2),(int)substr($value,0,4))?$value:null;}
}
