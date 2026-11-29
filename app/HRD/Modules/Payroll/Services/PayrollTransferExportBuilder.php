<?php

declare(strict_types=1);

namespace app\HRD\Modules\Payroll\Services;

use app\HRD\Contracts\HrValidationException;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

final class PayrollTransferExportBuilder
{
    private const HEADERS = [
        'No. pekerja',
        'Nama penerima',
        'Nama bank',
        'Nomor rekening',
        'Pemilik rekening',
        'Nominal transfer (Rp)',
        'Tanggal pembayaran',
    ];

    /** @param list<object|array<string,mixed>> $rows @return array{content:string,mime_type:string,extension:string} */
    public function build(array $rows, string $format): array
    {
        return match (strtolower(trim($format))) {
            'csv' => ['content' => $this->csv($rows), 'mime_type' => 'text/csv; charset=utf-8', 'extension' => 'csv'],
            'xlsx' => ['content' => $this->xlsx($rows), 'mime_type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', 'extension' => 'xlsx'],
            default => throw new HrValidationException('Pilih format ekspor CSV atau XLSX.', ['format' => ['Format ekspor tidak didukung.']]),
        };
    }

    /** @param list<object|array<string,mixed>> $rows */
    private function csv(array $rows): string
    {
        $stream = fopen('php://temp', 'w+b');
        if ($stream === false) throw new \RuntimeException('Ekspor CSV belum dapat disiapkan.');

        try {
            fwrite($stream, "\xEF\xBB\xBF");
            fputcsv($stream, self::HEADERS, ',', '"', '');
            foreach ($rows as $row) {
                $values = $this->values($row);
                foreach ([0, 1, 2, 3, 4, 6] as $index) {
                    $values[$index] = $this->safeSpreadsheetText((string) $values[$index]);
                }
                fputcsv($stream, $values, ',', '"', '');
            }
            rewind($stream);
            $content = stream_get_contents($stream);
            if (!is_string($content)) throw new \RuntimeException('Ekspor CSV belum dapat dibaca.');

            return $content;
        } finally {
            fclose($stream);
        }
    }

    /** @param list<object|array<string,mixed>> $rows */
    private function xlsx(array $rows): string
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Transfer Belum Dibayar');
        $sheet->fromArray(self::HEADERS, null, 'A1');
        $sheet->getStyle('A1:G1')->getFont()->setBold(true);
        $sheet->getStyle('A1:G1')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('EAF2E8');
        $sheet->freezePane('A2');
        $sheet->setAutoFilter('A1:G1');

        foreach ($rows as $index => $row) {
            $values = $this->values($row);
            $rowNumber = $index + 2;
            foreach ([0, 1, 2, 3, 4, 6] as $columnIndex) {
                $column = chr(ord('A') + $columnIndex);
                $sheet->setCellValueExplicit($column . $rowNumber, (string) $values[$columnIndex], DataType::TYPE_STRING);
            }
            $sheet->setCellValue($this->cell('F', $rowNumber), (float) $values[5]);
        }
        $lastRow = max(2, count($rows) + 1);
        $sheet->getStyle('F2:F' . $lastRow)->getNumberFormat()->setFormatCode('"Rp" #,##0.00');
        foreach (['A' => 18, 'B' => 28, 'C' => 22, 'D' => 24, 'E' => 28, 'F' => 22, 'G' => 20] as $column => $width) {
            $sheet->getColumnDimension($column)->setWidth($width);
        }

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

    /** @param object|array<string,mixed> $row @return list<string> */
    private function values(object|array $row): array
    {
        $value = static fn(string $key): mixed => is_array($row) ? ($row[$key] ?? '') : ($row->{$key} ?? '');

        return [
            (string) $value('employee_number'),
            (string) $value('employee_name'),
            (string) $value('bank_name'),
            (string) $value('bank_account_number'),
            (string) $value('bank_account_holder'),
            (string) $value('transfer_amount'),
            (string) $value('payment_date'),
        ];
    }

    private function safeSpreadsheetText(string $value): string
    {
        return preg_match('/^[\x00-\x20]*[=+\-@]/u', $value) === 1 ? "'" . $value : $value;
    }

    private function cell(string $column, int $row): string
    {
        return $column . $row;
    }
}
