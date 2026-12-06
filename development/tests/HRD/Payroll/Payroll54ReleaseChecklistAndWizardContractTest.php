<?php

declare(strict_types=1);

namespace Tests\HRD\Payroll;

use PHPUnit\Framework\TestCase;

final class Payroll54ReleaseChecklistAndWizardContractTest extends TestCase
{
    private string $root;
    private string $checklistPath;
    private string $wizardPath;

    protected function setUp(): void
    {
        $this->root = dirname(__DIR__, 4);
        $this->checklistPath = $this->root . '/docs/operations/payroll-production-release-checklist.md';
        $this->wizardPath = $this->root . '/development/scripts/ops/payroll-release-gate-wizard.sh';
    }

    public function testChecklistLinksCompletedCiPrerequisitesDecemberGuardAndFailClosedGovernance(): void
    {
        self::assertFileExists($this->checklistPath);
        $doc = (string) file_get_contents($this->checklistPath);

        foreach ([
            '#11', '#12', '#13', '#40', '#72', '#73', '#74', '#75', '#54',
            'backup_restore', 'parallel_run', 'pph21_approval',
            'FAIL-CLOSED', 'finalization_enabled', 'Desember',
            'HRD-Payroll-Release-Gate', 'HRD-Payroll-Release-Accept', 'HRD-Payroll-Release-Activate',
            'payroll-release-gate-wizard.sh',
        ] as $needle) {
            self::assertStringContainsString($needle, $doc, 'Checklist must document: ' . $needle);
        }
    }

    public function testWizardNeverAutoActivatesProductionAndPassesFailClosedCheck(): void
    {
        self::assertFileExists($this->wizardPath);
        $script = (string) file_get_contents($this->wizardPath);
        $executableLines = array_filter(
            preg_split('/\R/', $script) ?: [],
            static fn (string $line): bool => !preg_match('/^\s*#/', $line)
        );
        $executableBody = implode("\n", $executableLines);

        self::assertDoesNotMatchRegularExpression('/finalization_enabled[\'"]?\s*(=>|:=|=)\s*true/i', $executableBody);
        self::assertStringNotContainsString('curl ', $executableBody);
        self::assertStringContainsString('FAIL-CLOSED', $script);

        $output = [];
        $exitCode = 0;
        exec('bash ' . escapeshellarg($this->wizardPath) . ' --check 2>&1', $output, $exitCode);
        $joined = implode("\n", $output);
        self::assertSame(0, $exitCode, "Wizard --check failed:\n" . $joined);
        self::assertStringContainsString('finalization_enabled=false', $joined);
        self::assertStringContainsString('Release gate fail-closed guard verified', $joined);
    }

    public function testWizardValidateJsonRejectsUnsafeUrlsAndInRepoFilesAndAcceptsCleanExternalPacket(): void
    {
        $tmpDir = sys_get_temp_dir();
        $validFile = $tmpDir . '/hris76-valid-evidence-' . bin2hex(random_bytes(4)) . '.json';
        $invalidFile = $tmpDir . '/hris76-invalid-evidence-' . bin2hex(random_bytes(4)) . '.json';
        $inRepoFile = $this->root . '/development/hris76-temp-should-fail-' . bin2hex(random_bytes(4)) . '.json';

        $validPacket = [
            'backup_restore' => [
                'evidence_status' => 'accepted',
                'reference_url' => 'https://docs.internal.example/payroll-54/backup-restore-2026-12',
            ],
            'parallel_run' => [
                'evidence_status' => 'accepted',
                'reference_url' => 'https://docs.internal.example/payroll-54/parallel-run-2026-12',
            ],
            'pph21_approval' => [
                'evidence_status' => 'accepted',
                'reference_url' => 'https://docs.internal.example/payroll-54/pph21-approval-2026-12',
                'evidence_version' => 'PMK-168-2023-TER-2026.1',
            ],
        ];
        $invalidPacket = $validPacket;
        $invalidPacket['backup_restore']['reference_url'] = 'https://docs.internal.example/report?token=secret123';
        $invalidPacket['pph21_approval']['evidence_version'] = '';

        file_put_contents($validFile, json_encode($validPacket, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR));
        file_put_contents($invalidFile, json_encode($invalidPacket, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR));
        file_put_contents($inRepoFile, json_encode($validPacket, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR));

        try {
            $outValid = [];
            $codeValid = 0;
            exec('bash ' . escapeshellarg($this->wizardPath) . ' --validate-json ' . escapeshellarg($validFile) . ' 2>&1', $outValid, $codeValid);
            self::assertSame(0, $codeValid, implode("\n", $outValid));
            self::assertStringContainsString('VALID:', implode("\n", $outValid));
            self::assertStringContainsString('TIDAK mengaktifkan finalisasi payroll produksi', implode("\n", $outValid));

            $outInvalid = [];
            $codeInvalid = 0;
            exec('bash ' . escapeshellarg($this->wizardPath) . ' --validate-json ' . escapeshellarg($invalidFile) . ' 2>&1', $outInvalid, $codeInvalid);
            self::assertNotSame(0, $codeInvalid);
            self::assertStringContainsString('query string', implode("\n", $outInvalid));
            self::assertStringContainsString('evidence_version', implode("\n", $outInvalid));

            $outInRepo = [];
            $codeInRepo = 0;
            exec('bash ' . escapeshellarg($this->wizardPath) . ' --validate-json ' . escapeshellarg($inRepoFile) . ' 2>&1', $outInRepo, $codeInRepo);
            self::assertNotSame(0, $codeInRepo);
            self::assertStringContainsString('OUTSIDE the repository', implode("\n", $outInRepo));
        } finally {
            @unlink($validFile);
            @unlink($invalidFile);
            @unlink($inRepoFile);
        }
    }
}
