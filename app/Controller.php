<?php

namespace app;

use app\Model\BukuTamu;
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


abstract class Controller
{
    protected $judul;
    protected $allowedWhere;
    protected $selectFilter;
    protected $fulltext;
    protected $mainModel;
    protected $hapusHuruf;
    protected $formatUang;
    protected $except;
    protected $exceptForm = [];
    protected $exceptExcel = [];
    protected $tambahan = [];

    protected $Link;
    protected $files;
    protected $SortBy = 'tanggal';
    protected $Limit = '100';
    protected $SortWith = 'DESC';
    protected $selectWhere = [];



    public function SetJudul($judul)
    {
        $this->judul = $judul;
    }
    public function GetJudul()
    {
        return $this->judul;
    }
    public function GetDB()
    {
        return DB::con();
    }
    public function SetAllowedWhere($allowedWhere)
    {
        $this->allowedWhere = $allowedWhere;
    }
    public function GetAllowedWhere($allowedWhere)
    {
        return $this->allowedWhere;
    }
    public function SetIndex($Request, $Session)
    {
        return $data = [
            'judul' => 'Buku ' . $this->judul,
            'induk' => 'Master',
            'path' => "Pages.$this->Link.Index",
            'link' => $this->Link,
            'icon' => 'fas fa-fw fa-home',

        ];
    }

    public function Index($Request, $Session, $blade)
    {
        $data = $this->SetIndex($Request, $Session);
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
        $allowedWhere = $this->allowedWhere;

        $data['filter'] = $fields->only($allowedWhere)->toArray();
        $data['select'] = $this->selectFilter;
        $data['filter'] = serialize($data['filter']);
        $data['filter'] = unserialize($data['filter']);
        $where = null;

        foreach ($data['select'] as $k) {
            $data['filter'][$k]->type = 'select';
            if (array_key_exists($k, $this->selectWhere)) {
                $where = $this->selectWhere[$k];
            }
            $data['filter'][$k]->isi = $db->run("SELECT DISTINCT $k FROM  $tb $where ORDER BY $k ASC");
            $data['filter'][$k]->isi = collect($data['filter'][$k]->isi)->pluck($k)->toArray();
        }
        return $data['filter'];
    }
    public function setModelAfter($x)
    {
        return $x;
    }
    public function setModelBefore($x)
    {
        return $x;
    }
    public function setModelForExcel($x)
    {
        return $x;
    }


    public function IndexApi($Request, $Session, $blade)
    {
        $data['request'] = [
            'q' => '',
            'SortBy' => $this->SortBy,
            'SortWith' => $this->SortWith,
            'limit' => $this->Limit,
        ];
        $data['data'] = new $this->mainModel;
        if (empty($this->exceptForm)) {
            $this->exceptForm = $this->except;
        }
        $data['data']->fields = collect($data['data']->fields);

        if (!empty($Request)) {
            foreach ($Request as $k => $v) {
                $data['request'][$k] = $v;
            }
        }
        $allowedSortOrders = ['ASC', 'DESC'];
        if (!in_array($data['request']['SortWith'], $allowedSortOrders)) {
            $data['request']['SortWith'] = 'DESC';
        }
        $data['filter'] = $this->prepareFilter($data['data']->fields, $data['data']->getDB(), $data['data']->getTable());



        $where = EasyStatement::open()->setEmptyInStatementsAllowed(true);
        $AfterWhere = EasyStatement::open()->setEmptyInStatementsAllowed(true);
        if (!empty($data['request']['q'])) {

            $where->with(" MATCH($this->fulltext) AGAINST (? IN BOOLEAN MODE)", $data['request']['q']);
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
        if (!isset($data['request']['SortBy'])) {
            $data['request']['SortBy'] = $this->SortBy;
        }
        $AfterWhere->with("ORDER BY {$data['data']->getDB()->escapeIdentifier($data['request']['SortBy'])} {$data['request']['SortWith']} limit ?", $data['request']['limit']);
        $data['data']->setStatement($where);
        $data['data']->setStatementAfter($AfterWhere);

        $data['data'] = $this->setModelBefore($data['data']);
        $data['data']->all();
        $data['data'] = $this->setModelAfter($data['data']);




        $data['filter'] = array_values($data['filter']);
        $data['data']->fields = $data['data']->fields->except($this->exceptForm);

        $out = [
            'fields' => $data['data']->fields->values(),
            'data' => $data['data']->data,
            'filter' => $data['filter'],
            'primary' => $data['data']->primary,
            'request' => $data['request'],
            'tambahan' => $this->tambahan
        ];
        if ($GLOBALS['hal'] == "$this->Link-XLSX") {
            $this->exportXKSX($out);
            die();
        }
        if ($GLOBALS['hal'] == "$this->Link-Cetak") {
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
            'path' => "Pages.$this->Link.Cetak",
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

    public function exportXKSX($data)
    {
        $data['fields'] = $data['fields']->whereNotIn('name', $this->exceptExcel);

        // $writer = WriterEntityFactory::createODSWriter();
        // $writer = WriterEntityFactory::createCSVWriter();
        $writer = WriterEntityFactory::createXLSXWriter();
        $writer->openToFile("export/$this->Link.xlsx"); // write data to a file or to a PHP stream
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
        $values = ['Filter Data'];
        $style = (new StyleBuilder())
            ->setFontBold()
            ->build();
        $rowFromValues2 = WriterEntityFactory::createRowFromArray($values, $style);
        $multipleRows = [
            $singleRow,
            $rowFromValues,
            $rowFromValues2,
        ];

        $writer->addRows($multipleRows);
        foreach ($data['filter'] as $k) {
            if (array_key_exists($k->name, $data['request'])) {
                $val = $data['request'][$k->name];
            } else {
                $val = "-";
            }
            if (is_array($val)) {
                $val = implode(', ', $val);
            }
            $values = [$k->label, $val];
            $rowFromValues = WriterEntityFactory::createRowFromArray($values);
            $writer->addRow($rowFromValues);
        }
        $values = ['Pencarian', $data['request']['q']];
        $style = (new StyleBuilder())
            ->setFontBold()
            ->build();
        $writer->addRow(WriterEntityFactory::createRowFromArray($values, $style));
        $values = ['Urut Berdasarkan', $data['request']['SortBy']];
        $rowFromValues = WriterEntityFactory::createRowFromArray($values);
        $writer->addRow($rowFromValues);
        $values = ['Urut Dengan', $data['request']['SortWith']];
        $rowFromValues = WriterEntityFactory::createRowFromArray($values);
        $writer->addRow($rowFromValues);
        $values = ['Limit Data', $data['request']['limit']];
        $rowFromValues = WriterEntityFactory::createRowFromArray($values);
        $writer->addRow($rowFromValues);
        $values = [''];
        $rowFromValues = WriterEntityFactory::createRowFromArray($values);
        $writer->addRow($rowFromValues);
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

        $values = $data['fields']->pluck('label')->toArray();
        $rowFromValues = WriterEntityFactory::createRowFromArray($values, $style3);
        $writer->addRow($rowFromValues);
        $data['data'] = $this->setModelForExcel($data['data']);
        foreach ($data['data'] as $k => $v) {
            $values = [];
            // $values = [
            //     $v->tanggal, $k + 1

            // ];
            foreach ($data['fields'] as $key) {
                $name = $key->name;
                $val = $v->$name;
                if (in_array($name, $this->formatUang)) {
                    if (!empty($val)) {
                        # code...
                        $val = "Rp. " . number_format($val);
                    } else {
                        $val = "-";
                    }
                }
                if (in_array($name, $this->files)) {
                    if (!empty($val)) {
                        # code...
                        $val = $GLOBALS['baseURL'] . "upload/" . $val;
                    } else {
                        $val = "-";
                    }
                }
                array_push($values, $val);
            }
            $rowFromValues = WriterEntityFactory::createRowFromArray($values, $style4);
            $writer->addRow($rowFromValues);
        }

        /** Shortcut: add a row from an array of values */

        $writer->close();
        echo "<script>window.location.href = 'export/$this->Link.xlsx'</script>";
    }
    public function penambahanInput($Request)
    {
        return $Request;
    }
    public function CRUD($Request, $Session, $blade)
    {
        $status = true;
        $model = new $this->mainModel;
        $Request = $this->penambahanInput($Request);
        foreach ($this->hapusHuruf as $k) {
            if (isset($Request->input->$k)) {
                $Request->input->$k = Fungsi::HapusHuruf($Request->input->$k);
            }
        }
        foreach ($this->formatUang as $k) {
            if (isset($Request->input->$k)) {
                $Request->input->$k = Fungsi::removeCurrencyFormat($Request->input->$k);
            }
        }

        $out = ['msg' => ''];

        foreach ($this->files as $k) {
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

            //code...

            if ($status) {
                switch ($_SERVER['REQUEST_METHOD']) {
                    case 'PUT':
                        $out = $this->update($model, $Request, $out);
                        break;
                    case 'DELETE':
                        $out = $this->hapus($model, $Request, $out);
                        break;
                    case 'POST':
                        $out = $this->insert($model, $Request, $out);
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
    public function update($model, $Request, $out)
    {
        $where = EasyStatement::open()->with(" $model->primary = ?", $Request->key);
        $model->setStatement($where);
        $model->all();
        $Request->cek = json_decode(json_encode($model->data->first()), true);
        // $model->upData($Request, [$model->primary => $Request->key]);
        $this->afterUpdate($model, $Request, $Request->key);
        $model->all();
        $out['msg'] .= "Data Berhasil Update";
        $out['filter'] = $this->prepareFilter(collect($model->fields), $model->getDB(), $model->getTable());
        $out['filter'] = array_values($out['filter']);
        $out['data'] = $model->data->first();
        return $out;
    }
    public function hapus($model, $Request, $out)
    {
        $model->delData([$model->primary => $Request->key]);
        $out['filter'] = $this->prepareFilter(collect($model->fields), $model->getDB(), $model->getTable());
        $out['filter'] = array_values($out['filter']);
        $out['msg'] .= "Data berhasil dihapus";
        return $out;
    }
    public function insert($model, $Request, $out)
    {
        $id = $model->addData($Request);
        $this->afterInsert($model, $Request, $id);
        $where = EasyStatement::open()->with(" $model->primary = ?", $id);
        $model->setStatement($where);
        $model->all();
        $out['msg'] .= "Data Berhasil ditambahkan";
        $out['filter'] = $this->prepareFilter(collect($model->fields), $model->getDB(), $model->getTable());
        $out['filter'] = array_values($out['filter']);


        $out['data'] = $model->data->first();
        return $out;
    }
    public function afterInsert($model, $Request, $id)
    {
        return;
    }
    public function afterUpdate($model, $Request, $id)
    {
        return;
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
