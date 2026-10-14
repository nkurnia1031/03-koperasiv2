<?php

declare(strict_types=1);

namespace app\HRD\Modules\Payroll\Components\Assignment\Controllers;

use app\DB;
use app\HRD\Http\HrdController;
use app\HRD\Modules\Payroll\Components\Assignment\Repositories\SalaryAssignmentRepository;
use app\HRD\Modules\Payroll\Components\Assignment\Services\SalaryAssignmentService;
use app\HRD\Modules\Payroll\Components\Repositories\SalaryComponentRepository;
use app\HRD\Support\JsonResponder;
use app\HRD\Support\TransactionManager;

final class SalaryAssignmentController extends HrdController
{
    protected function pageDefinition(): array
    {
        return [
            'title' => 'Assignment komponen gaji',
            'view' => 'Pages.HRD.Payroll.Components.Index',
            'route' => 'HRD-Payroll-Components',
            'icon' => 'fa fa-sliders-h',
        ];
    }

    public function EmployeeCompensationApi(mixed $request = null, mixed $session = null, mixed $blade = null): array
    {
        $employeeId = $this->positiveId($this->value($request, 'employee_id'), 'employee_id');

        return (new JsonResponder())->success(
            $this->service()->summary($employeeId),
            'Assignment komponen gaji berhasil dimuat.'
        );
    }

    public function EmployeeOptionsApi(mixed $request = null, mixed $session = null, mixed $blade = null): array
    {
        return (new JsonResponder())->success(
            $this->service()->employeeOptions($this->input($request)),
            'Pilihan karyawan aktif berhasil dimuat.'
        );
    }

    public function EmployeeOverviewApi(mixed $request = null, mixed $session = null, mixed $blade = null): array
    {
        return (new JsonResponder())->success(
            $this->service()->overview($this->input($request)),
            'Ringkasan komponen karyawan berhasil dimuat.'
        );
    }

    public function SaveEmployeeCompensation(mixed $request = null, mixed $session = null, mixed $blade = null): array
    {
        $actorId = $this->actorId($session);
        $result = $this->service()->save($this->input($request), $actorId);

        return (new JsonResponder())->success($result, 'Assignment komponen gaji berhasil disimpan langsung.');
    }

    public function ArchiveEmployeeCompensation(mixed $request = null, mixed $session = null, mixed $blade = null): array
    {
        $employeeId = $this->positiveId($this->value($request, 'employee_id'), 'employee_id');
        $assignmentId = $this->positiveId($this->value($request, 'id'), 'id');
        $actorId = $this->actorId($session);
        $assignmentId = $this->service()->archive(
            $employeeId,
            $assignmentId,
            (string) ($this->value($request, 'effective_from') ?? ''),
            $actorId
        );

        return (new JsonResponder())->success([
            'assignment_id' => $assignmentId,
            'status' => 'archived',
        ], 'Assignment berhasil diarsipkan sesuai tanggal efektif.');
    }

    private function service(): SalaryAssignmentService
    {
        $connection = DB::con();

        return new SalaryAssignmentService(
            $connection,
            new SalaryAssignmentRepository($connection),
            new SalaryComponentRepository($connection),
            new TransactionManager($connection)
        );
    }

    private function positiveId(mixed $value, string $field): int
    {
        $id = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($id === false) {
            throw new \app\HRD\Contracts\HrValidationException('Identitas data tidak valid.', [$field => ['Gunakan ID angka yang valid.']]);
        }

        return (int) $id;
    }
}
