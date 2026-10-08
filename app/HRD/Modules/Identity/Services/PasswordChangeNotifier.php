<?php

declare(strict_types=1);

namespace app\HRD\Modules\Identity\Services;

interface PasswordChangeNotifier
{
    public function notify(string $email, string $name): bool;
}
