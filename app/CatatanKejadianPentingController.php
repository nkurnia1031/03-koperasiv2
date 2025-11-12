<?php

namespace app;



class CatatanKejadianPentingController extends Controller
{
    public function __construct()
    {
        $this->judul = "Catatan Kejadian Penting";
        $this->allowedWhere = ['tanggal'];
        $this->selectFilter = [];
        $this->fulltext = '`uraian`, `penyelesaian`, `ket`';
        $this->mainModel = 'app\Model\CatatanKejadianPenting';
        $this->hapusHuruf = [];
        $this->formatUang = [];
        $this->except = ['idCatatan'];
        $this->exceptExcel = ['ttd', 'ttdPengurus'];
        $this->tambahan = [
            // 'fieldsAnggota' => ['jabatan', 'alamat', 'ttd', 'nama', 'anjuran'],
            // 'fieldsPengurus' => ['tanggapan', 'ttdPengurus'],
        ];


        $this->Link = 'CatatanKejadianPenting';
        $this->files = [];
        $this->SortBy = 'tanggal';
        $this->selectWhere = [];
    }
    public function setModelBefore($x)
    {
        // $x->Addwith('anggota', "nama", ["idAnggota", 'idAnggota'], "app\Model\AnggotaNew");
        // $x->Addwith('pengurus', "nama", ["idPengurus", 'idAnggota'], "app\Model\AnggotaNew");
        return $x;
    }
    public function setModelAfter($x)
    {
        // $x->data = $x->data->map(function ($item) {

        //     if ($item->pengurus->isNotEmpty()) {
        //         $item->idPengurus = $item->pengurus[0]->nama;
        //     } else {
        //         $item->idPengurus = "";
        //     }

        //     return $item;
        // });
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
