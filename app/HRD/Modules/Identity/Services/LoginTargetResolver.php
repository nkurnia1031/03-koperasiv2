<?php

declare(strict_types=1);

namespace app\HRD\Modules\Identity\Services;

final class LoginTargetResolver
{
    public function forLevel(?string $level): string
    {
        return strcasecmp(trim((string) $level), 'Karyawan') === 0 ? 'HRD-Dashboard' : 'Beranda';
    }

    public function applyWorkspace(?string $level): void
    {
        $_SESSION['workspace'] = $this->forLevel($level) === 'HRD-Dashboard' ? 'hrd' : 'cooperative';
    }
}
