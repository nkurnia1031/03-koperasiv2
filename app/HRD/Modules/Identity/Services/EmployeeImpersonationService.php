<?php

declare(strict_types=1);

namespace app\HRD\Modules\Identity\Services;

use app\HRD\Contracts\HrAuthorizationException;
use app\HRD\Contracts\HrValidationException;
use app\HRD\Modules\Identity\Repositories\IdentityRepository;

/**
 * Membuat konteks login-as sementara untuk demo HRD tanpa mengubah password,
 * OTP, JWT, role, atau data akun karyawan.
 */
final class EmployeeImpersonationService
{
    private const PROTECTED_LEVELS = [
        'admin', 'ketua', 'wakil ketua', 'sekretaris', 'bendahara i',
        'bendahara ii', 'pengawas', 'manajemen', 'management',
    ];

    public function __construct(private readonly IdentityRepository $identities)
    {
    }

    /** @return array{admin:object, workspace:string, hrd_impersonation:array<string,mixed>} */
    public function begin(int $employeeId, object $actor, string $environment = ''): array
    {
        $this->assertDemoEnabled($environment);
        if (strcasecmp(trim((string) ($actor->level ?? '')), 'Admin') !== 0) {
            throw new HrAuthorizationException('Login sebagai karyawan hanya tersedia untuk Admin.');
        }

        $employee = $this->identities->findEmployeeById($employeeId);
        if (!$employee) {
            throw new HrValidationException('Karyawan tidak ditemukan.');
        }
        if (strcasecmp((string) ($employee->employment_status ?? ''), 'active') !== 0) {
            throw new HrValidationException('Hanya karyawan berstatus aktif yang dapat digunakan untuk uji coba login.');
        }

        $targetLevel = strtolower(trim((string) ($employee->level ?? '')));
        if (in_array($targetLevel, self::PROTECTED_LEVELS, true)) {
            throw new HrAuthorizationException('Akun dengan hak pengurus tidak dapat digunakan sebagai akun uji coba karyawan.');
        }

        return [
            'admin' => (object) [
                'idAnggota' => (int) $employee->idAnggota,
                'level' => 'Karyawan',
                'nama' => (string) $employee->nama,
                'nomorPekerja' => (string) ($employee->nomorPekerja ?? ''),
                'email' => (string) ($employee->email ?? ''),
            ],
            'workspace' => 'hrd',
            'hrd_impersonation' => [
                'admin' => [
                    'idAnggota' => (int) ($actor->idAnggota ?? 0),
                    'level' => (string) ($actor->level ?? 'Admin'),
                    'nama' => (string) ($actor->nama ?? 'Admin'),
                ],
                'employee_id' => $employeeId,
                'started_at' => date('Y-m-d H:i:s'),
            ],
        ];
    }

    /** @return array{admin:object, workspace:string} */
    public function end(array $session): array
    {
        $context = $session['hrd_impersonation'] ?? null;
        $original = is_array($context) ? ($context['admin'] ?? null) : null;
        if (is_array($original)) {
            $original = (object) $original;
        }
        if (!is_object($original) || !property_exists($original, 'idAnggota')) {
            throw new HrValidationException('Sesi login-as tidak ditemukan atau sudah berakhir.');
        }

        return ['admin' => $original, 'workspace' => 'hrd'];
    }

    private function assertDemoEnabled(string $environment): void
    {
        $configured = $_ENV['HRD_IMPERSONATION_ENABLED'] ?? getenv('HRD_IMPERSONATION_ENABLED');
        if ($configured !== false && $configured !== null && $configured !== '') {
            if (filter_var($configured, FILTER_VALIDATE_BOOLEAN)) {
                return;
            }
            throw new HrAuthorizationException('Fitur login-as karyawan sedang dinonaktifkan.');
        }

        if (strtolower(trim($environment)) !== 'development') {
            throw new HrAuthorizationException('Login-as hanya aktif pada mode development atau setelah diaktifkan secara eksplisit.');
        }
    }
}
