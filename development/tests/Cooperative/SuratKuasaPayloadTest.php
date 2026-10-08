<?php

declare(strict_types=1);

namespace Tests\Cooperative;

use PHPUnit\Framework\TestCase;

final class SuratKuasaPayloadTest extends TestCase
{
    public function testSuratKuasaApiSourceRemovesPasswordFromRows(): void
    {
        $source = file_get_contents(dirname(__DIR__, 3) . '/app/SuratKuasaOnlineController.php');

        self::assertIsString($source);
        self::assertStringContainsString("unset(\$item['password'])", $source);
        self::assertStringContainsString('unset($item->password)', $source);
    }
}
