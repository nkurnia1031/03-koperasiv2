<?php

declare(strict_types=1);

namespace app\HRD\Modules\Identity\Controllers;

use app\DB;
use app\HRD\Modules\Identity\Repositories\IdentityRepository;
use app\HRD\Modules\Identity\Services\EmployeeIdentityService;
use app\HRD\Modules\Identity\Services\RbacPermissionGate;
use app\HRD\Support\JsonResponder;
use app\HRD\Support\TransactionManager;
use Throwable;

final class IdentityController
{
    public function index(mixed $request = null, mixed $session = null, mixed $blade = null): array
    {
        try {
            return (new JsonResponder())->success((new IdentityRepository(DB::con()))->listEmployees(), 'Data karyawan berhasil dimuat.');
        } catch (Throwable $exception) {
            return (new JsonResponder())->failure($exception, 'Data karyawan belum dapat dimuat.');
        }
    }

    public function link(mixed $request = null, mixed $session = null, mixed $blade = null): array
    {
        try {
            $db = DB::con();
            $gate = new RbacPermissionGate($db);
            $service = new EmployeeIdentityService($db, new IdentityRepository($db), new TransactionManager($db), $gate);
            return (new JsonResponder())->success($service->linkExistingAccount((int) $this->value($request, 'idAnggota'), $this->input($request), $this->actorId($session)), 'Akun berhasil ditautkan sebagai karyawan.');
        } catch (Throwable $exception) {
            return (new JsonResponder())->failure($exception, 'Akun belum dapat ditautkan.');
        }
    }

    public function assignRole(mixed $request = null, mixed $session = null, mixed $blade = null): array
    {
        try {
            $db = DB::con();
            $service = new EmployeeIdentityService($db, new IdentityRepository($db), new TransactionManager($db), new RbacPermissionGate($db));
            $service->assignRole((int) $this->value($request, 'idAnggota'), (string) $this->value($request, 'role'), $this->actorId($session), (string) ($this->value($request, 'effective_from') ?: date('Y-m-d')), $this->value($request, 'effective_until'));
            return (new JsonResponder())->success(null, 'Role berhasil diberikan.');
        } catch (Throwable $exception) {
            return (new JsonResponder())->failure($exception, 'Role belum dapat diberikan.');
        }
    }

    public function revokeRole(mixed $request = null, mixed $session = null, mixed $blade = null): array
    {
        try {
            $db = DB::con();
            $service = new EmployeeIdentityService($db, new IdentityRepository($db), new TransactionManager($db), new RbacPermissionGate($db));
            $service->revokeRole((int) $this->value($request, 'id'), $this->actorId($session));
            return (new JsonResponder())->success(null, 'Role berhasil dicabut.');
        } catch (Throwable $exception) {
            return (new JsonResponder())->failure($exception, 'Role belum dapat dicabut.');
        }
    }

    private function input(mixed $request): array
    {
        if (is_array($request)) return $request;
        if (is_object($request) && isset($request->input)) return (array) $request->input;
        return [];
    }

    private function value(mixed $request, string $key): mixed { return $this->input($request)[$key] ?? null; }
    private function actorId(mixed $session): int { return (int) ((is_array($session) ? ($session['admin']->idAnggota ?? 0) : ($_SESSION['admin']->idAnggota ?? 0))); }
}
