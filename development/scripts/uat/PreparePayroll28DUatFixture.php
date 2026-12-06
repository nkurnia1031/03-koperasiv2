<?php

declare(strict_types=1);

$root = dirname(__DIR__, 3);
require_once __DIR__ . DIRECTORY_SEPARATOR . 'PreparePayroll28CUatFixture.php';

const PAYROLL_28D_BONUS_COMPONENT_CODE = 'uat_28d_bonus_one_off';
const PAYROLL_28D_BONUS_COMPONENT_NAME = 'UAT 28D Bonus Proyek';
const PAYROLL_28D_ADJUSTMENT_AMOUNT = '250000.00';
const PAYROLL_28D_ADJUSTMENT_REASON = 'Bonus satu periode uji UAT 28D';
const PAYROLL_28D_ADJUSTMENT_DESCRIPTION = 'Bonus proyek sintetis 28D';
const PAYROLL_28D_LATE_OVERTIME_MINUTES = 120;

if (PHP_SAPI === 'cli' && isset($_SERVER['SCRIPT_FILENAME']) && realpath((string) $_SERVER['SCRIPT_FILENAME']) === __FILE__) {
    try {
        $operation = payroll28DOperation($argv);
        $target = (string) (getenv('PAYROLL_UAT_TARGET_SCHEMA') ?: '');
        $host = (string) (getenv('DB_HOST') ?: '');
        $port = (int) (getenv('DB_PORT') ?: 0);
        $database = (string) (getenv('DB_NAME') ?: '');
        $environment = (string) (getenv('APP_ENV') ?: '');
        $username = (string) (getenv('DB_USER') ?: '');
        $password = (string) (getenv('DB_PASS') ?: '');

        if ($username === '' || !Payroll28CUatFixturePolicy::allowed(
            (string) getenv('GITHUB_ACTIONS'),
            (string) getenv('PAYROLL_UAT_CI'),
            $target,
            $database,
            $database,
            $host,
            $port,
            $environment
        )) {
            throw new RuntimeException('Scope Actions tidak valid.');
        }

        $connection = new PDO(
            'mysql:host=' . $host . ';port=' . $port . ';dbname=' . $target . ';charset=utf8mb4',
            $username,
            $password,
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC, PDO::ATTR_EMULATE_PREPARES => false]
        );
        $connectedDatabase = (string) $connection->query('SELECT DATABASE()')->fetchColumn();
        if (!Payroll28CUatFixturePolicy::allowed(
            (string) getenv('GITHUB_ACTIONS'),
            (string) getenv('PAYROLL_UAT_CI'),
            $target,
            $database,
            $connectedDatabase,
            $host,
            $port,
            $environment
        )) {
            throw new RuntimeException('Koneksi bukan schema Actions target.');
        }

        $fixtureValues = readPayrollUatFixtureFile($root);
        $periodId = positivePayrollUatFixtureId($fixtureValues, 'period_id');
        $employeeId = positivePayrollUatFixtureId($fixtureValues, 'employee_id');
        if ($operation === 'prepare') {
            $evidence = preparePayroll28DFixture($connection, $periodId, $employeeId);
            mergePayrollUatFixtureFile($evidence, $root);
        } else {
            verifyPayroll28DFixture($connection, $periodId, $employeeId);
        }

        fwrite(STDOUT, "Payroll 28D fixture operation selesai pada schema disposable.\n");
    } catch (Throwable) {
        fwrite(STDERR, "Payroll 28D fixture berhenti aman. Gunakan percobaan Actions baru; schema runner dibuang bersama job.\n");
        exit(1);
    }
}

/** @param list<string> $arguments */
function payroll28DOperation(array $arguments): string
{
    $allowed = ['prepare', 'verify'];
    if (count($arguments) !== 2 || !str_starts_with($arguments[1], '--operation=')) {
        throw new InvalidArgumentException('Operasi fixture 28D tidak valid.');
    }
    $operation = substr($arguments[1], strlen('--operation='));
    if (!in_array($operation, $allowed, true)) {
        throw new InvalidArgumentException('Operasi fixture 28D tidak diizinkan.');
    }

    return $operation;
}

/** @return array<string,string> */
function preparePayroll28DFixture(PDO $connection, int $periodId, int $employeeId): array
{
    $baseEvidence = preparePayroll28CFixture($connection, $periodId, $employeeId);

    $connection->beginTransaction();
    try {
        ensurePayroll28DBendaharaAdjustmentPermission($connection);
        $componentId = seedPayroll28DBonusComponent($connection);
        $lateOvertimeId = seedPayroll28DLateOvertime($connection, $employeeId);
        $compensationCount = (int) $connection->query('SELECT COUNT(*) FROM hr_employee_compensations')->fetchColumn();
        $connection->commit();

        return array_merge($baseEvidence, [
            'PAYROLL_UAT_28D_COMPONENT_ID' => (string) $componentId,
            'PAYROLL_UAT_28D_LATE_OVERTIME_ID' => (string) $lateOvertimeId,
            'PAYROLL_UAT_28D_INITIAL_COMPENSATION_COUNT' => (string) $compensationCount,
        ]);
    } catch (Throwable $exception) {
        if ($connection->inTransaction()) {
            $connection->rollBack();
        }
        throw $exception;
    }
}

function ensurePayroll28DBendaharaAdjustmentPermission(PDO $connection): void
{
    $role = oneRow(
        $connection,
        'SELECT id FROM hr_roles WHERE code=\'bendahara\' AND is_active=1 AND deleted_at IS NULL LIMIT 1',
        []
    );
    if ($role === null) {
        throw new RuntimeException('Role Bendahara aktif untuk UAT 28D tidak tersedia.');
    }
    $roleId = (int) $role['id'];
    $code = 'hrd.payroll.adjustment.one_period.create';
    $permission = oneRow($connection, 'SELECT id FROM hr_permissions WHERE code=? LIMIT 1', [$code]);
    if ($permission === null) {
        $connection->prepare('INSERT INTO hr_permissions (code,name) VALUES (?,?)')
            ->execute([$code, 'Catat adjustment payroll satu periode']);
        $permissionId = (int) $connection->lastInsertId();
    } else {
        $permissionId = (int) $permission['id'];
    }
    $existingGrant = oneRow(
        $connection,
        'SELECT role_id FROM hr_role_permissions WHERE role_id=? AND permission_id=? LIMIT 1',
        [$roleId, $permissionId]
    );
    if ($existingGrant === null) {
        $connection->prepare('INSERT INTO hr_role_permissions (role_id,permission_id) VALUES (?,?)')
            ->execute([$roleId, $permissionId]);
    }

    $verify = $connection->prepare(
        'SELECT COUNT(*) FROM hr_role_permissions rp
         JOIN hr_roles r ON r.id=rp.role_id JOIN hr_permissions p ON p.id=rp.permission_id
         WHERE r.code=\'bendahara\' AND r.is_active=1 AND r.deleted_at IS NULL AND p.code=? AND p.is_active=1'
    );
    $verify->execute([$code]);
    if ((int) $verify->fetchColumn() !== 1) {
        throw new RuntimeException('Grant adjustment satu periode untuk Bendahara tidak lengkap.');
    }
}

function seedPayroll28DBonusComponent(PDO $connection): int
{
    $existing = oneRow(
        $connection,
        'SELECT id FROM hr_salary_components WHERE code=? AND deleted_at IS NULL LIMIT 1',
        [PAYROLL_28D_BONUS_COMPONENT_CODE]
    );
    if ($existing !== null) {
        return (int) $existing['id'];
    }

    $insert = $connection->prepare(
        'INSERT INTO hr_salary_components
            (code,name,category,assignment_mode,calculation_basis,type,taxable,include_in_gross_up,is_fixed,default_amount,active,is_system_default,deleted_at,formula_type,quantity_source_code,base_component_code)
         VALUES (?,?,?,?,?,?,?,?,?,0,1,0,NULL,?,NULL,NULL)'
    );
    $insert->execute([
        PAYROLL_28D_BONUS_COMPONENT_CODE,
        PAYROLL_28D_BONUS_COMPONENT_NAME,
        'other',
        'employee_amount',
        'monthly',
        'earning',
        1,
        0,
        0,
        'fixed_monthly',
    ]);
    $componentId = (int) $connection->lastInsertId();

    $versionPayload = json_encode([
        'code' => PAYROLL_28D_BONUS_COMPONENT_CODE,
        'name' => PAYROLL_28D_BONUS_COMPONENT_NAME,
        'category' => 'other',
        'assignment_mode' => 'employee_amount',
        'calculation_basis' => 'monthly',
        'type' => 'earning',
        'taxable' => 1,
        'include_in_gross_up' => 0,
        'is_fixed' => 0,
        'default_amount' => '0.00',
        'active' => 1,
        'deleted_at' => null,
        'formula_type' => 'fixed_monthly',
        'quantity_source_code' => null,
        'base_component_code' => null,
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
    $connection->prepare(
        'INSERT INTO hr_salary_component_changes
            (proposal_type,component_id,component_code,employee_id,version_no,effective_from,before_payload,payload,source_proposal_id,status,requested_by,workflow_request_id,idempotency_key,idempotency_hash,decided_by,decided_at)
         VALUES (\'catalog_version\',?,?,NULL,1,\'1900-01-01\',NULL,?,NULL,\'approved\',0,NULL,NULL,NULL,0,\'2026-08-01 00:00:00\')'
    )->execute([$componentId, PAYROLL_28D_BONUS_COMPONENT_CODE, $versionPayload]);

    return $componentId;
}

function seedPayroll28DLateOvertime(PDO $connection, int $employeeId): int
{
    $requestNumber = 'UAT-28D-LATE-OT-20260715';
    $existing = oneRow(
        $connection,
        'SELECT id FROM hr_overtime_requests WHERE request_number=? LIMIT 1',
        [$requestNumber]
    );
    if ($existing !== null) {
        return (int) $existing['id'];
    }

    $workDate = '2026-07-15';
    $approvedAt = '2026-09-02 10:00:00';
    $connection->prepare(
        'INSERT INTO hr_overtime_requests
            (request_number,employee_id,work_date,planned_start,planned_end,actual_minutes,reason,status,submitted_at,approved_at)
         VALUES (?,?,?,?,?,?,?,?,?,?)'
    )->execute([
        $requestNumber,
        $employeeId,
        $workDate,
        $workDate . ' 17:00:00',
        $workDate . ' 19:00:00',
        PAYROLL_28D_LATE_OVERTIME_MINUTES,
        'Synthetic late-approved overtime for payroll 28D UAT',
        'approved',
        $workDate . ' 16:00:00',
        $approvedAt,
    ]);
    $overtimeId = (int) $connection->lastInsertId();

    $connection->prepare(
        'INSERT INTO hr_overtime_calculations (overtime_id,rule_snapshot,eligible_minutes,calculated_at,calculation_version)
         VALUES (?,?,?,?,?)'
    )->execute([
        $overtimeId,
        json_encode(['fixture' => 'synthetic-28d-late', 'version' => 'uat-28d-v1'], JSON_THROW_ON_ERROR),
        PAYROLL_28D_LATE_OVERTIME_MINUTES,
        $approvedAt,
        'uat-28d-v1',
    ]);

    return $overtimeId;
}

function verifyPayroll28DFixture(PDO $connection, int $periodId, int $employeeId): void
{
    verifyPayroll28CFixture($connection, $periodId, $employeeId);

    $fixtureValues = readPayrollUatFixtureFile(dirname(__DIR__, 3));
    $initialCompensationCount = positivePayrollUatFixtureId($fixtureValues, 'PAYROLL_UAT_28D_INITIAL_COMPENSATION_COUNT');
    $lateOvertimeId = positivePayrollUatFixtureId($fixtureValues, 'PAYROLL_UAT_28D_LATE_OVERTIME_ID');

    $currentCompensationCount = (int) $connection->query('SELECT COUNT(*) FROM hr_employee_compensations')->fetchColumn();
    if ($currentCompensationCount !== $initialCompensationCount) {
        throw new RuntimeException('Adjustment 28D tidak boleh menambah atau mengubah assignment berulang.');
    }

    $recurringBonusCount = (int) $connection->query(
        "SELECT COUNT(*) FROM hr_employee_compensations ec
         JOIN hr_salary_components c ON c.id=ec.component_id
         WHERE c.code='" . PAYROLL_28D_BONUS_COMPONENT_CODE . "'"
    )->fetchColumn();
    if ($recurringBonusCount !== 0) {
        throw new RuntimeException('Komponen bonus satu periode 28D tidak boleh menjadi assignment berulang.');
    }

    $adjustment = oneRow(
        $connection,
        'SELECT id,status,amount,component_code,reason,description,created_by,created_at,component_snapshot
         FROM hr_payroll_adjustments
         WHERE period_id=? AND employee_id=? AND component_code=? ORDER BY id DESC LIMIT 1',
        [$periodId, $employeeId, PAYROLL_28D_BONUS_COMPONENT_CODE]
    );
    if ($adjustment === null
        || (string) $adjustment['status'] !== 'accepted'
        || round((float) $adjustment['amount'], 2) !== round((float) PAYROLL_28D_ADJUSTMENT_AMOUNT, 2)
        || (string) $adjustment['reason'] !== PAYROLL_28D_ADJUSTMENT_REASON
        || (string) $adjustment['description'] !== PAYROLL_28D_ADJUSTMENT_DESCRIPTION
        || (int) $adjustment['created_by'] < 1
        || trim((string) ($adjustment['created_at'] ?? '')) === ''
        || trim((string) ($adjustment['component_snapshot'] ?? '')) === '') {
        throw new RuntimeException('Adjustment satu periode 28D tidak tersimpan sesuai kontrak.');
    }

    $allocationRows = $connection->prepare(
        'SELECT target_period_id,review_required FROM hr_payroll_overtime_allocations WHERE overtime_id=?'
    );
    $allocationRows->execute([$lateOvertimeId]);
    $allocations = $allocationRows->fetchAll(PDO::FETCH_ASSOC);
    if (count($allocations) !== 1
        || (int) ($allocations[0]['target_period_id'] ?? 0) !== $periodId
        || (int) ($allocations[0]['review_required'] ?? 1) !== 0) {
        throw new RuntimeException('Alokasi sumber lembur terlambat 28D tidak unik pada periode target.');
    }

    $completeRunCount = (int) $connection->query(
        'SELECT COUNT(*) FROM hr_payroll_calculation_runs WHERE period_id=' . (int) $periodId . " AND status='complete'"
    )->fetchColumn();
    if ($completeRunCount < 2) {
        throw new RuntimeException('Recalculation eksplisit 28D harus membentuk revisi baru di atas revisi baseline.');
    }
}
