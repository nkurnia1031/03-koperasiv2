<?php

declare(strict_types=1);

namespace app\HRD\Modules\Overtime\Controllers;

use app\DB;
use app\HRD\Http\HrdController;
use app\HRD\Http\HrdResponse;
use app\HRD\Modules\Overtime\Repositories\OvertimeRepository;
use app\HRD\Modules\Overtime\Services\OvertimeExcelExportWorkbookBuilder;
use app\HRD\Modules\Overtime\Services\OvertimeService;
use app\HRD\Modules\Workflow\Services\WorkflowServiceFactory;
use app\HRD\Support\JsonResponder;
use app\HRD\Support\TransactionManager;
use app\HRD\Contracts\HrAuthorizationException;

final class OvertimeController extends HrdController
{
    protected function isEmployeeSelfServicePage(): bool{return true;}
    protected function pageDefinition():array{return ['title'=>'Lembur','view'=>'Pages.HRD.Overtime.Index','route'=>'HRD-Overtime','icon'=>'fa fa-business-time'];}
    protected function pagePayload(mixed $request,array $session):array{return ['overtime'=>$this->service()->status($this->actorId($session))];}
    public function StatusApi(mixed $request=null,mixed $session=null,mixed $blade=null):array{return (new JsonResponder())->success($this->service()->status($this->actorId($session)),'Data lembur berhasil dimuat.');}
    public function Submit(mixed $request=null,mixed $session=null,mixed $blade=null):array{$id=$this->service()->submit($this->actorId($session),$this->input($request));return (new JsonResponder())->success(['id'=>$id],'Pengajuan lembur dikirim untuk approval.');}
    public function Update(mixed $request=null,mixed $session=null,mixed $blade=null):array{$input=$this->input($request);$this->service()->update($this->actorId($session),(int)($input['request_id']??0),$input);return (new JsonResponder())->success(null,'Perubahan lembur berhasil disimpan.');}
    public function Cancel(mixed $request=null,mixed $session=null,mixed $blade=null):array{$this->service()->cancel($this->actorId($session),(int)$this->value($request,'id'));return (new JsonResponder())->success(null,'Pengajuan lembur dibatalkan.');}
    /** Compatibility response for old clients; no order is created anymore. */
    public function OrderRemoved(mixed $request=null,mixed $session=null,mixed $blade=null):array{throw new \app\HRD\Contracts\HrValidationException('Perintah lembur sudah dihapus. Pengajuan lembur langsung menggunakan tanggal, jam, dan justifikasi.');}
    public function UpdateLimit(mixed $request=null,mixed $session=null,mixed $blade=null):array
    {
        $this->requirePermission($session, 'hrd.overtime.rule.manage');
        $hours = (int)($this->value($request, 'maximum_hours') ?? 0);
        if ($hours < 1 || $hours > 200) {
            throw new \app\HRD\Contracts\HrValidationException('Batas lembur harus antara 1 sampai 200 jam per bulan.');
        }
        DB::con()->update('hr_overtime_rules', ['maximum_minutes_per_month' => $hours * 60], ['active' => 1]);
        return (new JsonResponder())->success(['maximum_hours' => $hours], 'Batas lembur bulanan berhasil diperbarui.');
    }

    public function Recap(mixed $request=null,mixed $session=null,mixed $blade=null):HrdResponse
    {
        $this->requirePermission($session, 'hrd.overtime.manage');
        $data = $this->service()->management($this->actorId($session), $this->input($request));
        return $this->renderCustomPage($blade, is_array($session) ? $session : [], [
            'view' => 'Pages.HRD.Overtime.Recap',
            'title' => 'Manajemen Lembur',
            'route' => 'HRD-Overtime-Management',
            'icon' => 'fa fa-clipboard-list',
        ], [
                'title' => 'Manajemen Lembur',
                'from' => $data['from'],
                'to' => $data['to'],
                'preset' => $data['preset'],
                'employee_ids' => $data['employee_ids'],
                'justification_codes' => $data['justification_codes'],
                'records' => $data['records'],
                'employees' => $data['employees'],
                'justifications' => $data['justifications'],
                'maximum_hours' => $data['maximum_hours'],
                'recap' => $data['recap'],
        ]);
    }

    public function ManagementEmployeeSummary(mixed $request=null,mixed $session=null,mixed $blade=null):array
    {
        $input = $this->input($request);
        $data = $this->service()->managementEmployeeSummary(
            $this->actorId($session),
            (int) ($input['employee_id'] ?? 0),
            (string) ($input['from'] ?? ''),
            (string) ($input['to'] ?? '')
        );
        return (new JsonResponder())->success($data, 'Ringkasan lembur karyawan berhasil dimuat.');
    }

    public function ManagementData(mixed $request=null,mixed $session=null,mixed $blade=null):array
    {
        return (new JsonResponder())->success(
            $this->service()->management($this->actorId($session), $this->input($request)),
            'Data manajemen lembur berhasil dimuat.'
        );
    }

    public function ManagementExcelExport(mixed $request=null,mixed $session=null,mixed $blade=null):HrdResponse
    {
        // The route guard and management service share the superadmin-aware permission gate.
        $data = $this->service()->management($this->actorId($session), $this->input($request));

        $employeesById = [];
        foreach ($data['employees'] as $employee) {
            $employeesById[(int) ($employee->id ?? 0)] = $employee;
        }
        $employeeLabels = [];
        foreach ($data['employee_ids'] as $employeeId) {
            $employee = $employeesById[(int) $employeeId] ?? null;
            if (!$employee) {
                $employeeLabels[] = 'ID ' . (int) $employeeId;
                continue;
            }
            $number = trim((string) ($employee->employee_number ?? ''));
            $employeeLabels[] = trim((string) ($employee->employee_name ?? '-'))
                . ($number !== '' ? ' (' . $number . ')' : '');
        }

        $justificationCatalog = [];
        foreach ($data['justifications'] as $justification) {
            $justificationCatalog[strtolower((string) ($justification->code ?? ''))] = (string) ($justification->label ?? '');
        }
        $selectedJustifications = array_map(
            static fn (string $code): string => $justificationCatalog[$code] ?? $code,
            $data['justification_codes']
        );

        $content = (new OvertimeExcelExportWorkbookBuilder())->build($data['records'], [
            'from' => $data['from'],
            'to' => $data['to'],
            'employees' => $employeeLabels,
            'justifications' => $selectedJustifications,
            'justification_catalog' => $justificationCatalog,
        ]);
        $filename = sprintf('rekap-lembur-%s-%s.xlsx', $data['from'], $data['to']);

        return HrdResponse::file(
            $content,
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            $filename
        );
    }

    public function JustificationSave(mixed $request=null,mixed $session=null,mixed $blade=null):array{$id=$this->service()->saveJustification($this->actorId($session),$this->input($request));return (new JsonResponder())->success(['id'=>$id],'Justifikasi lembur berhasil disimpan.');}
    public function JustificationToggle(mixed $request=null,mixed $session=null,mixed $blade=null):array{$input=$this->input($request);$active=filter_var($input['active']??false,FILTER_VALIDATE_BOOLEAN);$this->service()->toggleJustification($this->actorId($session),(int)($input['id']??0),$active);return (new JsonResponder())->success(null,'Status justifikasi berhasil diperbarui.');}
    public function JustificationDelete(mixed $request=null,mixed $session=null,mixed $blade=null):array{$this->service()->deleteJustification($this->actorId($session),(int)($this->value($request,'id')??0));return (new JsonResponder())->success(null,'Justifikasi lembur berhasil dihapus.');}
    public function ManagementDecide(mixed $request=null,mixed $session=null,mixed $blade=null):array{$input=$this->input($request);$this->service()->decideManagement($this->actorId($session),(int)($input['approval_request_id']??0),(string)($input['decision']??''),$input['note']??null);return (new JsonResponder())->success(null,'Validasi lembur berhasil disimpan.');}
    public function ManagementBulkDecide(mixed $request=null,mixed $session=null,mixed $blade=null):array{$input=$this->input($request);$ids=$input['approval_request_ids']??[];$ids=is_array($ids)?$ids:[$ids];$count=$this->service()->bulkDecideManagement($this->actorId($session),$ids,(string)($input['decision']??''),$input['note']??null);return (new JsonResponder())->success(['count'=>$count],$count.' pengajuan lembur berhasil divalidasi.');}

    public function Pdf(mixed $request=null,mixed $session=null,mixed $blade=null):HrdResponse
    {
        // The management table is also a valid document entry point. Keep the
        // original read-only route while allowing managers to open documents
        // without requiring a second, unrelated permission grant.
        $this->requireAnyPermission($session, ['hrd.overtime.view', 'hrd.overtime.manage']);
        $id = (int)$this->value($request, 'id');
        $db = DB::con();
        $record = $db->run("SELECT r.*, e.idAnggota as nopek, e.employee_number, a.nama, a.nomorPekerja,
                            c.eligible_minutes, c.amount, att.check_in_at, att.check_out_at,
                            dpt.name as department_name, pos.name as position_name, grd.name as grade_name,
                            ar.submitted_at as approval_submitted_at, ar.completed_at as approval_completed_at,
                            ar.current_sequence, ws.action_label as current_action_label,
                            ws.approver_role_code as current_approver_role_code, wd.code as definition_code,
                            COALESCE((SELECT SUM(COALESCE(c2.eligible_minutes, r2.actual_minutes, 0))
                                      FROM hr_overtime_requests r2
                                      LEFT JOIN hr_overtime_calculations c2 ON c2.overtime_id = r2.id
                                      WHERE r2.employee_id = r.employee_id
                                        AND r2.work_date BETWEEN DATE_FORMAT(r.work_date, '%Y-%m-01') AND r.work_date
                                        AND r2.status IN ('submitted', 'in_approval', 'approved', 'payroll_locked')), 0) as monthly_overtime_minutes,
                            (SELECT GROUP_CONCAT(CONCAT(d.decision, ' oleh ', COALESCE(wa.nama, CONCAT('ID ', d.actor_id)), ' pada ', d.decided_at) ORDER BY d.decided_at SEPARATOR '; ')
                             FROM hr_approval_decisions d
                             LEFT JOIN anggota wa ON wa.idAnggota = d.actor_id
                             WHERE d.request_id = r.approval_request_id) as approvals
                            FROM hr_overtime_requests r
                            JOIN hr_employees e ON e.id = r.employee_id
                            JOIN anggota a ON a.idAnggota = e.idAnggota
                            LEFT JOIN hr_overtime_calculations c ON c.overtime_id = r.id
                            LEFT JOIN hr_attendances att ON att.id = r.attendance_id
                            LEFT JOIN hr_approval_requests ar ON ar.id = r.approval_request_id
                            LEFT JOIN hr_workflow_definitions wd ON wd.id = ar.definition_id
                            LEFT JOIN hr_workflow_steps ws ON ws.definition_id = ar.definition_id AND ws.sequence_no = ar.current_sequence
                            LEFT JOIN hr_employee_assignments ea ON ea.id = (
                                SELECT ax.id FROM hr_employee_assignments ax
                                WHERE ax.employee_id = e.id AND ax.effective_from <= r.work_date
                                  AND (ax.effective_until IS NULL OR ax.effective_until >= r.work_date)
                                ORDER BY ax.effective_from DESC, ax.id DESC LIMIT 1
                            )
                            LEFT JOIN hr_departments dpt ON dpt.id = ea.department_id
                            LEFT JOIN hr_positions pos ON pos.id = ea.position_id
                            LEFT JOIN hr_grades grd ON grd.id = ea.grade_id
                            WHERE r.id = ? LIMIT 1", $id);

        if (!$record) {
            header("HTTP/1.0 404 Not Found");
            exit('Data lembur tidak ditemukan.');
        }

        $record = is_array($record) ? ($record[0] ?? null) : $record;
        if (!$record) {
            header("HTTP/1.0 404 Not Found");
            exit('Data lembur tidak ditemukan.');
        }
        $approvalDecisions = $db->run(
            'SELECT d.decision, d.note, d.decided_at, a.nama actor_name,
                    ws.action_label, ws.approver_role_code
             FROM hr_approval_decisions d
             LEFT JOIN anggota a ON a.idAnggota = d.actor_id
             LEFT JOIN hr_workflow_steps ws ON ws.id = d.step_id
             WHERE d.request_id = ?
             ORDER BY d.decided_at ASC, d.id ASC',
            (int) ($record->approval_request_id ?? 0)
        ) ?: [];
        $justifications = $db->run(
            'SELECT code, label, active FROM hr_overtime_justifications ORDER BY sort_order ASC, label ASC'
        ) ?: [];

        return $this->renderCustomPage($blade, is_array($session) ? $session : [], [
            'view' => 'Pages.HRD.Overtime.Pdf',
            'title' => 'Laporan Pengajuan Lembur',
            'route' => 'HRD-Overtime-Pdf',
            'icon' => 'fa fa-file-pdf',
        ], [
                'title' => 'Laporan Pengajuan Lembur',
                'record' => $record,
                'approvalDecisions' => $approvalDecisions,
                'justifications' => $justifications,
        ]);
    }

    private function requirePermission($session, string $permission): void
    {
        $this->requireAnyPermission($session, [$permission]);
    }

    /** @param list<string> $permissions */
    private function requireAnyPermission($session, array $permissions): void
    {
        $actorId = $this->actorId($session);
        $permissions = array_values(array_unique(array_filter(array_map('strval', $permissions))));
        if ($permissions === []) {
            throw new HrAuthorizationException('Tidak memiliki permission yang valid.');
        }
        $placeholders = implode(',', array_fill(0, count($permissions), '?'));
        $hasPermission = DB::con()->run(
            'SELECT 1 FROM hr_account_roles ar
             JOIN hr_role_permissions rp ON rp.role_id = ar.role_id
             JOIN hr_permissions p ON p.id = rp.permission_id
             WHERE ar.idAnggota = ? AND p.code IN (' . $placeholders . ') AND ar.effective_from <= CURRENT_DATE()
               AND (ar.effective_until IS NULL OR ar.effective_until >= CURRENT_DATE()) LIMIT 1',
            $actorId,
            ...$permissions
        );
        if (!$hasPermission) {
            throw new HrAuthorizationException('Tidak memiliki akses untuk fitur dokumen lembur.');
        }
    }

    private function service():OvertimeService{$db=DB::con();return new OvertimeService($db,new OvertimeRepository($db),new TransactionManager($db),WorkflowServiceFactory::make($db),null,new \app\HRD\Modules\Identity\Services\RbacPermissionGate($db));}
}
