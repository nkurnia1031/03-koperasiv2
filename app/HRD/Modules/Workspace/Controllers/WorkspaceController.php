<?php

declare(strict_types=1);

namespace app\HRD\Modules\Workspace\Controllers;

use app\DB;
use app\HRD\Http\HrdController;
use app\HRD\Http\HrdResponse;
use app\HRD\Modules\Identity\Services\RbacPermissionGate;
use app\HRD\Modules\Workspace\Services\WorkspaceContext;

final class WorkspaceController extends HrdController
{
    protected function pageDefinition(): array
    {
        return [
            'title' => 'HRIS KJPPT',
            'view' => 'Pages.HRD.Workspace.Dashboard',
            'route' => 'HRD-Dashboard',
            'icon' => 'fa fa-th-large',
        ];
    }

    public function switchWorkspace(mixed $request = null, mixed $session = null, mixed $blade = null): HrdResponse
    {
        $session = is_array($session) ? $session : $_SESSION;
        $admin = $session['admin'] ?? null;
        $legacyLevel = is_object($admin) ? (string) ($admin->level ?? '') : '';
        $context = new WorkspaceContext(new RbacPermissionGate(DB::con()));
        $target = $context->switchTo(
            (string) $this->value($request, 'workspace'),
            $this->actorId($session),
            $legacyLevel
        );

        return HrdResponse::redirect($context->defaultRoute($target));
    }
}
