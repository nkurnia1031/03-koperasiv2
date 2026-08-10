<?php

declare(strict_types=1);

namespace app\HRD\Modules\Workspace\Services;

use app\HRD\Contracts\HrAuthorizationException;
use app\HRD\Contracts\HrValidationException;
use app\HRD\Contracts\PermissionGate;
use app\HRD\Modules\Workspace\Repositories\WorkspacePreferenceRepository;
use Throwable;

final class WorkspaceContext
{
    public const COOPERATIVE = 'cooperative';
    public const HRD = 'hrd';

    public function __construct(
        private readonly PermissionGate $permissionGate,
        private readonly ?WorkspacePreferenceRepository $preferences = null
    ) {}

    /** @return list<string> */
    public function availableFor(int $actorId, string $legacyLevel = ''): array
    {
        $available = in_array($legacyLevel, [
            'Admin', 'Ketua', 'Wakil Ketua', 'Sekretaris', 'Bendahara I',
            'Bendahara II', 'Pengawas', 'Manajemen', 'Management', 'Anggota',
        ], true) ? [self::COOPERATIVE] : [];
        if ($this->permissionGate->allows($actorId, 'hrd.workspace.access')) {
            $available[] = self::HRD;
        }
        return array_values(array_unique($available));
    }

    public function current(): string
    {
        $current = $_SESSION['workspace'] ?? self::COOPERATIVE;
        return in_array($current, [self::COOPERATIVE, self::HRD], true) ? $current : self::COOPERATIVE;
    }

    public function defaultFor(int $actorId, string $legacyLevel = ''): string
    {
        $available = $this->availableFor($actorId, $legacyLevel);
        $current = $this->current();
        if (in_array($current, $available, true)) return $current;

        $preferred = $this->preferredWorkspace($actorId);
        if ($preferred !== null && in_array($preferred, $available, true)) return $preferred;

        return $available[0] ?? self::COOPERATIVE;
    }

    public function switchTo(string $workspace, int $actorId, string $legacyLevel = ''): string
    {
        if (!in_array($workspace, [self::COOPERATIVE, self::HRD], true)) {
            throw new HrValidationException('Workspace yang dipilih tidak dikenal.');
        }
        if (!in_array($workspace, $this->availableFor($actorId, $legacyLevel), true)) {
            throw new HrAuthorizationException('Anda tidak memiliki akses ke workspace tersebut.');
        }
        $_SESSION['workspace'] = $workspace;
        $this->savePreference($actorId, $workspace);
        return $workspace;
    }

    public function defaultRoute(string $workspace): string
    {
        return $workspace === self::HRD ? 'HRD-Dashboard' : 'Beranda';
    }

    private function preferredWorkspace(int $actorId): ?string
    {
        if ($this->preferences === null) {
            return null;
        }

        try {
            return $this->preferences->find($actorId);
        } catch (Throwable $exception) {
            // Preferensi database bersifat tambahan. Session tetap menjadi
            // sumber konteks request dan tidak boleh gagal hanya karena tabel
            // preferensi belum tersedia pada deployment bertahap.
            error_log('[HRD workspace preference] read gagal: ' . $exception->getMessage());
            return null;
        }
    }

    private function savePreference(int $actorId, string $workspace): void
    {
        if ($this->preferences === null) {
            return;
        }

        try {
            $this->preferences->save($actorId, $workspace);
        } catch (Throwable $exception) {
            error_log('[HRD workspace preference] write gagal: ' . $exception->getMessage());
        }
    }
}
