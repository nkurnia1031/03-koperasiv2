<?php

declare(strict_types=1);

namespace Tests\HRD\BusinessTrip;

use app\HRD\Kernel\ModuleRegistry;
use PHPUnit\Framework\TestCase;

final class BusinessTripContractTest extends TestCase
{
    public function testBusinessTripManifestPublishesEssAndSettlementRoutes(): void
    {
        $modules = (new ModuleRegistry())->all();
        $module = current(array_filter($modules, static fn(array $item): bool => $item['name'] === 'business-trip'));
        self::assertIsArray($module);
        self::assertSame('html', $module['routes']['HRD-BusinessTrip']['response']);
        self::assertSame(['POST'], $module['routes']['HRD-BusinessTrip-Settlement']['methods']);
        self::assertSame(['POST'], $module['routes']['HRD-BusinessTrip-ClaimCosts']['methods']);
        self::assertSame('hrd.trip.self', $module['navigation'][0]['permission']);
        self::assertSame('hrd.trip.verify', $module['routes']['HRD-BusinessTrip-Verification-PrintSettlement']['permission']);
        self::assertSame('hrd.trip.verify', $module['routes']['HRD-BusinessTrip-Verification-PrintSppd']['permission']);
        self::assertSame('html', $module['routes']['HRD-BusinessTrip-Reimbursements']['response']);
        self::assertSame('hrd.trip.reimbursement.view', $module['routes']['HRD-BusinessTrip-Reimbursements']['permission']);
        self::assertSame(['GET'], $module['routes']['HRD-BusinessTrip-Reimbursements-Api']['methods']);
        self::assertSame(['POST'], $module['routes']['HRD-BusinessTrip-Reimbursement-Pay']['methods']);
        self::assertSame('hrd.trip.reimbursement.pay', $module['routes']['HRD-BusinessTrip-Reimbursement-Pay']['permission']);
        self::assertSame('file', $module['routes']['HRD-BusinessTrip-Reimbursement-Proof']['response']);
        self::assertSame('hrd.trip.reimbursement.view', $module['routes']['HRD-BusinessTrip-Reimbursement-Proof']['permission']);
    }
}
