<?php

declare(strict_types=1);

namespace Tests\HRD\UAT;

use PHPUnit\Framework\TestCase;

final class UatArtifactTest extends TestCase
{
    private string $root;

    protected function setUp(): void
    {
        $this->root = dirname(__DIR__, 4);
    }

    public function testUatPackageContainsRequiredRoleAndDecisionArtifacts(): void
    {
        foreach ([
            'development/Rencana/UAT/README.md',
            'development/Rencana/UAT/MATRIX-ROLE.md',
            'development/Rencana/UAT/CHECKLIST-ADMIN.md',
            'development/Rencana/UAT/CHECKLIST-ESS-DAN-ANGGOTA.md',
            'development/Rencana/UAT/CHECKLIST-FINANCE-AND-GOVERNANCE.md',
            'development/Rencana/UAT/DEFECT-LOG.md',
            'development/Rencana/UAT/UAT-SIGNOFF.md',
            'development/Rencana/OPERASIONAL/DECISIONS.md',
            'development/Rencana/OPERASIONAL/RUNBOOK-ROLLOUT-ROLLBACK.md',
            'development/Rencana/OPERASIONAL/BACKUP-RESTORE-DRILL.md',
            'development/scripts/uat/ProvisionUatFixtures.php',
        ] as $path) {
            self::assertFileExists($this->root . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $path));
        }
    }

    public function testFixtureProvisionerDefaultsToSafeDryRun(): void
    {
        $source = (string) file_get_contents($this->root . DIRECTORY_SEPARATOR . 'development/scripts/uat/ProvisionUatFixtures.php');

        self::assertStringContainsString("if (!\$options['apply'])", $source);
        self::assertStringContainsString('UAT-LOCAL-APPLY', $source);
        self::assertStringContainsString('localhost', $source);
        self::assertStringContainsString('$pdo->beginTransaction()', $source);
        self::assertStringContainsString('$pdo->rollBack()', $source);
        self::assertStringContainsString('Password tidak ditampilkan', $source);
    }

    public function testImportTemplateIsSyntheticAndDoesNotContainMemberNumber(): void
    {
        $path = $this->root . DIRECTORY_SEPARATOR . 'development/Rencana/UAT/templates/karyawan-template.csv';
        $contents = (string) file_get_contents($path);

        self::assertStringContainsString('example.invalid', $contents);
        self::assertStringContainsString('UAT-EMP-', $contents);
        self::assertStringNotContainsString('111111', $contents);
        self::assertStringNotContainsString('746', $contents);
    }

    public function testUatDoesNotDeclareProductionGo(): void
    {
        $signoff = (string) file_get_contents($this->root . DIRECTORY_SEPARATOR . 'development/Rencana/UAT/UAT-SIGNOFF.md');

        self::assertStringContainsString('NO-GO untuk production', $signoff);
        self::assertStringContainsString('Payroll final tetap off', (string) file_get_contents(
            $this->root . DIRECTORY_SEPARATOR . 'development/Rencana/OPERASIONAL/DECISIONS.md'
        ));
    }
}
