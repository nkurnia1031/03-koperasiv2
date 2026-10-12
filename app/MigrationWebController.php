<?php

declare(strict_types=1);

namespace app;

use app\HRD\Support\CsrfGuard;
use app\HRD\Support\SessionAdmin;
use app\DB;
use app\Access\SuperAdminResolver;
use app\Access\SuperAdminWhitelistException;
use app\Access\SuperAdminWhitelistService;
use Throwable;

final class MigrationWebController
{
    public function Index(mixed $request = null, mixed $session = null, mixed $blade = null): string
    {
        if ($blade === null) {
            throw new \RuntimeException('Renderer migration tidak tersedia.');
        }

        $method = strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'));
        if (!in_array($method, ['GET', 'POST'], true)) {
            http_response_code(405);
            return 'Method request tidak diizinkan.';
        }
        if ($method === 'POST') {
            return $this->mutateWhitelist($request, $blade);
        }

        try {
            $this->requireMigrationAccess();
        } catch (Throwable) {
            return $this->deniedPage();
        }

        $runner = $this->runner();
        $status = $this->safeStatus($runner);

        return $this->render($blade, $status, null, null, $this->safeWhitelist(), MigrationWebSalaryProposalImport::status());
    }

    public function Run(mixed $request = null, mixed $session = null, mixed $blade = null): string
    {
        return $this->mutate($request, $blade, 'migrate', function (MigrationWebRunner $runner, string $secret): array {
            $this->assertProposalWorkbookStagedWhenPending($runner);
            return $runner->migrate($secret, $this->actorId());
        });
    }

    public function PreviewSalaryProposal(mixed $request = null, mixed $session = null, mixed $blade = null): string
    {
        if ($blade === null) {
            throw new \RuntimeException('Renderer migration tidak tersedia.');
        }
        try {
            $this->requireMigrationAccess();
        } catch (Throwable) {
            return $this->deniedPage();
        }
        if (strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'POST')) !== 'POST') {
            http_response_code(405);
            return 'Method request tidak diizinkan.';
        }

        $input = $this->input($request);
        $runner = $this->runner();
        $result = null;
        $error = null;
        try {
            (new CsrfGuard('_migration_web_csrf'))->assertValid($this->stringInput($input, '_migration_csrf'));
            $runner->assertSecret((string) ($input['migration_secret'] ?? ''));
            $this->assertProposalMigrationPending($runner);
            $result = MigrationWebSalaryProposalImport::previewUpload(
                is_array($_FILES['salary_proposal_workbook'] ?? null) ? $_FILES['salary_proposal_workbook'] : [],
                DB::con()
            );
            if ($result['staged'] ?? false) {
                try {
                    $this->assertProposalMigrationPending($runner);
                } catch (MigrationWebException $exception) {
                    MigrationWebSalaryProposalImport::clearStaged();
                    throw $exception;
                }
            }
            $result['action'] = 'salary_proposal_import_preview';
        } catch (Throwable $exception) {
            http_response_code($exception instanceof MigrationWebException ? $exception->httpStatus() : 422);
            error_log('[MigrationWeb] salary-proposal-preview: ' . $exception::class);
            $error = $exception instanceof MigrationWebException
                ? $exception->getMessage()
                : ($exception instanceof \app\HRD\Contracts\HrCsrfException
                    ? 'Token keamanan tidak valid. Muat ulang halaman lalu coba lagi.'
                    : ($exception instanceof \RuntimeException
                        ? $exception->getMessage()
                        : 'Workbook belum dapat divalidasi. Pastikan XLSX sesuai template dan periksa kembali data pada baris yang dilaporkan.'));
        }

        return $this->render(
            $blade,
            $this->safeStatus($runner),
            $result,
            $error,
            $this->safeWhitelist(),
            MigrationWebSalaryProposalImport::status()
        );
    }

    public function Backup(mixed $request = null, mixed $session = null, mixed $blade = null): string
    {
        return $this->mutate($request, $blade, 'backup', function (MigrationWebRunner $runner, string $secret): array {
            return $runner->createBackup($secret, $this->actorId());
        });
    }

    public function Rollback(mixed $request = null, mixed $session = null, mixed $blade = null): string
    {
        return $this->mutate($request, $blade, 'rollback', function (MigrationWebRunner $runner, string $secret) use ($request): array {
            $input = $this->input($request);
            if (($input['rollback_confirm'] ?? '') !== 'ROLLBACK BATCH') {
                throw new MigrationWebException('Ketik ROLLBACK BATCH untuk mengonfirmasi penurunan batch terakhir.', 422);
            }

            return $runner->rollbackLastBatch($secret, $this->actorId());
        });
    }

    public function Restore(mixed $request = null, mixed $session = null, mixed $blade = null): string
    {
        return $this->mutate($request, $blade, 'restore', function (MigrationWebRunner $runner, string $secret) use ($request): array {
            $input = $this->input($request);
            if (($input['restore_confirm'] ?? '') !== 'RESTORE LAST BACKUP') {
                throw new MigrationWebException('Ketik RESTORE LAST BACKUP untuk mengonfirmasi pemulihan.', 422);
            }

            return $runner->restoreLatest($secret, $this->actorId());
        });
    }

    public function Download(mixed $request = null, mixed $session = null, mixed $blade = null): string
    {
        try {
            $this->requireMigrationAccess();
        } catch (Throwable) {
            http_response_code(403);
            return 'Akses superadmin diperlukan.';
        }

        $input = $this->input($request);
        $backupId = (string) ($input['key'] ?? $input['backup_id'] ?? '');
        try {
            $path = $this->runner()->downloadBackup($backupId);
        } catch (Throwable $exception) {
            http_response_code($exception instanceof MigrationWebException ? $exception->httpStatus() : 404);
            error_log('[MigrationWeb] download: ' . $exception::class . ': ' . $exception->getMessage());
            if ($blade === null) {
                return 'Backup tidak ditemukan.';
            }

            return $this->render($blade, $this->safeStatus($this->runner()), null, 'Backup tidak ditemukan atau checksum tidak valid.');
        }
        $filename = basename($path);
        header('Content-Type: application/sql; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Content-Length: ' . (string) filesize($path));
        header('X-Content-Type-Options: nosniff');
        readfile($path);
        exit;
    }

    public function Debug(mixed $request = null, mixed $session = null, mixed $blade = null): string
    {
        if ($blade === null) {
            throw new \RuntimeException('Renderer diagnosis tidak tersedia.');
        }

        try {
            $this->requireMigrationAccess();
        } catch (Throwable) {
            return $this->deniedPage();
        }
        if (strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'POST')) !== 'POST') {
            http_response_code(405);
            return 'Method request tidak diizinkan.';
        }

        $input = $this->input($request);
        $error = null;
        $snapshot = [];
        try {
            (new CsrfGuard('_migration_web_csrf'))->assertValid($this->stringInput($input, '_migration_csrf'));
            $runner = $this->runner();
            $runner->assertSecret((string) ($input['migration_secret'] ?? ''));
            $snapshot = $this->sessionSnapshot();
        } catch (Throwable $exception) {
            http_response_code($exception instanceof MigrationWebException ? $exception->httpStatus() : 422);
            error_log('[MigrationWeb] debug: ' . $exception::class . ': ' . $exception->getMessage());
            $error = $this->friendlyError($exception, 'Diagnosis tidak dapat dibuka. Periksa migration secret.');
        }

        return $blade->run('Pages.Migration.Debug', [
            'data' => ['judul' => 'Diagnosis Session', 'icon' => 'fa fa-stethoscope', 'link' => 'Migration-Web', 'induk' => 'Migration'],
            'snapshot' => $snapshot,
            'error' => $error,
            'Session' => $_SESSION,
            'Request' => null,
        ]);
    }

    /** @param callable(MigrationWebRunner, string): array<string, mixed> $action */
    private function mutate(mixed $request, mixed $blade, string $name, callable $action): string
    {
        if ($blade === null) {
            throw new \RuntimeException('Renderer migration tidak tersedia.');
        }

        try {
            $this->requireMigrationAccess();
        } catch (Throwable) {
            return $this->deniedPage();
        }
        if (strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'POST')) !== 'POST') {
            http_response_code(405);
            return 'Method request tidak diizinkan.';
        }

        $input = $this->input($request);
        $runner = $this->runner();
        $result = null;
        $error = null;
        try {
            (new CsrfGuard('_migration_web_csrf'))->assertValid($this->stringInput($input, '_migration_csrf'));
            $secret = (string) ($input['migration_secret'] ?? '');
            $runner->assertSecret($secret);
            $result = $action($runner, $secret);
        } catch (Throwable $exception) {
            $status = $exception instanceof MigrationWebException ? $exception->httpStatus() : 500;
            http_response_code($status);
            error_log('[MigrationWeb] ' . $name . ': ' . $exception::class);
            $error = $this->friendlyError($exception, 'Permintaan belum dapat diproses. Periksa konfigurasi server.');
        }

        return $this->render($blade, $this->safeStatus($runner), $result, $error, $this->safeWhitelist());
    }

    private function mutateWhitelist(mixed $request, mixed $blade): string
    {
        try {
            $actorId = $this->requireMigrationAccess();
        } catch (Throwable) {
            return $this->deniedPage();
        }
        if (strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'POST')) !== 'POST') {
            http_response_code(405);
            return 'Method request tidak diizinkan.';
        }

        $input = $this->input($request);
        $runner = $this->runner();
        $result = null;
        $error = null;

        try {
            (new CsrfGuard('_migration_web_csrf'))->assertValid($this->stringInput($input, '_migration_csrf'));
            $runner->assertSecret((string) ($input['migration_secret'] ?? ''));

            $service = new SuperAdminWhitelistService(DB::con());
            $workerNumber = (string) ($input['whitelist_worker_number'] ?? '');
            $action = (string) ($input['whitelist_action'] ?? '');
            if ($action === 'add') {
                $service->add($workerNumber, $actorId);
                $result = [
                    'action' => 'superadmin_whitelist_added',
                    'message' => 'Nomor pekerja ' . trim($workerNumber) . ' ditambahkan ke whitelist superadmin.',
                ];
            } elseif ($action === 'revoke') {
                $service->revoke($workerNumber, $actorId);
                $result = [
                    'action' => 'superadmin_whitelist_revoked',
                    'message' => 'Akses superadmin nomor pekerja ' . trim($workerNumber) . ' dicabut.',
                ];
            } else {
                throw new SuperAdminWhitelistException('Pilih aksi whitelist yang valid.', 422);
            }
        } catch (Throwable $exception) {
            $status = match (true) {
                $exception instanceof MigrationWebException => $exception->httpStatus(),
                $exception instanceof SuperAdminWhitelistException => $exception->httpStatus(),
                $exception instanceof \app\HRD\Contracts\HrCsrfException => 419,
                default => 500,
            };
            http_response_code($status);
            error_log('[MigrationWeb] whitelist: ' . $exception::class);
            $error = $this->friendlyError($exception, 'Perubahan whitelist belum dapat diproses. Periksa konfigurasi server.');
        }

        return $this->render($blade, $this->safeStatus($runner), $result, $error, $this->safeWhitelist());
    }

    /** @param array<string, mixed> $status */
    private function render(mixed $blade, array $status, ?array $result, ?string $error, ?array $whitelist = null, ?array $importStatus = null): string
    {
        return $blade->run('Pages.Migration.Web', [
            'data' => ['judul' => 'Migration Deployment', 'icon' => 'fa fa-database', 'link' => 'Migration-Web', 'induk' => 'Migration'],
            'status' => $status,
            'result' => $result,
            'error' => $error,
            'migrationCsrf' => (new CsrfGuard('_migration_web_csrf'))->token(),
            'hrdCsrf' => (new CsrfGuard())->token(),
            'whitelist' => $whitelist ?? $this->safeWhitelist(),
            'salaryProposalImport' => $importStatus ?? MigrationWebSalaryProposalImport::status(),
            'Session' => $_SESSION,
            'Request' => null,
        ]);
    }

    /** @return array<string, mixed> */
    private function safeStatus(MigrationWebRunner $runner): array
    {
        try {
            return $runner->status();
        } catch (Throwable $exception) {
            error_log('[MigrationWeb] status: ' . $exception::class . ': ' . $exception->getMessage());

            return [
                'enabled' => $runner->isEnabled(),
                'pending_count' => 0,
                'migrations' => [],
                'backup' => ['ready' => false, 'message' => 'Status belum dapat dibaca.'],
                'rollback_preview' => null,
                'status_error' => 'Status migration belum dapat dibaca. Periksa koneksi database dan konfigurasi server.',
            ];
        }
    }

    /** @return array<string, mixed> */
    private function safeWhitelist(): array
    {
        try {
            $connection = DB::con();
            $overview = (new SuperAdminWhitelistService($connection))->overview();
            $overview['bootstrap_available'] = (new SuperAdminResolver($connection))->hasActiveSuperAdmin() === false;

            return $overview;
        } catch (Throwable) {
            return [
                'ready' => false,
                'entries' => [],
                'active_entries' => [],
                'effective_active_count' => 0,
                'bootstrap_available' => false,
            ];
        }
    }

    private function requireMigrationAccess(): int
    {
        $actorId = $this->actorId();
        if ($actorId === null || !(new SuperAdminResolver(DB::con()))->canAccessMigration($actorId)) {
            throw new MigrationWebException('Akses superadmin diperlukan. Admin hanya dapat mengakses Migration Web sementara jika belum ada superadmin aktif yang terhubung ke akun aktif.', 403);
        }

        return $actorId;
    }

    private function deniedPage(): string
    {
        http_response_code(403);
        return '<!doctype html><html lang="id"><head><meta charset="utf-8">'
            . '<meta name="viewport" content="width=device-width, initial-scale=1">'
            . '<title>Akses ditolak</title></head><body>'
            . '<main style="max-width:680px;margin:64px auto;padding:24px;font-family:Arial,sans-serif">'
            . '<h1>Akses ditolak</h1><p>Migration Web hanya tersedia untuk superadmin. Admin dapat mengakses sementara jika belum ada superadmin aktif yang terhubung ke akun aktif.</p>'
            . '<p><a href="Beranda">Kembali</a></p></main></body></html>';
    }

    private function runner(): MigrationWebRunner
    {
        return new MigrationWebRunner(dirname(__DIR__));
    }

    private function assertProposalWorkbookStagedWhenPending(MigrationWebRunner $runner): void
    {
        $status = $runner->status();
        foreach (($status['migrations'] ?? []) as $migration) {
            if (!is_array($migration) || (string) ($migration['migration_id'] ?? '') !== '20261010020000') {
                continue;
            }
            if (($migration['migration_status'] ?? '') === 'down' && !(MigrationWebSalaryProposalImport::status()['staged'] ?? false)) {
                throw new MigrationWebException('Pratinjau dan staging workbook usulan gaji wajib tersedia sebelum migration pending dijalankan.', 422);
            }
            return;
        }
    }

    private function assertProposalMigrationPending(MigrationWebRunner $runner): void
    {
        foreach (($runner->status()['migrations'] ?? []) as $migration) {
            if (!is_array($migration) || (string) ($migration['migration_id'] ?? '') !== '20261010020000') {
                continue;
            }
            if (($migration['migration_status'] ?? '') !== 'down') {
                throw new MigrationWebException('Migration import usulan gaji sudah dijalankan dan tidak menerima workbook baru.', 409);
            }
            return;
        }
        throw new MigrationWebException('Migration import usulan gaji belum terdaftar di antrean Migration-Web.', 409);
    }

    /** @return array<string, mixed> */
    private function input(mixed $request): array
    {
        return is_object($request) ? get_object_vars($request) : (is_array($request) ? $request : []);
    }

    /** @param array<string, mixed> $input */
    private function stringInput(array $input, string $key): ?string
    {
        return is_string($input[$key] ?? null) ? $input[$key] : null;
    }

    private function actorId(): ?int
    {
        $admin = SessionAdmin::fromSession($_SESSION);

        return $admin !== null && is_numeric($admin->idAnggota ?? null) ? (int) $admin->idAnggota : null;
    }

    private function friendlyError(Throwable $exception, string $fallback): string
    {
        if ($exception instanceof MigrationWebException) {
            return $exception->getMessage();
        }
        if ($exception instanceof SuperAdminWhitelistException) {
            return $exception->getMessage();
        }
        if ($exception instanceof \app\HRD\Contracts\HrCsrfException) {
            return 'Token keamanan tidak valid. Muat ulang halaman lalu coba lagi.';
        }

        return $fallback;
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
                $snapshot['hrd_roles'] = array_map(static fn (object $row): string => (string) $row->code, $connection->run('SELECT DISTINCT r.code FROM hr_account_roles ar JOIN hr_roles r ON r.id = ar.role_id WHERE ar.idAnggota = ? AND ar.effective_from <= CURRENT_DATE() AND (ar.effective_until IS NULL OR ar.effective_until >= CURRENT_DATE()) ORDER BY r.code', (int) $normalized->idAnggota));
                $snapshot['hrd_permissions'] = array_map(static fn (object $row): string => (string) $row->code, $connection->run('SELECT DISTINCT p.code FROM hr_account_roles ar JOIN hr_roles r ON r.id = ar.role_id JOIN hr_role_permissions rp ON rp.role_id = r.id JOIN hr_permissions p ON p.id = rp.permission_id WHERE ar.idAnggota = ? AND ar.effective_from <= CURRENT_DATE() AND (ar.effective_until IS NULL OR ar.effective_until >= CURRENT_DATE()) ORDER BY p.code', (int) $normalized->idAnggota));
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
