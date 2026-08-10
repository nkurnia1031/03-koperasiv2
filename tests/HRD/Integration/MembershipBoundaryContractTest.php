<?php

declare(strict_types=1);

namespace Tests\HRD\Integration;

use PHPUnit\Framework\TestCase;

final class MembershipBoundaryContractTest extends TestCase
{
    public function testLegacyMemberListsUseExplicitMembershipIndicator(): void
    {
        $root = dirname(__DIR__, 3);
        $files = [
            'app/Anggota.php',
            'app/AnggotaController.php',
            'app/Model/AnggotaNew.php',
            'app/SimpananController.php',
            'app/SuratKuasaOnlineController.php',
            'app/PengurusController.php',
            'app/PengawasController.php',
            'app/NotulenRapatPengurusController.php',
            'app/NotulenRapatPengawasController.php',
        ];

        foreach ($files as $relative) {
            $source = file_get_contents($root . '/' . $relative);
            self::assertIsString($source, $relative);
            self::assertStringContainsString('noAnggota IS NOT NULL', $source, $relative);
        }
    }
}
