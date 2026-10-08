<?php

declare(strict_types=1);

namespace Tests\HRD\Integration;

use PHPUnit\Framework\TestCase;

final class TourContractTest extends TestCase
{
    public function testDriverRuntimeIsDisabledFromHrdLayout(): void
    {
        $root = dirname(__DIR__, 4);
        $layout = (string) file_get_contents($root . '/views/Layout/html.blade.php');
        $head = (string) file_get_contents($root . '/views/Layout/head.blade.php');

        self::assertStringNotContainsString('assets/vendor/driver.js/', $layout);
        self::assertStringNotContainsString('assets/mine/kjppt-tour-', $layout);
        self::assertStringNotContainsString('data-tour-launcher', $layout);
        self::assertStringNotContainsString('assets/vendor/driver.js/', $head);
        self::assertStringNotContainsString('assets/mine/kjppt-tour.css', $head);
    }
}
