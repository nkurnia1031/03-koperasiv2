<?php

declare(strict_types=1);

namespace app\HRD\Modules\Access\Controllers;

use app\HRD\Support\JsonResponder;
use Throwable;

final class CooperativeAccessController extends AccessController
{
    public function RoleApi(mixed $request = null, mixed $session = null, mixed $blade = null): array
    {
        return $this->respondWithJsonFailure(fn (): array => parent::RoleApi($request, $session, $blade));
    }

    public function PermissionApi(mixed $request = null, mixed $session = null, mixed $blade = null): array
    {
        return $this->respondWithJsonFailure(fn (): array => parent::PermissionApi($request, $session, $blade));
    }

    public function RoleCrud(mixed $request = null, mixed $session = null, mixed $blade = null): array
    {
        return $this->respondWithJsonFailure(fn (): array => parent::RoleCrud($request, $session, $blade));
    }

    public function RolePermissions(mixed $request = null, mixed $session = null, mixed $blade = null): array
    {
        return $this->respondWithJsonFailure(fn (): array => parent::RolePermissions($request, $session, $blade));
    }

    public function AccountRoles(mixed $request = null, mixed $session = null, mixed $blade = null): array
    {
        return $this->respondWithJsonFailure(fn (): array => parent::AccountRoles($request, $session, $blade));
    }

    public function ArchiveRole(mixed $request = null, mixed $session = null, mixed $blade = null): array
    {
        return $this->respondWithJsonFailure(fn (): array => parent::ArchiveRole($request, $session, $blade));
    }

    public function RestoreRole(mixed $request = null, mixed $session = null, mixed $blade = null): array
    {
        return $this->respondWithJsonFailure(fn (): array => parent::RestoreRole($request, $session, $blade));
    }

    public function AuditApi(mixed $request = null, mixed $session = null, mixed $blade = null): array
    {
        return $this->respondWithJsonFailure(fn (): array => parent::AuditApi($request, $session, $blade));
    }

    protected function pageDefinition(): array
    {
        return [
            'title' => 'Role & Akses Koperasi',
            'view' => 'Pages.Access.Index',
            'route' => 'Koperasi-Access-Role',
            'icon' => 'fa fa-user-shield',
            'workspace' => 'cooperative',
        ];
    }

    protected function lockedWorkspace(): ?string
    {
        return 'cooperative';
    }

    protected function managementPermission(): string
    {
        return 'coop.access.manage';
    }

    protected function assignmentManagementPermission(): string
    {
        return 'coop.access.manage';
    }

    protected function auditViewPermission(): string
    {
        return 'coop.access.manage';
    }

    /** @param callable(): array $action @return array<string, mixed> */
    private function respondWithJsonFailure(callable $action): array
    {
        try {
            return $action();
        } catch (Throwable $exception) {
            $responder = new JsonResponder();
            http_response_code($responder->statusFor($exception));
            return $responder->failure($exception);
        }
    }
}
