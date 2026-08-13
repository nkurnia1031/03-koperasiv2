<?php

declare(strict_types=1);

namespace Tests\HRD\Integration;

use PHPUnit\Framework\TestCase;

final class TourContractTest extends TestCase
{
    public function testTourAssetsUseLocalVendorAndManager(): void
    {
        $root = dirname(__DIR__, 3);
        self::assertFileExists($root . '/assets/vendor/driver.js/driver.js');
        self::assertFileExists($root . '/assets/vendor/driver.js/driver.css');
        self::assertFileExists($root . '/assets/mine/kjppt-tour-manager.js');
        self::assertStringContainsString('localStorage', (string) file_get_contents($root . '/assets/mine/kjppt-tour-manager.js'));
        self::assertStringNotContainsString('https://cdn', (string) file_get_contents($root . '/assets/mine/kjppt-tour-manager.js'));
    }
}
