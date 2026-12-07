<?php

declare(strict_types=1);

namespace app\HRD\Modules\Payroll\Tax\Controllers;

use app\DB;
use app\HRD\Http\HrdController;
use app\HRD\Modules\Identity\Services\RbacPermissionGate;
use app\HRD\Modules\Payroll\Tax\Repositories\TaxBracketRepository;
use app\HRD\Modules\Payroll\Tax\Services\TaxBracketService;
use app\HRD\Modules\Payroll\Tax\Services\TaxEmployeeStatusService;
use app\HRD\Modules\Payroll\Tax\Services\TaxRuleVersionService;
use app\HRD\Support\JsonResponder;
use app\HRD\Support\TransactionManager;

final class TaxRuleController extends HrdController
{
    protected function pageDefinition(): array
    {
        return [
            'title' => 'Aturan PPh21',
            'view' => 'Pages.HRD.Payroll.TaxRules.Index',
            'route' => 'HRD-Payroll-Tax-Rules',
            'icon' => 'fa fa-file-invoice-dollar',
        ];
    }

    protected function pagePayload(mixed $request, array $session): array
    {
        $gate = new RbacPermissionGate(DB::con());
        $actorId = $this->actorId($session);

        return [
            'versions' => $this->versions()->catalog(),
            'brackets' => $this->brackets()->catalog(true, true),
            'canManageTax' => $gate->allows($actorId, 'hrd.payroll.tax.manage'),
            'canApproveTax' => $gate->allows($actorId, 'hrd.payroll.tax.approve'),
            'canPreparePayroll' => $gate->allows($actorId, 'hrd.payroll.prepare'),
            'canViewComponents' => $gate->allows($actorId, 'hrd.payroll.component.view'),
            'taxEmployees' => $gate->allows($actorId, 'hrd.payroll.tax.manage') ? $this->employeeStatuses()->employees() : [],
        ];
    }

    public function IndexApi(mixed $request = null, mixed $session = null, mixed $blade = null): array
    {
        return (new JsonResponder())->success([
            'versions' => $this->versions()->catalog(),
            'brackets' => $this->brackets()->catalog(true, true),
        ], 'Aturan pajak berhasil dimuat.');
    }

    public function SaveVersion(mixed $request = null, mixed $session = null, mixed $blade = null): array
    {
        $id = $this->versions()->saveDraft($this->input($request), $this->actorId($session));

        return (new JsonResponder())->success(['id' => $id], 'Draft versi aturan pajak berhasil disimpan.');
    }

    public function ApproveVersion(mixed $request = null, mixed $session = null, mixed $blade = null): array
    {
        $this->versions()->approve((int) ($this->value($request, 'id') ?? 0), $this->actorId($session));

        return (new JsonResponder())->success(null, 'Versi aturan pajak disetujui.');
    }

    public function SaveBracket(mixed $request = null, mixed $session = null, mixed $blade = null): array
    {
        $id = $this->brackets()->save($this->input($request), $this->actorId($session));

        return (new JsonResponder())->success(['id' => $id], 'Bracket draft berhasil disimpan.');
    }

    public function EmployeeStatusApi(mixed $request = null, mixed $session = null, mixed $blade = null): array
    {
        return (new JsonResponder())->success($this->employeeStatuses()->employees(), 'Status PTKP karyawan aktif berhasil dimuat.');
    }

    public function SaveEmployeePtkp(mixed $request = null, mixed $session = null, mixed $blade = null): array
    {
        $this->employeeStatuses()->save(
            (int) ($this->value($request, 'employee_id') ?? 0),
            $this->value($request, 'ptkp_status'),
            $this->actorId($session)
        );

        return (new JsonResponder())->success(null, 'Status PTKP karyawan berhasil disimpan. Perhitungan ulang payroll akan memakai status baru.');
    }

    public function ArchiveBracket(mixed $request = null, mixed $session = null, mixed $blade = null): array
    {
        $this->brackets()->archive((int) ($this->value($request, 'id') ?? 0), $this->actorId($session));

        return (new JsonResponder())->success(null, 'Bracket draft diarsipkan.');
    }

    private function versions(): TaxRuleVersionService
    {
        $connection = DB::con();

        return new TaxRuleVersionService($connection, new TransactionManager($connection));
    }

    private function brackets(): TaxBracketService
    {
        $connection = DB::con();
        $versions = new TaxRuleVersionService($connection, new TransactionManager($connection));

        return new TaxBracketService(
            $connection,
            new TaxBracketRepository($connection),
            $versions,
            new TransactionManager($connection)
        );
    }

    private function employeeStatuses(): TaxEmployeeStatusService
    {
        $connection = DB::con();

        return new TaxEmployeeStatusService($connection, new TransactionManager($connection));
    }
}
