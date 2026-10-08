<?php

declare(strict_types=1);

namespace app\HRD\Modules\ESS\Controllers;

use app\DB;
use app\HRD\Http\HrdController;
use app\HRD\Http\HrdResponse;
use app\HRD\Modules\ESS\Services\EmployeeDocumentService;
use app\HRD\Modules\ESS\Services\EmployeeProfileService;
use app\HRD\Modules\Identity\Repositories\IdentityRepository;
use app\HRD\Modules\Identity\Services\RbacPermissionGate;
use app\HRD\Modules\ESS\Repositories\EssRepository;
use app\HRD\Modules\ESS\Services\EmployeeSelfServiceFacade;
use app\HRD\Modules\Workflow\Repositories\WorkflowRepository;
use app\HRD\Support\JsonResponder;
use app\HRD\Support\CsrfGuard;
use app\HRD\Support\TransactionManager;

final class EssController extends HrdController
{
    protected function isEmployeeSelfServicePage(): bool
    {
        return true;
    }

    protected function pageDefinition(): array
    {
        return ['title' => 'Beranda Saya', 'view' => 'Pages.HRD.ESS.Index', 'route' => 'HRD-ESS', 'icon' => 'fa fa-home'];
    }

    protected function pagePayload(mixed $request, array $session): array
    {
        return ['ess' => $this->facade()->home($this->actorId($session))];
    }

    public function StatusApi(mixed $request = null, mixed $session = null, mixed $blade = null): array
    {
        return (new JsonResponder())->success(
            $this->facade()->home($this->actorId($session)),
            'Ringkasan beranda pribadi berhasil dimuat.'
        );
    }

    public function ProfilePage(mixed $request = null, mixed $session = null, mixed $blade = null): HrdResponse
    {
        $session = is_array($session) ? $session : $_SESSION;
        return $this->renderCustomPage($blade, $session, [
            'title' => 'Profil Saya', 'view' => 'Pages.HRD.ESS.Profile', 'route' => 'HRD-ESS-Profile', 'icon' => 'fa fa-user-circle',
        ], [
            'employee' => $this->profileService()->profile($this->actorId($session)),
            'csrf' => (new CsrfGuard())->token(),
        ]);
    }

    public function ProfileUpdate(mixed $request = null, mixed $session = null, mixed $blade = null): array
    {
        $employee = $this->profileService()->updateOwnProfile($this->actorId($session), $this->input($request));
        return (new JsonResponder())->success($employee, 'Profil pribadi berhasil diperbarui.');
    }

    public function DownloadsPage(mixed $request = null, mixed $session = null, mixed $blade = null): HrdResponse
    {
        $session = is_array($session) ? $session : $_SESSION;
        return $this->renderCustomPage($blade, $session, [
            'title' => 'Unduhan Saya', 'view' => 'Pages.HRD.ESS.Downloads', 'route' => 'HRD-ESS-Downloads', 'icon' => 'fa fa-download',
        ], ['documents' => $this->documentService()->ownDocuments($this->actorId($session))]);
    }

    public function DocumentDownload(mixed $request = null, mixed $session = null, mixed $blade = null): HrdResponse
    {
        $file = $this->documentService()->downloadOwn($this->actorId($session), (int) ($this->value($request, 'id') ?? 0));
        return HrdResponse::file($file['content'], $file['mime'], $file['filename']);
    }

    public function DocumentsAdminPage(mixed $request = null, mixed $session = null, mixed $blade = null): HrdResponse
    {
        $session = is_array($session) ? $session : $_SESSION;
        $actorId = $this->actorId($session);
        return $this->renderCustomPage($blade, $session, [
            'title' => 'Dokumen Karyawan', 'view' => 'Pages.HRD.ESS.DocumentsAdmin', 'route' => 'HRD-ESS-Documents-Admin', 'icon' => 'fa fa-file-upload',
        ], [
            'employees' => (new IdentityRepository(DB::con()))->listEmployees(),
            'documents' => $this->documentService()->managementDocuments($actorId),
            'maxUploadBytes' => $this->documentService()->maxUploadBytes(),
            'csrf' => (new CsrfGuard())->token(),
        ]);
    }

    public function DocumentUpload(mixed $request = null, mixed $session = null, mixed $blade = null): array
    {
        $input = $this->input($request);
        $id = $this->documentService()->upload(
            $this->actorId($session),
            (int) ($input['employee_id'] ?? 0),
            is_array($_FILES['document'] ?? null) ? $_FILES['document'] : []
        );
        return (new JsonResponder())->success(['id' => $id], 'Dokumen berhasil diunggah dan hanya dapat diakses karyawan terpilih.');
    }

    public function DocumentArchive(mixed $request = null, mixed $session = null, mixed $blade = null): array
    {
        $this->documentService()->archive($this->actorId($session), (int) ($this->value($request, 'id') ?? 0));
        return (new JsonResponder())->success(null, 'Dokumen diarsipkan dan akses unduh dicabut.');
    }

    public function ManagementDocumentDownload(mixed $request = null, mixed $session = null, mixed $blade = null): HrdResponse
    {
        $file = $this->documentService()->downloadForManagement($this->actorId($session), (int) ($this->value($request, 'id') ?? 0));
        return HrdResponse::file($file['content'], $file['mime'], $file['filename']);
    }

    private function facade(): EmployeeSelfServiceFacade
    {
        $db = DB::con();
        return new EmployeeSelfServiceFacade(new EssRepository($db), new WorkflowRepository($db));
    }

    private function profileService(): EmployeeProfileService
    {
        $db = DB::con();
        return new EmployeeProfileService($db, new EssRepository($db), new TransactionManager($db), new RbacPermissionGate($db));
    }

    private function documentService(): EmployeeDocumentService
    {
        $db = DB::con();
        return new EmployeeDocumentService($db, new EssRepository($db), new TransactionManager($db), new RbacPermissionGate($db));
    }
}
