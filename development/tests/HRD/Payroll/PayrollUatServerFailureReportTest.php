<?php

declare(strict_types=1);

namespace Tests\HRD\Payroll;

use PHPUnit\Framework\TestCase;

final class PayrollUatServerFailureReportTest extends TestCase
{
    public function testReportsRepositoryRelativePhpLocationFromGuardedTemporaryLog(): void
    {
        $root = dirname(__DIR__, 4);
        $temporaryDirectory = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'payroll-uat-report-' . bin2hex(random_bytes(8));
        self::assertTrue(mkdir($temporaryDirectory, 0700));

        $logPath = $temporaryDirectory . DIRECTORY_SEPARATOR . 'payroll-uat-server.log';
        $process = null;
        $pipes = [];
        try {
            $requestId = '0123456789abcdef';
            $successfulRequestId = 'abcdef0123456789';
            $relativePath = 'development/scripts/uat/ReportPayrollUatServerFailure.php';
            $log = implode(PHP_EOL, [
                "[DEBUG-P28B-20261127] request_id={$requestId} route_scope=payroll_action",
                "[DEBUG-P28B-20261127] request_id={$requestId} failed_route=HRD-Karyawan-Salary-Overview-Api handler=SalaryAssignmentController::EmployeeOverviewApi",
                "[DEBUG-P28B-20261127] request_id={$requestId} controller_failure=php_error",
                "[DEBUG-P28B-20261127] request_id={$requestId} controller_failure_site=other_constructor",
                "[DEBUG-P28B-20261127] request_id={$requestId} controller_failure_detail=null_property_assignment",
                "[DEBUG-P28B-20261127] request_id={$requestId} php_location={$relativePath}:65",
                'PHP Fatal error: synthetic private diagnostic text in ' . $root . '/' . $relativePath . ' on line 65',
                "[DEBUG-P28B-20261127] request_id={$requestId} response_status=503 fatal=0",
                "[DEBUG-P28B-20261127] request_id={$successfulRequestId} route_scope=payroll_action",
                "[DEBUG-P28B-20261127] request_id={$successfulRequestId} index_stage=controller_constructed",
                "[DEBUG-P28B-20261127] request_id={$successfulRequestId} response_status=200 fatal=0",
            ]) . PHP_EOL;
            self::assertNotFalse(file_put_contents($logPath, $log));

            $process = proc_open(
                [PHP_BINARY, $root . '/development/scripts/uat/ReportPayrollUatServerFailure.php'],
                [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']],
                $pipes,
                $root,
                [
                    'GITHUB_ACTIONS' => 'true',
                    'GITHUB_WORKSPACE' => $root,
                    'RUNNER_TEMP' => $temporaryDirectory,
                    'PAYROLL_UAT_SERVER_LOG' => $logPath,
                ]
            );
            self::assertIsResource($process, 'Could not start the safe server diagnostic script.');
            fclose($pipes[0]);
            $stdout = stream_get_contents($pipes[1]);
            fclose($pipes[1]);
            $stderr = stream_get_contents($pipes[2]);
            fclose($pipes[2]);
            $exitCode = proc_close($process);
            $process = null;

            self::assertSame(0, $exitCode);
            self::assertStringContainsString('controller_failures=php_error', (string) $stdout);
            self::assertStringContainsString('controller_failure_sites=other_constructor', (string) $stdout);
            self::assertStringContainsString('route=HRD-Karyawan-Salary-Overview-Api handler=SalaryAssignmentController::EmployeeOverviewApi', (string) $stdout);
            self::assertStringContainsString('request_id=' . $requestId, (string) $stdout);
            self::assertStringContainsString('request_id=' . $successfulRequestId . ' payroll action HTTP 200 on payroll_action', (string) $stdout);
            self::assertStringContainsString('index_stages=controller_constructed', (string) $stdout);
            self::assertStringContainsString('controller_failure_details=null_property_assignment', (string) $stdout);
            self::assertStringContainsString('php_locations=' . $relativePath . ':65', (string) $stdout);
            self::assertStringContainsString('PHP fatal error at ' . $relativePath . ':65; details withheld.', (string) $stdout);
            self::assertStringNotContainsString($root, (string) $stdout);
            self::assertStringNotContainsString('synthetic private diagnostic text', (string) $stdout);
            self::assertSame('', trim((string) $stderr));
        } finally {
            foreach ($pipes as $pipe) {
                if (is_resource($pipe)) {
                    fclose($pipe);
                }
            }
            if (is_resource($process)) {
                proc_terminate($process);
                proc_close($process);
            }
            if (is_file($logPath)) {
                unlink($logPath);
            }
            if (is_dir($temporaryDirectory)) {
                rmdir($temporaryDirectory);
            }
        }
    }
}
