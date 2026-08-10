<?php

declare(strict_types=1);

namespace app\HRD\Modules\Overtime\Controllers;

use app\DB;
use app\HRD\Http\HrdController;
use app\HRD\Modules\Overtime\Repositories\OvertimeRepository;
use app\HRD\Modules\Overtime\Services\OvertimeService;
use app\HRD\Modules\Workflow\Services\WorkflowServiceFactory;
use app\HRD\Support\JsonResponder;
use app\HRD\Support\TransactionManager;
use app\HRD\Contracts\HrAuthorizationException;

final class OvertimeController extends HrdController
{
    protected function pageDefinition():array{return ['title'=>'Lembur','view'=>'Pages.HRD.Overtime.Index','route'=>'HRD-Overtime','icon'=>'fa fa-business-time'];}
    protected function pagePayload(mixed $request,array $session):array{return ['overtime'=>$this->service()->status($this->actorId($session))];}
    public function StatusApi(mixed $request=null,mixed $session=null,mixed $blade=null):array{return (new JsonResponder())->success($this->service()->status($this->actorId($session)),'Data lembur berhasil dimuat.');}
    public function Submit(mixed $request=null,mixed $session=null,mixed $blade=null):array{$id=$this->service()->submit($this->actorId($session),$this->input($request));return (new JsonResponder())->success(['id'=>$id],'Pengajuan lembur dikirim untuk approval.');}
    public function Cancel(mixed $request=null,mixed $session=null,mixed $blade=null):array{$this->service()->cancel($this->actorId($session),(int)$this->value($request,'id'));return (new JsonResponder())->success(null,'Pengajuan lembur dibatalkan.');}

    public function Recap(mixed $request=null,mixed $session=null,mixed $blade=null):array
    {
        $this->requirePermission($session, 'hrd.overtime.manage');
        $month = $this->value($request, 'month') ?: date('Y-m');
        $db = DB::con();
        $query = "SELECT r.*, e.idAnggota as nopek, a.nama, c.eligible_minutes, c.amount
                  FROM hr_overtime_requests r
                  JOIN hr_employees e ON e.id = r.employee_id
                  JOIN anggota a ON a.idAnggota = e.idAnggota
                  LEFT JOIN hr_overtime_calculations c ON c.overtime_id = r.id
                  WHERE r.work_date LIKE ? AND r.status IN ('submitted','in_approval','approved','payroll_locked')
                  ORDER BY r.work_date DESC, r.id DESC";
        $records = $db->run($query, $month . '%');
        return [
            'view' => 'Pages.HRD.Overtime.Recap',
            'layout' => 'Layout.html',
            'data' => [
                'title' => 'Rekapan Lembur',
                'month' => $month,
                'records' => $records ?: []
            ]
        ];
    }

    public function Pdf(mixed $request=null,mixed $session=null,mixed $blade=null):array
    {
        $this->requirePermission($session, 'hrd.overtime.view');
        $id = (int)$this->value($request, 'id');
        $db = DB::con();
        $record = $db->run("SELECT r.*, e.idAnggota as nopek, a.nama, c.eligible_minutes, c.amount,
                            wd.code as definition_code,
                            (SELECT GROUP_CONCAT(CONCAT(d.decision, ' oleh ', wa.nama, ' pada ', d.decided_at) SEPARATOR '; ')
                             FROM hr_approval_decisions d
                             JOIN anggota wa ON wa.idAnggota = d.actor_id
                             WHERE d.request_id = r.approval_request_id) as approvals
                            FROM hr_overtime_requests r
                            JOIN hr_employees e ON e.id = r.employee_id
                            JOIN anggota a ON a.idAnggota = e.idAnggota
                            LEFT JOIN hr_overtime_calculations c ON c.overtime_id = r.id
                            LEFT JOIN hr_approval_requests ar ON ar.id = r.approval_request_id
                            LEFT JOIN hr_workflow_definitions wd ON wd.id = ar.definition_id
                            WHERE r.id = ? LIMIT 1", $id);

        if (!$record) {
            header("HTTP/1.0 404 Not Found");
            exit('Data lembur tidak ditemukan.');
        }

        return [
            'view' => 'Pages.HRD.Overtime.Pdf',
            'layout' => 'Layout.html',
            'data' => [
                'title' => 'Surat Perintah Kerja Lembur (SPKL)',
                'record' => is_array($record) ? $record[0] : $record
            ]
        ];
    }

    private function requirePermission($session, string $permission): void
    {
        $actorId = $this->actorId($session);
        $hasPermission = DB::con()->run(
            'SELECT 1 FROM hr_account_roles ar
             JOIN hr_role_permissions rp ON rp.role_id = ar.role_id
             JOIN hr_permissions p ON p.id = rp.permission_id
             WHERE ar.idAnggota = ? AND p.code = ? AND ar.effective_from <= CURRENT_DATE()
               AND (ar.effective_until IS NULL OR ar.effective_until >= CURRENT_DATE()) LIMIT 1',
            $actorId,
            $permission
        );
        if (!$hasPermission) {
            throw new HrAuthorizationException("Tidak memiliki akses untuk fitur ini ({$permission}).");
        }
    }

    private function service():OvertimeService{$db=DB::con();return new OvertimeService($db,new OvertimeRepository($db),new TransactionManager($db),WorkflowServiceFactory::make($db));}
}
