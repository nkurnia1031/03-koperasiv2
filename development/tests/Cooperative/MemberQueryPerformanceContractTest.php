<?php

declare(strict_types=1);

namespace Tests\Cooperative;

use PHPUnit\Framework\TestCase;

final class MemberQueryPerformanceContractTest extends TestCase
{
    public function testMemberApiUsesDatabaseExistenceChecksInsteadOfLoadingPendingIds(): void
    {
        $source = file_get_contents(__DIR__ . '/../../../app/AnggotaController.php');

        self::assertIsString($source);
        self::assertStringContainsString('FILTER_VALIDATE_BOOLEAN', $source);
        self::assertStringContainsString('NOT EXISTS (SELECT 1 FROM verifikasi AS v_pending', $source);
        self::assertStringContainsString('EXISTS (SELECT 1 FROM verifikasi AS v_verified', $source);
        self::assertStringNotContainsString('$idNot = AnggotaNew::getBelumVerif()', $source);
    }

    public function testMemberEnrichmentScopesRowsAndUsesKeyedLookups(): void
    {
        $source = file_get_contents(__DIR__ . '/../../../app/Model/AnggotaNew.php');
        $migration = file_get_contents(__DIR__ . '/../../../db/migrations/20260829010000_add_cooperative_member_query_indexes.php');

        self::assertIsString($source);
        self::assertIsString($migration);
        self::assertStringContainsString("keyBy('idAnggota')", $source);
        self::assertStringContainsString('WHERE {$totalWhere}', $source);
        self::assertStringContainsString('WHERE {$shuWhere}', $source);
        self::assertStringContainsString('idx_verifikasi_idanggota', $migration);
        self::assertStringContainsString('idx_simpanan_idanggota', $migration);
    }

    public function testMemberFilterOptionsUseOneScopedQuery(): void
    {
        $source = file_get_contents(__DIR__ . '/../../../app/AnggotaController.php');

        self::assertIsString($source);
        self::assertStringContainsString("'SELECT ' . implode(', ', \$data['select'])", $source);
        self::assertStringNotContainsString('SELECT DISTINCT $k FROM $tb', $source);
        self::assertStringNotContainsString("collect(\$data['filter'][\$k]->isi)->pluck(\$k)", $source);
    }
}
