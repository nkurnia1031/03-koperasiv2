<?php

declare(strict_types=1);

namespace Tests\HRD\Identity;

use app\HRD\Contracts\HrAuthorizationException;
use app\HRD\Modules\Identity\Repositories\IdentityRepository;
use app\HRD\Modules\Identity\Services\EmployeeImpersonationService;
use PHPUnit\Framework\TestCase;

final class EmployeeImpersonationServiceTest extends TestCase
{
    private bool $hadFlag = false;
    private mixed $originalFlag = null;

    protected function setUp(): void
    {
        parent::setUp();
        $this->hadFlag = array_key_exists('HRD_IMPERSONATION_ENABLED', $_ENV);
        $this->originalFlag = $_ENV['HRD_IMPERSONATION_ENABLED'] ?? null;
        $_ENV['HRD_IMPERSONATION_ENABLED'] = 'true';
    }

    protected function tearDown(): void
    {
        if ($this->hadFlag) {
            $_ENV['HRD_IMPERSONATION_ENABLED'] = $this->originalFlag;
        } else {
            unset($_ENV['HRD_IMPERSONATION_ENABLED']);
        }
        parent::tearDown();
    }

    public function testBeginAndEndRestoresTheOriginalTemporaryEmployeeSession(): void
    {
        $service = new EmployeeImpersonationService(new IdentityRepository(new EmployeeConnection()));
        $context = $service->begin(12, (object) ['idAnggota' => 0, 'level' => 'Admin', 'nama' => 'Admin'], 'production');

        self::assertSame(7, $context['admin']->idAnggota);
        self::assertSame('Karyawan', $context['admin']->level);
        self::assertSame(0, $context['hrd_impersonation']['admin']['idAnggota']);

        $restored = $service->end(['hrd_impersonation' => $context['hrd_impersonation']]);
        self::assertSame(0, $restored['admin']->idAnggota);
        self::assertSame('Admin', $restored['admin']->level);
    }

    public function testCallerRoleIsNotReinterpretedInsideTheService(): void
    {
        $service = new EmployeeImpersonationService(new IdentityRepository(new EmployeeConnection()));
        $context = $service->begin(12, (object) ['idAnggota' => 4, 'level' => 'Manager', 'nama' => 'Manager'], 'development');

        self::assertSame(7, $context['admin']->idAnggota);
    }

    public function testProtectedAdminTargetCannotBeUsedForImpersonation(): void
    {
        $service = new EmployeeImpersonationService(new IdentityRepository(new EmployeeConnection('Admin')));
        $this->expectException(HrAuthorizationException::class);
        $service->begin(12, (object) ['idAnggota' => 4, 'level' => 'Manager', 'nama' => 'Manager'], 'development');
    }
}

final class EmployeeConnection
{
    public function __construct(private readonly string $employeeLevel = 'Karyawan')
    {
    }

    public function run(string $sql, mixed ...$parameters): array
    {
        return [
            (object) [
                'id' => 12,
                'idAnggota' => 7,
                'nama' => 'Demo Karyawan',
                'email' => 'demo@example.test',
                'nomorPekerja' => 'K-007',
                'level' => $this->employeeLevel,
                'employment_status' => 'active',
            ],
        ];
    }
}
