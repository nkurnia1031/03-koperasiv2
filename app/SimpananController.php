<?php

namespace app;

use app\Model\Simpanan;
use app\Model\AnggotaNew;
use app\Model\Settings;

use app\Fungsi;
use app\DB;
use \ParagonIE\EasyDB\EasyStatement;
use Box\Spout\Common\Entity\Row;
use Box\Spout\Common\Entity\Style\Border;
use Box\Spout\Common\Entity\Style\CellAlignment;
use Box\Spout\Writer\Common\Creator\Style\BorderBuilder;
use Box\Spout\Common\Entity\Style\Color;
use Box\Spout\Writer\Common\Creator\Style\StyleBuilder;
use Box\Spout\Writer\Common\Creator\WriterEntityFactory;


class SimpananController
{
    protected $judul;
    public function __construct()
    {
        $this->judul = "Simpanan Anggota";
    }
    public function Index($Request, $Session, $blade)
    {
        $data = [
            'judul' => $this->judul,
            'induk' => 'Master',
            'path' => 'Pages.Simpanan.Index',
            'link' => 'Simpanan',
            'icon' => 'fas fa-fw fa-home',

        ];
        // $data['data'] = new Tahun;
        // $where = EasyStatement::open()->with("ORDER BY `tahun`.`tahun` DESC");
        // $data['data']->setStatement($where);
        // $data['data']->all();
        // $data['data']->fields = collect($data['data']->fields)->except([$data['data']->primary, 'status']);
        $data['tahun'] = DB::con()->single('select min(year(created_at)) as thn from anggota ');
        for ($i = $data['tahun']; $i <= date('Y'); $i++) {
            $data['listTahun'][] = $i;
        }
        $data['tahun'] = $data['listTahun'];
        return $blade->run($data['path'], [
            'data' => $data,
            'Request' => $Request,
            'Session' => $Session
        ]);
    }
    public function prepareFilter($fields, $db, $tb)
    {
        $allowedWhere = ['tanggal'];

        $data['filter'] = $fields->only($allowedWhere)->toArray();
        $data['select'] = [];
        $data['filter'] = serialize($data['filter']);
        $data['filter'] = unserialize($data['filter']);
        foreach ($data['select'] as $k) {
            $data['filter'][$k]->type = 'select';
            $data['filter'][$k]->isi = $db->run("SELECT DISTINCT $k FROM  $tb ORDER BY $k ASC");
            $data['filter'][$k]->isi = collect($data['filter'][$k]->isi)->pluck($k)->toArray();
        }
        return $data['filter'];
    }
    public function IndexApi($Request, $Session, $blade)
    {
        // $start = microtime(true);

        // $value = 'Rp. 45,000.00';
        // dd(Fungsi::removeCurrencyFormat($value));
        $data['request'] = [
            'thn' => date('Y'),
            'bln' => date('n'),

        ];
        if (!empty($_SESSION['request'])) {
            $data['request'] = $_SESSION['request'];
            # code...
        }
        // $total = file_get_contents('app/Model/total.php');
        // $total = json_decode($total, true);
        $data['anggota'] = new AnggotaNew;

        // foreach ($total as $k) {
        //     $data['anggota']->getDB()->update('anggota', ['saldoAwal' => $k['total']], ['nomorPekerja' =>  $k['nopek']]);
        // }
        $data['tambahan'] = [];

        $data['data'] = new Simpanan;
        $data['data']->all();
        if ($Session['admin']->level == 'Anggota') {
            $where = EasyStatement::open()->with("  idAnggota=?", $Session['admin']->idAnggota);
            $data['anggota']->setStatement($where);
        }

        $data['anggota']->setSelect('idAnggota,nama,nomorPekerja,saldoAwal,simpananPokok,modalPenyertaan');
        $data['anggota']->setStatement($data['anggota']->getStatement()->with("status='Aktif' and level!='Admin' and  level!='Management' "));
        $data['anggota']->all();
        $data['settings'] = new Settings;
        $data['request']['nominal'] = $data['settings']->GetVal('nominal_simpanan_wajib');
        if (!empty($Request)) {
            $_SESSION['request'] = (array)  $Request;
            $data['request'] = (array) $Request;
            if (!empty($data['request']['nominal'])) {
                # code...
                $data['request']['nominal'] = substr(Fungsi::HapusHuruf($data['request']['nominal']), 0, -2);
                $data['settings']->SetVal('nominal_simpanan_wajib', $data['request']['nominal']);
            }
        }
        $where = EasyStatement::open()->with(" thn=?", $data['request']['thn']);
        $data['data']->setStatement($where);
        $data['data']->all();
        $data['anggota']->WithTotal();
        $data['tambahan']['bulan'] = Fungsi::$bulan;
        // Your code execution here

        // $data['anggota']->data = $data['anggota']->data->map(function ($item) use ($data) {
        //     foreach ($data['tambahan']['bulan'] as $v => $k) {
        //         $item->$k = $data['data']->data->where('idAnggota', $item->idAnggota)->where('bln', $v)->sum('jumlah');
        //         $k2 = 'proses' . $k;
        //         $item->$k2 = false;
        //     }
        //     $item->total = $data['data']->data->where('idAnggota', $item->idAnggota)->sum('jumlah');

        //     return $item;
        // });
        // $end = microtime(true);
        // $executionTime = $end - $start;

        // dd($executionTime);

        $data['tambahan']['simpanan'] = $data['data']->data;
        $out = [
            // 'fields' => $data['data']->fields->values(),
            'data' => $data['anggota']->data,
            'tambahan' => $data['tambahan'],
            'primary' => $data['data']->primary,
            'request' => $data['request'],
        ];
        if ($GLOBALS['hal'] == 'Simpanan-XLSX') {
            $this->exportXKSX($out);
            die();
        }
        if ($GLOBALS['hal'] == 'Simpanan-Cetak') {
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
            'path' => 'Pages.Simpanan.Cetak',
            'icon' => 'fas fa-fw fa-home',
            'tglExport' => date('d/m/Y H:i:s')

        ];
        $data = array_merge($data, $data2);
        // foreach ($data['filter'] as $v => $k) {
        //     if (array_key_exists($k->name, $data['request'])) {
        //         $val = $data['request'][$k->name];
        //     } else {
        //         $val = "-";
        //     }
        //     if (is_array($val)) {
        //         $val = implode(', ', $val);
        //     }
        //     $data['filter'][$v]->val = $val;
        // }

        echo $blade->run($data['path'], [
            'data' => $data,

        ]);
    }

    public function exportXKSX($data)
    {

        // $writer = WriterEntityFactory::createODSWriter();
        // $writer = WriterEntityFactory::createCSVWriter();
        $writer = WriterEntityFactory::createXLSXWriter();
        $writer->openToFile('export/Simpanan.xlsx'); // write data to a file or to a PHP stream
        //$writer->openToBrowser($fileName); // stream data directly to the browser

        $cells = [
            WriterEntityFactory::createCell("Export Data $this->judul"),
        ];
        $style = (new StyleBuilder())
            ->setFontBold()
            ->setFontSize(20)
            ->build();
        /** add a row at a time */
        $singleRow = WriterEntityFactory::createRow($cells, $style);
        $values = ['Tanggal Export', date('d/m/Y H:i:s')];
        $rowFromValues = WriterEntityFactory::createRowFromArray($values);
        $values = ['Tahun', $data['request']['thn']];
        $rowFromValues2 = WriterEntityFactory::createRowFromArray($values);
        // $values = ['Filter Data'];
        // $style = (new StyleBuilder())
        //     ->setFontBold()
        //     ->build();
        // $rowFromValues2 = WriterEntityFactory::createRowFromArray($values, $style);
        $multipleRows = [
            $singleRow,
            $rowFromValues,
            $rowFromValues2,
        ];

        $writer->addRows($multipleRows);
        // foreach ($data['filter'] as $k) {
        //     if (array_key_exists($k->name, $data['request'])) {
        //         $val = $data['request'][$k->name];
        //     } else {
        //         $val = "-";
        //     }
        //     if (is_array($val)) {
        //         $val = implode(', ', $val);
        //     }
        //     $values = [$k->label, $val];
        //     $rowFromValues = WriterEntityFactory::createRowFromArray($values);
        //     $writer->addRow($rowFromValues);
        // }
        // $values = ['Pencarian', $data['request']['q']];
        // $style = (new StyleBuilder())
        //     ->setFontBold()
        //     ->build();
        // $writer->addRow(WriterEntityFactory::createRowFromArray($values, $style));
        // $values = ['Urut Berdasarkan', $data['request']['SortBy']];
        // $rowFromValues = WriterEntityFactory::createRowFromArray($values);
        // $writer->addRow($rowFromValues);
        // $values = ['Urut Dengan', $data['request']['SortWith']];
        // $rowFromValues = WriterEntityFactory::createRowFromArray($values);
        // $writer->addRow($rowFromValues);
        // $values = ['Limit Data', $data['request']['limit']];
        // $rowFromValues = WriterEntityFactory::createRowFromArray($values);
        // $writer->addRow($rowFromValues);
        // $values = [''];
        // $rowFromValues = WriterEntityFactory::createRowFromArray($values);
        // $writer->addRow($rowFromValues);
        $border = (new BorderBuilder())
            ->setBorderBottom(Color::BLACK, Border::WIDTH_THIN, Border::STYLE_SOLID)
            ->setBorderTop(Color::BLACK, Border::WIDTH_THIN, Border::STYLE_SOLID)
            ->setBorderLeft(Color::BLACK, Border::WIDTH_THIN, Border::STYLE_SOLID)
            ->build();
        $border2 = (new BorderBuilder())
            ->setBorderBottom(Color::BLACK, Border::WIDTH_THIN, Border::STYLE_SOLID)
            ->setBorderTop(Color::BLACK, Border::WIDTH_THIN, Border::STYLE_SOLID)
            ->setBorderRight(Color::BLACK, Border::WIDTH_THIN, Border::STYLE_SOLID)
            ->build();
        $border3 = (new BorderBuilder())
            ->setBorderLeft(Color::BLACK, Border::WIDTH_THIN, Border::STYLE_SOLID)

            ->setBorderBottom(Color::BLACK, Border::WIDTH_THIN, Border::STYLE_SOLID)
            ->setBorderTop(Color::BLACK, Border::WIDTH_THIN, Border::STYLE_SOLID)
            ->setBorderRight(Color::BLACK, Border::WIDTH_THIN, Border::STYLE_SOLID)
            ->build();
        $style = (new StyleBuilder())
            ->setFontBold()
            ->setBorder($border)
            ->build();

        $style2 = (new StyleBuilder())
            ->setFontBold()
            ->setBorder($border2)
            ->build();
        $style3 = (new StyleBuilder())
            ->setFontBold()
            ->setBorder($border3)
            ->build();
        $style4 = (new StyleBuilder())
            ->setBorder($border3)
            ->build();
        // $cells = [
        //     WriterEntityFactory::createCell(""),
        //     WriterEntityFactory::createCell("Nomor", $style),
        //     WriterEntityFactory::createCell("", $style2),
        // ];
        // $singleRow = WriterEntityFactory::createRow($cells);
        // $writer->addRow($singleRow);

        // $values = $data['fields']->pluck('label')->toArray();



        $values = ['Nomor Urut', 'Nama', 'Nomor Pekerja'];
        $values = array_merge($values, Fungsi::$bulan, ['Total', 'Total Simpanan']);
        $rowFromValues = WriterEntityFactory::createRowFromArray($values, $style3);
        $writer->addRow($rowFromValues);
        foreach ($data['data'] as $k => $v) {
            $values = [$k + 1, $v->nama, $v->nomorPekerja];
            foreach (Fungsi::$bulan as $kz) {
                array_push($values, "Rp." . number_format($v->$kz));
            }
            array_push($values, "Rp." . number_format($v->total));
            array_push($values, "Rp." . number_format($v->totalSim));

            $rowFromValues = WriterEntityFactory::createRowFromArray($values, $style4);
            $writer->addRow($rowFromValues);
        }






        /** Shortcut: add a row from an array of values */

        $writer->close();
        echo "<script>window.location.href = 'export/Simpanan.xlsx';setTimeout(function() {window.close();}, 100)</script>";
    }
    public function MassAdd($Request, $Session, $blade)
    {

        try {
            $status = true;
            $model = new Simpanan;
            $out = [];
            $data['settings'] = new Settings;
            if (!empty($Request)) {
                $Request->nominal = substr(Fungsi::HapusHuruf($Request->nominal), 0, -2);
                $data['settings']->SetVal('nominal_simpanan_wajib', $Request->nominal);
            }
            // $statement = EasyStatement::open()->in('idAnggota IN (?*)',  );
            // $anggota = $model->getDB()->safeQuery("SELECT idAnggota FROM anggota where level!='Admin' and  level!='Management' and $statement", $statement->values());
            // dd($anggota);

            $anggota = explode(',', $Request->idAnggota);

            $statement = EasyStatement::open()->in('idAnggota IN (?*)',   $anggota)->with(" bln = ? and thn = ?", $Request->bln, $Request->thn);
            $model->getDB()->delete('simpanan', $statement);
            $simpanan = [];
            $tgl = date('Y-m-d');
            $nominal = Fungsi::HapusHuruf($Request->nominal);
            foreach ($anggota as $k) {
                array_push($simpanan, [
                    'idAnggota' => $k,
                    'bln' => $Request->bln,
                    'thn' => $Request->thn,
                    'jumlah' => $nominal,
                    'tanggal' => $tgl,
                ]);
            }
            $model->getDB()->insertMany('simpanan', $simpanan);

            $out['msg'] = "Data Berhasil ditambahkan";
            DB::con()->insert('log', [
                'tipe' => 'Normal',
                'entitas ' => 'simpanan',
                'aksi' =>  'Menambahkan Data',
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
                'entitas ' => 'simpanan',
                'aksi' =>  'Menambahkan Data',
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
    public function MassDelete($Request, $Session, $blade)
    {
        try {
            $status = true;
            $model = new Simpanan;
            $out = [];
            $data['settings'] = new Settings;
            if (!empty($Request)) {
                $Request->nominal = substr(Fungsi::HapusHuruf($Request->nominal), 0, -2);
                $data['settings']->SetVal('nominal_simpanan_wajib', $Request->nominal);
            }
            $anggota = explode(',', $Request->idAnggota);

            $statement = EasyStatement::open()->in('idAnggota IN (?*)',   $anggota)->with(" bln = ? and thn = ?", $Request->bln, $Request->thn);

            $model->getDB()->delete('simpanan',  $statement);
            $out['msg'] = "Data Berhasil dihapus";

            DB::con()->insert('log', [
                'tipe' => 'Normal',
                'entitas ' => 'simpanan',
                'aksi' =>  'Menghapus Data',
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
                'entitas ' => 'simpanan',
                'aksi' =>  'Menghapus Data',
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

    public function HapusTahun($Request, $Session, $blade)
    {
        try {
            $status = true;
            $model = new Simpanan;
            $out = [];
            $data['settings'] = new Settings;

            $statement = EasyStatement::open()->with("thn = ?", $Request->thn);

            $model->getDB()->delete('simpanan',  $statement);
            $out['msg'] = "Data Berhasil dihapus";

            DB::con()->insert('log', [
                'tipe' => 'Normal',
                'entitas ' => 'simpanan',
                'aksi' =>  'Menghapus Data',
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
                'entitas ' => 'simpanan',
                'aksi' =>  'Menghapus Data',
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

    public function CRUD($Request, $Session, $blade)
    {
        $status = true;
        $model = new Simpanan;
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
        try {
            $aksi = ['PUT' => 'Update Data', 'DELETE' => 'Menghapus Data', 'POST' => 'Menambahkan Data'];

            if ($status) {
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
                        $model->delData(['idAnggota' => $Request->idAnggota, 'bln' => $Request->bln, 'thn' => $Request->thn]);
                        $out['filter'] = $this->prepareFilter(collect($model->fields), $model->getDB(), $model->getTable());
                        $out['filter'] = array_values($out['filter']);
                        $out['msg'] .= "Data berhasil dihapus";
                        break;
                    case 'POST':
                        $Request->input->tanggal = date('Y-m-d');
                        $id = $model->addData($Request);
                        $out['msg'] .= "Data Berhasil ditambahkan";
                        break;
                    default:
                        break;
                }
            }
            DB::con()->insert('log', [
                'tipe' => 'Normal',
                'entitas ' => $model->getTable(),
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
