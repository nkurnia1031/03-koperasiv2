<?php

declare(strict_types=1);

final class Payroll28BProvisioningPolicy
{
    public const TARGET_PREFIX = 'kjppt_28b_uat_';
    public const SOURCE_BASELINE_VERSION = '20261015010000';
    public const EXPECTED_MIGRATION_VERSION = '20261206010000';
    public const EXPECTED_SOURCE_SCHEMA_FINGERPRINT = '218ba37eb3d5174bfb8743b32a07ae0d02941627011e7c6f77143d05a92b9169';
    public const EXPECTED_CI_SOURCE_SCHEMA_FINGERPRINT = 'bdf5f2a4bde71cceb00c5a2c8c05dfc11c79596a7e2db0b09a7be401ec441a70';
    public const EXPECTED_TARGET_SCHEMA_FINGERPRINT = '218ba37eb3d5174bfb8743b32a07ae0d02941627011e7c6f77143d05a92b9169';
    public const EXPECTED_CI_TARGET_SCHEMA_FINGERPRINT = '7ff027ee21c5d02ef433875629cc553d2b7adcf70e4337e13c99eafd82efb33f';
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

    public static function validCiTarget(string $target): bool
    {
        return preg_match('/^kjppt_28b_uat_ci_[0-9]{1,16}_[0-9]{1,3}$/D', $target) === 1
            && self::validTarget($target);
    }

    public static function ciProvisioningAllowed(
        string $target,
        string $source,
        string $host,
        int $port,
        string $environment,
        ?string $githubActions
    ): bool {
        return $githubActions === 'true'
            && $source === 'payroll_ci_source'
            && self::validCiTarget($target)
            && self::localEndpointAllowed($host, $environment, $port)
            && self::developmentSourceSchemaAllowed($source);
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

    public static function validatePhysicalSchemaFingerprint(
        string $fingerprint,
        bool $ciMode = false,
        bool $targetSchema = false
    ): void
    {
        $expectedFingerprint = $targetSchema
            ? ($ciMode ? self::EXPECTED_CI_TARGET_SCHEMA_FINGERPRINT : self::EXPECTED_TARGET_SCHEMA_FINGERPRINT)
            : ($ciMode ? self::EXPECTED_CI_SOURCE_SCHEMA_FINGERPRINT : self::EXPECTED_SOURCE_SCHEMA_FINGERPRINT);
        if (preg_match('/^[a-f0-9]{64}$/D', $fingerprint) !== 1
            || !hash_equals($expectedFingerprint, $fingerprint)) {
            $scope = $targetSchema ? 'target' : 'sumber';
            throw new RuntimeException('Fingerprint schema fisik ' . $scope . ' tidak cocok; schema target tidak dibuat.');
        }
    }

    public static function normalizeCreateTableDefinition(string $definition): string
    {
        $length = strlen($definition);
        $depth = 0;
        $definitionEnd = null;
        $quote = null;

        for ($index = 0; $index < $length; $index++) {
            $character = $definition[$index];
            if ($quote !== null) {
                if ($quote !== '`' && $character === '\\') {
                    $index++;
                    continue;
                }
                if ($character === $quote) {
                    if ($index + 1 < $length && $definition[$index + 1] === $quote) {
                        $index++;
                        continue;
                    }
                    $quote = null;
                }
                continue;
            }

            if ($character === "'" || $character === '"' || $character === '`') {
                $quote = $character;
                continue;
            }
            if ($character === '(') {
                $depth++;
                continue;
            }
            if ($character === ')' && $depth > 0) {
                $depth--;
                if ($depth === 0) {
                    $definitionEnd = $index + 1;
                    break;
                }
            }
        }

        if ($definitionEnd === null) {
            throw new RuntimeException('Definisi SHOW CREATE TABLE tidak lengkap; schema tidak dapat difingerprint.');
        }

        $tableDefinition = substr($definition, 0, $definitionEnd);
        $options = substr($definition, $definitionEnd);
        $normalizedOptions = '';
        $optionLength = strlen($options);
        $quote = null;

        for ($index = 0; $index < $optionLength; $index++) {
            $character = $options[$index];
            if ($quote !== null) {
                $normalizedOptions .= $character;
                if ($quote !== '`' && $character === '\\' && $index + 1 < $optionLength) {
                    $normalizedOptions .= $options[++$index];
                    continue;
                }
                if ($character === $quote) {
                    if ($index + 1 < $optionLength && $options[$index + 1] === $quote) {
                        $normalizedOptions .= $options[++$index];
                        continue;
                    }
                    $quote = null;
                }
                continue;
            }

            if ($character === "'" || $character === '"' || $character === '`') {
                $quote = $character;
                $normalizedOptions .= $character;
                continue;
            }
            if (ctype_space($character)
                && preg_match('/\\G\\s+AUTO_INCREMENT\\s*=\\s*\\d+(?=\\s|$)/i', $options, $match, 0, $index) === 1) {
                $index += strlen($match[0]) - 1;
                continue;
            }

            $normalizedOptions .= $character;
        }

        return $tableDefinition . ($normalizedOptions === '' ? '' : ' ' . trim($normalizedOptions));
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
            'permissions' => [
                'hrd.workspace.access' => 'Akses workspace HRD',
                'hrd.payroll.component.view' => 'Lihat komponen gaji',
                'hrd.payroll.component.manage' => 'Kelola komponen gaji',
                'hrd.payroll.component.assign' => 'Tetapkan komponen gaji karyawan',
            ],
            'role_permission_codes' => [
                'super_admin' => ['hrd.workspace.access', 'hrd.payroll.component.manage', 'hrd.payroll.component.assign'],
                'bendahara' => ['hrd.workspace.access', 'hrd.payroll.component.view', 'hrd.payroll.component.manage', 'hrd.payroll.component.assign'],
                'employee' => ['hrd.workspace.access'],
            ],
            'reads_source_application_rows' => false,
        ];
    }
}
