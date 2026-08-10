<?php

declare(strict_types=1);

namespace app\HRD\Modules\Workflow\Contracts;

final readonly class ApprovalDecision
{
    public function __construct(
        public int $requestId,
        public string $entityType,
        public int $entityId,
        public string $status,
        public int $actorId,
        public string $occurredAt
    ) {
    }
}
