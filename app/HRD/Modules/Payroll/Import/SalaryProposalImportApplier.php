<?php

declare(strict_types=1);

namespace app\HRD\Modules\Payroll\Import;

use app\MigrationWebSalaryProposalImport;
use RuntimeException;
use Throwable;

/** Applies the staged proposal from inside its Phinx migration. */
final class SalaryProposalImportApplier
{
    private const EFFECTIVE_FROM = SalaryProposalImportPlanner::EFFECTIVE_FROM;

    public function apply(object $migration): array
    {
        $staged = MigrationWebSalaryProposalImport::stagedPayload();
        try {
        $payload = $staged['payload'];
        $rows = $payload['employees'];
        $tariffs = $payload['tariffs'];
        $planner = new SalaryProposalImportPlanner();
        try {
            $plan = $planner->preflight($rows, static function (string $sql, array $params) use ($migration): array {
                $statement = $migration->query($sql, $params);
                return $statement->fetchAll(\PDO::FETCH_OBJ);
            });
        } catch (Throwable) {
            throw new RuntimeException('Pemeriksaan awal import gagal. Tidak ada data import yang ditulis.');
        }
        if ($plan['conflicts'] !== []) {
            throw new RuntimeException('Import ditolak sebelum merge: ' . self::formatConflicts($plan['conflicts']));
        }

        try {
            $this->addColumnIfMissing($migration, 'anggota', 'login_status', "VARCHAR(20) NOT NULL DEFAULT 'active' AFTER level");
            $this->addColumnIfMissing($migration, 'hr_salary_components', 'is_system_default', 'TINYINT(1) NOT NULL DEFAULT 0 AFTER active');
        } catch (Throwable) {
            throw new RuntimeException('Import gagal menyiapkan schema. Tidak ada data karyawan atau assignment yang ditulis.');
        }
        $connection = $migration->getAdapter()->getConnection();
        try {
            $connection->beginTransaction();
        } catch (Throwable) {
            throw new RuntimeException('Import tidak dapat memulai transaksi data.');
        }
        $phase = 'mark built-in salary components';
        try {
            $this->markBuiltInComponents($migration);
            $phase = 'upsert salary components';
            $components = $this->upsertSalaryComponents($migration);
            $phase = 'upsert trip defaults';
            $this->upsertTripDefaults($migration, $tariffs);

            $levelCache = [];
            $positionCache = [];
            $counts = ['matched' => 0, 'created' => 0, 'salary_assignments' => 0, 'positions' => 0];
            foreach ($plan['items'] as $item) {
                $row = $item['row'];
                $accountId = $item['account_id'] !== null ? (int) $item['account_id'] : null;
                if ($accountId === null) {
                    $phase = 'create pending account';
                    $accountId = $this->createPendingAccount($migration, $row);
                    $counts['created']++;
                } else {
                    $phase = 'update existing account education';
                    $this->updateExistingAccountEducation($migration, $accountId, (string) $row['education']);
                    $counts['matched']++;
                }

                $employeeId = $item['employee_id'] !== null ? (int) $item['employee_id'] : null;
                if ($employeeId === null) {
                    $phase = 'create employee profile';
                    $employeeId = $this->createEmployeeProfile($migration, $accountId, (string) $item['employee_number']);
                }
                $phase = 'ensure employee role';
                $this->ensureEmployeeRole($migration, $accountId);

                $phase = 'upsert position';
                $positionId = $item['position_id'] !== null
                    ? (int) $item['position_id']
                    : $this->upsertPosition($migration, (string) $row['position'], $positionCache, $counts);
                $phase = 'merge position assignment';
                $this->mergePositionAssignment($migration, $employeeId, $positionId);

                foreach ([
                    'base_salary' => ['field' => 'base_salary', 'level' => true],
                    'position_allowance' => ['field' => 'position_allowance', 'level' => true],
                    'attendance_allowance' => ['field' => 'attendance_allowance', 'level' => false],
                    'overtime_rate' => ['field' => 'overtime_hourly_rate', 'level' => false],
                ] as $componentCode => $definition) {
                    $componentId = $components[$componentCode] ?? null;
                    if ($componentId === null) {
                        throw new RuntimeException('Komponen import tidak tersedia: ' . $componentCode . '.');
                    }
                    $amount = round((float) $row[$definition['field']], 2);
                    $phase = 'upsert salary level';
                    $levelId = $definition['level']
                        ? $this->upsertSalaryLevel($migration, $componentId, $amount, $levelCache)
                        : null;
                    $phase = 'upsert employee compensation';
                    $this->upsertCompensation($migration, $employeeId, $componentId, $levelId, $amount);
                    $counts['salary_assignments']++;
                }
            }
            $connection->commit();
        } catch (Throwable $exception) {
            if ($connection->inTransaction()) {
                $connection->rollBack();
            }
            if (getenv('GITHUB_ACTIONS') === 'true' && getenv('PAYROLL_UAT_CI') === '1') {
                $cause = $exception instanceof \PDOException ? (string) $exception->getCode() : 'non-pdo';
                fwrite(STDERR, 'Payroll CI import diagnostic: phase=' . $phase . '; cause=' . get_debug_type($exception) . '; code=' . $cause . PHP_EOL);
            }
            throw new RuntimeException('Import gagal saat menerapkan data. Data import sudah di-rollback; backup tetap tersedia.');
        }

        MigrationWebSalaryProposalImport::clearAfterSuccess($staged['hash']);
        return [
            'imported' => true,
            'rows' => (int) ($payload['preview']['row_count'] ?? count($rows)),
            'skipped_rows' => (array) ($payload['preview']['skipped_rows'] ?? []),
            'matched' => $counts['matched'],
            'created' => $counts['created'],
            'salary_assignments' => $counts['salary_assignments'],
            'position_records' => $counts['positions'],
        ];
        } finally {
            MigrationWebSalaryProposalImport::releaseActiveStagingLock();
        }
    }

    /** @param list<array{code:string,rows:list<int>}> $conflicts */
    private static function formatConflicts(array $conflicts): string
    {
        $parts = [];
        foreach ($conflicts as $conflict) {
            $rows = array_map('intval', $conflict['rows'] ?? []);
            $parts[] = (string) ($conflict['code'] ?? 'conflict') . ': baris ' . implode(',', $rows);
        }
        return implode('; ', $parts);
    }

    private function addColumnIfMissing(object $migration, string $table, string $column, string $definition): void
    {
        $rows = $migration->query(
            'SELECT COUNT(*) FROM information_schema.columns WHERE table_schema=DATABASE() AND table_name=? AND column_name=?',
            [$table, $column]
        )->fetchColumn();
        if ((int) $rows === 0) {
            $migration->execute("ALTER TABLE `{$table}` ADD COLUMN `{$column}` {$definition}");
        }
    }

    private function markBuiltInComponents(object $migration): void
    {
        $migration->execute(
            "UPDATE hr_salary_components SET is_system_default=1, active=IF(deleted_at IS NULL,active,0), deleted_at=NULL
             WHERE code IN ('base_salary','position_allowance','attendance_allowance','overtime_rate')"
        );
    }

    /** @return array<string,int> */
    private function upsertSalaryComponents(object $migration): array
    {
        $definitions = [
            ['base_salary', 'Gaji Pokok', 'earning', 1, 1, 'base_salary', 'level', 'monthly'],
            ['position_allowance', 'Tunjangan Jabatan', 'earning', 1, 1, 'position_allowance', 'level', 'monthly'],
            ['attendance_allowance', 'Tunjangan Kehadiran', 'earning', 1, 1, 'other', 'employee_amount', 'monthly'],
            ['overtime_rate', 'Tarif Lembur per Jam', 'earning', 0, 0, 'overtime', 'employee_amount', 'hourly'],
        ];
        $ids = [];
        foreach ($definitions as [$code, $name, $type, $taxable, $fixed, $category, $mode, $basis]) {
            $existing = $migration->query('SELECT id,active,deleted_at FROM hr_salary_components WHERE code=? LIMIT 1', [$code])->fetch(\PDO::FETCH_OBJ);
            if ($existing) {
                $active = empty($existing->deleted_at) ? (int) $existing->active : 0;
                $migration->execute(
                    'UPDATE hr_salary_components SET name=?,type=?,taxable=?,is_fixed=?,category=?,assignment_mode=?,calculation_basis=?,is_system_default=1,active=?,deleted_at=NULL WHERE id=?',
                    [$name, $type, $taxable, $fixed, $category, $mode, $basis, $active, (int) $existing->id]
                );
                $ids[$code] = (int) $existing->id;
                continue;
            }
            $migration->execute(
                'INSERT INTO hr_salary_components (code,name,type,taxable,include_in_gross_up,is_fixed,default_amount,category,assignment_mode,calculation_basis,active,is_system_default) VALUES (?,?,?,?,0,?,0,?,?,?,1,1)',
                [$code, $name, $type, $taxable, $fixed, $category, $mode, $basis]
            );
            $ids[$code] = (int) $migration->getAdapter()->getConnection()->lastInsertId();
        }
        return $ids;
    }

    /** @param array<string,mixed> $tariffs */
    private function upsertTripDefaults(object $migration, array $tariffs): void
    {
        $requiredAmounts = ['transport', 'daily_allowance', 'laundry', 'hotel_employee'];
        foreach ($requiredAmounts as $code) {
            if (!isset($tariffs[$code]) || !is_numeric($tariffs[$code]) || (float) $tariffs[$code] <= 0) {
                throw new RuntimeException('Data tarif dinas wajib diperiksa ulang sebelum import.');
            }
        }
        foreach (['air_economy', 'rail_executive', 'grab_airport_hotel'] as $code) {
            if (!array_key_exists($code, $tariffs)) {
                throw new RuntimeException('Data tarif dinas wajib diperiksa ulang sebelum import.');
            }
        }

        $defaults = [
            ['initial-transport', 'transport', 'Transport per arah', 'transport', (float) $tariffs['transport'], 'direction', null, null, null, 'self_reimburse', 1, null, 1],
            ['initial-daily_allowance', 'daily_allowance', 'Uang harian', 'allowance', (float) $tariffs['daily_allowance'], 'day', null, null, null, 'self_reimburse', 0, null, 1],
            ['initial-laundry', 'laundry', 'Laundry per hari', 'laundry', (float) $tariffs['laundry'], 'day', null, null, null, 'self_reimburse', 1, null, 1],
            ['initial-hotel_employee', 'hotel_employee', 'Hotel karyawan per malam', 'hotel', (float) $tariffs['hotel_employee'], 'night', 'employee', null, null, 'office', 0, (float) $tariffs['hotel_employee'], 1],
            ['initial-air_economy', 'air_economy', 'Pesawat kelas ekonomi', 'airfare', null, 'ticket', null, 'air', 'economy', 'office', 1, null, 1],
            ['initial-rail_executive', 'rail_executive', 'Kereta api kelas eksekutif', 'rail', null, 'ticket', null, 'rail', 'executive', 'on_the_spot', 1, null, 1],
            ['proposal-2026-grab-airport-hotel', 'grab_airport_hotel', 'Grab bandara-hotel sesuai tagihan', 'transport', null, 'receipt', 'employee', 'grab', null, 'on_the_spot', 1, null, 1],
        ];
        foreach ($defaults as [$seedKey, $code, $label, $category, $amount, $unit, $role, $mode, $class, $booking, $receipt, $max, $review]) {
            $existing = $migration->query('SELECT id FROM hr_business_trip_expense_defaults WHERE seed_key=? LIMIT 1', [$seedKey])->fetch(\PDO::FETCH_OBJ);
            if (!$existing && str_starts_with($seedKey, 'initial-')) {
                $existing = $migration->query('SELECT id FROM hr_business_trip_expense_defaults WHERE code=? AND seed_key IS NOT NULL ORDER BY id LIMIT 1', [$code])->fetch(\PDO::FETCH_OBJ);
            }
            $values = [$code, $label, $category, $amount, $unit, $role, $mode, $class, $booking, $receipt, $max, $review];
            if ($existing) {
                $migration->execute(
                    'UPDATE hr_business_trip_expense_defaults SET code=?,label=?,category=?,amount_idr=?,unit=?,role_code=?,transport_mode=?,transport_class=?,booking_mode=?,receipt_required=?,max_amount_idr=?,needs_business_review=?,seed_key=? WHERE id=?',
                    [...$values, $seedKey, (int) $existing->id]
                );
                continue;
            }
            $migration->execute(
                'INSERT INTO hr_business_trip_expense_defaults (code,label,category,amount_idr,unit,role_code,transport_mode,transport_class,booking_mode,receipt_required,max_amount_idr,effective_from,active,needs_business_review,seed_key) VALUES (?,?,?,?,?,?,?,?,?,?,?,CURRENT_DATE(),1,?,?)',
                [...$values, $seedKey]
            );
        }
    }

    private function updateExistingAccountEducation(object $migration, int $accountId, string $education): void
    {
        $migration->execute(
            'UPDATE anggota SET pendidikan=?, updated_at=? WHERE idAnggota=?',
            [$education, date('Y-m-d H:i:s'), $accountId]
        );
    }

    private function createPendingAccount(object $migration, array $row): int
    {
        $now = date('Y-m-d H:i:s');
        $unusablePassword = password_hash(bin2hex(random_bytes(32)), PASSWORD_DEFAULT);
        $migration->execute(
            'INSERT INTO anggota (noAnggota,nama,email,nomorPekerja,pendidikan,password,level,login_status,created_at,updated_at) VALUES (NULL,?,NULL,?,?,?,\'Karyawan\',\'pending\',?,?)',
            [(string) $row['name'], (string) $row['worker_number'], (string) $row['education'], $unusablePassword, $now, $now]
        );
        return (int) $migration->getAdapter()->getConnection()->lastInsertId();
    }

    private function createEmployeeProfile(object $migration, int $accountId, string $employeeNumber): int
    {
        $migration->execute(
            "INSERT INTO hr_employees (idAnggota,employee_number,employment_type,employment_status,join_date) VALUES (?,?,'permanent','active',NULL)",
            [$accountId, $employeeNumber]
        );
        return (int) $migration->getAdapter()->getConnection()->lastInsertId();
    }

    private function ensureEmployeeRole(object $migration, int $accountId): void
    {
        $migration->execute(
            'INSERT INTO hr_account_roles (idAnggota,role_id,effective_from,effective_until,assigned_by)
             SELECT ?,r.id,CURRENT_DATE(),NULL,NULL FROM hr_roles r WHERE r.code=\'employee\'
               AND NOT EXISTS (
                   SELECT 1 FROM hr_account_roles ar WHERE ar.idAnggota=? AND ar.role_id=r.id
                     AND ar.effective_from<=CURRENT_DATE()
                     AND (ar.effective_until IS NULL OR ar.effective_until>=CURRENT_DATE())
               )',
            [$accountId, $accountId]
        );
    }

    /** @param array<string,int> $cache @param array<string,int> $counts */
    private function upsertPosition(object $migration, string $name, array &$cache, array &$counts): int
    {
        $key = SalaryProposalImportPlanner::normalizeName($name);
        if (isset($cache[$key])) {
            return $cache[$key];
        }
        $code = 'SALPROP26-' . strtoupper(substr(hash('sha256', $key), 0, 16));
        $existing = $migration->query('SELECT id,name,active,deleted_at FROM hr_positions WHERE code=? LIMIT 1', [$code])->fetch(\PDO::FETCH_OBJ);
        if ($existing) {
            if (SalaryProposalImportPlanner::normalizeName((string) $existing->name) !== $key || (int) $existing->active !== 1 || !empty($existing->deleted_at)) {
                throw new RuntimeException('Konflik data jabatan pada posisi import.');
            }
            return $cache[$key] = (int) $existing->id;
        }
        $migration->execute('INSERT INTO hr_positions (code,name,level_rank,active) VALUES (?,?,0,1)', [$code, $name]);
        $counts['positions']++;
        return $cache[$key] = (int) $migration->getAdapter()->getConnection()->lastInsertId();
    }

    private function mergePositionAssignment(object $migration, int $employeeId, int $positionId): void
    {
        $overlaps = $migration->query(
            "SELECT * FROM hr_employee_assignments WHERE employee_id=? AND status='active'
               AND effective_from <= '9999-12-31' AND COALESCE(effective_until,'9999-12-31') >= ?
             ORDER BY effective_from,id",
            [$employeeId, self::EFFECTIVE_FROM]
        )->fetchAll(\PDO::FETCH_OBJ);
        $timeline = SalaryProposalAssignmentTimeline::resolve($overlaps, self::EFFECTIVE_FROM);
        if ($timeline['conflict']) {
            throw new RuntimeException('Konflik rentang penempatan jabatan.');
        }
        $current = $timeline['current'];
        $importedUntil = $timeline['effective_until'];
        if ($current !== null) {
            $start = (string) $current->effective_from;
            if ($start > self::EFFECTIVE_FROM) {
                throw new RuntimeException('Konflik tanggal penempatan jabatan.');
            }
            if ($start === self::EFFECTIVE_FROM) {
                $migration->execute(
                    'UPDATE hr_employee_assignments SET position_id=?,effective_until=? WHERE id=?',
                    [$positionId, $importedUntil, (int) $current->id]
                );
                return;
            }
            $migration->execute('UPDATE hr_employee_assignments SET effective_until=? WHERE id=?', [date('Y-m-d', strtotime(self::EFFECTIVE_FROM . ' -1 day')), (int) $current->id]);
            $record = get_object_vars($current);
            unset($record['id'], $record['created_at'], $record['updated_at']);
            $record['position_id'] = $positionId;
            $record['effective_from'] = self::EFFECTIVE_FROM;
            $record['effective_until'] = $importedUntil;
            $this->insertRecord($migration, 'hr_employee_assignments', $record);
            return;
        }
        $schedule = $migration->query(
            "SELECT id FROM hr_work_schedules WHERE code='NORMAL-0800' AND deleted_at IS NULL LIMIT 1"
        )->fetch(\PDO::FETCH_OBJ);
        $migration->execute(
            "INSERT INTO hr_employee_assignments (employee_id,position_id,schedule_id,effective_from,effective_until,employment_type,status) VALUES (?,?,?,?,?,'permanent','active')",
            [$employeeId, $positionId, $schedule ? (int) $schedule->id : null, self::EFFECTIVE_FROM, $importedUntil]
        );
    }

    /** @param array<string,int> $cache */
    private function upsertSalaryLevel(object $migration, int $componentId, float $amount, array &$cache): int
    {
        $amountKey = number_format($amount, 2, '.', '');
        $cacheKey = $componentId . ':' . $amountKey;
        if (isset($cache[$cacheKey])) {
            return $cache[$cacheKey];
        }
        $code = 'P26-' . strtoupper(substr(hash('sha256', $amountKey), 0, 16));
        $name = 'Skala usulan 2026 ' . substr($code, -6);
        $existing = $migration->query(
            'SELECT id FROM hr_salary_component_levels WHERE component_id=? AND level_code=? AND effective_from=? LIMIT 1',
            [$componentId, $code, self::EFFECTIVE_FROM]
        )->fetch(\PDO::FETCH_OBJ);
        if ($existing) {
            $migration->execute(
                'UPDATE hr_salary_component_levels SET level_name=?,amount=?,effective_until=NULL,active=1,deleted_at=NULL WHERE id=?',
                [$name, $amountKey, (int) $existing->id]
            );
            return $cache[$cacheKey] = (int) $existing->id;
        }
        $migration->execute(
            'INSERT INTO hr_salary_component_levels (component_id,level_code,level_name,amount,effective_from,effective_until,sort_order,active) VALUES (?,?,?,?,?,NULL,0,1)',
            [$componentId, $code, $name, $amountKey, self::EFFECTIVE_FROM]
        );
        return $cache[$cacheKey] = (int) $migration->getAdapter()->getConnection()->lastInsertId();
    }

    private function upsertCompensation(object $migration, int $employeeId, int $componentId, ?int $levelId, float $amount): void
    {
        $overlaps = $migration->query(
            "SELECT ec.* FROM hr_employee_compensations ec WHERE ec.employee_id=? AND ec.component_id=?
               AND ec.status='active' AND ec.effective_from <= '9999-12-31'
               AND COALESCE(ec.effective_until,'9999-12-31') >= ? ORDER BY ec.effective_from,ec.id",
            [$employeeId, $componentId, self::EFFECTIVE_FROM]
        )->fetchAll(\PDO::FETCH_OBJ);
        $timeline = SalaryProposalAssignmentTimeline::resolve($overlaps, self::EFFECTIVE_FROM);
        if ($timeline['conflict']) {
            throw new RuntimeException('Konflik rentang assignment gaji.');
        }
        $idempotencyKey = hash('sha256', implode(':', [$employeeId, $componentId, self::EFFECTIVE_FROM]));
        $record = [
            'employee_id' => $employeeId,
            'component_id' => $componentId,
            'level_id' => $levelId,
            'amount' => number_format($amount, 2, '.', ''),
            'formula_key' => null,
            'treatment' => 'employee_earning',
            'effective_from' => self::EFFECTIVE_FROM,
            'effective_until' => $timeline['effective_until'],
            'status' => 'active',
            'idempotency_key' => $idempotencyKey,
            'idempotency_hash' => hash('sha256', json_encode([$employeeId, $componentId, $levelId, $amount, 'employee_earning', self::EFFECTIVE_FROM], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)),
        ];
        $existing = $timeline['current'];
        if ($existing !== null) {
            $existingStart = (string) $existing->effective_from;
            if ($existingStart < self::EFFECTIVE_FROM) {
                $migration->execute(
                    'UPDATE hr_employee_compensations SET effective_until=? WHERE id=?',
                    [date('Y-m-d', strtotime(self::EFFECTIVE_FROM . ' -1 day')), (int) $existing->id]
                );
                $this->insertRecord($migration, 'hr_employee_compensations', $record);
                return;
            }
            if ($existingStart === self::EFFECTIVE_FROM) {
                unset($record['employee_id']);
                $migration->execute(
                    'UPDATE hr_employee_compensations SET component_id=?,level_id=?,amount=?,formula_key=?,treatment=?,effective_from=?,effective_until=?,status=?,idempotency_key=?,idempotency_hash=? WHERE id=?',
                    [...array_values($record), (int) $existing->id]
                );
                return;
            }
            throw new RuntimeException('Konflik tanggal assignment gaji.');
        }
        $this->insertRecord($migration, 'hr_employee_compensations', $record);
    }

    private function insertRecord(object $migration, string $table, array $record): void
    {
        $columns = array_keys($record);
        $quotedColumns = implode(',', array_map(static fn (string $column): string => '`' . str_replace('`', '', $column) . '`', $columns));
        $placeholders = implode(',', array_fill(0, count($columns), '?'));
        $migration->execute("INSERT INTO `{$table}` ({$quotedColumns}) VALUES ({$placeholders})", array_values($record));
    }
}
