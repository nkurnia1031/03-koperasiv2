<?php

declare(strict_types=1);

namespace Tests\HRD\Payroll;

use app\HRD\Contracts\HrValidationException;
use app\HRD\Modules\Payroll\Services\PayrollTransferExportBuilder;
use PHPUnit\Framework\TestCase;

final class PayrollTransferExportBuilderTest extends TestCase
{
    public function testCsvKeepsTransferFieldsAsTextAndNeutralizesFormulaPrefixes(): void
    {
        $result = (new PayrollTransferExportBuilder())->build([[
            'employee_number' => 'UAT-001',
            'employee_name' => '=HYPERLINK("https://invalid")',
            'bank_name' => '+Synthetic Bank',
            'bank_account_number' => '+001234567',
            'bank_account_holder' => '@Synthetic Holder',
            'transfer_amount' => '2500.00',
            'payment_date' => '2026-11-25',
        ]], 'csv');

        self::assertSame('csv', $result['extension']);
        self::assertStringStartsWith("\xEF\xBB\xBF", $result['content']);
        self::assertStringContainsString("'=HYPERLINK", $result['content']);
        self::assertStringContainsString("'+001234567", $result['content']);
        self::assertStringContainsString('2500.00', $result['content']);
        self::assertStringNotContainsString('=HYPERLINK', str_replace("'=HYPERLINK", '', $result['content']));
    }

    public function testUnsupportedTransferExportFormatIsRejected(): void
    {
        $this->expectException(HrValidationException::class);
        (new PayrollTransferExportBuilder())->build([], 'pdf');
    }
}
