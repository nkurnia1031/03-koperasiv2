<?php

declare(strict_types=1);

namespace Tests\HRD\BusinessTrip;

use app\HRD\Kernel\ModuleRegistry;
use PHPUnit\Framework\TestCase;

final class TripSettlementManagementContractTest extends TestCase
{
    public function testManagementWorkflowAndAuditRoutesArePublished(): void
    {
        $modules = (new ModuleRegistry())->all();
        $module = current(array_filter($modules, static fn (array $item): bool => $item['name'] === 'business-trip'));

        self::assertIsArray($module);
        foreach ([
            'HRD-BusinessTrip-Management',
            'HRD-BusinessTrip-Management-Api',
            'HRD-BusinessTrip-Detail-Api',
            'HRD-BusinessTrip-Itinerary-Save',
            'HRD-BusinessTrip-Edit',
            'HRD-BusinessTrip-Comment',
            'HRD-BusinessTrip-Default-Expense-Save',
            'HRD-BusinessTrip-Default-Expense-Archive',
            'HRD-BusinessTrip-Default-Expense-Toggle',
            'HRD-BusinessTrip-Bulk-Approval',
        ] as $route) {
            self::assertArrayHasKey($route, $module['routes']);
        }

        self::assertSame('hrd.trip.review', $module['routes']['HRD-BusinessTrip-Edit']['permission']);
        self::assertSame('hrd.trip.approve', $module['routes']['HRD-BusinessTrip-Bulk-Approval']['permission']);
        self::assertContains('hrd.trip.comment', $module['permissions']);
        self::assertSame('hrd.trip.expense.manage', $module['routes']['HRD-BusinessTrip-Default-Expense-Toggle']['permission']);
    }

    public function testTripManagementSchemaAndSeedAreVersionedAndIdempotent(): void
    {
        $migration = (string) file_get_contents(dirname(__DIR__, 4) . '/db/migrations/20260915010000_hr_business_trip_settlement_management.php');

        self::assertStringContainsString('hr_business_trip_expense_defaults', $migration);
        self::assertStringContainsString('hr_business_trip_comments', $migration);
        self::assertStringContainsString('hr_business_trip_change_history', $migration);
        self::assertStringContainsString('uq_hr_trip_expense_default_seed', $migration);
        self::assertStringContainsString("'initial-' . \$code", $migration);
        self::assertStringContainsString("'transport', 'Transport'", $migration);
        self::assertStringContainsString("'daily_allowance', 'Daily allowance'", $migration);
        self::assertStringContainsString("'laundry', 'Laundry'", $migration);
    }

    public function testTripViewsUseFullWidthTablesAndCorrectedInputNames(): void
    {
        $root = dirname(__DIR__, 4) . '/views/Pages/HRD/BusinessTrip/';
        $index = (string) file_get_contents($root . 'Index.blade.php');
        $management = (string) file_get_contents($root . 'Verification.blade.php');

        self::assertStringContainsString('class="table table-hover table-sm mb-0 w-100"', $index);
        self::assertStringContainsString('name="transport_sea"', $index);
        self::assertStringNotContainsString('name="transport_set"', $index);
        self::assertStringContainsString('id="businessTripManagementTable"', $management);
        self::assertStringContainsString('id="defaultExpensesTable"', $management);
        self::assertStringContainsString('toggle-system-default', $management);
        self::assertStringContainsString('HRD-BusinessTrip-Default-Expense-Toggle', $management);
        self::assertStringNotContainsString('data.set(\'Status\', Status)', $management);
    }

    public function testSeededTripTariffsCannotBeEditedOrArchivedByService(): void
    {
        $service = (string) file_get_contents(dirname(__DIR__, 4) . '/app/HRD/Modules/BusinessTrip/Services/BusinessTripService.php');

        self::assertStringContainsString('!empty($existing->seed_key)', $service);
        self::assertStringContainsString('!empty($default->seed_key)', $service);
        self::assertStringContainsString('function setSystemDefaultExpenseActive', $service);
        self::assertStringContainsString("'hr.business_trip.expense_default.activated'", $service);
        self::assertStringContainsString("'hr.business_trip.expense_default.deactivated'", $service);
    }
}
