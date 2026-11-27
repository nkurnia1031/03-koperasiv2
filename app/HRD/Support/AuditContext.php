<?php

declare(strict_types=1);

namespace app\HRD\Support;

final class AuditContext
{
    public function __construct(
        public readonly string $workspace,
        public readonly ?string $ipAddress,
        public readonly ?string $userAgent
    ) {
    }

    public static function fromServer(string $workspace): self
    {
        $remoteAddress = trim((string) ($_SERVER['REMOTE_ADDR'] ?? ''));
        $ipAddress = filter_var($remoteAddress, FILTER_VALIDATE_IP) !== false
            ? substr($remoteAddress, 0, 45)
            : null;
        $userAgent = preg_replace('/[\x00-\x1F\x7F]/', '', (string) ($_SERVER['HTTP_USER_AGENT'] ?? '')) ?? '';
        $userAgent = substr($userAgent, 0, 255);
        while ($userAgent !== '' && preg_match('//u', $userAgent) !== 1) {
            $userAgent = substr($userAgent, 0, -1);
        }

        return new self($workspace, $ipAddress, $userAgent === '' ? null : $userAgent);
    }

    /** @return array{workspace:string,ip_address:?string,user_agent:?string} */
    public function attributes(): array
    {
        return [
            'workspace' => $this->workspace,
            'ip_address' => $this->ipAddress,
            'user_agent' => $this->userAgent,
        ];
    }
}
