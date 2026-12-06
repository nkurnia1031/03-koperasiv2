<?php

declare(strict_types=1);

namespace app\HRD\Modules\BusinessTrip\Controllers;

use app\DB;
use app\HRD\Contracts\HrValidationException;
use app\HRD\Http\HrdController;
use app\HRD\Http\HrdResponse;
use app\HRD\Modules\BusinessTrip\Repositories\BusinessTripRepository;
use app\HRD\Modules\BusinessTrip\Services\BusinessTripService;
use app\HRD\Modules\BusinessTrip\Services\SettlementCalculator;
use app\HRD\Modules\BusinessTrip\Services\TripReimbursementPaymentService;
use app\HRD\Modules\BusinessTrip\Services\TripReimbursementProofStorage;
use app\HRD\Modules\Identity\Services\RbacPermissionGate;
use app\HRD\Modules\Workflow\Services\WorkflowServiceFactory;
use app\HRD\Support\JsonResponder;
use app\HRD\Support\TransactionManager;

final class BusinessTripVerificationController extends HrdController
{
    protected function pageDefinition(): array
    {
        return [
            'title' => 'Management Perjalanan Dinas',
            'view' => 'Pages.HRD.BusinessTrip.Verification',
            'route' => 'HRD-BusinessTrip-Management',
            'icon' => 'fa fa-clipboard-check',
        ];
    }

    protected function pagePayload(mixed $request, array $session): array
    {
        $actorId = $this->actorId($session);
        $gate = new RbacPermissionGate(DB::con());
        return array_merge(
            $this->service()->management($actorId, (string) ($this->input($request)['status'] ?? '')),
            [
                'canViewReimbursements' => $gate->allows($actorId, 'hrd.trip.reimbursement.view') || $gate->allows($actorId, 'hrd.trip.reimbursement.pay'),
                'canPayReimbursements' => $gate->allows($actorId, 'hrd.trip.reimbursement.pay'),
            ]
        );
    }

    public function ManagementApi(mixed $request = null, mixed $session = null, mixed $blade = null): array
    {
        $input = $this->input($request);
        return (new JsonResponder())->success(
            $this->service()->management($this->actorId($session), (string) ($input['status'] ?? '')),
            'Data management perjalanan dinas berhasil dimuat.'
        );
    }

    public function DetailPage(mixed $request = null, mixed $session = null, mixed $blade = null): HrdResponse
    {
        return $this->renderDetailPage($request, $session, $blade, false);
    }

    public function SettlementPage(mixed $request = null, mixed $session = null, mixed $blade = null): HrdResponse
    {
        return $this->renderDetailPage($request, $session, $blade, true);
    }

    private function renderDetailPage(mixed $request, mixed $session, mixed $blade, bool $settlementPage): HrdResponse
    {
        $session = is_array($session) ? $session : $_SESSION;
        $tripId = (int) ($this->input($request)['id'] ?? 0);
        $actorId = $this->actorId($session);
        $gate = new RbacPermissionGate(DB::con());
        $detail = [];
        $error = null;
        $status = 200;

        try {
            $detail = $this->service()->detail($actorId, $tripId, true);
        } catch (HrValidationException $exception) {
            $error = $exception->getMessage();
            $status = 404;
        } catch (\Throwable $exception) {
            error_log(sprintf('[HRD business trip management page] %s: %s', $exception::class, $exception->getMessage()));
            $error = 'Detail perjalanan dinas belum dapat dimuat.';
            $status = 500;
        }

        return $this->renderCustomPage($blade, $session, [
            'title' => $settlementPage ? 'Settlement Perjalanan Dinas' : 'Detail Perjalanan Dinas',
            'view' => $settlementPage ? 'Pages.HRD.BusinessTrip.Settlement' : 'Pages.HRD.BusinessTrip.Detail',
            'route' => $settlementPage ? 'HRD-BusinessTrip-Management-Settlement' : 'HRD-BusinessTrip-Management-Detail',
            'icon' => $settlementPage ? 'fa fa-receipt' : 'fa fa-route',
        ], [
            'detail' => $detail,
            'detailError' => $error,
            'isManagement' => true,
            'settlementPage' => $settlementPage,
            'canViewReimbursementPayment' => $gate->allows($actorId, 'hrd.trip.reimbursement.view') || $gate->allows($actorId, 'hrd.trip.reimbursement.pay'),
            'canRecordReimbursementPayment' => $gate->allows($actorId, 'hrd.trip.reimbursement.pay'),
            'csrf' => (new \app\HRD\Support\CsrfGuard())->token(),
        ], $status);
    }

    public function DetailApi(mixed $request = null, mixed $session = null, mixed $blade = null): array
    {
        $id = (int) ($this->input($request)['id'] ?? 0);
        return (new JsonResponder())->success($this->service()->detail($this->actorId($session), $id, true), 'Detail perjalanan dinas berhasil dimuat.');
    }

    public function SaveItinerary(mixed $request = null, mixed $session = null, mixed $blade = null): array
    {
        $input = $this->input($request);
        $routes = $input['itineraries'] ?? $input['routes'] ?? null;
        $routes = is_string($routes) ? $routes : (is_array($routes) ? $routes : []);
        $this->service()->saveItineraries(
            $this->actorId($session),
            (int) ($input['trip_id'] ?? 0),
            $routes,
            (int) ($input['version'] ?? 0),
            (string) ($input['reason'] ?? ''),
            isset($input['defense']) ? (string) $input['defense'] : null
        );
        return (new JsonResponder())->success(null, 'Itinerary berhasil disimpan dan dicatat dalam histori.');
    }

    public function EditTrip(mixed $request = null, mixed $session = null, mixed $blade = null): array
    {
        $input = $this->input($request);
        $this->service()->editTrip(
            $this->actorId($session),
            (int) ($input['trip_id'] ?? 0),
            $input,
            (int) ($input['version'] ?? 0),
            (string) ($input['reason'] ?? ''),
            isset($input['defense']) ? (string) $input['defense'] : null
        );
        return (new JsonResponder())->success(null, 'Data perjalanan berhasil diperbarui dan dicatat dalam histori.');
    }

    public function EditExpenses(mixed $request = null, mixed $session = null, mixed $blade = null): array
    {
        $input = $this->input($request);
        $expenses = $input['expenses'] ?? [];
        if (is_string($expenses)) {
            $expenses = json_decode($expenses, true);
        }
        $this->service()->editSettlementExpenses(
            $this->actorId($session),
            (int) ($input['trip_id'] ?? 0),
            is_array($expenses) ? $expenses : [],
            (string) ($input['reason'] ?? ''),
            isset($input['defense']) ? (string) $input['defense'] : null
        );
        return (new JsonResponder())->success(null, 'Expense settlement berhasil diperbarui dan dicatat dalam histori.');
    }

    public function Comment(mixed $request = null, mixed $session = null, mixed $blade = null): array
    {
        $input = $this->input($request);
        $id = $this->service()->addComment(
            $this->actorId($session),
            (int) ($input['trip_id'] ?? 0),
            (string) ($input['type'] ?? 'review_note'),
            (string) ($input['body'] ?? ''),
            !empty($input['parent_id']) ? (int) $input['parent_id'] : null,
            true
        );
        return (new JsonResponder())->success(['id' => $id], 'Komentar berhasil ditambahkan ke histori.');
    }

    public function SelfComment(mixed $request = null, mixed $session = null, mixed $blade = null): array
    {
        $input = $this->input($request);
        $id = $this->service()->addComment(
            $this->actorId($session),
            (int) ($input['trip_id'] ?? 0),
            (string) ($input['type'] ?? 'reply'),
            (string) ($input['body'] ?? ''),
            !empty($input['parent_id']) ? (int) $input['parent_id'] : null,
            false
        );
        return (new JsonResponder())->success(['id' => $id], 'Balasan berhasil ditambahkan ke histori.');
    }

    public function Verify(mixed $request = null, mixed $session = null, mixed $blade = null): array
    {
        $input = $this->input($request);
        $status = strtolower((string) ($input['status'] ?? ''));
        $reason = trim((string) ($input['reason'] ?? $input['note'] ?? ''));
        $defense = isset($input['defense']) ? (string) $input['defense'] : null;
        if (in_array($status, ['approved', 'rejected', 'returned'], true) && !empty($input['approval_request'])) {
            $this->service()->decideTripApproval($this->actorId($session), (int) ($input['trip_id'] ?? 0), $status, $reason, $defense);
            return (new JsonResponder())->success(null, 'Keputusan approval perjalanan dinas berhasil dicatat.');
        }
        $settlementStatus = $status === 'approved' ? 'verified' : ($status === 'rejected' ? 'returned' : $status);
        $this->service()->verifySettlement($this->actorId($session), (int) ($input['trip_id'] ?? 0), $settlementStatus, $reason, $defense);
        return (new JsonResponder())->success(null, 'Verifikasi settlement berhasil dicatat.');
    }

    public function BulkApproval(mixed $request = null, mixed $session = null, mixed $blade = null): array
    {
        $input = $this->input($request);
        $ids = $input['trip_ids'] ?? [];
        if (is_string($ids)) {
            $ids = json_decode($ids, true);
        }
        $count = $this->service()->bulkDecideTripApproval(
            $this->actorId($session),
            is_array($ids) ? $ids : [],
            (string) ($input['decision'] ?? ''),
            (string) ($input['reason'] ?? ''),
            isset($input['defense']) ? (string) $input['defense'] : null
        );
        return (new JsonResponder())->success(['count' => $count], $count . ' approval berhasil diproses.');
    }

    public function SaveClaimCosts(mixed $request = null, mixed $session = null, mixed $blade = null): array
    {
        $input = $this->input($request);
        $this->service()->saveManualClaimCosts($this->actorId($session), (int) ($input['trip_id'] ?? 0), $input);
        return (new JsonResponder())->success(null, 'Komponen biaya perjalanan berhasil disimpan.');
    }

    public function DefaultExpenseApi(mixed $request = null, mixed $session = null, mixed $blade = null): array
    {
        return (new JsonResponder())->success(['defaults' => $this->service()->management($this->actorId($session))['defaults']], 'Default expense berhasil dimuat.');
    }

    public function SaveDefaultExpense(mixed $request = null, mixed $session = null, mixed $blade = null): array
    {
        $id = $this->service()->saveDefaultExpense($this->actorId($session), $this->input($request));
        return (new JsonResponder())->success(['id' => $id], 'Default expense berhasil disimpan sebagai versi baru.');
    }

    public function ArchiveDefaultExpense(mixed $request = null, mixed $session = null, mixed $blade = null): array
    {
        $input = $this->input($request);
        $this->service()->archiveDefaultExpense($this->actorId($session), (int) ($input['id'] ?? 0), (string) ($input['reason'] ?? ''));
        return (new JsonResponder())->success(null, 'Default expense berhasil diarsipkan.');
    }

    public function ToggleDefaultExpense(mixed $request = null, mixed $session = null, mixed $blade = null): array
    {
        $input = $this->input($request);
        $active = filter_var($input['active'] ?? false, FILTER_VALIDATE_BOOLEAN);
        $this->service()->setSystemDefaultExpenseActive(
            $this->actorId($session),
            (int) ($input['id'] ?? 0),
            $active,
            (string) ($input['reason'] ?? '')
        );
        return (new JsonResponder())->success(
            ['active' => $active],
            $active ? 'Tarif bawaan diaktifkan.' : 'Tarif bawaan dinonaktifkan. Perjalanan yang sudah dibuat tetap memakai snapshot tarifnya.'
        );
    }

    public function DocumentDownload(mixed $request = null, mixed $session = null, mixed $blade = null): \app\HRD\Http\HrdResponse
    {
        $document = $this->service()->documentDownload($this->actorId($session), (int) ($this->input($request)['id'] ?? 0), false);
        return \app\HRD\Http\HrdResponse::inlineFile($document['content'], $document['mime'], $document['name']);
    }

    public function ManagementDocumentDownload(mixed $request = null, mixed $session = null, mixed $blade = null): \app\HRD\Http\HrdResponse
    {
        $document = $this->service()->documentDownload($this->actorId($session), (int) ($this->input($request)['id'] ?? 0), true);
        return \app\HRD\Http\HrdResponse::inlineFile($document['content'], $document['mime'], $document['name']);
    }

    public function ReimbursementsPage(mixed $request = null, mixed $session = null, mixed $blade = null): HrdResponse
    {
        $session = is_array($session) ? $session : $_SESSION;
        $actorId = $this->actorId($session);
        $statusFilter = strtolower(trim((string) ($this->input($request)['payment_status'] ?? '')));
        $service = $this->reimbursementService();
        return $this->renderCustomPage($blade, $session, [
            'title' => 'Pembayaran Reimbursement Dinas',
            'view' => 'Pages.HRD.BusinessTrip.Reimbursements',
            'route' => 'HRD-BusinessTrip-Reimbursements',
            'icon' => 'fa fa-money-check-alt',
        ], [
            'reimbursements' => $service->listForManagement($actorId, $statusFilter !== '' ? $statusFilter : null),
            'statusFilter' => $statusFilter,
            'canRecordPayment' => $service->canRecordPayment($actorId),
            'csrf' => (new \app\HRD\Support\CsrfGuard())->token(),
        ]);
    }

    public function ReimbursementsApi(mixed $request = null, mixed $session = null, mixed $blade = null): array
    {
        $statusFilter = strtolower(trim((string) ($this->input($request)['payment_status'] ?? '')));
        $actorId = $this->actorId($session);
        $service = $this->reimbursementService();
        return (new JsonResponder())->success([
            'rows' => $service->listForManagement($actorId, $statusFilter !== '' ? $statusFilter : null),
            'can_record_payment' => $service->canRecordPayment($actorId),
        ], 'Data pembayaran reimbursement dinas berhasil dimuat.');
    }

    public function RecordReimbursementPayment(mixed $request = null, mixed $session = null, mixed $blade = null): array
    {
        $input = $this->input($request);
        $proof = isset($_FILES['proof']) && is_array($_FILES['proof']) ? $_FILES['proof'] : null;
        $saved = $this->reimbursementService()->recordPayment(
            $this->actorId($session),
            (int) ($input['trip_id'] ?? 0),
            $input,
            $proof
        );
        return (new JsonResponder())->success($saved, 'Pembayaran manual reimbursement dinas berhasil dicatat.');
    }

    public function ReimbursementProofDownload(mixed $request = null, mixed $session = null, mixed $blade = null): HrdResponse
    {
        $tripId = (int) ($this->input($request)['trip_id'] ?? $this->input($request)['id'] ?? 0);
        $proof = $this->reimbursementService()->readProof($this->actorId($session), $tripId);
        return HrdResponse::inlineFile($proof['content'], $proof['mime_type'], $proof['filename']);
    }

    private function service(): BusinessTripService
    {
        $db = DB::con();
        return new BusinessTripService($db, new BusinessTripRepository($db), new TransactionManager($db), WorkflowServiceFactory::make($db), new SettlementCalculator());
    }

    private function reimbursementService(): TripReimbursementPaymentService
    {
        $db = DB::con();
        return new TripReimbursementPaymentService(
            $db,
            new TransactionManager($db),
            new RbacPermissionGate($db),
            new TripReimbursementProofStorage()
        );
    }
}
