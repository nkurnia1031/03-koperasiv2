<?php

/**
 *
 */

namespace app;

use app\Model\Anggota as Anggotas;
use app\Model\Rekening as Rekenings;
use app\Model\Verifikasi as Verifikasis;

class Anggota
{
    public $models;
    public function __construct()
    {
        $this->models = (object) [];
        $this->models->Anggota = new Anggotas;
        $this->models->Rekening = new Rekenings;
        $this->models->Verifikasi = new Verifikasis;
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


        $data['data'] = $this->models->Anggota;
        $data['data']->data = $data['data']->all2();
        // dd(collect($data['data']->fields)->pluck('label')->toJson());


        if (isset($Request->input)) {
            $primary = $data['data']->primary;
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
                    $x = $data['key']->$v;
                    $data['data']->fields->$v->val = $x;
                }
                $data['data']->fields->idPegawai->small = "";
            }
        }
        $exp = [];

        $data['data']->fields = collect($data['data']->fields)->except($exp);

        return $blade->run($data['path'], [
            'data' => $data,
            'Request' => $Request,
            'Session' => $Session,
            'id' => $data['data']->primary,

        ]);
    }
    public function Form($Request, $Session, $blade)
    {
        $data = [
            'judul' => 'Form Anggota',
            'induk' => 'Master',
            'path' => 'Pages.Anggota.Form',
            'link' => 'Anggota',
            'icon' => 'fas fa-fw fa-home',

        ];

        $data['data'] = $this->models->Anggota;
        $data['data']->data =  $data['data']->all2();
        $data['rekening'] = $this->models->Rekening;
        $data['anggota'] = $data['data'];





        if (isset($Request->input)) {
            $primary = $data['data']->primary;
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
                foreach ($data['anggota']->fields  as $v => $k) {
                    $x = $data['key']->$v;
                    $data['anggota']->fields->$v->val = $x;
                }
                $data['anggota']->fields->password->red = "";
                foreach ($data['rekening']->fields  as $v => $k) {
                    $x = $data['key']->rek->$v;
                    $data['rekening']->fields->$v->val = $x;
                }
            }
        }
        $data['rekening']->fields = collect($data['rekening']->fields)->except(['idRekening', 'idAnggota', 'updated_at', 'created_at']);

        $data['anggota']->fields = collect($data['anggota']->fields)->except(['idAnggota', 'foto', 'updated_at', 'created_at']);


        return $blade->run($data['path'], [
            'data' => $data,
            'Request' => $Request,
            'Session' => $Session,
            'id' => $data['data']->primary,

        ]);
    }
    public function Profil($Request, $Session, $blade)
    {
        $data = [
            'judul' => 'Profil',
            'induk' => 'Profil',
            'path' => 'Pages.Anggota.Profil',
            'link' => 'Profil',
            'icon' => 'fas fa-fw fa-user',

        ];

        $data['data'] = $this->models->Anggota;
        $data['data']->data =  $data['data']->all2()->where('idAnggota', $Session['admin']->idAnggota);
        if ($Session['admin']->level == 'Admin') {
            if (isset($Request->key)) {
                $data['data']->data =  $data['data']->all2()->where('idAnggota', $Request->key);
            }
        }
        $data['rekening'] = $this->models->Rekening;
        $data['anggota'] = $data['data'];


        $data['key'] = $data['data']->data->first();
        if (empty($data['key'])) {
            echo "<script>location.href = '$data[link]';</script>";
            die();
        } else {
            foreach ($data['anggota']->fields  as $v => $k) {
                $x = $data['key']->$v;
                $data['anggota']->fields->$v->val = $x;
            }
            $data['anggota']->fields->password->red = "";
            foreach ($data['rekening']->fields  as $v => $k) {
                $x = $data['key']->rek->$v;
                $data['rekening']->fields->$v->val = $x;
            }
        }
        $data['rekening']->fields = collect($data['rekening']->fields)->except(['idRekening', 'idAnggota', 'updated_at', 'created_at']);

        if ($GLOBALS['hal'] == 'Profil-Update') {
            $data['path'] = "Pages.Anggota.Form2";
            $data['judul'] = "Update Profil";
            $data['anggota']->fields = collect($data['anggota']->fields)->except(['idAnggota', 'level', 'simpananPokok', 'noAnggota', 'foto', 'updated_at', 'created_at']);
        } else {
            $data['anggota']->fields = collect($data['anggota']->fields)->except(['idAnggota', 'level', 'simpananPokok', 'foto', 'updated_at', 'created_at']);
        }


        return $blade->run($data['path'], [
            'data' => $data,
            'Request' => $Request,
            'Session' => $Session,
            'id' => $data['data']->primary,

        ]);
    }
    public function CetakAll($Request, $Session, $blade)
    {
        $data = [
            'judul' => 'Form Anggota',
            'induk' => 'Master',
            'path' => 'Pages.Anggota.CetakAll',
            'link' => 'Anggota',
            'icon' => 'fas fa-fw fa-home',

        ];

        $data['data'] = $this->models->Anggota;
        $data['data']->data =  $data['data']->all2();
        if ($GLOBALS['hal'] == 'Master-Anggota-Cetak') {
            $data['data']->data = $data['data']->data->where('idAnggota', $Session['admin']->idAnggota);
        }
        if (isset($Request->key)) {
            $data['data']->data = $data['data']->data->where('idAnggota', $Request->key);
        }

        $data['data']->fields2 = collect($data['data']->fields)->only(['unit', 'nomorPekerja', 'pengangkatanKaryawanTetap']);
        $data['data']->fields = collect($data['data']->fields)->except(['idAnggota', 'kelurahan', 'kecamatan', 'kota', 'tanggalLahir', 'agama', 'noAnggota', 'foto', 'updated_at', 'created_at', 'kodePos', 'password', 'level', 'unit', 'nomorPekerja', 'pengangkatanKaryawanTetap', 'simpananPokok']);
        $data['rekening'] = $this->models->Rekening;

        $data['rekening']->fields = collect($data['rekening']->fields)->except(['idRekening', 'idAnggota', 'updated_at', 'created_at']);

        return $blade->run($data['path'], [
            'data' => $data,
            'Request' => $Request,
            'Session' => $Session,
            'id' => $data['data']->primary,

        ]);
    }
    public function CRUD($Request, $Session, $blade)
    {
        $Anggota = $this->models->Anggota;
        $Rekening = $this->models->Rekening;
        foreach (['noKTP', 'kodePos', 'nomorPekerja'] as $k) {
            if (isset($Request->input->$k)) {
                $Request->input->$k = Fungsi::HapusHuruf($Request->input->$k);
            }
        }
        foreach (['pns', 'statusAkses'] as $k) {
            if (isset($Request->input->$k)) {
                $Request->input->$k = $Request->input->$k == "on" ? true : false;
            }
        }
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
        if (!empty($_FILES['input']['name'][0])) {
            $Request->input->foto = Fungsi::upload($_FILES['input'], 0)->nama;
        }

        switch ($Request->aksi) {
            case 'update':

                $Anggota->upData($Request);
                $Rekening->upData($Request);

                break;
            case 'delete':
                $Anggota->delData($Request->key);
                break;

            default:
                $id = $Anggota->addData($Request);
                $Request->input->idAnggota = $id;
                $Rekening->addData($Request);

                break;
        }
        $link = $_SERVER['HTTP_REFERER'];
        if (isset($Request->link)) {
            $link = $Request->link;
        }
        $GLOBALS['msg']->success('Berhasil');
        echo "<script>location.href='$link'</script>";
    }
    public function Verifikasi($Request, $Session, $blade)
    {
        $Anggota = $this->models->Verifikasi;
        $Request->input = (object)[
            'idAnggota' => $Request->key,
            'oleh' => $Session['admin']->idAnggota,
        ];
        $Anggota->addData($Request);
        $link = $_SERVER['HTTP_REFERER'];
        if (isset($Request->link)) {
            $link = $Request->link;
        }
        $GLOBALS['msg']->success('Berhasil');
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
