<?php

declare(strict_types=1);

/**
 * Permissions enforced without a dedicated request route.
 * Route permissions are derived from routes.php; supplemental defaults preserve the prior scope.
 *
 * @return list<array{code:string,workspace:string,module:string,risk:string,default_role_codes?:list<string>}>
 */
return [
    [
        'code' => 'coop.workspace.access',
        'workspace' => 'cooperative',
        'module' => 'workspace',
        'risk' => 'low',
        'default_role_codes' => [
            'cooperative_admin', 'cooperative_bendahara', 'cooperative_bendahara_1', 'cooperative_bendahara_2',
            'cooperative_ketua', 'cooperative_management', 'cooperative_member', 'cooperative_pengawas',
            'cooperative_sekretaris', 'cooperative_wakil_ketua',
        ],
    ],
    [
        'code' => 'coop.proxy.view.all',
        'workspace' => 'cooperative',
        'module' => 'proxy',
        'risk' => 'medium',
        'default_role_codes' => [
            'cooperative_admin', 'cooperative_bendahara', 'cooperative_bendahara_1', 'cooperative_bendahara_2',
            'cooperative_ketua', 'cooperative_management', 'cooperative_pengawas', 'cooperative_sekretaris',
            'cooperative_wakil_ketua',
        ],
    ],
    [
        'code' => 'coop.shu.view.all',
        'workspace' => 'cooperative',
        'module' => 'shu',
        'risk' => 'medium',
        'default_role_codes' => [
            'cooperative_admin', 'cooperative_bendahara', 'cooperative_bendahara_1', 'cooperative_bendahara_2',
            'cooperative_ketua', 'cooperative_management', 'cooperative_pengawas', 'cooperative_sekretaris',
            'cooperative_wakil_ketua',
        ],
    ],
    [
        'code' => 'coop.savings.view.all',
        'workspace' => 'cooperative',
        'module' => 'savings',
        'risk' => 'medium',
        'default_role_codes' => [
            'cooperative_admin', 'cooperative_bendahara', 'cooperative_bendahara_1', 'cooperative_bendahara_2',
            'cooperative_ketua', 'cooperative_management', 'cooperative_pengawas', 'cooperative_sekretaris',
            'cooperative_wakil_ketua',
        ],
    ],
    [
        'code' => 'coop.member.view.all',
        'workspace' => 'cooperative',
        'module' => 'member',
        'risk' => 'medium',
        'default_role_codes' => [
            'cooperative_admin', 'cooperative_bendahara_1', 'cooperative_bendahara_2', 'cooperative_sekretaris',
        ],
    ],
    [
        'code' => 'coop.dashboard.aggregate.view',
        'workspace' => 'cooperative',
        'module' => 'dashboard',
        'risk' => 'medium',
        'default_role_codes' => [
            'cooperative_admin', 'cooperative_bendahara', 'cooperative_bendahara_1', 'cooperative_bendahara_2',
            'cooperative_ketua', 'cooperative_management', 'cooperative_pengawas', 'cooperative_sekretaris',
            'cooperative_wakil_ketua',
        ],
    ],
    [
        'code' => 'coop.member.profile.manage',
        'workspace' => 'cooperative',
        'module' => 'member',
        'risk' => 'medium',
        'default_role_codes' => [
            'cooperative_admin', 'cooperative_bendahara', 'cooperative_bendahara_1', 'cooperative_bendahara_2',
            'cooperative_ketua', 'cooperative_management', 'cooperative_pengawas', 'cooperative_sekretaris',
            'cooperative_wakil_ketua',
        ],
    ],
    [
        'code' => 'coop.feedback.respond',
        'workspace' => 'cooperative',
        'module' => 'feedback',
        'risk' => 'medium',
        'default_role_codes' => [
            'cooperative_admin', 'cooperative_bendahara', 'cooperative_bendahara_1', 'cooperative_bendahara_2',
            'cooperative_ketua', 'cooperative_management', 'cooperative_pengawas', 'cooperative_sekretaris',
            'cooperative_wakil_ketua',
        ],
    ],
    [
        'code' => 'coop.demo.readiness.view',
        'workspace' => 'cooperative',
        'module' => 'demo-readiness',
        'risk' => 'low',
        'default_role_codes' => [
            'cooperative_admin', 'cooperative_bendahara_1', 'cooperative_bendahara_2',
            'cooperative_ketua', 'cooperative_management',
        ],
    ],
    [
        'code' => 'hrd.demo.readiness.view',
        'workspace' => 'hrd',
        'module' => 'workspace',
        'risk' => 'low',
        'default_role_codes' => ['manager', 'auditor'],
    ],
    ['code' => 'hrd.trip.view', 'workspace' => 'hrd', 'module' => 'business-trip', 'risk' => 'medium'],
    ['code' => 'hrd.trip.manage', 'workspace' => 'hrd', 'module' => 'business-trip', 'risk' => 'high'],
    ['code' => 'hrd.trip.cost.view', 'workspace' => 'hrd', 'module' => 'business-trip', 'risk' => 'medium'],
    ['code' => 'hrd.employee.sensitive', 'workspace' => 'hrd', 'module' => 'identity', 'risk' => 'high'],
    ['code' => 'hrd.audit.view', 'workspace' => 'hrd', 'module' => 'identity', 'risk' => 'medium'],
    ['code' => 'hrd.leave.view', 'workspace' => 'hrd', 'module' => 'leave', 'risk' => 'medium'],
    ['code' => 'hrd.leave.balance.adjust', 'workspace' => 'hrd', 'module' => 'leave', 'risk' => 'high'],
    ['code' => 'hrd.permission.manage', 'workspace' => 'hrd', 'module' => 'leave', 'risk' => 'high'],
    ['code' => 'hrd.overtime.payroll', 'workspace' => 'hrd', 'module' => 'overtime', 'risk' => 'high'],
    ['code' => 'hrd.payroll.sensitive', 'workspace' => 'hrd', 'module' => 'payroll', 'risk' => 'critical'],
    ['code' => 'hrd.payroll.payment.view', 'workspace' => 'hrd', 'module' => 'payroll', 'risk' => 'high'],
    ['code' => 'hrd.payroll.payment.record', 'workspace' => 'hrd', 'module' => 'payroll', 'risk' => 'critical'],
    ['code' => 'hrd.payroll.payment.export', 'workspace' => 'hrd', 'module' => 'payroll', 'risk' => 'critical'],
    ['code' => 'hrd.payroll.adjustment.view', 'workspace' => 'hrd', 'module' => 'payroll', 'risk' => 'high'],
    ['code' => 'hrd.payroll.adjustment.create', 'workspace' => 'hrd', 'module' => 'payroll', 'risk' => 'high'],
    ['code' => 'hrd.payroll.correction.create', 'workspace' => 'hrd', 'module' => 'payroll', 'risk' => 'high'],
    ['code' => 'hrd.payroll.correction.decide', 'workspace' => 'hrd', 'module' => 'payroll', 'risk' => 'high'],
    ['code' => 'hrd.report.leave', 'workspace' => 'hrd', 'module' => 'reporting', 'risk' => 'medium'],
    ['code' => 'hrd.report.overtime', 'workspace' => 'hrd', 'module' => 'reporting', 'risk' => 'medium'],
    ['code' => 'hrd.report.trip', 'workspace' => 'hrd', 'module' => 'reporting', 'risk' => 'medium'],
    ['code' => 'hrd.report.payroll', 'workspace' => 'hrd', 'module' => 'reporting', 'risk' => 'high'],
    ['code' => 'hrd.report.audit', 'workspace' => 'hrd', 'module' => 'reporting', 'risk' => 'high'],
    ['code' => 'hrd.workflow.manage', 'workspace' => 'hrd', 'module' => 'workflow', 'risk' => 'high'],
    ['code' => 'hrd.workspace.switch', 'workspace' => 'hrd', 'module' => 'workspace', 'risk' => 'medium'],
];
