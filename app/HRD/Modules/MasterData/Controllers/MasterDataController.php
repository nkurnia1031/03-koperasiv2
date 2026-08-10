<?php

declare(strict_types=1);

namespace app\HRD\Modules\MasterData\Controllers;

use app\DB;
use app\HRD\Contracts\HrValidationException;
use app\HRD\Http\HrdController;
use app\HRD\Modules\MasterData\Repositories\MasterDataRepository;
use app\HRD\Modules\MasterData\Services\AssignmentService;
use app\HRD\Modules\MasterData\Services\OrganizationService;
use app\HRD\Modules\Identity\Services\RbacPermissionGate;
use app\HRD\Support\JsonResponder;
use app\HRD\Support\TransactionManager;

final class MasterDataController extends HrdController
{
    protected function pageDefinition(): array
    {
        return [
            'title' => 'Organisasi',
            'view' => 'Pages.HRD.MasterData.Index',
            'route' => 'HRD-Organisasi',
            'icon' => 'fa fa-sitemap',
        ];
    }

    protected function pagePayload(mixed $request, array $session): array
    {
        return $this->masterPayload($session);
    }

    public function IndexApi(mixed $request = null, mixed $session = null, mixed $blade = null): array
    {
        return (new JsonResponder())->success($this->masterPayload(is_array($session) ? $session : []), 'Master karyawan berhasil dimuat.');
    }

    public function department(mixed $request = null, mixed $session = null, mixed $blade = null): array
    {
        $db = DB::con();
        $id = (new OrganizationService($db, new TransactionManager($db)))
            ->createDepartment($this->input($request), $this->actorId($session));

        return (new JsonResponder())->success(['id' => $id], 'Departemen berhasil dibuat.');
    }

    public function save(mixed $request = null, mixed $session = null, mixed $blade = null): array
    {
        $db = DB::con();
        $id = (new OrganizationService($db, new TransactionManager($db)))->save($this->input($request), $this->actorId($session));
        return (new JsonResponder())->success(['id' => $id], 'Master organisasi berhasil disimpan.');
    }

    public function assignment(mixed $request = null, mixed $session = null, mixed $blade = null): array
    {
        $db = DB::con();
        $id = (new AssignmentService($db, new TransactionManager($db)))
            ->assign($this->input($request), $this->actorId($session));

        return (new JsonResponder())->success(['id' => $id], 'Assignment berhasil disimpan.');
    }

    public function employeeApi(mixed $request = null, mixed $session = null, mixed $blade = null): array
    {
        $repository = new MasterDataRepository(DB::con());
        $employeeId = (int) ($this->value($request, 'employee_id') ?? 0);
        $employee = $repository->findEmployee($employeeId);
        if (!$employee) throw new HrValidationException('Karyawan tidak ditemukan.');
        return (new JsonResponder())->success([
            'employee' => $employee,
            'assignments' => $repository->assignmentHistory($employeeId),
        ], 'Detail assignment berhasil dimuat.');
    }

    public function archive(mixed $request = null, mixed $session = null, mixed $blade = null): array
    {
        $input = $this->input($request);
        $entity = (string) ($input['entity'] ?? '');
        if ($entity === '') {
            $entity = match ((string) ($input['table'] ?? '')) {
                'hr_departments' => 'department', 'hr_positions' => 'position', 'hr_grades' => 'grade',
                'hr_work_locations' => 'location', 'hr_work_schedules' => 'schedule', 'hr_holidays' => 'holiday',
                default => '',
            };
        }
        (new OrganizationService(DB::con(), new TransactionManager(DB::con())))->archive($entity, (int) ($input['id'] ?? 0));

        return (new JsonResponder())->success(null, 'Master berhasil diarsipkan.');
    }

    public function restore(mixed $request = null, mixed $session = null, mixed $blade = null): array
    {
        $input = $this->input($request);
        (new OrganizationService(DB::con(), new TransactionManager(DB::con())))->restore((string) ($input['entity'] ?? ''), (int) ($input['id'] ?? 0));
        return (new JsonResponder())->success(null, 'Master berhasil dipulihkan.');
    }

    /** @return array<string, mixed> */
    private function masterPayload(array $session = []): array
    {
        $repository = new MasterDataRepository(DB::con());
        $actorId = $this->actorId($session);
        $gate = new RbacPermissionGate(DB::con());

        return [
            'employees' => $repository->listEmployees(),
            'lookups' => $repository->listLookups(),
            'canManageMaster' => $gate->allows($actorId, 'hrd.master.manage'),
            'canManageAssignment' => $gate->allows($actorId, 'hrd.assignment.manage'),
        ];
    }
}
