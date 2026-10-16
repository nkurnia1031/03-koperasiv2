<?php

namespace app;

use app\Access\AccessPermissionGate;
use app\Model\Simpanan;
use app\Model\AnggotaNew;
use app\Model\Settings;
use app\Cooperative\Data\CooperativeDataPolicy;

use app\Fungsi;
use app\DB;
use app\HRD\Contracts\PermissionGate;
use \ParagonIE\EasyDB\EasyStatement;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;


class SimpananController
{
    protected $judul;
    private ?PermissionGate $permissionGate;

    public function __construct(?PermissionGate $permissionGate = null)
    {
        $this->judul = "Simpanan Anggota";
        $this->permissionGate = $permissionGate;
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
        header('Content-Type: application/json; charset=utf-8');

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
        $actorId = (int) ($Session['admin']->idAnggota ?? 0);
        $permissionGate = $this->permissionGate ?? new AccessPermissionGate(DB::con());
        if (!CooperativeDataPolicy::canViewAllSimpanan($permissionGate, $actorId)) {
            $where = EasyStatement::open()->with("  idAnggota=?", $actorId);
            $data['anggota']->setStatement($where);
        }

        $data['anggota']->setSelect('idAnggota,nama,nomorPekerja,saldoAwal,simpananPokok,modalPenyertaan');
        $data['anggota']->setStatement($data['anggota']->getStatement()->with("noAnggota IS NOT NULL and noAnggota <> '' and status='Aktif' and level!='Admin' and level!='Management' "));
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
            [
                'status' => true,
                'message' => 'Data simpanan berhasil dimuat.',
                'data' => $out,
                'errors' => [],
            ]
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
        return $this->exportXlsxWithPhpSpreadsheet($data);
    }

    private function exportXlsxWithPhpSpreadsheet($data)
    {
        $year = (int) ($data['request']['thn'] ?? date('Y'));
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Simpanan ' . $year);
        $sheet->setShowGridlines(false);

        $monthly = [];
        foreach (($data['tambahan']['simpanan'] ?? []) as $item) {
            $idAnggota = (string) $item->idAnggota;
            $bulan = (int) $item->bln;
            $monthly[$idAnggota][$bulan] = ($monthly[$idAnggota][$bulan] ?? 0) + (float) $item->jumlah;
        }

        $lastColumn = 'T';
        $sheet->mergeCells("A1:{$lastColumn}1");
        $sheet->setCellValue('A1', 'SIMPANAN ANGGOTA');
        $sheet->mergeCells("A2:{$lastColumn}2");
        $sheet->setCellValue('A2', 'Rekapitulasi simpanan wajib dan komponen simpanan anggota');
        $sheet->setCellValue('A4', 'Tahun');
        $sheet->setCellValue('B4', $year);
        $sheet->setCellValue('D4', 'Tanggal export');
        $sheet->setCellValue('E4', date('d/m/Y H:i:s'));

        $sheet->mergeCells('A6:C6');
        $sheet->setCellValue('A6', 'IDENTITAS ANGGOTA');
        $sheet->mergeCells('D6:O6');
        $sheet->setCellValue('D6', 'SIMPANAN WAJIB BULANAN');
        $sheet->mergeCells('P6:T6');
        $sheet->setCellValue('P6', 'RINGKASAN SIMPANAN');

        $headers = ['No', 'Nama Anggota', 'Nomor Pekerja'];
        foreach (Fungsi::$bulan as $namaBulan) {
            $headers[] = $namaBulan;
        }
        $headers = array_merge($headers, [
            'Total Wajib ' . $year,
            'Total Simpanan Wajib',
            'Modal Penyertaan',
            'Simpanan Pokok',
            'Total Simpanan',
        ]);
        $sheet->fromArray($headers, null, 'A7');

        $row = 8;
        foreach ($data['data'] as $index => $anggota) {
            $idAnggota = (string) $anggota->idAnggota;
            $monthlyValues = [];
            for ($bulan = 1; $bulan <= 12; $bulan++) {
                $monthlyValues[] = (float) ($monthly[$idAnggota][$bulan] ?? 0);
            }
            $totalWajibTahun = array_sum($monthlyValues);

            $sheet->fromArray(array_merge([
                $index + 1,
                $anggota->nama,
                $anggota->nomorPekerja,
            ], $monthlyValues, [
                $totalWajibTahun,
                (float) ($anggota->totalWajib ?? 0),
                (float) ($anggota->modalPenyertaan ?? 0),
                (float) ($anggota->simpananPokok ?? 0),
                (float) ($anggota->totalSim ?? 0),
            ]), null, "A{$row}");
            $row++;
        }

        $totalRow = $row;
        $sheet->mergeCells("A{$totalRow}:C{$totalRow}");
        $sheet->setCellValue("A{$totalRow}", 'TOTAL');
        foreach (range('D', 'T') as $column) {
            $sheet->setCellValue(
                "{$column}{$totalRow}",
                $totalRow > 8 ? "=SUM({$column}8:{$column}" . ($totalRow - 1) . ')' : 0
            );
        }

        $titleStyle = [
            'font' => ['bold' => true, 'size' => 18, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => 'solid', 'startColor' => ['rgb' => '123B5D']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
        ];
        $subtitleStyle = [
            'font' => ['italic' => true, 'color' => ['rgb' => '52606D']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
        ];
        $groupHeaderStyle = [
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => 'solid', 'startColor' => ['rgb' => '167D9A']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER, 'wrapText' => true],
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

        $sheet->getStyle('A1:T1')->applyFromArray($titleStyle);
        $sheet->getStyle('A2:T2')->applyFromArray($subtitleStyle);
        $sheet->getStyle('A6:T6')->applyFromArray($groupHeaderStyle);
        $sheet->getStyle('A7:T7')->applyFromArray($headerStyle);
        $sheet->getStyle("A7:T{$totalRow}")->applyFromArray($thinBorder);
        $sheet->getStyle("A{$totalRow}:T{$totalRow}")->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => '123B5D']],
            'fill' => ['fillType' => 'solid', 'startColor' => ['rgb' => 'DFF5F8']],
        ]);
        $sheet->getStyle("A8:A{$totalRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $sheet->getStyle("C8:C{$totalRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $sheet->getStyle("D8:T{$totalRow}")->getNumberFormat()->setFormatCode('"Rp" #,##0;[Red]-"Rp" #,##0;-');
        $sheet->getStyle("D8:T{$totalRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);

        for ($dataRow = 8; $dataRow < $totalRow; $dataRow++) {
            if (($dataRow - 8) % 2 === 1) {
                $sheet->getStyle("A{$dataRow}:T{$dataRow}")->applyFromArray([
                    'fill' => ['fillType' => 'solid', 'startColor' => ['rgb' => 'F7FAFC']],
                ]);
            }
        }

        $widths = [
            'A' => 7, 'B' => 28, 'C' => 18,
            'D' => 14, 'E' => 14, 'F' => 14, 'G' => 14, 'H' => 14, 'I' => 14,
            'J' => 14, 'K' => 14, 'L' => 14, 'M' => 14, 'N' => 14, 'O' => 14,
            'P' => 18, 'Q' => 20, 'R' => 18, 'S' => 16, 'T' => 18,
        ];
        foreach ($widths as $column => $width) {
            $sheet->getColumnDimension($column)->setWidth($width);
        }
        $sheet->getRowDimension(1)->setRowHeight(30);
        $sheet->getRowDimension(2)->setRowHeight(22);
        $sheet->getRowDimension(6)->setRowHeight(24);
        $sheet->getRowDimension(7)->setRowHeight(36);
        $sheet->freezePane('D8');
        $sheet->setAutoFilter("A7:T{$totalRow}");
        $sheet->getSheetView()->setZoomScale(85);
        $sheet->getPageSetup()->setOrientation(\PhpOffice\PhpSpreadsheet\Worksheet\PageSetup::ORIENTATION_LANDSCAPE);
        $sheet->getPageSetup()->setPaperSize(\PhpOffice\PhpSpreadsheet\Worksheet\PageSetup::PAPERSIZE_A4);
        $sheet->getPageSetup()->setFitToWidth(1);
        $sheet->getPageSetup()->setFitToHeight(0);
        $sheet->getPageSetup()->setRowsToRepeatAtTopByStartAndEnd(1, 7);
        $sheet->getPageMargins()->setTop(0.35)->setRight(0.25)->setBottom(0.35)->setLeft(0.25);
        $sheet->getHeaderFooter()->setOddFooter('&LGenerated by Koperasi&CPage &P of &N');

        $fileName = 'Simpanan-' . $year . '-' . date('Ymd-His') . '.xlsx';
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

    public function MassAdd($Request, $Session, $blade)
    {

        try {
            $status = true;
            $model = new Simpanan;
            $out = [];
            $data['settings'] = new Settings;
            if (empty($Request)) {
                $this->jsonResponse(false, 'Data Simpanan belum lengkap. Pilih anggota terlebih dahulu.', null, ['missing_members'], 422);
                return;
            }

            $anggota = $this->requestIds($Request->idAnggota ?? null);
            $month = (int) ($Request->bln ?? 0);
            $year = (int) ($Request->thn ?? 0);
            if ($anggota === []) {
                $this->jsonResponse(false, 'Pilih minimal satu anggota sebelum menambahkan Simpanan.', null, ['missing_members'], 422);
                return;
            }
            if ($month < 1 || $month > 12 || $year < 2000) {
                $this->jsonResponse(false, 'Bulan dan tahun Simpanan belum valid.', null, ['invalid_period'], 422);
                return;
            }

            $Request->nominal = substr(Fungsi::HapusHuruf((string) ($Request->nominal ?? '')), 0, -2);
            if ((int) $Request->nominal <= 0) {
                $this->jsonResponse(false, 'Nominal Simpanan harus lebih besar dari nol.', null, ['invalid_amount'], 422);
                return;
            }
            $data['settings']->SetVal('nominal_simpanan_wajib', $Request->nominal);

            $statement = EasyStatement::open()->in('idAnggota IN (?*)', $anggota)->with(" bln = ? and thn = ?", $month, $year);
            $model->getDB()->delete('simpanan', $statement);
            $simpanan = [];
            $tgl = date('Y-m-d');
            $nominal = Fungsi::HapusHuruf($Request->nominal);
            foreach ($anggota as $k) {
                array_push($simpanan, [
                    'idAnggota' => $k,
                    'bln' => $month,
                    'thn' => $year,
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
            $out['msg'] = 'Data Simpanan belum dapat disimpan. Silakan periksa data lalu coba lagi.';
            DB::con()->insert('log', [
                'tipe' => 'Error',
                'entitas ' => 'simpanan',
                'aksi' =>  'Menambahkan Data',
                'tambahan'   => json_encode([
                    'request' => $Request,
                    'error_class' => get_class($th),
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
        if (!$this->assertSimpananDeletionAllowed($Session)) {
            return;
        }

        $ids = $this->requestIds($Request->idAnggota ?? null);
        $month = (int) ($Request->bln ?? 0);
        $year = (int) ($Request->thn ?? 0);
        if ($ids === [] || $month < 1 || $month > 12 || $year < 2000) {
            $this->jsonResponse(false, 'Pilih anggota, bulan, dan tahun yang valid.', null, ['invalid_filter'], 422);
            return;
        }

        $statement = EasyStatement::open()
            ->in('idAnggota IN (?*)', $ids)
            ->with('bln = ? AND thn = ?', $month, $year);
        $this->deleteSimpananWithAudit($Session, $statement, 'Hapus Simpanan Massal', [
            'idAnggota' => $ids,
            'bln' => $month,
            'thn' => $year,
        ]);
    }

    public function HapusTahun($Request, $Session, $blade)
    {
        if (!$this->assertSimpananDeletionAllowed($Session)) {
            return;
        }

        $year = (int) ($Request->thn ?? 0);
        if ($year < 2000) {
            $this->jsonResponse(false, 'Tahun Simpanan tidak valid.', null, ['invalid_year'], 422);
            return;
        }

        $statement = EasyStatement::open()->with('thn = ?', $year);
        $this->deleteSimpananWithAudit($Session, $statement, 'Hapus Simpanan Satu Tahun', [
            'thn' => $year,
        ]);
    }

    public function CRUD($Request, $Session, $blade)
    {
        if (strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? '')) === 'DELETE') {
            if (!$this->assertSimpananDeletionAllowed($Session)) {
                return;
            }

            $idAnggota = (int) ($Request->idAnggota ?? 0);
            $month = (int) ($Request->bln ?? 0);
            $year = (int) ($Request->thn ?? 0);
            if ($idAnggota <= 0 || $month < 1 || $month > 12 || $year < 2000) {
                $this->jsonResponse(false, 'Anggota, bulan, dan tahun Simpanan tidak valid.', null, ['invalid_filter'], 422);
                return;
            }

            $statement = EasyStatement::open()->with(
                'idAnggota = ? AND bln = ? AND thn = ?',
                $idAnggota,
                $month,
                $year
            );
            $this->deleteSimpananWithAudit($Session, $statement, 'Hapus Simpanan', [
                'idAnggota' => $idAnggota,
                'bln' => $month,
                'thn' => $year,
            ]);
            return;
        }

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
            [
                'status' => $status,
                'message' => $status ? ($out['msg'] ?? 'Data Simpanan berhasil ditambahkan.') : $out['msg'],
                'data' => $out,
                'errors' => $status ? [] : ['save_failed'],
            ],
            JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE
        );
    }

    private function assertSimpananDeletionAllowed($Session): bool
    {
        $actor = is_array($Session) ? ($Session['admin'] ?? null) : null;
        $actorId = is_object($actor) ? (int) ($actor->idAnggota ?? 0) : 0;
        $gate = $this->permissionGate ?? new AccessPermissionGate(DB::con());
        if (CooperativeDataPolicy::canDeleteSimpanan($gate, $actorId)) {
            return true;
        }

        $this->jsonResponse(false, CooperativeDataPolicy::simpananDeletionPermissionDenied()['message'], null, ['permission_denied'], 403);
        return false;
    }

    private function requestIds($value): array
    {
        $values = is_array($value) ? $value : explode(',', (string) $value);
        $values = array_map(static fn($id): int => (int) trim((string) $id), $values);
        $values = array_values(array_unique(array_filter($values, static fn(int $id): bool => $id > 0)));
        return $values;
    }

    private function deleteSimpananWithAudit($Session, EasyStatement $statement, string $action, array $criteria): void
    {
        $db = DB::con();
        try {
            $db->beginTransaction();
            $rows = $db->safeQuery(
                "SELECT * FROM simpanan WHERE {$statement->sql()} FOR UPDATE",
                $statement->values()
            ) ?: [];
            if ($rows === []) {
                $db->rollBack();
                $this->jsonResponse(false, 'Data Simpanan yang dipilih tidak ditemukan atau sudah dihapus.', null, ['not_found'], 404);
                return;
            }

            $db->delete('simpanan', $statement);
            $this->writeSimpananDeletionAudit($db, $Session, $action, $criteria, $rows);
            $db->commit();
        } catch (\Throwable $exception) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            $this->jsonResponse(false, 'Simpanan belum dapat dihapus. Tidak ada perubahan yang disimpan.', null, ['deletion_failed'], 500);
            return;
        }

        $this->jsonResponse(true, count($rows) . ' data Simpanan berhasil dihapus dan dicatat pada log.', [
            'msg' => count($rows) . ' data Simpanan berhasil dihapus dan dicatat pada log.',
            'deleted_count' => count($rows),
        ]);
    }

    private function writeSimpananDeletionAudit($db, $Session, string $action, array $criteria, array $rows): void
    {
        $actor = is_array($Session) ? ($Session['admin'] ?? null) : null;
        $actorId = is_object($actor) ? (int) ($actor->idAnggota ?? 0) : 0;
        $payload = [
            'criteria' => $criteria,
            'reason' => 'Koreksi salah input oleh Admin',
            'before' => array_map(static fn($row): array => (array) $row, $rows),
            'device' => [
                'ip' => $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0',
                'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown',
                'method' => $_SERVER['REQUEST_METHOD'] ?? 'CLI',
                'uri' => $_SERVER['REQUEST_URI'] ?? '-',
            ],
        ];
        $db->insert('log', [
            'tipe' => 'Normal',
            'entitas ' => 'simpanan',
            'aksi' => $action,
            'tambahan' => json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE),
            'idAnggota ' => $actorId,
            'created_at ' => date('Y-m-d H:i:s'),
        ]);
    }

    private function jsonResponse(bool $status, string $message, ?array $data, array $errors = [], int $httpStatus = 200): void
    {
        http_response_code($httpStatus);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode([
            'status' => $status,
            'message' => $message,
            'data' => $data,
            'errors' => $errors,
        ], JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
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
