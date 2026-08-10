<?php

declare(strict_types=1);

namespace app\HRD\Modules\Reporting\Services;

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

final class XlsxReportBuilder
{
    /** @param list<string> $headers @param list<list<mixed>> $rows */
    public function build(string $title,array $filters,array $headers,array $rows):string
    {
        $sheet=(new Spreadsheet())->getActiveSheet();$sheet->setTitle('Laporan');$sheet->setCellValue('A1',$title);$sheet->mergeCells('A1:'.chr(64+count($headers)).'1');$sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14);$sheet->setCellValue('A2','Filter: '.implode(' | ',array_map(fn($k,$v)=>$k.': '.$v,array_keys($filters),$filters)));$sheet->fromArray($headers,null,'A4');$sheet->fromArray(array_map(fn($row)=>array_map([$this,'safeCell'],$row),$rows),null,'A5');$last=chr(64+count($headers));$sheet->freezePane('A5');$sheet->setAutoFilter('A4:'.$last.(4+count($rows)));foreach(range('A',$last)as $column)$sheet->getColumnDimension($column)->setAutoSize(true);ob_start();(new Xlsx($sheet->getParent()))->save('php://output');return (string)ob_get_clean();
    }
    private function safeCell(mixed $value):mixed{return is_string($value)&&preg_match('/^[=+\-@]/',$value)?"'".$value:$value;}
}
