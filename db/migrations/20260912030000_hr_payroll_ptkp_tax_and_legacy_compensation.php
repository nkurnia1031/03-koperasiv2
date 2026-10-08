<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class HrPayrollPtkpTaxAndLegacyCompensation extends AbstractMigration
{
    public function up(): void
    {
        $this->assertPrerequisites();
        $this->addColumnIfMissing('hr_employees', 'ptkp_status', "VARCHAR(20) NOT NULL DEFAULT '0' AFTER tax_status");
        $this->migratePtkpStatus();
        $this->createTaxTable();
        $this->seedTaxBrackets();
        $this->seedGrossUpComponent();
        $this->migrateLegacyCompensation();

        if ($this->columnExists('hr_employees', 'tax_status')) {
            $this->execute('ALTER TABLE hr_employees DROP COLUMN tax_status');
        }
        foreach (['base_salary', 'fixed_allowance', 'other_allowance'] as $column) {
            if ($this->columnExists('hr_employees', $column)) {
                $this->execute("ALTER TABLE hr_employees DROP COLUMN `{$column}`");
            }
        }
    }

    public function down(): void
    {
        if (!$this->tableExists('hr_employees')) {
            return;
        }

        $this->addColumnIfMissing('hr_employees', 'tax_status', "VARCHAR(20) NULL AFTER emergency_phone");
        $this->execute("UPDATE hr_employees SET tax_status = NULLIF(ptkp_status, '0') WHERE tax_status IS NULL");
        if ($this->columnExists('hr_employees', 'ptkp_status')) {
            $this->execute('ALTER TABLE hr_employees DROP COLUMN ptkp_status');
        }

        foreach ([
            'base_salary' => 'base_salary',
            'fixed_allowance' => 'fixed_allowance',
            'other_allowance' => 'other_allowance',
        ] as $column => $code) {
            $this->addColumnIfMissing('hr_employees', $column, "DECIMAL(15,2) NOT NULL DEFAULT 0 AFTER bank_account_holder");
            $this->execute(
                "UPDATE hr_employees e
                 JOIN (
                    SELECT ec.employee_id, ec.amount
                    FROM hr_employee_compensations ec
                    JOIN hr_salary_components c ON c.id=ec.component_id
                    WHERE c.code={$this->quote($code)} AND ec.status='active'
                      AND ec.effective_from<=CURRENT_DATE()
                      AND (ec.effective_until IS NULL OR ec.effective_until>=CURRENT_DATE())
                    ORDER BY ec.effective_from DESC, ec.id DESC
                 ) current_comp ON current_comp.employee_id=e.id
                 SET e.`{$column}`=current_comp.amount"
            );
        }

        if ($this->tableExists('hr_payroll_tax_brackets')) {
            $this->execute('DROP TABLE hr_payroll_tax_brackets');
        }
    }

    private function assertPrerequisites(): void
    {
        foreach ([
            'hr_employees',
            'hr_salary_components',
            'hr_employee_compensations',
            'hr_salary_component_levels',
            'hr_audit_logs',
        ] as $table) {
            if (!$this->tableExists($table)) {
                throw new RuntimeException("Migration PTKP membutuhkan tabel {$table}.");
            }
        }
    }

    private function migratePtkpStatus(): void
    {
        if (!$this->columnExists('hr_employees', 'tax_status') || !$this->columnExists('hr_employees', 'ptkp_status')) {
            return;
        }

        $allowed = "('TK/0','TK/1','TK/2','TK/3','K/0','K/1','K/2','K/3')";
        $this->execute(
            "UPDATE hr_employees
             SET ptkp_status = CASE
                 WHEN UPPER(TRIM(COALESCE(tax_status, ''))) IN {$allowed}
                     THEN UPPER(TRIM(tax_status))
                 ELSE '0'
             END"
        );
    }

    private function createTaxTable(): void
    {
        $this->execute(<<<'SQL'
CREATE TABLE IF NOT EXISTS hr_payroll_tax_brackets (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    ptkp_status VARCHAR(20) NOT NULL,
    gross_min DECIMAL(15,2) NOT NULL DEFAULT 0,
    gross_max DECIMAL(15,2) NULL,
    rate_percent DECIMAL(7,4) NOT NULL DEFAULT 0,
    effective_from DATE NOT NULL,
    effective_until DATE NULL,
    active TINYINT(1) NOT NULL DEFAULT 1,
    deleted_at DATETIME NULL,
    created_by BIGINT UNSIGNED NULL,
    updated_by BIGINT UNSIGNED NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_hr_payroll_tax_lookup (ptkp_status, active, effective_from, effective_until, gross_min, gross_max),
    KEY idx_hr_payroll_tax_archived (active, deleted_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL);
    }

    private function seedTaxBrackets(): void
    {
        $tables = [
            'A' => [
                [5400000, 0], [5650000, .25], [5950000, .5], [6300000, .75], [6750000, 1], [7500000, 1.25], [8550000, 1.5], [9650000, 1.75], [10050000, 2], [10350000, 2.25], [10700000, 2.5], [11050000, 3], [11600000, 3.5], [12500000, 4], [13750000, 5], [15100000, 6], [16950000, 7], [19750000, 8], [24150000, 9], [26450000, 10], [28000000, 11], [30050000, 12], [32400000, 13], [35400000, 14], [39100000, 15], [43850000, 16], [47800000, 17], [51400000, 18], [56300000, 19], [62200000, 20], [68600000, 21], [77500000, 22], [89000000, 23], [103000000, 24], [125000000, 25], [157000000, 26], [206000000, 27], [337000000, 28], [454000000, 29], [550000000, 30], [695000000, 31], [910000000, 32], [1400000000, 33], [null, 34],
            ],
            'B' => [
                [6200000, 0], [6500000, .25], [6850000, .5], [7300000, .75], [9200000, 1], [10750000, 1.5], [11250000, 2], [11600000, 2.5], [12600000, 3], [13600000, 4], [14950000, 5], [16400000, 6], [18450000, 7], [21850000, 8], [26000000, 9], [27700000, 10], [29350000, 11], [31450000, 12], [33950000, 13], [37100000, 14], [41100000, 15], [45800000, 16], [49500000, 17], [53800000, 18], [58500000, 19], [64000000, 20], [71000000, 21], [80000000, 22], [93000000, 23], [109000000, 24], [129000000, 25], [163000000, 26], [211000000, 27], [374000000, 28], [459000000, 29], [555000000, 30], [704000000, 31], [957000000, 32], [1405000000, 33], [null, 34],
            ],
            'C' => [
                [6600000, 0], [6950000, .25], [7350000, .5], [7800000, .75], [8850000, 1], [9800000, 1.25], [10950000, 1.5], [11200000, 1.75], [12050000, 2], [12950000, 3], [14150000, 4], [15550000, 5], [17050000, 6], [19500000, 7], [22700000, 8], [26600000, 9], [28100000, 10], [30100000, 11], [32600000, 12], [35400000, 13], [38900000, 14], [43000000, 15], [47400000, 16], [51200000, 17], [55800000, 18], [60400000, 19], [66700000, 20], [74500000, 21], [83200000, 22], [95600000, 23], [110000000, 24], [134000000, 25], [169000000, 26], [221000000, 27], [390000000, 28], [463000000, 29], [561000000, 30], [709000000, 31], [965000000, 32], [1419000000, 33], [null, 34],
            ],
        ];
        $statusMap = [
            'A' => ['TK/0', 'TK/1', 'K/0'],
            'B' => ['TK/2', 'TK/3', 'K/1', 'K/2'],
            'C' => ['K/3'],
        ];
        $from = '2026-01-01';

        foreach ($tables as $category => $brackets) {
            foreach ($statusMap[$category] as $status) {
                $previous = 0.0;
                foreach ($brackets as [$limit, $rate]) {
                    $grossMax = $limit === null ? null : number_format((float) $limit, 2, '.', '');
                    $grossMin = number_format($previous, 2, '.', '');
                    $this->execute(
                        'INSERT INTO hr_payroll_tax_brackets
                            (ptkp_status, gross_min, gross_max, rate_percent, effective_from, active)
                         SELECT ?, ?, ?, ?, ?, 1
                         WHERE NOT EXISTS (
                            SELECT 1 FROM hr_payroll_tax_brackets
                            WHERE ptkp_status=? AND gross_min=? AND effective_from=?
                         )',
                        [$status, $grossMin, $grossMax, $rate, $from, $status, $grossMin, $from]
                    );
                    if ($limit !== null) {
                        $previous = (float) $limit + 0.01;
                    }
                }
            }
        }
    }

    private function seedGrossUpComponent(): void
    {
        $this->execute(
            "INSERT INTO hr_salary_components
                (code, name, type, taxable, is_fixed, default_amount, category, assignment_mode, calculation_basis, active, deleted_at)
             SELECT 'regular_income_gross_up', 'Regular Income Gross Up', 'earning', 1, 1, 0, 'regular_income_gross_up', 'employee_amount', 'monthly', 0, NULL
             WHERE NOT EXISTS (SELECT 1 FROM hr_salary_components WHERE code='regular_income_gross_up')"
        );
    }

    private function migrateLegacyCompensation(): void
    {
        if (!$this->columnExists('hr_employees', 'base_salary')) {
            return;
        }

        $components = [];
        foreach ($this->query('SELECT id, code, assignment_mode FROM hr_salary_components WHERE code IN (\'base_salary\',\'fixed_allowance\',\'other_allowance\')')->fetchAll() as $row) {
            $components[(string) $row['code']] = $row;
        }
        foreach (['base_salary', 'fixed_allowance', 'other_allowance'] as $code) {
            if (!isset($components[$code])) {
                throw new RuntimeException("Komponen {$code} tidak tersedia untuk migrasi gaji lama.");
            }
        }

        $employees = $this->query(
            'SELECT id, join_date, base_salary, fixed_allowance, other_allowance FROM hr_employees'
        )->fetchAll();
        foreach ($employees as $employee) {
            $employeeId = (int) $employee['id'];
            $from = (string) ($employee['join_date'] ?: date('Y-m-d'));
            foreach (['base_salary', 'fixed_allowance', 'other_allowance'] as $code) {
                $amount = number_format((float) ($employee[$code] ?? 0), 2, '.', '');
                if ((float) $amount <= 0) {
                    continue;
                }
                $componentId = (int) $components[$code]['id'];
                $exists = (int) $this->query(
                    'SELECT COUNT(*) FROM hr_employee_compensations
                     WHERE employee_id=' . $employeeId . ' AND component_id=' . $componentId . " AND status='active'"
                )->fetchColumn();
                if ($exists > 0) {
                    continue;
                }

                $levelId = null;
                if ((string) $components[$code]['assignment_mode'] === 'level') {
                    $levelCode = 'legacy_emp_' . $employeeId;
                    $level = $this->fetchOne(
                        'SELECT id FROM hr_salary_component_levels WHERE component_id=? AND level_code=? LIMIT 1',
                        [$componentId, $levelCode]
                    );
                    if ($level) {
                        $levelId = (int) $level['id'];
                    } else {
                        $this->execute(
                            'INSERT INTO hr_salary_component_levels
                                (component_id, level_code, level_name, amount, effective_from, active)
                             VALUES (?, ?, ?, ?, ?, 1)',
                            [$componentId, $levelCode, 'Migrasi gaji karyawan ' . $employeeId, $amount, $from]
                        );
                        $levelId = (int) $this->getAdapter()->getConnection()->lastInsertId();
                    }
                }

                $this->execute(
                    'INSERT INTO hr_employee_compensations
                        (employee_id, component_id, level_id, amount, formula_key, treatment, effective_from, effective_until, status)
                     VALUES (?, ?, ?, ?, NULL, \'employee_earning\', ?, NULL, \'active\')',
                    [$employeeId, $componentId, $levelId, $amount, $from]
                );
            }
        }
    }

    private function addColumnIfMissing(string $table, string $column, string $definition): void
    {
        if (!$this->columnExists($table, $column)) {
            $this->execute("ALTER TABLE `{$table}` ADD COLUMN `{$column}` {$definition}");
        }
    }

    private function tableExists(string $table): bool
    {
        return (int) $this->query(
            'SELECT COUNT(*) FROM information_schema.tables WHERE table_schema=DATABASE() AND table_name=' . $this->quote($table)
        )->fetchColumn() > 0;
    }

    private function columnExists(string $table, string $column): bool
    {
        return (int) $this->query(
            'SELECT COUNT(*) FROM information_schema.columns WHERE table_schema=DATABASE() AND table_name=' . $this->quote($table) . ' AND column_name=' . $this->quote($column)
        )->fetchColumn() > 0;
    }

    private function fetchOne(string $sql, array $params = []): ?array
    {
        $statement = $this->getAdapter()->getConnection()->prepare($sql);
        $statement->execute($params);
        $row = $statement->fetch();

        return is_array($row) ? $row : null;
    }

    private function quote(string $value): string
    {
        return "'" . str_replace("'", "''", $value) . "'";
    }
}
