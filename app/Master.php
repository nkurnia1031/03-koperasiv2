<?php

/**
 *
 */

namespace app;

use app\Crud as Crud;

use app\Model\Rekening as Rekenings;
use app\Model\Anggota as Anggotas;
use Fuse\Fuse;

class Master
{
    public $models;
    public function __construct()
    {
        $this->models = (object) [];

        // $this->models->Pegawai = new Pegawais;
    }

    public function Daftar($Request, $Session, $blade)
    {
        $data = [
            'judul' => 'Daftar',
            'path' => 'Pages.Daftar',
            'link' => 'Daftar',
            'icon' => 'fa fa-address-card',

        ];
        $link = 'Dashboard';
        $data['rekening'] = new Rekenings;
        // dd(collect($data['rekening']->fields)->pluck('label'));

        $data['rekening']->fields = collect($data['rekening']->fields)->except(['idRekening', 'idAnggota', 'updated_at', 'created_at']);
        $data['anggota'] = new Anggotas;

        // dd(collect($data['anggota']->fields)->pluck('label'));
        $data['anggota']->fields = collect($data['anggota']->fields)->except(['idAnggota', 'noAnggota', 'simpananPokok', 'level', 'foto', 'updated_at', 'created_at']);



        return $blade->run($data['path'], [
            'data' => $data,
            'Request' => $Request,
            'Session' => $Session,

        ]);
    }
    public function Login($Request, $Session, $blade)
    {
        $data = [
            'judul' => 'Login',
            'path' => 'Pages.Login',
            'link' => 'Login',
            'icon' => 'fa fa-lock',

        ];
        $link = 'Profil';

        if (isset($Session['admin'])) {
            echo "<script>location.href = '$link';</script>";
            die();
        }
        if (isset($Request->login)) {

            $data['admin'] = collect(Crud::table('anggota')->select()->where('nomorPekerja', $Request->user)->get());
            if ($data['admin']->isEmpty()) {
                $GLOBALS['msg']->error('Nomor Pekerja anda tidak terdaftar');
                echo "<script>location.href = 'Login';</script>";
                die();
            } else {

                // dd(password_hash($Request->pass, PASSWORD_DEFAULT));

                $cek = (password_verify($Request->pass, $data['admin']->first()->password));
                if ($cek) {
                    $GLOBALS['msg']->success('Selamat Datang Kembali :)');

                    $_SESSION['admin'] = $data['admin']->first();

                    echo "<script>location.href = '$link';</script>";
                    die();
                } else {
                    $GLOBALS['msg']->error('Password anda Salah');
                    echo "<script>location.href = 'Login';</script>";
                    die();
                }
            }
        }

        return $blade->run($data['path'], [
            'data' => $data,
            'Request' => $Request,
            'Session' => $Session,

        ]);
    }
    public function SearchBank($Request, $Session, $blade)
    {
        $file = 'bank.json';
        $data = json_decode(file_get_contents($file), true);
        $data = $data['bank'];
        $data = collect($data)->map(function ($item) {
            $item2['id'] = $item['bank'] . " (" . $item['kode'] . ")";
            $item2['text'] = $item2['id'];
            return $item2;
        });
        return json_encode($data);
    }

    public function Logout()
    {
        // error_reporting(0);
        session_destroy();
        session_start();
        $msg = new \Plasticbrain\FlashMessages\FlashMessages();
        $msg->setCssClassMap([

            $msg::INFO => 'alert alert-info text-white  alert-dismissible fade show mb-4',
            $msg::SUCCESS => 'alert alert-success text-white alert-dismissible fade show mb-4',
            $msg::WARNING => 'alert alert-warning text-white alert-dismissible fade show  mb-4',
            $msg::ERROR => 'alert alert-danger  text-white alert-dismissible fade show mb-4',
        ]);
        $GLOBALS['msg'] = $msg;
        $GLOBALS['msg']->success('Berhasil');

        echo "<script>location.href = 'Login';</script>";
        die();
    }

    public function Layout($Request, $Session, $blade)
    {
        $data = [
            'judul' => 'Home',
            'path' => 'Layout.html',
            'induk' => 'Master',
            'link' => 'Home',
            'icon' => 'fa-home',

        ];

        return $blade->run($data['path'], [
            'data' => $data,
            'Request' => $Request,
            'Session' => $Session,

        ]);

        return $data;
    }
    public function Convert($Request, $Session, $blade)
    {
        $link = 'Convert';

        foreach (['idBarang' => 'barang', 'idKategori' => 'kategori', 'idNamaBarang' => 'namabarang', 'idPenjualan' => 'penjualan', 'idUser' => 'user', 'idDetail' => 'detail'] as $k => $v) {
            $isi = collect(Crud::table($v)->select()->get());
            foreach ($isi as $k3 => $v3) {
                $up = [];
                foreach (['idBarang' => ['B-', 4], 'idNamaBarang' => ['N-', 3], 'idPenjualan' => ['P-', 10], 'idKategori' => ['K-', 2], 'idUser' => ['U-', 3]] as $k2 => $v2) {
                    if (isset($v3->$k2)) {
                        if (is_numeric($v3->$k2)) {
                            $up[$k2] = $v2[0] . str_pad($v3->$k2, $v2[1], '0', STR_PAD_LEFT);
                        }
                    }
                }
                if (!empty($up)) {
                    Crud::table($v)->update($up)->where($k, $v3->$k)->execute();
                }
            }
        }

        if ($link == end(explode("/", $_SERVER['HTTP_REFERER']))) {
            $link = "Dashboard";
        } else {
            $link = $_SERVER['HTTP_REFERER'];
        }
        echo "<script>location.href = '$link';</script>";
        die();
    }

    public function Dashboard($Request, $Session, $blade)
    {
        $data = [
            'judul' => 'Dashboard',
            'induk' => 'Menu',
            'path' => 'Pages.Dashboard.Index',
            'link' => 'Dashboard',
            'icon' => 'fas fa-fw fa-home',

        ];

        return $blade->run($data['path'], [
            'data' => $data,
            'Request' => $Request,
            'Session' => $Session,

        ]);
    }
    public function Pengaturan($Request, $Session, $blade)
    {
        $data = [
            'judul' => 'Pengaturan',
            'induk' => 'Menu',
            'path' => 'Pages.Pengaturan.Index',
            'link' => 'Pengaturan',
            'icon' => 'fas  fa-fw fa-cog',

        ];
        $data['field'] = [
            "pokok" => ["name" => "pokok", "label" => "Simpanan Pokok", "type" => "text", "max" => null, "val" => 500000, "red" => "required", "input" => true],
            "wajib" => ["name" => "wajib", "label" => "Simpanan Wajib", "type" => "text", "max" => null, "val" => 200000, "red" => "required", "input" => true],
        ];

        $data['field']['wajib']['red'] = 'required data-inputmask="\'alias\': \'numeric\', \'groupSeparator\': \',\', \'digits\': 0, \'digitsOptional\': false, \'prefix\': \'Rp. \', \'placeholder\': \'0\'"';
        $data['field']['pokok']['red'] = 'required data-inputmask="\'alias\': \'numeric\', \'groupSeparator\': \',\', \'digits\': 0, \'digitsOptional\': false, \'prefix\': \'Rp. \', \'placeholder\': \'0\'"';
        $data['field'] = (object) $data['field'];
        foreach ($data['field'] as $k => $v) {
            $data['field']->$k = (object) $data['field']->$k;
        }

        return $blade->run($data['path'], [
            'data' => $data,
            'Request' => $Request,
            'Session' => $Session,

        ]);
    }


    public function Laporan($Request, $Session, $blade)
    {
        $data = [
            'judul' => 'Laporan Rekap Penjualan',
            'induk' => 'Hasil Sistem',
            'path' => 'Pages.LapRekap',
            'link' => 'LapRekap',
            'icon' => 'fas fa-fw fa-home',

        ];
        $data['filter'] = [];
        $data['filter']['tgl'][0] = "";
        $data['filter']['tgl'][1] = "";
        $data['filter']['idBarang'] = "";
        $data['filter']['idNamaBarang'] = "";
        $data['filter']['idKategori'] = "";
        if (isset($Request->filter)) {
            foreach ($Request->filter as $k => $v) {
                $data['filter'][$k] = (array) $v;
            }
        }

        $data['barang'] = $this->models->Barangs;
        $data['barang']->data = $data['barang']->all();
        $data['kategori'] = $this->models->Kategoris;
        $data['kategori']->data = $data['kategori']->all();
        $data['namaBarang'] = $this->models->namaBarangs;
        $data['namaBarang']->data = $data['namaBarang']->all();

        $data['detail'] = $this->models->Details;

        $data['detail']->data = $data['detail']->all();
        if (!empty($data['filter']['tgl'][0])) {
            $data['detail']->data = $data['detail']->data->where('tanggal', '>=', $data['filter']['tgl'][0]);
        }
        if (!empty($data['filter']['tgl'][1])) {
            $data['detail']->data = $data['detail']->data->where('tanggal', '<=', $data['filter']['tgl'][1]);
        }
        if (!empty($data['filter']['idBarang'])) {
            $data['detail']->data = $data['detail']->data->whereIn('idBarang', $data['filter']['idBarang']);
            $data['Barang'] = $data['barang']->data->whereIn('idBarang', $data['filter']['idBarang'])->implode('ket2', ', ');
            $data['filter']['idKategori'] = $data['detail']->data->unique('idKategori')->pluck('idKategori')->toArray();
            $data['filter']['idNamaBarang'] = $data['detail']->data->unique('idNamaBarang')->pluck('idNamaBarang')->toArray();
        }
        if (!empty($data['filter']['idNamaBarang'])) {
            $data['detail']->data = $data['detail']->data->whereIn('idNamaBarang', $data['filter']['idNamaBarang']);
            $data['NamaBarang'] = $data['namaBarang']->data->whereIn('idNamaBarang', $data['filter']['idNamaBarang'])->unique('namaBarang')->implode('namaBarang', ', ');
            $data['filter']['idKategori'] = $data['namaBarang']->data->whereIn('idNamaBarang', $data['filter']['idNamaBarang'])->unique('idKategori')->pluck('idKategori')->toArray();
        }
        if (!empty($data['filter']['idKategori'])) {
            $data['detail']->data = $data['detail']->data->whereIn('idKategori', $data['filter']['idKategori']);
            $data['Kategori'] = $data['kategori']->data->whereIn('idKategori', $data['filter']['idKategori'])->implode('kategori', ', ');
        }

        $data['detail']->data = $data['detail']->data->map(function ($detail) {
            $detail->id = Fungsi::HapusHuruf($detail->idPenjualan);

            $detail->total = $detail->qty * $detail->harga;
            return $detail;
        });

        $data['detail']->data = $data['detail']->data->where('idBarang', '!=', '')->sortBy('id')->values();

        if (isset($Request->ttd)) {
            file_put_contents('ttd.json', json_encode($Request->ttd));
        }
        $data['ttd'] = json_decode(file_get_contents('ttd.json'));
        return $blade->run($data['path'], [
            'data' => $data,
            'Request' => $Request,
            'Session' => $Session,

        ]);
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
