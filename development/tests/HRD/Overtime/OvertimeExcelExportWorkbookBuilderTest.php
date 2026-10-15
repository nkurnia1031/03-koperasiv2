<?php

declare(strict_types=1);

namespace Tests\HRD\Overtime;

use app\HRD\Modules\Overtime\Services\OvertimeExcelExportWorkbookBuilder;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PHPUnit\Framework\TestCase;

final class OvertimeExcelExportWorkbookBuilderTest extends TestCase
{
    public function testWorkbookContainsBothSheetsAndAppliedFilterContext(): void
    {
        $workbook = $this->loadWorkbook();

        self::assertSame(['Ringkasan Bulanan', 'Rincian Pengajuan'], $workbook->getSheetNames());
        self::assertStringContainsString('2026-08-01', (string) $workbook->getSheet(0)->getCell('A2')->getValue());
        self::assertStringContainsString('001', (string) $workbook->getSheet(0)->getCell('A2')->getValue());
        self::assertStringContainsString('Audit', (string) $workbook->getSheet(1)->getCell('A2')->getValue());
    }

    public function testMonthlyEmployeeSubtotalsAndPeriodTotalsSeparateStatuses(): void
    {
        $summary = $this->loadWorkbook()->getSheet(0);

        self::assertSame('Total jam', $summary->getCell('D5')->getValue());
        self::assertSame('001', $summary->getCell('B6')->getValue());
        self::assertSame(DataType::TYPE_STRING, $summary->getCell('B6')->getDataType());
        self::assertSame('Subtotal Bulan', $summary->getCell('B8')->getValue());
        self::assertSame(7.0, (float) $summary->getCell('D8')->getValue());
        self::assertSame(4.5, (float) $summary->getCell('E8')->getValue());
        self::assertSame(155000.0, (float) $summary->getCell('F8')->getValue());
        self::assertSame(2.0, (float) $summary->getCell('G8')->getValue());
        self::assertSame(60000.0, (float) $summary->getCell('H8')->getValue());
        self::assertSame(0.5, (float) $summary->getCell('I8')->getValue());

        self::assertSame('TOTAL PERIODE', $summary->getCell('A11')->getValue());
        self::assertSame(8.0, (float) $summary->getCell('D11')->getValue());
        self::assertSame(5.5, (float) $summary->getCell('E11')->getValue());
        self::assertSame(175000.0, (float) $summary->getCell('F11')->getValue());
        self::assertSame(2.0, (float) $summary->getCell('G11')->getValue());
        self::assertSame(60000.0, (float) $summary->getCell('H11')->getValue());
        self::assertSame(0.5, (float) $summary->getCell('I11')->getValue());
    }

    public function testDetailsRetainWorkDateAndEscapeFormulaLikeUserText(): void
    {
        $detail = $this->loadWorkbook()->getSheet(1);

        self::assertSame("'=HYPERLINK(\"https://example.invalid\")", $detail->getCell('C6')->getValue());
        self::assertSame('001', $detail->getCell('B6')->getValue());
        self::assertStringStartsWith("'", (string) $detail->getCell('J6')->getValue());
        self::assertSame(DataType::TYPE_STRING, $detail->getCell('J6')->getDataType());
        self::assertIsNumeric($detail->getCell('D6')->getValue());
        self::assertSame('dd mmm yyyy', $detail->getStyle('D6')->getNumberFormat()->getFormatCode());
        self::assertSame('A6', $detail->getFreezePane());
        self::assertSame('A5:J11', $detail->getAutoFilter()->getRange());
    }

    private function loadWorkbook(): \PhpOffice\PhpSpreadsheet\Spreadsheet
    {
        $contents = (new OvertimeExcelExportWorkbookBuilder())->build($this->records(), [
            'from' => '2026-08-01',
            'to' => '2026-09-30',
            'employees' => ['001', '002'],
            'justifications' => ['Audit'],
        ]);
        $path = tempnam(sys_get_temp_dir(), 'overtime-xlsx-');
        self::assertNotFalse($path);

        try {
            file_put_contents($path, $contents);
            return IOFactory::load($path);
        } finally {
            @unlink($path);
        }
    }

    /** @return list<object> */
    private function records(): array
    {
        return [
            (object) ['id' => 1, 'employee_id' => 10, 'request_number' => 'OT-001', 'employee_number' => '001', 'employee_name' => '=HYPERLINK("https://example.invalid")', 'work_date' => '2026-08-02', 'eligible_minutes' => 90, 'actual_minutes' => 120, 'status' => 'approved', 'amount' => 45000, 'planned_start' => '18:00:00', 'planned_end' => '19:30:00', 'justification_codes' => '["+cmd| /C calc!A0"]'],
            (object) ['id' => 2, 'employee_id' => 10, 'request_number' => 'OT-002', 'employee_number' => '001', 'employee_name' => '=HYPERLINK("https://example.invalid")', 'work_date' => '2026-08-03', 'eligible_minutes' => 60, 'actual_minutes' => 60, 'status' => 'payroll_locked', 'amount' => 30000, 'planned_start' => '18:00:00', 'planned_end' => '19:00:00', 'justification_codes' => '["audit"]'],
            (object) ['id' => 3, 'employee_id' => 10, 'request_number' => 'OT-003', 'employee_number' => '001', 'employee_name' => '=HYPERLINK("https://example.invalid")', 'work_date' => '2026-08-04', 'eligible_minutes' => 120, 'actual_minutes' => 120, 'status' => 'submitted', 'amount' => 60000, 'planned_start' => '18:00:00', 'planned_end' => '20:00:00', 'justification_codes' => '["+cmd| /C calc!A0"]'],
            (object) ['id' => 4, 'employee_id' => 10, 'request_number' => 'OT-004', 'employee_number' => '001', 'employee_name' => '=HYPERLINK("https://example.invalid")', 'work_date' => '2026-08-05', 'eligible_minutes' => 30, 'actual_minutes' => 30, 'status' => 'rejected', 'amount' => 15000, 'planned_start' => '18:00:00', 'planned_end' => '18:30:00', 'justification_codes' => '["audit"]'],
            (object) ['id' => 5, 'employee_id' => 11, 'request_number' => 'OT-005', 'employee_number' => '002', 'employee_name' => 'Budi', 'work_date' => '2026-08-06', 'eligible_minutes' => 120, 'actual_minutes' => 120, 'status' => 'approved', 'amount' => 80000, 'planned_start' => '18:00:00', 'planned_end' => '20:00:00', 'justification_codes' => '["audit"]'],
            (object) ['id' => 6, 'employee_id' => 10, 'request_number' => 'OT-006', 'employee_number' => '001', 'employee_name' => '=HYPERLINK("https://example.invalid")', 'work_date' => '2026-09-02', 'eligible_minutes' => 60, 'actual_minutes' => 60, 'status' => 'approved', 'amount' => 20000, 'planned_start' => '18:00:00', 'planned_end' => '19:00:00', 'justification_codes' => '["audit"]'],
        ];
    }
}
