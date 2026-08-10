<?php

declare(strict_types=1);

namespace app\HRD\Modules\Workspace\Repositories;

final class WorkspacePreferenceRepository
{
    public function __construct(private readonly object $connection) {}

    public function find(int $actorId): ?string
    {
        if ($actorId < 0) return null;
        $rows = $this->connection->run(
            'SELECT last_workspace FROM hr_account_preferences WHERE idAnggota = ? LIMIT 1',
            $actorId
        );
        $row = is_array($rows) ? ($rows[0] ?? null) : null;
        $value = is_object($row) ? ($row->last_workspace ?? null) : (is_array($row) ? ($row['last_workspace'] ?? null) : null);
        return in_array($value, ['cooperative', 'hrd'], true) ? $value : null;
    }

    public function save(int $actorId, string $workspace): void
    {
        $this->connection->insertOnDuplicateKeyUpdate('hr_account_preferences', [
            'idAnggota' => $actorId,
            'last_workspace' => $workspace,
            'updated_at' => date('Y-m-d H:i:s'),
        ], ['last_workspace', 'updated_at']);
    }
}
