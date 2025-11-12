<?php

namespace app;


class LogController extends Controller
{
    public function __construct()
    {
        $this->judul = "Log";
        $this->allowedWhere = ['tipe', 'entitas', 'aksi'];
        $this->selectFilter = ['tipe', 'entitas', 'aksi'];
        $this->fulltext = ' `tambahan`';
        $this->mainModel = 'app\Model\Log';
        $this->hapusHuruf = [];
        $this->formatUang = [];
        $this->except = ['idLog'];
        $this->exceptExcel = ['ttdNotulis', 'ttdKetua'];
        $this->tambahan = [
            // 'fieldsAnggota' => ['jabatan', 'alamat', 'ttd', 'nama', 'anjuran'],
            // 'fieldsPengurus' => ['tanggapan', 'ttdPengurus'],

        ];


        $this->Link = 'Log';
        $this->files = [];
        $this->SortBy = 'idLog';
        $this->SortWith = 'DESC';
        $this->Limit = '100';
        $this->selectWhere = [];

        // $this->tambahan['pengawas'] = $this->getDB()->run("SELECT nama FROM anggota WHERE level IN ('Pengawas')  ORDER BY nama ASC");
        // $this->tambahan['pengawas'] = collect($this->tambahan['pengawas'])->map(function ($item) {
        //     return $item = $item->nama;
        // })->toArray();
    }
    public function Index($Request, $Session, $blade)
    {
        $data = [
            'judul' => $this->judul,
            'induk' => '',
            'path' => "Pages.$this->Link.Index",
            'link' => $this->Link,
            'icon' => 'fas fa-fw fa-home',

        ];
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
    public function setModelBefore($x)
    {
        $x->Addwith('anggota', "nama", ["idAnggota", 'idAnggota'], "app\Model\AnggotaNew");
        // $x->Addwith('pengurus', "nama", ["idPengurus", 'idAnggota'], "app\Model\AnggotaNew");
        // $cekLog = $x->getDB()->run("SELECT * FROM `log` WHERE entitas = 'Anggota' and aksi='Update Data' AND MATCH(tambahan) AGAINST('rendi' IN NATURAL LANGUAGE MODE);
        // ");
        // dd($cekLog);
        return $x;
    }
    public function setModelAfter($x)
    {

        $x->data = $x->data->map(function ($item) {
            if ($item->tipe == 'Normal') {
                // $item->tambahan = "-";

            }
            $item->tambahan = json_encode(json_decode($item->tambahan), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);


            return $item;
        });
        return $x;
    }
    public function setModelForExcel($x)
    {
        $x = $x->map(function ($item) {

            // $item->pengawasHadir = implode(',', $item->pengawasHadir);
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
