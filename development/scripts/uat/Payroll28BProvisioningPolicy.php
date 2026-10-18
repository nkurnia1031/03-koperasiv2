<?php

declare(strict_types=1);

final class Payroll28BProvisioningPolicy
{
    public const TARGET_PREFIX = 'kjppt_28b_uat_';
    public const SOURCE_BASELINE_VERSION = '20261015010000';
    public const EXPECTED_MIGRATION_VERSION = '20261016050000';
    public const FIXTURE_MARKER = 'KJPPT-UAT-28B-PROVISIONER-V1';

    /** @var list<string> */
    private const REQUIRED_COMPONENTS = [
        'base_salary',
        'position_allowance',
        'attendance_allowance',
        'overtime_rate',
    ];

    /** @param list<string> $arguments */
    public static function writeRequested(array $arguments): bool
    {
        return in_array('--write', $arguments, true);
    }

    public static function validTarget(string $target): bool
    {
        if (preg_match('/^kjppt_28b_uat_[a-z0-9_]{8,48}$/D', $target) !== 1) {
            return false;
        }

        return preg_match('/(?:^|_)(?:prod|production|live|shared)(?:_|$)/i', $target) !== 1;
    }

    public static function localEndpointAllowed(string $host, string $environment, int $port = 3306): bool
    {
        if (!in_array(strtolower(trim($host)), ['localhost', '127.0.0.1', '::1'], true) || $port !== 3306) {
            return false;
        }

        return preg_match('/prod(?:uction)?|live|staging/i', trim($environment)) !== 1;
    }

    public static function developmentSourceSchemaAllowed(string $source): bool
    {
        return preg_match('/prod(?:uction)?|live|staging|testing|uat/i', trim($source)) !== 1
            && preg_match('/^[A-Za-z0-9_]+$/', $source) === 1;
    }

    public static function validateWrite(
        string $target,
        string $source,
        string $host,
        int $port,
        string $environment,
        bool $targetExists,
        ?string $confirmation
    ): ?string {
        if (!self::validTarget($target)) {
            throw new InvalidArgumentException('Nama target harus memakai prefix khusus UAT 28B dan suffix acak yang valid.');
        }
        if (!self::localEndpointAllowed($host, $environment, $port)) {
            throw new RuntimeException('Provisioning hanya diizinkan pada endpoint localhost nonproduction.');
        }
        if (!self::developmentSourceSchemaAllowed($source)) {
            throw new RuntimeException('Schema sumber tidak terverifikasi sebagai schema development lokal.');
        }
        if (strcasecmp(trim($target), trim($source)) === 0) {
            throw new RuntimeException('Schema sumber dan target harus berbeda.');
        }
        if ($targetExists) {
            throw new RuntimeException('Schema target sudah ada; pilih nama target baru.');
        }
        if ($confirmation !== $target) {
            throw new RuntimeException('Penulisan memerlukan konfirmasi persis sama dengan nama schema target.');
        }

        return null;
    }

    /** @param list<string> $sourceHistory @param list<string> $repositoryVersions */
    public static function validateMigrationBaseline(
        string $sourceLatest,
        array $sourceHistory,
        array $repositoryVersions
    ): void {
        $sourceHistory = array_values(array_unique(array_map('strval', $sourceHistory)));
        $repositoryVersions = array_values(array_unique(array_map('strval', $repositoryVersions)));
        sort($sourceHistory, SORT_STRING);
        sort($repositoryVersions, SORT_STRING);

        if ($sourceLatest !== self::SOURCE_BASELINE_VERSION) {
            throw new RuntimeException('Versi baseline schema sumber tidak cocok dengan handoff UAT 28B.');
        }

        $expectedHistory = array_values(array_filter(
            $repositoryVersions,
            static fn (string $version): bool => strcmp($version, self::SOURCE_BASELINE_VERSION) <= 0
        ));

        if ($sourceHistory !== $expectedHistory || end($repositoryVersions) !== self::EXPECTED_MIGRATION_VERSION) {
            throw new RuntimeException('Riwayat migration sumber atau versi repository tidak cocok; schema target tidak dibuat.');
        }
    }

    /** @return list<string> */
    public static function requiredPayrollComponents(): array
    {
        return self::REQUIRED_COMPONENTS;
    }

    /** @return array<string, mixed> */
    public static function fixtureContract(): array
    {
        return [
            'employee_count' => 1,
            'period_status' => 'draft',
            'snapshot_component_codes' => ['base_salary', 'position_allowance', 'attendance_allowance', 'overtime_rate'],
            'position_allowance_global_enabled' => true,
            'assignment_component_is_active_non_system_unassigned' => true,
            'valid_quantity_sources' => ['paid_minutes', 'validated_attendance_days', 'approved_overtime_hours_previous_month'],
            'roles' => ['super_admin', 'bendahara', 'employee'],
            'reads_source_application_rows' => false,
        ];
    }
}
