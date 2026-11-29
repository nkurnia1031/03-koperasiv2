<?php

declare(strict_types=1);

namespace Tests\HRD\UAT;

use PHPUnit\Framework\TestCase;

require_once dirname(__DIR__, 4) . '/development/scripts/uat/PayrollUatFixtureFile.php';

final class PayrollUatFixtureFileTest extends TestCase
{
    private string $runnerTemp;
    private string $repositoryRoot;
    private string|false $previousRunnerTemp;
    private string|false $previousFixturePath;

    protected function setUp(): void
    {
        $this->repositoryRoot = dirname(__DIR__, 4);
        $this->runnerTemp = sys_get_temp_dir() . '/payroll-uat-fixture-test-' . bin2hex(random_bytes(8));
        mkdir($this->runnerTemp, 0700, true);
        $this->previousRunnerTemp = getenv('RUNNER_TEMP');
        $this->previousFixturePath = getenv('PAYROLL_UAT_FIXTURE_FILE');
        putenv('RUNNER_TEMP=' . $this->runnerTemp);
        putenv('PAYROLL_UAT_FIXTURE_FILE=' . $this->runnerTemp . '/payroll-uat-fixture.json');
    }

    protected function tearDown(): void
    {
        foreach (glob($this->runnerTemp . '/*') ?: [] as $path) {
            if (is_file($path) || is_link($path)) unlink($path);
        }
        rmdir($this->runnerTemp);
        $this->restoreEnvironment('RUNNER_TEMP', $this->previousRunnerTemp);
        $this->restoreEnvironment('PAYROLL_UAT_FIXTURE_FILE', $this->previousFixturePath);
    }

    public function testFixtureValuesAreMergedOutsideRepositoryWithPrivateFilePermissions(): void
    {
        mergePayrollUatFixtureFile(['period_id' => 123, 'create_amount' => '1200.50'], $this->repositoryRoot);
        mergePayrollUatFixtureFile(['employee_id' => 456], $this->repositoryRoot);

        $fixture = readPayrollUatFixtureFile($this->repositoryRoot);
        $path = payrollUatFixtureFilePath($this->repositoryRoot);

        self::assertTrue($fixture['period_id'] === 123 && $fixture['employee_id'] === 456 && $fixture['create_amount'] === '1200.50');
        self::assertSame($this->runnerTemp, dirname($path));
        self::assertSame(0600, fileperms($path) & 0777);
    }

    public function testFixturePathMustStayOutsideRepositoryAndWithinRunnerTemp(): void
    {
        putenv('PAYROLL_UAT_FIXTURE_FILE=' . $this->repositoryRoot . '/payroll-uat-fixture.json');

        try {
            payrollUatFixtureFilePath($this->repositoryRoot);
            self::fail('Expected repository path rejection.');
        } catch (\RuntimeException) {
            self::assertTrue(true);
        }
    }

    public function testExistingTemporaryFileIsNotOverwritten(): void
    {
        $temporaryPath = $this->runnerTemp . '/payroll-uat-fixture.json.tmp';
        file_put_contents($temporaryPath, 'preserve-existing-temporary-file');

        try {
            mergePayrollUatFixtureFile(['period_id' => 789], $this->repositoryRoot);
            self::fail('Expected exclusive temporary file creation to reject an existing file.');
        } catch (\RuntimeException) {
            self::assertSame('preserve-existing-temporary-file', file_get_contents($temporaryPath));
        }
    }

    private function restoreEnvironment(string $name, string|false $value): void
    {
        if ($value === false) {
            putenv($name);
            unset($_ENV[$name], $_SERVER[$name]);
            return;
        }

        putenv($name . '=' . $value);
    }
}
