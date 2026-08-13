<?php

declare(strict_types=1);

namespace app\Access;

use Throwable;

final class AccessAuditLogger
{
    public function __construct(private readonly object $connection)
    {
    }

    public function record(
        int $actorId,
        string $workspace,
        string $action,
        string $targetType,
        string|int|null $targetId,
        ?array $before,
        ?array $after,
        ?string $correlationId = null
    ): void {
        $this->connection->insert('access_audit_logs', [
            'actor_id' => $actorId,
            'workspace' => $workspace,
            'action' => $action,
            'target_type' => $targetType,
            'target_id' => $targetId === null ? null : (string) $targetId,
            'before_payload' => $this->redact($before),
            'after_payload' => $this->redact($after),
            'ip_address' => $_SERVER['REMOTE_ADDR'] ?? null,
            'user_agent' => isset($_SERVER['HTTP_USER_AGENT'])
                ? substr((string) $_SERVER['HTTP_USER_AGENT'], 0, 255)
                : null,
            'correlation_id' => $correlationId,
            'created_at' => date('Y-m-d H:i:s'),
        ]);
    }

    /** @return string|null */
    private function redact(?array $payload): ?string
    {
        if ($payload === null) {
            return null;
        }

        $sensitive = [
            'password', 'password_confirmation', 'password_hash', 'token', 'secret',
            'otp', 'csrf', 'authorization', 'cookie',
        ];
        $sanitized = $this->sanitize($payload, $sensitive);

        return json_encode($sanitized, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: null;
    }

    /** @return array<string, mixed> */
    private function sanitize(array $payload, array $sensitive): array
    {
        $result = [];
        foreach ($payload as $key => $value) {
            $normalizedKey = strtolower((string) $key);
            if (in_array($normalizedKey, $sensitive, true)) {
                $result[$key] = '[REDACTED]';
                continue;
            }
            $result[$key] = is_array($value) ? $this->sanitize($value, $sensitive) : $value;
        }

        return $result;
    }
}
