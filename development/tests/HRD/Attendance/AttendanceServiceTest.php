<?php

declare(strict_types=1);

namespace Tests\HRD\Attendance;

use app\HRD\Contracts\HrConflictException;
use app\HRD\Contracts\HrAuthorizationException;
use app\HRD\Contracts\HrValidationException;
use app\HRD\Contracts\PermissionGate;
use app\HRD\Modules\Attendance\Repositories\AttendanceRepository;
use app\HRD\Modules\Attendance\Services\AttendanceService;
use app\HRD\Support\TransactionManager;
use app\HRD\Support\DataUrlImageStorage;
use DateTimeImmutable;
use DateTimeZone;
use PHPUnit\Framework\TestCase;

final class AttendanceServiceTest extends TestCase
{
    protected function tearDown(): void
    {
        $root = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'hrd-attendance-unit';
        if (is_dir($root)) {
            $items = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($root, \FilesystemIterator::SKIP_DOTS), \RecursiveIteratorIterator::CHILD_FIRST);
            foreach ($items as $item) $item->isDir() ? rmdir($item->getPathname()) : unlink($item->getPathname());
            rmdir($root);
        }
        parent::tearDown();
    }

    public function testCheckInAndCheckOutUseServerClockAndAppendLogs(): void
    {
        $connection = new AttendanceFakeConnection();
        $morning = $this->service($connection, '2026-08-10 08:00:00');
        $attendance = $morning->checkIn(7, ['device_at' => '2030-01-01T00:00:00Z', 'photo_data' => $this->photo(), 'latitude' => 0, 'longitude' => 0]);

        self::assertSame('2026-08-10 08:00:00', $attendance->check_in_at);
        self::assertCount(1, $connection->logs);
        self::assertSame('check_in', $connection->logs[0]['event']);

        $evening = $this->service($connection, '2026-08-10 17:00:00');
        $attendance = $evening->checkOut(7, ['photo_data' => $this->photo(), 'latitude' => 0, 'longitude' => 0]);
        self::assertSame('2026-08-10 17:00:00', $attendance->check_out_at);
        self::assertSame(480, $attendance->work_minutes);
        self::assertCount(2, $connection->logs);
    }

    public function testDuplicateCheckInIsRejected(): void
    {
        $connection = new AttendanceFakeConnection();
        $service = $this->service($connection, '2026-08-10 08:00:00');
        $service->checkIn(7, ['photo_data' => $this->photo(), 'latitude' => 0, 'longitude' => 0]);

        $this->expectException(HrConflictException::class);
        $service->checkIn(7, ['photo_data' => $this->photo(), 'latitude' => 0, 'longitude' => 0]);
    }

    public function testScheduleCalculatesLateEarlyLeaveAndEffectiveMinutes(): void
    {
        $connection = new AttendanceFakeConnection();
        $this->service($connection, '2026-08-10 08:13:00')->checkIn(7, ['photo_data' => $this->photo(), 'latitude' => 0, 'longitude' => 0]);
        $attendance = $this->service($connection, '2026-08-10 16:50:00')->checkOut(7, ['photo_data' => $this->photo(), 'latitude' => 0, 'longitude' => 0]);

        self::assertSame(3, $attendance->late_minutes);
        self::assertSame(10, $attendance->early_leave_minutes);
        self::assertSame(457, $attendance->effective_work_minutes);
        self::assertSame(0, $attendance->overtime_evidence_minutes);
    }

    public function testConfiguredGeofenceRejectsOutsideLocation(): void
    {
        $connection = new AttendanceFakeConnection();
        $connection->assignment = (object) [
            'schedule_id'=>5, 'location_id'=>3, 'location_name'=>'Kantor',
            'latitude'=>0.0, 'longitude'=>0.0, 'geofence_radius_meter'=>50, 'timezone'=>'Asia/Jakarta',
        ];
        $this->expectException(HrValidationException::class);
        $this->expectExceptionMessage('di luar area absensi');
        $this->service($connection, '2026-08-10 08:00:00')->checkIn(7, [
            'photo_data'=>$this->photo(), 'latitude'=>0.01, 'longitude'=>0.01,
        ]);
    }

    public function testDisabledGeofenceSkipsDistanceButRecordsGps(): void
    {
        $connection = new AttendanceFakeConnection();
        $connection->assignment = (object) [
            'schedule_id'=>5, 'location_id'=>3, 'location_name'=>'Kantor',
            'latitude'=>0.0, 'longitude'=>0.0, 'geofence_radius_meter'=>50, 'timezone'=>'Asia/Jakarta',
        ];
        $attendance = $this->service($connection, '2026-08-10 08:00:00', false)->checkIn(7, [
            'photo_data'=>$this->photo(), 'latitude'=>0.01, 'longitude'=>0.01,
        ]);

        self::assertNotNull($attendance);
        self::assertSame('distance_check_disabled', $connection->logs[0]['geofence_status']);
        self::assertNull($connection->logs[0]['distance_meter']);
        self::assertSame(0.01, $connection->logs[0]['latitude']);
        self::assertSame(0.01, $connection->logs[0]['longitude']);
    }

    public function testDisabledGeofenceStillRequiresGps(): void
    {
        $this->expectException(HrValidationException::class);
        $this->expectExceptionMessage('Lokasi wajib diaktifkan');
        $this->service(new AttendanceFakeConnection(), '2026-08-10 08:00:00', false)->checkIn(7, ['photo_data' => $this->photo()]);
    }

    public function testStatusSelectsCheckInCheckOutAndCompleteIncludingOvernightOpenAttendance(): void
    {
        $connection = new AttendanceFakeConnection();
        $service = $this->service($connection, '2026-08-10 08:00:00');
        self::assertSame('check_in', $service->status(7)['next_action']);

        $connection->attendance = [
            'id' => 11,
            'work_date' => '2026-08-09',
            'check_in_at' => '2026-08-09 22:00:00',
            'check_out_at' => null,
        ];
        self::assertSame('check_out', $service->status(7)['next_action']);

        $connection->attendance = [
            'id' => 12,
            'work_date' => '2026-08-10',
            'check_in_at' => '2026-08-10 08:00:00',
            'check_out_at' => '2026-08-10 17:00:00',
        ];
        self::assertSame('complete', $service->status(7)['next_action']);
    }

    public function testLocationPreflightRejectsOutsideRadiusBeforePhotoCapture(): void
    {
        $connection = new AttendanceFakeConnection();
        $connection->assignment = (object) [
            'schedule_id'=>5, 'location_id'=>3, 'location_name'=>'Kantor',
            'latitude'=>0.0, 'longitude'=>0.0, 'geofence_radius_meter'=>50, 'timezone'=>'Asia/Jakarta',
        ];
        $service = $this->service($connection, '2026-08-10 08:00:00');

        self::assertSame('inside', $service->validateLocation(7, [
            'latitude'=>0, 'longitude'=>0, 'accuracy'=>10,
        ])['location_status']);
        self::assertSame([], $connection->logs, 'Preflight lokasi tidak membuat absensi atau audit foto.');

        try {
            $service->validateLocation(7, ['latitude'=>0.01, 'longitude'=>0.01, 'accuracy'=>10]);
            self::fail('Lokasi di luar radius harus ditolak pada preflight.');
        } catch (HrValidationException $exception) {
            self::assertStringContainsString('di luar area absensi', $exception->getMessage());
        }
    }

    public function testLocationPreflightWithDisabledRadiusStillRequiresGps(): void
    {
        $connection = new AttendanceFakeConnection();
        $connection->assignment = (object) [
            'schedule_id'=>5, 'location_id'=>3, 'location_name'=>'Kantor',
            'latitude'=>0.0, 'longitude'=>0.0, 'geofence_radius_meter'=>50, 'timezone'=>'Asia/Jakarta',
        ];
        $service = $this->service($connection, '2026-08-10 08:00:00', false);

        self::assertSame('distance_check_disabled', $service->validateLocation(7, [
            'latitude'=>0.01, 'longitude'=>0.01, 'accuracy'=>10,
        ])['location_status']);

        $this->expectException(HrValidationException::class);
        $this->expectExceptionMessage('Lokasi wajib diaktifkan');
        $service->validateLocation(7, ['accuracy'=>10]);
    }

    public function testLocationPreflightRequiresSelfAttendancePermission(): void
    {
        $this->expectException(HrAuthorizationException::class);
        $this->service(new AttendanceFakeConnection(), '2026-08-10 08:00:00', null, false)
            ->validateLocation(7, ['latitude'=>0, 'longitude'=>0]);
    }

    public function testCheckInCannotSkipOpenOvernightCheckOut(): void
    {
        $connection = new AttendanceFakeConnection();
        $connection->attendance = [
            'id' => 13,
            'work_date' => '2026-08-09',
            'check_in_at' => '2026-08-09 22:00:00',
            'check_out_at' => null,
        ];

        $this->expectException(HrConflictException::class);
        $this->expectExceptionMessage('Absensi sebelumnya belum ditutup');
        $this->service($connection, '2026-08-10 08:00:00')->checkIn(7, [
            'photo_data' => $this->photo(), 'latitude' => 0, 'longitude' => 0,
        ]);
    }

    public function testLocationIsRequiredWithoutConfiguredGeofence(): void
    {
        $this->expectException(HrValidationException::class);
        $this->expectExceptionMessage('Lokasi wajib diaktifkan');
        $this->service(new AttendanceFakeConnection(), '2026-08-10 08:00:00')->checkIn(7, ['photo_data' => $this->photo()]);
    }

    private function service(AttendanceFakeConnection $connection, string $now, ?bool $geofenceEnabled = null, bool $allowed = true): AttendanceService
    {
        $gate = new class($allowed) implements PermissionGate {
            public function __construct(private readonly bool $allowed) {}
            public function allows(int $actorId, string $permission): bool { return $this->allowed; }
            public function assertAllowed(int $actorId, string $permission): void
            {
                if (!$this->allows($actorId, $permission)) throw new HrAuthorizationException('Tidak diizinkan.');
            }
        };
        return new AttendanceService(
            $connection,
            new AttendanceRepository($connection),
            new TransactionManager($connection),
            $gate,
            new DateTimeImmutable($now, new DateTimeZone('Asia/Jakarta')),
            new DataUrlImageStorage(sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'hrd-attendance-unit'),
            null,
            $geofenceEnabled
        );
    }

    private function photo(): string
    {
        return 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=';
    }
}

final class AttendanceFakeConnection
{
    public ?array $attendance = null;
    public ?object $assignment = null;
    /** @var list<array<string, mixed>> */
    public array $logs = [];
    private bool $transaction = false;
    private int $lastId = 0;

    public function run(string $sql, mixed ...$parameters): array
    {
        if (str_contains($sql, 'FROM hr_employees')) {
            return [(object) ['id' => 10, 'idAnggota' => 7, 'employee_number' => 'EMP-7', 'employment_status' => 'active']];
        }
        if (str_contains($sql, 'COUNT(*) attendance_days')) {
            return [(object) ['attendance_days'=>0,'work_minutes'=>0,'late_minutes'=>0,'early_leave_minutes'=>0,'overtime_evidence_minutes'=>0]];
        }
        if (str_contains($sql, 'FROM hr_attendances')) {
            if ($this->attendance === null) return [];
            if (str_contains($sql, 'work_date = ?')) {
                return (string) ($this->attendance['work_date'] ?? '') === (string) ($parameters[1] ?? '')
                    ? [(object) $this->attendance]
                    : [];
            }
            if (str_contains($sql, 'work_date>=?')) {
                $isOpen = !empty($this->attendance['check_in_at']) && empty($this->attendance['check_out_at']);
                return $isOpen && (string) ($this->attendance['work_date'] ?? '') >= (string) ($parameters[1] ?? '')
                    ? [(object) $this->attendance]
                    : [];
            }
            return [(object) $this->attendance];
        }
        if (str_contains($sql, 'FROM hr_employee_assignments')) return $this->assignment ? [$this->assignment] : [];
        if (str_contains($sql, 'FROM hr_work_schedules')) {
            return [(object) ['id'=>5,'code'=>'NORMAL-0800','name'=>'Normal','start_time'=>'08:00:00','end_time'=>'17:00:00','break_minutes'=>60,'tolerance_minutes'=>10,'crosses_midnight'=>0]];
        }
        return [];
    }

    public function insert(string $table, array $data): bool
    {
        $this->lastId++;
        if ($table === 'hr_attendances') {
            $this->attendance = array_merge(['id' => $this->lastId, 'check_out_at' => null, 'work_minutes' => 0], $data);
        } elseif ($table === 'hr_attendance_logs') {
            $this->logs[] = $data;
        }
        return true;
    }

    public function update(string $table, array $data, array $where): bool
    {
        if ($table === 'hr_attendances' && $this->attendance !== null) $this->attendance = array_merge($this->attendance, $data);
        return true;
    }

    public function lastInsertId(): int { return $this->lastId; }
    public function beginTransaction(): bool { $this->transaction = true; return true; }
    public function commit(): bool { $this->transaction = false; return true; }
    public function rollBack(): bool { $this->transaction = false; return true; }
    public function inTransaction(): bool { return $this->transaction; }
}
