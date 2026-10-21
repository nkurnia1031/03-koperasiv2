<?php

declare(strict_types=1);

namespace Tests\Cooperative\Feedback;

use app\Cooperative\Feedback\SuggestionFieldPolicy;
use app\HRD\Contracts\PermissionGate;
use PHPUnit\Framework\TestCase;

final class SuggestionFieldPolicyTest extends TestCase
{
    public function testMemberCannotWriteSuggestionResponseFields(): void
    {
        $input = [
            'saran' => 'Mohon perbaikan layanan',
            'idPengurus' => 17,
            'ttdPengurus' => 'signature',
            'tanggapan' => 'Disetujui',
        ];

        $result = SuggestionFieldPolicy::withoutUnauthorizedResponseFields(
            new SuggestionFieldPermissionGate(false),
            42,
            $input
        );

        self::assertSame(['saran' => 'Mohon perbaikan layanan'], $result);
    }

    public function testGrantedResponderCanWriteSuggestionResponseFields(): void
    {
        $input = ['idPengurus' => 17, 'ttdPengurus' => 'signature', 'tanggapan' => 'Disetujui'];

        self::assertSame(
            $input,
            SuggestionFieldPolicy::withoutUnauthorizedResponseFields(
                new SuggestionFieldPermissionGate(true),
                42,
                $input
            )
        );
    }

    public function testMissingActorFailsClosedForSuggestionResponseFields(): void
    {
        $input = ['idPengurus' => 17, 'tanggapan' => 'Disetujui'];

        self::assertSame([], SuggestionFieldPolicy::withoutUnauthorizedResponseFields(
            new SuggestionFieldPermissionGate(true),
            null,
            $input
        ));
    }

    public function testMemberCanModifyOnlyTheirOwnSuggestionWithoutResponderGrant(): void
    {
        $gate = new SuggestionFieldPermissionGate(false);

        self::assertTrue(SuggestionFieldPolicy::canModifySuggestion($gate, 42, 42));
        self::assertFalse(SuggestionFieldPolicy::canModifySuggestion($gate, 42, 84));
        self::assertFalse(SuggestionFieldPolicy::canModifySuggestion($gate, null, 42));
    }

    public function testGrantedResponderCanModifyAnotherMembersSuggestion(): void
    {
        self::assertTrue(SuggestionFieldPolicy::canModifySuggestion(
            new SuggestionFieldPermissionGate(true),
            17,
            42
        ));
    }
}

final class SuggestionFieldPermissionGate implements PermissionGate
{
    public function __construct(private readonly bool $allowed)
    {
    }

    public function allows(int $actorId, string $permission): bool
    {
        if ($permission !== 'coop.feedback.respond') {
            throw new \LogicException('Unexpected permission: ' . $permission);
        }

        return $this->allowed;
    }

    public function assertAllowed(int $actorId, string $permission): void
    {
    }
}
