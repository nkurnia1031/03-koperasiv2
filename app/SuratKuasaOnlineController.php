<?php

namespace app;

use app\Access\AccessPermissionGate;
use app\Model\AnggotaNew;
use app\Model\Rekening;
use app\Model\SuratKuasaOnline;
use app\Cooperative\SuratKuasa\SuratKuasaService;
use app\Cooperative\SuratKuasa\SuratKuasaPdfService;
use app\Cooperative\SuratKuasa\SuratKuasaSnapshotImage;
use app\Cooperative\Data\CooperativeDataPolicy;
use app\HRD\Http\HrdResponse;
use app\HRD\Http\RequestNormalizer;
use app\HRD\Support\CsrfGuard;
use app\HRD\Support\SessionAdmin;
use InvalidArgumentException;
use RuntimeException;
use Throwable;

use app\Fungsi;
use app\DB;
use \ParagonIE\EasyDB\EasyStatement;
use Box\Spout\Common\Entity\Row;
use Box\Spout\Common\Entity\Style\Border;
use Box\Spout\Common\Entity\Style\CellAlignment;
use Box\Spout\Writer\Common\Creator\Style\BorderBuilder;
use Box\Spout\Common\Entity\Style\Color;
use Box\Spout\Writer\Common\Creator\Style\StyleBuilder;
use Box\Spout\Writer\Common\Creator\WriterEntityFactory;


class SuratKuasaOnlineController extends Controller
{
    public function __construct()
    {

        $this->judul = "Surat Kuasa Online";
        $this->allowedWhere = [];
        $this->selectFilter = [];
        $this->fulltext = '';
        $this->mainModel = 'app\Model\SuratKuasaOnline';
        $this->hapusHuruf = [];
        $this->formatUang = [];
        $this->except = ['idSuratKuasa'];
        $this->exceptExcel = ['ttd'];
        $this->tambahan = [
            // 'fieldsAnggota' => ['jabatan', 'alamat', 'ttd', 'nama', 'anjuran'],
            // 'fieldsPengurus' => ['tanggapan', 'ttdPengurus'],

        ];


        $this->Link = 'SuratKuasaOnline';
        $this->files = ['img'];
        $this->SortBy = 'urutan';
        $this->selectWhere = [];
    }
    public function Index($Request, $Session, $blade)
    {
        $isAdmin = $this->hasPermission($Session, 'coop.proxy.manage');
        $data = [
            'judul' => $this->judul,
            'induk' => '',
            'path' => "Pages.$this->Link.Index",
            'link' => $this->Link,
            'icon' => 'fas fa-fw fa-home',

        ];
        if ($isAdmin) {
            $data['path'] = "Pages.$this->Link.Admin";
            $data['csrf'] = (new CsrfGuard())->token();
        } else {
            $data['path'] = "Pages.$this->Link.Member";
            $data['csrf'] = (new CsrfGuard())->token();
        }


        $viewData = [
            'data' => $data,
            'Request' => $Request,
            'Session' => $Session,
            'csrf' => $data['csrf'] ?? '',
        ];
        if ($isAdmin) {
            $service = $this->suratKuasaService();
            $viewData['defaultLetterTitle'] = $service->defaultLetterTitle();
            $viewData['defaultLetterBody'] = $service->defaultLetterBody();
        }

        return $blade->run($data['path'], $viewData);
    }

    public function AdminCampaignsApi($Request, $Session, $blade): void
    {
        if (strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET')) !== 'GET') {
            $this->respondAdminJson(['status' => false, 'message' => 'Method request tidak diizinkan.', 'data' => null], 405);
            return;
        }

        try {
            $campaigns = $this->suratKuasaService()->campaignsForAdmin();
            $this->respondAdminJson([
                'status' => true,
                'message' => 'Campaign Surat Kuasa berhasil dimuat.',
                'data' => ['campaigns' => $campaigns],
            ]);
        } catch (Throwable) {
            $this->respondAdminJson(['status' => false, 'message' => 'Campaign belum dapat dimuat. Coba lagi nanti.', 'data' => null], 500);
        }
    }

    public function AdminCampaignsWrite($Request, $Session, $blade): void
    {
        $actorId = $this->actorId($Session);
        if (strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET')) !== 'POST') {
            $this->respondAdminJson(['status' => false, 'message' => 'Method request tidak diizinkan.', 'data' => null], 405);
            return;
        }

        $normalizer = new RequestNormalizer();
        $input = $normalizer->input($Request);
        try {
            $service = $this->suratKuasaService();
            $action = strtolower(trim((string) ($input['action'] ?? '')));
            $campaignId = filter_var($input['campaign_id'] ?? null, FILTER_VALIDATE_INT);
            $result = match ($action) {
                'create' => ['campaign_id' => $service->createCampaign(
                    (int) ($input['meeting_type_id'] ?? 0),
                    (int) ($input['campaign_year'] ?? 0),
                    (string) ($input['letter_title'] ?? $service->defaultLetterTitle()),
                    (string) ($input['letter_body'] ?? $service->defaultLetterBody()),
                    $actorId
                )],
                'update' => $this->updateCampaignFromInput($service, $campaignId, $input, $actorId),
                'archive' => $this->archiveCampaignFromInput($service, $campaignId, $actorId),
                'delete' => $this->deleteCampaignFromInput($service, $campaignId),
                default => throw new InvalidArgumentException('Pilih aksi campaign yang valid.'),
            };

            $message = match ($action) {
                'create' => 'Campaign berhasil dibuat dan cohort anggota telah dibekukan.',
                'update' => 'Campaign berhasil diperbarui. Persetujuan lama tetap berlaku dan dapat dilihat di riwayat.',
                'archive' => 'Campaign berhasil diarsipkan. Cohort dan bukti persetujuan tetap disimpan.',
                'delete' => 'Campaign tanpa persetujuan berhasil dihapus.',
                default => 'Campaign berhasil diperbarui.',
            };
            $this->respondAdminJson(['status' => true, 'message' => $message, 'data' => $result]);
        } catch (Throwable $exception) {
            $this->respondAdminFailure($exception);
        }
    }

    public function AdminMeetingTypesApi($Request, $Session, $blade): void
    {
        if (strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET')) !== 'GET') {
            $this->respondAdminJson(['status' => false, 'message' => 'Method request tidak diizinkan.', 'data' => null], 405);
            return;
        }

        try {
            $this->respondAdminJson([
                'status' => true,
                'message' => 'Jenis rapat berhasil dimuat.',
                'data' => ['meeting_types' => $this->suratKuasaService()->meetingTypes(true)],
            ]);
        } catch (Throwable) {
            $this->respondAdminJson(['status' => false, 'message' => 'Jenis rapat belum dapat dimuat. Coba lagi nanti.', 'data' => null], 500);
        }
    }

    public function AdminMeetingTypesWrite($Request, $Session, $blade): void
    {
        $actorId = $this->actorId($Session);
        if (strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET')) !== 'POST') {
            $this->respondAdminJson(['status' => false, 'message' => 'Method request tidak diizinkan.', 'data' => null], 405);
            return;
        }

        $normalizer = new RequestNormalizer();
        $input = $normalizer->input($Request);
        $meetingTypeId = filter_var($input['meeting_type_id'] ?? null, FILTER_VALIDATE_INT);
        try {
            $service = $this->suratKuasaService();
            $action = strtolower(trim((string) ($input['action'] ?? '')));
            $result = match ($action) {
                'create' => ['meeting_type_id' => $service->createMeetingType((string) ($input['name'] ?? ''), $actorId)],
                'update' => $this->updateMeetingTypeFromInput($service, $meetingTypeId, $input, $actorId),
                'archive' => $this->archiveMeetingTypeFromInput($service, $meetingTypeId, $actorId),
                'delete' => $this->deleteMeetingTypeFromInput($service, $meetingTypeId),
                default => throw new InvalidArgumentException('Pilih aksi jenis rapat yang valid.'),
            };
            $message = match ($action) {
                'create' => 'Jenis rapat berhasil disimpan.',
                'update' => 'Jenis rapat berhasil diperbarui.',
                'archive' => 'Jenis rapat berhasil diarsipkan dan tetap tersedia pada riwayat.',
                'delete' => 'Jenis rapat yang belum dipakai berhasil dihapus.',
                default => 'Jenis rapat berhasil diperbarui.',
            };
            $this->respondAdminJson(['status' => true, 'message' => $message, 'data' => $result]);
        } catch (Throwable $exception) {
            $this->respondAdminFailure($exception);
        }
    }

    public function AdminAuditApi($Request, $Session, $blade): void
    {
        if (strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET')) !== 'GET') {
            $this->respondAdminJson(['status' => false, 'message' => 'Method request tidak diizinkan.', 'data' => null], 405);
            return;
        }

        $input = (new RequestNormalizer())->input($Request);
        $campaignId = filter_var($input['campaign_id'] ?? null, FILTER_VALIDATE_INT);
        if ($campaignId === false || $campaignId <= 0) {
            $this->respondAdminJson(['status' => false, 'message' => 'Campaign tidak ditemukan.', 'data' => null], 404);
            return;
        }
        try {
            $this->respondAdminJson([
                'status' => true,
                'message' => 'Riwayat campaign berhasil dimuat.',
                'data' => ['history' => $this->suratKuasaService()->historyForAdmin((int) $campaignId)],
            ]);
        } catch (Throwable $exception) {
            $this->respondAdminFailure($exception);
        }
    }

    public function AdminApprovalsApi($Request, $Session, $blade): void
    {
        if (strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET')) !== 'GET') {
            $this->respondAdminJson(['status' => false, 'message' => 'Method request tidak diizinkan.', 'data' => null], 405);
            return;
        }

        $input = (new RequestNormalizer())->input($Request);
        $campaignId = filter_var($input['campaign_id'] ?? null, FILTER_VALIDATE_INT);
        if ($campaignId === false || $campaignId <= 0) {
            $this->respondAdminJson(['status' => false, 'message' => 'Campaign tidak ditemukan.', 'data' => null], 404);
            return;
        }

        try {
            $approvals = $this->suratKuasaService()->approvedMembersForAdmin((int) $campaignId);
            $this->respondAdminJson([
                'status' => true,
                'message' => 'Daftar anggota yang menyetujui berhasil dimuat.',
                'data' => ['approvals' => $approvals],
            ]);
        } catch (\OutOfBoundsException $exception) {
            $this->respondAdminJson(['status' => false, 'message' => $exception->getMessage(), 'data' => null], 404);
        } catch (Throwable $exception) {
            $this->respondAdminFailure($exception);
        }
    }

    public function AdminApprovalRevoke($Request, $Session, $blade): void
    {
        if (strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET')) !== 'POST') {
            $this->respondAdminJson(['status' => false, 'message' => 'Method request tidak diizinkan.', 'data' => null], 405);
            return;
        }

        $input = (new RequestNormalizer())->input($Request);
        try {
            $revocation = $this->suratKuasaService()->revokeApproval(
                $this->positiveId($input['campaign_id'] ?? null, 'Campaign'),
                $this->positiveId($input['approval_id'] ?? null, 'Persetujuan'),
                $this->actorId($Session),
                (string) ($input['reason'] ?? '')
            );
            $this->respondAdminJson([
                'status' => true,
                'message' => 'Persetujuan dicabut. Anggota kembali berstatus menunggu; bukti lama dan nomor surat tetap tersimpan di riwayat.',
                'data' => ['revocation' => $revocation],
            ]);
        } catch (Throwable $exception) {
            $this->respondAdminFailure($exception);
        }
    }

    public function AdminApprovalPrint($Request, $Session, $blade)
    {
        if (strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET')) !== 'GET') {
            http_response_code(405);
            header('Content-Type: text/plain; charset=utf-8');
            return 'Method request tidak diizinkan.';
        }

        $input = (new RequestNormalizer())->input($Request);
        $approvalId = filter_var($input['approval_id'] ?? null, FILTER_VALIDATE_INT);
        if ($approvalId === false || $approvalId <= 0) {
            http_response_code(404);

            return $blade->run('Pages.SuratKuasaOnline.AdminPrint', [
                'letter' => null,
                'errorMessage' => 'Persetujuan surat tidak ditemukan.',
            ]);
        }

        try {
            $letter = $this->suratKuasaService()->approvedLetterForAdmin((int) $approvalId);
            $letter['signature'] = SuratKuasaSnapshotImage::normalizeOptional((string) $letter['signature'], dirname(__DIR__));
            $letter['letterhead']['left_logo'] = SuratKuasaSnapshotImage::normalizeOptional((string) $letter['letterhead']['left_logo'], dirname(__DIR__));
            $letter['letterhead']['right_logo'] = SuratKuasaSnapshotImage::normalizeOptional((string) $letter['letterhead']['right_logo'], dirname(__DIR__));

            return $blade->run('Pages.SuratKuasaOnline.AdminPrint', [
                'letter' => $letter,
                'errorMessage' => '',
            ]);
        } catch (\OutOfBoundsException $exception) {
            http_response_code(404);
            return $blade->run('Pages.SuratKuasaOnline.AdminPrint', [
                'letter' => null,
                'errorMessage' => $exception->getMessage(),
            ]);
        } catch (\UnexpectedValueException $exception) {
            http_response_code(409);
            return $blade->run('Pages.SuratKuasaOnline.AdminPrint', [
                'letter' => null,
                'errorMessage' => $exception->getMessage(),
            ]);
        } catch (Throwable) {
            http_response_code(500);
            return $blade->run('Pages.SuratKuasaOnline.AdminPrint', [
                'letter' => null,
                'errorMessage' => 'Surat belum dapat dimuat untuk dicetak. Coba lagi nanti.',
            ]);
        }
    }

    public function AdminApprovalPdf($Request, $Session, $blade): HrdResponse
    {
        if (strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET')) !== 'GET') {
            return HrdResponse::html('Method request tidak diizinkan.', 405);
        }

        $input = (new RequestNormalizer())->input($Request);
        $approvalId = filter_var($input['approval_id'] ?? null, FILTER_VALIDATE_INT);
        if ($approvalId === false || $approvalId <= 0) {
            return HrdResponse::html('Persetujuan surat tidak ditemukan.', 404);
        }

        try {
            $letter = $this->suratKuasaService()->approvedLetterForAdmin((int) $approvalId);
            return (new SuratKuasaPdfService())->download($letter);
        } catch (\OutOfBoundsException) {
            return HrdResponse::html('Persetujuan surat tidak ditemukan.', 404);
        } catch (\UnexpectedValueException $exception) {
            return HrdResponse::html($exception->getMessage(), 409);
        } catch (Throwable) {
            return HrdResponse::html('Surat belum dapat diunduh. Coba lagi nanti.', 500);
        }
    }

    public function MemberCampaignsApi($Request, $Session, $blade): void
    {
        $memberId = $this->memberActorId($Session);
        if ($memberId === null) {
            $this->respondMemberJson(['status' => false, 'message' => 'Akses anggota tidak tersedia.', 'data' => null], 403);
            return;
        }
        if (strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET')) !== 'GET') {
            $this->respondMemberJson(['status' => false, 'message' => 'Method request tidak diizinkan.', 'data' => null], 405);
            return;
        }

        try {
            $service = $this->suratKuasaService();
            $campaigns = $service->campaignsForMember($memberId);
            foreach ($campaigns as $campaign) {
                $campaign->document_snapshot = $this->decodeSnapshot($campaign->document_snapshot ?? null);
                $campaign->member_snapshot = $this->decodeSnapshot($campaign->member_snapshot ?? null);
            }
            $this->respondMemberJson([
                'status' => true,
                'message' => 'Surat kuasa anggota berhasil dimuat.',
                'data' => [
                    'campaigns' => $campaigns,
                    'identity' => $service->memberIdentity($memberId),
                ],
            ]);
        } catch (Throwable) {
            $this->respondMemberJson(['status' => false, 'message' => 'Daftar surat kuasa belum dapat dimuat. Coba lagi nanti.', 'data' => null], 500);
        }
    }

    public function MemberHistoryApi($Request, $Session, $blade): void
    {
        $memberId = $this->memberActorId($Session);
        if ($memberId === null) {
            $this->respondMemberJson(['status' => false, 'message' => 'Akses anggota tidak tersedia.', 'data' => null], 403);
            return;
        }
        if (strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET')) !== 'GET') {
            $this->respondMemberJson(['status' => false, 'message' => 'Method request tidak diizinkan.', 'data' => null], 405);
            return;
        }

        $input = (new RequestNormalizer())->input($Request);
        $campaignId = filter_var($input['campaign_id'] ?? null, FILTER_VALIDATE_INT);
        if ($campaignId === false || $campaignId <= 0) {
            $this->respondMemberJson(['status' => false, 'message' => 'Campaign tidak ditemukan.', 'data' => null], 404);
            return;
        }

        try {
            $service = $this->suratKuasaService();
            $history = $service->historyForMember((int) $campaignId, $memberId);
            $this->respondMemberJson([
                'status' => true,
                'message' => 'Riwayat campaign berhasil dimuat.',
                'data' => [
                    'history' => $history,
                    'objection_note' => $service->objectionNoteForMember((int) $campaignId, $memberId),
                ],
            ]);
        } catch (Throwable $exception) {
            $this->respondMemberFailure($exception);
        }
    }

    public function MemberApprove($Request, $Session, $blade): void
    {
        $memberId = $this->memberActorId($Session);
        if ($memberId === null) {
            $this->respondMemberJson(['status' => false, 'message' => 'Akses anggota tidak tersedia.', 'data' => null], 403);
            return;
        }
        if (strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET')) !== 'POST') {
            $this->respondMemberJson(['status' => false, 'message' => 'Method request tidak diizinkan.', 'data' => null], 405);
            return;
        }

        $normalizer = new RequestNormalizer();
        $input = $normalizer->input($Request);
        if (($input['consent'] ?? '') !== '1') {
            $this->respondMemberJson(['status' => false, 'message' => 'Centang persetujuan setelah membaca surat.', 'data' => null], 422);
            return;
        }

        $campaignId = filter_var($input['campaign_id'] ?? null, FILTER_VALIDATE_INT);
        if ($campaignId === false || $campaignId <= 0) {
            $this->respondMemberJson(['status' => false, 'message' => 'Campaign tidak ditemukan.', 'data' => null], 404);
            return;
        }

        try {
            $approval = $this->suratKuasaService()->approveCampaign((int) $campaignId, $memberId, $memberId);
            $this->respondMemberJson([
                'status' => true,
                'message' => 'Persetujuan tersimpan. Nomor surat kuasa Anda: ' . $approval['approval_no'],
                'data' => $approval,
            ]);
        } catch (Throwable $exception) {
            $this->respondMemberFailure($exception);
        }
    }

    public function CRUD($Request, $Session, $blade)
    {
        $method = strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'));
        if (in_array($method, ['POST', 'PUT', 'PATCH', 'DELETE'], true)) {
            $this->respondAdminJson([
                'status' => false,
                'message' => 'Penulisan melalui alur surat kuasa lama sudah dinonaktifkan. Gunakan campaign Surat Kuasa Online untuk persetujuan per rapat dan tahun.',
                'data' => null,
                'errors' => ['legacy_write_disabled'],
            ], 410);
            return;
        }

        parent::CRUD($Request, $Session, $blade);
    }
    public function prepareFilter($fields, $db, $tb)
    {

        $allowedWhere = ['jk', 'kecamatan', 'kelurahan', 'level', 'kota'];

        $data['filter'] = $fields->only($allowedWhere)->toArray();
        $data['select'] = ['jk', 'kecamatan', 'kelurahan', 'level', 'kota'];
        $data['filter'] = serialize($data['filter']);
        $data['filter'] = unserialize($data['filter']);
        if ($this->hasPermission(is_array($_SESSION ?? null) ? $_SESSION : [], 'coop.proxy.manage')) {
            foreach ($data['select'] as $k) {
                if (isset($data['filter'][$k])) {

                    $data['filter'][$k]->type = 'select';
                    $data['filter'][$k]->isi = $db->run("SELECT DISTINCT $k FROM $tb WHERE noAnggota IS NOT NULL AND noAnggota <> '' AND level!='Admin' AND level!='Management' ORDER BY $k ASC");
                    // $data['filter'][$k]->isi = $db->run("SELECT DISTINCT $k FROM  $tb  ORDER BY $k ASC");
                    $data['filter'][$k]->isi = collect($data['filter'][$k]->isi)->pluck($k)->toArray();
                }
            }
        }

        return $data['filter'];
    }
    public function IndexApi($Request, $Session, $blade)
    {
        $data['request'] = [
            'q' => '',
            'SortBy' => 'noAnggota',
            'SortWith' => 'DESC',
            'limit' => '500',
            'verif' => true
        ];
        $data['data'] = new AnggotaNew;
        $data['data']->fields = collect($data['data']->fields)->except([$data['data']->primary, 'idAnggotaNew']);

        if (!empty($Request)) {
            $data['request'] = (array) $Request;
        }
        $allowedSortOrders = ['ASC', 'DESC'];
        if (!in_array($data['request']['SortWith'], $allowedSortOrders)) {
            $data['request']['SortWith'] = 'DESC';
        }

        $data['filter'] = $this->prepareFilter($data['data']->fields, $data['data']->getDB(), $data['data']->getTable());


        $where = EasyStatement::open()->setEmptyInStatementsAllowed(true);
        $AfterWhere = EasyStatement::open()->setEmptyInStatementsAllowed(true);
        if (!empty($data['request']['q'])) {
            $where->with(" MATCH(`nama`, `namaKartu`, `noKTP`, `alamat`, `noTelepon`, `email`, `namaAhliWaris`, `npwp`, `unit`, `nomorPekerja`) AGAINST (? IN BOOLEAN MODE)", $data['request']['q']);
        }
        foreach ($data['filter'] as $k) {
            if (!empty($data['request'][$k->name])) {
                switch ($k->type) {
                    case 'date':
                        $data['request'][$k->name] = explode(' - ', $data['request'][$k->name]);
                        $data['request'][$k->name][0] = date_create($data['request'][$k->name][0])->format('Y-m-d');
                        $data['request'][$k->name][1] = date_create($data['request'][$k->name][1])->format('Y-m-d');
                        $where->with($k->name . ' BETWEEN ? and ?', $data['request'][$k->name][0], $data['request'][$k->name][1]);
                        break;

                    default:
                        $where->in($k->name . ' IN (?*)', $data['request'][$k->name]);
                        break;
                }
            }
        }
        $where->with(" noAnggota IS NOT NULL and noAnggota <> '' and level!='Admin' and level!='Management' ");
        $AfterWhere->with("ORDER BY {$data['data']->getDB()->escapeIdentifier($data['request']['SortBy'])} {$data['request']['SortWith']} limit ?", $data['request']['limit']);
        $idNot = AnggotaNew::getBelumVerif()->pluck('idAnggota')->toArray();
        if (!empty($idNot)) {
            $where->in('idAnggota Not IN (?*)', $idNot);
        }

        $idSurat = SuratKuasaOnline::getIds();
        $where->in('idAnggota IN (?*)', $idSurat);

        $actorId = $this->actorId(is_array($Session) ? $Session : []);
        $permissionGate = new AccessPermissionGate(DB::con());
        if (!CooperativeDataPolicy::canViewAllProxyRecords($permissionGate, $actorId)) {
            $where->with('idAnggota = ?', $actorId);
        }


        $data['data']->setStatement($where);
        $data['data']->setStatementAfter($AfterWhere);
        $data['data']->all();
        $data['data']->WithSurat();


        $data['data']->data = $data['data']->data->values();

        // Password tidak pernah menjadi bagian dari payload administrasi surat.
        // `fields` saja tidak cukup karena ModelNew juga mengirim properti row.
        $data['data']->data = $data['data']->data->map(static function ($item) {
            if (is_array($item)) {
                unset($item['password']);
            } elseif (is_object($item)) {
                unset($item->password);
            }
            return $item;
        });



        $data['filter'] = array_values($data['filter']);
        $data['data']->fields = $data['data']->fields->except(['password']);
        $out = [
            'fields' => $data['data']->fields->values(),
            'data' => $data['data']->data,
            'filter' => $data['filter'],
            'primary' => $data['data']->primary,
            'request' => $data['request'],
        ];
        if ($GLOBALS['hal'] == 'SuratKuasaOnline-XLSX') {
            $this->exportXKSX($out);
            die();
        }
        if ($GLOBALS['hal'] == 'SuratKuasaOnline-Cetak') {
            $this->Cetak($out, $blade);
            die();
        }
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode([
            'status' => true,
            'message' => 'Data Surat Kuasa berhasil dimuat.',
            'data' => $out,
            'errors' => [],
        ]);
    }

    private function updateCampaignFromInput(SuratKuasaService $service, mixed $campaignId, array $input, int $actorId): array
    {
        $service->updateCampaign($this->positiveId($campaignId, 'Campaign'), [
            'meeting_type_id' => $input['meeting_type_id'] ?? null,
            'campaign_year' => $input['campaign_year'] ?? null,
            'letter_title' => $input['letter_title'] ?? null,
            'letter_body' => $input['letter_body'] ?? null,
        ], $actorId);

        return ['campaign_id' => (int) $campaignId];
    }

    private function archiveCampaignFromInput(SuratKuasaService $service, mixed $campaignId, int $actorId): array
    {
        $id = $this->positiveId($campaignId, 'Campaign');
        $service->archiveCampaign($id, $actorId);

        return ['campaign_id' => $id];
    }

    private function deleteCampaignFromInput(SuratKuasaService $service, mixed $campaignId): array
    {
        $id = $this->positiveId($campaignId, 'Campaign');
        $service->deleteCampaignWithoutApprovals($id);

        return ['campaign_id' => $id];
    }

    private function updateMeetingTypeFromInput(SuratKuasaService $service, mixed $meetingTypeId, array $input, int $actorId): array
    {
        $id = $this->positiveId($meetingTypeId, 'Jenis rapat');
        $service->updateUnusedMeetingType($id, (string) ($input['name'] ?? ''), $actorId);

        return ['meeting_type_id' => $id];
    }

    private function archiveMeetingTypeFromInput(SuratKuasaService $service, mixed $meetingTypeId, int $actorId): array
    {
        $id = $this->positiveId($meetingTypeId, 'Jenis rapat');
        $service->archiveMeetingType($id, $actorId);

        return ['meeting_type_id' => $id];
    }

    private function deleteMeetingTypeFromInput(SuratKuasaService $service, mixed $meetingTypeId): array
    {
        $id = $this->positiveId($meetingTypeId, 'Jenis rapat');
        $service->deleteUnusedMeetingType($id);

        return ['meeting_type_id' => $id];
    }

    private function positiveId(mixed $value, string $label): int
    {
        $id = filter_var($value, FILTER_VALIDATE_INT);
        if ($id === false || $id <= 0) {
            throw new InvalidArgumentException("{$label} tidak valid.");
        }

        return (int) $id;
    }

    private function memberActorId(array $Session): ?int
    {
        $actorId = $this->actorId($Session);
        if ($actorId <= 0) {
            return null;
        }
        if ($this->hasPermission($Session, 'coop.proxy.view.all') || $this->hasPermission($Session, 'coop.proxy.manage')) {
            return null;
        }
        return $actorId;
    }

    /** @return array<string, mixed> */
    private function decodeSnapshot(mixed $value): array
    {
        if (!is_string($value) || trim($value) === '') {
            return [];
        }
        try {
            $snapshot = json_decode($value, true, 512, JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            return [];
        }

        return is_array($snapshot) ? $snapshot : [];
    }

    private function actorId(array $Session): int
    {
        $actor = SessionAdmin::fromSession($Session);
        if (!SessionAdmin::hasAccountId($actor)) {
            return 0;
        }
        return max(0, (int) ($actor->idAnggota ?? 0));
    }

    private function hasPermission(array $Session, string $permission): bool
    {
        $admin = SessionAdmin::fromSession($Session);
        if (!SessionAdmin::hasAccountId($admin)) {
            return false;
        }

        $actorId = $this->actorId($Session);
        return (new AccessPermissionGate(DB::con()))->allows($actorId, $permission);
    }

    private function respondMemberFailure(Throwable $exception): void
    {
        $status = 500;
        $message = 'Permintaan surat kuasa belum dapat diproses. Coba lagi nanti.';
        if ($exception instanceof InvalidArgumentException) {
            $status = 422;
            $message = $exception->getMessage();
        } elseif ($exception instanceof \PDOException) {
            $status = (string) $exception->getCode() === '23000' ? 409 : 500;
            if ($status === 409) {
                $message = 'Persetujuan campaign ini sudah tersimpan.';
            }
        } elseif ($exception instanceof RuntimeException) {
            $detail = strtolower($exception->getMessage());
            $status = str_contains($detail, 'tidak ditemukan')
                || str_contains($detail, 'tidak tersedia')
                || str_contains($detail, 'tidak termasuk cohort')
                ? 404
                : 409;
            $message = $exception->getMessage();
        }

        $this->respondMemberJson(['status' => false, 'message' => $message, 'data' => null], $status);
    }

    private function respondMemberJson(array $payload, int $status = 200): void
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    private function suratKuasaService(): SuratKuasaService
    {
        return new SuratKuasaService(DB::con());
    }

    private function respondAdminFailure(Throwable $exception): void
    {
        $status = 500;
        $message = 'Permintaan belum dapat diproses. Coba lagi nanti.';
        if ($exception instanceof InvalidArgumentException) {
            $status = 422;
            $message = $exception->getMessage();
        } elseif ($exception instanceof \PDOException) {
            if ((string) $exception->getCode() === '23000') {
                $status = 409;
                $message = 'Jenis rapat atau campaign untuk periode tersebut sudah terdaftar.';
            }
        } elseif ($exception instanceof RuntimeException) {
            $status = stripos($exception->getMessage(), 'tidak ditemukan') !== false ? 404 : 409;
            $message = $exception->getMessage();
        }

        $this->respondAdminJson(['status' => false, 'message' => $message, 'data' => null], $status);
    }

    private function respondAdminJson(array $payload, int $status = 200): void
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    public function HapusAll($Request, $Session, $blade)
    {
        $this->respondAdminJson([
            'status' => false,
            'message' => 'Data surat kuasa belum dapat dihapus. Penghapusan massal dinonaktifkan; arsipkan campaign satu per satu.',
            'data' => null,
            'errors' => ['bulk_delete_disabled'],
        ], 410);
    }
}
