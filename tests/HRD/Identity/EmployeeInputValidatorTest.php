<?php

declare(strict_types=1);

namespace Tests\HRD\Identity;

use app\HRD\Contracts\HrValidationException;
use app\HRD\Modules\Identity\Services\EmployeeInputValidator;
use app\HRD\Modules\Identity\Services\LoginTargetResolver;
use PHPUnit\Framework\TestCase;

final class EmployeeInputValidatorTest extends TestCase
{
    public function testValidNewEmployeeIsNormalized(): void
    {
        $result = (new EmployeeInputValidator())->newAccount([
            'name' => '  Demo Karyawan ', 'worker_number' => ' K-001 ', 'email' => 'DEMO@EXAMPLE.COM',
            'password' => 'rahasia123', 'password_confirmation' => 'rahasia123',
            'employee_number' => ' EMP-001 ', 'employment_status' => 'active', 'join_date' => '2026-08-08',
        ]);

        self::assertSame('Demo Karyawan', $result['name']);
        self::assertSame('demo@example.com', $result['email']);
        self::assertSame('EMP-001', $result['employee_number']);
    }

    public function testInvalidEmployeeReturnsErrorsPerField(): void
    {
        try {
            (new EmployeeInputValidator())->newAccount([
                'email' => 'bukan-email', 'password' => 'pendek', 'password_confirmation' => 'beda',
                'employment_status' => 'unknown', 'join_date' => '',
            ]);
            self::fail('Validasi seharusnya gagal.');
        } catch (HrValidationException $exception) {
            self::assertArrayHasKey('name', $exception->errors());
            self::assertArrayHasKey('email', $exception->errors());
            self::assertArrayHasKey('employee_number', $exception->errors());
            self::assertArrayHasKey('password_confirmation', $exception->errors());
        }
    }

    public function testLoginTargetSeparatesEmployeeFromCooperativeUser(): void
    {
        $resolver = new LoginTargetResolver();
        self::assertSame('HRD-Dashboard', $resolver->forLevel('Karyawan'));
        self::assertSame('Beranda', $resolver->forLevel('Anggota'));
        self::assertSame('Beranda', $resolver->forLevel('Admin'));
    }
}
