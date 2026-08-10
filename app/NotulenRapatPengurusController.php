<?php

namespace app;


class NotulenRapatPengurusController extends Controller
{
    public function __construct()
    {
        $this->judul = "Notulen Rapat Pengurus dan Keputusan";
        $this->allowedWhere = ['tanggal'];
        $this->selectFilter = [];
        $this->fulltext = '`tempat`, `sifat`, `pengurusHadir`, `pimpinanRapat`, `undanganHadir`, `acara`, `keputusan`';
        $this->mainModel = 'app\Model\NotulenRapatPengurus';
        $this->hapusHuruf = [];
        $this->formatUang = [];
        $this->except = ['idNotulen'];
        $this->exceptExcel = ['ttdNotulis', 'ttdKetua'];
        $this->tambahan = [
            // 'fieldsAnggota' => ['jabatan', 'alamat', 'ttd', 'nama', 'anjuran'],
            // 'fieldsPengurus' => ['tanggapan', 'ttdPengurus'],

        ];


        $this->Link = 'NotulenRapatPengurus';
        $this->files = ['lampiran'];
        $this->SortBy = 'tanggal';
        $this->selectWhere = [];

        $this->tambahan['pengurus'] = $this->getDB()->run("SELECT nama FROM anggota WHERE noAnggota IS NOT NULL AND noAnggota <> '' AND level NOT IN ('Anggota','Admin','Pengawas','Manajemen') ORDER BY nama ASC");
        $this->tambahan['pengurus'] = collect($this->tambahan['pengurus'])->map(function ($item) {
            return $item = $item->nama;
        })->toArray();
        $this->tambahan['jumlah'] = $this->getDB()->run("SELECT count(idAnggota) as jum FROM anggota WHERE noAnggota IS NOT NULL AND noAnggota <> '' AND level NOT IN ('Admin','Manajemen')")[0]->jum;
        ;
    }
    public function setModelBefore($x)
    {
        // $x->Addwith('anggota', "nama", ["idAnggota", 'idAnggota'], "app\Model\AnggotaNew");
        // $x->Addwith('pengurus', "nama", ["idPengurus", 'idAnggota'], "app\Model\AnggotaNew");
        return $x;
    }
    public function setModelAfter($x)
    {
        $x->fields['jumlahAnggota']->val = $this->tambahan['jumlah'];
        $x->data = $x->data->map(function ($item) {

            $item->pengurusHadir = explode(';', $item->pengurusHadir);


            return $item;
        });
        return $x;
    }
    public function setModelForExcel($x)
    {
        $x = $x->map(function ($item) {

            $item->pengurusHadir = implode(',', $item->pengurusHadir);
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
