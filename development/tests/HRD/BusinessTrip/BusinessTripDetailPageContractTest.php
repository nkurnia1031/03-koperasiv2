<?php

declare(strict_types=1);

namespace Tests\HRD\BusinessTrip;

use app\HRD\Kernel\ModuleRegistry;
use PHPUnit\Framework\TestCase;

final class BusinessTripDetailPageContractTest extends TestCase
{
    public function testTripAndSettlementHaveSeparateEmployeeAndManagementPages(): void
    {
        $modules = (new ModuleRegistry())->all();
        $module = current(array_filter($modules, static fn (array $item): bool => $item['name'] === 'business-trip'));

        self::assertIsArray($module);
        foreach ([
            'HRD-BusinessTrip-Detail' => ['BusinessTripController', 'DetailPage', 'hrd.trip.self'],
            'HRD-BusinessTrip-Settlement-Detail' => ['BusinessTripController', 'SettlementPage', 'hrd.trip.self'],
            'HRD-BusinessTrip-Management-Detail' => ['BusinessTripVerificationController', 'DetailPage', 'hrd.trip.review'],
            'HRD-BusinessTrip-Management-Settlement' => ['BusinessTripVerificationController', 'SettlementPage', 'hrd.trip.review'],
        ] as $route => [$controller, $handler, $permission]) {
            self::assertSame(['GET'], $module['routes'][$route]['methods'], $route);
            self::assertSame('html', $module['routes'][$route]['response'], $route);
            self::assertSame($permission, $module['routes'][$route]['permission'], $route);
            self::assertSame($handler, $module['routes'][$route]['@'], $route);
            self::assertStringEndsWith('\\' . $controller, $module['routes'][$route]['class'], $route);
        }
    }

    public function testListDoesNotRenderLegacyDetailOrSettlementModal(): void
    {
        $verification = file_get_contents(dirname(__DIR__, 4) . '/views/Pages/HRD/BusinessTrip/Verification.blade.php');
        $employee = file_get_contents(dirname(__DIR__, 4) . '/views/Pages/HRD/BusinessTrip/Index.blade.php');

        self::assertIsString($verification);
        self::assertIsString($employee);
        self::assertStringNotContainsString('tripDetailModal', $verification);
        self::assertStringNotContainsString('settlementModal', $employee);
        self::assertStringContainsString('HRD-BusinessTrip-Management-Detail?id=', $verification);
        self::assertStringContainsString('HRD-BusinessTrip-Management-Settlement?id=', $verification);
        self::assertStringContainsString('HRD-BusinessTrip-Detail?id=', $employee);
        self::assertStringContainsString('HRD-BusinessTrip-Settlement-Detail?id=', $employee);
    }

    public function testInteractiveTablesAndLocalTasteSkillContractArePresent(): void
    {
        foreach (['Detail.blade.php', 'Settlement.blade.php'] as $view) {
            $content = file_get_contents(dirname(__DIR__, 4) . '/views/Pages/HRD/BusinessTrip/' . $view);
            self::assertIsString($content);
            self::assertStringContainsString('table', $content, $view);
            self::assertStringContainsString('w-100', $content, $view);
            self::assertStringContainsString('bt-data-table', $content, $view);
        }

        self::assertFileExists(dirname(__DIR__, 4) . '/.agents/skills/design-taste-frontend/SKILL.md');
        $agents = file_get_contents(dirname(__DIR__, 4) . '/AGENTS.md');
        self::assertIsString($agents);
        self::assertStringContainsString('Prinsip UI/UX wajib untuk perubahan baru', $agents);
    }
}
