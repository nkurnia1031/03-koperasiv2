<?php

declare(strict_types=1);

namespace Tests\HRD\ESS;

use app\HRD\Kernel\ModuleRegistry;
use PHPUnit\Framework\TestCase;

final class EssContractTest extends TestCase
{
    public function testEssNavigationAndApiUseDeclaredResponseTypes(): void
    {
        $modules = (new ModuleRegistry())->all();
        $ess = current(array_filter($modules, static fn (array $module): bool => $module['name'] === 'ess'));

        self::assertIsArray($ess);
        self::assertSame('html', $ess['routes']['HRD-ESS']['response']);
        self::assertSame('json', $ess['routes']['HRD-ESS-Api']['response']);
        self::assertSame('hrd.ess.self', $ess['navigation'][0]['permission']);
    }
}
