<?php

namespace app;

use app\Access\AccessPermissionGate;
use app\Access\CooperativeMemberImpersonationService;
use app\Cooperative\Data\CooperativeDataPolicy;
use app\HRD\Contracts\HrAuthorizationException;
use app\HRD\Http\HrdResponse;
use app\Model\AnggotaNew;
use app\Model\Rekening;
use app\Fungsi;
use app\DB;
use \ParagonIE\EasyDB\EasyStatement;


class AnggotaController extends Controller
{
    protected $judul;
    public function __construct()
    {
        $this->judul = "Data Anggota";
        $this->Link = 'Anggota';
        $this->formatUang = [];
        $this->exceptExcel = [];
        $this->files = [];
    }
    public function Index($Request, $Session, $blade)
    {
        $data = [
            'judul' => 'Data Anggota',
            'induk' => 'Master',
            'path' => 'Pages.Anggota.Index',
            'link' => 'Anggota',
            'icon' => 'fas fa-fw fa-home',

        ];
        $data['pendingVerificationCount'] = (int) DB::con()->cell(
            "SELECT COUNT(*)
             FROM anggota AS a
             WHERE a.noAnggota IS NOT NULL
               AND a.noAnggota <> ''
               AND a.level != 'Admin'
               AND a.level != 'Management'
               AND NOT EXISTS (
                   SELECT 1 FROM verifikasi AS v WHERE v.idAnggota = a.idAnggota
               )"
        );
        $data['canLoginAsMember'] = CooperativeMemberImpersonationService::canStartForSession(
            is_array($Session) ? $Session : [],
            DB::con()
        );
        $admin = \app\HRD\Support\SessionAdmin::fromSession($Session);
        $actorId = CooperativeDataPolicy::memberId($admin->idAnggota ?? null);
        $data = array_merge($data, CooperativeDataPolicy::memberPageActionAccess(
            new AccessPermissionGate(DB::con()),
            $actorId
        ));
        // $data['data'] = new Tahun;
        // $where = EasyStatement::open()->with("ORDER BY `tahun`.`tahun` DESC");
        // $data['data']->setStatement($where);
        // $data['data']->all();
        // $data['data']->fields = collect($data['data']->fields)->except([$data['data']->primary, 'status']);

        return $blade->run($data['path'], [
            'data' => $data,
            'Request' => $Request,
            'Session' => $Session
        ]);
    }

    public function loginAsMember($Request, $Session, $blade): HrdResponse
    {
        $session = is_array($Session) ? $Session : (is_array($_SESSION ?? null) ? $_SESSION : []);
        $rawMemberId = is_object($Request) ? ($Request->key ?? null) : null;
        $memberId = is_scalar($rawMemberId) ? (int) $rawMemberId : 0;
        $environment = (string) ($_ENV['ENV'] ?? getenv('ENV') ?: '');
        $remoteAddress = (string) ($_SERVER['REMOTE_ADDR'] ?? '');
        $host = (string) ($_SERVER['HTTP_HOST'] ?? '');

        try {
            $context = (new CooperativeMemberImpersonationService(DB::con()))->begin(
                $memberId,
                $session,
                $environment,
                $remoteAddress,
                $host
            );
        } catch (HrAuthorizationException $exception) {
            return $this->impersonationDenied($exception);
        }

        if (session_status() === PHP_SESSION_ACTIVE) {
            session_regenerate_id(true);
        }
        $_SESSION['admin'] = $context['admin'];
        $_SESSION['workspace'] = $context['workspace'];
        $_SESSION['cooperative_impersonation'] = $context['cooperative_impersonation'];

        return HrdResponse::redirect('Beranda');
    }

    public function stopLoginAsMember($Request, $Session, $blade): HrdResponse
    {
        $session = is_array($Session) ? $Session : (is_array($_SESSION ?? null) ? $_SESSION : []);
        $environment = (string) ($_ENV['ENV'] ?? getenv('ENV') ?: '');
        $remoteAddress = (string) ($_SERVER['REMOTE_ADDR'] ?? '');
        $host = (string) ($_SERVER['HTTP_HOST'] ?? '');

        try {
            $context = (new CooperativeMemberImpersonationService(DB::con()))->end(
                $session,
                $environment,
                $remoteAddress,
                $host
            );
        } catch (HrAuthorizationException $exception) {
            return $this->impersonationDenied($exception);
        }

        if (session_status() === PHP_SESSION_ACTIVE) {
            session_regenerate_id(true);
        }
        $_SESSION['admin'] = $context['admin'];
        if ($context['workspace_present']) {
            $_SESSION['workspace'] = $context['workspace'];
        } else {
            unset($_SESSION['workspace']);
        }
        unset($_SESSION['cooperative_impersonation']);

        return HrdResponse::redirect('Master-Anggota');
    }

    private function impersonationDenied(HrAuthorizationException $exception): HrdResponse
    {
        $message = htmlspecialchars($exception->getMessage(), ENT_QUOTES, 'UTF-8');
        return HrdResponse::html(
            '<!doctype html><html lang="id"><head><meta charset="utf-8"><title>Login-as ditolak</title></head>'
            . '<body><main style="max-width:680px;margin:64px auto;font-family:sans-serif">'
            . '<h1>Login-as belum dapat diproses</h1><p>' . $message . '</p>'
            . '<p><a href="Master-Anggota">Kembali ke data anggota</a></p></main></body></html>',
            403
        );
    }
    public function prepareFilter($fields, $db, $tb)
    {
        $allowedWhere = ['jk', 'kecamatan', 'kelurahan', 'level', 'kota', 'unit', 'directHire', 'status'];

        $data['filter'] = $fields->only($allowedWhere)->toArray();
        $data['select'] = ['jk', 'kecamatan', 'kelurahan', 'level', 'kota', 'unit', 'directHire', 'status'];
        $data['filter'] = serialize($data['filter']);
        $data['filter'] = unserialize($data['filter']);
        $filterRows = collect($db->run(
            'SELECT ' . implode(', ', $data['select']) . " FROM $tb WHERE noAnggota IS NOT NULL AND noAnggota <> '' AND level!='Admin' AND level!='Management'"
        ));
        foreach ($data['select'] as $k) {
            $data['filter'][$k]->type = 'select';
            $data['filter'][$k]->isi = $filterRows
                ->pluck($k)
                ->unique()
                ->sortBy(static fn ($value) => strtolower((string) $value))
                ->values()
                ->toArray();
            // $data['filter'][$k]->isi = $db->run("SELECT DISTINCT $k FROM  $tb  ORDER BY $k ASC");
        }
        return $data['filter'];
    }

    public function setFieldsForExcel($fields)
    {
        $rekening = new Rekening;
        $rekeningFields = collect($rekening->fields)->only(['noRekening', 'atasNama', 'bank'])->values();

        return $fields->merge($rekeningFields)->merge([
            (object) ['name' => 'totalSim', 'label' => 'Total Simpanan'],
        ])->values();
    }

    public function setModelForExcel($data)
    {
        foreach ($data as $anggota) {
            $rekening = $anggota->rek ?? null;
            $anggota->noRekening = $rekening->noRekening ?? '-';
            $anggota->atasNama = $rekening->atasNama ?? '-';
            $anggota->bank = $rekening->bank ?? '-';
        }

        return $data;
    }

    public function IndexApi($Request, $Session, $blade)
    {
        $data['request'] = [
            'q' => '',
            'SortBy' => 'noAnggota',
            'SortWith' => 'DESC',
            'limit' => '500',
            'verif' => true,
            'view' => 'active',
            'status' => ['Aktif']
        ];
        $data['data'] = new AnggotaNew;
        $data['data']->fields = collect($data['data']->fields)->except([$data['data']->primary, 'idAnggotaNew']);

        $incomingRequest = (array) $Request;
        if (!empty($Request)) {
            $data['request'] = array_merge($data['request'], $incomingRequest);
        }

        $viewFilters = [
            'active' => ['status' => ['Aktif'], 'verif' => true],
            'retired' => ['status' => ['Pensiun'], 'verif' => true],
            'stopped' => ['status' => ['Berhenti'], 'verif' => true],
            'all' => ['status' => [], 'verif' => true],
            'verification' => ['status' => [], 'verif' => false],
        ];
        if (isset($incomingRequest['view']) && isset($viewFilters[$incomingRequest['view']])) {
            $data['request']['view'] = $incomingRequest['view'];
            $data['request'] = array_merge($data['request'], $viewFilters[$incomingRequest['view']]);
        } elseif (array_key_exists('status', $incomingRequest)) {
            $data['request']['view'] = 'custom';
        } elseif ($this->isPendingVerificationFilter($data['request']['verif'] ?? true)) {
            $data['request']['view'] = 'verification';
            $data['request']['status'] = [];
        }
        $allowedSortOrders = ['ASC', 'DESC'];
        if (!in_array($data['request']['SortWith'], $allowedSortOrders)) {
            $data['request']['SortWith'] = 'DESC';
        }
        $data['filter'] = $this->prepareFilter($data['data']->fields, $data['data']->getDB(), $data['data']->getTable());



        $where = EasyStatement::open()->setEmptyInStatementsAllowed(true);
        $AfterWhere = EasyStatement::open()->setEmptyInStatementsAllowed(true);
        if (!empty($data['request']['q'])) {
            $where->with(" MATCH(`nama`, `namaKartu`, `noKTP`, `alamat`, `noTelepon`, `email`, `namaAhliWaris`, `npwp`, `unit`,`bagian`, `nomorPekerja`) AGAINST (? IN BOOLEAN MODE)", $data['request']['q']);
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
        if ($this->isPendingVerificationFilter($data['request']['verif'] ?? true)) {
            $where->with('NOT EXISTS (SELECT 1 FROM verifikasi AS v_pending WHERE v_pending.idAnggota = anggota.idAnggota)');
            $data['request']['verif'] = false;
        } else {
            $where->with('EXISTS (SELECT 1 FROM verifikasi AS v_verified WHERE v_verified.idAnggota = anggota.idAnggota)');
        }
        $data['data']->setStatement($where);
        $data['data']->setStatementAfter($AfterWhere);
        $data['data']->all();
        $data['data']->WithRek();
        $data['data']->WithTotal();

        $data['data']->data = $data['data']->data->values();
        $data['data']->data = $data['data']->data->map(static function ($member) {
            if (is_object($member)) {
                $member = clone $member;
                unset($member->tandaTangan);
            } elseif (is_array($member)) {
                unset($member['tandaTangan']);
            }

            return $member;
        });



        $data['filter'] = array_values($data['filter']);
        // Signature adalah aset dokumen, bukan field tabel/export anggota.
        // Render hanya melalui template yang menyediakan area tanda tangan.
        $data['data']->fields = $data['data']->fields->except(['password', 'tandaTangan']);
        $out = [
            'fields' => $data['data']->fields->values(),
            'data' => $data['data']->data,
            'filter' => $data['filter'],
            'primary' => $data['data']->primary,
            'request' => $data['request'],
        ];
        if ($GLOBALS['hal'] == 'Anggota-XLSX') {
            $this->exportXKSX($out);
            die();
        }
        if ($GLOBALS['hal'] == 'Anggota-Cetak') {
            $this->Cetak($out, $blade);
            die();
        }
        echo json_encode(
            ['status' => true, 'data' => $out]
        );
    }

    private function isPendingVerificationFilter($value): bool
    {
        return filter_var($value, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE) === false;
    }

    public function Cetak($data, $blade)
    {
        $data2 = [
            'judul' => '' . $this->judul,
            'path' => 'Pages.Anggota.Cetak',
            'icon' => 'fas fa-fw fa-home',
            'tglExport' => date('d/m/Y H:i:s')

        ];
        $data = array_merge($data, $data2);
        foreach ($data['filter'] as $v => $k) {
            if (array_key_exists($k->name, $data['request'])) {
                $val = $data['request'][$k->name];
            } else {
                $val = "-";
            }
            if (is_array($val)) {
                $val = implode(', ', $val);
            }
            $data['filter'][$v]->val = $val;
        }

        echo $blade->run($data['path'], [
            'data' => $data,

        ]);
    }

    public function CRUD($Request, $Session, $blade)
    {
        $requestMethod = strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'));
        if (isset($Request->update)) {
            $requestMethod = 'PUT';
        }
        $action = match ($requestMethod) {
            'POST' => 'insert',
            'PUT' => 'update',
            'DELETE' => 'delete',
            default => '',
        };
        $actorId = CooperativeDataPolicy::memberId($Session['admin']->idAnggota ?? null);
        $targetMemberId = CooperativeDataPolicy::memberId($Request->key ?? null);
        $memberInput = $Request->input ?? null;
        CooperativeDataPolicy::stripImmutableMemberFields($memberInput);
        if (isset($Request->input)) {
            $Request->input = $memberInput;
        }
        $submittedFields = is_object($Request->input ?? null)
            ? array_keys(get_object_vars($Request->input))
            : (is_array($Request->input ?? null) ? array_keys($Request->input) : []);
        if ($actorId === null || !CooperativeDataPolicy::canWriteMemberProfile(
            new AccessPermissionGate(DB::con()),
            $actorId,
            $targetMemberId,
            $action,
            $submittedFields
        )) {
            http_response_code(403);
            echo json_encode([
                'status' => false,
                'data' => ['msg' => 'Anda tidak memiliki izin untuk perubahan data anggota ini.'],
            ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            return;
        }

        // sleep(5);
        $status = true;
        $model = new AnggotaNew;
        foreach (['harga', 'harga2'] as $k) {
            if (isset($Request->input->$k)) {
                $Request->input->$k = Fungsi::HapusHuruf($Request->input->$k);
            }
        }
        $out = ['msg' => ''];

        foreach (['fileSurat'] as $k) {
            if (!empty($_FILES['input']['name'][$k])) {
                $cek = Fungsi::upload($_FILES['input'], $k);
                if ($cek->status) {
                    $Request->input->$k = $cek->nama;
                } else {
                    $status = false;
                    $out['msg'] .= $cek->error . "\n";;
                }
            }
        }
        $_SERVER['REQUEST_METHOD'] = $requestMethod;
        $aksi = ['PUT' => 'Update Data', 'update' => 'Update Data', 'DELETE' => 'Menghapus Data', 'POST' => 'Menambahkan Data'];
        if ($status) {
            try {
                switch ($_SERVER['REQUEST_METHOD']) {
                    case 'PUT':
                        $where = EasyStatement::open()->with(" $model->primary = ?", $Request->key);
                        $model->setStatement($where);
                        $model->all();
                        $Request->cek = json_decode(json_encode($model->data->first()), true);
                        $model->upData($Request, [$model->primary => $Request->key]);
                        $model->all();
                        $out['msg'] .= "Data Berhasil Update";
                        $out['filter'] = $this->prepareFilter(collect($model->fields), $model->getDB(), $model->getTable());
                        $out['filter'] = array_values($out['filter']);

                        $out['data'] = $model->data->first();
                        break;
                    case 'DELETE':
                        $this->assertNoUmrohReferences($model->getDB(), $Request->key);
                        $model->delData([$model->primary => $Request->key]);
                        $out['filter'] = $this->prepareFilter(collect($model->fields), $model->getDB(), $model->getTable());
                        $out['filter'] = array_values($out['filter']);
                        $out['msg'] .= "Data berhasil dihapus";
                        break;
                    case 'POST':

                        $id = $model->addData($Request);
                        $where = EasyStatement::open()->with(" $model->primary = ?", $id);
                        $model->setStatement($where);
                        $model->all();
                        $out['msg'] .= "Data Berhasil ditambahkan";
                        $out['filter'] = $this->prepareFilter(collect($model->fields), $model->getDB(), $model->getTable());
                        $out['filter'] = array_values($out['filter']);


                        $out['data'] = $model->data->first();
                        break;
                    default:
                        break;
                }
                DB::con()->insert('log', [
                    'tipe' => 'Normal',
                    'entitas ' => 'Anggota',
                    'aksi' => $aksi[$_SERVER['REQUEST_METHOD']],
                    'tambahan'   => json_encode([
                        'request' => $Request,
                        'device'  => [
                            'ip'         => $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0',
                            'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown',
                            'method'     => $_SERVER['REQUEST_METHOD'] ?? 'CLI',
                            'uri'        => $_SERVER['REQUEST_URI'] ?? '-',
                        ]
                    ]),
                    'idAnggota ' => $_SESSION['admin']->idAnggota ?? 0,
                    'created_at ' => date('Y-m-d H:i:s'),

                ]);
            } catch (\Exception $th) {

                DB::con()->insert('log', [
                    'tipe' => 'Error',
                    'entitas ' => 'Anggota',
                    'aksi' => $aksi[$_SERVER['REQUEST_METHOD']],
                    'tambahan'   => json_encode([
                        'request' => $Request,
                        'message' => $th->getMessage(),
                        'device'  => [
                            'ip'         => $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0',
                            'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown',
                            'method'     => $_SERVER['REQUEST_METHOD'] ?? 'CLI',
                            'uri'        => $_SERVER['REQUEST_URI'] ?? '-',
                        ]
                    ]),
                    'idAnggota ' => $_SESSION['admin']->idAnggota ?? 0,
                    'created_at ' => date('Y-m-d H:i:s'),

                ]);
                $GLOBALS['msg']->error("<strong>Gagal</strong>: " . $th->getMessage());
            }
        }


        echo json_encode(
            ['status' => $status, 'data' => $out]
        );
    }

    protected function assertNoUmrohReferences($db, $idAnggota)
    {
        try {
            $row = $db->safeQuery("
                SELECT
                    (SELECT COUNT(*) FROM umroh_tabungan WHERE idAnggota = ?) AS jumlahTabungan,
                    (SELECT COUNT(*) FROM umroh_tabungan_tiket WHERE idAnggota = ?) AS jumlahTiket
            ", [$idAnggota, $idAnggota]);
        } catch (\Throwable $th) {
            // Instalasi lama yang belum memiliki modul Umroh tetap dapat menghapus anggota.
            return;
        }

        $row = collect($row)->first();
        $jumlahTabungan = (int) ($row->jumlahTabungan ?? 0);
        $jumlahTiket = (int) ($row->jumlahTiket ?? 0);
        if ($jumlahTabungan > 0 || $jumlahTiket > 0) {
            throw new \Exception(
                'Anggota tidak dapat dihapus karena masih memiliki '
                . $jumlahTabungan . ' tabungan Umroh dan '
                . $jumlahTiket . ' tiket Umroh. Nonaktifkan anggota atau selesaikan proses pembatalan terlebih dahulu.'
            );
        }
    }
}
/*
$period = new DatePeriod(
new DateTime('2010-10-01'),
new DateInterval('P1D'),
new DateTime('2010-10-05')
);
foreach ($period as $key => $value) {
$tgl = $value->format('Y-m-d');
$x = [
'tgl' => $tgl,
'tgl' => $tgl,
];
}
 */
