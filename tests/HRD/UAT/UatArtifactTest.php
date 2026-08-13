<?php

declare(strict_types=1);

namespace Tests\HRD\UAT;

use PHPUnit\Framework\TestCase;

final class UatArtifactTest extends TestCase
{
    private string $root;

    protected function setUp(): void
    {
        $this->root = dirname(__DIR__, 3);
    }

    public function testUatPackageContainsRequiredRoleAndDecisionArtifacts(): void
    {
        foreach ([
            'Rencana/UAT/README.md',
            'Rencana/UAT/MATRIX-ROLE.md',
            'Rencana/UAT/CHECKLIST-ADMIN.md',
            'Rencana/UAT/CHECKLIST-ESS-DAN-ANGGOTA.md',
            'Rencana/UAT/CHECKLIST-FINANCE-AND-GOVERNANCE.md',
            'Rencana/UAT/DEFECT-LOG.md',
            'Rencana/UAT/UAT-SIGNOFF.md',
            'Rencana/OPERASIONAL/DECISIONS.md',
            'Rencana/OPERASIONAL/RUNBOOK-ROLLOUT-ROLLBACK.md',
            'Rencana/OPERASIONAL/BACKUP-RESTORE-DRILL.md',
            'scripts/uat/ProvisionUatFixtures.php',
        ] as $path) {
            self::assertFileExists($this->root . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $path));
        }
    }

    public function testFixtureProvisionerDefaultsToSafeDryRun(): void
    {
        $source = (string) file_get_contents($this->root . DIRECTORY_SEPARATOR . 'scripts/uat/ProvisionUatFixtures.php');

        self::assertStringContainsString("if (!\$options['apply'])", $source);
        self::assertStringContainsString('UAT-LOCAL-APPLY', $source);
        self::assertStringContainsString('localhost', $source);
        self::assertStringContainsString('$pdo->beginTransaction()', $source);
        self::assertStringContainsString('$pdo->rollBack()', $source);
        self::assertStringContainsString('Password tidak ditampilkan', $source);
    }

    public function testImportTemplateIsSyntheticAndDoesNotContainMemberNumber(): void
    {
        $path = $this->root . DIRECTORY_SEPARATOR . 'Rencana/UAT/templates/karyawan-template.csv';
        $contents = (string) file_get_contents($path);

        self::assertStringContainsString('example.invalid', $contents);
        self::assertStringContainsString('UAT-EMP-', $contents);
        self::assertStringNotContainsString('111111', $contents);
        self::assertStringNotContainsString('746', $contents);
    }

    public function testUatDoesNotDeclareProductionGo(): void
    {
        $signoff = (string) file_get_contents($this->root . DIRECTORY_SEPARATOR . 'Rencana/UAT/UAT-SIGNOFF.md');

        self::assertStringContainsString('NO-GO untuk production', $signoff);
        self::assertStringContainsString('Payroll final tetap off', (string) file_get_contents(
            $this->root . DIRECTORY_SEPARATOR . 'Rencana/OPERASIONAL/DECISIONS.md'
        ));
    }
}
