<?php

declare(strict_types=1);

namespace app\Access;

use app\HRD\Contracts\HrAuthorizationException;
use app\HRD\Support\SessionAdmin;
use Throwable;

/** Local-only account switching for testing cooperative member journeys. */
final class CooperativeMemberImpersonationService
{
    private const MEMBER_ROLE = 'cooperative_member';

    public function __construct(private readonly object $connection)
    {
    }

    public static function enabledForCurrentRequest(): bool
    {
        $environment = $_ENV['ENV'] ?? getenv('ENV') ?: '';

        return self::isLocalDevelopment(
            (string) $environment,
            (string) ($_SERVER['REMOTE_ADDR'] ?? ''),
            (string) ($_SERVER['HTTP_HOST'] ?? '')
        );
    }

    /** @param array<string, mixed> $session */
    public static function canStartForSession(array $session, object $connection): bool
    {
        if (!self::enabledForCurrentRequest()
            || !empty($session['cooperative_impersonation'])
            || !empty($session['hrd_impersonation'])) {
            return false;
        }

        $actor = SessionAdmin::fromSession($session);
        if ($actor === null || !SessionAdmin::hasAccountId($actor)) {
            return false;
        }

        try {
            return (new AccessPermissionGate($connection))->allows(
                (int) $actor->idAnggota,
                'coop.member.impersonate'
            );
        } catch (\Throwable) {
            return false;
        }
    }

    public static function isLocalDevelopment(string $environment, string $remoteAddress, string $host): bool
    {
        if (!in_array(strtolower(trim($environment)), ['dev', 'development'], true)) {
            return false;
        }

        $packedAddress = @inet_pton(trim($remoteAddress));
        if ($packedAddress === false) {
            return false;
        }

        $isLoopback = strlen($packedAddress) === 4
            ? ord($packedAddress[0]) === 127
            : $packedAddress === inet_pton('::1');
        if (!$isLoopback) {
            return false;
        }

        $normalizedHost = parse_url('http://' . trim($host), PHP_URL_HOST);
        if (!is_string($normalizedHost) || $normalizedHost === '') {
            return false;
        }
        $normalizedHost = strtolower(trim($normalizedHost, '[]'));

        return in_array($normalizedHost, ['localhost', '127.0.0.1', '::1'], true)
            || str_ends_with($normalizedHost, '.localhost')
            || str_ends_with($normalizedHost, '.test');
    }

    /**
     * @param array<string, mixed> $session
     * @return array{admin:object,workspace:string,cooperative_impersonation:array<string,mixed>}
     */
    public function begin(
        int $memberId,
        array $session,
        string $environment,
        string $remoteAddress,
        string $host
    ): array {
        if (!self::isLocalDevelopment($environment, $remoteAddress, $host)) {
            throw new HrAuthorizationException('Login-as anggota hanya tersedia pada development lokal.');
        }

        $actor = SessionAdmin::fromSession($session);
        if ($actor === null || !SessionAdmin::hasAccountId($actor)) {
            throw new HrAuthorizationException('Sesi Admin tidak ditemukan.');
        }
        if (!empty($session['cooperative_impersonation']) || !empty($session['hrd_impersonation'])) {
            throw new HrAuthorizationException('Sesi uji coba lain masih aktif. Kembali ke akun asal terlebih dahulu.');
        }

        if ($memberId <= 0 || (int) $actor->idAnggota === $memberId) {
            throw new HrAuthorizationException('Pilih akun anggota yang valid untuk uji coba.');
        }

        $member = $this->findEligibleMember($memberId);
        $permissionGate = new AccessPermissionGate($this->connection);
        if ($member === null
            || $permissionGate->isSuperAdmin($memberId)
            || !$this->hasOnlyMemberRole($memberId)) {
            throw new HrAuthorizationException('Login-as hanya tersedia untuk akun anggota aktif dan terverifikasi.');
        }

        $memberAdmin = (object) [
            'idAnggota' => (int) $member->idAnggota,
            'level' => 'Anggota',
            'nama' => (string) $member->nama,
            'email' => (string) ($member->email ?? ''),
            'nomorPekerja' => (string) ($member->nomorPekerja ?? ''),
            'noAnggota' => (string) $member->noAnggota,
        ];

        $startedAt = date('Y-m-d H:i:s');
        $correlationId = bin2hex(random_bytes(16));
        (new AccessAuditLogger($this->connection))->record(
            (int) $actor->idAnggota,
            'cooperative',
            'member.login_as.started',
            'cooperative_member',
            $memberId,
            ['workspace' => $session['workspace'] ?? null],
            ['member_id' => $memberId, 'started_at' => $startedAt],
            $correlationId
        );

        return [
            'admin' => $memberAdmin,
            'workspace' => 'cooperative',
            'cooperative_impersonation' => [
                'admin' => $session['admin'],
                'workspace_present' => array_key_exists('workspace', $session),
                'workspace' => $session['workspace'] ?? null,
                'member' => [
                    'idAnggota' => (int) $member->idAnggota,
                    'nama' => (string) $member->nama,
                    'noAnggota' => (string) $member->noAnggota,
                ],
                'started_at' => $startedAt,
                'correlation_id' => $correlationId,
            ],
        ];
    }

    /**
     * @param array<string, mixed> $session
     * @return array{admin:object,workspace_present:bool,workspace:mixed}
     */
    public function end(array $session, string $environment, string $remoteAddress, string $host): array
    {
        if (!self::isLocalDevelopment($environment, $remoteAddress, $host)) {
            throw new HrAuthorizationException('Pemulihan sesi login-as anggota hanya tersedia pada development lokal.');
        }

        $context = $session['cooperative_impersonation'] ?? null;
        $current = SessionAdmin::fromSession($session);
        $original = is_array($context) ? SessionAdmin::fromSession(['admin' => ($context['admin'] ?? null)]) : null;
        $member = is_array($context) && is_array($context['member'] ?? null) ? $context['member'] : null;

        if ($current === null
            || $original === null
            || $member === null
            || !SessionAdmin::hasAccountId($current)
            || !SessionAdmin::hasAccountId($original)
            || (int) ($member['idAnggota'] ?? 0) !== (int) $current->idAnggota) {
            throw new HrAuthorizationException('Sesi login-as anggota tidak ditemukan atau tidak cocok.');
        }

        try {
            (new AccessAuditLogger($this->connection))->record(
                (int) $original->idAnggota,
                'cooperative',
                'member.login_as.ended',
                'cooperative_member',
                (int) $current->idAnggota,
                ['member_id' => (int) $current->idAnggota, 'started_at' => $context['started_at'] ?? null],
                ['restored_admin_id' => (int) $original->idAnggota, 'ended_at' => date('Y-m-d H:i:s')],
                is_string($context['correlation_id'] ?? null) ? $context['correlation_id'] : null
            );
        } catch (Throwable $exception) {
            error_log('[Cooperative Login-as] audit pemulihan gagal: ' . $exception->getMessage());
        }

        return [
            'admin' => $context['admin'],
            'workspace_present' => (bool) ($context['workspace_present'] ?? false),
            'workspace' => $context['workspace'] ?? null,
        ];
    }

    private function findEligibleMember(int $memberId): ?object
    {
        $rows = $this->connection->run(
            "SELECT a.idAnggota, a.noAnggota, a.nama, a.email, a.nomorPekerja
             FROM anggota a
             WHERE a.idAnggota = ?
               AND COALESCE(TRIM(a.noAnggota), '') <> ''
               AND LOWER(TRIM(COALESCE(a.level, ''))) = 'anggota'
               AND LOWER(TRIM(COALESCE(a.status, ''))) = 'aktif'
               AND LOWER(TRIM(COALESCE(a.login_status, ''))) = 'active'
               AND EXISTS (SELECT 1 FROM verifikasi v WHERE v.idAnggota = a.idAnggota)
             LIMIT 1",
            $memberId
        );

        return is_array($rows) && isset($rows[0]) && is_object($rows[0]) ? $rows[0] : null;
    }

    private function hasOnlyMemberRole(int $memberId): bool
    {
        $rows = $this->connection->run(
            "SELECT DISTINCT r.code
             FROM hr_account_roles ar
             JOIN hr_roles r ON r.id = ar.role_id
             WHERE ar.idAnggota = ?
               AND r.workspace IN ('cooperative', 'hrd', 'global')
               AND r.is_active = 1
               AND (r.deleted_at IS NULL OR r.deleted_at = '0000-00-00 00:00:00')
               AND ar.effective_from <= CURRENT_DATE()
               AND (ar.effective_until IS NULL OR ar.effective_until >= CURRENT_DATE())",
            $memberId
        );

        $roles = array_values(array_unique(array_map(
            static fn ($row): string => (string) ($row->code ?? ''),
            is_array($rows) ? $rows : []
        )));

        return $roles === [self::MEMBER_ROLE];
    }
}
