<?php

declare(strict_types=1);

namespace Tests\Migration;

use app\MigrationWebSalaryProposalImport;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PHPUnit\Framework\TestCase;

final class MigrationWebSalaryProposalParserTest extends TestCase
{
    public function testSyntheticWorkbookProducesStructuredImportRowsWithoutStoringSourceInCode(): void
    {
        if (!class_exists(Spreadsheet::class) || !class_exists(\ZipArchive::class)) {
            self::markTestSkipped('PhpSpreadsheet atau ZipArchive tidak tersedia.');
        }

        $workbook = new Spreadsheet();
        $salary = $workbook->getActiveSheet();
        $salary->setTitle('Drafter Remunerasi KJPPT 2026');
        foreach ([
            'B5' => 'Nama Karyawan',
            'C5' => 'Lulusan',
            'D5' => 'Nopek',
            'E5' => 'Jabatan',
            'I5' => 'BS (Upah Setelah Kenaikan)',
            'K5' => 'Tunjangan Jabatan',
            'L5' => 'Tunjangan Kehadiran',
            'N5' => 'Tarif Lembur/Jam',
            'B6' => 'Karyawan UAT Sintetis',
            'C6' => 'Diploma UAT',
            'D6' => 'UAT-TEST-001',
            'E6' => 'Jabatan UAT',
            'I6' => 1000000,
            'K6' => 100000,
            'L6' => 50000,
            'N6' => 25000,
        ] as $cell => $value) {
            $salary->setCellValue($cell, $value);
        }
        $tariffs = $workbook->createSheet();
        $tariffs->setTitle('TARIF DINAS');
        foreach ([
            'B4' => 'NO', 'C4' => 'ITEM', 'D4' => 'PRICE', 'E4' => 'DEPARTURE', 'F4' => 'ACTIVITY', 'G4' => 'ARRIVAL',
        ] as $cell => $value) {
            $tariffs->setCellValue($cell, $value);
        }
        foreach ([
            5 => [1, 'Transport per arah', 275000],
            6 => [2, 'Uang harian', 110000],
            7 => [3, 'Laundry', 30000],
            8 => [4, 'Hotel', 700000],
            9 => [5, 'Pesawat ekonomi', null],
            10 => [6, 'Kereta eksekutif', null],
            11 => [7, 'Grab bandara hotel sesuai bill', null],
        ] as $row => [$number, $item, $price]) {
            $tariffs->setCellValue('B' . $row, $number);
            $tariffs->setCellValue('C' . $row, $item);
            $tariffs->setCellValue('D' . $row, $price);
        }
        $path = tempnam(sys_get_temp_dir(), 'hris-salary-import-');
        self::assertIsString($path);

        try {
            (new Xlsx($workbook))->save($path);
            $parsed = MigrationWebSalaryProposalImport::parseWorkbook($path);
        } finally {
            $workbook->disconnectWorksheets();
            @unlink($path);
        }

        self::assertCount(1, $parsed['employees']);
        self::assertSame(6, $parsed['employees'][0]['source_row']);
        self::assertSame('UAT-TEST-001', $parsed['employees'][0]['worker_number']);
        self::assertSame('Diploma UAT', $parsed['employees'][0]['education']);
        self::assertSame(1000000.0, $parsed['employees'][0]['base_salary']);
        self::assertSame(25000.0, $parsed['employees'][0]['overtime_hourly_rate']);
        self::assertSame([
            'transport' => 275000.0,
            'daily_allowance' => 110000.0,
            'laundry' => 30000.0,
            'hotel_employee' => 700000.0,
            'air_economy' => null,
            'rail_executive' => null,
            'grab_airport_hotel' => null,
        ], $parsed['tariffs']);
    }

    public function testWorkbookRejectsAnUnexpectedHeader(): void
    {
        if (!class_exists(Spreadsheet::class) || !class_exists(\ZipArchive::class)) {
            self::markTestSkipped('PhpSpreadsheet atau ZipArchive tidak tersedia.');
        }

        $workbook = new Spreadsheet();
        $workbook->getActiveSheet()->setTitle('Drafter Remunerasi KJPPT 2026');
        $workbook->getActiveSheet()->setCellValue('B5', 'Nama yang tidak sesuai');
        $tariffs = $workbook->createSheet();
        $tariffs->setTitle('TARIF DINAS');
        foreach ([
            'B4' => 'NO', 'C4' => 'ITEM', 'D4' => 'PRICE', 'E4' => 'DEPARTURE', 'F4' => 'ACTIVITY', 'G4' => 'ARRIVAL',
        ] as $cell => $value) {
            $tariffs->setCellValue($cell, $value);
        }
        $path = tempnam(sys_get_temp_dir(), 'hris-salary-import-');
        self::assertIsString($path);

        try {
            (new Xlsx($workbook))->save($path);
            $this->expectException(\RuntimeException::class);
            MigrationWebSalaryProposalImport::parseWorkbook($path);
        } finally {
            $workbook->disconnectWorksheets();
            @unlink($path);
        }
    }
}
