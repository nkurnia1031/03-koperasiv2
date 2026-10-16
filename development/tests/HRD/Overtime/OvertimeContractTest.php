<?php

declare(strict_types=1);

namespace Tests\HRD\Overtime;

use app\HRD\Kernel\ModuleRegistry;
use PHPUnit\Framework\TestCase;
use router\RouteRegistry;

final class OvertimeContractTest extends TestCase
{
    public function testOvertimeManifestPublishesSelfServiceRoutes(): void
    {
        $modules = (new ModuleRegistry())->all();
        $module = current(array_filter($modules, static fn(array $item): bool => $item['name'] === 'overtime'));
        self::assertIsArray($module);
        self::assertSame('html', $module['routes']['HRD-Overtime']['response']);
        self::assertSame(['POST'], $module['routes']['HRD-Overtime-Submit']['methods']);
        self::assertSame(['POST'], $module['routes']['HRD-Overtime-Update']['methods']);
        self::assertSame(['POST'], $module['routes']['HRD-Overtime-Order']['methods']);
        self::assertSame('hrd.overtime.rule.manage', $module['routes']['HRD-Overtime-Limit']['permission']);
        self::assertSame(['GET'], $module['routes']['HRD-Overtime-Employee-Summary']['methods']);
        self::assertSame('json', $module['routes']['HRD-Overtime-Employee-Summary']['response']);
        self::assertSame('hrd.overtime.manage', $module['routes']['HRD-Overtime-Employee-Summary']['permission']);
        self::assertSame(['GET'], $module['routes']['HRD-Overtime-Management-Data']['methods']);
        self::assertSame('json', $module['routes']['HRD-Overtime-Management-Data']['response']);
        self::assertSame(['GET'], $module['routes']['HRD-Overtime-Management-XLSX']['methods']);
        self::assertSame('file', $module['routes']['HRD-Overtime-Management-XLSX']['response']);
        self::assertSame('hrd.overtime.manage', $module['routes']['HRD-Overtime-Management-XLSX']['permission']);
        self::assertSame('hrd.overtime.manage', $module['routes']['HRD-Overtime-Management-Pdf']['permission']);
        self::assertSame(['GET'], $module['routes']['HRD-Overtime-Management-Pdf']['methods']);
        self::assertSame(['POST'], $module['routes']['HRD-Overtime-Justification-Delete']['methods']);
        self::assertSame('json', $module['routes']['HRD-Overtime-Justification-Delete']['response']);
        self::assertSame('hrd.overtime.self', $module['navigation'][0]['permission']);
    }

    public function testManagementViewKeepsDecisionContextCompactAndFilterable(): void
    {
        $view = file_get_contents(dirname(__DIR__, 4) . '/views/Pages/HRD/Overtime/Recap.blade.php');
        self::assertIsString($view);
        self::assertStringContainsString('data-target="#justificationPanel"', $view);
        self::assertStringContainsString('id="overtimeRecapChart"', $view);
        self::assertStringContainsString('name="employee_ids[]"', $view);
        self::assertStringContainsString('name="justification_codes[]"', $view);
        self::assertStringContainsString('employee-summary-trigger', $view);
        self::assertStringContainsString('overtimeEmployeeSummaryModal', $view);
        self::assertStringContainsString('js-overtime-select2', $view);
        self::assertStringContainsString('overtimeRecapTable', $view);
        self::assertStringContainsString('HRD-Overtime-Management-Data', $view);
        self::assertStringContainsString('name="export" value="xlsx"', $view);
        self::assertStringContainsString('HRD-Overtime-Management-XLSX', $view);
        self::assertStringContainsString("event.submitter.name==='export'", $view);
        self::assertStringContainsString('delete-justification', $view);
        self::assertStringContainsString('table table-hover mb-0 w-100', $view);
        self::assertStringContainsString('Rekap per pengajuan', $view);
        self::assertStringContainsString('approval-history-compact', $view);
        self::assertStringContainsString('by_request', $view);
        self::assertStringContainsString('HRD-Overtime-Management-Pdf?id=', $view);
        self::assertStringContainsString('No. pekerja', $view);
        self::assertStringContainsString('Status approval', $view);
        self::assertStringContainsString('approval-status-cell', $view);
        self::assertStringContainsString('person_number', $view);
        self::assertStringNotContainsString('?route=HRD-Overtime-Pdf', $view);
    }

    public function testManagementDocumentRouteUsesManagementPermissionInRuntimeCatalog(): void
    {
        $metadata = $this->registry()->resolve('HRD-Overtime-Management-Pdf');

        self::assertIsArray($metadata);
        self::assertSame(['GET'], $metadata['methods']);
        self::assertSame('html', $metadata['response']);
        self::assertSame('hrd.overtime.manage', $metadata['permission']);
        self::assertSame('migrated', $metadata['status']);
    }

    public function testManagementExcelRouteUsesManagerPermissionAndFileResponse(): void
    {
        $metadata = $this->registry()->resolve('HRD-Overtime-Management-XLSX');

        self::assertIsArray($metadata);
        self::assertSame(['GET'], $metadata['methods']);
        self::assertSame('file', $metadata['response']);
        self::assertSame('hrd.overtime.manage', $metadata['permission']);
        self::assertSame('migrated', $metadata['status']);
    }

    private function registry(): RouteRegistry
    {
        return new RouteRegistry(require dirname(__DIR__, 4) . '/router/routes.php');
    }

    public function testOvertimeDocumentUsesCooperativeLetterheadAndSelectedJustificationState(): void
    {
        $view = file_get_contents(dirname(__DIR__, 4) . '/views/Pages/HRD/Overtime/Pdf.blade.php');
        $controller = file_get_contents(dirname(__DIR__, 4) . '/app/HRD/Modules/Overtime/Controllers/OvertimeController.php');

        self::assertIsString($view);
        self::assertIsString($controller);
        self::assertStringContainsString("@include('Komponen.Kop')", $view);
        self::assertStringContainsString('Surat Perintah Kerja Lembur (SPKL)', $view);
        self::assertStringContainsString('justification-list', $view);
        self::assertStringContainsString('not-selected', $view);
        self::assertStringContainsString('approvalDecisions', $view);
        self::assertStringContainsString('monthly_overtime_minutes', $controller);
        self::assertStringContainsString('justifications', $controller);
    }

    public function testAttendanceEvidenceIsOptionalForOvertimeSubmission(): void
    {
        $service = file_get_contents(dirname(__DIR__, 4) . '/app/HRD/Modules/Overtime/Services/OvertimeService.php');
        $view = file_get_contents(dirname(__DIR__, 4) . '/views/Pages/HRD/Overtime/Index.blade.php');

        self::assertIsString($service);
        self::assertIsString($view);
        self::assertStringContainsString("'attendance_id' => \$attendance ? (int) \$attendance->id : null", $service);
        self::assertStringNotContainsString('Lembur membutuhkan bukti absensi masuk dan pulang', $service);
        self::assertStringContainsString('Bukti absensi pada tanggal yang dipilih bersifat opsional.', $view);
        self::assertStringNotContainsString('Harus memiliki bukti check-in dan check-out', $view);
    }
}
