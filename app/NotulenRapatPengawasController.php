<?php

namespace app;


class NotulenRapatPengawasController extends Controller
{
    public function __construct()
    {
        $this->judul = "Notulen Rapat Pengawas dan Keputusan";
        $this->allowedWhere = ['tanggal'];
        $this->selectFilter = [];
        $this->fulltext = '`tempat`, `sifat`, `pengawasHadir`, `pimpinanRapat`, `undanganHadir`, `acara`, `keputusan`';
        $this->mainModel = 'app\Model\NotulenRapatPengawas';
        $this->hapusHuruf = [];
        $this->formatUang = [];
        $this->except = ['idNotulen'];
        $this->exceptExcel = ['ttdNotulis', 'ttdKetua'];
        $this->tambahan = [
            // 'fieldsAnggota' => ['jabatan', 'alamat', 'ttd', 'nama', 'anjuran'],
            // 'fieldsPengurus' => ['tanggapan', 'ttdPengurus'],

        ];


        $this->Link = 'NotulenRapatPengawas';
        $this->files = ['lampiran'];
        $this->SortBy = 'tanggal';
        $this->selectWhere = [];

        $this->tambahan['pengawas'] = $this->getDB()->run("SELECT nama FROM anggota WHERE noAnggota IS NOT NULL AND noAnggota <> '' AND level IN ('Pengawas') ORDER BY nama ASC");
        $this->tambahan['pengawas'] = collect($this->tambahan['pengawas'])->map(function ($item) {
            return $item = $item->nama;
        })->toArray();
    }
    public function setModelBefore($x)
    {
        // $x->Addwith('anggota', "nama", ["idAnggota", 'idAnggota'], "app\Model\AnggotaNew");
        // $x->Addwith('pengurus', "nama", ["idPengurus", 'idAnggota'], "app\Model\AnggotaNew");
        return $x;
    }
    public function setModelAfter($x)
    {
        $x->data = $x->data->map(function ($item) {

            $item->pengawasHadir = explode(';', $item->pengawasHadir);


            return $item;
        });
        return $x;
    }
    public function setModelForExcel($x)
    {
        $x = $x->map(function ($item) {

            $item->pengawasHadir = implode(',', $item->pengawasHadir);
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
