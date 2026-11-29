<?php

declare(strict_types=1);

namespace app\HRD\Modules\Payroll\Services;

use app\HRD\Modules\Payroll\Components\SalaryComponentFormulaCatalog;
use app\HRD\Contracts\HrConflictException;
use app\HRD\Contracts\HrAuthorizationException;
use app\HRD\Contracts\HrValidationException;
use app\HRD\Modules\BusinessTrip\Services\PayrollClaimService;
use app\HRD\Modules\Payroll\Repositories\PayrollAdjustmentRepository;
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
    public function calculate(int $periodId, int $actorId): array
    {
        return $this->calculateRevision($periodId, $actorId, null, []);
    }

    /** @return array{run_id:int,revision:int,status:string,employees:int,blockers:array} */
    public function recalculate(int $periodId, int $actorId, int $expectedRevision, array $lateOvertimeSourceIds = []): array
    {
        return $this->calculateRevision($periodId, $actorId, $expectedRevision, $lateOvertimeSourceIds);
    }

    /** @return array{id:int,period_id:int,revision:int,employee_id:int,component_code:string,source_code:string,actor_id:int,confirmed_at:string} */
    public function confirmZeroQuantity(
        int $periodId,
        int $expectedRevision,
        int $employeeId,
        string $componentCode,
        string $sourceCode,
        string $sourceHash,
        int $actorId
    ): array {
        if ($actorId < 0) {
            throw new HrAuthorizationException('Aktor konfirmasi kuantitas nol tidak valid.');
        }

        return $this->transactions->run(function () use ($periodId, $expectedRevision, $employeeId, $componentCode, $sourceCode, $sourceHash, $actorId): array {
            $period = $this->repository->period($periodId, true);
            if ($period === null) {
                throw new HrValidationException('Periode payroll tidak ditemukan.');
            }
            $run = $this->repository->latestCalculationRun($periodId, true);
            if ($run === null || (int) $run->revision_no !== $expectedRevision || (string) $run->status !== 'incomplete') {
                throw new HrConflictException('Konfirmasi nol harus merujuk revisi incomplete yang masih terbaru.');
            }
            $snapshot = $this->repository->calculationRunEmployee((int) $run->id, $employeeId);
            if ($snapshot === null) {
                throw new HrValidationException('Snapshot karyawan pada revisi tersebut tidak ditemukan.');
            }
            $input = json_decode((string) $snapshot->input_payload, true) ?: [];
            $source = $input['quantity_sources'][$sourceCode] ?? null;
            if (!is_array($source)
                || ($source['status'] ?? '') !== 'valid'
                || (float) ($source['quantity'] ?? -1) !== 0.0
                || !hash_equals((string) ($source['source_hash'] ?? ''), $sourceHash)) {
                throw new HrValidationException('Sumber kuantitas nol tidak cocok dengan snapshot dan hash sumber.');
            }
            $component = null;
            foreach (($input['compensation_items'] ?? []) as $item) {
                if (($item['component_code'] ?? '') === $componentCode) {
                    $component = $item;
                    break;
                }
            }
            if (!is_array($component) || (string) ($component['quantity_source_code'] ?? '') !== $sourceCode) {
                throw new HrValidationException('Komponen tidak menggunakan sumber kuantitas yang dikonfirmasi.');
            }

            $confirmedAt = date('Y-m-d H:i:s');
            try {
                $this->connection->insert('hr_payroll_zero_confirmations', [
                    'period_id' => $periodId,
                    'run_id' => (int) $run->id,
                    'revision_no' => $expectedRevision,
                    'employee_id' => $employeeId,
                    'component_code' => $componentCode,
                    'source_code' => $sourceCode,
                    'source_hash' => $sourceHash,
                    'actor_id' => $actorId,
                    'confirmed_at' => $confirmedAt,
                    'consumed_by_run_id' => null,
                ]);
            } catch (\Throwable $exception) {
                if (!$this->isUniqueConstraintViolation($exception)) {
                    throw $exception;
                }
                throw new HrConflictException('Konfirmasi nol pada komponen dan sumber ini sudah pernah dicatat.');
            }

            return [
                'id' => (int) $this->connection->lastInsertId(),
                'period_id' => $periodId,
                'revision' => $expectedRevision,
                'employee_id' => $employeeId,
                'component_code' => $componentCode,
                'source_code' => $sourceCode,
                'actor_id' => $actorId,
                'confirmed_at' => $confirmedAt,
            ];
        });
    }

    private function calculateRevision(int $periodId, int $actorId, ?int $expectedRevision, array $lateOvertimeSourceIds): array
    {
        if ($actorId < 0) {
            throw new HrAuthorizationException('Aktor kalkulasi payroll tidak valid.');
        }
        $requestedLateIds = [];
        foreach ($lateOvertimeSourceIds as $sourceId) {
            if (!is_scalar($sourceId) || filter_var($sourceId, FILTER_VALIDATE_INT) === false || (int) $sourceId <= 0) {
                throw new HrValidationException('Pilihan sumber lembur tidak valid. Muat ulang daftar lembur periode ini.');
            }
            $requestedLateIds[] = (int) $sourceId;
        }
        $requestedLateIds = array_values(array_unique($requestedLateIds));

        $period = $this->repository->period($periodId);
        if (!$period) throw new HrValidationException('Periode payroll tidak ditemukan.');
        if (!in_array($period->status, ['draft', 'calculating', 'review'], true)) throw new HrConflictException('Periode payroll tidak dapat dihitung ulang.');
        $rows = $this->connection->run('SELECT config FROM hr_payroll_policies WHERE id=? LIMIT 1', (int) $period->policy_id);
        $policy = array_replace_recursive(PayrollPolicyService::defaults(), json_decode((string) (($rows[0]->config ?? '{}')), true) ?: []);
        if (!empty($policy['pph21']['enabled']) && ($policy['pph21']['method'] ?? 'ter_monthly') === 'ter_monthly' && substr((string) $period->start_date, 5, 2) === '12') {
            throw new HrConflictException('Payroll Desember memerlukan rekonsiliasi PPh21 tahunan Pasal 17 sebelum dapat dihitung.');
        }
        $tripClaims = new PayrollClaimService($this->connection);
        $dailyMinutes = (int) ($policy['work_schedule']['daily_minutes'] ?? PaidMinutesResolver::DAILY_MINUTES);
        $monthlyMinutes = (int) ($policy['work_schedule']['monthly_minutes'] ?? PaidMinutesResolver::MONTHLY_MINUTES);
        $tripClaimsForPeriod = $tripClaims->getVerifiedForPayroll((string) $period->start_date, (string) $period->end_date, (string) $period->attendance_cutoff);
        $count = 0;
        $calculator = $this->calculator ?? new PayrollCalculator(new Pph21TerCalculator(new TaxBracketRepository($this->connection)));
        $adjustmentRepository = new PayrollAdjustmentRepository($this->connection);
        $adjustmentProjection = new PayrollAdjustmentPreviewService($calculator);
        $quantitySources = new PayrollQuantitySourceRegistry([
            new PaidMinutesQuantityProvider($this->connection, $dailyMinutes, $monthlyMinutes),
            new ValidatedAttendanceDaysProvider($this->connection),
            new ApprovedOvertimeHoursPreviousMonthProvider($this->connection),
        ]);
        $runResult = $this->transactions->run(function () use ($period, $periodId, $actorId, $expectedRevision, $requestedLateIds, $policy, &$count, $quantitySources, $tripClaimsForPeriod, $calculator, $adjustmentRepository, $adjustmentProjection): array {
            $lockedPeriod = $this->repository->period($periodId, true);
            if ($lockedPeriod === null || (int) $lockedPeriod->version !== (int) $period->version) {
                throw new HrConflictException('Periode payroll berubah saat kalkulasi dimulai. Muat ulang lalu coba lagi.');
            }
            if ($adjustmentRepository->blockingApprovalForPeriod($periodId) !== null) {
                throw new HrConflictException('Revisi payroll tidak dapat diganti selama approval masih berjalan atau sudah disetujui.');
            }
            $latestRun = $this->repository->latestCalculationRun($periodId, true);
            if ($expectedRevision === null && $latestRun !== null) {
                throw new HrConflictException('Periode sudah pernah dihitung. Gunakan recalculate eksplisit dengan expected revision terbaru.');
            }
            if ($expectedRevision !== null && ($latestRun === null || (int) $latestRun->revision_no !== $expectedRevision)) {
                throw new HrConflictException('Expected revision payroll sudah kedaluwarsa. Muat ulang riwayat run sebelum menghitung ulang.');
            }
            $revision = $latestRun === null ? 1 : (int) $latestRun->revision_no + 1;
            $operation = $expectedRevision === null ? 'initial' : 'recalculate';
            $runRequestedAt = date('Y-m-d H:i:s');
            $preparedEmployees = [];
            $allBlockers = [];
            $lateRowsByEmployee = [];
            if ($requestedLateIds !== []) {
                $selectedLateRows = $this->repository->selectedLateOvertimeSourcesForPeriod($lockedPeriod, $requestedLateIds, true);
                $matchedLateIds = array_map(static fn (object $row): int => (int) $row->id, $selectedLateRows);
                if (array_diff($requestedLateIds, $matchedLateIds) !== []) {
                    throw new HrValidationException('Lembur pilihan harus berasal dari bulan sebelumnya dan disetujui setelah cutoff periode ini.');
                }
                foreach ($selectedLateRows as $selectedLateRow) {
                    $lateRowsByEmployee[(int) $selectedLateRow->employee_id][] = $selectedLateRow;
                }
            }

            $resolver = $this->compensationResolver ?? new EffectiveCompensationResolver();
            $globalComponentStatuses = $this->repository->globalComponentStatuses((string) $period->end_date);
            foreach ($this->repository->employees() as $employee) {
                $resolvedCompensation = $resolver->resolve(
                    $employee,
                    $this->repository->effectiveCompensations((int) $employee->id, (string) $period->start_date, (string) $period->end_date),
                    (string) $period->start_date,
                    (string) $period->end_date,
                    $globalComponentStatuses
                );
                $sourceContext = new PayrollQuantitySourceContext(
                    (int) $employee->id,
                    (string) $period->start_date,
                    (string) $period->end_date,
                    (string) $period->attendance_cutoff
                );
                $resolvedSources = [
                    'paid_minutes' => $quantitySources->resolve('paid_minutes', $sourceContext)->toArray(),
                    'validated_attendance_days' => $quantitySources->resolve('validated_attendance_days', $sourceContext)->toArray(),
                    'approved_overtime_hours_previous_month' => $quantitySources->resolve('approved_overtime_hours_previous_month', $sourceContext)->toArray(),
                ];
                $lateRows = $lateRowsByEmployee[(int) $employee->id] ?? [];
                $resolvedSources['approved_overtime_hours_previous_month'] = $this->prepareOvertimeSource(
                    $resolvedSources['approved_overtime_hours_previous_month'],
                    $lateRows,
                    (int) $period->id
                );
                $sourceIds = $resolvedSources['approved_overtime_hours_previous_month']['source_ids'] ?? [];
                $allocations = $this->repository->overtimeAllocations($sourceIds, true);
                foreach ($allocations as $sourceId => $allocation) {
                    if ((int) ($allocation->review_required ?? 0) === 1) {
                        throw new HrConflictException('Riwayat alokasi lembur sumber ini ambigu dan perlu review sebelum payroll dihitung ulang.');
                    }
                    if ((int) $allocation->target_period_id !== (int) $period->id) {
                        $resolvedSources['approved_overtime_hours_previous_month'] = $this->withoutOvertimeSource(
                            $resolvedSources['approved_overtime_hours_previous_month'],
                            (int) $sourceId
                        );
                    }
                }
                $paidTime = $resolvedSources['paid_minutes']['source_metadata']['paid_time'] ?? [
                    'paid_minutes' => 0,
                    'target_minutes' => $monthlyMinutes,
                    'sources' => ['attendance' => 0, 'permission' => 0, 'national_holiday' => 0, 'business_trip' => 0],
                    'days' => [],
                    'source_ids' => [],
                ];
                foreach ($resolvedCompensation['items'] as $item) {
                    $formula = (string) ($item['formula_type'] ?? '');
                    $sourceCode = (string) ($item['quantity_source_code'] ?? '');
                    if (SalaryComponentFormulaCatalog::usesQuantitySourceRegistry($formula) && $sourceCode !== '' && !array_key_exists($sourceCode, $resolvedSources)) {
                        $resolvedSources[$sourceCode] = $quantitySources->resolve($sourceCode, $sourceContext)->toArray();
                    }
                }
                $input = [
                    'compensation_items' => $resolvedCompensation['items'],
                    'missing_components' => $resolvedCompensation['missing_components'],
                    'assigned_contribution_categories' => $resolvedCompensation['assigned_contribution_categories'],
                    'shortage_base' => $resolvedCompensation['shortage_base'],
                    'ptkp_status' => (string) ($employee->ptkp_status ?? ''),
                    'payroll_date' => (string) $period->start_date,
                    'attendance_minutes' => $paidTime['sources']['attendance'],
                    'paid_minutes' => $paidTime['paid_minutes'],
                    'paid_minutes_target' => $paidTime['target_minutes'],
                    'paid_time_sources' => $paidTime['sources'],
                    'quantity_sources' => $resolvedSources,
                ];
                $adjustmentInput = $adjustmentProjection->projectInput(
                    $input,
                    $adjustmentRepository->acceptedForPayroll((int) $period->id, (int) $employee->id),
                    $expectedRevision !== null
                );
                $input = $adjustmentInput['input'];
                $input['payroll_adjustments'] = $adjustmentInput['accepted_adjustments'];
                $adjustedPaidTime = $input['quantity_sources']['paid_minutes']['source_metadata']['paid_time'] ?? null;
                if (is_array($adjustedPaidTime)) {
                    $paidTime = $adjustedPaidTime;
                }
                if ($latestRun !== null) {
                    $confirmations = $this->repository->zeroConfirmationsForRun((int) $latestRun->id, (int) $employee->id);
                    $input['zero_quantity_confirmations'] = $this->zeroConfirmationMap($confirmations, $resolvedSources);
                }
                $result = $calculator->calculate($input, $policy);
                $employeeBlockers = $result['blockers'];
                if (!empty($resolvedCompensation['missing_components'])) {
                    $employeeBlockers[] = [
                        'code' => 'missing_mandatory_components',
                        'component_codes' => array_values($resolvedCompensation['missing_components']),
                    ];
                }
                $input['shortage_base'] = $result['shortage_base'];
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
                $tripClaimsForEmployee = array_values(array_filter($tripClaimsForPeriod, static fn($item): bool => (int) $item->employeeId === (int) $employee->id));
                $claimEarnings = 0.0;
                $claimDetails = [];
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
                $compensationSnapshot['quantity_sources'] = $input['quantity_sources'];
                $compensationSnapshot['payroll_adjustments'] = $input['payroll_adjustments'];
                $compensationSnapshot['compensation_items'] = $input['compensation_items'];
                $compensationSnapshot['formula_trace'] = $result['formula_trace'];
                $compensationSnapshot['shortage_base'] = $input['shortage_base'];
                $compensationSnapshot['policy_id'] = (int) $period->policy_id;
                $compensationSnapshot['tax'] = $result['tax'] ?? null;
                $compensationSnapshotJson = json_encode($compensationSnapshot, JSON_UNESCAPED_UNICODE);
                $compensationSourceHash = hash('sha256', (string) $compensationSnapshotJson);
                $hash = hash('sha256', json_encode([
                    'compensation' => $compensationSnapshot,
                    'policy' => $policy,
                    'quantity_sources' => $input['quantity_sources'],
                    'trip' => array_map(static fn($claim): array => ['id' => $claim->tripId, 'amount' => $claim->payableAmount], $tripClaimsForEmployee),
                ], JSON_UNESCAPED_UNICODE));
                $result['gross'] = round($result['gross'] + $claimEarnings, 2);
                $result['net'] = round($result['net'] + $claimEarnings, 2);
                $overtimeSource = $input['quantity_sources']['approved_overtime_hours_previous_month'];
                $preparedEmployees[] = [
                    'employee' => $employee,
                    'input' => $input,
                    'result' => $result,
                    'blockers' => $employeeBlockers,
                    'compensation_snapshot' => $compensationSnapshot,
                    'compensation_snapshot_json' => $compensationSnapshotJson,
                    'compensation_source_hash' => $compensationSourceHash,
                    'input_hash' => $hash,
                    'claim_earnings' => $claimEarnings,
                    'claim_details' => $claimDetails,
                    'gross_up_details' => $grossUpDetails,
                    'trip_claims' => $tripClaimsForEmployee,
                    'overtime_source' => $overtimeSource,
                    'paid_time' => $paidTime,
                    'confirmations' => $latestRun === null ? [] : $this->repository->zeroConfirmationsForRun((int) $latestRun->id, (int) $employee->id),
                ];
                if ($employeeBlockers !== []) {
                    $allBlockers[] = ['employee_id' => (int) $employee->id, 'blockers' => $employeeBlockers];
                }
            }

            $status = $allBlockers === [] ? 'complete' : 'incomplete';
            $runInputHash = hash('sha256', json_encode(array_column($preparedEmployees, 'input_hash'), JSON_UNESCAPED_UNICODE));
            $runSourceHash = hash('sha256', json_encode(array_map(static fn (array $item): string => (string) $item['compensation_source_hash'], $preparedEmployees), JSON_UNESCAPED_UNICODE));
            $this->connection->insert('hr_payroll_calculation_runs', [
                'period_id' => (int) $period->id,
                'revision_no' => $revision,
                'operation' => $operation,
                'expected_revision' => $expectedRevision,
                'status' => $status,
                'actor_id' => $actorId,
                'options_payload' => json_encode(['late_overtime_source_ids' => $requestedLateIds], JSON_UNESCAPED_UNICODE),
                'input_hash' => $runInputHash,
                'source_hash' => $runSourceHash,
                'blockers_payload' => $allBlockers === [] ? null : json_encode($allBlockers, JSON_UNESCAPED_UNICODE),
                'requested_at' => $runRequestedAt,
                'completed_at' => date('Y-m-d H:i:s'),
            ]);
            $runId = (int) $this->connection->lastInsertId();

            foreach ($preparedEmployees as $prepared) {
                $employee = $prepared['employee'];
                $existing = $this->repository->payroll((int) $period->id, (int) $employee->id);
                $payrollId = $existing ? (int) $existing->id : $this->insertPayrollProjection($period, $employee, $prepared, $status, $runId, $revision);
                $this->connection->insert('hr_payroll_calculation_run_employees', [
                    'run_id' => $runId,
                    'payroll_id' => $payrollId,
                    'employee_id' => (int) $employee->id,
                    'status' => $prepared['blockers'] === [] ? 'complete' : 'incomplete',
                    'gross' => $prepared['result']['gross'],
                    'deductions' => $prepared['result']['deductions'],
                    'net' => $prepared['result']['net'],
                    'employer_contributions' => $prepared['result']['employer_contributions'] ?? 0,
                    'input_payload' => $prepared['compensation_snapshot_json'],
                    'details_payload' => json_encode([
                        'details' => $this->allDetails($prepared),
                        'formula_trace' => $prepared['result']['formula_trace'],
                    ], JSON_UNESCAPED_UNICODE),
                    'input_hash' => $prepared['input_hash'],
                    'source_hash' => $prepared['compensation_source_hash'],
                    'blockers_payload' => $prepared['blockers'] === [] ? null : json_encode($prepared['blockers'], JSON_UNESCAPED_UNICODE),
                    'captured_at' => $runRequestedAt,
                ]);

                $this->insertInputSnapshots($payrollId, $runId, $prepared, $period, $runRequestedAt);
                $this->insertCalculationRunDetails($payrollId, $runId, $employee, $prepared, $period);

                if ($status === 'complete') {
                    $this->replaceActivePayrollProjection($payrollId, $runId, $revision, $prepared, $period, $runRequestedAt);
                    $this->allocateOvertimeSources($period, $runId, $revision, $actorId, $prepared, $runRequestedAt);
                    foreach ($prepared['confirmations'] as $confirmation) {
                        if (isset($prepared['input']['zero_quantity_confirmations'][$confirmation->component_code])
                            && hash_equals((string) ($prepared['input']['zero_quantity_confirmations'][$confirmation->component_code]['source_hash'] ?? ''), (string) $confirmation->source_hash)) {
                            $this->connection->update('hr_payroll_zero_confirmations', ['consumed_by_run_id' => $runId], ['id' => (int) $confirmation->id, 'consumed_by_run_id' => null]);
                        }
                    }
                    $count++;
                }
            }

            if ($status === 'complete') {
                $this->connection->update('hr_payroll_periods', [
                    'status' => 'review',
                    'active_calculation_run_id' => $runId,
                    'version' => (int) $period->version + 1,
                ], ['id' => (int) $period->id]);
            }

            return [
                'run_id' => $runId,
                'revision' => $revision,
                'status' => $status,
                'employees' => $count,
                'incomplete_employees' => count($allBlockers),
                'blockers' => $allBlockers,
            ];
        });
        return $runResult;
    }
    private function prepareOvertimeSource(array $source, array $lateRows, int $periodId): array
    {
        $rowsById = [];
        foreach (($source['source_metadata']['rows'] ?? []) as $row) {
            $id = (int) ($row['id'] ?? 0);
            if ($id > 0) {
                $rowsById[$id] = $row;
            }
        }
        foreach ($lateRows as $row) {
            $id = (int) ($row->id ?? 0);
            if ($id <= 0) {
                continue;
            }
            if ((int) ($row->allocated_review_required ?? 0) === 1) {
                throw new HrConflictException('Riwayat alokasi lembur sumber ini ambigu dan perlu review.');
            }
            if (($row->allocated_period_id ?? null) !== null && (int) $row->allocated_period_id !== $periodId) {
                throw new HrConflictException('Sumber lembur sudah dialokasikan ke periode payroll lain.');
            }
            $rowsById[$id] = [
                'id' => $id,
                'eligible_minutes' => (int) ($row->eligible_minutes ?? 0),
                'approved_at' => (string) ($row->approved_at ?? ''),
                'work_date' => (string) ($row->work_date ?? ''),
                'selected_late' => true,
            ];
        }

        ksort($rowsById);
        $source['source_ids'] = array_map('intval', array_keys($rowsById));
        $source['quantity'] = round(array_sum(array_map(
            static fn (array $row): int => max(0, (int) ($row['eligible_minutes'] ?? 0)),
            array_values($rowsById)
        )) / 60, 2);
        $source['source_metadata'] = is_array($source['source_metadata'] ?? null) ? $source['source_metadata'] : [];
        $source['source_metadata']['rows'] = array_values($rowsById);
        $source['source_metadata']['source_months'] = array_values(array_unique(array_filter(array_map(
            static fn (array $row): string => preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) ($row['work_date'] ?? '')) ? substr((string) $row['work_date'], 0, 7) : '',
            array_values($rowsById)
        ))));
        $source['source_hash'] = $this->quantitySourceHash($source);

        return $source;
    }

    private function withoutOvertimeSource(array $source, int $sourceId): array
    {
        $rows = array_values(array_filter(
            $source['source_metadata']['rows'] ?? [],
            static fn (array $row): bool => (int) ($row['id'] ?? 0) !== $sourceId
        ));
        $source['source_metadata']['rows'] = $rows;
        $source['source_ids'] = array_map(static fn (array $row): int => (int) $row['id'], $rows);
        $source['quantity'] = round(array_sum(array_map(
            static fn (array $row): int => max(0, (int) ($row['eligible_minutes'] ?? 0)),
            $rows
        )) / 60, 2);
        $source['source_metadata']['source_months'] = array_values(array_unique(array_filter(array_map(
            static fn (array $row): string => preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) ($row['work_date'] ?? '')) ? substr((string) $row['work_date'], 0, 7) : '',
            $rows
        ))));
        $source['source_hash'] = $this->quantitySourceHash($source);

        return $source;
    }

    private function quantitySourceHash(array $source): string
    {
        unset($source['source_hash']);
        return hash('sha256', json_encode($source, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '{}');
    }

    private function zeroConfirmationMap(array $confirmations, array $quantitySources): array
    {
        $map = [];
        foreach ($confirmations as $confirmation) {
            $source = $quantitySources[(string) $confirmation->source_code] ?? null;
            if (!is_array($source)
                || ($source['status'] ?? '') !== 'valid'
                || (float) ($source['quantity'] ?? -1) !== 0.0
                || !hash_equals((string) ($source['source_hash'] ?? ''), (string) $confirmation->source_hash)) {
                continue;
            }
            $map[(string) $confirmation->component_code] = [
                'confirmed_by' => (int) $confirmation->actor_id,
                'confirmed_at' => (string) $confirmation->confirmed_at,
                'source_hash' => (string) $confirmation->source_hash,
            ];
        }

        return $map;
    }

    private function allDetails(array $prepared): array
    {
        return array_merge($prepared['result']['details'], $prepared['claim_details'], $prepared['gross_up_details']);
    }

    private function insertPayrollProjection(object $period, object $employee, array $prepared, string $status, int $runId, int $revision): int
    {
        $complete = $status === 'complete';
        $this->connection->insert('hr_payrolls', [
            'period_id' => (int) $period->id,
            'employee_id' => (int) $employee->id,
            'gross' => $complete ? $prepared['result']['gross'] : 0,
            'deductions' => $complete ? $prepared['result']['deductions'] : 0,
            'net' => $complete ? $prepared['result']['net'] : 0,
            'status' => $complete ? 'draft' : 'incomplete',
            'input_hash' => $prepared['input_hash'],
            'calculated_at' => date('Y-m-d H:i:s'),
            'active_calculation_run_id' => $complete ? $runId : null,
        ]);

        return (int) $this->connection->lastInsertId();
    }

    private function replaceActivePayrollProjection(int $payrollId, int $runId, int $revision, array $prepared, object $period, string $capturedAt): void
    {
        $this->connection->update('hr_payrolls', [
            'gross' => $prepared['result']['gross'],
            'deductions' => $prepared['result']['deductions'],
            'net' => $prepared['result']['net'],
            'input_hash' => $prepared['input_hash'],
            'status' => 'draft',
            'calculated_at' => $capturedAt,
            'active_calculation_run_id' => $runId,
        ], ['id' => $payrollId]);
        $this->connection->delete('hr_payroll_details', ['payroll_id' => $payrollId]);
        foreach ($this->allDetails($prepared) as $detail) {
            $this->insertDetailRow('hr_payroll_details', $payrollId, (int) $prepared['employee']->id, $detail, $period);
        }
    }

    private function insertCalculationRunDetails(int $payrollId, int $runId, object $employee, array $prepared, object $period): void
    {
        foreach ($this->allDetails($prepared) as $detail) {
            $this->insertDetailRow('hr_payroll_calculation_run_details', $payrollId, (int) $employee->id, $detail, $period, $runId);
        }
    }

    private function insertDetailRow(string $table, int $payrollId, int $employeeId, array $detail, object $period, ?int $runId = null): void
    {
        $metadata = ['draft_policy' => (int) $period->policy_id];
        if (is_array($detail['metadata'] ?? null)) {
            $metadata = array_merge($metadata, $detail['metadata']);
        }
        if (isset($detail['snapshot'])) {
            $metadata['snapshot'] = $detail['snapshot'];
        }
        $row = [
            'payroll_id' => $payrollId,
            'component_id' => isset($detail['component_id']) && $detail['component_id'] !== null ? (int) $detail['component_id'] : null,
            'source_type' => (string) ($detail['source'] ?? ''),
            'source_id' => isset($detail['source_id']) && $detail['source_id'] !== null ? (int) $detail['source_id'] : (isset($detail['snapshot']['tripId']) ? (int) $detail['snapshot']['tripId'] : null),
            'description' => (string) ($detail['description'] ?? ''),
            'quantity' => $detail['quantity'] ?? null,
            'rate' => $detail['rate'] ?? null,
            'amount' => (float) ($detail['amount'] ?? 0),
            'metadata' => json_encode($metadata, JSON_UNESCAPED_UNICODE),
        ];
        if ($runId !== null) {
            $row['employee_id'] = $employeeId;
            $row['run_id'] = $runId;
        }
        $this->connection->insert($table, $row);
    }

    private function insertInputSnapshots(int $payrollId, int $runId, array $prepared, object $period, string $capturedAt): void
    {
        $overtimeSource = $prepared['overtime_source'];
        $snapshots = [
            ['employee_compensation', $prepared['compensation_snapshot_json'], $prepared['compensation_source_hash']],
            ['overtime_approved', json_encode([
                'source' => $overtimeSource,
                'formula' => array_values(array_filter($prepared['result']['formula_trace'], static fn (array $line): bool => ($line['component_code'] ?? '') === 'overtime_rate')),
            ], JSON_UNESCAPED_UNICODE), (string) $overtimeSource['source_hash']],
            ['paid_time', json_encode($prepared['paid_time'], JSON_UNESCAPED_UNICODE), hash('sha256', json_encode($prepared['paid_time'], JSON_UNESCAPED_UNICODE) ?: '{}')],
            ['trip_verified', json_encode($prepared['trip_claims'], JSON_UNESCAPED_UNICODE), hash('sha256', json_encode($prepared['trip_claims'], JSON_UNESCAPED_UNICODE) ?: '[]')],
        ];
        foreach ($snapshots as [$source, $payload, $sourceHash]) {
            $this->connection->insert('hr_payroll_input_snapshots', [
                'payroll_id' => $payrollId,
                'calculation_run_id' => $runId,
                'source' => $source,
                'payload' => $payload ?: '{}',
                'source_hash' => $sourceHash,
                'captured_at' => $capturedAt,
            ]);
        }
    }

    private function allocateOvertimeSources(object $period, int $runId, int $revision, int $actorId, array $prepared, string $allocatedAt): void
    {
        $source = $prepared['overtime_source'];
        $sourceRows = $source['source_metadata']['rows'] ?? [];
        $ids = array_map(static fn (array $row): int => (int) ($row['id'] ?? 0), $sourceRows);
        $existing = $this->repository->overtimeAllocations($ids, true);
        $trace = array_values(array_filter($prepared['result']['formula_trace'], static fn (array $line): bool => ($line['component_code'] ?? '') === 'overtime_rate'));
        $rate = (float) ($trace[0]['rate'] ?? 0);

        foreach ($sourceRows as $row) {
            $overtimeId = (int) ($row['id'] ?? 0);
            if ($overtimeId <= 0) {
                continue;
            }
            if (isset($existing[$overtimeId])) {
                if ((int) ($existing[$overtimeId]->review_required ?? 0) === 1) {
                    throw new HrConflictException('Riwayat alokasi lembur sumber ini ambigu dan perlu review. Revisi dibatalkan.');
                }
                if ((int) $existing[$overtimeId]->target_period_id !== (int) $period->id) {
                    throw new HrConflictException('Sumber lembur telah dipakai pada periode payroll lain. Revisi dibatalkan.');
                }
                continue;
            }
            $workDate = (string) ($row['work_date'] ?? '');
            if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $workDate)) {
                $workDate = (string) ($source['source_period']['start'] ?? $period->start_date);
            }
            $amount = round(max(0, (int) ($row['eligible_minutes'] ?? 0)) / 60 * $rate, 2);
            try {
                $this->repository->allocateOvertimeSource([
                    'overtime_id' => $overtimeId,
                    'employee_id' => (int) $prepared['employee']->id,
                    'source_month' => substr($workDate, 0, 7),
                    'target_period_id' => (int) $period->id,
                    'run_id' => $runId,
                    'revision_no' => $revision,
                    'rate' => $rate,
                    'amount' => $amount,
                    'actor_id' => $actorId,
                    'allocated_at' => $allocatedAt,
                ]);
            } catch (\Throwable $exception) {
                if (!$this->isUniqueConstraintViolation($exception)) {
                    throw $exception;
                }
                throw new HrConflictException('Sumber lembur sudah dialokasikan oleh kalkulasi lain. Revisi payroll dibatalkan.');
            }
        }
    }

    private function isUniqueConstraintViolation(\Throwable $exception): bool
    {
        do {
            $code = (string) $exception->getCode();
            if ($code === '1062') {
                return true;
            }
            if ($exception instanceof \PDOException
                && isset($exception->errorInfo[1])
                && (int) $exception->errorInfo[1] === 1062) {
                return true;
            }
            if (in_array($code, ['23000', '23505'], true)
                && preg_match('/duplicate entry|unique constraint/i', $exception->getMessage()) === 1) {
                return true;
            }
            $exception = $exception->getPrevious();
        } while ($exception !== null);

        return false;
    }

    private function date(string $value):?string{return preg_match('/^\d{4}-\d{2}-\d{2}$/',$value)&&checkdate((int)substr($value,5,2),(int)substr($value,8,2),(int)substr($value,0,4))?$value:null;}
}
