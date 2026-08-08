<?php

declare(strict_types=1);

namespace app\HRD\Modules\MasterData\Controllers;

use app\DB;
use app\HRD\Contracts\HrValidationException;
use app\HRD\Http\HrdController;
use app\HRD\Modules\MasterData\Repositories\MasterDataRepository;
use app\HRD\Modules\MasterData\Services\AssignmentService;
use app\HRD\Modules\MasterData\Services\OrganizationService;
use app\HRD\Support\JsonResponder;
use app\HRD\Support\TransactionManager;

final class MasterDataController extends HrdController
{
    protected function pageDefinition(): array
    {
        return [
            'title' => 'Data Karyawan & Organisasi',
            'view' => 'Pages.HRD.MasterData.Index',
            'route' => 'HRD-MasterData-Index',
            'icon' => 'fa fa-sitemap',
        ];
    }

    protected function pagePayload(mixed $request, array $session): array
    {
        return $this->masterPayload();
    }

    public function IndexApi(mixed $request = null, mixed $session = null, mixed $blade = null): array
    {
        return (new JsonResponder())->success($this->masterPayload(), 'Master karyawan berhasil dimuat.');
    }

    public function department(mixed $request = null, mixed $session = null, mixed $blade = null): array
    {
        $db = DB::con();
        $id = (new OrganizationService($db, new TransactionManager($db)))
            ->createDepartment($this->input($request), $this->actorId($session));

        return (new JsonResponder())->success(['id' => $id], 'Departemen berhasil dibuat.');
    }

    public function assignment(mixed $request = null, mixed $session = null, mixed $blade = null): array
    {
        $db = DB::con();
        $id = (new AssignmentService($db, new TransactionManager($db)))
            ->assign($this->input($request), $this->actorId($session));

        return (new JsonResponder())->success(['id' => $id], 'Assignment berhasil disimpan.');
    }

    public function archive(mixed $request = null, mixed $session = null, mixed $blade = null): array
    {
        $input = $this->input($request);
        $table = (string) ($input['table'] ?? '');
        $allowed = ['hr_departments', 'hr_positions', 'hr_grades', 'hr_work_locations', 'hr_work_schedules'];
        if (!in_array($table, $allowed, true)) {
            throw new HrValidationException('Master yang dipilih tidak valid.', ['table' => ['Pilih master yang valid.']]);
        }

        DB::con()->update(
            $table,
            ['active' => 0, 'deleted_at' => date('Y-m-d H:i:s')],
            ['id' => (int) ($input['id'] ?? 0)]
        );

        return (new JsonResponder())->success(null, 'Master berhasil diarsipkan.');
    }

    /** @return array<string, mixed> */
    private function masterPayload(): array
    {
        $repository = new MasterDataRepository(DB::con());

        return [
            'employees' => $repository->listEmployees(),
            'lookups' => $repository->listLookups(),
        ];
    }
}
