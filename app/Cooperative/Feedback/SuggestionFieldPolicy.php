<?php

declare(strict_types=1);

namespace app\Cooperative\Feedback;

use app\HRD\Contracts\PermissionGate;

final class SuggestionFieldPolicy
{
    private const RESPONSE_FIELDS = ['idPengurus', 'ttdPengurus', 'tanggapan'];

    public static function canModifySuggestion(
        PermissionGate $permissionGate,
        ?int $actorId,
        ?int $ownerId
    ): bool {
        if ($actorId === null || $actorId < 1 || $ownerId === null || $ownerId < 1) {
            return false;
        }

        return $actorId === $ownerId || $permissionGate->allows($actorId, 'coop.feedback.respond');
    }

    /** @param array<string, mixed> $input
     *  @return array<string, mixed>
     */
    public static function withoutUnauthorizedResponseFields(
        PermissionGate $permissionGate,
        ?int $actorId,
        array $input
    ): array {
        if ($actorId === null || !$permissionGate->allows($actorId, 'coop.feedback.respond')) {
            foreach (self::RESPONSE_FIELDS as $field) {
                unset($input[$field]);
            }
        }

        return $input;
    }
}
