<?php

declare(strict_types=1);

namespace app\HRD\Modules\BusinessTrip\Services;

use app\HRD\Contracts\HrAuthorizationException;
use app\HRD\Contracts\HrConflictException;
use app\HRD\Contracts\HrValidationException;
use app\HRD\Modules\BusinessTrip\Repositories\BusinessTripRepository;
use app\HRD\Modules\Identity\Services\RbacPermissionGate;
use app\HRD\Modules\Workflow\Services\WorkflowService;
use app\HRD\Support\TransactionManager;

final class BusinessTripService
{
    public function __construct(
        private readonly object $connection,
        private readonly BusinessTripRepository $repository,
        private readonly TransactionManager $transactions,
        private readonly WorkflowService $workflow,
        private readonly ?SettlementCalculator $calculator = null
    ) {
    }

    public function status(int $actorId): array
    {
        $employee = $this->repository->employee($actorId);
        $defaults = $this->repository->defaults();
        $employeeTier = TripEstimateCalculator::resolveEmployeeTier($this->actorRoleCodes($actorId));

        return [
            'employee' => $employee,
            // Compatibility for older view payloads; new views use lower-case employee.
            'Employee' => $employee,
            'trips' => $employee ? $this->repository->trips((int) $employee->id) : [],
            'defaults' => $defaults,
            'employee_tier' => $employeeTier,
            'estimate_defaults' => TripEstimateCalculator::applicableDefaults($defaults, $employeeTier),
        ];
    }

    /** @return list<string> */
    private function actorRoleCodes(int $actorId): array
    {
        if ($actorId < 1) {
            return [];
        }
        try {
            $rows = $this->connection->run(
                'SELECT DISTINCT r.code
                 FROM hr_account_roles ar
                 JOIN hr_roles r ON r.id=ar.role_id
                 WHERE ar.idAnggota=? AND r.is_active=1 AND r.deleted_at IS NULL
                   AND ar.effective_from<=CURRENT_DATE()
                   AND (ar.effective_until IS NULL OR ar.effective_until>=CURRENT_DATE())',
                $actorId
            ) ?: [];
            return array_values(array_filter(array_map(
                static fn (mixed $row): string => (string) (is_object($row) ? ($row->code ?? '') : ($row['code'] ?? '')),
                $rows
            )));
        } catch (\Throwable) {
            return [];
        }
    }

    public function management(int $actorId, ?string $status = null): array
    {
        $this->assertManagement($actorId);

        return [
            'trips' => $this->repository->managementTrips($status),
            'defaults' => $this->repository->defaults(),
        ];
    }

    public function detail(int $actorId, int $tripId, bool $management = false): array
    {
        $trip = $management
            ? $this->editableManagementTrip($actorId, $tripId)
            : $this->ownedTrip($actorId, $tripId);
        if ($trip === null) {
            throw new HrValidationException('Perjalanan dinas tidak ditemukan.');
        }

        $settlement = $this->repository->settlement($tripId);
        $approval = null;
        $decisions = [];
        if (!empty($trip->approval_request_id)) {
            $approval = $this->first($this->connection->run(
                'SELECT r.*, s.approver_role_code, s.action_label
                 FROM hr_approval_requests r
                 LEFT JOIN hr_workflow_steps s ON s.definition_id=r.definition_id AND s.sequence_no=r.current_sequence
                 WHERE r.id=? LIMIT 1',
                (int) $trip->approval_request_id
            ));
            $decisions = $this->connection->run(
                'SELECT d.*, a.nama actor_name, s.sequence_no, s.approver_role_code, s.action_label
                 FROM hr_approval_decisions d
                 LEFT JOIN anggota a ON a.idAnggota=d.actor_id
                 JOIN hr_workflow_steps s ON s.id=d.step_id
                 WHERE d.request_id=? ORDER BY d.decided_at, d.id',
                (int) $trip->approval_request_id
            ) ?: [];
        }

        return [
            'trip' => $trip,
            'employee' => $this->repository->employeeById((int) $trip->employee_id),
            'routes' => $this->repository->routes($tripId),
            'settlement' => $settlement,
            'reimbursementPayment' => $this->repository->reimbursementPayment($tripId),
            'expenses' => $settlement ? $this->repository->expenses((int) $settlement->id) : [],
            'documents' => $this->repository->documents($tripId),
            'costPlans' => $this->repository->costPlans($tripId),
            'comments' => $this->repository->comments($tripId),
            'changes' => $this->repository->changes($tripId),
            'settlementHistory' => $this->repository->settlementHistory($tripId),
            'approval' => $approval,
            'approvalDecisions' => $decisions,
            'defaults' => $this->repository->defaults(),
        ];
    }

    public function submit(int $actorId, array $input): int
    {
        $employee = $this->repository->employee($actorId);
        if (!$employee) {
            throw new HrValidationException('Profil karyawan aktif belum tersedia.');
        }

        $start = $this->date((string) ($input['start_date'] ?? ''));
        $end = $this->date((string) ($input['end_date'] ?? ''));
        if (!$start || !$end || $end < $start) {
            throw new HrValidationException('Periode perjalanan tidak valid.');
        }

        $tripName = trim((string) ($input['trip_name'] ?? ''));
        $purpose = trim((string) ($input['purpose'] ?? ''));
        $destination = trim((string) ($input['destination'] ?? ''));
        if ($tripName === '' || $purpose === '' || $destination === '') {
            throw new HrValidationException('Nama dinas, tujuan dinas, dan lokasi tujuan wajib diisi.');
        }

        $advance = $this->money($input['advance_amount'] ?? 0, 'Uang muka');
        $transportLand = trim((string) ($input['transport_land'] ?? ''));
        $transportSea = trim((string) ($input['transport_sea'] ?? ($input['transport_set'] ?? '')));
        $transportAir = trim((string) ($input['transport_air'] ?? ''));
        $transportMode = implode(', ', array_filter([$transportLand, $transportSea, $transportAir]));
        $routes = $this->normalizeRoutes($input['itineraries'] ?? $input['routes'] ?? null, $start, $end, $input, $destination);
        $files = $this->assignmentDocuments();
        $now = date('Y-m-d H:i:s');

        $id = (int) $this->transactions->run(function () use ($actorId, $employee, $start, $end, $tripName, $purpose, $input, $advance, $transportMode, $transportLand, $transportSea, $transportAir, $routes, $now): int {
            $this->connection->insert('hr_business_trips', [
                'trip_number' => 'TRIP-' . date('YmdHis') . '-' . random_int(100, 999),
                'trip_name' => $tripName,
                'employee_id' => (int) $employee->id,
                'purpose' => $purpose,
                'trip_type' => (string) ($input['trip_type'] ?? 'domestic'),
                'route_type' => (string) ($input['route_type'] ?? (count($routes) > 1 ? 'multi' : 'single')),
                'start_date' => $start,
                'end_date' => $end,
                'origin' => trim((string) ($input['origin'] ?? ($routes[0]['origin'] ?? 'KJPPT'))) ?: 'KJPPT',
                'destination' => trim((string) ($input['destination'] ?? ($routes[count($routes) - 1]['destination'] ?? ''))),
                'transport_mode' => $transportMode ?: null,
                'transport_land' => $transportLand ?: null,
                'transport_sea' => $transportSea ?: null,
                'transport_air' => $transportAir ?: null,
                'hotel_plan' => trim((string) ($input['hotel_plan'] ?? '')) ?: null,
                'version' => 1,
                'submitted_payload' => $this->json($this->safeTripPayload($input, $routes)),
                'advance_amount' => $advance,
                'claim_status' => 'not_ready',
                'status' => 'submitted',
                'created_at' => $now,
                'updated_at' => $now,
            ]);
            $tripId = (int) $this->connection->lastInsertId();
            $this->replaceRoutes($tripId, $routes, $actorId);

            return $tripId;
        });

        try {
            $this->storeDocuments($id, $files, $actorId, 'assignment');
            $approval = $this->workflow->submit('business_trip', $id, $actorId);
            $this->connection->update('hr_business_trips', [
                'approval_request_id' => $approval,
                'status' => 'in_approval',
            ], ['id' => $id]);
        } catch (\Throwable $exception) {
            $this->connection->update('hr_business_trips', ['status' => 'cancelled'], ['id' => $id]);
            throw $exception;
        }

        return $id;
    }

    public function saveItineraries(int $actorId, int $tripId, array|string|null $rawRoutes, int $expectedVersion, string $reason, ?string $defense = null): void
    {
        $this->requireReason($reason);
        $trip = $this->editableTrip($actorId, $tripId);
        if ($trip === null) {
            throw new HrValidationException('Perjalanan dinas tidak ditemukan.');
        }
        if (!in_array((string) $trip->status, ['draft', 'submitted', 'in_approval', 'returned'], true)) {
            throw new HrConflictException('Itinerary sudah dikunci karena perjalanan telah diproses.');
        }
        $expectedVersion = $expectedVersion > 0 ? $expectedVersion : (int) ($trip->version ?? 1);
        $routes = $this->normalizeRoutes($rawRoutes, (string) $trip->start_date, (string) $trip->end_date, [], (string) $trip->destination);
        $before = $this->repository->routes($tripId);

        $this->transactions->run(function () use ($actorId, $tripId, $trip, $expectedVersion, $routes, $before, $reason, $defense): void {
            $current = $this->repository->tripForManagement($tripId, true);
            if ($current === null || (int) ($current->version ?? 1) !== $expectedVersion) {
                throw new HrConflictException('Data itinerary sudah berubah. Muat ulang sebelum menyimpan.');
            }
            $this->replaceRoutes($tripId, $routes, $actorId);
            $nextVersion = $expectedVersion + 1;
            $changed = $this->connection->update('hr_business_trips', [
                'version' => $nextVersion,
                'last_edited_by' => $actorId,
                'updated_at' => date('Y-m-d H:i:s'),
            ], ['id' => $tripId, 'version' => $expectedVersion]);
            if ($changed < 1) {
                throw new HrConflictException('Data itinerary sudah berubah. Muat ulang sebelum menyimpan.');
            }
            $this->recordChange($tripId, null, 'route', $tripId, $actorId, 'itinerary.updated', (string) ($current->status ?? ''), $expectedVersion, $nextVersion, $reason, $defense, $before, $routes);
            $this->recordComment($tripId, null, null, $actorId, 'itinerary.updated', 'reason', $reason, $defense);
        });
    }

    public function editTrip(int $actorId, int $tripId, array $input, int $expectedVersion, string $reason, ?string $defense = null): void
    {
        $this->requireReason($reason);
        $trip = $this->editableTrip($actorId, $tripId);
        if ($trip === null) {
            throw new HrValidationException('Perjalanan dinas tidak ditemukan.');
        }
        if (!in_array((string) $trip->status, ['draft', 'submitted', 'in_approval', 'returned'], true)) {
            throw new HrConflictException('Perjalanan yang sudah final hanya dapat diubah melalui amendment.');
        }

        $changes = [];
        foreach (['trip_name', 'purpose', 'origin', 'destination', 'transport_land', 'transport_sea', 'transport_air', 'hotel_plan'] as $field) {
            if (array_key_exists($field, $input)) {
                $value = trim((string) $input[$field]);
                if (in_array($field, ['trip_name', 'purpose', 'destination'], true) && $value === '') {
                    throw new HrValidationException('Field ' . $field . ' wajib diisi.');
                }
                $changes[$field] = $value === '' ? null : $value;
            }
        }
        if (array_key_exists('start_date', $input) || array_key_exists('end_date', $input)) {
            $start = $this->date((string) ($input['start_date'] ?? $trip->start_date));
            $end = $this->date((string) ($input['end_date'] ?? $trip->end_date));
            if (!$start || !$end || $end < $start) {
                throw new HrValidationException('Periode perjalanan tidak valid.');
            }
            $changes['start_date'] = $start;
            $changes['end_date'] = $end;
        }
        if ($changes === []) {
            throw new HrValidationException('Tidak ada perubahan yang disimpan.');
        }
        if (array_key_exists('transport_land', $changes) || array_key_exists('transport_sea', $changes) || array_key_exists('transport_air', $changes)) {
            $changes['transport_mode'] = implode(', ', array_filter([
                (string) ($changes['transport_land'] ?? $trip->transport_land ?? ''),
                (string) ($changes['transport_sea'] ?? $trip->transport_sea ?? ''),
                (string) ($changes['transport_air'] ?? $trip->transport_air ?? ''),
            ])) ?: null;
        }

        $expectedVersion = $expectedVersion > 0 ? $expectedVersion : (int) ($trip->version ?? 1);
        $before = $this->safeObject($trip, array_keys($changes));
        $this->transactions->run(function () use ($actorId, $tripId, $trip, $changes, $expectedVersion, $before, $reason, $defense): void {
            $current = $this->repository->tripForManagement($tripId, true);
            if ($current === null || (int) ($current->version ?? 1) !== $expectedVersion) {
                throw new HrConflictException('Data perjalanan sudah berubah. Muat ulang sebelum menyimpan.');
            }
            $nextVersion = $expectedVersion + 1;
            $changes['version'] = $nextVersion;
            $changes['last_edited_by'] = $actorId;
            $changes['updated_at'] = date('Y-m-d H:i:s');
            if ($this->connection->update('hr_business_trips', $changes, ['id' => $tripId, 'version' => $expectedVersion]) < 1) {
                throw new HrConflictException('Data perjalanan sudah berubah. Muat ulang sebelum menyimpan.');
            }
            $after = $this->safeObject((object) array_merge((array) $current, $changes), array_keys($changes));
            $this->recordChange($tripId, null, 'trip', $tripId, $actorId, 'trip.updated', (string) ($current->status ?? ''), $expectedVersion, $nextVersion, $reason, $defense, $before, $after);
            $this->recordComment($tripId, null, null, $actorId, 'trip.updated', 'reason', $reason, $defense);
        });
    }

    public function addComment(int $actorId, int $tripId, string $type, string $body, ?int $parentId = null, bool $management = false): int
    {
        if ($management) {
            $this->assertManagement($actorId);
            $trip = $this->repository->tripForManagement($tripId);
        } else {
            $trip = $this->ownedTrip($actorId, $tripId);
        }
        if ($trip === null) {
            throw new HrValidationException('Perjalanan dinas tidak ditemukan.');
        }
        $type = strtolower(trim($type));
        if (!in_array($type, ['reason', 'defense', 'review_note', 'return_reason', 'reject_reason', 'reply'], true)) {
            throw new HrValidationException('Jenis komentar tidak valid.');
        }
        $body = trim($body);
        if ($body === '' || mb_strlen($body) > 4000) {
            throw new HrValidationException('Komentar wajib diisi dan maksimal 4.000 karakter.');
        }
        return $this->recordComment($tripId, null, null, $actorId, (string) ($trip->status ?? ''), $type, $body, null, $parentId);
    }

    public function decideTripApproval(int $actorId, int $tripId, string $decision, string $reason, ?string $defense = null): void
    {
        $this->assertApproval($actorId);
        $this->requireReason($reason);
        $trip = $this->repository->tripForManagement($tripId);
        if ($trip === null || empty($trip->approval_request_id)) {
            throw new HrValidationException('Approval perjalanan dinas tidak ditemukan.');
        }
        $decision = strtolower(trim($decision));
        if (!in_array($decision, ['approved', 'rejected', 'returned'], true)) {
            throw new HrValidationException('Keputusan approval perjalanan dinas tidak valid.');
        }
        $before = ['status' => (string) $trip->status, 'approval_request_id' => (int) $trip->approval_request_id];
        $this->workflow->decide((int) $trip->approval_request_id, $actorId, $decision, $reason);
        $afterTrip = $this->repository->tripForManagement($tripId);
        $after = ['status' => (string) ($afterTrip->status ?? $decision), 'approval_request_id' => (int) $trip->approval_request_id];
        $this->recordChange($tripId, null, 'approval', (int) $trip->approval_request_id, $actorId, 'approval.' . $decision, 'approval', null, null, $reason, $defense, $before, $after);
        $this->recordComment($tripId, null, null, $actorId, 'approval.' . $decision, $decision === 'returned' ? 'return_reason' : 'review_note', $reason, $defense);
    }

    /** @param list<int|string> $tripIds */
    public function bulkDecideTripApproval(int $actorId, array $tripIds, string $decision, string $reason, ?string $defense = null): int
    {
        $this->assertApproval($actorId);
        $ids = array_values(array_unique(array_filter(array_map('intval', $tripIds), static fn (int $id): bool => $id > 0)));
        if ($ids === []) {
            throw new HrValidationException('Pilih minimal satu perjalanan dinas.');
        }
        $count = 0;
        foreach ($ids as $tripId) {
            $this->decideTripApproval($actorId, $tripId, $decision, $reason, $defense);
            $count++;
        }
        return $count;
    }

    public function saveDefaultExpense(int $actorId, array $input): int
    {
        $this->assertManagement($actorId);
        $this->assertExpenseManagement($actorId);
        $code = strtolower(trim((string) ($input['code'] ?? '')));
        $label = trim((string) ($input['label'] ?? ''));
        $category = strtolower(trim((string) ($input['category'] ?? 'other')));
        $unit = strtolower(trim((string) ($input['unit'] ?? 'claim')));
        $role = $this->nullableText($input['role_code'] ?? null);
        $transportMode = $this->nullableText($input['transport_mode'] ?? null);
        $transportClass = $this->nullableText($input['transport_class'] ?? null);
        $bookingMode = strtolower(trim((string) ($input['booking_mode'] ?? 'self_reimburse')));
        $from = $this->date((string) ($input['effective_from'] ?? date('Y-m-d')));
        $until = $this->nullableDate($input['effective_until'] ?? null);
        if (!preg_match('/^[a-z0-9][a-z0-9_\-]{1,79}$/', $code) || $label === '') {
            throw new HrValidationException('Kode dan label default expense wajib valid.');
        }
        if (!in_array($category, ['transport', 'allowance', 'hotel', 'airfare', 'rail', 'laundry', 'other'], true)) {
            throw new HrValidationException('Kategori default expense tidak valid.');
        }
        if (!in_array($unit, ['trip', 'claim', 'route', 'direction', 'day', 'night', 'ticket', 'receipt'], true)) {
            throw new HrValidationException('Satuan default expense tidak valid.');
        }
        if (!in_array($bookingMode, ['office', 'on_the_spot', 'self_reimburse'], true)) {
            throw new HrValidationException('Mode pemesanan tidak valid.');
        }
        if (!$from || ($until && $until < $from)) {
            throw new HrValidationException('Periode efektif default expense tidak valid.');
        }
        $amount = $this->nullableMoney($input['amount_idr'] ?? null, 'Nominal default expense');
        $maxAmount = $this->nullableMoney($input['max_amount_idr'] ?? null, 'Batas nominal default expense');
        $receiptRate = $unit === 'receipt' && filter_var($input['receipt_required'] ?? false, FILTER_VALIDATE_BOOLEAN);
        if ($amount === null && $maxAmount === null && !in_array($category, ['airfare', 'rail'], true) && !$receiptRate) {
            throw new HrValidationException('Nominal atau batas nominal wajib diisi.');
        }
        $id = (int) ($input['id'] ?? 0);
        $existing = $id > 0 ? $this->repository->defaultById($id) : null;
        if ($id > 0 && $existing === null) {
            throw new HrValidationException('Default expense tidak ditemukan.');
        }
        if ($existing !== null && !empty($existing->seed_key)) {
            throw new HrConflictException('Tarif bawaan sistem tidak dapat diedit. Nonaktifkan saja atau tambahkan tarif kustom.');
        }
        $reason = trim((string) ($input['reason'] ?? ''));
        $this->requireReason($reason);

        $this->assertNoActiveOverlap($code, $role, $transportMode, $transportClass, $from, $until, $id);
        return (int) $this->transactions->run(function () use ($actorId, $existing, $code, $label, $category, $amount, $unit, $role, $transportMode, $transportClass, $bookingMode, $input, $maxAmount, $from, $until, $reason): int {
            $before = $existing ? get_object_vars($existing) : null;
            if ($existing !== null) {
                $this->connection->update('hr_business_trip_expense_defaults', [
                    'active' => 0,
                    'archived_at' => date('Y-m-d H:i:s'),
                    'updated_by' => $actorId,
                ], ['id' => (int) $existing->id]);
            }
            $this->connection->insert('hr_business_trip_expense_defaults', [
                'code' => $code,
                'label' => $label,
                'category' => $category,
                'amount_idr' => $amount,
                'unit' => $unit,
                'role_code' => $role,
                'transport_mode' => $transportMode,
                'transport_class' => $transportClass,
                'booking_mode' => $bookingMode,
                'receipt_required' => filter_var($input['receipt_required'] ?? false, FILTER_VALIDATE_BOOLEAN) ? 1 : 0,
                'max_amount_idr' => $maxAmount,
                'effective_from' => $from,
                'effective_until' => $until,
                'active' => filter_var($input['active'] ?? true, FILTER_VALIDATE_BOOLEAN) ? 1 : 0,
                'needs_business_review' => filter_var($input['needs_business_review'] ?? false, FILTER_VALIDATE_BOOLEAN) ? 1 : 0,
                'created_by' => $actorId,
                'updated_by' => $actorId,
            ]);
            $id = (int) $this->connection->lastInsertId();
            $this->recordAudit($actorId, 'hr.business_trip.expense_default.saved', 'business_trip_expense_default', $id, $before, [
                'id' => $id,
                'code' => $code,
                'label' => $label,
                'category' => $category,
                'amount_idr' => $amount,
                'unit' => $unit,
                'role_code' => $role,
                'transport_mode' => $transportMode,
                'transport_class' => $transportClass,
                'booking_mode' => $bookingMode,
                'max_amount_idr' => $maxAmount,
                'effective_from' => $from,
                'effective_until' => $until,
                'active' => filter_var($input['active'] ?? true, FILTER_VALIDATE_BOOLEAN) ? 1 : 0,
                'needs_business_review' => filter_var($input['needs_business_review'] ?? false, FILTER_VALIDATE_BOOLEAN) ? 1 : 0,
                'reason' => $reason,
            ]);
            return $id;
        });
    }

    public function archiveDefaultExpense(int $actorId, int $id, string $reason): void
    {
        $this->assertManagement($actorId);
        $this->assertExpenseManagement($actorId);
        $this->requireReason($reason);
        $default = $this->repository->defaultById($id);
        if (!$default) {
            throw new HrValidationException('Default expense tidak ditemukan.');
        }
        if (!empty($default->seed_key)) {
            throw new HrConflictException('Tarif bawaan sistem tidak dapat diarsipkan. Gunakan aksi aktif/nonaktif.');
        }
        $this->transactions->run(function () use ($actorId, $id, $reason, $default): void {
            $archivedAt = date('Y-m-d H:i:s');
            $this->connection->update('hr_business_trip_expense_defaults', [
                'active' => 0,
                'archived_at' => $archivedAt,
                'updated_by' => $actorId,
            ], ['id' => $id]);
            $this->recordAudit($actorId, 'hr.business_trip.expense_default.archived', 'business_trip_expense_default', $id, get_object_vars($default), [
                'id' => $id,
                'active' => 0,
                'archived_at' => $archivedAt,
                'reason' => $reason,
            ]);
        });
    }

    public function setSystemDefaultExpenseActive(int $actorId, int $id, bool $active, string $reason): void
    {
        $this->assertManagement($actorId);
        $this->assertExpenseManagement($actorId);
        $this->requireReason($reason);
        $default = $this->repository->defaultById($id);
        if (!$default || empty($default->seed_key)) {
            throw new HrValidationException('Tarif bawaan sistem tidak ditemukan.');
        }
        if ($active) {
            $this->assertNoActiveOverlap(
                (string) $default->code,
                $this->nullableText($default->role_code ?? null),
                $this->nullableText($default->transport_mode ?? null),
                $this->nullableText($default->transport_class ?? null),
                (string) $default->effective_from,
                $this->nullableDate($default->effective_until ?? null),
                $id
            );
        }

        $this->transactions->run(function () use ($actorId, $id, $active, $reason, $default): void {
            $data = [
                'active' => $active ? 1 : 0,
                'archived_at' => null,
                'updated_by' => $actorId,
            ];
            $this->connection->update('hr_business_trip_expense_defaults', $data, ['id' => $id]);
            $this->recordAudit(
                $actorId,
                $active ? 'hr.business_trip.expense_default.activated' : 'hr.business_trip.expense_default.deactivated',
                'business_trip_expense_default',
                $id,
                get_object_vars($default),
                ['id' => $id, ...$data, 'reason' => $reason]
            );
        });
    }

    public function submitSettlement(int $actorId, int $tripId, array $expenses, ?string $reason = null, ?string $defense = null): void
    {
        $employee = $this->repository->employee($actorId);
        if (!$employee) {
            throw new HrValidationException('Profil karyawan aktif belum tersedia.');
        }

        $trip = $this->repository->trip($tripId, (int) $employee->id, true);
        if (!$trip) {
            throw new HrValidationException('Perjalanan dinas tidak ditemukan.');
        }
        if (!in_array((string) $trip->status, ['approved', 'ongoing', 'awaiting_settlement', 'returned'], true)) {
            throw new HrConflictException('Settlement hanya dapat dibuat setelah perjalanan disetujui.');
        }
        $settlement = $this->repository->settlement($tripId, true);
        $previousExpenses = [];
        if ($settlement) {
            if (!in_array((string) $settlement->status, ['returned', 'draft'], true)) {
                throw new HrConflictException('Settlement perjalanan ini sudah ada dan tidak dapat diubah.');
            }
            $previousExpenses = $this->repository->expenses((int) $settlement->id);
        }
        $normalizedExpenses = $this->normalizeExpenses($expenses, (string) $trip->start_date, (string) $trip->end_date);
        if ($normalizedExpenses === []) {
            throw new HrValidationException('Minimal satu biaya harus diisi.');
        }
        $result = ($this->calculator ?? new SettlementCalculator())->calculate($normalizedExpenses, (float) $trip->advance_amount);
        $reason = trim((string) ($reason ?? 'Pengajuan settlement oleh karyawan'));
        $files = $this->settlementDocuments();
        $now = date('Y-m-d H:i:s');

        $this->transactions->run(function () use ($actorId, $tripId, $trip, $settlement, $previousExpenses, $normalizedExpenses, $result, $reason, $defense, $now): void {
            if ($settlement) {
                $this->recordSettlementHistory($settlement, $tripId, $actorId, 'resubmitted', 'submitted', $reason, $previousExpenses);
                $settlementId = (int) $settlement->id;
                $this->connection->delete('hr_business_trip_expenses', ['settlement_id' => $settlementId]);
                $this->connection->update('hr_business_trip_settlements', [
                    'submitted_at' => $now,
                    'verified_by' => null,
                    'verified_at' => null,
                    'total_expense' => $result['total'],
                    'advance_amount' => (float) $trip->advance_amount,
                    'payable_to_employee' => $result['payable'],
                    'refundable_by_employee' => $result['refundable'],
                    'status' => 'submitted',
                    'note' => null,
                    'version' => (int) ($settlement->version ?? 1) + 1,
                ], ['id' => $settlementId]);
            } else {
                $this->connection->insert('hr_business_trip_settlements', [
                    'trip_id' => $tripId,
                    'total_expense' => $result['total'],
                    'advance_amount' => (float) $trip->advance_amount,
                    'payable_to_employee' => $result['payable'],
                    'refundable_by_employee' => $result['refundable'],
                    'status' => 'submitted',
                    'submitted_at' => $now,
                    'version' => 1,
                ]);
                $settlementId = (int) $this->connection->lastInsertId();
            }

            foreach ($normalizedExpenses as $expense) {
                $this->connection->insert('hr_business_trip_expenses', [
                    'settlement_id' => $settlementId,
                    'expense_type' => $expense['expense_type'],
                    'default_id' => $expense['default_id'],
                    'description' => $expense['description'],
                    'unit' => $expense['unit'],
                    'booking_mode' => $expense['booking_mode'],
                    'quantity' => $expense['quantity'],
                    'unit_amount' => $expense['unit_amount'],
                    'rate_snapshot' => $expense['rate_snapshot'],
                    'total_amount' => $expense['total_amount'],
                    'approved_amount' => null,
                    'approval_status' => 'pending',
                    'route_id' => $expense['route_id'],
                    'entered_by' => $actorId,
                    'entered_at' => $now,
                    'occurred_on' => $expense['occurred_on'],
                ]);
            }
            $this->connection->update('hr_business_trips', [
                'status' => 'awaiting_settlement',
                'claim_status' => 'submitted',
            ], ['id' => $tripId]);
            $this->recordComment($tripId, $settlementId, null, $actorId, 'settlement_submitted', 'reason', $reason, $defense);
        });
        $this->storeDocuments($tripId, $files, $actorId, 'settlement');
    }

    public function cancel(int $actorId, int $tripId): void
    {
        $trip = $this->ownedTrip($actorId, $tripId);
        if (!$trip) {
            throw new HrValidationException('Perjalanan dinas tidak ditemukan.');
        }
        if (!in_array((string) $trip->status, ['draft', 'submitted', 'in_approval'], true)) {
            throw new HrConflictException('Perjalanan sudah diproses dan tidak dapat dibatalkan.');
        }
        $this->connection->update('hr_business_trips', ['status' => 'cancelled'], ['id' => $tripId]);
    }

    public function editSettlementExpenses(int $actorId, int $tripId, array $expenses, string $reason, ?string $defense = null): void
    {
        $this->assertManagement($actorId);
        $this->requireReason($reason);
        $trip = $this->repository->tripForManagement($tripId);
        $settlement = $this->repository->settlement($tripId, true);
        if ($trip === null || $settlement === null) {
            throw new HrValidationException('Settlement perjalanan dinas tidak ditemukan.');
        }
        if (!in_array((string) $settlement->status, ['submitted', 'returned'], true)) {
            throw new HrConflictException('Settlement terverifikasi hanya dapat dikoreksi melalui amendment.');
        }
        $normalized = $this->normalizeExpenses($expenses, (string) $trip->start_date, (string) $trip->end_date);
        if ($normalized === []) {
            throw new HrValidationException('Minimal satu biaya harus diisi.');
        }
        $result = ($this->calculator ?? new SettlementCalculator())->calculate($normalized, (float) $trip->advance_amount);
        $before = $this->repository->expenses((int) $settlement->id);
        $this->transactions->run(function () use ($actorId, $tripId, $trip, $settlement, $normalized, $result, $before, $reason, $defense): void {
            $settlementId = (int) $settlement->id;
            $now = date('Y-m-d H:i:s');
            $this->connection->delete('hr_business_trip_expenses', ['settlement_id' => $settlementId]);
            foreach ($normalized as $expense) {
                $this->connection->insert('hr_business_trip_expenses', [
                    'settlement_id' => $settlementId,
                    'expense_type' => $expense['expense_type'],
                    'default_id' => $expense['default_id'],
                    'description' => $expense['description'],
                    'unit' => $expense['unit'],
                    'booking_mode' => $expense['booking_mode'],
                    'quantity' => $expense['quantity'],
                    'unit_amount' => $expense['unit_amount'],
                    'rate_snapshot' => $expense['rate_snapshot'],
                    'total_amount' => $expense['total_amount'],
                    'approval_status' => 'pending',
                    'approved_amount' => null,
                    'route_id' => $expense['route_id'],
                    'entered_by' => $actorId,
                    'entered_at' => $now,
                    'occurred_on' => $expense['occurred_on'],
                    'version' => 1,
                ]);
            }
            $this->connection->update('hr_business_trip_settlements', [
                'total_expense' => $result['total'],
                'advance_amount' => (float) $trip->advance_amount,
                'payable_to_employee' => $result['payable'],
                'refundable_by_employee' => $result['refundable'],
                'status' => 'submitted',
                'verified_by' => null,
                'verified_at' => null,
                'note' => null,
                'version' => (int) ($settlement->version ?? 1) + 1,
                'last_edited_by' => $actorId,
            ], ['id' => $settlementId, 'version' => (int) ($settlement->version ?? 1)]);
            $this->recordChange($tripId, $settlementId, 'expense', $settlementId, $actorId, 'settlement.expenses.updated', 'settlement', (int) ($settlement->version ?? 1), (int) ($settlement->version ?? 1) + 1, $reason, $defense, $before, $this->repository->expenses($settlementId));
            $this->recordComment($tripId, $settlementId, null, $actorId, 'settlement.expenses.updated', 'reason', $reason, $defense);
        });
    }

    public function verifySettlement(int $actorId, int $tripId, string $status, string $note, ?string $defense = null): void
    {
        $this->assertManagement($actorId);
        if (!in_array($status, ['verified', 'returned'], true)) {
            throw new HrValidationException('Status verifikasi tidak valid.');
        }
        $note = trim($note);
        if ($status === 'returned' && $note === '') {
            throw new HrValidationException('Alasan wajib diisi saat settlement dikembalikan.');
        }
        $settlement = $this->repository->settlement($tripId, true);
        if (!$settlement) {
            throw new HrValidationException('Settlement tidak ditemukan.');
        }
        if ($settlement->status !== 'submitted') {
            throw new HrConflictException('Settlement tidak dalam status menunggu verifikasi.');
        }
        $expenses = $this->repository->expenses((int) $settlement->id);
        $this->transactions->run(function () use ($tripId, $actorId, $status, $note, $defense, $settlement, $expenses): void {
            $this->recordSettlementHistory($settlement, $tripId, $actorId, $status, $status, $note, $expenses);
            $this->connection->update('hr_business_trip_settlements', [
                'status' => $status,
                'verified_by' => $actorId,
                'verified_at' => date('Y-m-d H:i:s'),
                'note' => $note ?: null,
                'version' => (int) ($settlement->version ?? 1) + 1,
            ], ['trip_id' => $tripId, 'status' => 'submitted']);
            if ($status === 'verified') {
                foreach ($expenses as $expense) {
                    $this->connection->update('hr_business_trip_expenses', [
                        'approval_status' => 'approved',
                        'approved_amount' => (float) $expense->total_amount,
                    ], ['id' => (int) $expense->id, 'approval_status' => 'pending']);
                }
            }
            $this->connection->update('hr_business_trips', [
                'status' => $status === 'verified' ? 'settled' : 'awaiting_settlement',
                'claim_status' => $status,
            ], ['id' => $tripId]);
            $this->recordComment($tripId, (int) $settlement->id, null, $actorId, 'settlement.' . $status, $status === 'returned' ? 'return_reason' : 'review_note', $note ?: 'Settlement diverifikasi.', $defense);
        });
    }

    public function saveManualClaimCosts(int $actorId, int $tripId, array $input): void
    {
        $this->assertManagement($actorId);
        $trip = $this->repository->tripForManagement($tripId);
        if (!$trip) {
            throw new HrValidationException('Perjalanan dinas tidak ditemukan.');
        }
        $items = [
            'transport_darat' => ['Transport darat', $input['transport_darat'] ?? ($input['transport_dtrat'] ?? 0), 'transport'],
            'uang_makan_harian' => ['Daily allowance', $input['uang_makan_harian'] ?? 0, 'daily_allowance'],
            'klaim_pesawat' => ['Pesawat kelas ekonomi', $input['klaim_pesawat'] ?? 0, 'air_economy'],
            'klaim_transport' => ['Transport', $input['klaim_transport'] ?? 0, 'transport'],
            'uang_saku_harian' => ['Uang saku harian', $input['uang_saku_harian'] ?? 0, null],
            'laundry' => ['Laundry', $input['laundry'] ?? 0, 'laundry'],
        ];
        foreach ($items as [$label, $amount, $defaultCode]) {
            $amount = $this->money($amount, $label);
            if ($amount < 0) {
                throw new HrValidationException('Nominal klaim tidak boleh negatif.');
            }
        }
        $reason = trim((string) ($input['reason'] ?? 'Input komponen klaim oleh petugas.'));
        $this->requireReason($reason);
        $this->transactions->run(function () use ($tripId, $actorId, $items, $reason): void {
            $before = $this->repository->costPlans($tripId);
            $this->connection->delete('hr_business_trip_cost_plans', ['trip_id' => $tripId]);
            foreach ($items as $type => [$label, $amount, $defaultCode]) {
                $amount = $this->money($amount, $label);
                if ($amount <= 0) {
                    continue;
                }
                $default = $defaultCode ? $this->defaultByCode($defaultCode) : null;
                $this->connection->insert('hr_business_trip_cost_plans', [
                    'trip_id' => $tripId,
                    'expense_type' => $type,
                    'default_id' => $default ? (int) $default->id : null,
                    'description' => $label,
                    'unit' => 'claim',
                    'source' => 'management',
                    'quantity' => 1,
                    'unit_amount' => $amount,
                    'rate_snapshot' => $default ? $default->amount_idr : $amount,
                    'planned_amount' => $amount,
                    'entered_by' => $actorId,
                    'entered_at' => date('Y-m-d H:i:s'),
                    'approval_status' => 'approved',
                    'approved_amount' => $amount,
                ]);
            }
            $this->connection->update('hr_business_trips', ['claim_status' => 'manual_cost_ready'], ['id' => $tripId]);
            $this->recordChange($tripId, null, 'cost_plan', $tripId, $actorId, 'cost_plan.updated', (string) ($this->repository->tripForManagement($tripId)->status ?? ''), null, null, $reason, null, $before, $this->repository->costPlans($tripId));
            $this->recordComment($tripId, null, null, $actorId, 'cost_plan.updated', 'reason', $reason, null);
        });
    }

    public function getPrintData(int $actorId, int $tripId, bool $isAdmin = false): ?array
    {
        try {
            $detail = $this->detail($actorId, $tripId, $isAdmin);
        } catch (\Throwable) {
            return null;
        }

        return [
            'employee' => $detail['employee'],
            'trip' => $detail['trip'],
            'routes' => $detail['routes'],
            'settlement' => $detail['settlement'],
            'expenses' => $detail['expenses'],
            'documents' => $detail['documents'],
            'costPlans' => $detail['costPlans'],
            'comments' => $detail['comments'],
            'changes' => $detail['changes'],
            'approval' => $detail['approval'],
            'approvalDecisions' => $detail['approvalDecisions'],
        ];
    }

    /** @return array{content:string,mime:string,name:string} */
    public function documentDownload(int $actorId, int $documentId, bool $management = false): array
    {
        $document = $this->first($this->connection->run(
            'SELECT * FROM hr_business_trip_documents WHERE id=? AND (is_active=1 OR is_active IS NULL) LIMIT 1',
            $documentId
        ));
        if ($document === null) {
            throw new HrValidationException('Attachment perjalanan dinas tidak ditemukan.');
        }
        $trip = $management ? $this->editableManagementTrip($actorId, (int) $document->trip_id) : $this->ownedTrip($actorId, (int) $document->trip_id);
        if ($trip === null) {
            throw new HrAuthorizationException('Anda tidak memiliki akses ke attachment ini.');
        }
        $root = dirname(__DIR__, 5);
        $path = realpath($root . '/' . ltrim((string) $document->path, '/\\'));
        $uploadRoot = realpath($root . '/upload');
        if ($path === false || $uploadRoot === false || !str_starts_with($path, $uploadRoot . DIRECTORY_SEPARATOR) || !is_file($path)) {
            throw new HrValidationException('File attachment tidak tersedia.');
        }
        $content = file_get_contents($path);
        if ($content === false) {
            throw new HrValidationException('File attachment belum dapat dibaca.');
        }
        $mime = (string) ($document->mime_type ?? 'application/octet-stream');
        if (!in_array($mime, ['application/pdf', 'image/jpeg', 'image/png'], true)) {
            $mime = 'application/octet-stream';
        }
        return ['content' => $content, 'mime' => $mime, 'name' => (string) ($document->original_name ?? basename($path))];
    }

    private function ownedTrip(int $actorId, int $tripId): ?object
    {
        $employee = $this->repository->employee($actorId);
        return $employee ? $this->repository->trip($tripId, (int) $employee->id) : null;
    }

    private function editableTrip(int $actorId, int $tripId): ?object
    {
        if ((new RbacPermissionGate($this->connection))->allows($actorId, 'hrd.trip.review')) {
            return $this->repository->tripForManagement($tripId);
        }
        return $this->ownedTrip($actorId, $tripId);
    }

    private function editableManagementTrip(int $actorId, int $tripId): ?object
    {
        $this->assertManagement($actorId);
        return $this->repository->tripForManagement($tripId);
    }

    private function assertManagement(int $actorId): void
    {
        (new RbacPermissionGate($this->connection))->assertAllowed($actorId, 'hrd.trip.review');
    }

    private function assertExpenseManagement(int $actorId): void
    {
        (new RbacPermissionGate($this->connection))->assertAllowed($actorId, 'hrd.trip.expense.manage');
    }

    private function assertApproval(int $actorId): void
    {
        (new RbacPermissionGate($this->connection))->assertAllowed($actorId, 'hrd.trip.approve');
    }

    private function normalizeRoutes(array|string|null $raw, string $start, string $end, array $input, string $destination): array
    {
        if (is_string($raw)) {
            $decoded = json_decode($raw, true);
            $raw = is_array($decoded) ? $decoded : [];
        }
        if (!is_array($raw) || $raw === []) {
            $raw = [[
                'departure_date' => $start,
                'origin' => trim((string) ($input['origin'] ?? 'KJPPT')) ?: 'KJPPT',
                'destination' => $destination,
                'transport_mode' => $this->routeMode($input),
                'transport_class' => null,
                'booking_mode' => 'self_reimburse',
                'is_trip_destination' => 1,
            ]];
        }
        if (count($raw) > 50) {
            throw new HrValidationException('Itinerary maksimal 50 rute.');
        }
        $result = [];
        foreach (array_values($raw) as $index => $item) {
            if (!is_array($item)) {
                throw new HrValidationException('Format itinerary tidak valid.');
            }
            $departureDate = $this->date((string) ($item['departure_date'] ?? $start));
            $origin = trim((string) ($item['origin'] ?? ''));
            $legDestination = trim((string) ($item['destination'] ?? ''));
            $mode = strtolower(trim((string) ($item['transport_mode'] ?? '')));
            $class = $this->nullableText($item['transport_class'] ?? null);
            $booking = strtolower(trim((string) ($item['booking_mode'] ?? 'self_reimburse')));
            if (!$departureDate || $departureDate < $start || $departureDate > $end || $origin === '' || $legDestination === '') {
                throw new HrValidationException('Tanggal, asal, dan tujuan itinerary wajib berada dalam periode dinas.');
            }
            if (!in_array($mode, ['', 'darat', 'laut', 'udara', 'kereta', 'kereta_api'], true)) {
                throw new HrValidationException('Moda transportasi itinerary tidak valid.');
            }
            if (!in_array($booking, ['office', 'on_the_spot', 'self_reimburse'], true)) {
                throw new HrValidationException('Mode pemesanan itinerary tidak valid.');
            }
            $time = $this->nullableTime($item['departure_time'] ?? null);
            $result[] = [
                'sequence_no' => $index + 1,
                'departure_date' => $departureDate,
                'departure_time' => $time,
                'origin' => $origin,
                'destination' => $legDestination,
                'transport_mode' => $mode ?: null,
                'transport_class' => $class,
                'booking_mode' => $booking,
                'is_trip_destination' => filter_var($item['is_trip_destination'] ?? false, FILTER_VALIDATE_BOOLEAN) ? 1 : 0,
                'notes' => $this->nullableText($item['notes'] ?? null),
                'distance_km' => $this->nullableDecimal($item['distance_km'] ?? null),
            ];
        }
        if (!array_filter($result, static fn (array $route): bool => (int) $route['is_trip_destination'] === 1)) {
            $result[count($result) - 1]['is_trip_destination'] = 1;
        }
        return $result;
    }

    private function replaceRoutes(int $tripId, array $routes, int $actorId): void
    {
        $this->connection->delete('hr_business_trip_routes', ['trip_id' => $tripId]);
        foreach ($routes as $route) {
            $this->connection->insert('hr_business_trip_routes', [
                'trip_id' => $tripId,
                'sequence_no' => $route['sequence_no'],
                'departure_date' => $route['departure_date'],
                'departure_time' => $route['departure_time'],
                'origin' => $route['origin'],
                'destination' => $route['destination'],
                'transport_mode' => $route['transport_mode'],
                'transport_class' => $route['transport_class'],
                'booking_mode' => $route['booking_mode'],
                'is_trip_destination' => $route['is_trip_destination'],
                'notes' => $route['notes'],
                'distance_km' => $route['distance_km'],
                'version' => 1,
                'updated_by' => $actorId,
            ]);
        }
    }

    private function normalizeExpenses(array $expenses, string $start, string $end): array
    {
        $result = [];
        foreach ($expenses as $expense) {
            if (!is_array($expense)) {
                throw new HrValidationException('Format biaya settlement tidak valid.');
            }
            $code = strtolower(trim((string) ($expense['expense_type'] ?? $expense['code'] ?? 'other')));
            $default = !empty($expense['default_id']) ? $this->repository->defaultById((int) $expense['default_id']) : null;
            if (!$default && !empty($expense['default_code'])) {
                $default = $this->defaultByCode((string) $expense['default_code']);
            }
            if ($default && (int) $default->needs_business_review === 1) {
                throw new HrValidationException('Default expense belum disahkan HR dan belum dapat dipakai.');
            }
            $quantity = $this->decimal($expense['quantity'] ?? 1, 'Jumlah biaya');
            $unitAmount = array_key_exists('unit_amount', $expense) ? $this->money($expense['unit_amount'], 'Nominal biaya') : (float) ($default->amount_idr ?? 0);
            $occurredOn = $this->date((string) ($expense['occurred_on'] ?? ''));
            if ($quantity <= 0 || $unitAmount < 0 || !$occurredOn || $occurredOn < $start || $occurredOn > $end) {
                throw new HrValidationException('Jumlah, nominal, dan tanggal biaya settlement tidak valid.');
            }
            if ($default && ((int) $default->active !== 1 || !empty($default->archived_at)
                || (string) $default->effective_from > $occurredOn
                || (!empty($default->effective_until) && (string) $default->effective_until < $occurredOn))) {
                throw new HrValidationException('Default expense tidak aktif pada tanggal biaya yang dipilih.');
            }
            $bookingMode = strtolower(trim((string) ($expense['booking_mode'] ?? ($default->booking_mode ?? 'self_reimburse'))));
            if (!in_array($bookingMode, ['office', 'on_the_spot', 'self_reimburse'], true)) {
                throw new HrValidationException('Mode pemesanan biaya tidak valid.');
            }
            $result[] = [
                'expense_type' => $code,
                'default_id' => $default ? (int) $default->id : null,
                'description' => trim((string) ($expense['description'] ?? ($default->label ?? $code))) ?: $code,
                'unit' => (string) ($expense['unit'] ?? ($default->unit ?? 'claim')),
                'booking_mode' => $bookingMode,
                'quantity' => $quantity,
                'unit_amount' => $unitAmount,
                'rate_snapshot' => $default ? (float) ($default->amount_idr ?? $unitAmount) : $unitAmount,
                'total_amount' => round($quantity * $unitAmount, 2),
                'route_id' => !empty($expense['route_id']) ? (int) $expense['route_id'] : null,
                'occurred_on' => $occurredOn,
            ];
        }
        return $result;
    }

    private function recordSettlementHistory(object $settlement, int $tripId, int $actorId, string $action, string $statusAfter, string $note, array $expenses): void
    {
        $this->connection->insert('hr_business_trip_settlement_history', [
            'settlement_id' => (int) $settlement->id,
            'trip_id' => $tripId,
            'actor_id' => $actorId,
            'action' => $action,
            'status_before' => (string) $settlement->status,
            'status_after' => $statusAfter,
            'total_expense' => (float) $settlement->total_expense,
            'advance_amount' => (float) $settlement->advance_amount,
            'payable_to_employee' => (float) $settlement->payable_to_employee,
            'refundable_by_employee' => (float) $settlement->refundable_by_employee,
            'note' => $note !== '' ? $note : null,
            'expenses_json' => $this->json($expenses),
            'created_at' => date('Y-m-d H:i:s'),
        ]);
    }

    private function recordChange(int $tripId, ?int $settlementId, string $entityType, int $entityId, int $actorId, string $action, ?string $stage, ?int $versionBefore, ?int $versionAfter, string $reason, ?string $defense, mixed $before, mixed $after): void
    {
        $this->connection->insert('hr_business_trip_change_history', [
            'trip_id' => $tripId,
            'settlement_id' => $settlementId,
            'entity_type' => $entityType,
            'entity_id' => $entityId,
            'actor_id' => $actorId,
            'actor_role' => implode(',', $this->actorRoles($actorId)),
            'action' => $action,
            'approval_stage' => $stage,
            'version_before' => $versionBefore,
            'version_after' => $versionAfter,
            'reason' => $reason,
            'defense' => $defense ? trim($defense) : null,
            'before_payload' => $this->json($before),
            'after_payload' => $this->json($after),
            'diff_payload' => $this->json($this->diff($before, $after)),
            'correlation_id' => null,
            'created_at' => date('Y-m-d H:i:s'),
        ]);
    }

    private function recordComment(int $tripId, ?int $settlementId, ?int $expenseId, int $actorId, string $stage, string $type, string $body, ?string $defense, ?int $parentId = null): int
    {
        $this->connection->insert('hr_business_trip_comments', [
            'trip_id' => $tripId,
            'settlement_id' => $settlementId,
            'expense_id' => $expenseId,
            'parent_comment_id' => $parentId,
            'actor_id' => $actorId,
            'actor_role' => implode(',', $this->actorRoles($actorId)),
            'stage' => $stage,
            'comment_type' => $type,
            'body' => trim($body),
            'correlation_id' => null,
            'created_at' => date('Y-m-d H:i:s'),
        ]);
        $id = (int) $this->connection->lastInsertId();
        if ($defense !== null && trim($defense) !== '') {
            $this->recordComment($tripId, $settlementId, $expenseId, $actorId, $stage, 'defense', $defense, null, $id);
        }
        return $id;
    }

    private function recordAudit(int $actorId, string $event, string $aggregateType, int $aggregateId, ?array $before, array $after): void
    {
        $this->connection->insert('hr_audit_logs', [
            'actor_id' => $actorId,
            'event_name' => $event,
            'aggregate_type' => $aggregateType,
            'aggregate_id' => $aggregateId,
            'correlation_id' => null,
            'before_payload' => $before === null ? null : json_encode($before, JSON_UNESCAPED_UNICODE),
            'after_payload' => json_encode($after, JSON_UNESCAPED_UNICODE),
            'created_at' => date('Y-m-d H:i:s'),
        ]);
    }

    private function assertNoActiveOverlap(string $code, ?string $role, ?string $mode, ?string $class, string $from, ?string $until, int $ignoreId): void
    {
        $end = $until ?? '9999-12-31';
        $rows = $this->connection->run(
            "SELECT id FROM hr_business_trip_expense_defaults
             WHERE code=? AND active=1 AND archived_at IS NULL AND id<>?
               AND COALESCE(role_code,'')=COALESCE(?, '')
               AND COALESCE(transport_mode,'')=COALESCE(?, '')
               AND COALESCE(transport_class,'')=COALESCE(?, '')
               AND effective_from<=? AND (effective_until IS NULL OR effective_until>=?) LIMIT 1",
            $code,
            $ignoreId,
            $role,
            $mode,
            $class,
            $end,
            $from
        );
        if (!empty($rows)) {
            throw new HrConflictException('Periode default expense bertumpang tindih. Buat versi dengan periode yang berbeda.');
        }
    }

    private function defaultByCode(string $code): ?object
    {
        return $this->first($this->connection->run(
            'SELECT * FROM hr_business_trip_expense_defaults WHERE code=? AND active=1 AND archived_at IS NULL ORDER BY effective_from DESC, id DESC LIMIT 1',
            strtolower(trim($code))
        ));
    }

    private function assignmentDocuments(): array
    {
        return $this->documentsFromUpload('assignment_documents');
    }

    private function settlementDocuments(): array
    {
        return $this->documentsFromUpload('settlement_documents');
    }

    private function documentsFromUpload(string $field): array
    {
        $file = $_FILES[$field] ?? null;
        if (!is_array($file) || empty($file['name'])) {
            return [];
        }
        $names = is_array($file['name']) ? $file['name'] : [$file['name']];
        $tmpNames = is_array($file['tmp_name']) ? $file['tmp_name'] : [$file['tmp_name']];
        $errors = is_array($file['error']) ? $file['error'] : [$file['error']];
        $sizes = is_array($file['size']) ? $file['size'] : [$file['size']];
        $documents = [];
        foreach ($names as $index => $name) {
            if (($errors[$index] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
                continue;
            }
            if (($errors[$index] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) {
                throw new HrValidationException('Dokumen perjalanan dinas gagal diunggah.');
            }
            $size = (int) ($sizes[$index] ?? 0);
            if ($size <= 0 || $size > 5 * 1024 * 1024) {
                throw new HrValidationException('Ukuran dokumen perjalanan dinas maksimal 5 MB per file.');
            }
            $extension = strtolower((string) pathinfo((string) $name, PATHINFO_EXTENSION));
            if (!in_array($extension, ['pdf', 'jpg', 'jpeg', 'png'], true)) {
                throw new HrValidationException('Dokumen hanya boleh PDF, JPG, JPEG, atau PNG.');
            }
            $tmp = (string) ($tmpNames[$index] ?? '');
            if ($tmp === '' || !is_uploaded_file($tmp)) {
                throw new HrValidationException('Dokumen perjalanan dinas tidak valid.');
            }
            $mime = function_exists('mime_content_type') ? (string) mime_content_type($tmp) : 'application/octet-stream';
            $documents[] = ['name' => (string) $name, 'tmp' => $tmp, 'extension' => $extension, 'size' => $size, 'mime' => $mime];
        }
        return $documents;
    }

    private function storeDocuments(int $tripId, array $documents, int $actorId, string $kind): void
    {
        if ($documents === []) {
            return;
        }
        $dir = dirname(__DIR__, 5) . '/upload/hrd/business-trip/' . $kind;
        if (!is_dir($dir) && !mkdir($dir, 0775, true) && !is_dir($dir)) {
            throw new HrValidationException('Folder dokumen dinas belum dapat dibuat.');
        }
        foreach ($documents as $document) {
            $filename = $kind . '-' . $tripId . '-' . bin2hex(random_bytes(8)) . '.' . $document['extension'];
            $target = $dir . '/' . $filename;
            if (!move_uploaded_file($document['tmp'], $target)) {
                throw new HrValidationException('Dokumen perjalanan dinas belum dapat disimpan.');
            }
            $this->connection->insert('hr_business_trip_documents', [
                'trip_id' => $tripId,
                'owner_type' => 'trip',
                'owner_id' => $tripId,
                'kind' => $kind,
                'path' => 'upload/hrd/business-trip/' . $kind . '/' . $filename,
                'original_name' => $document['name'],
                'mime_type' => $document['mime'],
                'size_bytes' => $document['size'],
                'version' => 1,
                'hash' => hash_file('sha256', $target) ?: null,
                'uploaded_by' => $actorId,
                'uploaded_at' => date('Y-m-d H:i:s'),
                'is_active' => 1,
                'metadata_json' => $this->json(['kind' => $kind]),
            ]);
        }
    }

    private function safeTripPayload(array $input, array $routes): array
    {
        $payload = [];
        foreach (['trip_name', 'start_date', 'end_date', 'purpose', 'origin', 'destination', 'transport_land', 'transport_sea', 'transport_air', 'hotel_plan', 'trip_type', 'route_type'] as $key) {
            if (array_key_exists($key, $input)) {
                $payload[$key] = is_scalar($input[$key]) ? (string) $input[$key] : null;
            }
        }
        $payload['routes'] = $routes;
        return $payload;
    }

    private function routeMode(array $input): ?string
    {
        if (trim((string) ($input['transport_air'] ?? '')) !== '') {
            return 'udara';
        }
        if (trim((string) ($input['transport_sea'] ?? ($input['transport_set'] ?? ''))) !== '') {
            return 'laut';
        }
        if (trim((string) ($input['transport_land'] ?? '')) !== '') {
            return 'darat';
        }
        return null;
    }

    private function actorRoles(int $actorId): array
    {
        $rows = $this->connection->run(
            'SELECT r.code FROM hr_account_roles ar JOIN hr_roles r ON r.id=ar.role_id
             WHERE ar.idAnggota=? AND ar.effective_from<=CURRENT_DATE()
               AND (ar.effective_until IS NULL OR ar.effective_until>=CURRENT_DATE())',
            $actorId
        );
        return array_values(array_filter(array_map(static fn ($row): string => (string) ($row->code ?? ''), $rows ?: [])));
    }

    private function safeObject(object $object, array $fields): array
    {
        $result = [];
        foreach ($fields as $field) {
            $result[$field] = $object->{$field} ?? null;
        }
        return $result;
    }

    private function diff(mixed $before, mixed $after): array
    {
        $before = is_object($before) ? get_object_vars($before) : (is_array($before) ? $before : []);
        $after = is_object($after) ? get_object_vars($after) : (is_array($after) ? $after : []);
        $keys = array_unique(array_merge(array_keys($before), array_keys($after)));
        $diff = [];
        foreach ($keys as $key) {
            if (($before[$key] ?? null) !== ($after[$key] ?? null)) {
                $diff[$key] = ['before' => $before[$key] ?? null, 'after' => $after[$key] ?? null];
            }
        }
        return $diff;
    }

    private function requireReason(string $reason): void
    {
        if (trim($reason) === '' || mb_strlen(trim($reason)) > 4000) {
            throw new HrValidationException('Alasan wajib diisi dan maksimal 4.000 karakter.');
        }
    }

    private function money(mixed $value, string $label): float
    {
        if ($value === '' || $value === null) {
            return 0.0;
        }
        if (!is_numeric($value)) {
            throw new HrValidationException($label . ' harus berupa angka.');
        }
        $amount = (float) $value;
        if ($amount < 0) {
            throw new HrValidationException($label . ' tidak boleh negatif.');
        }
        return round($amount, 2);
    }

    private function nullableMoney(mixed $value, string $label): ?float
    {
        if ($value === '' || $value === null) {
            return null;
        }
        return $this->money($value, $label);
    }

    private function decimal(mixed $value, string $label): float
    {
        if (!is_numeric($value)) {
            throw new HrValidationException($label . ' harus berupa angka.');
        }
        return round((float) $value, 2);
    }

    private function nullableDecimal(mixed $value): ?float
    {
        return $value === '' || $value === null ? null : $this->decimal($value, 'Jarak');
    }

    private function date(string $value): ?string
    {
        return preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) && checkdate((int) substr($value, 5, 2), (int) substr($value, 8, 2), (int) substr($value, 0, 4)) ? $value : null;
    }

    private function nullableDate(mixed $value): ?string
    {
        if ($value === '' || $value === null) {
            return null;
        }
        $date = $this->date((string) $value);
        if (!$date) {
            throw new HrValidationException('Tanggal efektif tidak valid.');
        }
        return $date;
    }

    private function nullableTime(mixed $value): ?string
    {
        if ($value === '' || $value === null) {
            return null;
        }
        $value = trim((string) $value);
        if (!preg_match('/^([01]\d|2[0-3]):[0-5]\d(?::[0-5]\d)?$/', $value)) {
            throw new HrValidationException('Jam keberangkatan itinerary tidak valid.');
        }
        return strlen($value) === 5 ? $value . ':00' : $value;
    }

    private function nullableText(mixed $value): ?string
    {
        $value = trim((string) ($value ?? ''));
        return $value === '' ? null : $value;
    }

    private function json(mixed $value): string
    {
        return json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: 'null';
    }

    private function first(mixed $rows): ?object
    {
        $row = is_array($rows) ? ($rows[0] ?? null) : null;
        return is_object($row) ? $row : (is_array($row) ? (object) $row : null);
    }
}
