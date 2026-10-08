<?php

declare(strict_types=1);

namespace Tests\HRD\Attendance;

use app\HRD\Contracts\HrAuthorizationException;
use app\HRD\Contracts\HrValidationException;
use app\HRD\Contracts\PermissionGate;
use app\HRD\Modules\Attendance\Repositories\AttendanceManagementRepository;
use app\HRD\Modules\Attendance\Services\AttendanceManagementService;
use app\HRD\Support\TransactionManager;
use PHPUnit\Framework\TestCase;

final class AttendanceGeofenceSettingTest extends TestCase
{
    public function testGlobalSwitchPersistsAndAuditsWithoutChangingGpsRequirement(): void
    {
        $connection = new GeofenceSettingFakeConnection();
        $service = $this->service($connection);

        self::assertFalse($service->saveGeofenceEnabled(7, '0'));
        self::assertFalse($service->geofenceEnabled(7));
        self::assertSame('hr.attendance.geofence_setting_changed', $connection->audits[0]['event_name']);
        self::assertTrue($connection->audits[0]['after_payload']['gps_still_required']);
        self::assertTrue($connection->audits[0]['after_payload']['distance_check_skipped_when_disabled']);
    }

    public function testMissingSettingDefaultsToEnabled(): void
    {
        $connection = new GeofenceSettingFakeConnection();
        $connection->settingExists = false;
        self::assertTrue($this->service($connection)->geofenceEnabled(7));
    }

    public function testInvalidValueAndUnauthorizedActorAreRejected(): void
    {
        $connection = new GeofenceSettingFakeConnection();
        try {
            $this->service($connection)->saveGeofenceEnabled(7, 'yes');
            self::fail('Nilai switch tidak valid seharusnya ditolak.');
        } catch (HrValidationException) {
            self::assertSame([], $connection->audits);
        }

        $this->expectException(HrAuthorizationException::class);
        $this->service($connection, false)->saveGeofenceEnabled(7, false);
    }

    private function service(GeofenceSettingFakeConnection $connection, bool $allowed = true): AttendanceManagementService
    {
        $gate = new class($allowed) implements PermissionGate {
            public function __construct(private readonly bool $allowed) {}
            public function allows(int $actorId, string $permission): bool { return $this->allowed; }
            public function assertAllowed(int $actorId, string $permission): void
            {
                if (!$this->allowed) throw new HrAuthorizationException('Tidak diizinkan.');
            }
        };
        return new AttendanceManagementService($connection, new AttendanceManagementRepository($connection), new TransactionManager($connection), $gate);
    }
}

final class GeofenceSettingFakeConnection
{
    public bool $settingExists = true;
    public bool $enabled = true;
    public array $audits = [];
    private bool $transaction = false;

    public function run(string $sql, mixed ...$parameters): array
    {
        if (str_contains($sql, 'SELECT geofence_enabled FROM hr_attendance_settings')) {
            return $this->settingExists ? [(object) ['geofence_enabled' => $this->enabled ? 1 : 0]] : [];
        }
        if (str_contains($sql, 'INSERT INTO hr_attendance_settings')) {
            $this->enabled = (int) ($parameters[0] ?? 1) === 1;
            $this->settingExists = true;
        }
        return [];
    }

    public function insert(string $table, array $data): bool
    {
        if ($table === 'hr_audit_logs') {
            $data['after_payload'] = json_decode((string) $data['after_payload'], true);
            $this->audits[] = $data;
        }
        return true;
    }

    public function beginTransaction(): bool { $this->transaction = true; return true; }
    public function commit(): bool { $this->transaction = false; return true; }
    public function rollBack(): bool { $this->transaction = false; return true; }
    public function inTransaction(): bool { return $this->transaction; }
}
