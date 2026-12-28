<?php

declare(strict_types=1);

use app\HRD\Modules\Payroll\Services\EffectiveCompensationResolver;
use router\RouteRegistry;

final class Payroll28BIsolatedSchemaProvisioner
{
    /** @var array<string, array{name:string, workspace:string, system:int}> */
    private const ROLE_CATALOG = [
        'super_admin' => ['name' => 'Super Admin', 'workspace' => 'global', 'system' => 1],
        'ketua' => ['name' => 'Ketua', 'workspace' => 'hrd', 'system' => 1],
        'bendahara' => ['name' => 'Bendahara', 'workspace' => 'hrd', 'system' => 1],
        'manager' => ['name' => 'Manager', 'workspace' => 'hrd', 'system' => 0],
        'employee' => ['name' => 'Karyawan', 'workspace' => 'hrd', 'system' => 0],
        'auditor' => ['name' => 'Auditor', 'workspace' => 'hrd', 'system' => 0],
        'payroll_admin' => ['name' => 'Admin Payroll', 'workspace' => 'hrd', 'system' => 0],
        'cooperative_admin' => ['name' => 'Admin Koperasi', 'workspace' => 'cooperative', 'system' => 1],
        'cooperative_ketua' => ['name' => 'Ketua Koperasi', 'workspace' => 'cooperative', 'system' => 1],
        'cooperative_wakil_ketua' => ['name' => 'Wakil Ketua Koperasi', 'workspace' => 'cooperative', 'system' => 1],
        'cooperative_sekretaris' => ['name' => 'Sekretaris Koperasi', 'workspace' => 'cooperative', 'system' => 1],
        'cooperative_bendahara_1' => ['name' => 'Bendahara I Koperasi', 'workspace' => 'cooperative', 'system' => 1],
        'cooperative_bendahara_2' => ['name' => 'Bendahara II Koperasi', 'workspace' => 'cooperative', 'system' => 1],
        'cooperative_bendahara' => ['name' => 'Bendahara Koperasi', 'workspace' => 'cooperative', 'system' => 1],
        'cooperative_pengawas' => ['name' => 'Pengawas Koperasi', 'workspace' => 'cooperative', 'system' => 1],
        'cooperative_management' => ['name' => 'Manajemen Koperasi', 'workspace' => 'cooperative', 'system' => 0],
        'cooperative_member' => ['name' => 'Anggota Koperasi', 'workspace' => 'cooperative', 'system' => 0],
        'cooperative_access_manager' => ['name' => 'Admin Pengelola Akses Koperasi', 'workspace' => 'cooperative', 'system' => 1],
    ];

    /** @var list<string> */
    private const REQUIRED_SOURCE_TABLES = [
        'anggota',
        'log',
        'hr_roles',
        'hr_permissions',
        'hr_role_permissions',
        'hr_account_roles',
        'hr_employees',
        'hr_superadmin_whitelist',
        'hr_salary_components',
        'hr_salary_component_global_statuses',
        'hr_employee_compensations',
        'hr_employee_assignments',
        'hr_work_schedules',
        'hr_schedule_days',
        'hr_attendances',
        'hr_attendance_reviews',
        'hr_permission_requests',
        'hr_overtime_requests',
        'hr_overtime_calculations',
        'hr_holidays',
        'hr_leave_days',
        'hr_leave_requests',
        'hr_business_trips',
        'hr_payroll_policies',
        'hr_payroll_periods',
        'hr_payrolls',
        'hr_payroll_input_snapshots',
        'phinxlog',
    ];

    /** @var array<string, list<string>> */
    private const REQUIRED_COLUMNS = [
        'anggota' => ['idAnggota', 'noAnggota', 'nama', 'email', 'nomorPekerja', 'password', 'level', 'login_status'],
        'log' => ['idLog', 'tipe', 'entitas', 'aksi', 'tambahan', 'idAnggota', 'created_at'],
        'hr_roles' => ['code', 'name', 'workspace', 'is_system', 'is_active', 'deleted_at'],
        'hr_permissions' => ['code', 'name', 'workspace', 'is_active'],
        'hr_role_permissions' => ['role_id', 'permission_id'],
        'hr_account_roles' => ['idAnggota', 'role_id', 'effective_from', 'effective_until', 'assigned_by'],
        'hr_employees' => ['id', 'idAnggota', 'employee_number', 'employment_status', 'ptkp_status', 'deleted_at'],
        'hr_superadmin_whitelist' => ['nomorPekerja', 'idAnggota', 'is_active', 'created_at'],
        'hr_salary_components' => ['code', 'name', 'category', 'assignment_mode', 'calculation_basis', 'type', 'is_system_default', 'formula_type'],
        'hr_salary_component_global_statuses' => ['component_id', 'is_enabled', 'effective_from', 'actor_id'],
        'hr_employee_compensations' => ['employee_id', 'component_id', 'amount', 'effective_from', 'effective_until', 'status', 'treatment'],
        'hr_employee_assignments' => ['id', 'employee_id', 'effective_from', 'effective_until', 'schedule_id', 'location_id'],
        'hr_work_schedules' => ['id', 'active', 'deleted_at', 'start_time', 'end_time', 'break_minutes'],
        'hr_schedule_days' => ['schedule_id', 'weekday', 'is_workday', 'start_time', 'end_time', 'break_minutes'],
        'hr_attendances' => ['employee_id', 'work_date', 'work_minutes', 'effective_work_minutes', 'status'],
        'hr_attendance_reviews' => ['attendance_id', 'validity_status', 'reviewed_by', 'reviewed_at'],
        'hr_permission_requests' => ['employee_id', 'permission_date', 'kind', 'status', 'payroll_status'],
        'hr_overtime_requests' => ['request_number', 'employee_id', 'work_date', 'planned_start', 'planned_end', 'reason', 'status', 'approved_at'],
        'hr_overtime_calculations' => ['overtime_id', 'rule_snapshot', 'eligible_minutes', 'calculated_at', 'calculation_version'],
        'hr_holidays' => ['holiday_date', 'active', 'deleted_at', 'day_type', 'location_id', 'paid_minutes'],
        'hr_leave_days' => ['request_id', 'leave_date'],
        'hr_leave_requests' => ['id', 'employee_id', 'status'],
        'hr_business_trips' => ['employee_id', 'status', 'start_date', 'end_date'],
        'hr_payroll_policies' => ['code', 'version', 'effective_from', 'config'],
        'hr_payroll_periods' => ['code', 'start_date', 'end_date', 'attendance_cutoff', 'payment_date', 'status', 'policy_id', 'version'],
        'hr_payrolls' => ['period_id', 'employee_id', 'gross', 'deductions', 'net', 'status', 'input_hash'],
        'hr_payroll_input_snapshots' => ['payroll_id', 'source', 'payload', 'source_hash', 'captured_at'],
        'phinxlog' => ['version', 'migration_name', 'start_time', 'end_time', 'breakpoint'],
    ];

    /** @var array<string, mixed>|null */
    private ?array $sourceMetadata = null;

    /** @param array{host:string,port:int,name:string,user:string,pass:string,environment:string} $config */
    public function __construct(
        private readonly PDO $connection,
        private readonly array $config,
        private readonly string $root,
        private readonly bool $ciMode = false
    ) {
        $this->connection->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $this->connection->setAttribute(PDO::ATTR_EMULATE_PREPARES, false);
    }

    /** @return array{table_count:int,source_baseline:string,latest_code_version:string,pending_migration_count:int,schema_fingerprint:string} */
    public function plan(string $target): array
    {
        if (!Payroll28BProvisioningPolicy::validTarget($target)) {
            throw new InvalidArgumentException('Nama target harus memakai prefix khusus UAT 28B dan suffix acak yang valid.');
        }
        if (!Payroll28BProvisioningPolicy::localEndpointAllowed($this->config['host'], $this->config['environment'], $this->config['port'])) {
            throw new RuntimeException('Provisioning hanya diizinkan pada endpoint localhost nonproduction port 3306.');
        }
        if (!Payroll28BProvisioningPolicy::developmentSourceSchemaAllowed($this->config['name'])) {
            throw new RuntimeException('Schema sumber tidak terverifikasi sebagai schema development lokal.');
        }
        if (strcasecmp($target, $this->config['name']) === 0) {
            throw new RuntimeException('Schema sumber dan target harus berbeda.');
        }
        if ($this->ciMode && !Payroll28BProvisioningPolicy::ciProvisioningAllowed(
            $target,
            $this->config['name'],
            $this->config['host'],
            $this->config['port'],
            $this->config['environment'],
            getenv('GITHUB_ACTIONS') ?: null
        )) {
            throw new RuntimeException('Mode CI hanya menerima source, target, dan endpoint UAT yang dibuat khusus untuk GitHub Actions.');
        }
        if ($this->schemaExists($target)) {
            throw new RuntimeException('Schema target sudah ada; pilih nama target baru.');
        }

        return $this->sourceMetadata();
    }

    /**
     * @param array{admin_login:string,admin_password:string,bendahara_login:string,bendahara_password:string,employee_password?:string} $credentials
     * @return array{period_id:int,employee_id:int,component_id:int,create_amount:string,edit_amount:string}
     */
    public function provision(string $target, ?string $confirmation, array $credentials): array
    {
        $plan = $this->plan($target);
        Payroll28BProvisioningPolicy::validateWrite(
            $target,
            $this->config['name'],
            $this->config['host'],
            $this->config['port'],
            $this->config['environment'],
            false,
            $confirmation
        );
        $this->assertCredentials($credentials);
        $localConfig = $this->localFixtureConfigPath($target);
        if (is_file($localConfig)) {
            throw new RuntimeException('Konfigurasi lokal untuk target ini sudah ada; pilih target baru.');
        }

        try {
            $this->createTargetSchema($target, $plan['table_count'], $plan['schema_fingerprint']);
            $this->copyMigrationHistory($target);
            $this->seedRoleCatalog($target);
            $this->runPendingMigrations($target);
            $this->assertTargetMigrationVersion($target);

            $targetConnection = $this->targetConnection($target);
            $this->seedFixturePermissions($targetConnection);
            $fixture = $this->seedFixture($targetConnection, $credentials);
            $this->createFixtureMarker($targetConnection);
            $this->verifyFixture($targetConnection);
            $this->verifyApplicationConnection($target);

            $this->writeLocalRunnerConfig($target, $fixture);
            return $fixture;
        } catch (PDOException) {
            throw new RuntimeException('Operasi database gagal. Schema target tidak dihapus; gunakan nama target baru untuk percobaan berikutnya.');
        } catch (Throwable $exception) {
            if ($exception instanceof InvalidArgumentException || $exception instanceof RuntimeException) {
                throw $exception;
            }
            throw new RuntimeException('Provisioning berhenti dengan aman. Schema target tidak dihapus; gunakan nama target baru untuk percobaan berikutnya.');
        }
    }

    /** @return array{table_count:int,source_baseline:string,latest_code_version:string,pending_migration_count:int,schema_fingerprint:string} */
    private function sourceMetadata(): array
    {
        if ($this->sourceMetadata !== null) {
            return $this->sourceMetadata;
        }

        $source = $this->config['name'];
        $sourceTables = $this->fetchColumn(
            'SELECT TABLE_NAME FROM information_schema.TABLES WHERE TABLE_SCHEMA=? AND TABLE_TYPE=? ORDER BY TABLE_NAME',
            [$source, 'BASE TABLE']
        );
        $tableNames = array_map('strval', $sourceTables);
        foreach (self::REQUIRED_SOURCE_TABLES as $required) {
            if (!in_array($required, $tableNames, true)) {
                throw new RuntimeException('Schema sumber tidak memiliki seluruh tabel dalam kontrak payroll UAT 28B.');
            }
        }

        $views = (int) $this->fetchValue('SELECT COUNT(*) FROM information_schema.VIEWS WHERE TABLE_SCHEMA=?', [$source]);
        $triggers = (int) $this->fetchValue('SELECT COUNT(*) FROM information_schema.TRIGGERS WHERE TRIGGER_SCHEMA=?', [$source]);
        if ($views !== 0 || $triggers !== 0) {
            throw new RuntimeException('Schema sumber memiliki view atau trigger; bootstrap struktur ditolak.');
        }

        foreach (self::REQUIRED_COLUMNS as $table => $requiredColumns) {
            $found = $this->fetchColumn(
                'SELECT COLUMN_NAME FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=? AND TABLE_NAME=? ORDER BY ORDINAL_POSITION',
                [$source, $table]
            );
            if (array_diff($requiredColumns, array_map('strval', $found)) !== []) {
                throw new RuntimeException('Kolom schema sumber belum cocok dengan kontrak payroll UAT 28B.');
            }
        }

        $versions = $this->repositoryMigrationVersions();
        $history = $this->migrationHistory($source);
        $sourceVersions = array_map(static fn (array $row): string => (string) $row['version'], $history);
        $sourceLatest = $sourceVersions === [] ? '' : max($sourceVersions);
        Payroll28BProvisioningPolicy::validateMigrationBaseline($sourceLatest, $sourceVersions, $versions);
        $this->assertForeignKeysAreLocal($source, $tableNames);
        $roleCodes = $this->requiredProvisioningRoleCodes();
        if (array_diff($roleCodes, array_keys(self::ROLE_CATALOG)) !== []) {
            throw new RuntimeException('Registry atau fixture role belum memiliki definisi scope UAT 28B.');
        }

        $schema = $this->fetchRow(
            'SELECT DEFAULT_CHARACTER_SET_NAME, DEFAULT_COLLATION_NAME FROM information_schema.SCHEMATA WHERE SCHEMA_NAME=?',
            [$source]
        );
        if ($schema === null || preg_match('/^[A-Za-z0-9_]+$/', (string) ($schema['DEFAULT_CHARACTER_SET_NAME'] ?? '')) !== 1
            || preg_match('/^[A-Za-z0-9_]+$/', (string) ($schema['DEFAULT_COLLATION_NAME'] ?? '')) !== 1) {
            throw new RuntimeException('Default charset/collation schema sumber tidak dapat diverifikasi.');
        }

        $schemaFingerprint = $this->physicalSchemaFingerprint($source);
        if ($this->ciMode && getenv('GITHUB_ACTIONS') === 'true'
            && !hash_equals(Payroll28BProvisioningPolicy::EXPECTED_CI_SOURCE_SCHEMA_FINGERPRINT, $schemaFingerprint)) {
            fwrite(STDERR, 'Payroll UAT CI source schema fingerprint mismatch.' . PHP_EOL);
        }
        Payroll28BProvisioningPolicy::validatePhysicalSchemaFingerprint($schemaFingerprint, $this->ciMode);

        $this->sourceMetadata = [
            'table_count' => count($tableNames),
            'source_baseline' => $sourceLatest,
            'latest_code_version' => end($versions) ?: '',
            'pending_migration_count' => count(array_filter(
                $versions,
                static fn (string $version): bool => strcmp($version, $sourceLatest) > 0
            )),
            'tables' => $tableNames,
            'charset' => $schema['DEFAULT_CHARACTER_SET_NAME'],
            'collation' => $schema['DEFAULT_COLLATION_NAME'],
            'migration_history' => $history,
            'schema_fingerprint' => $schemaFingerprint,
        ];

        return $this->sourceMetadata;
    }

    /**
     * @param array<string, string>|null $components
     * @param array<string, string>|null $tableDefinitionFingerprints
     * @param array<string, string>|null $tableDefinitions
     */
    private function physicalSchemaFingerprint(
        string $schema,
        ?array &$components = null,
        ?array &$tableDefinitionFingerprints = null,
        ?array &$tableDefinitions = null,
        bool $normalizeCharacterMetadata = false
    ): string
    {
        $indexMetadataSql = 'SELECT TABLE_NAME, INDEX_NAME, NON_UNIQUE, SEQ_IN_INDEX, COLUMN_NAME, COLLATION,
                                    SUB_PART, INDEX_TYPE, COMMENT, INDEX_COMMENT';
        if ($normalizeCharacterMetadata) {
            $indexMetadataSql .= ', EXPRESSION';
        }
        $indexMetadataSql .= ' FROM information_schema.STATISTICS WHERE TABLE_SCHEMA=?
                               ORDER BY TABLE_NAME, INDEX_NAME, SEQ_IN_INDEX';
        $queries = [
            'schema' => [
                'SELECT DEFAULT_CHARACTER_SET_NAME, DEFAULT_COLLATION_NAME
                 FROM information_schema.SCHEMATA WHERE SCHEMA_NAME=?',
                [$schema],
            ],
            'tables' => [
                'SELECT TABLE_NAME, ENGINE, ROW_FORMAT, TABLE_COLLATION, CREATE_OPTIONS
                 FROM information_schema.TABLES
                 WHERE TABLE_SCHEMA=? AND TABLE_TYPE=? ORDER BY TABLE_NAME',
                [$schema, 'BASE TABLE'],
            ],
            'columns' => [
                'SELECT TABLE_NAME, ORDINAL_POSITION, COLUMN_NAME, COLUMN_TYPE, IS_NULLABLE,
                        COLUMN_DEFAULT, EXTRA, COLUMN_KEY, CHARACTER_SET_NAME, COLLATION_NAME,
                        GENERATION_EXPRESSION
                 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=?
                 ORDER BY TABLE_NAME, ORDINAL_POSITION',
                [$schema],
            ],
            'indexes' => [$indexMetadataSql, [$schema]],
        ];
        $metadata = [];
        foreach ($queries as $key => [$sql, $parameters]) {
            $statement = $this->connection->prepare($sql);
            $statement->execute($parameters);
            $metadata[$key] = $statement->fetchAll(PDO::FETCH_ASSOC);
        }
        $metadata['foreign_keys'] = $this->foreignKeyMetadata($schema);
        if ($normalizeCharacterMetadata) {
            $metadata['check_constraints'] = $this->checkConstraintMetadata($schema);
        }

        $tableDefinitionRows = [];
        foreach ($metadata['tables'] as $tableMetadata) {
            $tableName = (string) ($tableMetadata['TABLE_NAME'] ?? '');
            if (preg_match('/^[A-Za-z0-9_]+$/D', $tableName) !== 1) {
                throw new RuntimeException('Nama tabel metadata tidak aman untuk SHOW CREATE TABLE.');
            }
            $statement = $this->connection->query(
                'SHOW CREATE TABLE ' . $this->quoteIdentifier($schema) . '.' . $this->quoteIdentifier($tableName)
            );
            $row = $statement->fetch(PDO::FETCH_NUM);
            if (!is_array($row) || !isset($row[1]) || !is_string($row[1]) || $row[1] === '') {
                throw new RuntimeException('Definisi SHOW CREATE TABLE tidak tersedia; schema tidak dapat difingerprint.');
            }
            $normalizedDefinition = Payroll28BProvisioningPolicy::normalizeCreateTableDefinition($row[1]);
            if ($normalizeCharacterMetadata) {
                $normalizedDefinition = $this->normalizeCreateTableForCloneComparison($normalizedDefinition);
            }
            if ($tableDefinitionFingerprints !== null) {
                $tableDefinitionFingerprints[$tableName] = hash('sha256', $normalizedDefinition);
            }
            if ($tableDefinitions !== null) {
                $tableDefinitions[$tableName] = $normalizedDefinition;
            }
            $tableDefinitionRows[] = [
                'table' => $tableName,
                'definition' => $normalizedDefinition,
            ];
        }
        $metadata['create_table_definitions'] = $tableDefinitionRows;

        if ($components !== null) {
            foreach ($metadata as $key => $value) {
                $componentCanonical = json_encode(
                    $value,
                    JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR
                );
                $components[$key] = hash('sha256', $componentCanonical);
            }
        }

        $canonical = json_encode(
            $metadata,
            JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR
        );

        return hash('sha256', $canonical);
    }

    private function normalizeCreateTableForCloneComparison(string $definition): string
    {
        // Charset and collation values are verified from schema, table, and column metadata.
        $charsetClause = <<<'PATTERN'
/\G(?:DEFAULT\s+)?(?:CHARSET|CHARACTER\s+SET)\s*=?\s*[A-Za-z0-9_]+/i
PATTERN;
        $collationClause = <<<'PATTERN'
/\G(?:DEFAULT\s+)?COLLATE\s*=?\s*[A-Za-z0-9_]+/i
PATTERN;
        $length = strlen($definition);
        $withoutCharacterMetadata = '';
        $quote = null;

        for ($index = 0; $index < $length; $index++) {
            $character = $definition[$index];
            if ($quote !== null) {
                $withoutCharacterMetadata .= $character;
                if ($quote !== '`' && $character === '\\' && $index + 1 < $length) {
                    $withoutCharacterMetadata .= $definition[++$index];
                    continue;
                }
                if ($character === $quote) {
                    if ($index + 1 < $length && $definition[$index + 1] === $quote) {
                        $withoutCharacterMetadata .= $definition[++$index];
                        continue;
                    }
                    $quote = null;
                }
                continue;
            }

            if ($character === "'" || $character === '"' || $character === '`') {
                $quote = $character;
                $withoutCharacterMetadata .= $character;
                continue;
            }
            if (preg_match($charsetClause, $definition, $match, 0, $index) === 1
                || preg_match($collationClause, $definition, $match, 0, $index) === 1) {
                $index += strlen($match[0]) - 1;
                continue;
            }

            $withoutCharacterMetadata .= $character;
        }

        return $this->normalizeSqlWhitespace($withoutCharacterMetadata);
    }

    private function normalizeSqlWhitespace(string $sql): string
    {
        $length = strlen($sql);
        $normalized = '';
        $quote = null;
        $pendingSpace = false;

        for ($index = 0; $index < $length; $index++) {
            $character = $sql[$index];
            if ($quote !== null) {
                $normalized .= $character;
                if ($quote !== '`' && $character === '\\' && $index + 1 < $length) {
                    $normalized .= $sql[++$index];
                    continue;
                }
                if ($character === $quote) {
                    if ($index + 1 < $length && $sql[$index + 1] === $quote) {
                        $normalized .= $sql[++$index];
                        continue;
                    }
                    $quote = null;
                }
                continue;
            }

            if (ctype_space($character)) {
                $pendingSpace = true;
                continue;
            }
            if ($character === "'" || $character === '"' || $character === '`') {
                if ($pendingSpace && $normalized !== '' && !str_ends_with($normalized, '(')) {
                    $normalized .= ' ';
                }
                $pendingSpace = false;
                $quote = $character;
                $normalized .= $character;
                continue;
            }
            if ($pendingSpace && $normalized !== '' && !str_ends_with($normalized, '(')
                && !in_array($character, [',', ')', ';', '.'], true)) {
                $normalized .= ' ';
            }
            $pendingSpace = false;
            $normalized .= $character;
        }

        return trim($normalized);
    }

    private function normalizeCharacterSetClauses(string $definition): string
    {
        $length = strlen($definition);
        $normalized = '';
        $quote = null;

        for ($index = 0; $index < $length; $index++) {
            $character = $definition[$index];
            if ($quote !== null) {
                $normalized .= $character;
                if ($quote !== '`' && $character === '\\' && $index + 1 < $length) {
                    $normalized .= $definition[++$index];
                    continue;
                }
                if ($character === $quote) {
                    if ($index + 1 < $length && $definition[$index + 1] === $quote) {
                        $normalized .= $definition[++$index];
                        continue;
                    }
                    $quote = null;
                }
                continue;
            }

            if ($character === "'" || $character === '"' || $character === '`') {
                $quote = $character;
                $normalized .= $character;
                continue;
            }
            if (preg_match('/\\G(?:DEFAULT\\s+)?(?:CHARSET|CHARACTER\\s+SET)\\s*=?\\s*[A-Za-z0-9_]+/i', $definition, $match, 0, $index) === 1) {
                $normalized .= '<CHARACTER_SET_CLAUSE>';
                $index += strlen($match[0]) - 1;
                continue;
            }
            if (preg_match('/\\GCOLLATE\\s*=?\\s*[A-Za-z0-9_]+/i', $definition, $match, 0, $index) === 1) {
                $normalized .= '<COLLATION_CLAUSE>';
                $index += strlen($match[0]) - 1;
                continue;
            }

            $normalized .= $character;
        }

        return $normalized;
    }

    /** @return list<array{value:string,type:string,keyword:?string}> */
    private function tableDefinitionTokens(string $definition): array
    {
        $pattern = <<<'PATTERN'
/`(?:``|[^`])*`|'(?:''|\\.|[^'])*'|"(?:""|\\.|[^"])*"|[A-Za-z_][A-Za-z0-9_$]*|\d+(?:\.\d+)?|[^\s]/s
PATTERN;
        preg_match_all($pattern, $definition, $matches);

        $keywords = [
            'AUTO_INCREMENT', 'CHARACTER', 'CHARSET', 'CHECK', 'COLLATE', 'COMMENT', 'CONSTRAINT',
            'DEFAULT', 'DELETE', 'ENGINE', 'FOREIGN', 'GENERATED', 'INDEX', 'KEY', 'NOT', 'NULL',
            'ON', 'PRIMARY', 'REFERENCES', 'ROW_FORMAT', 'UNIQUE', 'UPDATE',
        ];
        $tokens = [];
        foreach ($matches[0] as $value) {
            $firstCharacter = $value[0];
            $keyword = strtoupper($value);
            $tokens[] = [
                'value' => $value,
                'type' => $firstCharacter === '`' ? 'quoted_identifier'
                    : (($firstCharacter === "'" || $firstCharacter === '"') ? 'string_literal'
                        : (ctype_digit($firstCharacter) ? 'number'
                            : (preg_match('/^[A-Za-z_]/', $value) === 1 ? 'word' : 'symbol'))),
                'keyword' => in_array($keyword, $keywords, true) ? strtolower($keyword) : null,
            ];
        }

        return $tokens;
    }

    private function tableDefinitionDifferenceSignature(string $source, string $target): string
    {
        if ($this->normalizeCharacterSetClauses($source) === $this->normalizeCharacterSetClauses($target)) {
            return 'character_set_or_collation_clause';
        }

        $sourceTokens = $this->tableDefinitionTokens($source);
        $targetTokens = $this->tableDefinitionTokens($target);
        $commonLength = min(count($sourceTokens), count($targetTokens));
        $offset = 0;
        while ($offset < $commonLength && $sourceTokens[$offset]['value'] === $targetTokens[$offset]['value']) {
            $offset++;
        }
        $sourceToken = $sourceTokens[$offset] ?? null;
        $targetToken = $targetTokens[$offset] ?? null;
        $sourceKeyword = $sourceToken['keyword'] ?? null;
        $targetKeyword = $targetToken['keyword'] ?? null;
        $sourceType = $sourceKeyword !== null ? 'keyword_' . $sourceKeyword : ($sourceToken['type'] ?? 'end');
        $targetType = $targetKeyword !== null ? 'keyword_' . $targetKeyword : ($targetToken['type'] ?? 'end');

        return 'token_' . $sourceType . '_to_' . $targetType;
    }

    /** @return list<string> */
    private function repositoryMigrationVersions(): array
    {
        $files = glob($this->root . DIRECTORY_SEPARATOR . 'db' . DIRECTORY_SEPARATOR . 'migrations' . DIRECTORY_SEPARATOR . '*.php') ?: [];
        $versions = [];
        foreach ($files as $file) {
            if (preg_match('/^(\d{14})_[A-Za-z0-9_-]+\.php$/D', basename($file), $match) === 1) {
                $versions[] = $match[1];
            }
        }
        sort($versions, SORT_STRING);
        if ($versions === []) {
            throw new RuntimeException('Daftar migration repository tidak tersedia.');
        }

        return $versions;
    }

    /** @return list<array{version:string,migration_name:?string,start_time:?string,end_time:?string,breakpoint:int}> */
    private function migrationHistory(string $source): array
    {
        $statement = $this->connection->query(
            'SELECT version,migration_name,start_time,end_time,breakpoint FROM ' . $this->quoteIdentifier($source) . '.phinxlog ORDER BY version'
        );
        $rows = $statement->fetchAll(PDO::FETCH_ASSOC);
        return array_map(static fn (array $row): array => [
            'version' => (string) $row['version'],
            'migration_name' => isset($row['migration_name']) ? (string) $row['migration_name'] : null,
            'start_time' => isset($row['start_time']) ? (string) $row['start_time'] : null,
            'end_time' => isset($row['end_time']) ? (string) $row['end_time'] : null,
            'breakpoint' => (int) $row['breakpoint'],
        ], $rows);
    }

    /** @param list<string> $tableNames */
    private function assertForeignKeysAreLocal(string $source, array $tableNames): void
    {
        $statement = $this->connection->prepare(
            'SELECT TABLE_NAME,REFERENCED_TABLE_SCHEMA,REFERENCED_TABLE_NAME
             FROM information_schema.KEY_COLUMN_USAGE
             WHERE CONSTRAINT_SCHEMA=? AND REFERENCED_TABLE_NAME IS NOT NULL'
        );
        $statement->execute([$source]);
        foreach ($statement->fetchAll(PDO::FETCH_ASSOC) as $row) {
            if ($row['REFERENCED_TABLE_SCHEMA'] !== $source || !in_array((string) $row['REFERENCED_TABLE_NAME'], $tableNames, true)) {
                throw new RuntimeException('Schema sumber memiliki foreign key di luar schema; bootstrap ditolak.');
            }
        }
    }

    /** @return list<string> */
    private function requiredRouterRoleCodes(): array
    {
        $routesPath = $this->root . DIRECTORY_SEPARATOR . 'router' . DIRECTORY_SEPARATOR . 'routes.php';
        $permissionsPath = $this->root . DIRECTORY_SEPARATOR . 'router' . DIRECTORY_SEPARATOR . 'permissions.php';
        if (!is_file($routesPath) || !is_file($permissionsPath)) {
            throw new RuntimeException('Registry authorization tidak tersedia untuk migration target.');
        }

        $routes = (new RouteRegistry(require $routesPath))->all();
        $permissions = require $permissionsPath;
        $codes = ['super_admin', 'cooperative_admin'];
        foreach ($routes as $route) {
            array_push($codes, ...($route['default_role_codes'] ?? []));
        }
        foreach ($permissions as $permission) {
            $roleCodes = $permission['default_role_codes'] ?? [];
            if (!is_array($roleCodes)) {
                throw new RuntimeException('Default role pada registry authorization tidak valid.');
            }
            array_push($codes, ...$roleCodes);
        }

        return array_values(array_unique(array_map('strval', $codes)));
    }

    /** @return list<string> */
    private function requiredProvisioningRoleCodes(): array
    {
        return array_values(array_unique(array_map(
            'strval',
            array_merge(
                $this->requiredRouterRoleCodes(),
                Payroll28BProvisioningPolicy::fixtureContract()['roles']
            )
        )));
    }

    private function schemaExists(string $schema): bool
    {
        return (int) $this->fetchValue('SELECT COUNT(*) FROM information_schema.SCHEMATA WHERE SCHEMA_NAME=?', [$schema]) > 0;
    }

    /** @return list<array<string, mixed>> */
    private function foreignKeyMetadata(string $schema): array
    {
        $statement = $this->connection->prepare(
            'SELECT k.TABLE_NAME,k.CONSTRAINT_NAME,k.COLUMN_NAME,k.ORDINAL_POSITION,
                    k.REFERENCED_TABLE_NAME,k.REFERENCED_COLUMN_NAME,
                    r.UPDATE_RULE,r.DELETE_RULE
             FROM information_schema.KEY_COLUMN_USAGE k
             JOIN information_schema.REFERENTIAL_CONSTRAINTS r
               ON r.CONSTRAINT_SCHEMA=k.CONSTRAINT_SCHEMA AND r.TABLE_NAME=k.TABLE_NAME AND r.CONSTRAINT_NAME=k.CONSTRAINT_NAME
             WHERE k.CONSTRAINT_SCHEMA=? AND k.REFERENCED_TABLE_NAME IS NOT NULL
             ORDER BY k.TABLE_NAME,k.CONSTRAINT_NAME,k.ORDINAL_POSITION'
        );
        $statement->execute([$schema]);
        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    /** @return list<array<string, mixed>> */
    private function checkConstraintMetadata(string $schema): array
    {
        $statement = $this->connection->prepare(
            'SELECT t.TABLE_NAME,t.CONSTRAINT_NAME,c.CHECK_CLAUSE,t.ENFORCED
             FROM information_schema.TABLE_CONSTRAINTS t
             JOIN information_schema.CHECK_CONSTRAINTS c
               ON c.CONSTRAINT_SCHEMA=t.CONSTRAINT_SCHEMA AND c.CONSTRAINT_NAME=t.CONSTRAINT_NAME
             WHERE t.CONSTRAINT_SCHEMA=? AND t.CONSTRAINT_TYPE=?
             ORDER BY t.TABLE_NAME,t.CONSTRAINT_NAME'
        );
        $statement->execute([$schema, 'CHECK']);
        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    private function createTargetSchema(string $target, int $tableCount, string $sourceSchemaFingerprint): void
    {
        $metadata = $this->sourceMetadata();
        $source = $this->config['name'];
        $sourceFingerprint = $this->physicalSchemaFingerprint($source);
        if (count($metadata['tables']) !== $tableCount
            || $metadata['schema_fingerprint'] !== $sourceSchemaFingerprint
            || $sourceFingerprint !== $sourceSchemaFingerprint) {
            throw new RuntimeException('Metadata schema berubah setelah preflight; target tidak dibuat.');
        }

        $this->connection->exec(
            'CREATE DATABASE ' . $this->quoteIdentifier($target)
            . ' CHARACTER SET ' . $metadata['charset'] . ' COLLATE ' . $metadata['collation']
        );

        $previousForeignKeyChecks = (int) $this->fetchValue('SELECT @@SESSION.foreign_key_checks');
        $this->connection->exec('SET SESSION foreign_key_checks=0');
        try {
            $this->connection->exec('USE ' . $this->quoteIdentifier($target));
            foreach ($metadata['tables'] as $table) {
                $statement = $this->connection->query(
                    'SHOW CREATE TABLE ' . $this->quoteIdentifier($source) . '.' . $this->quoteIdentifier($table)
                );
                $definition = $statement->fetch(PDO::FETCH_NUM);
                if (!is_array($definition) || ($definition[0] ?? null) !== $table
                    || !isset($definition[1]) || !is_string($definition[1]) || $definition[1] === '') {
                    throw new RuntimeException('Definisi tabel sumber tidak tersedia untuk clone schema target.');
                }
                $cloneDefinition = Payroll28BProvisioningPolicy::normalizeCreateTableDefinition($definition[1]);
                $this->connection->exec($cloneDefinition);
            }
        } finally {
            $this->connection->exec('SET SESSION foreign_key_checks=' . ($previousForeignKeyChecks === 0 ? '0' : '1'));
            $this->connection->exec('USE ' . $this->quoteIdentifier($source));
        }

        $this->assertSchemaOnlyTarget($target, $tableCount);
        $sourceCloneFingerprintComponents = [];
        $sourceCloneTableDefinitionFingerprints = [];
        $sourceCloneTableDefinitions = [];
        $sourceCloneFingerprint = $this->physicalSchemaFingerprint(
            $source,
            $sourceCloneFingerprintComponents,
            $sourceCloneTableDefinitionFingerprints,
            $sourceCloneTableDefinitions,
            true
        );
        $targetCloneFingerprintComponents = [];
        $targetCloneTableDefinitionFingerprints = [];
        $targetCloneTableDefinitions = [];
        $targetCloneFingerprint = $this->physicalSchemaFingerprint(
            $target,
            $targetCloneFingerprintComponents,
            $targetCloneTableDefinitionFingerprints,
            $targetCloneTableDefinitions,
            true
        );
        if ($this->ciMode && getenv('GITHUB_ACTIONS') === 'true'
            && !hash_equals($sourceCloneFingerprint, $targetCloneFingerprint)) {
            $differentComponents = array_keys(array_diff_assoc($targetCloneFingerprintComponents, $sourceCloneFingerprintComponents));
            sort($differentComponents, SORT_STRING);
            $differenceSignatures = [];
            foreach ($metadata['tables'] as $table) {
                if (($sourceCloneTableDefinitionFingerprints[$table] ?? null) !== ($targetCloneTableDefinitionFingerprints[$table] ?? null)) {
                    $signature = $this->tableDefinitionDifferenceSignature(
                        $sourceCloneTableDefinitions[$table] ?? '',
                        $targetCloneTableDefinitions[$table] ?? ''
                    );
                    $differenceSignatures[$signature] = ($differenceSignatures[$signature] ?? 0) + 1;
                }
            }
            ksort($differenceSignatures, SORT_STRING);
            $signatureCounts = [];
            foreach ($differenceSignatures as $signature => $count) {
                $signatureCounts[] = $signature . ':' . $count;
            }
            fwrite(STDERR, 'Payroll UAT CI clone fingerprint components differ: ' . implode(',', $differentComponents)
                . '; definition token signatures=' . implode(',', $signatureCounts) . PHP_EOL);
        }
        if (!hash_equals($targetCloneFingerprint, $sourceCloneFingerprint)) {
            throw new RuntimeException('Fingerprint fisik schema target berbeda dari baseline; target ditahan.');
        }
    }

    private function assertSchemaOnlyTarget(string $target, int $expectedTableCount): void
    {
        $tableCount = (int) $this->fetchValue(
            'SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA=? AND TABLE_TYPE=?',
            [$target, 'BASE TABLE']
        );
        if ($tableCount !== $expectedTableCount) {
            throw new RuntimeException('Jumlah tabel schema target tidak cocok dengan metadata sumber.');
        }

        foreach ($this->sourceMetadata()['tables'] as $table) {
            $count = (int) $this->fetchValue(
                'SELECT COUNT(*) FROM ' . $this->quoteIdentifier($target) . '.' . $this->quoteIdentifier($table)
            );
            if ($table === 'phinxlog') {
                continue;
            }
            if ($count !== 0) {
                throw new RuntimeException('Schema target tidak kosong setelah clone struktur; target ditahan.');
            }
        }
    }

    private function copyMigrationHistory(string $target): void
    {
        $columns = ['version', 'migration_name', 'start_time', 'end_time', 'breakpoint'];
        $quoted = implode(',', array_map($this->quoteIdentifier(...), $columns));
        $this->connection->exec(
            'INSERT INTO ' . $this->quoteIdentifier($target) . '.phinxlog (' . $quoted . ') SELECT ' . $quoted
            . ' FROM ' . $this->quoteIdentifier($this->config['name']) . '.phinxlog ORDER BY version'
        );
    }

    private function seedRoleCatalog(string $target): void
    {
        $connection = $this->targetConnection($target);
        $insert = $connection->prepare(
            'INSERT INTO hr_roles (code,name,workspace,is_system,is_active,deleted_at) VALUES (?,?,?,?,1,NULL)'
        );
        foreach ($this->requiredProvisioningRoleCodes() as $code) {
            $definition = self::ROLE_CATALOG[$code] ?? null;
            if (!is_array($definition)) {
                throw new RuntimeException('Registry role berubah setelah preflight; target tidak dapat dimigrasi.');
            }
            $insert->execute([$code, $definition['name'], $definition['workspace'], $definition['system']]);
        }
    }

    private function runPendingMigrations(string $target): void
    {
        $environment = $this->childEnvironment($target, true);
        $command = [
            PHP_BINARY,
            $this->root . DIRECTORY_SEPARATOR . 'vendor' . DIRECTORY_SEPARATOR . 'bin' . DIRECTORY_SEPARATOR . 'phinx',
            'migrate',
            '-c',
            $this->root . DIRECTORY_SEPARATOR . 'phinx.php',
            '-e',
            'development',
            '--no-interaction',
        ];
        $pipes = [];
        $process = proc_open(
            $command,
            [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']],
            $pipes,
            $this->root,
            $environment
        );
        if (!is_resource($process)) {
            throw new RuntimeException('Phinx migration runner tidak dapat dimulai.');
        }
        fclose($pipes[0]);
        $stdout = stream_get_contents($pipes[1]);
        $stderr = stream_get_contents($pipes[2]);
        fclose($pipes[1]);
        fclose($pipes[2]);
        $exitCode = proc_close($process);
        if ($exitCode !== 0) {
            $summary = Payroll28BMigrationFailureSummary::fromProcessOutput(
                is_string($stdout) ? $stdout : '',
                is_string($stderr) ? $stderr : '',
                $exitCode
            );
            unset($stdout, $stderr);
            throw new RuntimeException(
                'Migration catch-up gagal pada target (' . $summary . '). Schema tidak dihapus; gunakan target baru setelah diagnosis.'
            );
        }
        unset($stdout, $stderr);
    }

    private function assertTargetMigrationVersion(string $target): void
    {
        $targetVersions = array_map('strval', $this->fetchColumn(
            'SELECT version FROM ' . $this->quoteIdentifier($target) . '.phinxlog ORDER BY version'
        ));
        $repositoryVersions = $this->repositoryMigrationVersions();
        $version = (string) $this->fetchValue(
            'SELECT MAX(version) FROM ' . $this->quoteIdentifier($target) . '.phinxlog'
        );
        $targetFingerprint = $this->physicalSchemaFingerprint($target);
        if ($this->ciMode && getenv('GITHUB_ACTIONS') === 'true'
            && !hash_equals(Payroll28BProvisioningPolicy::EXPECTED_CI_TARGET_SCHEMA_FINGERPRINT, $targetFingerprint)) {
            fwrite(STDERR, 'Payroll UAT CI migrated target schema fingerprint mismatch: ' . $targetFingerprint . PHP_EOL);
        }
        Payroll28BProvisioningPolicy::validatePhysicalSchemaFingerprint($targetFingerprint, $this->ciMode, true);
        $expectedFingerprint = $this->ciMode
            ? Payroll28BProvisioningPolicy::EXPECTED_CI_TARGET_SCHEMA_FINGERPRINT
            : Payroll28BProvisioningPolicy::EXPECTED_TARGET_SCHEMA_FINGERPRINT;
        if ($version !== Payroll28BProvisioningPolicy::EXPECTED_MIGRATION_VERSION
            || $targetVersions !== $repositoryVersions
            || !hash_equals($expectedFingerprint, $targetFingerprint)) {
            throw new RuntimeException('Versi schema target setelah migration catch-up tidak cocok.');
        }
    }

    /** @param array{admin_login:string,admin_password:string,bendahara_login:string,bendahara_password:string,employee_password?:string} $credentials
     * @return array{period_id:int,employee_id:int,component_id:int,create_amount:string,edit_amount:string}
     */
    private function seedFixture(PDO $connection, array $credentials): array
    {
        $connection->beginTransaction();
        try {
            $adminId = $this->createAccount($connection, $credentials['admin_login'], 'UAT 28B Admin', 'Admin', $credentials['admin_password']);
            $bendaharaId = $this->createAccount($connection, $credentials['bendahara_login'], 'UAT 28B Bendahara', 'Karyawan', $credentials['bendahara_password']);
            $employeePassword = $credentials['employee_password'] ?? bin2hex(random_bytes(32));
            $employeeAccountId = $this->createAccount($connection, 'UAT-EMP-EMPLOYEE', 'UAT 28B Employee', 'Karyawan', $employeePassword);

            $this->addAccountRole($connection, $adminId, 'super_admin', $adminId);
            $this->addAccountRole($connection, $bendaharaId, 'bendahara', $adminId);
            $this->addAccountRole($connection, $bendaharaId, 'employee', $adminId);
            $this->addAccountRole($connection, $employeeAccountId, 'employee', $adminId);
            $this->addSuperAdminWhitelist($connection, $adminId, $credentials['admin_login']);
            $this->assertBendaharaPermissionGrant($connection);

            $employee = $connection->prepare(
                'INSERT INTO hr_employees (idAnggota,employee_number,employment_status,join_date,ptkp_status)
                 VALUES (?,?,?,?,?)'
            );
            $employee->execute([$employeeAccountId, 'UAT-EMP-EMPLOYEE', 'active', '2026-01-01', '0']);
            $employeeId = (int) $connection->lastInsertId();

            $this->seedPayrollComponents($connection);
            // Keep the synthetic payroll period stable across runs and independent of today's date.
            $periodStart = '2026-08-01';
            $periodEnd = (new DateTimeImmutable($periodStart))->modify('last day of this month')->format('Y-m-d');
            $paymentDate = (new DateTimeImmutable($periodEnd))->modify('+5 days')->format('Y-m-d');
            $policyId = $this->seedDraftPolicy($connection, $periodStart);
            $periodId = $this->seedPayrollPeriod($connection, $policyId, $periodStart, $periodEnd, $paymentDate);
            $createAmount = (string) random_int(1000, 9999);
            $editAmount = (string) random_int(10000, 19999);
            $componentId = $this->seedEmployeeCompensations($connection, $employeeId, $periodStart);
            $this->seedGlobalStatuses($connection);
            $this->seedSyntheticPayrollSources($connection, $employeeId, $adminId, $periodStart, $periodEnd);
            $this->seedSavedCompensationSnapshot($connection, $employeeId, $periodId, $periodStart, $periodEnd, $policyId);

            $connection->commit();
            unset($credentials['admin_password'], $credentials['bendahara_password'], $credentials['employee_password']);

            return [
                'period_id' => $periodId,
                'employee_id' => $employeeId,
                'component_id' => $componentId,
                'create_amount' => $createAmount,
                'edit_amount' => $editAmount,
            ];
        } catch (Throwable $exception) {
            if ($connection->inTransaction()) {
                $connection->rollBack();
            }
            throw $exception;
        }
    }

    private function createAccount(PDO $connection, string $workerNumber, string $displayName, string $level, string $password): int
    {
        $insert = $connection->prepare(
            'INSERT INTO anggota (noAnggota,nama,email,nomorPekerja,password,level,login_status,created_at,updated_at)
             VALUES (NULL,?,?,?,?,?,\'active\',CURRENT_TIMESTAMP,CURRENT_TIMESTAMP)'
        );
        $email = strtolower(str_replace('-', '.', $workerNumber)) . '@example.invalid';
        $insert->execute([$displayName, $email, $workerNumber, password_hash($password, PASSWORD_DEFAULT), $level]);
        $accountId = (int) $connection->lastInsertId();
        $verification = $connection->prepare(
            'INSERT INTO verifikasi (idAnggota,oleh,created_at,updated_at) VALUES (?,?,CURRENT_TIMESTAMP,CURRENT_TIMESTAMP)'
        );
        $verification->execute([$accountId, $accountId]);

        return $accountId;
    }

    private function addAccountRole(PDO $connection, int $accountId, string $roleCode, int $assignerId): void
    {
        $statement = $connection->prepare(
            'INSERT INTO hr_account_roles (idAnggota,role_id,effective_from,effective_until,assigned_by)
             SELECT ?,id,CURRENT_DATE(),NULL,? FROM hr_roles WHERE code=? AND is_active=1 AND deleted_at IS NULL'
        );
        $statement->execute([$accountId, $assignerId, $roleCode]);
        if ($statement->rowCount() !== 1) {
            throw new RuntimeException('Role fixture tidak dapat diberikan pada target.');
        }
    }

    private function seedFixturePermissions(PDO $connection): void
    {
        $contract = Payroll28BProvisioningPolicy::fixtureContract();
        $permission = $connection->prepare('INSERT IGNORE INTO hr_permissions (code,name) VALUES (?,?)');
        foreach ($contract['permissions'] as $code => $name) {
            $permission->execute([$code, $name]);
        }

        $grant = $connection->prepare(
            'INSERT IGNORE INTO hr_role_permissions (role_id,permission_id)
             SELECT r.id,p.id FROM hr_roles r CROSS JOIN hr_permissions p
             WHERE r.code=? AND p.code=?'
        );
        foreach ($contract['role_permission_codes'] as $roleCode => $permissionCodes) {
            foreach ($permissionCodes as $permissionCode) {
                $grant->execute([$roleCode, $permissionCode]);
            }
        }
    }

    private function addSuperAdminWhitelist(PDO $connection, int $adminId, string $workerNumber): void
    {
        $statement = $connection->prepare(
            'INSERT INTO hr_superadmin_whitelist (nomorPekerja,idAnggota,is_active,created_by,created_at)
             VALUES (?,?,1,?,CURRENT_TIMESTAMP)'
        );
        $statement->execute([$workerNumber, $adminId, $adminId]);
    }

    private function assertBendaharaPermissionGrant(PDO $connection): void
    {
        $permissions = Payroll28BProvisioningPolicy::fixtureContract()['role_permission_codes']['bendahara'];
        foreach ($permissions as $permission) {
            $statement = $connection->prepare(
                'SELECT COUNT(*) FROM hr_role_permissions rp
                 JOIN hr_roles r ON r.id=rp.role_id JOIN hr_permissions p ON p.id=rp.permission_id
                 WHERE r.code=? AND r.is_active=1 AND r.deleted_at IS NULL AND p.code=? AND p.is_active=1'
            );
            $statement->execute(['bendahara', $permission]);
            if ((int) $statement->fetchColumn() !== 1) {
                throw new RuntimeException('Grant role Bendahara tidak lengkap untuk UAT 28B.');
            }
        }
    }

    private function seedPayrollComponents(PDO $connection): void
    {
        $components = [
            ['base_salary', 'Gaji Pokok', 'base_salary', 'employee_amount', 'monthly', 'earning', 1, 1, 'protected_base_salary', 'paid_minutes', null],
            ['position_allowance', 'Tunjangan Jabatan', 'position_allowance', 'employee_amount', 'component', 'earning', 1, 1, 'protected_position_allowance', null, 'base_salary'],
            ['attendance_allowance', 'Tunjangan Kehadiran', 'attendance_allowance', 'employee_amount', 'daily', 'earning', 1, 1, 'protected_attendance_allowance', 'validated_attendance_days', null],
            ['overtime_rate', 'Tarif Lembur', 'overtime', 'employee_amount', 'hourly', 'earning', 1, 0, 'protected_overtime_rate', 'approved_overtime_hours_previous_month', null],
            ['uat_28b_extra', 'UAT 28B Component', 'other', 'employee_amount', 'monthly', 'earning', 0, 1, 'fixed_monthly', null, null],
        ];
        $insert = $connection->prepare(
            'INSERT INTO hr_salary_components
                (code,name,category,assignment_mode,calculation_basis,type,taxable,include_in_gross_up,is_fixed,default_amount,active,is_system_default,deleted_at,formula_type,quantity_source_code,base_component_code)
             VALUES (?,?,?,?,?,?,?,?,?,0,1,?,NULL,?,?,?)'
        );
        $insertVersion = $connection->prepare(
            'INSERT INTO hr_salary_component_changes
                (proposal_type,component_id,component_code,employee_id,version_no,effective_from,before_payload,payload,source_proposal_id,status,requested_by,workflow_request_id,idempotency_key,idempotency_hash,decided_by,decided_at)
             VALUES (?,?,?,NULL,1,?,NULL,?,NULL,?,0,NULL,NULL,NULL,0,?)'
        );
        foreach ($components as [$code, $name, $category, $assignmentMode, $basis, $type, $taxable, $fixed, $formula, $quantitySource, $baseCode]) {
            $isSystemDefault = in_array($code, Payroll28BProvisioningPolicy::requiredPayrollComponents(), true) ? 1 : 0;
            $insert->execute([$code, $name, $category, $assignmentMode, $basis, $type, $taxable, 0, $fixed, $isSystemDefault, $formula, $quantitySource, $baseCode]);
            $componentId = (int) $connection->lastInsertId();
            $versionPayload = json_encode([
                'code' => $code,
                'name' => $name,
                'category' => $category,
                'assignment_mode' => $assignmentMode,
                'calculation_basis' => $basis,
                'type' => $type,
                'taxable' => $taxable,
                'include_in_gross_up' => 0,
                'is_fixed' => $fixed,
                'default_amount' => '0.00',
                'active' => 1,
                'deleted_at' => null,
                'formula_type' => $formula,
                'quantity_source_code' => $quantitySource,
                'base_component_code' => $baseCode,
            ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
            $insertVersion->execute([
                'catalog_version',
                $componentId,
                $code,
                '1900-01-01',
                $versionPayload,
                'approved',
                '1900-01-01 00:00:00',
            ]);
        }
    }

    private function seedDraftPolicy(PDO $connection, string $periodStart): int
    {
        $config = json_encode([
            'production_enabled' => false,
            'finalization_enabled' => false,
            'bpjs' => ['enabled' => false],
            'pph21' => ['enabled' => false],
        ], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
        $insert = $connection->prepare(
            'INSERT INTO hr_payroll_policies (code,version,effective_from,config) VALUES (?,?,?,?)'
        );
        $insert->execute(['draft-default', 1, $periodStart, $config]);

        return (int) $connection->lastInsertId();
    }

    private function seedPayrollPeriod(PDO $connection, int $policyId, string $start, string $end, string $payment): int
    {
        $insert = $connection->prepare(
            'INSERT INTO hr_payroll_periods (code,start_date,end_date,attendance_cutoff,payment_date,status,policy_id,version)
             VALUES (?,?,?,?,?,?,?,?)'
        );
        $insert->execute(['UAT-28B-PAYROLL-' . str_replace('-', '', substr($start, 0, 7)), $start, $end, $end, $payment, 'draft', $policyId, 1]);

        return (int) $connection->lastInsertId();
    }

    private function seedEmployeeCompensations(PDO $connection, int $employeeId, string $start): int
    {
        $amounts = [
            'base_salary' => $this->syntheticMoney(),
            'position_allowance' => $this->syntheticMoney(),
            'attendance_allowance' => $this->syntheticMoney(),
            'overtime_rate' => $this->syntheticMoney(),
        ];
        $componentIds = [];
        $find = $connection->prepare('SELECT id FROM hr_salary_components WHERE code=? AND deleted_at IS NULL LIMIT 1');
        $assignment = $connection->prepare(
            'INSERT INTO hr_employee_compensations
                (employee_id,component_id,amount,formula_key,effective_from,effective_until,status,treatment)
             VALUES (?,?,?,?,?,NULL,?,?)'
        );
        foreach ($amounts as $code => $amount) {
            $find->execute([$code]);
            $componentId = (int) $find->fetchColumn();
            if ($componentId < 1) {
                throw new RuntimeException('Komponen payroll wajib tidak ditemukan pada target.');
            }
            $assignment->execute([$employeeId, $componentId, $amount, null, $start, 'active', 'employee_earning']);
            $componentIds[$code] = $componentId;
        }

        $find->execute(['uat_28b_extra']);
        $unassignedComponentId = (int) $find->fetchColumn();
        if ($unassignedComponentId < 1 || $unassignedComponentId === ($componentIds['position_allowance'] ?? 0)) {
            throw new RuntimeException('Komponen assignment test tidak dapat diverifikasi.');
        }

        return $unassignedComponentId;
    }

    private function syntheticMoney(): string
    {
        return number_format((float) random_int(1000, 999999), 2, '.', '');
    }

    private function seedGlobalStatuses(PDO $connection): void
    {
        $insert = $connection->prepare(
            'INSERT INTO hr_salary_component_global_statuses (component_id,is_enabled,effective_from,actor_id)
             SELECT id,1,?,0 FROM hr_salary_components WHERE code=?'
        );
        foreach (Payroll28BProvisioningPolicy::requiredPayrollComponents() as $code) {
            $insert->execute(['1900-01-01', $code]);
            if ($insert->rowCount() !== 1) {
                throw new RuntimeException('Status global komponen payroll tidak dapat dibuat.');
            }
        }
    }

    private function seedSyntheticPayrollSources(PDO $connection, int $employeeId, int $adminId, string $periodStart, string $periodEnd): void
    {
        $attendanceDate = $this->firstWeekday($periodStart);
        $attendance = $connection->prepare(
            'INSERT INTO hr_attendances (employee_id,work_date,work_minutes,effective_work_minutes,status)
             VALUES (?,?,?,?,?)'
        );
        $attendance->execute([$employeeId, $attendanceDate, 480, 480, 'present']);
        $attendanceId = (int) $connection->lastInsertId();
        $reviewAt = $periodStart . ' 01:00:00';
        $review = $connection->prepare(
            'INSERT INTO hr_attendance_reviews (attendance_id,validity_status,reviewed_by,reviewed_at)
             VALUES (?,?,?,?)'
        );
        $review->execute([$attendanceId, 'accepted', $adminId, $reviewAt]);

        $overtimeDate = $this->firstWeekday(
            (new DateTimeImmutable($periodStart))->modify('first day of previous month')->format('Y-m-d')
        );
        $overtimeStart = $overtimeDate . ' 17:00:00';
        $overtimeEnd = $overtimeDate . ' 18:00:00';
        $approvedAt = $periodStart . ' 02:00:00';
        $request = $connection->prepare(
            'INSERT INTO hr_overtime_requests
                (request_number,employee_id,work_date,planned_start,planned_end,actual_minutes,reason,status,submitted_at,approved_at)
             VALUES (?,?,?,?,?,?,?,?,?,?)'
        );
        $request->execute([
            'UAT-28B-OT-' . str_replace('-', '', $overtimeDate),
            $employeeId,
            $overtimeDate,
            $overtimeStart,
            $overtimeEnd,
            60,
            'Synthetic approved source for payroll UAT',
            'approved',
            $overtimeDate . ' 16:00:00',
            $approvedAt,
        ]);
        $overtimeId = (int) $connection->lastInsertId();
        $calculation = $connection->prepare(
            'INSERT INTO hr_overtime_calculations (overtime_id,rule_snapshot,eligible_minutes,calculated_at,calculation_version)
             VALUES (?,?,?,?,?)'
        );
        $calculation->execute([
            $overtimeId,
            json_encode(['fixture' => 'synthetic', 'version' => 'uat-28b-v1'], JSON_THROW_ON_ERROR),
            60,
            $approvedAt,
            'uat-28b-v1',
        ]);

        if ($attendanceId < 1 || $overtimeId < 1 || $reviewAt > $periodEnd . ' 23:59:59' || $approvedAt > $periodEnd . ' 23:59:59') {
            throw new RuntimeException('Sumber kuantitas payroll sintetis tidak memenuhi periode fixture.');
        }
    }

    private function firstWeekday(string $date): string
    {
        $candidate = new DateTimeImmutable($date);
        while ((int) $candidate->format('N') > 5) {
            $candidate = $candidate->modify('+1 day');
        }

        return $candidate->format('Y-m-d');
    }

    private function seedSavedCompensationSnapshot(PDO $connection, int $employeeId, int $periodId, string $periodStart, string $periodEnd, int $policyId): void
    {
        $assignments = $connection->prepare(
            'SELECT ec.id assignment_id,ec.employee_id,ec.component_id,ec.component_version_id,
                    ec.level_id,ec.amount,ec.formula_key,ec.treatment,ec.effective_from,ec.effective_until,ec.status,
                    c.code component_code,c.name component_name,c.category,c.type,c.taxable,c.include_in_gross_up,
                    c.calculation_basis,c.formula_type,c.quantity_source_code,c.base_component_code,c.is_fixed,
                    l.level_code,l.level_name
             FROM hr_employee_compensations ec JOIN hr_salary_components c ON c.id=ec.component_id
             LEFT JOIN hr_salary_component_levels l ON l.id=ec.level_id
             WHERE ec.employee_id=? AND ec.status=? ORDER BY c.code'
        );
        $assignments->execute([$employeeId, 'active']);
        $globalRows = $connection->query(
            'SELECT c.code,s.is_enabled,s.effective_from,s.actor_id,s.created_at
             FROM hr_salary_component_global_statuses s JOIN hr_salary_components c ON c.id=s.component_id
             WHERE s.effective_from<= ' . $connection->quote($periodEnd) . '
             ORDER BY s.effective_from DESC,s.id DESC'
        )->fetchAll(PDO::FETCH_ASSOC);
        $statuses = [];
        foreach ($globalRows as $row) {
            $code = (string) $row['code'];
            if (isset($statuses[$code])) {
                continue;
            }
            $statuses[$code] = [
                'is_enabled' => (bool) $row['is_enabled'],
                'effective_from' => (string) $row['effective_from'],
                'actor_id' => (int) $row['actor_id'],
                'created_at' => (string) $row['created_at'],
            ];
        }

        $resolved = (new EffectiveCompensationResolver())->resolve(
            (object) ['id' => $employeeId, 'ptkp_status' => '0'],
            array_map(static fn (array $row): object => (object) $row, $assignments->fetchAll(PDO::FETCH_ASSOC)),
            $periodStart,
            $periodEnd,
            $statuses
        );
        if (!$resolved['is_complete'] || !in_array('position_allowance', array_column($resolved['items'], 'component_code'), true)) {
            throw new RuntimeException('Snapshot fixture tidak memenuhi komponen payroll wajib.');
        }

        $snapshot = $resolved['snapshot'];
        $snapshot['ptkp_status'] = '0';
        $snapshot['payroll_date'] = $periodStart;
        $snapshot['attendance_minutes'] = 0;
        $snapshot['paid_minutes'] = 0;
        $snapshot['paid_minutes_target'] = 0;
        $snapshot['paid_time_sources'] = [];
        $snapshot['quantity_sources'] = [];
        $snapshot['compensation_items'] = $resolved['items'];
        $snapshot['formula_trace'] = [];
        $snapshot['shortage_base'] = $resolved['shortage_base'];
        $snapshot['policy_id'] = $policyId;
        $snapshot['tax'] = null;
        $payload = json_encode($snapshot, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
        $inputHash = hash('sha256', $payload);

        $payroll = $connection->prepare(
            'INSERT INTO hr_payrolls (period_id,employee_id,gross,deductions,net,status,input_hash,calculated_at)
             VALUES (?,?,?,?,?,?,?,NULL)'
        );
        $payroll->execute([$periodId, $employeeId, 0, 0, 0, 'draft', $inputHash]);
        $payrollId = (int) $connection->lastInsertId();
        $save = $connection->prepare(
            'INSERT INTO hr_payroll_input_snapshots (payroll_id,source,payload,source_hash,captured_at)
             VALUES (?,?,?,?,CURRENT_TIMESTAMP)'
        );
        $save->execute([$payrollId, 'employee_compensation', $payload, $inputHash]);
    }

    private function createFixtureMarker(PDO $connection): void
    {
        $connection->exec(
            'CREATE TABLE hr_uat_fixture_markers (
                id TINYINT UNSIGNED NOT NULL PRIMARY KEY,
                task_code VARCHAR(40) NOT NULL,
                fixture_version VARCHAR(40) NOT NULL,
                source_baseline VARCHAR(14) NOT NULL,
                target_version VARCHAR(14) NOT NULL,
                created_at DATETIME NOT NULL
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
        );
        $insert = $connection->prepare(
            'INSERT INTO hr_uat_fixture_markers (id,task_code,fixture_version,source_baseline,target_version,created_at)
             VALUES (1,?,?,?,?,CURRENT_TIMESTAMP)'
        );
        $insert->execute([
            'PAYROLL-28B',
            Payroll28BProvisioningPolicy::FIXTURE_MARKER,
            Payroll28BProvisioningPolicy::SOURCE_BASELINE_VERSION,
            Payroll28BProvisioningPolicy::EXPECTED_MIGRATION_VERSION,
        ]);
    }

    private function verifyFixture(PDO $connection): void
    {
        $employeeCount = (int) $connection->query('SELECT COUNT(*) FROM hr_employees WHERE deleted_at IS NULL')->fetchColumn();
        $periodCount = (int) $connection->query('SELECT COUNT(*) FROM hr_payroll_periods')->fetchColumn();
        $payrollCount = (int) $connection->query('SELECT COUNT(*) FROM hr_payrolls')->fetchColumn();
        $snapshotCount = (int) $connection->query(
            "SELECT COUNT(*) FROM hr_payroll_input_snapshots s JOIN hr_payrolls p ON p.id=s.payroll_id
             JOIN hr_payroll_periods period ON period.id=p.period_id
             WHERE s.source='employee_compensation' AND period.status='draft'"
        )->fetchColumn();
        if ($employeeCount !== 1 || $periodCount !== 1 || $payrollCount !== 1 || $snapshotCount !== 1) {
            throw new RuntimeException('Jumlah data fixture target tidak sesuai kontrak UAT 28B.');
        }

        $positionEnabled = (int) $connection->query(
            "SELECT COUNT(*) FROM hr_salary_component_global_statuses s
             JOIN hr_salary_components c ON c.id=s.component_id
             WHERE c.code='position_allowance' AND s.is_enabled=1 AND s.effective_from='1900-01-01'"
        )->fetchColumn();
        $unassigned = (int) $connection->query(
            "SELECT COUNT(*) FROM hr_salary_components c
             WHERE c.code='uat_28b_extra' AND c.active=1 AND c.deleted_at IS NULL AND c.is_system_default=0
               AND c.assignment_mode='employee_amount'
               AND NOT EXISTS (SELECT 1 FROM hr_employee_compensations ec WHERE ec.component_id=c.id)"
        )->fetchColumn();
        $snapshotHasPosition = (int) $connection->query(
            "SELECT COUNT(*) FROM hr_payroll_input_snapshots s
             WHERE s.source='employee_compensation' AND JSON_SEARCH(s.payload,'one','position_allowance',NULL,'$.compensation_items[*].component_code') IS NOT NULL"
        )->fetchColumn();
        $bendaharaGrant = (int) $connection->query(
            "SELECT COUNT(DISTINCT p.code) FROM hr_account_roles ar
             JOIN hr_roles r ON r.id=ar.role_id JOIN anggota a ON a.idAnggota=ar.idAnggota
             JOIN hr_role_permissions rp ON rp.role_id=r.id JOIN hr_permissions p ON p.id=rp.permission_id
             WHERE r.code='bendahara' AND a.nomorPekerja='UAT-BENDAHARA'
               AND p.code IN ('hrd.workspace.access','hrd.payroll.component.view','hrd.payroll.component.manage','hrd.payroll.component.assign')"
        )->fetchColumn();
        $adminWhitelistQuery = $connection->prepare(
            'SELECT COUNT(*) FROM hr_superadmin_whitelist w JOIN anggota a ON a.idAnggota=w.idAnggota
             WHERE w.is_active=1 AND a.login_status=? AND LOWER(a.level)=?'
        );
        $adminWhitelistQuery->execute(['active', 'admin']);
        $adminWhitelist = (int) $adminWhitelistQuery->fetchColumn();
        $employeeRole = (int) $connection->query(
            "SELECT COUNT(*) FROM hr_account_roles ar JOIN hr_roles r ON r.id=ar.role_id
             JOIN anggota a ON a.idAnggota=ar.idAnggota WHERE r.code='employee' AND a.nomorPekerja='UAT-EMP-EMPLOYEE'"
        )->fetchColumn();
        $catalogVersions = (int) $connection->query(
            "SELECT COUNT(DISTINCT component_id) FROM hr_salary_component_changes
             WHERE proposal_type='catalog_version' AND status='approved' AND effective_from='1900-01-01'"
        )->fetchColumn();
        $quantitySources = $this->verifyQuantitySources($connection);
        if ($positionEnabled !== 1 || $unassigned !== 1 || $snapshotHasPosition !== 1
            || $bendaharaGrant !== 4 || $adminWhitelist !== 1 || $employeeRole !== 1 || $catalogVersions !== 5 || !$quantitySources) {
            throw new RuntimeException('Role, snapshot, atau komponen fixture target gagal diverifikasi.');
        }

        $markerCount = (int) $connection->query(
            'SELECT COUNT(*) FROM hr_uat_fixture_markers WHERE id=1 AND task_code=' . $connection->quote('PAYROLL-28B')
            . ' AND fixture_version=' . $connection->quote(Payroll28BProvisioningPolicy::FIXTURE_MARKER)
        )->fetchColumn();
        if ($markerCount !== 1) {
            throw new RuntimeException('Marker fixture target tidak cocok.');
        }

        $allowed = [
            'phinxlog', 'hr_roles', 'hr_permissions', 'hr_role_permissions', 'anggota', 'verifikasi',
            'hr_account_roles', 'hr_superadmin_whitelist', 'hr_employees', 'hr_salary_components',
            'hr_salary_component_changes', 'hr_salary_component_global_statuses', 'hr_employee_compensations',
            'hr_payroll_policies', 'hr_payroll_periods', 'hr_payrolls', 'hr_payroll_input_snapshots',
            'hr_attendances', 'hr_attendance_reviews', 'hr_overtime_requests', 'hr_overtime_calculations',
            'hr_leave_types', 'hr_workflow_definitions', 'hr_workflow_steps', 'hr_uat_fixture_markers',
        ];
        foreach ($this->sourceMetadata()['tables'] as $table) {
            if (in_array($table, $allowed, true)) {
                continue;
            }
            $count = (int) $this->fetchValue(
                'SELECT COUNT(*) FROM ' . $this->quoteIdentifier($this->currentTargetSchema($connection)) . '.' . $this->quoteIdentifier($table)
            );
            if ($count !== 0) {
                throw new RuntimeException('Ditemukan baris di luar fixture yang diizinkan pada target.');
            }
        }
    }

    private function verifyApplicationConnection(string $target): void
    {
        $code = 'require ' . var_export($this->root . DIRECTORY_SEPARATOR . 'vendor' . DIRECTORY_SEPARATOR . 'autoload.php', true) . ';'
            . '$db=\\app\\DB::con();$rows=$db->run("SELECT DATABASE() AS current_schema");'
            . 'if(!is_array($rows)||!isset($rows[0]->current_schema)||$rows[0]->current_schema!==' . var_export($target, true) . '){exit(17);}';
        $this->runPhpProcess($code, $target);
    }

    private function verifyQuantitySources(PDO $connection): bool
    {
        $cutoff = "CONCAT(DATE_FORMAT(p.attendance_cutoff,'%Y-%m-%d'),' 23:59:59')";
        $counts = [
            'attendance' => (int) $connection->query(
                "SELECT COUNT(*) FROM hr_attendances a
                 JOIN hr_attendance_reviews r ON r.attendance_id=a.id AND r.validity_status='accepted'
                 JOIN hr_employees e ON e.id=a.employee_id
                 JOIN hr_payroll_periods p ON p.status='draft'
                 WHERE e.employee_number='UAT-EMP-EMPLOYEE'
                   AND a.work_date BETWEEN p.start_date AND p.end_date
                   AND COALESCE(a.effective_work_minutes,a.work_minutes,0)>0
                   AND (r.reviewed_at IS NULL OR r.reviewed_at<=$cutoff)"
            )->fetchColumn(),
            'attendance_rows' => (int) $connection->query('SELECT COUNT(*) FROM hr_attendances')->fetchColumn(),
            'attendance_reviews' => (int) $connection->query('SELECT COUNT(*) FROM hr_attendance_reviews')->fetchColumn(),
            'overtime' => (int) $connection->query(
                "SELECT COUNT(*) FROM hr_overtime_requests o
                 JOIN hr_overtime_calculations c ON c.overtime_id=o.id
                 JOIN hr_employees e ON e.id=o.employee_id
                 JOIN hr_payroll_periods p ON p.status='draft'
                 WHERE e.employee_number='UAT-EMP-EMPLOYEE'
                   AND o.work_date BETWEEN DATE_FORMAT(DATE_SUB(p.start_date, INTERVAL 1 MONTH),'%Y-%m-01')
                       AND LAST_DAY(DATE_SUB(p.start_date, INTERVAL 1 MONTH))
                   AND o.status='approved' AND o.approved_at IS NOT NULL
                   AND o.approved_at<=$cutoff AND c.eligible_minutes>0"
            )->fetchColumn(),
            'overtime_rows' => (int) $connection->query('SELECT COUNT(*) FROM hr_overtime_requests')->fetchColumn(),
            'overtime_calculations' => (int) $connection->query('SELECT COUNT(*) FROM hr_overtime_calculations')->fetchColumn(),
        ];

        foreach (['attendance', 'attendance_rows', 'attendance_reviews', 'overtime', 'overtime_rows', 'overtime_calculations'] as $key) {
            if ($counts[$key] !== 1) {
                return false;
            }
        }

        return true;
    }

    private function runPhpProcess(string $code, string $target): void
    {
        $environment = $this->childEnvironment($target);
        $pipes = [];
        $process = proc_open([PHP_BINARY, '-r', $code], [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes, $this->root, $environment);
        if (!is_resource($process)) {
            throw new RuntimeException('Verifikasi koneksi aplikasi tidak dapat dimulai.');
        }
        fclose($pipes[0]);
        $stdout = stream_get_contents($pipes[1]);
        $stderr = stream_get_contents($pipes[2]);
        fclose($pipes[1]);
        fclose($pipes[2]);
        $exitCode = proc_close($process);
        unset($stdout, $stderr);
        if ($exitCode !== 0) {
            throw new RuntimeException('Koneksi aplikasi tidak terverifikasi pada schema target.');
        }
    }

    /** @return array<string, string> */
    private function childEnvironment(string $target, bool $preserveCiMigrationHost = false): array
    {
        $environment = getenv();
        if (!is_array($environment)) {
            $environment = [];
        }
        $useCiMigrationHost = $preserveCiMigrationHost
            && $this->ciMode
            && getenv('GITHUB_ACTIONS') === 'true'
            && getenv('PAYROLL_UAT_CI') === '1';
        foreach (array_keys($environment) as $key) {
            if (str_starts_with(strtoupper((string) $key), 'PAYROLL_UAT_')) {
                unset($environment[$key]);
            }
        }
        $environment['DB_NAME'] = $target;
        if ($useCiMigrationHost) {
            $environment['PAYROLL_UAT_CI'] = '1';
        }

        return $environment;
    }

    private function writeLocalRunnerConfig(string $target, array $fixture): void
    {
        $path = $this->localFixtureConfigPath($target);
        $directory = dirname($path);
        if (!is_dir($directory) && !mkdir($directory, 0700, true) && !is_dir($directory)) {
            throw new RuntimeException('Folder konfigurasi lokal UAT tidak dapat disiapkan.');
        }
        $this->assertOutsideRepository($directory);
        $payload = json_encode([
            'task' => 'PAYROLL-28B',
            'schema' => $target,
            'period_id' => $fixture['period_id'],
            'employee_id' => $fixture['employee_id'],
            'component_id' => $fixture['component_id'],
            'employee_query' => 'UAT-EMP-EMPLOYEE',
            'synthetic_amount' => $fixture['create_amount'],
            'synthetic_edit_amount' => $fixture['edit_amount'],
            'admin_auth_file' => 'tests/browser/.auth/admin.json',
            'bendahara_auth_file' => 'tests/browser/.auth/payroll-28b-bendahara.json',
            'denied_auth_file' => 'tests/browser/.auth/payroll-28b-employee-denied.json',
        ], JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES);
        $temporary = $path . '.' . bin2hex(random_bytes(4)) . '.tmp';
        if (file_put_contents($temporary, $payload, LOCK_EX) === false || !rename($temporary, $path)) {
            if (is_file($temporary)) {
                unlink($temporary);
            }
            throw new RuntimeException('Konfigurasi runner lokal tidak dapat ditulis; schema target tetap tersimpan.');
        }
        @chmod($path, 0600);

    }

    private function localFixtureConfigPath(string $target): string
    {
        $localAppData = getenv('LOCALAPPDATA');
        if (!is_string($localAppData) || trim($localAppData) === '' || realpath($localAppData) === false) {
            throw new RuntimeException('Penyimpanan lokal di luar repository tidak tersedia.');
        }
        $localAppData = realpath($localAppData);
        $this->assertOutsideRepository($localAppData);

        return rtrim($localAppData, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . 'KJPPT' . DIRECTORY_SEPARATOR
            . 'UAT' . DIRECTORY_SEPARATOR . 'payroll-28b-' . $target . '.json';
    }

    private function assertOutsideRepository(string $path): void
    {
        $repositoryPath = realpath($this->root);
        $resolvedPath = realpath($path);
        if ($repositoryPath === false || $resolvedPath === false) {
            throw new RuntimeException('Path lokal fixture tidak dapat diverifikasi.');
        }

        $repositoryPath = rtrim($repositoryPath, DIRECTORY_SEPARATOR);
        $repositoryPrefix = $repositoryPath . DIRECTORY_SEPARATOR;
        if (strcasecmp($resolvedPath, $repositoryPath) === 0
            || strncasecmp($resolvedPath, $repositoryPrefix, strlen($repositoryPrefix)) === 0) {
            throw new RuntimeException('Konfigurasi runner fixture harus disimpan di luar repository.');
        }
    }

    private function assertCredentials(array $credentials): void
    {
        foreach (['admin_login', 'admin_password', 'bendahara_login', 'bendahara_password'] as $key) {
            if (!isset($credentials[$key]) || !is_string($credentials[$key]) || trim($credentials[$key]) === '') {
                throw new RuntimeException('Sumber kredensial lokal Admin dan Bendahara belum lengkap; database belum diubah.');
            }
        }
        foreach (['admin_login', 'bendahara_login'] as $key) {
            if (preg_match('/^[A-Za-z0-9._-]{1,64}$/D', $credentials[$key]) !== 1) {
                throw new RuntimeException('Identifier login lokal tidak memenuhi format schema.');
            }
        }
        if (strcasecmp($credentials['admin_login'], $credentials['bendahara_login']) === 0) {
            throw new RuntimeException('Identitas Admin dan Bendahara harus berbeda.');
        }
        if ($this->ciMode) {
            $employeePassword = $credentials['employee_password'] ?? null;
            if (!is_string($employeePassword) || strlen($employeePassword) < 32 || preg_match('/[\r\n\0]/', $employeePassword) === 1) {
                throw new RuntimeException('Kredensial employee sintetis CI belum dibuat dengan format yang aman.');
            }
        }
    }

    private function targetConnection(string $target): PDO
    {
        return new PDO(
            'mysql:host=' . $this->config['host'] . ';port=' . $this->config['port'] . ';dbname=' . $target . ';charset=utf8mb4',
            $this->config['user'],
            $this->config['pass'],
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC, PDO::ATTR_EMULATE_PREPARES => false]
        );
    }

    private function currentTargetSchema(PDO $connection): string
    {
        $schema = (string) $connection->query('SELECT DATABASE()')->fetchColumn();
        if (!Payroll28BProvisioningPolicy::validTarget($schema)) {
            throw new RuntimeException('Koneksi target tidak lagi menunjuk schema UAT 28B.');
        }

        return $schema;
    }

    private function quoteIdentifier(string $identifier): string
    {
        if (preg_match('/^[A-Za-z0-9_]+$/D', $identifier) !== 1) {
            throw new InvalidArgumentException('Identifier schema metadata tidak aman.');
        }

        return '`' . str_replace('`', '``', $identifier) . '`';
    }

    /** @param list<mixed> $parameters @return list<mixed> */
    private function fetchColumn(string $sql, array $parameters = []): array
    {
        $statement = $this->connection->prepare($sql);
        $statement->execute($parameters);
        return $statement->fetchAll(PDO::FETCH_COLUMN);
    }

    /** @param list<mixed> $parameters */
    private function fetchValue(string $sql, array $parameters = []): mixed
    {
        $statement = $this->connection->prepare($sql);
        $statement->execute($parameters);
        return $statement->fetchColumn();
    }

    /** @param list<mixed> $parameters @return array<string,mixed>|null */
    private function fetchRow(string $sql, array $parameters = []): ?array
    {
        $statement = $this->connection->prepare($sql);
        $statement->execute($parameters);
        $row = $statement->fetch(PDO::FETCH_ASSOC);
        return is_array($row) ? $row : null;
    }
}

final class Payroll28BMigrationFailureSummary
{
    public static function fromProcessOutput(string $stdout, string $stderr, int $exitCode): string
    {
        $output = $stdout . "\n" . $stderr;
        $summary = ['exit_code=' . $exitCode];

        $lastMigrationVersion = null;
        $lastMigrationPhase = null;
        foreach (preg_split('/\\R/', $output) ?: [] as $line) {
            if (preg_match('/==\\s*(\\d{14})\\s+[A-Za-z0-9_]+:\\s*migrating/i', $line, $match) === 1) {
                $lastMigrationVersion = $match[1];
                $lastMigrationPhase = null;
            }
            if (preg_match('/\\[DEBUG-payroll-2501\\] phase=(permission_upsert|role_seed|role_validation|cooperative_grants|manager_grant)\\b/', $line, $match) === 1) {
                $lastMigrationPhase = $match[1];
            }
        }

        if (preg_match('/SQLSTATE\\[([0-9A-Z]{5})\\]/i', $output, $match) === 1) {
            $summary[] = 'sqlstate=' . strtoupper($match[1]);
        }
        if (preg_match('/SQLSTATE\\[[0-9A-Z]{5}\\]\\s*\\[(\\d{1,6})\\]/i', $output, $match) === 1
            || preg_match('/SQLSTATE\\[42000\\]:\\s*Syntax error or access violation:\\s*(\\d{4})\\b/i', $output, $match) === 1
            || preg_match('/SQLSTATE\\[HY000\\]:\\s*General error:\\s*(\\d{4})\\b/i', $output, $match) === 1
            || preg_match('/SQLSTATE\\[23000\\]:\\s*Integrity constraint violation:\\s*(\\d{4})\\b/i', $output, $match) === 1) {
            $summary[] = 'driver_code=' . $match[1];
        }
        if (preg_match('/Incorrect\\s+(DATE|DATETIME|TIME|TIMESTAMP|DECIMAL|INTEGER|BIGINT|DOUBLE|FLOAT|CHAR|BINARY|ENUM|JSON)\\s+value:/i', $output, $match) === 1) {
            $summary[] = 'wrong_value_type=' . strtolower($match[1]);
        }
        if (preg_match('/\\b(PDOException|mysqli_sql_exception|RuntimeException|TypeError|Error|Exception)\\b/i', $output, $match) === 1) {
            $summary[] = 'exception=' . $match[1];
        }
        if (preg_match('/\\b(?:Error|TypeError):.*?\\s+in\\s+[^:\\r\\n]+:(\\d+)/', $output, $match) === 1) {
            $summary[] = 'php_error_line=' . $match[1];
        }
        if (preg_match_all('~^#\\d+\\s+(\\S+)\\((\\d+)\\):~m', $output, $frames, PREG_SET_ORDER) > 0) {
            foreach ($frames as $frame) {
                if (preg_match('~[/\\\\]db[/\\\\]migrations[/\\\\][A-Za-z0-9_-]+\\.php$~i', $frame[1]) === 1) {
                    $summary[] = 'migration_php_line=' . $frame[2];
                    break;
                }
            }
        }
        if ($lastMigrationVersion !== null) {
            $summary[] = 'migration_version=' . $lastMigrationVersion;
        }
        if ($lastMigrationPhase !== null) {
            $summary[] = 'migration_phase=' . $lastMigrationPhase;
        }

        return implode(', ', $summary);
    }
}
