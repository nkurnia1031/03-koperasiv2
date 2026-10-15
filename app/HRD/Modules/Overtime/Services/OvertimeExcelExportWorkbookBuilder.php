<?php

declare(strict_types=1);

namespace app\HRD\Modules\Overtime\Services;

use DateTimeImmutable;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

final class OvertimeExcelExportWorkbookBuilder
{
    private const HEADERS = [
        'Bulan kerja',
        'No. pekerja',
        'Nama karyawan',
        'Total jam',
        'Jam disetujui',
        'Biaya disetujui (Rp)',
        'Jam pending',
        'Estimasi pending (Rp)',
        'Jam ditolak',
    ];

    private const DETAIL_HEADERS = [
        'No. pengajuan',
        'No. pekerja',
        'Nama karyawan',
        'Tanggal kerja',
        'Jam rekap',
        'Status',
        'Nilai kalkulasi (Rp)',
        'Mulai',
        'Selesai',
        'Justifikasi',
    ];

    /**
     * @param list<array<string, mixed>|object> $records Management rows from OvertimeService.
     * @param array{from?:string,to?:string,employees?:list<string>,justifications?:list<string>,justification_catalog?:array<string,string>} $filters
     */
    public function build(array $records, array $filters): string
    {
        $groups = $this->groupRecords($records);
        $spreadsheet = new Spreadsheet();
        $spreadsheet->getProperties()
            ->setCreator('HRIS Koperasi')
            ->setTitle('Rekap Lembur Bulanan')
            ->setSubject('Jam dan nilai lembur berdasarkan tanggal kerja');

        $summary = $spreadsheet->getActiveSheet();
        $summary->setTitle('Ringkasan Bulanan');
        $summary->setCellValue('A1', 'Rekap Lembur Bulanan');
        $summary->mergeCells('A1:I1');
        $summary->setCellValue('A2', $this->filterDescription($filters));
        $summary->mergeCells('A2:I2');
        $summary->setCellValue('A3', 'Bulan mengikuti tanggal kerja. Biaya disetujui hanya menghitung status Disetujui dan Payroll terkunci. Pending adalah estimasi terpisah. Nilai ini bukan bukti pembayaran aktual atau nilai payroll final.');
        $summary->mergeCells('A3:I3');
        $summary->fromArray(self::HEADERS, null, 'A5');

        $summaryRows = $this->summaryRows($groups);
        $this->writeRows($summary, $summaryRows, 6);
        $summaryLastRow = 5 + count($summaryRows);
        $this->styleSheet($summary, 'I', $summaryLastRow);
        foreach (['D', 'E', 'G', 'I'] as $column) {
            $summary->getStyle($column . '6:' . $column . max(6, $summaryLastRow))->getNumberFormat()->setFormatCode('#,##0.00');
        }
        foreach (['F', 'H'] as $column) {
            $summary->getStyle($column . '6:' . $column . max(6, $summaryLastRow))->getNumberFormat()->setFormatCode('"Rp" #,##0.00;[Red]-"Rp" #,##0.00');
        }
        foreach ($this->summaryTotalRows($summaryRows) as $rowNumber) {
            $summary->getStyle('A' . $rowNumber . ':I' . $rowNumber)->getFont()->setBold(true);
            $summary->getStyle('A' . $rowNumber . ':I' . $rowNumber)->getFill()
                ->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('EAF2E8');
        }

        $details = $spreadsheet->createSheet();
        $details->setTitle('Rincian Pengajuan');
        $details->setCellValue('A1', 'Rincian Pengajuan Lembur');
        $details->mergeCells('A1:J1');
        $details->setCellValue('A2', $this->filterDescription($filters));
        $details->mergeCells('A2:J2');
        $details->setCellValue('A3', 'Nilai adalah hasil kalkulasi tersimpan. Pengajuan pending dan ditolak bukan biaya disetujui atau bukti pembayaran.');
        $details->mergeCells('A3:J3');
        $details->fromArray(self::DETAIL_HEADERS, null, 'A5');

        $detailRows = $this->detailRows($records, $filters['justification_catalog'] ?? []);
        $this->writeRows($details, $detailRows, 6);
        $detailLastRow = 5 + count($detailRows);
        $this->styleSheet($details, 'J', $detailLastRow);
        $details->getStyle('D6:D' . max(6, $detailLastRow))->getNumberFormat()->setFormatCode('dd mmm yyyy');
        $details->getStyle('E6:E' . max(6, $detailLastRow))->getNumberFormat()->setFormatCode('#,##0.00');
        $details->getStyle('G6:G' . max(6, $detailLastRow))->getNumberFormat()->setFormatCode('"Rp" #,##0.00;[Red]-"Rp" #,##0.00');
        $details->getStyle('D6:D' . max(6, $detailLastRow))->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);

        $output = '';
        ob_start();
        try {
            (new Xlsx($spreadsheet))->save('php://output');
            $output = (string) ob_get_contents();
        } finally {
            ob_end_clean();
            $spreadsheet->disconnectWorksheets();
        }

        return $output;
    }

    /** @param list<array<string,mixed>|object> $records
     *  @param array<string,string> $justificationCatalog
     *  @return array<string,array<string,array<string,mixed>>>
     */
    private function groupRecords(array $records): array
    {
        $groups = [];
        foreach ($records as $record) {
            $date = $this->dateParts($this->value($record, 'work_date'));
            $month = $date['month'];
            $employeeId = trim((string) $this->value($record, 'employee_id'));
            $employeeNumber = trim((string) ($this->value($record, 'employee_number') ?: $this->value($record, 'nomorPekerja')));
            $employeeName = trim((string) $this->value($record, 'employee_name')) ?: '-';
            $employeeKey = $employeeId !== '' ? $employeeId : $employeeNumber . '|' . $employeeName;
            if (!isset($groups[$month][$employeeKey])) {
                $groups[$month][$employeeKey] = [
                    'employee_number' => $employeeNumber ?: '-',
                    'employee_name' => $employeeName,
                    'total_minutes' => 0,
                    'approved_minutes' => 0,
                    'approved_amount' => 0.0,
                    'pending_minutes' => 0,
                    'pending_amount' => 0.0,
                    'rejected_minutes' => 0,
                ];
            }

            $eligibleMinutes = $this->value($record, 'eligible_minutes');
            $minutes = (int) (($eligibleMinutes === null || $eligibleMinutes === '')
                ? ($this->value($record, 'actual_minutes') ?? 0)
                : $eligibleMinutes);
            $amount = (float) ($this->value($record, 'amount') ?? 0);
            $status = strtolower(trim((string) $this->value($record, 'status')));
            $groups[$month][$employeeKey]['total_minutes'] += $minutes;
            if (in_array($status, ['approved', 'payroll_locked'], true)) {
                $groups[$month][$employeeKey]['approved_minutes'] += $minutes;
                $groups[$month][$employeeKey]['approved_amount'] += $amount;
            } elseif ($status === 'rejected') {
                $groups[$month][$employeeKey]['rejected_minutes'] += $minutes;
            } else {
                $groups[$month][$employeeKey]['pending_minutes'] += $minutes;
                $groups[$month][$employeeKey]['pending_amount'] += $amount;
            }
        }

        ksort($groups, SORT_STRING);
        foreach ($groups as &$employees) {
            uasort($employees, static function (array $left, array $right): int {
                $byName = strcasecmp((string) $left['employee_name'], (string) $right['employee_name']);
                return $byName !== 0 ? $byName : strcmp((string) $left['employee_number'], (string) $right['employee_number']);
            });
        }
        unset($employees);

        return $groups;
    }

    /** @param array<string,array<string,array<string,mixed>>> $groups
     *  @return list<list<mixed>>
     */
    private function summaryRows(array $groups): array
    {
        $rows = [];
        $period = $this->emptyTotals();
        foreach ($groups as $month => $employees) {
            $monthTotal = $this->emptyTotals();
            foreach ($employees as $employee) {
                $rows[] = [
                    $month,
                    $this->safeText($employee['employee_number']),
                    $this->safeText($employee['employee_name']),
                    round($employee['total_minutes'] / 60, 2),
                    round($employee['approved_minutes'] / 60, 2),
                    round($employee['approved_amount'], 2),
                    round($employee['pending_minutes'] / 60, 2),
                    round($employee['pending_amount'], 2),
                    round($employee['rejected_minutes'] / 60, 2),
                ];
                foreach (array_keys($monthTotal) as $key) {
                    $monthTotal[$key] += $employee[$key];
                }
            }

            $rows[] = [
                $month,
                'Subtotal Bulan',
                '',
                round($monthTotal['total_minutes'] / 60, 2),
                round($monthTotal['approved_minutes'] / 60, 2),
                round($monthTotal['approved_amount'], 2),
                round($monthTotal['pending_minutes'] / 60, 2),
                round($monthTotal['pending_amount'], 2),
                round($monthTotal['rejected_minutes'] / 60, 2),
            ];
            foreach (array_keys($period) as $key) {
                $period[$key] += $monthTotal[$key];
            }
        }

        $rows[] = [
            'TOTAL PERIODE',
            '',
            '',
            round($period['total_minutes'] / 60, 2),
            round($period['approved_minutes'] / 60, 2),
            round($period['approved_amount'], 2),
            round($period['pending_minutes'] / 60, 2),
            round($period['pending_amount'], 2),
            round($period['rejected_minutes'] / 60, 2),
        ];

        return $rows;
    }

    /** @param list<list<mixed>> $rows @return list<int> */
    private function summaryTotalRows(array $rows): array
    {
        $rowNumbers = [];
        foreach ($rows as $index => $row) {
            if (($row[1] ?? '') === 'Subtotal Bulan' || ($row[0] ?? '') === 'TOTAL PERIODE') {
                $rowNumbers[] = 6 + $index;
            }
        }
        return $rowNumbers;
    }

    /** @param list<array<string,mixed>|object> $records @param array<string,string> $justificationCatalog
     *  @return list<list<mixed>>
     */
    private function detailRows(array $records, array $justificationCatalog): array
    {
        usort($records, function (array|object $left, array|object $right): int {
            $byDate = strcmp((string) $this->value($left, 'work_date'), (string) $this->value($right, 'work_date'));
            if ($byDate !== 0) return $byDate;
            $byName = strcasecmp((string) $this->value($left, 'employee_name'), (string) $this->value($right, 'employee_name'));
            return $byName !== 0 ? $byName : strcmp((string) $this->value($left, 'request_number'), (string) $this->value($right, 'request_number'));
        });

        $rows = [];
        foreach ($records as $record) {
            $date = $this->dateParts($this->value($record, 'work_date'));
            $eligibleMinutes = $this->value($record, 'eligible_minutes');
            $minutes = (int) (($eligibleMinutes === null || $eligibleMinutes === '')
                ? ($this->value($record, 'actual_minutes') ?? 0)
                : $eligibleMinutes);
            $number = $this->value($record, 'employee_number') ?: $this->value($record, 'nomorPekerja');
            $rows[] = [
                $this->safeText($this->value($record, 'request_number') ?? '-'),
                $this->safeText($number ?: '-'),
                $this->safeText($this->value($record, 'employee_name') ?? '-'),
                $date['excel'] ?? $this->safeText($date['raw']),
                round($minutes / 60, 2),
                $this->safeText($this->statusLabel((string) $this->value($record, 'status'))),
                round((float) ($this->value($record, 'amount') ?? 0), 2),
                $this->safeText($this->timeText($this->value($record, 'planned_start'))),
                $this->safeText($this->timeText($this->value($record, 'planned_end'))),
                $this->safeText($this->justificationText($this->value($record, 'justification_codes'), $justificationCatalog)),
            ];
        }

        return $rows;
    }

    /** @param array<string,string> $filters */
    private function filterDescription(array $filters): string
    {
        $from = trim((string) ($filters['from'] ?? '')) ?: '-';
        $to = trim((string) ($filters['to'] ?? '')) ?: '-';
        $employees = $this->filterValue($filters['employees'] ?? [], 'Semua karyawan');
        $justifications = $this->filterValue($filters['justifications'] ?? [], 'Semua justifikasi');
        return $this->safeText('Rentang: ' . $from . ' s.d. ' . $to . ' | Karyawan: ' . $employees . ' | Justifikasi: ' . $justifications);
    }

    private function filterValue(mixed $values, string $emptyLabel): string
    {
        if (!is_array($values)) return $emptyLabel;
        $values = array_values(array_filter(array_map(static fn ($value): string => trim((string) $value), $values), static fn (string $value): bool => $value !== ''));
        return $values === [] ? $emptyLabel : implode(', ', $values);
    }

    /** @return array{month:string,raw:string,excel:?float} */
    private function dateParts(mixed $value): array
    {
        $raw = substr(trim((string) $value), 0, 10);
        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $raw);
        $errors = DateTimeImmutable::getLastErrors();
        if (!$date || ($errors !== false && ($errors['warning_count'] > 0 || $errors['error_count'] > 0))) {
            return ['month' => 'Tidak diketahui', 'raw' => $raw, 'excel' => null];
        }

        return ['month' => $date->format('Y-m'), 'raw' => $raw, 'excel' => ExcelDate::PHPToExcel($date)];
    }

    private function timeText(mixed $value): string
    {
        $value = trim((string) $value);
        return preg_match('/^\d{2}:\d{2}/', $value, $matches) === 1 ? $matches[0] : '-';
    }

    private function justificationText(mixed $codes, array $catalog): string
    {
        $codes = is_string($codes) ? json_decode($codes, true) : $codes;
        if (!is_array($codes)) return '-';
        $labels = [];
        foreach ($codes as $code) {
            $code = strtolower(trim((string) $code));
            if ($code === '') continue;
            $labels[] = (string) ($catalog[$code] ?? $code);
        }
        return $labels === [] ? '-' : implode(', ', array_values(array_unique($labels)));
    }

    private function statusLabel(string $status): string
    {
        return match (strtolower(trim($status))) {
            'approved' => 'Disetujui',
            'payroll_locked' => 'Payroll terkunci',
            'rejected' => 'Ditolak',
            'submitted', 'in_approval' => 'Menunggu',
            default => $status !== '' ? $status : 'Tidak diketahui',
        };
    }

    private function safeText(mixed $value): string
    {
        $text = (string) $value;
        return preg_match('/^[\s\x00-\x1f]*[=+\-@]/u', $text) === 1 ? "'" . $text : $text;
    }

    private function value(array|object $record, string $key): mixed
    {
        if (is_array($record)) return $record[$key] ?? null;
        return $record->{$key} ?? null;
    }

    /** @param list<list<mixed>> $rows */
    private function writeRows(\PhpOffice\PhpSpreadsheet\Worksheet\Worksheet $sheet, array $rows, int $startRow): void
    {
        foreach ($rows as $rowIndex => $row) {
            foreach ($row as $columnIndex => $value) {
                $coordinate = Coordinate::stringFromColumnIndex($columnIndex + 1) . ($startRow + $rowIndex);
                if (is_string($value)) {
                    $sheet->setCellValueExplicit($coordinate, $value, DataType::TYPE_STRING);
                } else {
                    $sheet->setCellValue($coordinate, $value);
                }
            }
        }
    }

    /** @return array{total_minutes:int,approved_minutes:int,approved_amount:float,pending_minutes:int,pending_amount:float,rejected_minutes:int} */
    private function emptyTotals(): array
    {
        return ['total_minutes' => 0, 'approved_minutes' => 0, 'approved_amount' => 0.0, 'pending_minutes' => 0, 'pending_amount' => 0.0, 'rejected_minutes' => 0];
    }

    private function styleSheet(\PhpOffice\PhpSpreadsheet\Worksheet\Worksheet $sheet, string $lastColumn, int $lastRow): void
    {
        $sheet->getStyle('A1:' . $lastColumn . '1')->getFont()->setBold(true)->setSize(14);
        $sheet->getStyle('A2:' . $lastColumn . '3')->getAlignment()->setWrapText(true);
        $sheet->getStyle('A2:' . $lastColumn . '3')->getFont()->setSize(9)->getColor()->setRGB('4B5563');
        $sheet->getStyle('A5:' . $lastColumn . '5')->getFont()->setBold(true);
        $sheet->getStyle('A5:' . $lastColumn . '5')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('DCE6F1');
        $sheet->getStyle('A5:' . $lastColumn . max(5, $lastRow))->getAlignment()->setVertical(Alignment::VERTICAL_CENTER);
        $sheet->getRowDimension(1)->setRowHeight(24);
        $sheet->getRowDimension(2)->setRowHeight(30);
        $sheet->getRowDimension(3)->setRowHeight(30);
        $sheet->getRowDimension(5)->setRowHeight(30);
        $sheet->freezePane('A6');
        $sheet->setAutoFilter('A5:' . $lastColumn . max(5, $lastRow));
        foreach (range('A', $lastColumn) as $column) {
            $sheet->getColumnDimension($column)->setAutoSize(true);
        }
        $sheet->getColumnDimension('C')->setWidth(30);
    }
}
