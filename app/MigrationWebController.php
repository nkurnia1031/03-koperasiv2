<?php

declare(strict_types=1);

namespace app;

use app\HRD\Support\CsrfGuard;
use app\HRD\Support\SessionAdmin;
use app\DB;
use Throwable;

final class MigrationWebController
{
    public function Index(mixed $request = null, mixed $session = null, mixed $blade = null): string
    {
        if ($blade === null) {
            throw new \RuntimeException('Renderer migration tidak tersedia.');
        }

        $runner = new MigrationWebRunner(__DIR__ . DIRECTORY_SEPARATOR . '..');
        $status = ['enabled' => $runner->isEnabled(), 'pending_count' => 0, 'migrations' => []];
        $error = null;
        if ($runner->isEnabled()) {
            try {
                $status = $runner->status();
            } catch (Throwable $exception) {
                error_log('[MigrationWeb] status: ' . $exception::class . ': ' . $exception->getMessage());
                $error = 'Status migration belum dapat dibaca. Periksa koneksi database dan konfigurasi deployment.';
            }
        }

        return $this->render($blade, $status, null, $error);
    }

    public function Run(mixed $request = null, mixed $session = null, mixed $blade = null): string
    {
        if ($blade === null) {
            throw new \RuntimeException('Renderer migration tidak tersedia.');
        }

        $input = is_object($request) ? get_object_vars($request) : (is_array($request) ? $request : []);
        $csrf = new CsrfGuard('_migration_web_csrf');
        $runner = new MigrationWebRunner(__DIR__ . DIRECTORY_SEPARATOR . '..');
        $result = null;
        $error = null;

        try {
            $csrf->assertValid(is_string($input['_migration_csrf'] ?? null) ? $input['_migration_csrf'] : null);
            $runner->assertSecret((string) ($input['migration_secret'] ?? ''));
            $result = $runner->migrate((string) $input['migration_secret']);
        } catch (Throwable $exception) {
            error_log('[MigrationWeb] run: ' . $exception::class . ': ' . $exception->getMessage());
            $error = $exception instanceof \app\HRD\Contracts\HrCsrfException
                ? 'Token keamanan tidak valid. Muat ulang halaman lalu coba lagi.'
                : 'Migration belum dijalankan. Periksa secret, koneksi database, dan status server.';
        }

        $status = ['enabled' => $runner->isEnabled(), 'pending_count' => 0, 'migrations' => []];
        try {
            if ($runner->isEnabled()) $status = $runner->status();
        } catch (Throwable $exception) {
            error_log('[MigrationWeb] post-status: ' . $exception::class . ': ' . $exception->getMessage());
        }

        return $this->render($blade, $status, $result, $error);
    }

    public function Debug(mixed $request = null, mixed $session = null, mixed $blade = null): string
    {
        if ($blade === null) {
            throw new \RuntimeException('Renderer diagnosis tidak tersedia.');
        }

        $input = is_object($request) ? get_object_vars($request) : (is_array($request) ? $request : []);
        $runner = new MigrationWebRunner(__DIR__ . DIRECTORY_SEPARATOR . '..');
        $error = null;
        $snapshot = [];

        try {
            (new CsrfGuard('_migration_web_csrf'))->assertValid(is_string($input['_migration_csrf'] ?? null) ? $input['_migration_csrf'] : null);
            $runner->assertSecret((string) ($input['migration_secret'] ?? ''));
            $snapshot = $this->sessionSnapshot();
        } catch (Throwable $exception) {
            error_log('[MigrationWeb] debug: ' . $exception::class . ': ' . $exception->getMessage());
            $error = $exception instanceof \app\HRD\Contracts\HrCsrfException
                ? 'Token keamanan tidak valid. Muat ulang halaman lalu coba lagi.'
                : 'Diagnosis tidak dapat dibuka. Periksa migration secret.';
        }

        return $blade->run('Pages.Migration.Debug', [
            'data' => ['judul' => 'Diagnosis Session', 'icon' => 'fa fa-stethoscope', 'link' => 'Migration-Web', 'induk' => 'Migration'],
            'snapshot' => $snapshot,
            'error' => $error,
            'Session' => $_SESSION,
            'Request' => null,
        ]);
    }

    /** @param array<string, mixed> $status */
    private function render(mixed $blade, array $status, ?array $result, ?string $error): string
    {
        return $blade->run('Pages.Migration.Web', [
            'data' => [
                'judul' => 'Migration Deployment',
                'icon' => 'fa fa-database',
                'link' => 'Migration-Web',
                'induk' => 'Migration',
            ],
            'status' => $status,
            'result' => $result,
            'error' => $error,
            'migrationCsrf' => (new CsrfGuard('_migration_web_csrf'))->token(),
            'Session' => $_SESSION,
            'Request' => null,
        ]);
    }

    /** @return array<string, mixed> */
    private function sessionSnapshot(): array
    {
        $admin = $_SESSION['admin'] ?? null;
        $normalized = SessionAdmin::fromSession($_SESSION);
        $snapshot = [
            'session_status' => session_status() === PHP_SESSION_ACTIVE ? 'active' : 'inactive',
            'session_name' => session_name(),
            'session_id_hash' => session_id() !== '' ? hash('sha256', session_id()) : null,
            'session_cookie_present' => isset($_COOKIE[session_name()]),
            'session_keys' => array_keys($_SESSION),
            'admin_type' => get_debug_type($admin),
            'admin_fields' => is_object($admin) ? array_keys(get_object_vars($admin)) : (is_array($admin) ? array_keys($admin) : []),
            'admin_id_present' => SessionAdmin::hasAccountId($normalized),
            'admin_id' => $normalized !== null ? (int) ($normalized->idAnggota ?? 0) : null,
            'admin_level' => $normalized !== null ? (string) ($normalized->level ?? '') : null,
            'workspace' => $_SESSION['workspace'] ?? null,
            'host' => (string) ($_SERVER['HTTP_HOST'] ?? ''),
            'request_uri' => (string) ($_SERVER['REQUEST_URI'] ?? ''),
            'referer_host' => parse_url((string) ($_SERVER['HTTP_REFERER'] ?? ''), PHP_URL_HOST) ?: null,
            'authorization_header_present' => isset($_SERVER['HTTP_AUTHORIZATION']),
        ];

        if (SessionAdmin::hasAccountId($normalized)) {
            try {
                $connection = DB::con();
                $snapshot['hrd_roles'] = array_map(
                    static fn (object $row): string => (string) $row->code,
                    $connection->run('SELECT DISTINCT r.code FROM hr_account_roles ar JOIN hr_roles r ON r.id = ar.role_id WHERE ar.idAnggota = ? AND ar.effective_from <= CURRENT_DATE() AND (ar.effective_until IS NULL OR ar.effective_until >= CURRENT_DATE()) ORDER BY r.code', (int) $normalized->idAnggota)
                );
                $snapshot['hrd_permissions'] = array_map(
                    static fn (object $row): string => (string) $row->code,
                    $connection->run('SELECT DISTINCT p.code FROM hr_account_roles ar JOIN hr_roles r ON r.id = ar.role_id JOIN hr_role_permissions rp ON rp.role_id = r.id JOIN hr_permissions p ON p.id = rp.permission_id WHERE ar.idAnggota = ? AND ar.effective_from <= CURRENT_DATE() AND (ar.effective_until IS NULL OR ar.effective_until >= CURRENT_DATE()) ORDER BY p.code', (int) $normalized->idAnggota)
                );
            } catch (Throwable $exception) {
                error_log('[MigrationWeb] debug-db: ' . $exception::class . ': ' . $exception->getMessage());
                $snapshot['hrd_roles'] = ['DB_CHECK_FAILED'];
                $snapshot['hrd_permissions'] = ['DB_CHECK_FAILED'];
            }
        } else {
            $snapshot['hrd_roles'] = [];
            $snapshot['hrd_permissions'] = [];
        }

        return $snapshot;
    }
}
