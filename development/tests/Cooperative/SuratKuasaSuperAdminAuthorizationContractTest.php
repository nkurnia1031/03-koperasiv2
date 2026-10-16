<?php

declare(strict_types=1);

namespace Tests\Cooperative;

use PHPUnit\Framework\TestCase;

final class SuratKuasaSuperAdminAuthorizationContractTest extends TestCase
{
    public function testAuthenticatedZeroIdSuperAdminCanReachTheCentralPermissionEvaluator(): void
    {
        $source = file_get_contents(dirname(__DIR__, 3) . '/app/SuratKuasaOnlineController.php');
        self::assertIsString($source);
        self::assertStringContainsString('SessionAdmin::hasAccountId($admin)', $source);
        self::assertStringContainsString('->allows($actorId, $permission)', $source);
        self::assertStringNotContainsString('$actorId > 0 && (new AccessPermissionGate', $source);
    }

    public function testCampaignAuditActorValidationAcceptsZeroAndMemberIdentityStillRequiresPositiveId(): void
    {
        $source = file_get_contents(dirname(__DIR__, 3) . '/app/Cooperative/SuratKuasa/SuratKuasaService.php');
        self::assertIsString($source);
        self::assertStringContainsString('private function assertAdminAuditActor(int $actorId)', $source);
        self::assertStringContainsString('if ($actorId < 0)', $source);
        self::assertStringContainsString('private function assertMemberId(int $memberId)', $source);
        self::assertStringContainsString('if ($memberId <= 0)', $source);
    }
}
