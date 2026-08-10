<?php

declare(strict_types=1);

namespace app\HRD\Modules\Workflow\Contracts;

interface ApprovalDecisionHandler
{
    public function entityType(): string;

    public function synchronize(ApprovalDecision $decision): void;
}
