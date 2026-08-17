<?php

declare(strict_types=1);

namespace Tests\Cooperative;

use PHPUnit\Framework\TestCase;

final class NavigationVisualContractTest extends TestCase
{
    private string $root;

    protected function setUp(): void
    {
        $this->root = dirname(__DIR__, 2);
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
}
