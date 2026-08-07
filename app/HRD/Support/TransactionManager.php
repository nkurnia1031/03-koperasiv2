<?php

declare(strict_types=1);

namespace app\HRD\Support;

use Throwable;

final class TransactionManager
{
    public function __construct(private readonly object $connection)
    {
    }

    public function run(callable $callback): mixed
    {
        $this->connection->beginTransaction();
        try {
            $result = $callback($this->connection);
            $this->connection->commit();

            return $result;
        } catch (Throwable $exception) {
            if ($this->connection->inTransaction()) {
                $this->connection->rollBack();
            }
            throw $exception;
        }
    }
}
