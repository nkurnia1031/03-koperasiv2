<?php

declare(strict_types=1);

namespace app\HRD\Modules\BusinessTrip\Services;

use app\HRD\Contracts\HrConflictException;
use app\HRD\Contracts\HrValidationException;
use app\HRD\Modules\BusinessTrip\Repositories\BusinessTripRepository;
use app\HRD\Modules\Workflow\Services\WorkflowService;
use app\HRD\Support\TransactionManager;

final class BusinessTripService
{
    public function __construct(private readonly object $connection,private readonly BusinessTripRepository $repository,private readonly TransactionManager $transactions,private readonly WorkflowService $workflow,private readonly ?SettlementCalculator $calculator=null){}
    public function status(int $actorId):array{$employee=$this->repository->employee($actorId);return ['employee'=>$employee,'trips'=>$employee?$this->repository->trips((int)$employee->id):[]];}
    public function submit(int $actorId,array $input):int{$employee=$this->repository->employee($actorId);if(!$employee)throw new HrValidationException('Profil karyawan aktif belum tersedia.');$start=$this->date((string)($input['start_date']??''));$end=$this->date((string)($input['end_date']??''));if(!$start||!$end||$end<$start)throw new HrValidationException('Periode perjalanan tidak valid.');$tripName=trim((string)($input['trip_name']??''));$purpose=trim((string)($input['purpose']??''));$destination=trim((string)($input['destination']??''));if($tripName===''||$purpose===''||$destination==='')throw new HrValidationException('Nama dinas, tujuan dinas, dan lokasi tujuan wajib diisi.');$origin=trim((string)($input['origin']??''))?:'KJPPT';$transportLand=trim((string)($input['transport_land']??''));$transportSea=trim((string)($input['transport_sea']??''));$transportAir=trim((string)($input['transport_air']??''));$transportMode=implode(', ',array_filter([$transportLand,$transportSea,$transportAir]));$advance=max(0,(float)($input['advance_amount']??0));$files=$this->assignmentDocuments();$id=(int)$this->transactions->run(function()use($employee,$start,$end,$tripName,$purpose,$origin,$destination,$input,$advance,$transportMode,$transportLand,$transportSea,$transportAir):int{$this->connection->insert('hr_business_trips',['trip_number'=>'TRIP-'.date('YmdHis').'-'.random_int(100,999),'trip_name'=>$tripName,'employee_id'=>(int)$employee->id,'purpose'=>$purpose,'trip_type'=>(string)($input['trip_type']??'domestic'),'route_type'=>(string)($input['route_type']??'single'),'start_date'=>$start,'end_date'=>$end,'origin'=>$origin,'destination'=>$destination,'transport_mode'=>$transportMode?:null,'transport_land'=>$transportLand?:null,'transport_sea'=>$transportSea?:null,'transport_air'=>$transportAir?:null,'hotel_plan'=>trim((string)($input['hotel_plan']??''))?:null,'advance_amount'=>$advance,'claim_status'=>'not_ready','status'=>'submitted']);return (int)$this->connection->lastInsertId();});try{$this->storeDocuments($id,$files);$approval=$this->workflow->submit('business_trip',$id,$actorId);$this->connection->update('hr_business_trips',['approval_request_id'=>$approval,'status'=>'in_approval'],['id'=>$id]);}catch(\Throwable $exception){$this->connection->update('hr_business_trips',['status'=>'cancelled'],['id'=>$id]);throw $exception;}return $id;}
    public function submitSettlement(int $actorId, int $tripId, array $expenses): void
    {
        $employee = $this->repository->employee($actorId);
        if (!$employee) {
            throw new HrValidationException('Profil karyawan aktif belum tersedia.');
        }

        $trip = $this->repository->trip($tripId, (int) $employee->id, true);
        if (!$trip) {
            throw new HrValidationException('Perjalanan dinas tidak ditemukan.');
        }
        if (!in_array($trip->status, ['approved', 'ongoing', 'awaiting_settlement'], true)) {
            throw new HrConflictException('Settlement hanya dapat dibuat setelah perjalanan disetujui.');
        }

        $settlement = $this->repository->settlement($tripId, true);
        $previousExpenses = [];
        if ($settlement) {
            if ((string) $settlement->status !== 'returned') {
                throw new HrConflictException('Settlement perjalanan ini sudah ada dan tidak dapat diubah.');
            }
            $previousExpenses = $this->repository->expenses((int) $settlement->id);
        }

        $result = ($this->calculator ?? new SettlementCalculator())
            ->calculate($expenses, (float) $trip->advance_amount);

        $this->transactions->run(function () use ($actorId, $tripId, $trip, $settlement, $previousExpenses, $expenses, $result): void {
            if ($settlement) {
                $this->recordSettlementHistory(
                    $settlement,
                    $tripId,
                    $actorId,
                    'resubmitted',
                    'submitted',
                    (string) ($settlement->note ?? ''),
                    $previousExpenses
                );
                $settlementId = (int) $settlement->id;
                $this->connection->delete('hr_business_trip_expenses', ['settlement_id' => $settlementId]);
                $this->connection->update('hr_business_trip_settlements', [
                    'submitted_at' => date('Y-m-d H:i:s'),
                    'verified_by' => null,
                    'verified_at' => null,
                    'total_expense' => $result['total'],
                    'advance_amount' => (float) $trip->advance_amount,
                    'payable_to_employee' => $result['payable'],
                    'refundable_by_employee' => $result['refundable'],
                    'status' => 'submitted',
                    'note' => null,
                ], ['id' => $settlementId]);
            } else {
                $this->connection->insert('hr_business_trip_settlements', [
                    'trip_id' => $tripId,
                    'total_expense' => $result['total'],
                    'advance_amount' => (float) $trip->advance_amount,
                    'payable_to_employee' => $result['payable'],
                    'refundable_by_employee' => $result['refundable'],
                    'status' => 'submitted',
                    'submitted_at' => date('Y-m-d H:i:s'),
                ]);
                $settlementId = (int) $this->connection->lastInsertId();
            }

            foreach ($expenses as $expense) {
                $this->connection->insert('hr_business_trip_expenses', [
                    'settlement_id' => $settlementId,
                    'expense_type' => trim((string) ($expense['expense_type'] ?? 'other')),
                    'description' => trim((string) ($expense['description'] ?? '')) ?: null,
                    'quantity' => (float) $expense['quantity'],
                    'unit_amount' => (float) $expense['unit_amount'],
                    'total_amount' => round((float) $expense['quantity'] * (float) $expense['unit_amount'], 2),
                    'occurred_on' => $expense['occurred_on'],
                ]);
            }
            $this->connection->update('hr_business_trips', [
                'status' => 'awaiting_settlement',
                'claim_status' => 'submitted',
            ], ['id' => $tripId]);
        });
    }
    public function cancel(int $actorId,int $tripId):void{$trip=$this->repository->trip($tripId,$actorId);if(!$trip)throw new HrValidationException('Perjalanan dinas tidak ditemukan.');if(!in_array($trip->status,['draft','submitted','in_approval'],true))throw new HrConflictException('Perjalanan sudah diproses dan tidak dapat dibatalkan.');$this->connection->update('hr_business_trips',['status'=>'cancelled'],['id'=>$tripId]);}

    public function verifySettlement(int $actorId, int $tripId, string $status, string $note): void
    {
        if (!in_array($status, ['verified', 'returned'], true)) {
            throw new HrValidationException('Status verifikasi tidak valid.');
        }

        $settlement = $this->repository->settlement($tripId, true);
        if (!$settlement) {
            throw new HrValidationException('Settlement tidak ditemukan.');
        }

        if ($settlement->status !== 'submitted') {
            throw new HrConflictException('Settlement tidak dalam status menunggu verifikasi.');
        }

        $expenses = $this->repository->expenses((int) $settlement->id);
        $this->transactions->run(function() use ($tripId, $actorId, $status, $note, $settlement, $expenses): void {
            $this->recordSettlementHistory($settlement, $tripId, $actorId, $status, $status, $note, $expenses);
            $this->connection->update('hr_business_trip_settlements', [
                'status' => $status,
                'verified_by' => $actorId,
                'verified_at' => date('Y-m-d H:i:s'),
                'note' => $note,
            ], ['trip_id' => $tripId]);

            $this->connection->update('hr_business_trips', [
                'status' => $status === 'verified' ? 'settled' : 'awaiting_settlement',
                'claim_status' => $status,
            ], ['id' => $tripId]);
        });
    }

    public function saveManualClaimCosts(int $actorId, int $tripId, array $input): void
    {
        $tripRows = $this->connection->run('SELECT * FROM hr_business_trips WHERE id=? LIMIT 1', $tripId);
        $trip = is_array($tripRows) ? ($tripRows[0] ?? null) : null;
        if (!$trip) {
            throw new HrValidationException('Perjalanan dinas tidak ditemukan.');
        }

        $items = [
            'transport_darat' => ['Transport darat', (float)($input['transport_darat'] ?? 0)],
            'uang_makan_harian' => ['Uang makan harian', (float)($input['uang_makan_harian'] ?? 0)],
            'klaim_pesawat' => ['Klaim pesawat', (float)($input['klaim_pesawat'] ?? 0)],
            'klaim_transport' => ['Klaim transport', (float)($input['klaim_transport'] ?? 0)],
            'uang_saku_harian' => ['Uang saku harian', (float)($input['uang_saku_harian'] ?? 0)],
        ];

        foreach ($items as [$label, $amount]) {
            if ($amount < 0) {
                throw new HrValidationException('Nominal klaim tidak boleh negatif.');
            }
        }

        $this->transactions->run(function() use ($tripId, $actorId, $items): void {
            $this->connection->delete('hr_business_trip_cost_plans', ['trip_id' => $tripId]);
            foreach ($items as $type => [$label, $amount]) {
                if ($amount <= 0) {
                    continue;
                }
                $this->connection->insert('hr_business_trip_cost_plans', [
                    'trip_id' => $tripId,
                    'expense_type' => $type,
                    'description' => $label,
                    'quantity' => 1,
                    'unit_amount' => $amount,
                    'planned_amount' => $amount,
                    'entered_by' => $actorId,
                    'entered_at' => date('Y-m-d H:i:s'),
                ]);
            }
            $this->connection->update('hr_business_trips', ['claim_status' => 'manual_cost_ready'], ['id' => $tripId]);
        });
    }

    private function recordSettlementHistory(
        object $settlement,
        int $tripId,
        int $actorId,
        string $action,
        string $statusAfter,
        string $note,
        array $expenses
    ): void {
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
            'expenses_json' => json_encode($expenses, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'created_at' => date('Y-m-d H:i:s'),
        ]);
    }

    public function getPrintData(int $actorId, int $tripId, bool $isAdmin = false): ?array
    {
        // Jika isAdmin (verifikator), kita tidak scope $actorId untuk tripnya.
        // Kita juga perlu mengambil data employee pemilik trip, bukan si $actorId.
        if ($isAdmin) {
            // Ambil trip tanpa lock, tanpa scope employee
            $tripRows = $this->connection->run('SELECT * FROM hr_business_trips WHERE id=? LIMIT 1', $tripId);
            $trip = is_array($tripRows) ? ($tripRows[0] ?? null) : null;
            if (!$trip) return null;
            $trip = is_array($trip) ? (object)$trip : (is_object($trip) ? $trip : null);

            $employee = $this->repository->employeeById((int)$trip->employee_id);
        } else {
            $employee = $this->repository->employee($actorId);
            $trip = $this->repository->trip($tripId, (int) $employee->id);
        }

        if (!$employee || !$trip) {
            return null;
        }

        $settlement = $this->repository->settlement($tripId);

        $expenses = [];
        if ($settlement) {
            $expenses = $this->connection->run('SELECT * FROM hr_business_trip_expenses WHERE settlement_id=?', $settlement->id) ?: [];
        }

        return [
            'employee' => $employee,
            'trip' => $trip,
            'settlement' => $settlement,
            'expenses' => $expenses,
            'documents' => $this->repository->documents($tripId),
            'costPlans' => $this->repository->costPlans($tripId)
        ];
    }

    private function date(string $value):?string{return preg_match('/^\d{4}-\d{2}-\d{2}$/',$value)&&checkdate((int)substr($value,5,2),(int)substr($value,8,2),(int)substr($value,0,4))?$value:null;}

    private function assignmentDocuments(): array
    {
        $file = $_FILES['assignment_documents'] ?? null;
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
                throw new HrValidationException('Dokumen perintah dinas gagal diunggah.');
            }
            $size = (int)($sizes[$index] ?? 0);
            if ($size <= 0 || $size > 5 * 1024 * 1024) {
                throw new HrValidationException('Ukuran dokumen perintah dinas maksimal 5 MB per file.');
            }
            $extension = strtolower((string)pathinfo((string)$name, PATHINFO_EXTENSION));
            if (!in_array($extension, ['pdf', 'jpg', 'jpeg', 'png'], true)) {
                throw new HrValidationException('Dokumen perintah dinas hanya boleh PDF, JPG, JPEG, atau PNG.');
            }
            $tmp = (string)($tmpNames[$index] ?? '');
            if ($tmp === '' || !is_uploaded_file($tmp)) {
                throw new HrValidationException('Dokumen perintah dinas tidak valid.');
            }
            $documents[] = ['name' => (string)$name, 'tmp' => $tmp, 'extension' => $extension];
        }

        return $documents;
    }

    private function storeDocuments(int $tripId, array $documents): void
    {
        if (!$documents) {
            return;
        }

        $dir = dirname(__DIR__, 5) . '/upload/hrd/business-trip/assignment';
        if (!is_dir($dir) && !mkdir($dir, 0775, true) && !is_dir($dir)) {
            throw new HrValidationException('Folder dokumen dinas belum dapat dibuat.');
        }

        foreach ($documents as $document) {
            $filename = 'assignment-' . $tripId . '-' . bin2hex(random_bytes(8)) . '.' . $document['extension'];
            $target = $dir . '/' . $filename;
            if (!move_uploaded_file($document['tmp'], $target)) {
                throw new HrValidationException('Dokumen perintah dinas belum dapat disimpan.');
            }
            $relative = 'upload/hrd/business-trip/assignment/' . $filename;
            $this->connection->insert('hr_business_trip_documents', [
                'trip_id' => $tripId,
                'kind' => 'assignment',
                'path' => $relative,
                'version' => 1,
                'hash' => hash_file('sha256', $target) ?: null,
                'generated_at' => null,
            ]);
        }
    }
}
