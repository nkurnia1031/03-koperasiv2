<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class HrReportingPermissions extends AbstractMigration
{
    public function up(): void
    {
        $permissions=[['hrd.dashboard.view','Lihat dashboard HRD'],['hrd.report.attendance','Laporan absensi'],['hrd.report.leave','Laporan cuti'],['hrd.report.overtime','Laporan lembur'],['hrd.report.trip','Laporan perjalanan dinas'],['hrd.report.payroll','Laporan payroll'],['hrd.report.audit','Laporan audit'],['hrd.report.export','Ekspor laporan HRD']];
        foreach($permissions as [$code,$name])$this->execute('INSERT IGNORE INTO hr_permissions(code,name) VALUES (?,?)',[$code,$name]);
        foreach(['super_admin'=>array_column($permissions,0),'manager'=>['hrd.dashboard.view','hrd.report.attendance','hrd.report.leave','hrd.report.overtime','hrd.report.trip'],'bendahara'=>['hrd.dashboard.view','hrd.report.overtime','hrd.report.trip','hrd.report.payroll'],'payroll_admin'=>['hrd.dashboard.view','hrd.report.payroll'],'auditor'=>['hrd.dashboard.view','hrd.report.audit']] as $role=>$codes)foreach($codes as $code)$this->execute('INSERT IGNORE INTO hr_role_permissions(role_id,permission_id) SELECT r.id,p.id FROM hr_roles r CROSS JOIN hr_permissions p WHERE r.code=? AND p.code=?',[$role,$code]);
    }
    public function down(): void
    {
        $this->execute("DELETE rp FROM hr_role_permissions rp JOIN hr_permissions p ON p.id=rp.permission_id WHERE p.code LIKE 'hrd.dashboard.%' OR p.code LIKE 'hrd.report.%'");
        $this->execute("DELETE FROM hr_permissions WHERE code LIKE 'hrd.dashboard.%' OR code LIKE 'hrd.report.%'");
    }
}
