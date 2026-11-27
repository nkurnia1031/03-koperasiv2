<?php

declare(strict_types=1);

/**
 * Test expectation for non-superadmin default HRD route grants.
 * Superadmin access is intentionally exercised through the whitelist bypass.
 * Keep every current HRD route permission listed, including explicit denials.
 *
 * @return array{roles:list<string>,permissions:array<string,list<string>>}
 */
return [
    'roles' => [
        'super_admin',
        'ketua',
        'bendahara',
        'manager',
        'employee',
        'auditor',
        'payroll_admin',
    ],
    'permissions' => [
        'access.assignment.manage' => [],
        'access.audit.view' => [],
        'access.permission.view' => [],
        'access.role.manage' => [],
        'access.role.view' => [],
        'hrd.attendance.self' => ['employee', 'manager'],
        'hrd.attendance.view' => ['manager'],
        'hrd.attendance.manage' => [],
        'hrd.trip.self' => ['employee', 'manager'],
        'hrd.trip.verify' => ['bendahara'],
        'hrd.trip.review' => ['bendahara', 'ketua', 'manager'],
        'hrd.trip.approve' => ['bendahara', 'ketua'],
        'hrd.trip.expense.manage' => ['bendahara'],
        'hrd.trip.comment' => ['bendahara', 'ketua', 'manager'],
        'hrd.ess.self' => ['employee', 'manager'],
        'hrd.employee.manage' => [],
        'hrd.guide.view' => ['ketua', 'bendahara', 'manager', 'employee', 'auditor', 'payroll_admin'],
        'hrd.employee.view' => ['ketua', 'bendahara', 'manager', 'auditor', 'payroll_admin'],
        'hrd.role.manage' => [],
        'hrd.leave.self' => ['employee', 'manager'],
        'hrd.permission.self' => ['employee', 'manager'],
        'hrd.leave.manage' => ['ketua'],
        'hrd.master.view' => ['ketua', 'manager'],
        'hrd.master.manage' => ['ketua', 'manager'],
        'hrd.assignment.manage' => ['ketua', 'manager'],
        'hrd.assignment.view' => ['ketua', 'manager'],
        'hrd.overtime.self' => ['employee', 'manager'],
        'hrd.overtime.manage' => [],
        'hrd.overtime.rule.manage' => [],
        'hrd.overtime.view' => ['manager', 'bendahara', 'payroll_admin'],
        'hrd.payroll.prepare' => ['payroll_admin', 'bendahara'],
        'hrd.payroll.recalculate' => ['bendahara'],
        'hrd.payroll.zero.confirm' => ['bendahara'],
        'hrd.payroll.finalize' => [],
        'hrd.payroll.review' => ['payroll_admin', 'bendahara', 'ketua'],
        'hrd.payroll.self' => ['employee'],
        'hrd.payroll.adjustment.one_period.create' => ['bendahara'],
        'hrd.payroll.adjustment.review' => ['bendahara'],
        'hrd.payroll.correction.create' => ['payroll_admin', 'bendahara'],
        'hrd.payroll.correction.decide' => ['bendahara'],
        'hrd.payroll.approve' => ['bendahara', 'ketua'],
        'hrd.payroll.policy.manage' => [],
        'hrd.payroll.component.view' => ['payroll_admin', 'bendahara'],
        'hrd.payroll.component.assign' => ['payroll_admin', 'bendahara'],
        'hrd.payroll.component.manage' => ['payroll_admin', 'bendahara'],
        'hrd.dashboard.view' => ['manager', 'bendahara', 'payroll_admin', 'auditor'],
        'hrd.report.attendance' => ['manager'],
        'hrd.report.export' => [],
        'hrd.approval.inbox' => ['ketua', 'manager', 'bendahara', 'payroll_admin'],
        'hrd.approval.decide' => ['ketua', 'manager', 'bendahara', 'payroll_admin'],
        'hrd.notification.view' => ['employee'],
        'hrd.workspace.access' => ['ketua', 'bendahara', 'manager', 'employee', 'auditor', 'payroll_admin'],
    ],
];
