<?php

declare(strict_types=1);

namespace app\HRD\Modules\Payroll\Components\Controllers;

use app\DB;
use app\HRD\Contracts\HrConflictException;
use app\HRD\Http\HrdController;
use app\HRD\Modules\Payroll\Components\SalaryComponentFormulaCatalog;
use app\HRD\Modules\Payroll\Components\Repositories\SalaryComponentRepository;
use app\HRD\Modules\Payroll\Components\Repositories\SalaryComponentChangeRepository;
use app\HRD\Modules\Payroll\Components\Services\SalaryComponentService;
use app\HRD\Modules\Payroll\Components\Services\SalaryComponentChangeWorkflow;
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
        $service = $this->service();
        $catalog = $service->catalog(false);
        $catalog = array_merge($catalog, $this->archiveHistoryPayload($service, $request));
        $catalog['formula_definitions'] = SalaryComponentFormulaCatalog::all();
        $catalog['quantity_source_labels'] = SalaryComponentFormulaCatalog::quantitySourceLabels();
        $catalog['tax_brackets'] = $this->taxService()->catalog(false);
        $gate = new RbacPermissionGate($db);
        $actorId = $this->actorId($session);
        $catalog['canManageTax'] = $gate->allows($actorId, 'hrd.employee.manage');
        $catalog['canManageComponents'] = $gate->allows($actorId, 'hrd.payroll.component.manage');
        $catalog['canAccessApproval'] = $gate->allows($actorId, 'hrd.approval.inbox');
        $catalog['canManageAssignments'] = $gate->allows($actorId, 'hrd.employee.manage')
            || $gate->allows($actorId, 'hrd.payroll.component.assign');
        $catalog['pending_component_changes'] = $this->pendingChangesForActor(
            $catalog['pending_component_changes'],
            $actorId,
            $catalog['canManageComponents']
        );
        $catalog['pending_catalog_changes'] = $this->pendingChangesForActor(
            $catalog['pending_catalog_changes'],
            $actorId,
            $catalog['canManageComponents']
        );
        $catalog['client_catalog'] = [
            'components' => $catalog['components'],
            'levels' => $catalog['levels'],
            'pending_component_changes' => $catalog['pending_component_changes'],
            'pending_catalog_changes' => $catalog['pending_catalog_changes'],
            'can_access_approval' => $catalog['canAccessApproval'],
            'can_manage_components' => $catalog['canManageComponents'],
            'tax_brackets' => $catalog['tax_brackets'],
            'formula_definitions' => $catalog['formula_definitions'],
            'quantity_source_labels' => $catalog['quantity_source_labels'],
        ];

        return $catalog;
    }

    public function IndexApi(mixed $request = null, mixed $session = null, mixed $blade = null): array
    {
        $service = $this->service();
        $catalog = $service->catalog(false);
        $catalog = array_merge($catalog, $this->archiveHistoryPayload($service, $request));
        $catalog['formula_definitions'] = SalaryComponentFormulaCatalog::all();
        $catalog['quantity_source_labels'] = SalaryComponentFormulaCatalog::quantitySourceLabels();
        $actorId = $this->actorId($session);
        $gate = new RbacPermissionGate(DB::con());
        $catalog['pending_component_changes'] = $this->pendingChangesForActor(
            $catalog['pending_component_changes'],
            $actorId,
            $gate->allows($actorId, 'hrd.payroll.component.manage')
        );
        $catalog['pending_catalog_changes'] = $this->pendingChangesForActor(
            $catalog['pending_catalog_changes'],
            $actorId,
            $gate->allows($actorId, 'hrd.payroll.component.manage')
        );
        $catalog['can_access_approval'] = $gate->allows($actorId, 'hrd.approval.inbox');
        $catalog['can_manage_components'] = $gate->allows($actorId, 'hrd.payroll.component.manage');

        return (new JsonResponder())->success($catalog, 'Master komponen gaji berhasil dimuat.');
    }

    /** @return array{archive_history:list<array<string,string>>,archive_history_total:int,archive_history_offset:int,archive_history_page_size:int} */
    private function archiveHistoryPayload(SalaryComponentService $service, mixed $request): array
    {
        $pageSize = 25;
        $requestedOffset = max(0, (int) ($this->value($request, 'history_offset') ?? 0));
        $total = $service->archiveHistoryCount();
        $offset = min($requestedOffset, $total);

        return [
            'archive_history' => $service->archiveHistory($pageSize, $offset),
            'archive_history_total' => $total,
            'archive_history_offset' => $offset,
            'archive_history_page_size' => $pageSize,
        ];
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
        $actorId = $this->actorId($session);
        $proposalId = $this->service()->saveComponent($this->input($request), $actorId);
        $submission = $this->submitChange($proposalId, $actorId);

        return (new JsonResponder())->success(['proposal_id' => $proposalId] + $submission, $this->submissionMessage($submission['status']));
    }

    public function SaveLevel(mixed $request = null, mixed $session = null, mixed $blade = null): array
    {
        $actorId = $this->actorId($session);
        $proposalId = $this->service()->saveLevel($this->input($request), $actorId);
        $submission = $this->submitChange($proposalId, $actorId);

        return (new JsonResponder())->success(['proposal_id' => $proposalId] + $submission, $this->submissionMessage($submission['status']));
    }

    public function ArchiveComponent(mixed $request = null, mixed $session = null, mixed $blade = null): array
    {
        $actorId = $this->actorId($session);
        $proposalId = $this->service()->archiveComponent(
            (int) ($this->value($request, 'id') ?? 0),
            (string) ($this->value($request, 'effective_from') ?? ''),
            $actorId
        );
        $submission = $this->submitChange($proposalId, $actorId);

        return (new JsonResponder())->success(['proposal_id' => $proposalId] + $submission, $this->submissionMessage($submission['status']));
    }

    public function RestoreComponent(mixed $request = null, mixed $session = null, mixed $blade = null): array
    {
        $actorId = $this->actorId($session);
        $proposalId = $this->service()->restoreComponent(
            (int) ($this->value($request, 'id') ?? 0),
            (string) ($this->value($request, 'effective_from') ?? ''),
            $actorId
        );
        $submission = $this->submitChange($proposalId, $actorId);

        return (new JsonResponder())->success(['proposal_id' => $proposalId] + $submission, $this->submissionMessage($submission['status']));
    }

    public function ToggleSystemComponent(mixed $request = null, mixed $session = null, mixed $blade = null): array
    {
        $input = $this->input($request);
        $active = filter_var($input['active'] ?? false, FILTER_VALIDATE_BOOLEAN);
        if (!$active) {
            throw new HrConflictException('Komponen wajib sistem selalu aktif dan tidak dapat dinonaktifkan.');
        }

        $actorId = $this->actorId($session);
        $proposalId = $this->service()->proposeSystemDefaultActivation(
            (int) ($input['id'] ?? 0),
            date('Y-m-d'),
            $actorId
        );
        $submission = $this->submitChange($proposalId, $actorId);

        return (new JsonResponder())->success(
            ['proposal_id' => $proposalId] + $submission,
            $this->submissionMessage($submission['status'])
        );
    }

    public function SubmitDraftComponentChange(mixed $request = null, mixed $session = null, mixed $blade = null): array
    {
        $proposalId = (int) ($this->value($request, 'proposal_id') ?? 0);
        if ($proposalId <= 0) {
            throw new HrConflictException('Draf perubahan komponen tidak ditemukan.');
        }
        $changes = new SalaryComponentChangeRepository(DB::con());
        $proposal = $changes->proposal($proposalId);
        if ($proposal === null || !str_starts_with((string) ($proposal->proposal_type ?? ''), 'catalog_')) {
            throw new HrConflictException('Proposal bukan perubahan katalog komponen.');
        }

        $actorId = $this->actorId($session);
        $submission = $this->submitChange($proposalId, $actorId);

        return (new JsonResponder())->success(
            ['proposal_id' => $proposalId] + $submission,
            $this->submissionMessage($submission['status'])
        );
    }

    public function ArchiveLevel(mixed $request = null, mixed $session = null, mixed $blade = null): array
    {
        $actorId = $this->actorId($session);
        $proposalId = $this->service()->archiveLevel(
            (int) ($this->value($request, 'id') ?? 0),
            (string) ($this->value($request, 'effective_from') ?? ''),
            $actorId
        );
        $submission = $this->submitChange($proposalId, $actorId);

        return (new JsonResponder())->success(['proposal_id' => $proposalId] + $submission, $this->submissionMessage($submission['status']));
    }

    public function RestoreLevel(mixed $request = null, mixed $session = null, mixed $blade = null): array
    {
        $actorId = $this->actorId($session);
        $proposalId = $this->service()->restoreLevel(
            (int) ($this->value($request, 'id') ?? 0),
            (string) ($this->value($request, 'effective_from') ?? ''),
            $actorId
        );
        $submission = $this->submitChange($proposalId, $actorId);

        return (new JsonResponder())->success(['proposal_id' => $proposalId] + $submission, $this->submissionMessage($submission['status']));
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

    /** @return array{workflow_request_id:int,status:string,proposal_type:string,component_id:?int,component_code:string} */
    private function submitChange(int $proposalId, int $actorId): array
    {
        $connection = DB::con();
        $changes = new SalaryComponentChangeRepository($connection);

        $requestId = (new SalaryComponentChangeWorkflow(
            $connection,
            $changes
        ))->submit($proposalId, $actorId);
        $proposal = $changes->proposal($proposalId);

        return [
            'workflow_request_id' => $requestId,
            'status' => (string) ($proposal->status ?? 'submitted'),
            'proposal_type' => (string) ($proposal->proposal_type ?? ''),
            'component_id' => isset($proposal->component_id) ? (int) $proposal->component_id : null,
            'component_code' => (string) ($proposal->component_code ?? ''),
        ];
    }

    private function submissionMessage(string $status): string
    {
        return match ($status) {
            'submitted' => 'Perubahan menunggu pemeriksaan Bendahara dan persetujuan Pimpinan.',
            'approved' => 'Perubahan ini sudah disetujui sebelumnya.',
            'rejected' => 'Perubahan ini sudah ditolak sebelumnya.',
            'returned' => 'Perubahan ini sudah dikembalikan sebelumnya.',
            default => 'Status proposal perubahan tercatat.',
        };
    }

    /** @param array<string,array{proposal_id:int,proposal_type:string,status:string,requested_by:int}> $pending */
    private function pendingChangesForActor(array $pending, int $actorId, bool $canManageComponents): array
    {
        foreach ($pending as &$change) {
            $requestedBy = (int) ($change['requested_by'] ?? 0);
            unset($change['requested_by']);
            $change['can_retry'] = $canManageComponents && $actorId > 0 && $requestedBy === $actorId;
        }
        unset($change);

        return $pending;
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
