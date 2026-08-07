<?php

declare(strict_types=1);

namespace app\HRD\Modules\MasterData\Services;

use app\HRD\Contracts\HrConflictException;
use app\HRD\Contracts\HrValidationException;
use app\HRD\Support\TransactionManager;

final class OrganizationService
{
    public function __construct(private readonly object $connection, private readonly TransactionManager $transactions) {}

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
}
