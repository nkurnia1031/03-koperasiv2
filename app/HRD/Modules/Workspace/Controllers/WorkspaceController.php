<?php

declare(strict_types=1);

namespace app\HRD\Modules\Workspace\Controllers;

use app\DB;
use app\DemoReadinessCatalog;
use app\HRD\Http\HrdController;
use app\HRD\Http\HrdResponse;
use app\HRD\Modules\Identity\Repositories\IdentityRepository;
use app\HRD\Modules\Identity\Services\EmployeeImpersonationService;
use app\HRD\Modules\Identity\Services\RbacPermissionGate;
use app\HRD\Modules\Workspace\Services\WorkspaceContext;
use app\HRD\Modules\Workspace\Repositories\WorkspacePreferenceRepository;
use app\HRD\Support\SessionAdmin;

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

    protected function pagePayload(mixed $request, array $session): array
    {
        $admin = SessionAdmin::fromSession($session);

        return [
            'demoReadiness' => DemoReadinessCatalog::summary((string) ($admin->level ?? '')),
        ];
    }

    public function switchWorkspace(mixed $request = null, mixed $session = null, mixed $blade = null): HrdResponse
    {
        $session = is_array($session) ? $session : $_SESSION;
        $admin = SessionAdmin::fromSession($session);
        $legacyLevel = $admin !== null ? (string) ($admin->level ?? '') : '';
        $connection = DB::con();
        $from = (string) ($_SESSION['workspace'] ?? WorkspaceContext::COOPERATIVE);
        $context = new WorkspaceContext(new RbacPermissionGate($connection), new WorkspacePreferenceRepository($connection));
        $target = $context->switchTo(
            (string) $this->value($request, 'workspace'),
            $this->actorId($session),
            $legacyLevel
        );

        try {
            $connection->insert('hr_audit_logs', [
                'actor_id' => $this->actorId($session),
                'event_name' => 'hr.workspace.switched',
                'aggregate_type' => 'workspace',
                'aggregate_id' => $this->actorId($session),
                'correlation_id' => $this->uuid(),
                'before_payload' => json_encode(['workspace' => $from], JSON_UNESCAPED_UNICODE),
                'after_payload' => json_encode(['workspace' => $target], JSON_UNESCAPED_UNICODE),
                'created_at' => date('Y-m-d H:i:s'),
            ]);
        } catch (\Throwable $exception) {
            error_log('[HRD workspace] audit gagal: ' . $exception->getMessage());
        }

        return HrdResponse::redirect($context->defaultRoute($target));
    }

    private function uuid(): string
    {
        $bytes = random_bytes(16);
        $bytes[6] = chr((ord($bytes[6]) & 0x0f) | 0x40);
        $bytes[8] = chr((ord($bytes[8]) & 0x3f) | 0x80);
        return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($bytes), 4));
    }

    public function stopImpersonation(mixed $request = null, mixed $session = null, mixed $blade = null): HrdResponse
    {
        $session = is_array($session) ? $session : $_SESSION;
        $context = (new EmployeeImpersonationService(new IdentityRepository(DB::con())))->end($session);
        $_SESSION['admin'] = $context['admin'];
        $_SESSION['workspace'] = $context['workspace'];
        unset($_SESSION['hrd_impersonation']);

        return HrdResponse::redirect('HRD-Karyawan');
    }
}
