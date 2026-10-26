<?php

/**
 *
 */

namespace app;

use app\Cooperative\Membership\MemberRegistrationService;
use app\Cooperative\Membership\VerifiedMemberRoleProvisioner;
use app\Cooperative\Membership\MembershipValidationException;
use app\Cooperative\Finance\MemberFinanceSummaryService;
use app\Cooperative\Data\CooperativeDataPolicy;
use app\Access\AccessPermissionGate;
use app\Access\CooperativeMemberImpersonationService;
use app\Model\Anggota as Anggotas;
use app\Model\AnggotaNew;
use app\Model\Highlights;
use app\Model\Log;
use app\Model\Rekening as Rekenings;
use app\Model\shu;
use app\Model\Verifikasi as Verifikasis;
use \ParagonIE\EasyDB\EasyStatement;

class Anggota
{
    public $models;
    public function __construct()
    {
        $this->models             = (object) [];
        $this->models->Anggota    = new Anggotas;
        $this->models->Rekening   = new Rekenings;
        $this->models->Verifikasi = new Verifikasis;
    }
    public function Index($Request, $Session, $blade)
    {

        $data = [
            'judul' => 'Data Anggota',
            'induk' => 'Master',
            'path'  => 'Pages.Anggota.Index',
            'link'  => 'Anggota',
            'icon'  => 'fas fa-fw fa-home',
            'canLoginAsMember' => CooperativeMemberImpersonationService::canStartForSession(
                is_array($Session) ? $Session : [],
                DB::con()
            ),

        ];
        $admin = \app\HRD\Support\SessionAdmin::fromSession($Session);
        $actorId = CooperativeDataPolicy::memberId($admin->idAnggota ?? null);
        $data = array_merge($data, CooperativeDataPolicy::memberPageActionAccess(
            new AccessPermissionGate(DB::con()),
            $actorId
        ));

        // dd(collect($data['data']->fields)->pluck('label')->toJson());
        $data['data'] = $this->models->Anggota;

        if (! isset($Request->verif)) {
            $data['data']->data = $data['data']->all2();
            $idNot              = AnggotaNew::getBelumVerif()->pluck('idAnggota')->toArray();
            $data['data']->data = $data['data']->data
                ->where('status', 'Aktif')
                ->whereNotIn('idAnggota', $idNot);
        } else {
            $data['data']->data = AnggotaNew::getBelumVerif();
        }

        if (isset($Request->input)) {
            $primary                               = $data['data']->primary;
            $data['data']->fields->$primary->small = "";

            // $data['data']->fields->$primary->val = Fungsi::id($data['data']->table, $primary);
            $data['data']->fields->$primary->red = "readonly";
        }
        if (isset($Request->key)) {
            $data['key'] = $data['data']->data->where($data['data']->primary, $Request->key)->first();
            if (empty($data['key'])) {
                echo "<script>location.href = '$data[link]';</script>";
                die();
            } else {
                foreach ($data['data']->fields as $v => $k) {
                    $x                             = $data['key']->$v;
                    $data['data']->fields->$v->val = $x;
                }
                $data['data']->fields->idPegawai->small = "";
            }
        }
        // Tanda tangan hanya boleh ditampilkan pada area tanda tangan khusus.
        // Jangan masukkan payload gambar ke tabel/list generik anggota.
        $data['data']->fields = collect($data['data']->fields)->except(['tandaTangan']);

        return $blade->run($data['path'], [
            'data'    => $data,
            'Request' => $Request,
            'Session' => $Session,
            'id'      => $data['data']->primary,

        ]);
    }
    public function Form($Request, $Session, $blade)
    {
        $data = [
            'judul' => 'Form Anggota',
            'induk' => 'Master',
            'path'  => 'Pages.Anggota.Form',
            'link'  => 'Anggota',
            'icon'  => 'fas fa-fw fa-home',

        ];

        $data['data']       = $this->models->Anggota;
        $data['data']->data = $data['data']->all2();
        $data['rekening']   = $this->models->Rekening;
        $data['anggota']    = $data['data'];

        if (isset($Request->input)) {
            $primary                               = $data['data']->primary;
            $data['data']->fields->$primary->small = "";

            $data['data']->fields->$primary->val = Fungsi::id($data['data']->table, $primary);
            $data['data']->fields->$primary->red = "readonly";
        }
        if (isset($Request->key)) {
            $data['key'] = $data['data']->data->where($data['data']->primary, $Request->key)->first();
            if (empty($data['key'])) {
                echo "<script>location.href = '$data[link]';</script>";
                die();
            } else {
                foreach ($data['anggota']->fields as $v => $k) {
                    $x                                = $data['key']->$v;
                    $data['anggota']->fields->$v->val = $x;
                }
                $data['anggota']->fields->password->red = "";
                foreach ($data['rekening']->fields as $v => $k) {
                    $x                                 = $data['key']->rek->$v;
                    $data['rekening']->fields->$v->val = $x;
                }
            }
        }
        $data['rekening']->fields = collect($data['rekening']->fields)->except(['idRekening', 'idAnggota', 'updated_at', 'created_at']);

        $data['anggota']->fields = collect($data['anggota']->fields)->except(['idAnggota', 'foto', 'updated_at', 'created_at']);

        return $blade->run($data['path'], [
            'data'    => $data,
            'Request' => $Request,
            'Session' => $Session,
            'id'      => $data['data']->primary,

        ]);
    }
    public function Profil($Request, $Session, $blade)
    {
        $actorId = (int) ($Session['admin']->idAnggota ?? 0);
        $permissionGate = new AccessPermissionGate(DB::con());
        $data = [
            'judul' => 'Profil',
            'induk' => 'Profil',
            'path'  => 'Pages.Anggota.Profil',
            'link'  => 'Profil',
            'icon'  => 'fas fa-fw fa-user',

        ];
        $data['data'] = new AnggotaNew;
        $where        = EasyStatement::open()->with(" idAnggota=?", $Session['admin']->idAnggota);

        if (isset($Request->key) && CooperativeDataPolicy::canViewAllMemberProfiles($permissionGate, $actorId)) {
            $where = EasyStatement::open()->with(" idAnggota=?", $Request->key);
        }
        $data['data']->setStatement($where);
        $data['data']->all();
        $data['data']->WithRek();
        $data['rekening'] = $this->models->Rekening;
        $data['anggota']  = $data['data'];

        $data['key']           = $data['data']->data->first();
        if (empty($data['key'])) {
            echo "<script>location.href = '$data[link]';</script>";
            die();
        } else {
            // The cooperative superadmin identity uses idAnggota 0; other profile reads stay positive-only.
            $allowZeroId = $permissionGate->isSuperAdmin($actorId);
            $data['finance'] = (new MemberFinanceSummaryService())->forMember(
                (int) $data['key']->idAnggota,
                $allowZeroId
            );
            if ($data['finance'] === null) {
                echo "<script>location.href = '$data[link]';</script>";
                die();
            }

            $data['key']->totalWajib = $data['finance']['totals']['totalWajib'];
            $data['key']->totalSim = $data['finance']['totals']['totalSim'];
            $data['key']->simpananPokok = $data['finance']['totals']['simpananPokok'];
            $data['key']->modalPenyertaan = $data['finance']['totals']['modalPenyertaan'];
            $data['key']->shu = collect($data['finance']['shu']);
            $data['key']->tahunMax = $data['finance']['latestShu']->tahun ?? null;
            $data['key']->total = (int) ($data['key']->saldoAwal ?? 0);

            foreach ($data['anggota']->fields as $v => $k) {
                $x                                = $data['key']->$v;
                $data['anggota']->fields->$v->val = $x;
            }

            $data['anggota']->fields->saldoAwal->val = empty($data['anggota']->fields->saldoAwal->val) ? $data['key']->total : $data['anggota']->fields->saldoAwal->val;
            if ($data['key']->saldoAwal > 0) {
                $data['key']->total = $data['key']->saldoAwal;
            }
            $data['anggota']->fields->password->red = "";
            foreach ($data['rekening']->fields as $v => $k) {
                $x                                 = isset($data['key']->rek->$v) ? $data['key']->rek->$v : "";
                $data['rekening']->fields->$v->val = $x;
            }
        }
        $data['rekening']->fields = collect($data['rekening']->fields)->except(['idRekening', 'idAnggota', 'updated_at', 'created_at']);

        if ($GLOBALS['hal'] == 'Profil-Update') {
            $data['sec'] = "pribadi";
            if (isset($Request->sec)) {
                $data['sec'] = $Request->sec;
            }
            $data['path']  = "Pages.Anggota.Form2";
            $data['judul'] = "Update Profil";
            switch ($data['sec']) {
                case 'pribadi':
                    $data['anggota']->fields = collect($data['anggota']->fields)->only(['namaKartu', 'noAnggota', 'nama', 'nomorPekerja', 'unit', 'bagian', 'pengangkatanKaryawanTetap', 'noTelepon', 'email', 'noKTP', 'npwp', 'alamat', 'kelurahan', 'kecamatan', 'kota', 'kodePos']);

                    break;
                case 'tambahan':
                    $data['anggota']->fields = collect($data['anggota']->fields)->only(['namaIbuKandung', 'namaAhliWaris', 'statusPerkawinan', 'statusTempatTinggal', 'jk', 'agama', 'pendidikan', 'tempatLahir', 'tanggalLahir']);
                    $motherNameField = $data['anggota']->fields->get('namaIbuKandung');
                    if ($motherNameField !== null) {
                        $motherNameField->label = 'Nama Ibu Kandung';
                    }

                    break;
                case 'tanda_tangan':
                    $data['anggota']->fields = collect([]);

                    break;
                case 'akun':
                    $data['anggota']->fields->password->label = 'Ubah Password';
                    $data['anggota']->fields                  = collect($data['anggota']->fields)->only(['password', 'simpananPokok', 'saldoAwal', 'modalPenyertaan', 'level']);
                    $canManagePrivilegedProfile = (int) $data['key']->idAnggota !== $actorId
                        && $permissionGate->allows($actorId, 'coop.member.records.manage')
                        && CooperativeDataPolicy::canManagePrivilegedMemberProfileFields($permissionGate, $actorId);
                    if (!$canManagePrivilegedProfile) {
                        $data['anggota']->fields = $data['anggota']->fields->only(['password']);
                    }

                    $data['shu'] = new shu;

                    if (isset($Request->key2)) {
                        $data['key2'] = collect($data['key']->shu)->where($data['shu']->primary, $Request->key2)->first();
                        if (empty($data['key2'])) {
                            echo "<script>location.href = '$data[link]';</script>";
                            die();
                        } else {

                            foreach ($data['shu']->fields as $v => $k) {
                                $x                            = $data['key2']->$v;
                                $data['shu']->fields->$v->val = $x;
                            }
                        }
                    }
                    $data['shu']->fields = collect($data['shu']->fields)->except(['idShu'])->toArray();

                    break;
                case 'shu':

                    break;

                default:
                    # code...
                    break;
            }
            if (! isset($Request->key)) {
                $Request      = (object) [];
                $Request->key = $Session['admin']->idAnggota;
            }
            if (!CooperativeDataPolicy::canManagePrivilegedMemberProfileFields($permissionGate, $actorId)) {
                $data['anggota']->fields = $data['anggota']->fields->except(['noAnggota', 'level', 'simpananPokok', 'saldoAwal', 'modalPenyertaan']);
            }
        } else {
            $data['anggota']->fields = collect($data['anggota']->fields)->except(['idAnggota', 'level', 'simpananPokok', 'foto', 'updated_at', 'created_at']);
        }

        return $blade->run($data['path'], [
            'data'    => $data,
            'Request' => $Request,
            'Session' => $Session,
            'id'      => $data['data']->primary,

        ]);
    }
    public function getJumAnggota($tgl, $tgl2, $shu)
    {
        if (! file_exists('jum.json')) {
            file_put_contents('jum.json', json_encode(['tgl' => ['', ''], 'data' => []]));
        }
        $cekAwal = file_get_contents('jum.json');
        $cekAwal = json_decode($cekAwal, true);
        if ($cekAwal['tgl'][0] == $tgl && $cekAwal['tgl'][1] == $tgl2) {
            return $cekAwal['data'];
        }
        $sql = "SELECT DATE(a.created_at) as tgl, COUNT(DISTINCT a.idAnggota) as jum
        FROM anggota a
        JOIN verifikasi v ON v.idAnggota = a.idAnggota
        WHERE a.noAnggota IS NOT NULL AND a.noAnggota <> ''
        AND a.level != 'Admin' and  a.level!='Management'
        AND DATE(a.created_at) >= '$tgl'
        AND DATE(a.created_at) <= CURDATE()
        GROUP BY DATE(a.created_at)
        ORDER BY tgl;";
        $data['anggota'] = $shu->getDB()->run($sql);
        $start_date      = new \DateTime($tgl);
        $end_date        = new \DateTime($tgl2);
        $dataMap         = [];
        foreach ($data['anggota'] as $row) {
            $dataMap[$row->tgl] = (int) $row->jum;
        }

        $result       = [];
        $runningTotal = 0;
        $period       = new \DatePeriod($start_date, new \DateInterval('P1D'), $end_date->modify('+1 day'));

        foreach ($period as $date) {
            $tglx   = $date->format("Y-m-d");
            $harian = $dataMap[$tglx] ?? 0;

            // untuk kumulatif:
            $runningTotal += $harian;

            $result[] = [
                'tgl'       => $tglx,
                'harian'    => $harian,
                'kumulatif' => $runningTotal,
            ];
        }
        file_put_contents('jum.json', json_encode(['tgl' => [$tgl, $tgl2], 'data' => $result]));
        return $result;
    }
    public function Beranda($Request, $Session, $blade)
    {
        // $start_time = microtime(true);

        $data = [
            'judul' => 'Beranda',
            'induk' => 'Beranda',
            'path'  => 'Pages.Beranda',
            'link'  => 'Beranda',
            'icon'  => 'fas fa-fw fa-home',

        ];
        // Fungsi::kirim('');
        // die();

        $actorId = (int) ($Session['admin']->idAnggota ?? 0);
        $permissionGate = new AccessPermissionGate(DB::con());
        if (!CooperativeDataPolicy::canViewAggregateDashboard($permissionGate, $actorId)) {
            $finance = (new MemberFinanceSummaryService())->forMember((int) $Session['admin']->idAnggota);
            if ($finance === null) {
                echo "<script>location.href='Profil'</script>";
                die();
            }

            $data['key'] = $finance['member'];
            $data['finance'] = $finance;

            return $blade->run('Pages.Dashboard.Anggota', [
                'data' => $data,
                'Request' => $Request,
                'Session' => $Session,
                'id' => 'idAnggota',
            ]);
        }
        $data['data'] = new AnggotaNew;
        $where        = EasyStatement::open()->with(" idAnggota=?", $Session['admin']->idAnggota);

        $data['data']->setStatement($where);
        $data['data']->all();
        $data['data']->WithTotal();
        $data['data']->WithRek();
        $data['rekening'] = $this->models->Rekening;
        $data['anggota']  = $data['data'];
        $db               = $data['data']->getDB();

        $data['key'] = $data['data']->data->first();
        $anggota     = $db->run("SELECT idAnggota, simpananPokok, modalPenyertaan, saldoAwal
                     FROM anggota WHERE noAnggota IS NOT NULL AND noAnggota <> ''
                     and level != 'Admin' and level!='Management' and status='Aktif'");

        $totalSim        = 0;
        $totalWajib      = 0;
        $totalPokok      = 0;
        $totalPenyertaan = 0;
        $totalSaldoAwal  = 0;
        $shu             = new shu;
        $shu->setSelect('sum(shu) as shu,max(tahun) as tahun');
        $shu->setStatementafter($shu->getStatementafter()->with(' group by tahun'));
        $shu->all();
        foreach ($anggota as $a) {
            $pokok      = (int) $a->simpananPokok;
            $penyertaan = (int) $a->modalPenyertaan;
            $saldo      = (int) $a->saldoAwal;

            // total wajib dasar anggota ini
            $wajibDasar = (int) $db->cell("SELECT SUM(jumlah) FROM simpanan WHERE idAnggota=?", $a->idAnggota);

            $wajib = $wajibDasar;
            $sim   = $wajibDasar + $saldo + $penyertaan;

            if ($saldo > 0) {
                $wajib = $wajibDasar + $saldo - $pokok;
            } else {
                $sim += $pokok;
            }

            $totalSim        += $sim;
            $totalWajib      += $wajib;
            $totalPokok      += $pokok;
            $totalPenyertaan += $penyertaan;
            $totalSaldoAwal  += $saldo;
        }

        $data['total'] = (object) [
            'totalSim'        => $totalSim,
            'simpananPokok'   => $totalPokok,
            'modalPenyertaan' => $totalPenyertaan,
            'totalWajib'      => $totalWajib,
            'shu'             => collect($shu->data)->where('shu', '>', 0),
        ];

        // $end_time = microtime(true);
        // $execution_time = $end_time - $start_time;
        // dd($execution_time);

        $data['key']->tahunMax = collect($shu->data)->max('tahun');
        $data['anggota']       = [];
        $tgl                   = '2023-01-01';
        $tgl2                  = date('Y-m-d');
        if (! empty($Request->tgl) && date_create($Request->tgl[0]) && date_create($Request->tgl[1])) {

            $tgl  = $Request->tgl[0];
            $tgl2 = $Request->tgl[1];
        }
        $data['tgl'] = [$tgl, $tgl2];

        $result = $this->getJumAnggota($tgl, $tgl2, $shu);

        $data['anggota']  = collect($result);
        // dd($data['anggota']);
        $data['highlights']  = new Highlights;
        $data['highlights']->all();
        $data['highlights']  = collect($data['highlights']->data)->sortBy('urutan')->values();
        $data['log']         = new Log;
        $data['log']->setSelect('tipe,entitas,aksi,log.created_at,anggota.nama as oleh,tambahan');
        $data['log']->setJoin('left join anggota on anggota.idAnggota=log.idAnggota');
        $data['log']->setStatementAfter($data['log']->getStatementAfter()->with('order by idLog DESC limit 10 '));
        $data['log']->all();
        $data['log']  = $data['log']->data;

        return $blade->run($data['path'], [
            'data'    => $data,
            'Request' => $Request,
            'Session' => $Session,
            'id'      => $data['data']->primary,

        ]);
    }
    public function CetakAll($Request, $Session, $blade)
    {
        $data = [
            'judul' => 'Form Anggota',
            'induk' => 'Master',
            'path'  => 'Pages.Anggota.CetakAll',
            'link'  => 'Anggota',
            'icon'  => 'fas fa-fw fa-home',

        ];

        $data['data']       = $this->models->Anggota;
        $data['data']->data = $data['data']->all2();

        if ($GLOBALS['hal'] == 'Master-Anggota-Cetak-All') {
        } else {
            if (isset($Request->key)) {
                $data['data']->data = $data['data']->data->where('idAnggota', $Request->key);

            } else {
                $data['data']->data = $data['data']->data->where('idAnggota', $Session['admin']->idAnggota);
            }
        }

        $data['data']->fields2 = collect($data['data']->fields)->only(['unit', 'nomorPekerja', 'pengangkatanKaryawanTetap']);
        $data['data']->fields  = collect($data['data']->fields)->except(['idAnggota', 'kelurahan', 'kecamatan', 'kota', 'tanggalLahir', 'agama', 'noAnggota', 'foto', 'tandaTangan', 'updated_at', 'created_at', 'kodePos', 'password', 'level', 'unit', 'nomorPekerja', 'pengangkatanKaryawanTetap', 'simpananPokok', 'saldoAwal', 'modalPenyertaan', 'namaKartu']);
        $data['rekening']      = $this->models->Rekening;

        $data['rekening']->fields = collect($data['rekening']->fields)->except(['idRekening', 'idAnggota', 'updated_at', 'created_at']);
        if ($GLOBALS['hal'] == 'Cetak-Kartu') {
            $data['path'] = "Pages.Anggota.Kartu";
        }
        if ($GLOBALS['hal'] == 'Master-Anggota-CetakPendaftaran') {
            $data['path'] = "Pages.Anggota.Formulir2";
        }

        return $blade->run($data['path'], [
            'data'    => $data,
            'Request' => $Request,
            'Session' => $Session,
            'id'      => $data['data']->primary,

        ]);
    }
    public function KartuAll($Request, $Session, $blade)
    {
        $data = [
            'judul' => 'Form Anggota',
            'induk' => 'Master',
            'path'  => 'Pages.Anggota.Kartu',
            'link'  => 'Anggota',
            'icon'  => 'fas fa-fw fa-home',

        ];

        $data['data']       = $this->models->Anggota;
        $data['data']->data = $data['data']->all2();
        $idNot              = AnggotaNew::getBelumVerif()->pluck('idAnggota')->toArray();
        $data['data']->data = $data['data']->data->whereNotIn('idAnggota', $idNot);

        return $blade->run($data['path'], [
            'data'    => $data,
            'Request' => $Request,
            'Session' => $Session,
            'id'      => $data['data']->primary,

        ]);
    }
    public function PublicRegistration($Request, $Session, $blade): void
    {
        if (! empty($Request->token)) {
            $cek = Fungsi::turnstileVerify($Request->token);
            $cek = json_decode($cek);
        } else {
            $cek = (object) ['success' => false];
        }
        if (! is_object($cek) || empty($cek->success)) {
            $GLOBALS['msg']->error("<strong>Gagal</strong>: Token tidak valid");
            echo "<script>location.href='Daftar'</script>";
            return;
        }
        if (!isset($Request->input) || !is_object($Request->input) || empty($Request->input->tandaTangan)) {
            $GLOBALS['msg']->error("<strong>Gagal</strong>: Tanda tangan wajib diisi");
            echo "<script>location.href='Daftar'</script>";
            return;
        }

        // This route is registration-only; submitted action names never select CRUD behavior.
        $this->handlePublicRegistration($Request);
    }

    public function CRUD($Request, $Session, $blade)
    {
        $Anggota  = $this->models->Anggota;
        $Rekening = $this->models->Rekening;

        if (!isset($Request->aksi)) {
            $Request->aksi = 'insert';
        }
        $Request->aksi = strtolower((string) $Request->aksi);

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
        $permissionGate = new AccessPermissionGate(DB::con());
        $selfProfileRoute = ($GLOBALS['hal'] ?? '') === 'Profil-Update-Simpan';
        if ($actorId === null || !CooperativeDataPolicy::canWriteMemberProfile(
            $permissionGate,
            $actorId,
            $targetMemberId,
            $Request->aksi,
            $submittedFields,
            $selfProfileRoute
        )) {
            http_response_code(403);
            $GLOBALS['msg']->error('<strong>Gagal</strong>: Anda tidak memiliki izin untuk perubahan data anggota ini.');
            echo "<script>location.href='Profil';</script>";
            return;
        }

        foreach (['noKTP', 'kodePos', 'nomorPekerja'] as $k) {
            if (isset($Request->input->$k)) {
                $Request->input->$k = Fungsi::HapusHuruf($Request->input->$k);
            }
        }

        foreach (['saldoAwal', 'simpananPokok', 'modalPenyertaan'] as $k) {
            if (isset($Request->input->$k)) {
                $Request->input->$k = Fungsi::HapusHuruf(explode('.', $Request->input->$k)[1] ?? 0);
            }
        }

        if (! empty($Request->input->password)) {
            foreach (['password'] as $k) {
                $k2 = $k . "2";
                if ($Request->input->$k != $Request->input->$k2) {
                    $link = $_SERVER['HTTP_REFERER'];
                    if (isset($Request->link)) {
                        $link = $Request->link;
                    }
                    $GLOBALS['msg']->error("<strong>Gagal</strong>: Password anda tidak sama satu sama lain");

                    echo "<script>location.href='$link'</script>";
                    die();
                }
                $Request->input->$k = password_hash($Request->input->$k, PASSWORD_DEFAULT);
            }
        }

        if (! empty($_FILES['input']['name'][0])) {
            $Request->input->foto = Fungsi::upload($_FILES['input'], 0)->nama;
        }
        $aksi = ['update' => 'Update Data', 'delete' => 'Menghapus Data', 'POST' => 'Menambahkan Data'];
        $link = $_SERVER['HTTP_REFERER'];
        if (isset($Request->link)) {
            $link = $Request->link;
        }
        try {

            switch ($Request->aksi) {
                case 'update':
                    $Anggota->upData($Request);
                    $Rekening->primary = 'idAnggota';
                    $Rekening->delData([$Rekening->primary => $Request->key]);
                    $Request->input->idAnggota = $Request->key;
                    $r                         = $Rekening->addData($Request);

                    break;
                case 'delete':
                    $this->assertNoUmrohReferences($Anggota->getDB(), $Request->key);
                    $Anggota->delData($Request->key);
                    break;

                default:
                    $Request->aksi             = 'POST';
                    $Request->input->noAnggota = date('Y') . date('m');
                    if ($Request->input->kota == 'Dumai') {
                        $Request->input->noAnggota = $Request->input->noAnggota . "00";
                    } else {
                        $Request->input->noAnggota = $Request->input->noAnggota . "01";
                    }
                    $last                      = Crud::table('anggota')->select(['noAnggota'])->orderBy('idAnggota', 'desc')->limit(1)->get();
                    $last                      = empty($last->noAnggota) ? 0 : substr($last->noAnggota, -3);
                    $last                      = $last + 1;
                    $last                      = str_pad($last, 3, '0', STR_PAD_LEFT);
                    $Request->input->noAnggota = $Request->input->noAnggota . $last;
                    $id                        = $Anggota->addData($Request);

                    $Request->input->idAnggota = $id;
                    $Rekening->addData($Request);

                    break;
            }
            unset($Request->input->password);
            unset($Request->input->password2);

            DB::con()->insert('log', [
                'tipe'        => 'Normal',
                'entitas '    => 'Anggota',
                'aksi'        => $aksi[$Request->aksi],
                'tambahan'    => json_encode([
                    'request' => $Request,
                    'device'  => [
                        'ip'         => $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0',
                        'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown',
                        'method'     => $_SERVER['REQUEST_METHOD'] ?? 'CLI',
                        'uri'        => $_SERVER['REQUEST_URI'] ?? '-',
                    ],
                ]),
                'idAnggota '  => $_SESSION['admin']->idAnggota ?? 0,
                'created_at ' => date('Y-m-d H:i:s'),

            ]);
            $GLOBALS['msg']->success('Berhasil');
        } catch (\Exception $th) {
            if (isset($Request->link)) {
                $link = $Request->link;
                if ($link == 'BerhasilDaftar') {
                    $link = 'Daftar';
                }
            }

            DB::con()->insert('log', [
                'tipe'        => 'Error',
                'entitas '    => 'Anggota',
                'aksi'        => $aksi[$_SERVER['REQUEST_METHOD']],
                'tambahan'    => json_encode([
                    'request' => $Request,
                    'message' => $th->getMessage(),
                    'device'  => [
                        'ip'         => $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0',
                        'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown',
                        'method'     => $_SERVER['REQUEST_METHOD'] ?? 'CLI',
                        'uri'        => $_SERVER['REQUEST_URI'] ?? '-',
                    ],
                ]),
                'idAnggota '  => $_SESSION['admin']->idAnggota ?? 0,
                'created_at ' => date('Y-m-d H:i:s'),

            ]);
            $GLOBALS['msg']->error("<strong>Gagal</strong>: " . $th->getMessage());
        }
        echo "<script>location.href='$link'</script>";
    }

    private function handlePublicRegistration($Request): void
    {
        $link = ($Request->link ?? '') === 'BerhasilDaftar' ? 'BerhasilDaftar' : 'Daftar';
        try {
            $service = new MemberRegistrationService(DB::con());
            $result = $service->register($Request, $_FILES['input'] ?? []);
            $GLOBALS['msg']->success(
                'Pendaftaran diterima. Nomor referensi Anda ' . $result['noAnggota']
                . '. Tunggu verifikasi Admin sebelum login.'
            );
        } catch (MembershipValidationException $exception) {
            $messages = [];
            foreach ($exception->errors() as $fieldErrors) {
                foreach ($fieldErrors as $message) {
                    $messages[] = $message;
                }
            }
            $GLOBALS['msg']->error('<strong>Periksa kembali data:</strong> ' . implode(' ', $messages));
            $link = 'Daftar';
        } catch (\Throwable $exception) {
            $GLOBALS['msg']->error('<strong>Pendaftaran belum tersimpan.</strong> Silakan coba lagi.');
            $link = 'Daftar';
        }

        echo "<script>location.href='" . addslashes($link) . "'</script>";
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
    public function Verifikasi($Request, $Session, $blade)
    {
        $Anggota        = $this->models->Verifikasi;
        $connection = DB::con();
        $verificationSucceeded = false;
        $Request->input = (object) [
            'idAnggota' => $Request->key,
            'oleh'      => $Session['admin']->idAnggota,
        ];
        try {
            $connection->beginTransaction();
            $Anggota->addData($Request);
            (new VerifiedMemberRoleProvisioner($connection))->ensure(
                (int) $Request->key,
                (int) ($Session['admin']->idAnggota ?? 0)
            );
            $connection->insert('log', [
                'tipe'        => 'Normal',
                'entitas '    => 'Anggota',
                'aksi'        => "Verifikasi",
                'tambahan'    => json_encode([
                    'request' => $Request,
                    'device'  => [
                        'ip'         => $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0',
                        'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown',
                        'method'     => $_SERVER['REQUEST_METHOD'] ?? 'CLI',
                        'uri'        => $_SERVER['REQUEST_URI'] ?? '-',
                    ],
                ]),
                'idAnggota '  => $_SESSION['admin']->idAnggota,
                'created_at ' => date('Y-m-d H:i:s'),

            ]);
            $connection->commit();
            $verificationSucceeded = true;
        } catch (\Throwable $th) {
            if ($connection->inTransaction()) {
                $connection->rollBack();
            }
            $connection->insert('log', [
                'tipe'        => 'Error',
                'entitas '    => 'Anggota',
                'aksi'        => "Verifikasi",
                'tambahan'    => json_encode([
                    'request' => $Request,
                    'message' => $th->getMessage(),
                    'device'  => [
                        'ip'         => $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0',
                        'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown',
                        'method'     => $_SERVER['REQUEST_METHOD'] ?? 'CLI',
                        'uri'        => $_SERVER['REQUEST_URI'] ?? '-',
                    ],
                ]),
                'idAnggota '  => $_SESSION['admin']->idAnggota,
                'created_at ' => date('Y-m-d H:i:s'),

            ]);
        }
        $link = $_SERVER['HTTP_REFERER'];
        if (isset($Request->link)) {
            $link = $Request->link;
        }
        if ($verificationSucceeded) {
            $GLOBALS['msg']->success('Berhasil');
        } else {
            $GLOBALS['msg']->error('<strong>Gagal</strong>: verifikasi anggota belum dapat disimpan.');
        }
        echo "<script>location.href='$link'</script>";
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
