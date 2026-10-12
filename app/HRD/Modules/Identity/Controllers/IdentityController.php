<?php

declare(strict_types=1);

namespace app\HRD\Modules\Identity\Controllers;

use app\DB;
use app\HRD\Http\HrdController;
use app\HRD\Http\HrdResponse;
use app\HRD\Modules\Identity\Repositories\IdentityRepository;
use app\HRD\Modules\Identity\Services\EmployeeIdentityService;
use app\HRD\Modules\Identity\Services\EmployeeImpersonationService;
use app\HRD\Modules\Identity\Services\RbacPermissionGate;
use app\HRD\Support\JsonResponder;
use app\HRD\Support\SessionAdmin;
use app\HRD\Support\TransactionManager;

final class IdentityController extends HrdController
{
    protected function pageDefinition(): array
    {
        return [
            'title' => 'Karyawan',
            'view' => 'Pages.HRD.Identity.Index',
            'route' => 'HRD-Karyawan',
            'icon' => 'fa fa-users',
        ];
    }

    protected function pagePayload(mixed $request, array $session): array
    {
        $db = DB::con();
        $repository = new IdentityRepository($db);
        $admin = SessionAdmin::fromSession($session);
        $canManageEmployees = (new RbacPermissionGate($db))->allows($this->actorId($session), 'hrd.employee.manage');
        return [
            'employees' => $repository->listEmployees(),
            'lookups' => $repository->organizationLookups(),
            'canManageEmployees' => $canManageEmployees,
            'canLoginAsEmployee' => $canManageEmployees && $admin !== null && strcasecmp((string) ($admin->level ?? ''), 'Admin') === 0,
        ];
    }

    public function IndexApi(mixed $request = null, mixed $session = null, mixed $blade = null): array
    {
        return (new JsonResponder())->success(
            (new IdentityRepository(DB::con()))->listEmployees(),
            'Data karyawan berhasil dimuat.'
        );
    }

    public function OptionsApi(mixed $request = null, mixed $session = null, mixed $blade = null): array
    {
        return (new JsonResponder())->success(
            (new IdentityRepository(DB::con()))->listAvailableAccounts((string) ($this->value($request, 'q') ?? '')),
            'Pilihan akun berhasil dimuat.'
        );
    }

    public function DetailApi(mixed $request = null, mixed $session = null, mixed $blade = null): array
    {
        $employee = (new IdentityRepository(DB::con()))->findEmployeeById((int) ($this->value($request, 'key') ?? 0));
        if (!$employee) throw new \app\HRD\Contracts\HrValidationException('Karyawan tidak ditemukan.');
        return (new JsonResponder())->success($employee, 'Detail karyawan berhasil dimuat.');
    }

    public function IdCard(mixed $request = null, mixed $session = null, mixed $blade = null): HrdResponse
    {
        $employee = (new IdentityRepository(DB::con()))->findEmployeeById((int) ($this->value($request, 'key') ?? 0));
        if (!$employee) throw new \app\HRD\Contracts\HrValidationException('Karyawan tidak ditemukan.');
        if ($blade === null) throw new \RuntimeException('Renderer ID Card tidak tersedia.');
        return HrdResponse::html($blade->run('Pages.HRD.Identity.IdCard', ['employee' => $employee]));
    }

    public function loginAs(mixed $request = null, mixed $session = null, mixed $blade = null): HrdResponse
    {
        $session = is_array($session) ? $session : $_SESSION;
        $admin = SessionAdmin::fromSession($session);
        if ($admin === null) {
            throw new \app\HRD\Contracts\HrAuthorizationException('Sesi Admin tidak ditemukan.');
        }

        $service = new EmployeeImpersonationService(new IdentityRepository(DB::con()));
        $context = $service->begin(
            (int) ($this->value($request, 'employee_id') ?? 0),
            $admin,
            (string) ($_ENV['ENV'] ?? getenv('ENV') ?: '')
        );
        $_SESSION['admin'] = $context['admin'];
        $_SESSION['workspace'] = $context['workspace'];
        $_SESSION['hrd_impersonation'] = $context['hrd_impersonation'];

        return HrdResponse::redirect('HRD-Dashboard');
    }


    public function create(mixed $request = null, mixed $session = null, mixed $blade = null): array
    {
        $db = DB::con();
        $service = new EmployeeIdentityService(
            $db,
            new IdentityRepository($db),
            new TransactionManager($db),
            new RbacPermissionGate($db)
        );
        $input = $this->input($request);
        $mode = (string) ($input['mode'] ?? 'new');
        $employeeId = $mode === 'existing'
            ? $service->linkExistingAccount(is_scalar($input['idAnggota'] ?? null) ? (string) $input['idAnggota'] : '', $input, $this->actorId($session))
            : $service->createNonMemberAccount($input, $this->actorId($session));

        return (new JsonResponder())->success(['employee_id' => $employeeId], 'Karyawan berhasil ditambahkan.');
    }

    public function update(mixed $request = null, mixed $session = null, mixed $blade = null): array
    {
        $db = DB::con();
        $input = $this->input($request);
        $service = new EmployeeIdentityService(
            $db, new IdentityRepository($db), new TransactionManager($db), new RbacPermissionGate($db)
        );
        $passwordNotificationSent = $service->updateEmployee((int) ($input['employee_id'] ?? 0), $input, $this->actorId($session));
        $message = $passwordNotificationSent
            ? 'Data karyawan dan password berhasil diperbarui. Notifikasi telah dikirim ke email karyawan.'
            : 'Data karyawan berhasil diperbarui.';
        if ((string) ($input['password'] ?? '') !== '' && !$passwordNotificationSent) {
            $message .= ' Password sudah berubah, tetapi email notifikasi belum dapat dikirim.';
        }
        return (new JsonResponder())->success(['password_notification_sent' => $passwordNotificationSent], $message);
    }

    public function activatePending(mixed $request = null, mixed $session = null, mixed $blade = null): array
    {
        $db = DB::con();
        $input = $this->input($request);
        $service = new EmployeeIdentityService($db, new IdentityRepository($db), new TransactionManager($db), new RbacPermissionGate($db));
        $service->activatePendingAccount(
            (int) ($input['employee_id'] ?? 0),
            (string) ($input['email'] ?? ''),
            (string) ($input['phone'] ?? ''),
            $this->actorId($session)
        );
        return (new JsonResponder())->success(null, 'Kontak tersimpan dan akun aktif. Karyawan dapat membuat password melalui Lupa Password.');
    }

    public function bulkStatus(mixed $request = null, mixed $session = null, mixed $blade = null): array
    {
        $input = $this->input($request);
        $ids = $input['employee_ids'] ?? [];
        $ids = is_array($ids) ? $ids : [$ids];
        $db = DB::con();
        $service = new EmployeeIdentityService($db, new IdentityRepository($db), new TransactionManager($db), new RbacPermissionGate($db));
        $count = $service->bulkUpdateStatus($ids, (string) ($input['status'] ?? ''), $this->actorId($session));
        return (new JsonResponder())->success(['count' => $count], $count . ' status karyawan berhasil diperbarui.');
    }

    public function separate(mixed $request = null, mixed $session = null, mixed $blade = null): array
    {
        $input = $this->input($request);
        $db = DB::con();
        $service = new EmployeeIdentityService($db, new IdentityRepository($db), new TransactionManager($db), new RbacPermissionGate($db));
        $service->separateEmployee(
            (int) ($input['employee_id'] ?? 0),
            (string) ($input['status'] ?? ''),
            (string) ($input['end_date'] ?? ''),
            $this->actorId($session)
        );
        return (new JsonResponder())->success(null, 'Status akhir kerja tersimpan. Akses HRIS dicabut; akun dan data Koperasi tetap aktif.');
    }

    public function archive(mixed $request = null, mixed $session = null, mixed $blade = null): array
    {
        $db = DB::con();
        $input = $this->input($request);
        $service = new EmployeeIdentityService($db, new IdentityRepository($db), new TransactionManager($db), new RbacPermissionGate($db));
        $service->archiveEmployee((int) ($input['employee_id'] ?? 0), $this->actorId($session));
        return (new JsonResponder())->success(null, 'Profil HRIS diarsipkan. Akun Koperasi dan seluruh histori tetap disimpan.');
    }

    public function link(mixed $request = null, mixed $session = null, mixed $blade = null): array
    {
        $db = DB::con();
        $service = new EmployeeIdentityService(
            $db,
            new IdentityRepository($db),
            new TransactionManager($db),
            new RbacPermissionGate($db)
        );
        $rawAccountId = $this->value($request, 'idAnggota');
        $employee = $service->linkExistingAccount(
            is_scalar($rawAccountId) ? (string) $rawAccountId : '',
            $this->input($request),
            $this->actorId($session)
        );

        return (new JsonResponder())->success($employee, 'Akun berhasil ditautkan sebagai karyawan.');
    }

    public function assignRole(mixed $request = null, mixed $session = null, mixed $blade = null): array
    {
        $db = DB::con();
        $service = new EmployeeIdentityService(
            $db,
            new IdentityRepository($db),
            new TransactionManager($db),
            new RbacPermissionGate($db)
        );
        $service->assignRole(
            (int) $this->value($request, 'idAnggota'),
            (string) $this->value($request, 'role'),
            $this->actorId($session),
            (string) ($this->value($request, 'effective_from') ?: date('Y-m-d')),
            $this->value($request, 'effective_until')
        );

        return (new JsonResponder())->success(null, 'Role berhasil diberikan.');
    }

    public function revokeRole(mixed $request = null, mixed $session = null, mixed $blade = null): array
    {
        $db = DB::con();
        $service = new EmployeeIdentityService(
            $db,
            new IdentityRepository($db),
            new TransactionManager($db),
            new RbacPermissionGate($db)
        );
        $service->revokeRole((int) $this->value($request, 'id'), $this->actorId($session));

        return (new JsonResponder())->success(null, 'Role berhasil dicabut.');
    }
}
