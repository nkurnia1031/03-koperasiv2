<?php

namespace app;


class PegawaiController extends Controller
{
    public function __construct()
    {
        $this->judul = "Data Pegawai";
        $this->allowedWhere = ['level'];
        $this->selectFilter = ['level'];
        $this->fulltext = '`nama`, `jk`, `agama`, `noKTP`, `tempatLahir`, `alamat`, `kelurahan`, `kecamatan`, `noTelepon`, `email`, `npwp`, `nomorPekerja`';
        $this->mainModel = 'app\Model\AnggotaNew';
        $this->hapusHuruf = [];
        $this->formatUang = [];
        $this->except = ['noAnggota', 'idAnggota', 'namaKartu', 'kodePos', 'kota', 'statusTempatTinggal', 'pendidikan', 'statusPerkawinan', 'namaAhliWaris', 'hubunganAhliWaris', 'unit', 'pengangkatanKaryawanTetap', 'simpananPokok', 'saldoAwal', 'created_at', 'updated_at'];
        $this->exceptExcel = ['ttdNotulis', 'ttdKetua'];
        $this->tambahan = [
            // 'fieldsAnggota' => ['jabatan', 'alamat', 'ttd', 'nama', 'anjuran'],
            // 'fieldsPengurus' => ['tanggapan', 'ttdPengurus'],

        ];


        $this->Link = 'Pegawai';
        $this->files = ['foto'];
        $this->SortBy = 'nama';
        $this->selectWhere = [
            'level' => " where level in ('Admin','Management')"
        ];

        // $this->tambahan['pengawas'] = $this->getDB()->run("SELECT nama FROM anggota WHERE level IN ('Pengawas')  ORDER BY nama ASC");
        // $this->tambahan['pengawas'] = collect($this->tambahan['pengawas'])->map(function ($item) {
        //     return $item = $item->nama;
        // })->toArray();
    }
    public function setModelBefore($x)
    {

        $x->setSelect("idAnggota," . $x->fields->except($this->except)->implode('name', ','));
        $statement = $x->getStatement();
        $statement->in(" entitas =?", 'Anggota');
        $x->setStatement($statement);
        // $x->Addwith('anggota', "nama", ["idAnggota", 'idAnggota'], "app\Model\AnggotaNew");
        // $x->Addwith('pengurus', "nama", ["idPengurus", 'idAnggota'], "app\Model\AnggotaNew");
        return $x;
    }
    public function setModelAfter($x)
    {
        $x->data = $x->data->map(function ($item) {

            $item->password  = "*******";


            return $item;
        });
        return $x;
    }
    public function penambahanInput($Request)
    {
        return $Request;
    }
    // public function setModelForExcel($x)
    // {
    //     $x = $x->map(function ($item) {

    //         $item->pengawasHadir  = implode(',', $item->pengawasHadir);
    //         return $item;
    //     });
    //     return $x;
    // }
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
