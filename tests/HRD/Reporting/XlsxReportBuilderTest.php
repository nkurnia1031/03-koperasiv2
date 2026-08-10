<?php

declare(strict_types=1);

namespace Tests\HRD\Reporting;

use app\HRD\Modules\Reporting\Services\XlsxReportBuilder;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PHPUnit\Framework\TestCase;

final class XlsxReportBuilderTest extends TestCase
{
    public function testSpreadsheetHasTitleAndEscapesFormulaInjection(): void
    {
        $contents = (new XlsxReportBuilder())->build('Laporan Absensi', ['Periode' => '2026-08'], ['Nama', 'Status'], [['=formula', '+injection']]);
        $path = tempnam(sys_get_temp_dir(), 'hrd-xlsx-');
        file_put_contents($path, $contents);
        $sheet = IOFactory::load($path)->getActiveSheet();
        unlink($path);
        self::assertSame('Laporan Absensi', $sheet->getCell('A1')->getValue());
        self::assertSame("'=formula", $sheet->getCell('A5')->getValue());
        self::assertSame("'+injection", $sheet->getCell('B5')->getValue());
    }
}
