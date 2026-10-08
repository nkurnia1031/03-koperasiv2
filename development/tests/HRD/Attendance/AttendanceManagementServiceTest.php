<?php

declare(strict_types=1);

namespace Tests\HRD\Attendance;

use app\HRD\Contracts\PermissionGate;
use app\HRD\Modules\Attendance\Repositories\AttendanceManagementRepository;
use app\HRD\Modules\Attendance\Services\AttendanceManagementService;
use app\HRD\Support\TransactionManager;
use PHPUnit\Framework\TestCase;

final class AttendanceManagementServiceTest extends TestCase
{
    public function testInvalidationUsesSeparateReviewAndAuditRecords(): void
    {
        $connection = new AttendanceManagementFakeConnection();
        $service = $this->service($connection);

        $service->invalidate(1, 42, 'Foto tidak sesuai dengan pemilik akun.');

        self::assertSame('invalid', $connection->review['validity_status']);
        self::assertSame('Foto tidak sesuai dengan pemilik akun.', $connection->review['reason']);
        self::assertSame('hr.attendance.invalidated', $connection->audit[0]['event_name']);
        self::assertSame(42, $connection->audit[0]['aggregate_id']);
    }

    public function testRestoringDoesNotRewriteAttendanceSource(): void
    {
        $connection = new AttendanceManagementFakeConnection();
        $service = $this->service($connection);
        $service->invalidate(1, 42, 'Jarak tidak sesuai radius kerja.');

        $sourceBefore = $connection->attendance;
        $service->restore(1, 42, 'Review ulang menyatakan lokasi masih sesuai.');

        self::assertSame('accepted', $connection->review['validity_status']);
        self::assertSame($sourceBefore, $connection->attendance);
        self::assertSame('hr.attendance.validity_restored', $connection->audit[1]['event_name']);
    }

    private function service(AttendanceManagementFakeConnection $connection): AttendanceManagementService
    {
        $gate = new class implements PermissionGate {
            public function allows(int $actorId, string $permission): bool { return true; }
            public function assertAllowed(int $actorId, string $permission): void {}
        };
        return new AttendanceManagementService(
            $connection,
            new AttendanceManagementRepository($connection),
            new TransactionManager($connection),
            $gate
        );
    }
}

final class AttendanceManagementFakeConnection
{
    public array $attendance = ['id' => 42, 'employee_id' => 10, 'work_date' => '2026-09-12'];
    public ?array $review = null;
    public array $audit = [];
    private int $lastId = 0;
    private bool $transaction = false;

    public function run(string $sql, mixed ...$parameters): array
    {
        if (str_contains($sql, 'FROM hr_attendances WHERE id')) return [(object) $this->attendance];
        if (str_contains($sql, 'FROM hr_attendance_reviews')) return $this->review ? [(object) $this->review] : [];
        return [];
    }

    public function insert(string $table, array $data): bool
    {
        $this->lastId++;
        if ($table === 'hr_attendance_reviews') $this->review = array_merge(['id' => $this->lastId], $data);
        if ($table === 'hr_audit_logs') $this->audit[] = $data;
        return true;
    }

    public function update(string $table, array $data, array $where): bool
    {
        if ($table === 'hr_attendance_reviews' && $this->review) $this->review = array_merge($this->review, $data);
        return true;
    }

    public function lastInsertId(): int { return $this->lastId; }
    public function beginTransaction(): bool { $this->transaction = true; return true; }
    public function commit(): bool { $this->transaction = false; return true; }
    public function rollBack(): bool { $this->transaction = false; return true; }
    public function inTransaction(): bool { return $this->transaction; }
}
