<?php

declare(strict_types=1);

namespace app\HRD\Modules\MasterData\Controllers;

use app\DB;
use app\HRD\Modules\MasterData\Repositories\MasterDataRepository;
use app\HRD\Modules\MasterData\Services\AssignmentService;
use app\HRD\Modules\MasterData\Services\OrganizationService;
use app\HRD\Support\JsonResponder;
use app\HRD\Support\TransactionManager;
use Throwable;

final class MasterDataController
{
    public function index(mixed $request=null, mixed $session=null, mixed $blade=null): array
    {
        try { $repo = new MasterDataRepository(DB::con()); return (new JsonResponder())->success(['employees'=>$repo->listEmployees(), 'lookups'=>$repo->listLookups()], 'Master karyawan berhasil dimuat.'); }
        catch (Throwable $e) { return (new JsonResponder())->failure($e, 'Master karyawan belum dapat dimuat.'); }
    }

    public function department(mixed $request=null, mixed $session=null, mixed $blade=null): array
    {
        try { $db=DB::con(); $id=(new OrganizationService($db,new TransactionManager($db)))->createDepartment($this->input($request),$this->actor($session)); return (new JsonResponder())->success(['id'=>$id],'Departemen berhasil dibuat.'); }
        catch (Throwable $e) { return (new JsonResponder())->failure($e,'Departemen belum dapat disimpan.'); }
    }

    public function assignment(mixed $request=null, mixed $session=null, mixed $blade=null): array
    {
        try { $db=DB::con(); $id=(new AssignmentService($db,new TransactionManager($db)))->assign($this->input($request),$this->actor($session)); return (new JsonResponder())->success(['id'=>$id],'Assignment berhasil disimpan.'); }
        catch (Throwable $e) { return (new JsonResponder())->failure($e,'Assignment belum dapat disimpan.'); }
    }

    public function archive(mixed $request=null, mixed $session=null, mixed $blade=null): array
    {
        try { $input=$this->input($request); $table=(string)($input['table']??''); $allowed=['hr_departments','hr_positions','hr_grades','hr_work_locations','hr_work_schedules']; if(!in_array($table,$allowed,true)) throw new \InvalidArgumentException('Master tidak valid.'); DB::con()->update($table,['active'=>0,'deleted_at'=>date('Y-m-d H:i:s')],['id'=>(int)($input['id']??0)]); return (new JsonResponder())->success(null,'Master berhasil diarsipkan.'); }
        catch (Throwable $e) { return (new JsonResponder())->failure($e,'Master belum dapat diarsipkan.'); }
    }

    private function input(mixed $request): array { if(is_array($request)) return $request; return is_object($request)&&isset($request->input)?(array)$request->input:[]; }
    private function actor(mixed $session): int { return (int)(is_array($session)?($session['admin']->idAnggota??0):($_SESSION['admin']->idAnggota??0)); }
}
