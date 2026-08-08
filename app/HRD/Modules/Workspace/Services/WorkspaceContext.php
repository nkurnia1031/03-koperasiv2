<?php

declare(strict_types=1);

namespace app\HRD\Modules\Workspace\Services;

use app\HRD\Contracts\HrAuthorizationException;
use app\HRD\Contracts\HrValidationException;
use app\HRD\Contracts\PermissionGate;

final class WorkspaceContext
{
    public const COOPERATIVE = 'cooperative';
    public const HRD = 'hrd';

    public function __construct(private readonly PermissionGate $permissionGate) {}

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

    public function switchTo(string $workspace, int $actorId, string $legacyLevel = ''): string
    {
        if (!in_array($workspace, [self::COOPERATIVE, self::HRD], true)) {
            throw new HrValidationException('Workspace yang dipilih tidak dikenal.');
        }
        if (!in_array($workspace, $this->availableFor($actorId, $legacyLevel), true)) {
            throw new HrAuthorizationException('Anda tidak memiliki akses ke workspace tersebut.');
        }
        $_SESSION['workspace'] = $workspace;
        return $workspace;
    }

    public function defaultRoute(string $workspace): string
    {
        return $workspace === self::HRD ? 'HRD-Dashboard' : 'Beranda';
    }
}
