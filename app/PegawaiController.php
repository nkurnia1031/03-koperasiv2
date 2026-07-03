<?php

namespace app;

use app\Model\Rekening as Rekenings;

class PegawaiController extends Controller
{
    public function __construct()
    {
        $this->judul = "Daftar Pegawai";
        $this->allowedWhere = ['level'];
        $this->selectFilter = ['level'];
        $this->fulltext = '`nama`, `jk`, `agama`, `noKTP`, `tempatLahir`, `alamat`, `kelurahan`, `kecamatan`, `noTelepon`, `email`, `npwp`, `nomorPekerja`';
        $this->mainModel = 'app\Model\AnggotaNew';
        $this->hapusHuruf = [];
        $this->formatUang = [];
        $this->except = ['modalPenyertaan', 'status', 'directHire', 'nomorPekerja', 'noAnggota', 'idAnggota', 'namaKartu', 'kodePos', 'kota', 'statusTempatTinggal', 'pendidikan', 'statusPerkawinan', 'namaAhliWaris', 'hubunganAhliWaris', 'unit', 'pengangkatanKaryawanTetap', 'simpananPokok', 'saldoAwal', 'created_at', 'updated_at'];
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
    public function Index($Request, $Session, $blade)
    {
        $data = $this->SetIndex($Request, $Session);
        // $data['data'] = new Tahun;
        // $where = EasyStatement::open()->with("ORDER BY `tahun`.`tahun` DESC");
        // $data['data']->setStatement($where);
        // $data['data']->all();
        // $data['data']->fields = collect($data['data']->fields)->except([$data['data']->primary, 'status']);
        $data['rekening'] = new Rekenings;
        $data['rekening']->fields = collect($data['rekening']->fields)->except(['idRekening', 'idAnggota', 'updated_at', 'created_at']);


        return $blade->run($data['path'], [
            'data' => $data,
            'Request' => $Request,
            'Session' => $Session
        ]);
    }

    public function setModelBefore($x)
    {

        $x->setSelect("rekening.*,anggota.idAnggota," . $x->fields->except($this->except)->implode('name', ','));
        $statement = $x->getStatement();
        $statement->in(" level in (?*)", ['Admin', 'Management']);
        $x->setJoin(" Join rekening on rekening.idAnggota = anggota.idAnggota ");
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
        $data['rekening'] = new Rekenings;
        $data['rekening']->fields = collect($data['rekening']->fields)->except(['idRekening', 'idAnggota', 'updated_at', 'created_at']);
        $data['rekening']->fields = $data['rekening']->fields->map(function ($item) {
            $item->req = 'true';
            return $item;
        })->toArray();
        $x->fields =  $x->fields->merge($data['rekening']->fields);
        return $x;
    }
    public function penambahanInput($Request)
    {
        return $Request;
    }
    public function afterInsert($model, $Request, $id)
    {
        if ($Request->input->bank) {
            $rekening = new Rekenings;
            $Request->input->idAnggota = $id;
            $rekening->addData($Request);
        }
        return;
    }
    public function afterUpdate($model, $Request, $id)
    {
        if ($Request->input->bank) {
            $rekening = new Rekenings;
            $Request->input->idAnggota = $id;
            $id = $rekening->upData($Request, ['idAnggota' => $id]);
            if (empty($id)) {
                $rekening->addData($Request);
            }
        }
        return;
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
