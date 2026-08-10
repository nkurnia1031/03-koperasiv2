<?php

declare(strict_types=1);

namespace app\HRD\Modules\Workflow\Services;

use app\HRD\Contracts\HrConflictException;
use app\HRD\Modules\Workflow\Contracts\ApprovalDecision;
use app\HRD\Modules\Workflow\Contracts\ApprovalDecisionHandler;
use InvalidArgumentException;

final class ApprovalDecisionSynchronizer
{
    /** @var array<string, ApprovalDecisionHandler> */
    private array $handlers = [];

    /** @param iterable<ApprovalDecisionHandler> $handlers */
    public function __construct(iterable $handlers)
    {
        foreach ($handlers as $handler) {
            $entityType = trim($handler->entityType());
            if ($entityType === '') {
                throw new InvalidArgumentException('Handler approval wajib memiliki entity type.');
            }
            if (isset($this->handlers[$entityType])) {
                throw new InvalidArgumentException("Handler approval {$entityType} terdaftar lebih dari satu kali.");
            }
            $this->handlers[$entityType] = $handler;
        }
    }

    public function synchronize(ApprovalDecision $decision): void
    {
        $handler = $this->handlers[$decision->entityType] ?? null;
        if ($handler === null) {
            throw new HrConflictException(
                'Status sumber pengajuan belum dapat disinkronkan. Hubungi administrator sebelum mengulang keputusan.'
            );
        }

        $handler->synchronize($decision);
    }
}
