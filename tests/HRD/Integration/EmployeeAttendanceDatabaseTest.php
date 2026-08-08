<?php

declare(strict_types=1);

namespace Tests\HRD\Integration;

use app\HRD\Contracts\PermissionGate;
use app\HRD\Modules\Attendance\Repositories\AttendanceRepository;
use app\HRD\Modules\Attendance\Services\AttendanceService;
use app\HRD\Modules\Identity\Repositories\IdentityRepository;
use app\HRD\Modules\Identity\Services\EmployeeIdentityService;
use app\HRD\Modules\Identity\Services\LoginTargetResolver;
use app\HRD\Modules\Identity\Services\RbacPermissionGate;
use app\HRD\Support\TransactionManager;
use app\HRD\Support\DataUrlImageStorage;
use DateTimeImmutable;
use DateTimeZone;
use ParagonIE\EasyDB\EasyDB;
use ParagonIE\EasyDB\Factory;
use PDO;
use PHPUnit\Framework\TestCase;

final class EmployeeAttendanceDatabaseTest extends TestCase
{
    private ?EasyDB $connection = null;
    private ?int $accountId = null;
    private ?string $workerNumber = null;
    private string $imageRoot;

    protected function setUp(): void
    {
        parent::setUp();
        $this->imageRoot = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'hrd-integration-' . bin2hex(random_bytes(4));
        try {
            $this->connection = Factory::fromArray([
                'mysql:host=localhost;dbname=testing_db', 'root', '',
                [PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_OBJ],
            ]);
        } catch (\Throwable $exception) {
            self::markTestSkipped('Database testing_db tidak tersedia: ' . $exception->getMessage());
        }
    }

    protected function tearDown(): void
    {
        if ($this->connection && !$this->accountId && $this->workerNumber) {
            $rows = $this->connection->run('SELECT idAnggota FROM anggota WHERE nomorPekerja = ? LIMIT 1', $this->workerNumber);
            $this->accountId = isset($rows[0]) ? (int) $rows[0]->idAnggota : null;
        }
        if ($this->connection && $this->accountId) {
            $id = $this->accountId;
            $this->connection->run('DELETE l FROM hr_attendance_logs l JOIN hr_attendances a ON a.id = l.attendance_id JOIN hr_employees e ON e.id = a.employee_id WHERE e.idAnggota = ?', $id);
            $this->connection->run('DELETE a FROM hr_attendances a JOIN hr_employees e ON e.id = a.employee_id WHERE e.idAnggota = ?', $id);
            $employees = $this->connection->run('SELECT id FROM hr_employees WHERE idAnggota=?', $id);
            foreach ($employees as $employee) $this->connection->delete('hr_employee_assignments', ['employee_id' => (int) $employee->id]);
            $this->connection->delete('hr_account_roles', ['idAnggota' => $id]);
            $this->connection->delete('hr_employees', ['idAnggota' => $id]);
            $this->connection->delete('verifikasi', ['idAnggota' => $id]);
            $this->connection->delete('anggota', ['idAnggota' => $id]);
        }
        $this->removeDirectory($this->imageRoot);
        parent::tearDown();
    }

    public function testEmployeeCanBeCreatedAuthenticatedAndAttend(): void
    {
        $suffix = strtoupper(bin2hex(random_bytes(4)));
        $password = bin2hex(random_bytes(8));
        $input = [
            'name' => 'HRD Integration Test',
            'worker_number' => 'TEST-' . $suffix,
            'email' => strtolower($suffix) . '@example.test',
            'password' => $password,
            'password_confirmation' => $password,
            'employee_number' => 'EMP-' . $suffix,
            'employment_status' => 'active',
            'join_date' => '2026-08-08',
        ];
        $this->workerNumber = $input['worker_number'];
        $gate = new class implements PermissionGate {
            public function allows(int $actorId, string $permission): bool { return true; }
            public function assertAllowed(int $actorId, string $permission): void {}
        };
        $identity = new EmployeeIdentityService(
            $this->connection,
            new IdentityRepository($this->connection),
            new TransactionManager($this->connection),
            new RbacPermissionGate($this->connection)
        );
        $employeeId = $identity->createNonMemberAccount($input, 1);
        $account = $this->connection->run('SELECT * FROM anggota WHERE nomorPekerja = ? LIMIT 1', $input['worker_number'])[0];
        $this->accountId = (int) $account->idAnggota;

        self::assertGreaterThan(0, $employeeId);
        self::assertTrue(password_verify($password, $account->password));
        self::assertSame('Karyawan', $account->level);
        self::assertNull($account->noAnggota);
        self::assertNotEmpty($this->connection->run('SELECT * FROM verifikasi WHERE idAnggota = ?', $this->accountId));
        self::assertSame('HRD-Dashboard', (new LoginTargetResolver())->forLevel($account->level));

        $identity->updateEmployee($employeeId, array_merge($input, [
            'employment_type' => 'contract', 'phone' => '081234567890', 'national_id' => '1471000000000001',
            'npwp' => '12.345.678.9-000.000', 'emergency_name' => 'Kontak Darurat', 'emergency_phone' => '081200000000',
            'tax_status' => 'TK/0', 'bpjs_health_number' => 'BPJS-KES-1', 'bpjs_employment_number' => 'BPJS-TK-1',
            'bank_name' => 'Bank Uji', 'bank_account_number' => '1234567890', 'bank_account_holder' => $input['name'],
            'base_salary' => 8000000, 'fixed_allowance' => 2000000, 'other_allowance' => 500000,
        ]), 1);
        $profile = $this->connection->run('SELECT * FROM hr_employees WHERE id=?', $employeeId)[0];
        self::assertSame('contract', $profile->employment_type);
        self::assertSame('BPJS-KES-1', $profile->bpjs_health_number);
        self::assertSame('8000000.00', $profile->base_salary);
        self::assertNotEmpty($this->connection->run('SELECT id FROM hr_employee_assignments WHERE employee_id=? AND schedule_id IS NOT NULL', $employeeId));

        $images = new DataUrlImageStorage($this->imageRoot);
        $morning = new AttendanceService($this->connection, new AttendanceRepository($this->connection), new TransactionManager($this->connection), $gate, new DateTimeImmutable('2026-08-08 08:00:00', new DateTimeZone('Asia/Jakarta')), $images);
        $evening = new AttendanceService($this->connection, new AttendanceRepository($this->connection), new TransactionManager($this->connection), $gate, new DateTimeImmutable('2026-08-08 17:00:00', new DateTimeZone('Asia/Jakarta')), $images);
        $photo = 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=';
        $morning->checkIn($this->accountId, ['photo_data' => $photo, 'latitude' => 0, 'longitude' => 0]);
        $attendance = $evening->checkOut($this->accountId, ['photo_data' => $photo, 'latitude' => 0, 'longitude' => 0]);

        self::assertSame(480, (int) $attendance->work_minutes);
        self::assertSame(0, (int) $attendance->late_minutes);
        self::assertCount(2, $this->connection->run('SELECT id FROM hr_attendance_logs WHERE attendance_id = ?', $attendance->id));
    }

    private function removeDirectory(string $directory): void
    {
        if (!is_dir($directory)) return;
        foreach (scandir($directory) ?: [] as $item) {
            if ($item === '.' || $item === '..') continue;
            $path = $directory . DIRECTORY_SEPARATOR . $item;
            is_dir($path) ? $this->removeDirectory($path) : unlink($path);
        }
        rmdir($directory);
    }
}
