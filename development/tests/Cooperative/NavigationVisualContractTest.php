<?php

declare(strict_types=1);

namespace Tests\Cooperative;

use PHPUnit\Framework\TestCase;

final class NavigationVisualContractTest extends TestCase
{
    private string $root;

    protected function setUp(): void
    {
        $this->root = dirname(__DIR__, 3);
    }

    public function testCooperativeLayoutLoadsOneSharedNavigationStylesheet(): void
    {
        $head = (string) file_get_contents($this->root . '/views/Layout/head.blade.php');
        $shell = (string) file_get_contents($this->root . '/assets/mine/kjppt-cooperative-navigation.css');

        self::assertStringContainsString('kjppt-cooperative-navigation.css', $head);
        self::assertStringContainsString('.cooperative-workspace #wrapper .cooperative-sidebar .nav-item.active', $shell);
        self::assertStringContainsString('box-shadow: inset 3px 0 0 #f1f2b5', $shell);
        self::assertStringContainsString('kjppt-cooperative-shell.js', (string) file_get_contents($this->root . '/views/Layout/html.blade.php'));
    }

    public function testBerandaAndProfilUseTheSameActiveStateContract(): void
    {
        $adminSidebar = (string) file_get_contents($this->root . '/views/Layout/sidebar/Admin.blade.php');
        $memberSidebar = (string) file_get_contents($this->root . '/views/Layout/sidebar/Anggota.blade.php');

        self::assertStringContainsString("\$data['link'] == 'Beranda'", $adminSidebar);
        self::assertStringContainsString("\$data['link'] == 'Profil'", $adminSidebar);
        self::assertStringContainsString("\$data['link'] == 'Profil'", $memberSidebar);
        self::assertStringContainsString("\$data['link'] == 'Beranda'", $memberSidebar);
    }

    public function testMobileMenuCanRepresentRoutesHiddenInsideTheDrawer(): void
    {
        $mobileSidebar = (string) file_get_contents($this->root . '/views/Layout/sidebar/MobileCooperative.blade.php');

        self::assertStringContainsString('$cooperativeMenuActive', $mobileSidebar);
        self::assertStringContainsString('aria-current="page"', $mobileSidebar);
        self::assertStringContainsString("['label' => 'Beranda', 'route' => 'Beranda'", $mobileSidebar);
    }

    public function testWorkspaceSwitchLivesBelowBukuSixteenInsteadOfCooperativeTopbar(): void
    {
        $adminSidebar = (string) file_get_contents($this->root . '/views/Layout/sidebar/Admin.blade.php');
        $layout = (string) file_get_contents($this->root . '/views/Layout/html.blade.php');

        self::assertStringContainsString('cooperative-workspace-switch-item', $adminSidebar);
        self::assertStringContainsString('Buka HRIS KJPPT', $adminSidebar);
        self::assertLessThan(strpos($adminSidebar, 'Upload-data'), strpos($adminSidebar, 'cooperative-workspace-switch-item'));
        self::assertStringNotContainsString('Buka HRIS KJPPT', $layout);
    }

    public function testMobileDrawerReservesBottomNavigationAndLocksPageScroll(): void
    {
        $shell = (string) file_get_contents($this->root . '/assets/mine/kjppt-cooperative-shell.css');

        self::assertStringContainsString('bottom: calc(64px + env(safe-area-inset-bottom, 0px))', $shell);
        self::assertStringContainsString('overflow-y: auto', $shell);
        self::assertStringContainsString('overscroll-behavior: contain', $shell);
        self::assertStringContainsString('.cooperative-workspace.cooperative-drawer-open', $shell);
    }

    public function testDesktopCooperativeSidebarIsBoundedToViewportAndScrollable(): void
    {
        $shell = (string) file_get_contents($this->root . '/assets/mine/kjppt-cooperative-shell.css');

        self::assertStringContainsString('height: calc(100dvh - 2rem)', $shell);
        self::assertStringContainsString('max-height: calc(100dvh - 2rem)', $shell);
        self::assertStringContainsString('overflow-y: auto', $shell);
    }
}
