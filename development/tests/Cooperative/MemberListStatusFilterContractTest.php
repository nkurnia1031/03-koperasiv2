<?php

declare(strict_types=1);

namespace Tests\Cooperative;

use PHPUnit\Framework\TestCase;

final class MemberListStatusFilterContractTest extends TestCase
{
    private function source(string $relativePath): string
    {
        return (string) file_get_contents(
            dirname(__DIR__, 3) . DIRECTORY_SEPARATOR . $relativePath
        );
    }

    public function testMemberListDefaultsToActiveMembers(): void
    {
        $pageController = $this->source('app/Anggota.php');
        $apiController = $this->source('app/AnggotaController.php');

        self::assertStringContainsString("->where('status', 'Aktif')", $pageController);
        self::assertStringContainsString("'status' => ['Aktif']", $apiController);
        self::assertStringContainsString("'active' => ['status' => ['Aktif'], 'verif' => true]", $apiController);
    }

    public function testMemberStatusDropdownOffersOperationalViews(): void
    {
        $view = $this->source('views/Pages/Anggota/Index.blade.php');
        $styles = $this->source('assets/mine/kjppt-cooperative-admin.css');

        self::assertStringContainsString('setMemberView', $view);
        self::assertStringContainsString("setMemberView('verification')", $view);
        self::assertStringContainsString("setMemberView('retired')", $view);
        self::assertStringContainsString("setMemberView('stopped')", $view);
        self::assertStringContainsString('Verifikasi anggota baru', $view);
        self::assertStringContainsString('Anggota pensiun', $view);
        self::assertStringContainsString('Anggota berhenti', $view);
        self::assertStringContainsString('member-list-header', $view);
        self::assertStringContainsString('member-list-actions', $view);
        self::assertStringContainsString('position: static !important', $styles);
    }
}
