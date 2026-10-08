<?php

declare(strict_types=1);

namespace Tests\Cooperative\Documents;

use PHPUnit\Framework\TestCase;

final class MemberPrintSignatureContractTest extends TestCase
{
    private function source(string $relativePath): string
    {
        $path = dirname(__DIR__, 4) . DIRECTORY_SEPARATOR . $relativePath;

        return (string) file_get_contents($path);
    }

    public function testGenericMemberViewsExcludeSignatureField(): void
    {
        $member = $this->source('app/Anggota.php');
        $controller = $this->source('app/AnggotaController.php');
        $printView = $this->source('views/Pages/Anggota/Formulir.blade.php');

        self::assertStringContainsString("except(['tandaTangan'])", $member);
        self::assertStringContainsString("'simpananPokok', 'saldoAwal', 'modalPenyertaan', 'namaKartu'", $member);
        self::assertStringContainsString("except(['password', 'tandaTangan'])", $controller);
        self::assertStringContainsString('unset($member->tandaTangan)', $controller);
        self::assertStringContainsString("@if (\$r === 'tandaTangan')", $printView);
        self::assertStringContainsString('@continue', $printView);
    }

    public function testMemberSignatureIsRenderedAsImageInPrintArea(): void
    {
        foreach ([
            'views/Pages/Anggota/Formulir.blade.php',
            'views/Pages/Anggota/Formulir2.blade.php',
        ] as $relativePath) {
            $view = $this->source($relativePath);

            self::assertStringContainsString('<img src="{{ $data[\'satu\']->tandaTangan }}"', $view);
            self::assertStringContainsString('data-signature-normalize="twice"', $view);
        }
    }
}
