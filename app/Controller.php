<?php

namespace app;

use app\Model\BukuTamu;
use app\Fungsi;
use app\DB;
use \ParagonIE\EasyDB\EasyStatement;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;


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
    protected $fileExtensions = [];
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

    public function setFieldsForExcel($fields)
    {
        return $fields;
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
        $fields = collect($data['fields'] ?? [])
            ->whereNotIn('name', $this->exceptExcel)
            ->values();
        $fields = $this->setFieldsForExcel($fields);
        $rows = $this->setModelForExcel($data['data'] ?? []);
        $rowCount = is_countable($rows) ? count($rows) : 0;
        $columnCount = max(1, $fields->count());
        $lastColumn = Coordinate::stringFromColumnIndex($columnCount);

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle(substr((string) ($this->Link ?: 'Export'), 0, 31));
        $sheet->setShowGridlines(false);

        $sheet->mergeCells("A1:{$lastColumn}1");
        $sheet->setCellValue('A1', 'EXPORT ' . strtoupper($this->judul ?: $this->Link));
        $sheet->mergeCells("A2:{$lastColumn}2");
        $sheet->setCellValue('A2', 'Data diekspor dari sistem Koperasi PPT');

        $metaRows = [
            ['Tanggal Export', date('d/m/Y H:i:s')],
            ['Jumlah Data', $rowCount],
        ];
        foreach (($data['filter'] ?? []) as $filter) {
            $name = is_array($filter) ? ($filter['name'] ?? '') : ($filter->name ?? '');
            $label = is_array($filter) ? ($filter['label'] ?? $name) : ($filter->label ?? $name);
            $value = $data['request'][$name] ?? '-';
            if (is_array($value)) {
                $value = implode(', ', $value);
            }
            if (is_bool($value)) {
                $value = $value ? 'Ya' : 'Tidak';
            }
            $metaRows[] = [$label, $value === '' || $value === null ? '-' : $value];
        }
        $metaRows[] = ['Pencarian', $data['request']['q'] ?? '-'];
        $metaRows[] = ['Urut Berdasarkan', $data['request']['SortBy'] ?? '-'];
        $metaRows[] = ['Urut Dengan', $data['request']['SortWith'] ?? '-'];
        $metaRows[] = ['Limit Data', $data['request']['limit'] ?? '-'];

        $metaStartRow = 4;
        $sheet->fromArray($metaRows, null, "A{$metaStartRow}");
        $headerRow = $metaStartRow + count($metaRows) + 1;
        $dataStartRow = $headerRow + 1;
        $headers = $fields->pluck('label')->toArray();
        if (empty($headers)) {
            $headers = ['Data'];
        }
        $sheet->fromArray($headers, null, "A{$headerRow}");

        foreach ($rows as $rowIndex => $item) {
            $values = [];
            foreach ($fields as $field) {
                $name = $field->name;
                $value = is_array($item) ? ($item[$name] ?? null) : ($item->{$name} ?? null);
                if (in_array($name, (array) $this->formatUang, true)) {
                    $value = ($value === '' || $value === null) ? 0 : (float) $value;
                } elseif (in_array($name, (array) $this->files, true)) {
                    $value = !empty($value)
                        ? rtrim((string) ($GLOBALS['baseURL'] ?? ''), '/') . '/upload/' . ltrim($value, '/')
                        : '-';
                } elseif ($value === '' || $value === null) {
                    $value = '-';
                }
                $values[] = $value;
            }
            $sheet->fromArray($values, null, 'A' . ($dataStartRow + $rowIndex));
        }

        $lastDataRow = max($headerRow, $dataStartRow + $rowCount - 1);
        $titleStyle = [
            'font' => ['bold' => true, 'size' => 18, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => 'solid', 'startColor' => ['rgb' => '123B5D']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
        ];
        $subtitleStyle = [
            'font' => ['italic' => true, 'color' => ['rgb' => '52606D']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
        ];
        $metaLabelStyle = [
            'font' => ['bold' => true, 'color' => ['rgb' => '123B5D']],
            'fill' => ['fillType' => 'solid', 'startColor' => ['rgb' => 'EAF4F8']],
        ];
        $headerStyle = [
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => 'solid', 'startColor' => ['rgb' => '1D4ED8']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER, 'wrapText' => true],
        ];
        $thinBorder = [
            'borders' => [
                'allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'D7DEE7']],
            ],
        ];

        $sheet->getStyle("A1:{$lastColumn}1")->applyFromArray($titleStyle);
        $sheet->getStyle("A2:{$lastColumn}2")->applyFromArray($subtitleStyle);
        $sheet->getStyle("A{$metaStartRow}:B" . ($headerRow - 2))->applyFromArray($thinBorder);
        $sheet->getStyle("A{$metaStartRow}:A" . ($headerRow - 2))->applyFromArray($metaLabelStyle);
        $sheet->getStyle("A{$headerRow}:{$lastColumn}{$lastDataRow}")->applyFromArray($thinBorder);
        $sheet->getStyle("A{$headerRow}:{$lastColumn}{$headerRow}")->applyFromArray($headerStyle);
        $sheet->getStyle("A{$dataStartRow}:{$lastColumn}{$lastDataRow}")->getAlignment()->setVertical(Alignment::VERTICAL_CENTER);

        foreach ($fields as $index => $field) {
            $column = Coordinate::stringFromColumnIndex($index + 1);
            if (in_array($field->name, (array) $this->formatUang, true)) {
                $sheet->getStyle("{$column}{$dataStartRow}:{$column}{$lastDataRow}")
                    ->getNumberFormat()->setFormatCode('"Rp" #,##0;[Red]-"Rp" #,##0;-');
                $sheet->getStyle("{$column}{$dataStartRow}:{$column}{$lastDataRow}")
                    ->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
            }
            $labelLength = strlen(strip_tags((string) $field->label));
            $sheet->getColumnDimension($column)->setWidth(min(32, max(14, $labelLength + 3)));
        }

        $sheet->getColumnDimension('A')->setWidth(max(14, $sheet->getColumnDimension('A')->getWidth()));
        $sheet->getRowDimension(1)->setRowHeight(30);
        $sheet->getRowDimension(2)->setRowHeight(22);
        $sheet->getRowDimension($headerRow)->setRowHeight(36);
        $sheet->freezePane("A{$dataStartRow}");
        $sheet->setAutoFilter("A{$headerRow}:{$lastColumn}{$lastDataRow}");
        $sheet->getSheetView()->setZoomScale(90);
        $sheet->getPageSetup()->setOrientation(\PhpOffice\PhpSpreadsheet\Worksheet\PageSetup::ORIENTATION_LANDSCAPE);
        $sheet->getPageSetup()->setPaperSize(\PhpOffice\PhpSpreadsheet\Worksheet\PageSetup::PAPERSIZE_A4);
        $sheet->getPageSetup()->setFitToWidth(1);
        $sheet->getPageSetup()->setFitToHeight(0);
        $sheet->getPageSetup()->setRowsToRepeatAtTopByStartAndEnd(1, $headerRow);
        $sheet->getPageMargins()->setTop(0.35)->setRight(0.35)->setBottom(0.35)->setLeft(0.35);
        $sheet->getHeaderFooter()->setOddFooter('&LGenerated by Koperasi&CPage &P of &N');

        $fileName = ($this->Link ?: 'Export') . '-' . date('Ymd-His') . '.xlsx';
        $writer = new Xlsx($spreadsheet);
        $writer->setPreCalculateFormulas(true);
        if (ob_get_length()) {
            ob_end_clean();
        }
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment;filename="' . $fileName . '"');
        header('Cache-Control: max-age=0');
        $writer->save('php://output');
        $spreadsheet->disconnectWorksheets();
        unset($spreadsheet);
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
                $extensions = $this->fileExtensions[$k] ?? ['png', 'jpg', 'jpeg', 'pdf'];
                $cek = Fungsi::upload($_FILES['input'], $k, $extensions);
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
        $protectedTables = [
            'umroh_tabungan',
            'umroh_tabungan_mutasi',
            'umroh_tabungan_tiket',
            'umroh_tabungan_tiket_pesan',
            'umroh_tabungan_perubahan',
            'umroh_tabungan_tiket_audit',
        ];
        if (in_array($model->getTable(), $protectedTables, true)) {
            throw new \Exception('Data tabungan, mutasi, tiket, pesan, perubahan, dan audit tidak dapat dihapus. Gunakan proses pembatalan atau koreksi yang tersedia.');
        }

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
