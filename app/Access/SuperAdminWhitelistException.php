<?php

declare(strict_types=1);

namespace app\Access;

use RuntimeException;

final class SuperAdminWhitelistException extends RuntimeException
{
    public function __construct(string $message, private readonly int $httpStatus = 422)
    {
        parent::__construct($message);
    }

    public function httpStatus(): int
    {
        return $this->httpStatus;
    }
}
