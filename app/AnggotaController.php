<?php

namespace app;

use app\Model\AnggotaNew;
use app\Model\Rekening;
use app\Fungsi;
use app\DB;
use \ParagonIE\EasyDB\EasyStatement;


class AnggotaController extends Controller
{
    protected $judul;
    public function __construct()
    {
        $this->judul = "Data Anggota";
        $this->Link = 'Anggota';
        $this->formatUang = [];
        $this->exceptExcel = [];
        $this->files = [];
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
    public function prepareFilter($fields, $db, $tb)
    {
        $allowedWhere = ['jk', 'kecamatan', 'kelurahan', 'level', 'kota', 'unit', 'directHire', 'status'];

        $data['filter'] = $fields->only($allowedWhere)->toArray();
        $data['select'] = ['jk', 'kecamatan', 'kelurahan', 'level', 'kota', 'unit', 'directHire', 'status'];
        $data['filter'] = serialize($data['filter']);
        $data['filter'] = unserialize($data['filter']);
        foreach ($data['select'] as $k) {
            $data['filter'][$k]->type = 'select';
            $data['filter'][$k]->isi = $db->run("SELECT DISTINCT $k FROM $tb WHERE noAnggota IS NOT NULL AND noAnggota <> '' AND level!='Admin' AND level!='Management' ORDER BY $k ASC");
            // $data['filter'][$k]->isi = $db->run("SELECT DISTINCT $k FROM  $tb  ORDER BY $k ASC");
            $data['filter'][$k]->isi = collect($data['filter'][$k]->isi)->pluck($k)->toArray();
        }
        return $data['filter'];
    }

    public function setFieldsForExcel($fields)
    {
        $rekening = new Rekening;
        $rekeningFields = collect($rekening->fields)->only(['noRekening', 'atasNama', 'bank'])->values();

        return $fields->merge($rekeningFields)->merge([
            (object) ['name' => 'totalSim', 'label' => 'Total Simpanan'],
        ])->values();
    }

    public function setModelForExcel($data)
    {
        foreach ($data as $anggota) {
            $rekening = $anggota->rek ?? null;
            $anggota->noRekening = $rekening->noRekening ?? '-';
            $anggota->atasNama = $rekening->atasNama ?? '-';
            $anggota->bank = $rekening->bank ?? '-';
        }

        return $data;
    }

    public function IndexApi($Request, $Session, $blade)
    {
        $data['request'] = [
            'q' => '',
            'SortBy' => 'noAnggota',
            'SortWith' => 'DESC',
            'limit' => '500',
            'verif' => true
        ];
        $data['data'] = new AnggotaNew;
        $data['data']->fields = collect($data['data']->fields)->except([$data['data']->primary, 'idAnggotaNew']);

        if (!empty($Request)) {
            $data['request'] = (array) $Request;
        }
        $allowedSortOrders = ['ASC', 'DESC'];
        if (!in_array($data['request']['SortWith'], $allowedSortOrders)) {
            $data['request']['SortWith'] = 'DESC';
        }
        $data['filter'] = $this->prepareFilter($data['data']->fields, $data['data']->getDB(), $data['data']->getTable());



        $where = EasyStatement::open()->setEmptyInStatementsAllowed(true);
        $AfterWhere = EasyStatement::open()->setEmptyInStatementsAllowed(true);
        if (!empty($data['request']['q'])) {
            $where->with(" MATCH(`nama`, `namaKartu`, `noKTP`, `alamat`, `noTelepon`, `email`, `namaAhliWaris`, `npwp`, `unit`,`bagian`, `nomorPekerja`) AGAINST (? IN BOOLEAN MODE)", $data['request']['q']);
        }
        foreach ($data['filter'] as $k) {
            if (!empty($data['request'][$k->name])) {
                switch ($k->type) {
                    case 'date':
                        $data['request'][$k->name] = explode(' - ', $data['request'][$k->name]);
                        $data['request'][$k->name][0] = date_create($data['request'][$k->name][0])->format('Y-m-d');
                        $data['request'][$k->name][1] = date_create($data['request'][$k->name][1])->format('Y-m-d');
                        $where->with($k->name . ' BETWEEN ? and ?', $data['request'][$k->name][0], $data['request'][$k->name][1]);
                        break;

                    default:
                        $where->in($k->name . ' IN (?*)', $data['request'][$k->name]);
                        break;
                }
            }
        }
        $where->with(" noAnggota IS NOT NULL and noAnggota <> '' and level!='Admin' and level!='Management' ");
        $AfterWhere->with("ORDER BY {$data['data']->getDB()->escapeIdentifier($data['request']['SortBy'])} {$data['request']['SortWith']} limit ?", $data['request']['limit']);
        $idNot = AnggotaNew::getBelumVerif()->pluck('idAnggota')->toArray();
        if ($data['request']['verif'] === 'false') {
            $where->in('idAnggota  IN (?*)', $idNot);
            $data['request']['verif'] = false;
        } else {
            if (!empty($idNot)) {

                $where->in('idAnggota Not IN (?*)', $idNot);
            }
        }
        $data['data']->setStatement($where);
        $data['data']->setStatementAfter($AfterWhere);
        $data['data']->all();
        $data['data']->WithRek();
        $data['data']->WithTotal();

        $data['data']->data = $data['data']->data->values();



        $data['filter'] = array_values($data['filter']);
        $data['data']->fields = $data['data']->fields->except(['password']);
        $out = [
            'fields' => $data['data']->fields->values(),
            'data' => $data['data']->data,
            'filter' => $data['filter'],
            'primary' => $data['data']->primary,
            'request' => $data['request'],
        ];
        if ($GLOBALS['hal'] == 'Anggota-XLSX') {
            $this->exportXKSX($out);
            die();
        }
        if ($GLOBALS['hal'] == 'Anggota-Cetak') {
            $this->Cetak($out, $blade);
            die();
        }
        echo json_encode(
            ['status' => true, 'data' => $out]
        );
    }
    public function Cetak($data, $blade)
    {
        $data2 = [
            'judul' => '' . $this->judul,
            'path' => 'Pages.Anggota.Cetak',
            'icon' => 'fas fa-fw fa-home',
            'tglExport' => date('d/m/Y H:i:s')

        ];
        $data = array_merge($data, $data2);
        foreach ($data['filter'] as $v => $k) {
            if (array_key_exists($k->name, $data['request'])) {
                $val = $data['request'][$k->name];
            } else {
                $val = "-";
            }
            if (is_array($val)) {
                $val = implode(', ', $val);
            }
            $data['filter'][$v]->val = $val;
        }

        echo $blade->run($data['path'], [
            'data' => $data,

        ]);
    }

    public function CRUD($Request, $Session, $blade)
    {
        // sleep(5);
        $status = true;
        $model = new AnggotaNew;
        foreach (['harga', 'harga2'] as $k) {
            if (isset($Request->input->$k)) {
                $Request->input->$k = Fungsi::HapusHuruf($Request->input->$k);
            }
        }
        $out = ['msg' => ''];

        foreach (['fileSurat'] as $k) {
            if (!empty($_FILES['input']['name'][$k])) {
                $cek = Fungsi::upload($_FILES['input'], $k);
                if ($cek->status) {
                    $Request->input->$k = $cek->nama;
                } else {
                    $status = false;
                    $out['msg'] .= $cek->error . "\n";;
                }
            }
        }
        if (isset($Request->update)) {
            $_SERVER['REQUEST_METHOD'] = 'PUT';
        }
        $aksi = ['PUT' => 'Update Data', 'update' => 'Update Data', 'DELETE' => 'Menghapus Data', 'POST' => 'Menambahkan Data'];
        if ($status) {
            try {
                switch ($_SERVER['REQUEST_METHOD']) {
                    case 'PUT':
                        $where = EasyStatement::open()->with(" $model->primary = ?", $Request->key);
                        $model->setStatement($where);
                        $model->all();
                        $Request->cek = json_decode(json_encode($model->data->first()), true);
                        $model->upData($Request, [$model->primary => $Request->key]);
                        $model->all();
                        $out['msg'] .= "Data Berhasil Update";
                        $out['filter'] = $this->prepareFilter(collect($model->fields), $model->getDB(), $model->getTable());
                        $out['filter'] = array_values($out['filter']);

                        $out['data'] = $model->data->first();
                        break;
                    case 'DELETE':
                        $this->assertNoUmrohReferences($model->getDB(), $Request->key);
                        $model->delData([$model->primary => $Request->key]);
                        $out['filter'] = $this->prepareFilter(collect($model->fields), $model->getDB(), $model->getTable());
                        $out['filter'] = array_values($out['filter']);
                        $out['msg'] .= "Data berhasil dihapus";
                        break;
                    case 'POST':

                        $id = $model->addData($Request);
                        $where = EasyStatement::open()->with(" $model->primary = ?", $id);
                        $model->setStatement($where);
                        $model->all();
                        $out['msg'] .= "Data Berhasil ditambahkan";
                        $out['filter'] = $this->prepareFilter(collect($model->fields), $model->getDB(), $model->getTable());
                        $out['filter'] = array_values($out['filter']);


                        $out['data'] = $model->data->first();
                        break;
                    default:
                        break;
                }
                DB::con()->insert('log', [
                    'tipe' => 'Normal',
                    'entitas ' => 'Anggota',
                    'aksi' => $aksi[$_SERVER['REQUEST_METHOD']],
                    'tambahan'   => json_encode([
                        'request' => $Request,
                        'device'  => [
                            'ip'         => $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0',
                            'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown',
                            'method'     => $_SERVER['REQUEST_METHOD'] ?? 'CLI',
                            'uri'        => $_SERVER['REQUEST_URI'] ?? '-',
                        ]
                    ]),
                    'idAnggota ' => $_SESSION['admin']->idAnggota ?? 0,
                    'created_at ' => date('Y-m-d H:i:s'),

                ]);
            } catch (\Exception $th) {

                DB::con()->insert('log', [
                    'tipe' => 'Error',
                    'entitas ' => 'Anggota',
                    'aksi' => $aksi[$_SERVER['REQUEST_METHOD']],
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
                    'idAnggota ' => $_SESSION['admin']->idAnggota ?? 0,
                    'created_at ' => date('Y-m-d H:i:s'),

                ]);
                $GLOBALS['msg']->error("<strong>Gagal</strong>: " . $th->getMessage());
            }
        }


        echo json_encode(
            ['status' => $status, 'data' => $out]
        );
    }

    protected function assertNoUmrohReferences($db, $idAnggota)
    {
        try {
            $row = $db->safeQuery("
                SELECT
                    (SELECT COUNT(*) FROM umroh_tabungan WHERE idAnggota = ?) AS jumlahTabungan,
                    (SELECT COUNT(*) FROM umroh_tabungan_tiket WHERE idAnggota = ?) AS jumlahTiket
            ", [$idAnggota, $idAnggota]);
        } catch (\Throwable $th) {
            // Instalasi lama yang belum memiliki modul Umroh tetap dapat menghapus anggota.
            return;
        }

        $row = collect($row)->first();
        $jumlahTabungan = (int) ($row->jumlahTabungan ?? 0);
        $jumlahTiket = (int) ($row->jumlahTiket ?? 0);
        if ($jumlahTabungan > 0 || $jumlahTiket > 0) {
            throw new \Exception(
                'Anggota tidak dapat dihapus karena masih memiliki '
                . $jumlahTabungan . ' tabungan Umroh dan '
                . $jumlahTiket . ' tiket Umroh. Nonaktifkan anggota atau selesaikan proses pembatalan terlebih dahulu.'
            );
        }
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
