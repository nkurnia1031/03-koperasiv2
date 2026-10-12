<?php

declare(strict_types=1);

namespace Tests\HRD\Shell;

use PHPUnit\Framework\TestCase;

final class HrisAccessibilityContractTest extends TestCase
{
    private string $root;

    protected function setUp(): void
    {
        $this->root = dirname(__DIR__, 4);
    }

    public function testSidebarUsesLandmarkAndValidListStructure(): void
    {
        $sidebar = $this->read('views/Layout/sidebar/HRD.blade.php');

        self::assertStringContainsString('<aside class="navbar-nav sidebar sidebar-dark accordion hris-sidebar"', $sidebar);
        self::assertMatchesRegularExpression('/<nav\b[^>]*aria-label="Menu HRIS"[^>]*>/', $sidebar);
        self::assertStringContainsString('<ul class="navbar-nav">', $sidebar);
        self::assertDoesNotMatchRegularExpression('/<ul[^>]*>\s*<div/m', $sidebar);
        self::assertDoesNotMatchRegularExpression('/<ul[^>]*>\s*<hr/m', $sidebar);
    }

    public function testHiddenMobileSidebarRemovesFocusableContentFromAccessibilityTree(): void
    {
        $javascript = $this->read('assets/mine/kjppt-hris-shell.js');

        self::assertStringContainsString('setSidebarAccessibility', $javascript);
        self::assertStringContainsString("sidebar.setAttribute('inert', '')", $javascript);
        self::assertStringContainsString("sidebar.removeAttribute('inert')", $javascript);
    }

    public function testGuideAndWorkspaceTextUseTheAccessibleInfoToken(): void
    {
        $designSystem = $this->read('assets/mine/kjppt-design-system.css');
        $guide = $this->read('assets/mine/kjppt-guide.css');
        $shell = $this->read('assets/mine/kjppt-hris-shell.css');

        self::assertStringContainsString('--kj-color-info-strong: #1f6f79', $designSystem);
        self::assertStringContainsString('color: var(--kj-color-info-strong)', $guide);
        self::assertStringContainsString('color: var(--kj-color-brand, #135058)', $shell);
        self::assertStringContainsString('background: #fff;', $shell);
        self::assertStringContainsString('color: var(--kj-color-info-strong, #1f6f79)', $shell);
    }

    private function read(string $path): string
    {
        $contents = file_get_contents($this->root . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $path));
        self::assertNotFalse($contents, sprintf('Tidak dapat membaca %s', $path));

        return $contents;
    }
}
