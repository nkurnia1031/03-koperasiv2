<?php

declare(strict_types=1);

namespace app\HRD\Modules\Payroll\Components\Controllers;

use app\DB;
use app\HRD\Http\HrdController;
use app\HRD\Modules\Payroll\Components\Repositories\SalaryComponentRepository;
use app\HRD\Modules\Payroll\Components\Services\SalaryComponentService;
use app\HRD\Modules\Payroll\Tax\Repositories\TaxBracketRepository;
use app\HRD\Modules\Payroll\Tax\Services\TaxBracketService;
use app\HRD\Modules\Identity\Services\RbacPermissionGate;
use app\HRD\Support\JsonResponder;
use app\HRD\Support\TransactionManager;

final class SalaryComponentController extends HrdController
{
    protected function pageDefinition(): array
    {
        return [
            'title' => 'Komponen gaji',
            'view' => 'Pages.HRD.Payroll.Components.Index',
            'route' => 'HRD-Karyawan-Komponen-Gaji',
            'icon' => 'fa fa-sliders-h',
        ];
    }

    protected function pagePayload(mixed $request, array $session): array
    {
        $db = DB::con();
        $catalog = $this->service()->catalog(false);
        $catalog['tax_brackets'] = $this->taxService()->catalog(false);
        $gate = new RbacPermissionGate($db);
        $catalog['canManageTax'] = $gate->allows($this->actorId($session), 'hrd.employee.manage');
        $catalog['canManageComponents'] = $gate->allows($this->actorId($session), 'hrd.payroll.component.manage');
        $catalog['canManageAssignments'] = $gate->allows($this->actorId($session), 'hrd.employee.manage')
            || $gate->allows($this->actorId($session), 'hrd.payroll.component.assign');

        return $catalog;
    }

    public function IndexApi(mixed $request = null, mixed $session = null, mixed $blade = null): array
    {
        return (new JsonResponder())->success($this->service()->catalog(false), 'Master komponen gaji berhasil dimuat.');
    }

    public function OptionsApi(mixed $request = null, mixed $session = null, mixed $blade = null): array
    {
        return (new JsonResponder())->success($this->service()->options(), 'Pilihan komponen gaji berhasil dimuat.');
    }

    public function TaxBracketApi(mixed $request = null, mixed $session = null, mixed $blade = null): array
    {
        return (new JsonResponder())->success($this->taxService()->catalog(false), 'Acuan pajak berhasil dimuat.');
    }

    public function SaveTaxBracket(mixed $request = null, mixed $session = null, mixed $blade = null): array
    {
        $id = $this->taxService()->save($this->input($request), $this->actorId($session));

        return (new JsonResponder())->success(['id' => $id], 'Acuan pajak berhasil disimpan.');
    }

    public function ArchiveTaxBracket(mixed $request = null, mixed $session = null, mixed $blade = null): array
    {
        $this->taxService()->archive((int) ($this->value($request, 'id') ?? 0), $this->actorId($session));

        return (new JsonResponder())->success(null, 'Acuan pajak diarsipkan.');
    }

    public function SaveComponent(mixed $request = null, mixed $session = null, mixed $blade = null): array
    {
        $id = $this->service()->saveComponent($this->input($request), $this->actorId($session));

        return (new JsonResponder())->success(['id' => $id], 'Komponen gaji berhasil disimpan.');
    }

    public function SaveLevel(mixed $request = null, mixed $session = null, mixed $blade = null): array
    {
        $id = $this->service()->saveLevel($this->input($request), $this->actorId($session));

        return (new JsonResponder())->success(['id' => $id], 'Level gaji berhasil disimpan.');
    }

    public function ArchiveComponent(mixed $request = null, mixed $session = null, mixed $blade = null): array
    {
        $this->service()->archiveComponent((int) ($this->value($request, 'id') ?? 0), $this->actorId($session));

        return (new JsonResponder())->success(null, 'Komponen gaji diarsipkan. Histori payroll tetap aman.');
    }

    public function RestoreComponent(mixed $request = null, mixed $session = null, mixed $blade = null): array
    {
        $this->service()->restoreComponent((int) ($this->value($request, 'id') ?? 0), $this->actorId($session));

        return (new JsonResponder())->success(null, 'Komponen gaji dipulihkan sebagai aktif.');
    }

    public function ArchiveLevel(mixed $request = null, mixed $session = null, mixed $blade = null): array
    {
        $this->service()->archiveLevel((int) ($this->value($request, 'id') ?? 0), $this->actorId($session));

        return (new JsonResponder())->success(null, 'Level gaji diarsipkan.');
    }

    public function RestoreLevel(mixed $request = null, mixed $session = null, mixed $blade = null): array
    {
        $this->service()->restoreLevel((int) ($this->value($request, 'id') ?? 0), $this->actorId($session));

        return (new JsonResponder())->success(null, 'Level gaji dipulihkan sebagai aktif.');
    }

    private function service(): SalaryComponentService
    {
        $connection = DB::con();

        return new SalaryComponentService(
            $connection,
            new SalaryComponentRepository($connection),
            new TransactionManager($connection)
        );
    }

    private function taxService(): TaxBracketService
    {
        $connection = DB::con();

        return new TaxBracketService(
            $connection,
            new TaxBracketRepository($connection),
            new TransactionManager($connection)
        );
    }
}
