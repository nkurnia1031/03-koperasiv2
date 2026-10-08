<?php

declare(strict_types=1);

namespace Tests\Cooperative\Documents;

use PHPUnit\Framework\TestCase;

final class SuratKuasaDocumentContractTest extends TestCase
{
    private function read(string $path): string
    {
        return (string) file_get_contents(dirname(__DIR__, 4) . '/' . $path);
    }

    public function testCreateUsesTheMemberSignatureFromServerAndRejectsDuplicate(): void
    {
        $model = $this->read('app/Model/SuratKuasaOnline.php');

        self::assertStringContainsString('SELECT tandaTangan FROM anggota WHERE idAnggota = ?', $model);
        self::assertStringContainsString('$Request->input->ttd = $signature;', $model);
        self::assertStringContainsString('hasExistingLetter', $model);
        self::assertStringContainsString('Surat kuasa Anda sudah tersimpan.', $model);
    }

    public function testApiKeepsOwnerRestrictionAndDoesNotExposeRawDeleteErrors(): void
    {
        $controller = $this->read('app/SuratKuasaOnlineController.php');

        self::assertStringContainsString('idAnggota = ?', $controller);
        self::assertStringContainsString('canViewAllProxyRecords', $controller);
        self::assertStringNotContainsString('$pesan = $th->getMessage();', $controller);
        self::assertStringContainsString('Data surat kuasa belum dapat dihapus.', $controller);
    }

    public function testMemberViewsExplainSourceSignatureAndNormalizeAtRender(): void
    {
        $createView = $this->read('views/Pages/SuratKuasaOnline/Anggota.blade.php');
        $savedView = $this->read('views/Pages/SuratKuasaOnline/AnggotaSudah.blade.php');
        $printView = $this->read('views/Pages/SuratKuasaOnline/Cetak.blade.php');

        self::assertStringContainsString('tanda tangan yang tersimpan', $createView);
        self::assertStringContainsString('profil Anda', $createView);
        self::assertStringContainsString('required', $createView);
        self::assertStringContainsString('data-signature-normalize="twice"', $createView);
        self::assertStringContainsString('data-signature-normalize="twice"', $savedView);
        self::assertStringContainsString('data-signature-normalize="twice"', $printView);
        self::assertStringContainsString('Surat kuasa Anda sudah tersimpan.', $savedView);
    }
}
