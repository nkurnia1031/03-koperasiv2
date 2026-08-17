<?php

declare(strict_types=1);

namespace Tests\Cooperative\Umrah;

use PHPUnit\Framework\TestCase;

final class UmrahFlowContractTest extends TestCase
{
    private function read(string $path): string
    {
        return (string) file_get_contents(dirname(__DIR__, 3) . '/' . $path);
    }

    public function testMemberApiExcludesArchivedPackagesAndSchedules(): void
    {
        $controller = $this->read('app/TabunganUmrohController.php');

        self::assertStringContainsString("status = 'Aktif' AND deleted_at IS NULL", $controller);
        self::assertStringContainsString("j.status = 'Dibuka'", $controller);
        self::assertStringContainsString('j.deleted_at IS NULL', $controller);
        self::assertStringContainsString('p.deleted_at IS NULL', $controller);
    }

    public function testCommitRevalidatesScheduleAndSimulationOnServer(): void
    {
        $controller = $this->read('app/TabunganUmrohController.php');

        self::assertStringContainsString('idPaketUmroh = ?', $controller);
        self::assertStringContainsString("status = 'Dibuka'", $controller);
        self::assertStringContainsString('tanggalBerangkat >= CURDATE()', $controller);
        self::assertStringContainsString('$targetDanaExpected = $hargaPerOrang * $jumlahOrang;', $controller);
        self::assertStringContainsString('$setoranExpected = (int) ceil', $controller);
        self::assertStringContainsString('$db->beginTransaction();', $controller);
        self::assertStringContainsString('$db->commit();', $controller);
    }

    public function testMemberViewMakesScheduleChoiceExplicitAndExplainsEstimate(): void
    {
        $view = $this->read('views/Pages/TabunganUmroh/Index.blade.php');

        self::assertStringContainsString('value="">Belum pilih jadwal</option>', $view);
        self::assertStringContainsString("this.selectedScheduleId = '';", $view);
        self::assertStringContainsString("formData.append('tenorBulan', this.bulanSimulasi);", $view);
        self::assertStringContainsString('bukan tagihan atau kontrak pembayaran', $view);
        self::assertStringContainsString('Paket terpilih untuk simulasi', $view);
    }

    public function testMemberApiDoesNotExposeRawExceptions(): void
    {
        $controller = $this->read('app/TabunganUmrohController.php');

        self::assertStringNotContainsString("'error' => \$th->getMessage()", $controller);
        self::assertStringContainsString('Data Tabungan Umroh belum siap.', $controller);
        self::assertStringContainsString('Komitmen tabungan umroh belum bisa disimpan.', $controller);
    }
}
