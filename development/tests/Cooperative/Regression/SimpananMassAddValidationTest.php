<?php

declare(strict_types=1);

namespace Tests\Cooperative\Regression;

use PHPUnit\Framework\TestCase;

final class SimpananMassAddValidationTest extends TestCase
{
    public function testMassAddGuardsEmptySelectionBeforeDatabaseMutation(): void
    {
        $root = dirname(__DIR__, 4);
        $controller = (string) file_get_contents($root . '/app/SimpananController.php');
        $view = (string) file_get_contents($root . '/views/Pages/Simpanan/Index.blade.php');
        $massAddStart = strpos($controller, 'public function MassAdd(');
        $massDeleteStart = strpos($controller, 'public function MassDelete(');
        self::assertIsInt($massAddStart);
        self::assertIsInt($massDeleteStart);
        $massAdd = substr($controller, $massAddStart, $massDeleteStart - $massAddStart);

        self::assertStringContainsString('$this->requestIds($Request->idAnggota ?? null)', $massAdd);
        self::assertStringContainsString("'missing_members'", $massAdd);
        self::assertStringContainsString('Pilih minimal satu anggota sebelum menambahkan Simpanan.', $massAdd);
        self::assertStringContainsString('\'error_class\' => get_class($th)', $massAdd);
        self::assertStringNotContainsString('$out[\'msg\'] = $th->getMessage();', $massAdd);

        self::assertStringContainsString('title="Silahkan Pilih Anggota yang ingin ditambahkan data simpanannya"', $view);
        self::assertStringContainsString('title="Silahkan Pilih Anggota yang ingin dihapus data simpanannya"', $view);
        self::assertStringContainsString('#form-filter button:disabled', $view);
        self::assertStringContainsString('type="submit" v-else', $view);
        self::assertStringContainsString('disabled', $view);
        self::assertStringContainsString('data.message || (data.data && data.data.msg)', $view);
    }
}
