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
    public function submit(int $actorId,array $input):int{$employee=$this->repository->employee($actorId);if(!$employee)throw new HrValidationException('Profil karyawan aktif belum tersedia.');$start=$this->date((string)($input['start_date']??''));$end=$this->date((string)($input['end_date']??''));if(!$start||!$end||$end<$start)throw new HrValidationException('Periode perjalanan tidak valid.');$purpose=trim((string)($input['purpose']??''));$origin=trim((string)($input['origin']??''));$destination=trim((string)($input['destination']??''));if($purpose===''||$origin===''||$destination==='')throw new HrValidationException('Tujuan, asal, dan destinasi perjalanan wajib diisi.');$advance=max(0,(float)($input['advance_amount']??0));$id=(int)$this->transactions->run(function()use($employee,$start,$end,$purpose,$origin,$destination,$input,$advance):int{$this->connection->insert('hr_business_trips',['trip_number'=>'TRIP-'.date('YmdHis').'-'.random_int(100,999),'employee_id'=>(int)$employee->id,'purpose'=>$purpose,'trip_type'=>(string)($input['trip_type']??'domestic'),'route_type'=>(string)($input['route_type']??'single'),'start_date'=>$start,'end_date'=>$end,'origin'=>$origin,'destination'=>$destination,'transport_mode'=>trim((string)($input['transport_mode']??''))?:null,'hotel_plan'=>trim((string)($input['hotel_plan']??''))?:null,'advance_amount'=>$advance,'status'=>'submitted']);return (int)$this->connection->lastInsertId();});try{$approval=$this->workflow->submit('business_trip',$id,$actorId);$this->connection->update('hr_business_trips',['approval_request_id'=>$approval,'status'=>'in_approval'],['id'=>$id]);}catch(\Throwable $exception){$this->connection->update('hr_business_trips',['status'=>'cancelled'],['id'=>$id]);throw $exception;}return $id;}
    public function submitSettlement(int $actorId,int $tripId,array $expenses):void{$trip=$this->repository->trip($tripId,$actorId,true);if(!$trip)throw new HrValidationException('Perjalanan dinas tidak ditemukan.');if(!in_array($trip->status,['approved','ongoing','awaiting_settlement'],true))throw new HrConflictException('Settlement hanya dapat dibuat setelah perjalanan disetujui.');if($this->repository->settlement($tripId))throw new HrConflictException('Settlement perjalanan ini sudah ada.');$result=($this->calculator??new SettlementCalculator())->calculate($expenses,(float)$trip->advance_amount);$this->transactions->run(function()use($tripId,$trip,$expenses,$result):void{$this->connection->insert('hr_business_trip_settlements',['trip_id'=>$tripId,'total_expense'=>$result['total'],'advance_amount'=>(float)$trip->advance_amount,'payable_to_employee'=>$result['payable'],'refundable_by_employee'=>$result['refundable'],'status'=>'submitted','submitted_at'=>date('Y-m-d H:i:s')]);$settlementId=(int)$this->connection->lastInsertId();foreach($expenses as $expense)$this->connection->insert('hr_business_trip_expenses',['settlement_id'=>$settlementId,'expense_type'=>trim((string)($expense['expense_type']??'other')),'description'=>trim((string)($expense['description']??''))?:null,'quantity'=>(float)$expense['quantity'],'unit_amount'=>(float)$expense['unit_amount'],'total_amount'=>round((float)$expense['quantity']*(float)$expense['unit_amount'],2),'occurred_on'=>$expense['occurred_on']]);$this->connection->update('hr_business_trips',['status'=>'awaiting_settlement'],['id'=>$tripId]);});}
    public function cancel(int $actorId,int $tripId):void{$trip=$this->repository->trip($tripId,$actorId);if(!$trip)throw new HrValidationException('Perjalanan dinas tidak ditemukan.');if(!in_array($trip->status,['draft','submitted','in_approval'],true))throw new HrConflictException('Perjalanan sudah diproses dan tidak dapat dibatalkan.');$this->connection->update('hr_business_trips',['status'=>'cancelled'],['id'=>$tripId]);}

    public function verifySettlement(int $actorId, int $tripId, string $status, string $note): void
    {
        if (!in_array($status, ['verified', 'returned'], true)) {
            throw new HrValidationException('Status verifikasi tidak valid.');
        }

        $settlement = $this->repository->settlement($tripId);
        if (!$settlement) {
            throw new HrValidationException('Settlement tidak ditemukan.');
        }

        if ($settlement->status !== 'submitted') {
            throw new HrConflictException('Settlement tidak dalam status menunggu verifikasi.');
        }

        $this->transactions->run(function() use ($tripId, $actorId, $status, $note) {
            $this->connection->update('hr_business_trip_settlements', [
                'status' => $status,
                'verified_by' => $actorId,
                'verified_at' => date('Y-m-d H:i:s'),
                'note' => $note,
            ], ['trip_id' => $tripId]);

            if ($status === 'verified') {
                $this->connection->update('hr_business_trips', ['status' => 'settled'], ['id' => $tripId]);
            }
        });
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

            $employee = $this->repository->employee((int)$trip->employee_id);
        } else {
            $employee = $this->repository->employee($actorId);
            $trip = $this->repository->trip($tripId, $actorId);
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
            'expenses' => $expenses
        ];
    }

    private function date(string $value):?string{return preg_match('/^\d{4}-\d{2}-\d{2}$/',$value)&&checkdate((int)substr($value,5,2),(int)substr($value,8,2),(int)substr($value,0,4))?$value:null;}
}
