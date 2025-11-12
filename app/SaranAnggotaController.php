<?php

namespace app;



class SaranAnggotaController extends Controller
{
    public function __construct()
    {
        $this->judul = "Saran - Saran Anggota";
        $this->allowedWhere = ['tanggal'];
        $this->selectFilter = [];
        $this->fulltext = '`saran`, `tanggapan`';
        $this->mainModel = 'app\Model\SaranAnggota';
        $this->hapusHuruf = [];
        $this->formatUang = ['harga', 'harga2'];
        $this->except = ['idSaranAnggota'];
        $this->exceptExcel = ['ttdAnggota', 'ttdPengurus'];
        $this->tambahan = [
            'fieldsAnggota' => ['saran', 'ttdAnggota'],
            'fieldsPengurus' => ['tanggapan', 'ttdPengurus'],
        ];


        $this->Link = 'SaranAnggota';
        $this->files = [];
        $this->SortBy = 'tanggal';
        $this->selectWhere = [];
    }
    public function setModelBefore($x)
    {
        $x->Addwith('anggota', "nama", ["idAnggota", 'idAnggota'], "app\Model\AnggotaNew");
        $x->Addwith('pengurus', "nama", ["idPengurus", 'idAnggota'], "app\Model\AnggotaNew");
        return $x;
    }
    public function setModelAfter($x)
    {
        $x->data = $x->data->map(function ($item) {
            if ($_SESSION['admin']->idAnggota == $item->idAnggota) {
                $item->sama = true;
            } else {
                $item->sama = false;
            }
            if ($item->pengurus->isNotEmpty()) {
                $item->idPengurus = $item->pengurus[0]->nama;
            } else {
                $item->idPengurus = "";
            }
            if ($item->anggota->isNotEmpty()) {
                $item->idAnggota = $item->anggota[0]->nama;
            } else {
                $item->idAnggota = "";
            }

            return $item;
        });
        return $x;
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
