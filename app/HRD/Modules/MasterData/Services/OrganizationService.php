<?php

declare(strict_types=1);

namespace app\HRD\Modules\MasterData\Services;

use app\HRD\Contracts\HrConflictException;
use app\HRD\Contracts\HrValidationException;
use app\HRD\Support\TransactionManager;

final class OrganizationService
{
    public function __construct(private readonly object $connection, private readonly TransactionManager $transactions) {}

    public function save(array $input, int $actorId): int
    {
        $entity = strtolower(trim((string) ($input['entity'] ?? '')));
        return match ($entity) {
            'department' => $this->saveDepartment($input),
            'position' => $this->savePosition($input),
            'grade' => $this->saveGrade($input),
            'location' => $this->saveLocation($input),
            'schedule' => $this->saveSchedule($input),
            'holiday' => $this->saveHoliday($input),
            default => throw new HrValidationException('Jenis master organisasi tidak valid.', ['entity' => ['Pilih jenis master.']]),
        };
    }

    public function createDepartment(array $input, int $actorId): int
    {
        $code = trim((string) ($input['code'] ?? '')); $name = trim((string) ($input['name'] ?? ''));
        if ($code === '' || $name === '') throw new HrValidationException('Kode dan nama departemen wajib diisi.', ['department' => ['Kode dan nama wajib diisi.']]);
        $parent = isset($input['parent_id']) && $input['parent_id'] !== '' ? (int) $input['parent_id'] : null;
        if ($parent !== null && !$this->connection->run('SELECT id FROM hr_departments WHERE id=? AND deleted_at IS NULL', $parent)) throw new HrValidationException('Parent departemen tidak ditemukan.');
        if ($this->connection->run('SELECT id FROM hr_departments WHERE code=? LIMIT 1', $code)) throw new HrConflictException('Kode departemen sudah digunakan.');
        return (int) $this->transactions->run(function () use ($code, $name, $parent, $actorId): int {
            $this->connection->insert('hr_departments', ['code'=>$code, 'name'=>$name, 'parent_id'=>$parent]);
            return (int) $this->connection->lastInsertId();
        });
    }

    public function archive(string $entity, int $id): void
    {
        [$table, $label] = $this->tableFor($entity);
        if ($id < 1 || empty($this->connection->run("SELECT id FROM {$table} WHERE id=? AND deleted_at IS NULL LIMIT 1", $id))) {
            throw new HrValidationException("{$label} tidak ditemukan.");
        }
        $this->connection->update($table, ['active' => 0, 'deleted_at' => date('Y-m-d H:i:s')], ['id' => $id]);
    }

    public function restore(string $entity, int $id): void
    {
        [$table, $label] = $this->tableFor($entity);
        if ($id < 1 || empty($this->connection->run("SELECT id FROM {$table} WHERE id=? LIMIT 1", $id))) {
            throw new HrValidationException("{$label} tidak ditemukan.");
        }
        $this->connection->update($table, ['active' => 1, 'deleted_at' => null], ['id' => $id]);
    }

    public function assertNoCycle(int $departmentId, ?int $parentId): void
    {
        $seen = [];
        while ($parentId !== null) {
            if ($parentId === $departmentId || isset($seen[$parentId])) throw new HrConflictException('Struktur departemen membentuk siklus.');
            $seen[$parentId] = true;
            $row = $this->connection->run('SELECT parent_id FROM hr_departments WHERE id=? LIMIT 1', $parentId);
            $parentId = $row ? (int) ($row[0]->parent_id ?? $row[0]['parent_id'] ?? 0) : null;
            $parentId = $parentId ?: null;
        }
    }

    private function saveDepartment(array $input): int
    {
        $code = $this->required($input, 'code', 'Kode departemen');
        $name = $this->required($input, 'name', 'Nama departemen');
        $parent = $this->nullableId($input['parent_id'] ?? null);
        $id = $this->nullableId($input['id'] ?? null);
        $this->assertUnique('hr_departments', $code, $id);
        if ($parent !== null) {
            $this->assertActiveReference('hr_departments', $parent, 'Parent departemen');
            if ($id !== null) $this->assertNoCycle($id, $parent);
        }
        return $this->persist('hr_departments', ['code' => $code, 'name' => $name, 'parent_id' => $parent], $id);
    }

    private function savePosition(array $input): int
    {
        $code = $this->required($input, 'code', 'Kode jabatan');
        $name = $this->required($input, 'name', 'Nama jabatan');
        $id = $this->nullableId($input['id'] ?? null);
        $department = $this->nullableId($input['department_id'] ?? null);
        $this->assertUnique('hr_positions', $code, $id);
        if ($department !== null) $this->assertActiveReference('hr_departments', $department, 'Departemen');
        return $this->persist('hr_positions', ['code' => $code, 'name' => $name, 'department_id' => $department, 'level_rank' => $this->integer($input['level_rank'] ?? 0)], $id);
    }

    private function saveGrade(array $input): int
    {
        $code = $this->required($input, 'code', 'Kode grade');
        $name = $this->required($input, 'name', 'Nama grade');
        $id = $this->nullableId($input['id'] ?? null);
        $this->assertUnique('hr_grades', $code, $id);
        return $this->persist('hr_grades', ['code' => $code, 'name' => $name, 'sort_order' => $this->integer($input['sort_order'] ?? 0)], $id);
    }

    private function saveLocation(array $input): int
    {
        $code = $this->required($input, 'code', 'Kode lokasi');
        $name = $this->required($input, 'name', 'Nama lokasi');
        $id = $this->nullableId($input['id'] ?? null);
        $this->assertUnique('hr_work_locations', $code, $id);
        $latitude = $this->nullableFloat($input['latitude'] ?? null);
        $longitude = $this->nullableFloat($input['longitude'] ?? null);
        $radius = $this->integer($input['geofence_radius_meter'] ?? 0);
        if (($latitude === null) !== ($longitude === null) || ($latitude !== null && ($latitude < -90 || $latitude > 90 || $longitude < -180 || $longitude > 180))) {
            throw new HrValidationException('Koordinat lokasi harus diisi berpasangan dan berada pada rentang yang valid.', ['latitude' => ['Koordinat tidak valid.'], 'longitude' => ['Koordinat tidak valid.']]);
        }
        if ($radius < 0) throw new HrValidationException('Radius geofence tidak boleh negatif.');
        return $this->persist('hr_work_locations', ['code' => $code, 'name' => $name, 'address' => trim((string) ($input['address'] ?? '')) ?: null, 'latitude' => $latitude, 'longitude' => $longitude, 'geofence_radius_meter' => $radius ?: null, 'timezone' => trim((string) ($input['timezone'] ?? 'Asia/Jakarta')) ?: 'Asia/Jakarta'], $id);
    }

    private function saveSchedule(array $input): int
    {
        $code = $this->required($input, 'code', 'Kode jadwal');
        $name = $this->required($input, 'name', 'Nama jadwal');
        $start = trim((string) ($input['start_time'] ?? ''));
        $end = trim((string) ($input['end_time'] ?? ''));
        if ($start === '' || $end === '') throw new HrValidationException('Jam mulai dan selesai wajib diisi.');
        $id = $this->nullableId($input['id'] ?? null);
        $this->assertUnique('hr_work_schedules', $code, $id);
        return $this->persist('hr_work_schedules', ['code' => $code, 'name' => $name, 'start_time' => $start, 'end_time' => $end, 'break_minutes' => $this->integer($input['break_minutes'] ?? 0), 'tolerance_minutes' => $this->integer($input['tolerance_minutes'] ?? 0), 'crosses_midnight' => !empty($input['crosses_midnight']) ? 1 : 0], $id);
    }

    private function saveHoliday(array $input): int
    {
        $date = trim((string) ($input['holiday_date'] ?? ''));
        $name = $this->required($input, 'name', 'Nama hari libur');
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) throw new HrValidationException('Tanggal hari libur tidak valid.');
        $location = $this->nullableId($input['location_id'] ?? null);
        if ($location !== null) $this->assertActiveReference('hr_work_locations', $location, 'Lokasi hari libur');
        $id = $this->nullableId($input['id'] ?? null);
        $duplicate = $this->connection->run('SELECT id FROM hr_holidays WHERE holiday_date=? AND ((location_id IS NULL AND ? IS NULL) OR location_id=?) AND id<>COALESCE(?, 0) LIMIT 1', $date, $location, $location, $id);
        if (!empty($duplicate)) throw new HrConflictException('Hari libur pada tanggal dan lokasi tersebut sudah ada.');
        return $this->persist('hr_holidays', ['holiday_date' => $date, 'name' => $name, 'location_id' => $location, 'is_collective_leave' => !empty($input['is_collective_leave']) ? 1 : 0], $id);
    }

    private function persist(string $table, array $record, ?int $id): int
    {
        return (int) $this->transactions->run(function () use ($table, $record, $id): int {
            if ($id === null) {
                $this->connection->insert($table, $record);
                return (int) $this->connection->lastInsertId();
            }
            if (array_key_exists('active', $record)) $record['active'] = 1;
            $record['updated_at'] = date('Y-m-d H:i:s');
            $this->connection->update($table, $record, ['id' => $id]);
            return $id;
        });
    }

    private function tableFor(string $entity): array
    {
        return match (strtolower(trim($entity))) {
            'department' => ['hr_departments', 'Departemen'], 'position' => ['hr_positions', 'Jabatan'],
            'grade' => ['hr_grades', 'Grade'], 'location' => ['hr_work_locations', 'Lokasi kerja'],
            'schedule' => ['hr_work_schedules', 'Jadwal kerja'], 'holiday' => ['hr_holidays', 'Hari libur'],
            default => throw new HrValidationException('Jenis master organisasi tidak valid.'),
        };
    }

    private function assertUnique(string $table, string $code, ?int $id): void
    {
        $rows = $this->connection->run("SELECT id FROM {$table} WHERE code=? AND id<>COALESCE(?, 0) LIMIT 1", $code, $id);
        if (!empty($rows)) throw new HrConflictException('Kode master sudah digunakan.');
    }

    private function assertActiveReference(string $table, int $id, string $label): void
    {
        if (empty($this->connection->run("SELECT id FROM {$table} WHERE id=? AND active=1 AND deleted_at IS NULL LIMIT 1", $id))) throw new HrValidationException("{$label} tidak ditemukan atau sudah diarsipkan.");
    }

    private function required(array $input, string $key, string $label): string
    {
        $value = trim((string) ($input[$key] ?? ''));
        if ($value === '') throw new HrValidationException("{$label} wajib diisi.", [$key => ["{$label} wajib diisi."]]);
        return $value;
    }

    private function nullableId(mixed $value): ?int { return ($value === null || $value === '') ? null : ((max(0, (int) $value)) ?: null); }
    private function integer(mixed $value): int { return max(0, (int) $value); }
    private function nullableFloat(mixed $value): ?float { return $value === null || $value === '' ? null : (float) $value; }
}
