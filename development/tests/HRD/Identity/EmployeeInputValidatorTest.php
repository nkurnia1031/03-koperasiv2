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
        self::assertArrayNotHasKey('ptkp_status', $result);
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
            self::assertArrayNotHasKey('ptkp_status', $exception->errors());
        }
    }

    public function testEditRequiresSeparateWorkerNumberFromHrisEmployeeNumber(): void
    {
        $result = (new EmployeeInputValidator())->update([
            'name' => 'Karyawan Demo', 'email' => 'demo@example.test',
            'worker_number' => 'WK-009', 'employee_number' => 'HR-009',
            'employment_status' => 'active', 'employment_type' => 'permanent', 'join_date' => '2026-01-01',
        ]);

        self::assertSame('WK-009', $result['worker_number']);
        self::assertSame('HR-009', $result['employee_number']);
    }

    public function testEditRejectsEmptyWorkerNumber(): void
    {
        $this->expectException(\app\HRD\Contracts\HrValidationException::class);
        (new EmployeeInputValidator())->update([
            'name' => 'Karyawan Demo', 'email' => 'demo@example.test',
            'worker_number' => '', 'employee_number' => 'HR-009',
            'employment_status' => 'active', 'employment_type' => 'permanent', 'join_date' => '2026-01-01',
        ]);
    }

    public function testPtkpStatusCannotBeChangedThroughIdentityForm(): void
    {
        try {
            (new EmployeeInputValidator())->update([
                'name' => 'Karyawan Demo', 'email' => 'demo@example.test',
                'worker_number' => 'WK-009', 'employee_number' => 'HR-009',
                'employment_status' => 'active', 'employment_type' => 'permanent', 'join_date' => '2026-01-01',
                'ptkp_status' => '0',
            ]);
            self::fail('Status PTKP harus diubah melalui halaman pajak yang diaudit.');
        } catch (HrValidationException $exception) {
            self::assertArrayHasKey('ptkp_status', $exception->errors());
        }
    }

    public function testExistingAccountRequiresAndPreservesTheSelectedAccountId(): void
    {
        $validator = new EmployeeInputValidator();
        $result = $validator->existingAccount([
            'idAnggota' => '111111', 'employee_number' => 'HR-111111',
            'employment_status' => 'active', 'employment_type' => 'permanent', 'join_date' => '2026-01-01',
        ]);

        self::assertSame(111111, $result['idAnggota']);

        try {
            $validator->existingAccount([
                'idAnggota' => '', 'employee_number' => 'HR-111111',
                'employment_status' => 'active', 'employment_type' => 'permanent', 'join_date' => '2026-01-01',
            ]);
            self::fail('Akun yang belum dipilih harus ditolak.');
        } catch (HrValidationException $exception) {
            self::assertArrayHasKey('idAnggota', $exception->errors());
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
