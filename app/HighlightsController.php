<?php

namespace app;


class HighlightsController extends Controller
{
    public function __construct()
    {
        $this->judul = "Highlights";
        $this->allowedWhere = [];
        $this->selectFilter = [];
        $this->fulltext = '`caption`, `judul`';
        $this->mainModel = 'app\Model\Highlights';
        $this->hapusHuruf = [];
        $this->formatUang = [];
        $this->except = ['idHighlights'];
        $this->exceptExcel = ['ttdNotulis', 'ttdKetua'];
        $this->tambahan = [
            // 'fieldsAnggota' => ['jabatan', 'alamat', 'ttd', 'nama', 'anjuran'],
            // 'fieldsPengurus' => ['tanggapan', 'ttdPengurus'],

        ];


        $this->Link = 'Highlights';
        $this->files = ['img'];
        $this->SortBy = 'urutan';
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
            'induk' => 'Master',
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
        // $x->Addwith('anggota', "nama", ["idAnggota", 'idAnggota'], "app\Model\AnggotaNew");
        // $x->Addwith('pengurus', "nama", ["idPengurus", 'idAnggota'], "app\Model\AnggotaNew");
        return $x;
    }
    public function setModelAfter($x)
    {
        $x->data = $x->data->map(function ($item) {

            // $item->pengawasHadir = explode(';', $item->pengawasHadir);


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
