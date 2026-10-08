<?php

declare(strict_types=1);

namespace Tests\Cooperative\Regression;

use PHPUnit\Framework\TestCase;

final class MobileToastContractTest extends TestCase
{
    public function testToastIsPlacedAboveMobileNavigationAndRespectsSafeArea(): void
    {
        $root = dirname(__DIR__, 4);
        $toastCss = (string) file_get_contents($root . '/assets/mine/Toast.min.css');
        $head = (string) file_get_contents($root . '/views/Layout/head.blade.php');
        $cooperativeShellCss = (string) file_get_contents($root . '/assets/mine/kjppt-cooperative-shell.css');

        self::assertStringContainsString('Toast.min.css?v={{ $toastVersion }}', $head);
        self::assertStringContainsString('bottom:calc(4.25rem + env(safe-area-inset-bottom) + .75rem)', $toastCss);
        self::assertStringContainsString('z-index:1050', $toastCss);
        self::assertStringContainsString('prefers-reduced-motion:reduce', $toastCss);
        self::assertStringContainsString('z-index: 1040', $cooperativeShellCss);
    }

    public function testToastKeepsAReadableMobileWidth(): void
    {
        $root = dirname(__DIR__, 4);
        $toastCss = (string) file_get_contents($root . '/assets/mine/Toast.min.css');

        self::assertStringContainsString('left:.75rem', $toastCss);
        self::assertStringContainsString('max-width:calc(100% - 1.5rem)', $toastCss);
    }
}
