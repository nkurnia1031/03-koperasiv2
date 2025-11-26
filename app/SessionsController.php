<?php

namespace app;


class SessionsController extends Controller
{
    public function __construct()
    {
        $this->judul = "Sessions";
        $this->allowedWhere = ['kota'];
        $this->selectFilter = ['kota'];
        $this->fulltext = '`agent`, `kota`';
        $this->mainModel = 'app\Model\Sessions';
        $this->hapusHuruf = [];
        $this->formatUang = [];
        $this->except = ['id', 'token_otp', 'batas_otp', 'cookie'];
        $this->exceptExcel = ['ttdNotulis', 'ttdKetua'];
        $this->tambahan = [
            // 'fieldsAnggota' => ['jabatan', 'alamat', 'ttd', 'nama', 'anjuran'],
            // 'fieldsPengurus' => ['tanggapan', 'ttdPengurus'],

        ];


        $this->Link = 'Sessions';
        $this->files = [];
        $this->SortBy = 'tgl_terakhir';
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
        // $x->setJoin("LEFT JOIN anggota ON anggota.idAnggota = user_session.idAnggota ");
        // $x->setJoin("LEFT JOIN anggota ON anggota.idAnggota = user_session.idAnggota ");
        $x->setStatement($x->getStatement()->with(" idAnggota=? and token_otp is null", $_SESSION['admin']->idAnggota));

        // $x->Addwith('pengurus', "nama", ["idPengurus", 'idAnggota'], "app\Model\AnggotaNew");
        return $x;
    }
    public function setModelAfter($x)
    {
        $x->data = $x->data->map(function ($item) {

            // $item->agent  = str_replace("\n", '<br>', $item->agent);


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
    public function Delete($Request, $Session, $blade)
    {
        $status = true;
        $model = new $this->mainModel;
        $out = ['msg' => ''];
        try {
            $out = $this->hapus($model, $Request, $out);
            DB::con()->insert('log', [
                'tipe' => 'Normal',
                'entitas ' => $model->getTable(),
                'aksi' => 'Menghapus Data',
                'tambahan'   => json_encode([
                    'request' => $Request,
                    'device'  => [
                        'ip'         => $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0',
                        'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown',
                        'method'     => $_SERVER['REQUEST_METHOD'] ?? 'CLI',
                        'uri'        => $_SERVER['REQUEST_URI'] ?? '-',
                    ]
                ]),
                'idAnggota ' => $_SESSION['admin']->idAnggota,
                'created_at ' => date('Y-m-d H:i:s'),

            ]);
        } catch (\Exception $th) {
            // http_response_code(500);
            $status = false;
            $out['msg'] = $th->getMessage();
            DB::con()->insert('log', [
                'tipe' => 'Error',
                'entitas ' => $model->getTable(),
                'aksi' => 'Menghapus Data',
                'tambahan'   => json_encode([
                    'request' => $Request,
                    'message' => $th->getMessage(),
                    'device'  => [
                        'ip'         => $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0',
                        'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown',
                        'method'     => $_SERVER['REQUEST_METHOD'] ?? 'CLI',
                        'uri'        => $_SERVER['REQUEST_URI'] ?? '-',
                    ]
                ]),
                'idAnggota ' => $_SESSION['admin']->idAnggota,
                'created_at ' => date('Y-m-d H:i:s'),

            ]);
        }
        echo json_encode(
            ['status' => $status, 'data' => $out]
        );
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
