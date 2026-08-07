<?php

declare(strict_types=1);

namespace app\HRD\Modules\Identity\Services;

final class LegacyLevelAdapter
{
    public function roleForLegacyLevel(?string $level): ?string
    {
        return match (strtolower(trim((string) $level))) {
            'admin' => 'super_admin',
            'management', 'manajemen' => 'manager',
            default => null,
        };
    }
}
