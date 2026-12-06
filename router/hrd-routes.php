<?php

declare(strict_types=1);

// HRD route definitions live here; module manifests contain only module metadata.
return array (
  0 =>
  array (
    'route' => 'Access-Role',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\HRD\\Modules\\Access\\Controllers\\AccessController::Index',
    'methods' =>
    array (
      0 => 'GET',
    ),
    'response' => 'html',
    'workspace' => 'hrd',
    'permission' => 'access.role.view',
    'status' => 'migrated',
    'module' => 'access',
    'default_role_codes' =>
    array (
    ),
    'risk' => 'low',
    'capability' => 'view',
  ),
  1 =>
  array (
    'route' => 'Access-Role-Api',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\HRD\\Modules\\Access\\Controllers\\AccessController::RoleApi',
    'methods' =>
    array (
      0 => 'GET',
    ),
    'response' => 'json',
    'workspace' => 'hrd',
    'permission' => 'access.role.view',
    'status' => 'migrated',
    'module' => 'access',
    'default_role_codes' =>
    array (
    ),
    'risk' => 'low',
    'capability' => 'view',
  ),
  2 =>
  array (
    'route' => 'Access-Permission-Api',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\HRD\\Modules\\Access\\Controllers\\AccessController::PermissionApi',
    'methods' =>
    array (
      0 => 'GET',
    ),
    'response' => 'json',
    'workspace' => 'hrd',
    'permission' => 'access.permission.view',
    'status' => 'migrated',
    'module' => 'access',
    'default_role_codes' =>
    array (
    ),
    'risk' => 'low',
    'capability' => 'view',
  ),
  3 =>
  array (
    'route' => 'Access-Role-CRUD',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\HRD\\Modules\\Access\\Controllers\\AccessController::RoleCrud',
    'methods' =>
    array (
      0 => 'POST',
    ),
    'response' => 'json',
    'workspace' => 'hrd',
    'permission' => 'access.role.manage',
    'status' => 'migrated',
    'module' => 'access',
    'default_role_codes' =>
    array (
    ),
    'risk' => 'low',
    'capability' => 'update',
  ),
  4 =>
  array (
    'route' => 'Access-Role-Permissions',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\HRD\\Modules\\Access\\Controllers\\AccessController::RolePermissions',
    'methods' =>
    array (
      0 => 'POST',
    ),
    'response' => 'json',
    'workspace' => 'hrd',
    'permission' => 'access.role.manage',
    'status' => 'migrated',
    'module' => 'access',
    'default_role_codes' =>
    array (
    ),
    'risk' => 'low',
    'capability' => 'view',
  ),
  5 =>
  array (
    'route' => 'Access-Account-Roles',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\HRD\\Modules\\Access\\Controllers\\AccessController::AccountRoles',
    'methods' =>
    array (
      0 => 'POST',
      1 => 'DELETE',
    ),
    'response' => 'json',
    'workspace' => 'hrd',
    'permission' => 'access.assignment.manage',
    'status' => 'migrated',
    'module' => 'access',
    'default_role_codes' =>
    array (
    ),
    'risk' => 'low',
    'capability' => 'view',
  ),
  6 =>
  array (
    'route' => 'Access-Role-Archive',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\HRD\\Modules\\Access\\Controllers\\AccessController::ArchiveRole',
    'methods' =>
    array (
      0 => 'POST',
    ),
    'response' => 'json',
    'workspace' => 'hrd',
    'permission' => 'access.role.manage',
    'status' => 'migrated',
    'module' => 'access',
    'default_role_codes' =>
    array (
    ),
    'risk' => 'low',
    'capability' => 'view',
  ),
  7 =>
  array (
    'route' => 'Access-Role-Restore',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\HRD\\Modules\\Access\\Controllers\\AccessController::RestoreRole',
    'methods' =>
    array (
      0 => 'POST',
    ),
    'response' => 'json',
    'workspace' => 'hrd',
    'permission' => 'access.role.manage',
    'status' => 'migrated',
    'module' => 'access',
    'default_role_codes' =>
    array (
    ),
    'risk' => 'low',
    'capability' => 'restore',
  ),
  8 =>
  array (
    'route' => 'Access-Audit-Api',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\HRD\\Modules\\Access\\Controllers\\AccessController::AuditApi',
    'methods' =>
    array (
      0 => 'GET',
    ),
    'response' => 'json',
    'workspace' => 'hrd',
    'permission' => 'access.audit.view',
    'status' => 'migrated',
    'module' => 'access',
    'default_role_codes' =>
    array (
    ),
    'risk' => 'low',
    'capability' => 'view',
  ),
  9 =>
  array (
    'route' => 'HRD-Absensi',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\HRD\\Modules\\Attendance\\Controllers\\AttendanceController::Index',
    'methods' =>
    array (
      0 => 'GET',
    ),
    'response' => 'html',
    'workspace' => 'hrd',
    'permission' => 'hrd.attendance.self',
    'status' => 'migrated',
    'module' => 'attendance',
    'default_role_codes' =>
    array (
    ),
    'risk' => 'low',
    'capability' => 'view',
  ),
  10 =>
  array (
    'route' => 'HRD-Absensi-Api',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\HRD\\Modules\\Attendance\\Controllers\\AttendanceController::StatusApi',
    'methods' =>
    array (
      0 => 'GET',
    ),
    'response' => 'json',
    'workspace' => 'hrd',
    'permission' => 'hrd.attendance.self',
    'status' => 'migrated',
    'module' => 'attendance',
    'default_role_codes' =>
    array (
    ),
    'risk' => 'low',
    'capability' => 'view',
  ),
  11 =>
  array (
    'route' => 'HRD-Absensi-Location-Check',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\HRD\\Modules\\Attendance\\Controllers\\AttendanceController::ValidateLocation',
    'methods' =>
    array (
      0 => 'POST',
    ),
    'response' => 'json',
    'workspace' => 'hrd',
    'permission' => 'hrd.attendance.self',
    'status' => 'migrated',
    'module' => 'attendance',
    'default_role_codes' =>
    array (
    ),
    'risk' => 'low',
    'capability' => 'view',
  ),
  12 =>
  array (
    'route' => 'HRD-Absensi-Management',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\HRD\\Modules\\Attendance\\Controllers\\AttendanceController::Management',
    'methods' =>
    array (
      0 => 'GET',
    ),
    'response' => 'html',
    'workspace' => 'hrd',
    'permission' => 'hrd.attendance.view',
    'status' => 'migrated',
    'module' => 'attendance',
    'default_role_codes' =>
    array (
    ),
    'risk' => 'low',
    'capability' => 'view',
  ),
  13 =>
  array (
    'route' => 'HRD-Absensi-Management-Api',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\HRD\\Modules\\Attendance\\Controllers\\AttendanceController::ManagementApi',
    'methods' =>
    array (
      0 => 'GET',
    ),
    'response' => 'json',
    'workspace' => 'hrd',
    'permission' => 'hrd.attendance.view',
    'status' => 'migrated',
    'module' => 'attendance',
    'default_role_codes' =>
    array (
    ),
    'risk' => 'low',
    'capability' => 'view',
  ),
  14 =>
  array (
    'route' => 'HRD-Absensi-Management-Invalidate',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\HRD\\Modules\\Attendance\\Controllers\\AttendanceController::Invalidate',
    'methods' =>
    array (
      0 => 'POST',
    ),
    'response' => 'json',
    'workspace' => 'hrd',
    'permission' => 'hrd.attendance.manage',
    'status' => 'migrated',
    'module' => 'attendance',
    'default_role_codes' =>
    array (
    ),
    'risk' => 'low',
    'capability' => 'view',
  ),
  15 =>
  array (
    'route' => 'HRD-Absensi-Management-Restore',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\HRD\\Modules\\Attendance\\Controllers\\AttendanceController::Restore',
    'methods' =>
    array (
      0 => 'POST',
    ),
    'response' => 'json',
    'workspace' => 'hrd',
    'permission' => 'hrd.attendance.manage',
    'status' => 'migrated',
    'module' => 'attendance',
    'default_role_codes' =>
    array (
    ),
    'risk' => 'low',
    'capability' => 'restore',
  ),
  16 =>
  array (
    'route' => 'HRD-Absensi-Management-Bulk-Validity',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\HRD\\Modules\\Attendance\\Controllers\\AttendanceController::BulkValidity',
    'methods' =>
    array (
      0 => 'POST',
    ),
    'response' => 'json',
    'workspace' => 'hrd',
    'permission' => 'hrd.attendance.manage',
    'status' => 'migrated',
    'module' => 'attendance',
    'default_role_codes' =>
    array (
    ),
    'risk' => 'low',
    'capability' => 'view',
  ),
  17 =>
  array (
    'route' => 'HRD-Absensi-Management-Location',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\HRD\\Modules\\Attendance\\Controllers\\AttendanceController::SaveLocation',
    'methods' =>
    array (
      0 => 'POST',
    ),
    'response' => 'json',
    'workspace' => 'hrd',
    'permission' => 'hrd.attendance.manage',
    'status' => 'migrated',
    'module' => 'attendance',
    'default_role_codes' =>
    array (
    ),
    'risk' => 'low',
    'capability' => 'view',
  ),
  18 =>
  array (
    'route' => 'HRD-Absensi-Management-Geofence',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\HRD\\Modules\\Attendance\\Controllers\\AttendanceController::SaveGeofenceSetting',
    'methods' =>
    array (
      0 => 'POST',
    ),
    'response' => 'json',
    'workspace' => 'hrd',
    'permission' => 'hrd.attendance.manage',
    'status' => 'migrated',
    'module' => 'attendance',
    'default_role_codes' =>
    array (
    ),
    'risk' => 'low',
    'capability' => 'view',
  ),
  19 =>
  array (
    'route' => 'HRD-Absensi-Management-Photo',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\HRD\\Modules\\Attendance\\Controllers\\AttendanceController::Proof',
    'methods' =>
    array (
      0 => 'GET',
    ),
    'response' => 'file',
    'workspace' => 'hrd',
    'permission' => 'hrd.attendance.view',
    'status' => 'migrated',
    'module' => 'attendance',
    'default_role_codes' =>
    array (
    ),
    'risk' => 'medium',
    'capability' => 'export',
  ),
  20 =>
  array (
    'route' => 'HRD-Absensi-QR',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\HRD\\Modules\\Attendance\\Controllers\\AttendanceController::QrPage',
    'methods' =>
    array (
      0 => 'GET',
    ),
    'response' => 'html',
    'workspace' => 'hrd',
    'permission' => 'hrd.attendance.manage',
    'status' => 'migrated',
    'module' => 'attendance',
    'default_role_codes' =>
    array (
    ),
    'risk' => 'low',
    'capability' => 'view',
  ),
  21 =>
  array (
    'route' => 'HRD-Absensi-CheckIn',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\HRD\\Modules\\Attendance\\Controllers\\AttendanceController::checkIn',
    'methods' =>
    array (
      0 => 'POST',
    ),
    'response' => 'json',
    'workspace' => 'hrd',
    'permission' => 'hrd.attendance.self',
    'status' => 'migrated',
    'module' => 'attendance',
    'default_role_codes' =>
    array (
    ),
    'risk' => 'low',
    'capability' => 'view',
  ),
  22 =>
  array (
    'route' => 'HRD-Absensi-CheckOut',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\HRD\\Modules\\Attendance\\Controllers\\AttendanceController::checkOut',
    'methods' =>
    array (
      0 => 'POST',
    ),
    'response' => 'json',
    'workspace' => 'hrd',
    'permission' => 'hrd.attendance.self',
    'status' => 'migrated',
    'module' => 'attendance',
    'default_role_codes' =>
    array (
    ),
    'risk' => 'low',
    'capability' => 'view',
  ),
  23 =>
  array (
    'route' => 'HRD-BusinessTrip',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\HRD\\Modules\\BusinessTrip\\Controllers\\BusinessTripController::Index',
    'methods' =>
    array (
      0 => 'GET',
    ),
    'response' => 'html',
    'workspace' => 'hrd',
    'permission' => 'hrd.trip.self',
    'status' => 'migrated',
    'module' => 'business-trip',
    'default_role_codes' =>
    array (
    ),
    'risk' => 'low',
    'capability' => 'view',
  ),
  24 =>
  array (
    'route' => 'HRD-BusinessTrip-Api',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\HRD\\Modules\\BusinessTrip\\Controllers\\BusinessTripController::StatusApi',
    'methods' =>
    array (
      0 => 'GET',
    ),
    'response' => 'json',
    'workspace' => 'hrd',
    'permission' => 'hrd.trip.self',
    'status' => 'migrated',
    'module' => 'business-trip',
    'default_role_codes' =>
    array (
    ),
    'risk' => 'low',
    'capability' => 'view',
  ),
  25 =>
  array (
    'route' => 'HRD-BusinessTrip-Submit',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\HRD\\Modules\\BusinessTrip\\Controllers\\BusinessTripController::Submit',
    'methods' =>
    array (
      0 => 'POST',
    ),
    'response' => 'json',
    'workspace' => 'hrd',
    'permission' => 'hrd.trip.self',
    'status' => 'migrated',
    'module' => 'business-trip',
    'default_role_codes' =>
    array (
    ),
    'risk' => 'low',
    'capability' => 'update',
  ),
  26 =>
  array (
    'route' => 'HRD-BusinessTrip-Cancel',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\HRD\\Modules\\BusinessTrip\\Controllers\\BusinessTripController::Cancel',
    'methods' =>
    array (
      0 => 'POST',
    ),
    'response' => 'json',
    'workspace' => 'hrd',
    'permission' => 'hrd.trip.self',
    'status' => 'migrated',
    'module' => 'business-trip',
    'default_role_codes' =>
    array (
    ),
    'risk' => 'low',
    'capability' => 'update',
  ),
  27 =>
  array (
    'route' => 'HRD-BusinessTrip-Detail',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\HRD\\Modules\\BusinessTrip\\Controllers\\BusinessTripController::DetailPage',
    'methods' =>
    array (
      0 => 'GET',
    ),
    'response' => 'html',
    'workspace' => 'hrd',
    'permission' => 'hrd.trip.self',
    'status' => 'migrated',
    'module' => 'business-trip',
    'default_role_codes' =>
    array (
    ),
    'risk' => 'low',
    'capability' => 'view',
  ),
  28 =>
  array (
    'route' => 'HRD-BusinessTrip-Settlement',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\HRD\\Modules\\BusinessTrip\\Controllers\\BusinessTripController::Settlement',
    'methods' =>
    array (
      0 => 'POST',
    ),
    'response' => 'json',
    'workspace' => 'hrd',
    'permission' => 'hrd.trip.self',
    'status' => 'migrated',
    'module' => 'business-trip',
    'default_role_codes' =>
    array (
    ),
    'risk' => 'low',
    'capability' => 'view',
  ),
  29 =>
  array (
    'route' => 'HRD-BusinessTrip-Settlement-Detail',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\HRD\\Modules\\BusinessTrip\\Controllers\\BusinessTripController::SettlementPage',
    'methods' =>
    array (
      0 => 'GET',
    ),
    'response' => 'html',
    'workspace' => 'hrd',
    'permission' => 'hrd.trip.self',
    'status' => 'migrated',
    'module' => 'business-trip',
    'default_role_codes' =>
    array (
    ),
    'risk' => 'low',
    'capability' => 'view',
  ),
  30 =>
  array (
    'route' => 'HRD-BusinessTrip-PrintSettlement',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\HRD\\Modules\\BusinessTrip\\Controllers\\BusinessTripController::PrintSettlement',
    'methods' =>
    array (
      0 => 'GET',
    ),
    'response' => 'html',
    'workspace' => 'hrd',
    'permission' => 'hrd.trip.self',
    'status' => 'migrated',
    'module' => 'business-trip',
    'default_role_codes' =>
    array (
    ),
    'risk' => 'medium',
    'capability' => 'export',
  ),
  31 =>
  array (
    'route' => 'HRD-BusinessTrip-PrintSppd',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\HRD\\Modules\\BusinessTrip\\Controllers\\BusinessTripController::PrintSppd',
    'methods' =>
    array (
      0 => 'GET',
    ),
    'response' => 'html',
    'workspace' => 'hrd',
    'permission' => 'hrd.trip.self',
    'status' => 'migrated',
    'module' => 'business-trip',
    'default_role_codes' =>
    array (
    ),
    'risk' => 'medium',
    'capability' => 'export',
  ),
  32 =>
  array (
    'route' => 'HRD-BusinessTrip-Verification-PrintSettlement',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\HRD\\Modules\\BusinessTrip\\Controllers\\BusinessTripController::PrintSettlement',
    'methods' =>
    array (
      0 => 'GET',
    ),
    'response' => 'html',
    'workspace' => 'hrd',
    'permission' => 'hrd.trip.verify',
    'status' => 'migrated',
    'module' => 'business-trip',
    'default_role_codes' =>
    array (
    ),
    'risk' => 'medium',
    'capability' => 'export',
  ),
  33 =>
  array (
    'route' => 'HRD-BusinessTrip-Verification-PrintSppd',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\HRD\\Modules\\BusinessTrip\\Controllers\\BusinessTripController::PrintSppd',
    'methods' =>
    array (
      0 => 'GET',
    ),
    'response' => 'html',
    'workspace' => 'hrd',
    'permission' => 'hrd.trip.verify',
    'status' => 'migrated',
    'module' => 'business-trip',
    'default_role_codes' =>
    array (
    ),
    'risk' => 'medium',
    'capability' => 'export',
  ),
  34 =>
  array (
    'route' => 'HRD-BusinessTrip-Verification',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\HRD\\Modules\\BusinessTrip\\Controllers\\BusinessTripVerificationController::Index',
    'methods' =>
    array (
      0 => 'GET',
    ),
    'response' => 'html',
    'workspace' => 'hrd',
    'permission' => 'hrd.trip.review',
    'status' => 'migrated',
    'module' => 'business-trip',
    'default_role_codes' =>
    array (
    ),
    'risk' => 'low',
    'capability' => 'view',
  ),
  35 =>
  array (
    'route' => 'HRD-BusinessTrip-Verification-Verify',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\HRD\\Modules\\BusinessTrip\\Controllers\\BusinessTripVerificationController::Verify',
    'methods' =>
    array (
      0 => 'POST',
    ),
    'response' => 'json',
    'workspace' => 'hrd',
    'permission' => 'hrd.trip.approve',
    'status' => 'migrated',
    'module' => 'business-trip',
    'default_role_codes' =>
    array (
    ),
    'risk' => 'high',
    'capability' => 'approve',
  ),
  36 =>
  array (
    'route' => 'HRD-BusinessTrip-Bulk-Approval',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\HRD\\Modules\\BusinessTrip\\Controllers\\BusinessTripVerificationController::BulkApproval',
    'methods' =>
    array (
      0 => 'POST',
    ),
    'response' => 'json',
    'workspace' => 'hrd',
    'permission' => 'hrd.trip.approve',
    'status' => 'migrated',
    'module' => 'business-trip',
    'default_role_codes' =>
    array (
    ),
    'risk' => 'high',
    'capability' => 'approve',
  ),
  37 =>
  array (
    'route' => 'HRD-BusinessTrip-ClaimCosts',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\HRD\\Modules\\BusinessTrip\\Controllers\\BusinessTripVerificationController::SaveClaimCosts',
    'methods' =>
    array (
      0 => 'POST',
    ),
    'response' => 'json',
    'workspace' => 'hrd',
    'permission' => 'hrd.trip.expense.manage',
    'status' => 'migrated',
    'module' => 'business-trip',
    'default_role_codes' =>
    array (
    ),
    'risk' => 'low',
    'capability' => 'view',
  ),
  38 =>
  array (
    'route' => 'HRD-BusinessTrip-Management',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\HRD\\Modules\\BusinessTrip\\Controllers\\BusinessTripVerificationController::Index',
    'methods' =>
    array (
      0 => 'GET',
    ),
    'response' => 'html',
    'workspace' => 'hrd',
    'permission' => 'hrd.trip.review',
    'status' => 'migrated',
    'module' => 'business-trip',
    'default_role_codes' =>
    array (
    ),
    'risk' => 'low',
    'capability' => 'view',
  ),
  39 =>
  array (
    'route' => 'HRD-BusinessTrip-Management-Api',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\HRD\\Modules\\BusinessTrip\\Controllers\\BusinessTripVerificationController::ManagementApi',
    'methods' =>
    array (
      0 => 'GET',
    ),
    'response' => 'json',
    'workspace' => 'hrd',
    'permission' => 'hrd.trip.review',
    'status' => 'migrated',
    'module' => 'business-trip',
    'default_role_codes' =>
    array (
    ),
    'risk' => 'low',
    'capability' => 'view',
  ),
  40 =>
  array (
    'route' => 'HRD-BusinessTrip-Management-Detail',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\HRD\\Modules\\BusinessTrip\\Controllers\\BusinessTripVerificationController::DetailPage',
    'methods' =>
    array (
      0 => 'GET',
    ),
    'response' => 'html',
    'workspace' => 'hrd',
    'permission' => 'hrd.trip.review',
    'status' => 'migrated',
    'module' => 'business-trip',
    'default_role_codes' =>
    array (
    ),
    'risk' => 'low',
    'capability' => 'view',
  ),
  41 =>
  array (
    'route' => 'HRD-BusinessTrip-Management-Settlement',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\HRD\\Modules\\BusinessTrip\\Controllers\\BusinessTripVerificationController::SettlementPage',
    'methods' =>
    array (
      0 => 'GET',
    ),
    'response' => 'html',
    'workspace' => 'hrd',
    'permission' => 'hrd.trip.review',
    'status' => 'migrated',
    'module' => 'business-trip',
    'default_role_codes' =>
    array (
    ),
    'risk' => 'low',
    'capability' => 'view',
  ),
  42 =>
  array (
    'route' => 'HRD-BusinessTrip-Detail-Api',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\HRD\\Modules\\BusinessTrip\\Controllers\\BusinessTripVerificationController::DetailApi',
    'methods' =>
    array (
      0 => 'GET',
    ),
    'response' => 'json',
    'workspace' => 'hrd',
    'permission' => 'hrd.trip.review',
    'status' => 'migrated',
    'module' => 'business-trip',
    'default_role_codes' =>
    array (
    ),
    'risk' => 'low',
    'capability' => 'view',
  ),
  43 =>
  array (
    'route' => 'HRD-BusinessTrip-Itinerary-Save',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\HRD\\Modules\\BusinessTrip\\Controllers\\BusinessTripVerificationController::SaveItinerary',
    'methods' =>
    array (
      0 => 'POST',
    ),
    'response' => 'json',
    'workspace' => 'hrd',
    'permission' => 'hrd.trip.review',
    'status' => 'migrated',
    'module' => 'business-trip',
    'default_role_codes' =>
    array (
    ),
    'risk' => 'low',
    'capability' => 'update',
  ),
  44 =>
  array (
    'route' => 'HRD-BusinessTrip-Edit',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\HRD\\Modules\\BusinessTrip\\Controllers\\BusinessTripVerificationController::EditTrip',
    'methods' =>
    array (
      0 => 'POST',
    ),
    'response' => 'json',
    'workspace' => 'hrd',
    'permission' => 'hrd.trip.review',
    'status' => 'migrated',
    'module' => 'business-trip',
    'default_role_codes' =>
    array (
    ),
    'risk' => 'low',
    'capability' => 'view',
  ),
  45 =>
  array (
    'route' => 'HRD-BusinessTrip-Expense-Edit',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\HRD\\Modules\\BusinessTrip\\Controllers\\BusinessTripVerificationController::EditExpenses',
    'methods' =>
    array (
      0 => 'POST',
    ),
    'response' => 'json',
    'workspace' => 'hrd',
    'permission' => 'hrd.trip.review',
    'status' => 'migrated',
    'module' => 'business-trip',
    'default_role_codes' =>
    array (
    ),
    'risk' => 'low',
    'capability' => 'view',
  ),
  46 =>
  array (
    'route' => 'HRD-BusinessTrip-Comment',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\HRD\\Modules\\BusinessTrip\\Controllers\\BusinessTripVerificationController::Comment',
    'methods' =>
    array (
      0 => 'POST',
    ),
    'response' => 'json',
    'workspace' => 'hrd',
    'permission' => 'hrd.trip.comment',
    'status' => 'migrated',
    'module' => 'business-trip',
    'default_role_codes' =>
    array (
    ),
    'risk' => 'low',
    'capability' => 'view',
  ),
  47 =>
  array (
    'route' => 'HRD-BusinessTrip-Self-Comment',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\HRD\\Modules\\BusinessTrip\\Controllers\\BusinessTripVerificationController::SelfComment',
    'methods' =>
    array (
      0 => 'POST',
    ),
    'response' => 'json',
    'workspace' => 'hrd',
    'permission' => 'hrd.trip.self',
    'status' => 'migrated',
    'module' => 'business-trip',
    'default_role_codes' =>
    array (
    ),
    'risk' => 'low',
    'capability' => 'view',
  ),
  48 =>
  array (
    'route' => 'HRD-BusinessTrip-Default-Expense-Api',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\HRD\\Modules\\BusinessTrip\\Controllers\\BusinessTripVerificationController::DefaultExpenseApi',
    'methods' =>
    array (
      0 => 'GET',
    ),
    'response' => 'json',
    'workspace' => 'hrd',
    'permission' => 'hrd.trip.review',
    'status' => 'migrated',
    'module' => 'business-trip',
    'default_role_codes' =>
    array (
    ),
    'risk' => 'low',
    'capability' => 'view',
  ),
  49 =>
  array (
    'route' => 'HRD-BusinessTrip-Default-Expense-Save',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\HRD\\Modules\\BusinessTrip\\Controllers\\BusinessTripVerificationController::SaveDefaultExpense',
    'methods' =>
    array (
      0 => 'POST',
    ),
    'response' => 'json',
    'workspace' => 'hrd',
    'permission' => 'hrd.trip.expense.manage',
    'status' => 'migrated',
    'module' => 'business-trip',
    'default_role_codes' =>
    array (
    ),
    'risk' => 'low',
    'capability' => 'update',
  ),
  50 =>
  array (
    'route' => 'HRD-BusinessTrip-Default-Expense-Archive',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\HRD\\Modules\\BusinessTrip\\Controllers\\BusinessTripVerificationController::ArchiveDefaultExpense',
    'methods' =>
    array (
      0 => 'POST',
    ),
    'response' => 'json',
    'workspace' => 'hrd',
    'permission' => 'hrd.trip.expense.manage',
    'status' => 'migrated',
    'module' => 'business-trip',
    'default_role_codes' =>
    array (
    ),
    'risk' => 'low',
    'capability' => 'view',
  ),
  51 =>
  array (
    'route' => 'HRD-BusinessTrip-Default-Expense-Toggle',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\HRD\\Modules\\BusinessTrip\\Controllers\\BusinessTripVerificationController::ToggleDefaultExpense',
    'methods' =>
    array (
      0 => 'POST',
    ),
    'response' => 'json',
    'workspace' => 'hrd',
    'permission' => 'hrd.trip.expense.manage',
    'status' => 'migrated',
    'module' => 'business-trip',
    'default_role_codes' =>
    array (
    ),
    'risk' => 'low',
    'capability' => 'view',
  ),
  52 =>
  array (
    'route' => 'HRD-BusinessTrip-Document-Download',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\HRD\\Modules\\BusinessTrip\\Controllers\\BusinessTripVerificationController::DocumentDownload',
    'methods' =>
    array (
      0 => 'GET',
    ),
    'response' => 'file',
    'workspace' => 'hrd',
    'permission' => 'hrd.trip.self',
    'status' => 'migrated',
    'module' => 'business-trip',
    'default_role_codes' =>
    array (
    ),
    'risk' => 'medium',
    'capability' => 'export',
  ),
  53 =>
  array (
    'route' => 'HRD-BusinessTrip-Management-Document-Download',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\HRD\\Modules\\BusinessTrip\\Controllers\\BusinessTripVerificationController::ManagementDocumentDownload',
    'methods' =>
    array (
      0 => 'GET',
    ),
    'response' => 'file',
    'workspace' => 'hrd',
    'permission' => 'hrd.trip.review',
    'status' => 'migrated',
    'module' => 'business-trip',
    'default_role_codes' =>
    array (
    ),
    'risk' => 'medium',
    'capability' => 'export',
  ),
  54 =>
  array (
    'route' => 'HRD-ESS',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\HRD\\Modules\\ESS\\Controllers\\EssController::Index',
    'methods' =>
    array (
      0 => 'GET',
    ),
    'response' => 'html',
    'workspace' => 'hrd',
    'permission' => 'hrd.ess.self',
    'status' => 'migrated',
    'module' => 'ess',
    'default_role_codes' =>
    array (
    ),
    'risk' => 'low',
    'capability' => 'view',
  ),
  55 =>
  array (
    'route' => 'HRD-ESS-Api',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\HRD\\Modules\\ESS\\Controllers\\EssController::StatusApi',
    'methods' =>
    array (
      0 => 'GET',
    ),
    'response' => 'json',
    'workspace' => 'hrd',
    'permission' => 'hrd.ess.self',
    'status' => 'migrated',
    'module' => 'ess',
    'default_role_codes' =>
    array (
    ),
    'risk' => 'low',
    'capability' => 'view',
  ),
  56 =>
  array (
    'route' => 'HRD-ESS-Profile',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\HRD\\Modules\\ESS\\Controllers\\EssController::ProfilePage',
    'methods' =>
    array (
      0 => 'GET',
    ),
    'response' => 'html',
    'workspace' => 'hrd',
    'permission' => 'hrd.ess.self',
    'status' => 'migrated',
    'module' => 'ess',
    'default_role_codes' =>
    array (
    ),
    'risk' => 'low',
    'capability' => 'view',
  ),
  57 =>
  array (
    'route' => 'HRD-ESS-Profile-Update',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\HRD\\Modules\\ESS\\Controllers\\EssController::ProfileUpdate',
    'methods' =>
    array (
      0 => 'POST',
    ),
    'response' => 'json',
    'workspace' => 'hrd',
    'permission' => 'hrd.ess.self',
    'status' => 'migrated',
    'module' => 'ess',
    'default_role_codes' =>
    array (
    ),
    'risk' => 'low',
    'capability' => 'update',
  ),
  58 =>
  array (
    'route' => 'HRD-ESS-Downloads',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\HRD\\Modules\\ESS\\Controllers\\EssController::DownloadsPage',
    'methods' =>
    array (
      0 => 'GET',
    ),
    'response' => 'html',
    'workspace' => 'hrd',
    'permission' => 'hrd.ess.self',
    'status' => 'migrated',
    'module' => 'ess',
    'default_role_codes' =>
    array (
    ),
    'risk' => 'low',
    'capability' => 'view',
  ),
  59 =>
  array (
    'route' => 'HRD-ESS-Document-Download',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\HRD\\Modules\\ESS\\Controllers\\EssController::DocumentDownload',
    'methods' =>
    array (
      0 => 'GET',
    ),
    'response' => 'file',
    'workspace' => 'hrd',
    'permission' => 'hrd.ess.self',
    'status' => 'migrated',
    'module' => 'ess',
    'default_role_codes' =>
    array (
    ),
    'risk' => 'medium',
    'capability' => 'export',
  ),
  60 =>
  array (
    'route' => 'HRD-ESS-Documents-Admin',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\HRD\\Modules\\ESS\\Controllers\\EssController::DocumentsAdminPage',
    'methods' =>
    array (
      0 => 'GET',
    ),
    'response' => 'html',
    'workspace' => 'hrd',
    'permission' => 'hrd.employee.manage',
    'status' => 'migrated',
    'module' => 'ess',
    'default_role_codes' =>
    array (
    ),
    'risk' => 'low',
    'capability' => 'view',
  ),
  61 =>
  array (
    'route' => 'HRD-ESS-Document-Upload',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\HRD\\Modules\\ESS\\Controllers\\EssController::DocumentUpload',
    'methods' =>
    array (
      0 => 'POST',
    ),
    'response' => 'json',
    'workspace' => 'hrd',
    'permission' => 'hrd.employee.manage',
    'status' => 'migrated',
    'module' => 'ess',
    'default_role_codes' =>
    array (
    ),
    'risk' => 'low',
    'capability' => 'create',
  ),
  62 =>
  array (
    'route' => 'HRD-ESS-Document-Archive',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\HRD\\Modules\\ESS\\Controllers\\EssController::DocumentArchive',
    'methods' =>
    array (
      0 => 'POST',
    ),
    'response' => 'json',
    'workspace' => 'hrd',
    'permission' => 'hrd.employee.manage',
    'status' => 'migrated',
    'module' => 'ess',
    'default_role_codes' =>
    array (
    ),
    'risk' => 'low',
    'capability' => 'view',
  ),
  63 =>
  array (
    'route' => 'HRD-ESS-Document-Admin-Download',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\HRD\\Modules\\ESS\\Controllers\\EssController::ManagementDocumentDownload',
    'methods' =>
    array (
      0 => 'GET',
    ),
    'response' => 'file',
    'workspace' => 'hrd',
    'permission' => 'hrd.employee.manage',
    'status' => 'migrated',
    'module' => 'ess',
    'default_role_codes' =>
    array (
    ),
    'risk' => 'medium',
    'capability' => 'export',
  ),
  64 =>
  array (
    'route' => 'HRD-Guide',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\HRD\\Modules\\Guide\\Controllers\\GuideController::Index',
    'methods' =>
    array (
      0 => 'GET',
    ),
    'response' => 'html',
    'workspace' => 'hrd',
    'permission' => 'hrd.guide.view',
    'status' => 'migrated',
    'module' => 'guide',
    'default_role_codes' =>
    array (
    ),
    'risk' => 'low',
    'capability' => 'view',
  ),
  65 =>
  array (
    'route' => 'HRD-Guide-Detail',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\HRD\\Modules\\Guide\\Controllers\\GuideController::detail',
    'methods' =>
    array (
      0 => 'GET',
    ),
    'response' => 'html',
    'workspace' => 'hrd',
    'permission' => 'hrd.guide.view',
    'status' => 'migrated',
    'module' => 'guide',
    'default_role_codes' =>
    array (
    ),
    'risk' => 'low',
    'capability' => 'view',
  ),
  66 =>
  array (
    'route' => 'HRD-Karyawan',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\HRD\\Modules\\Identity\\Controllers\\IdentityController::Index',
    'methods' =>
    array (
      0 => 'GET',
    ),
    'response' => 'html',
    'workspace' => 'hrd',
    'permission' => 'hrd.employee.view',
    'status' => 'migrated',
    'module' => 'identity',
    'default_role_codes' =>
    array (
    ),
    'risk' => 'low',
    'capability' => 'view',
  ),
  67 =>
  array (
    'route' => 'HRD-Karyawan-Api',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\HRD\\Modules\\Identity\\Controllers\\IdentityController::IndexApi',
    'methods' =>
    array (
      0 => 'GET',
    ),
    'response' => 'json',
    'workspace' => 'hrd',
    'permission' => 'hrd.employee.view',
    'status' => 'migrated',
    'module' => 'identity',
    'default_role_codes' =>
    array (
    ),
    'risk' => 'low',
    'capability' => 'view',
  ),
  68 =>
  array (
    'route' => 'HRD-Karyawan-Options-Api',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\HRD\\Modules\\Identity\\Controllers\\IdentityController::OptionsApi',
    'methods' =>
    array (
      0 => 'GET',
    ),
    'response' => 'json',
    'workspace' => 'hrd',
    'permission' => 'hrd.employee.manage',
    'status' => 'migrated',
    'module' => 'identity',
    'default_role_codes' =>
    array (
    ),
    'risk' => 'low',
    'capability' => 'view',
  ),
  69 =>
  array (
    'route' => 'HRD-Karyawan-Detail-Api',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\HRD\\Modules\\Identity\\Controllers\\IdentityController::DetailApi',
    'methods' =>
    array (
      0 => 'GET',
    ),
    'response' => 'json',
    'workspace' => 'hrd',
    'permission' => 'hrd.employee.manage',
    'status' => 'migrated',
    'module' => 'identity',
    'default_role_codes' =>
    array (
    ),
    'risk' => 'low',
    'capability' => 'view',
  ),
  70 =>
  array (
    'route' => 'HRD-Karyawan-IDCard',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\HRD\\Modules\\Identity\\Controllers\\IdentityController::IdCard',
    'methods' =>
    array (
      0 => 'GET',
    ),
    'response' => 'html',
    'workspace' => 'hrd',
    'permission' => 'hrd.employee.view',
    'status' => 'migrated',
    'module' => 'identity',
    'default_role_codes' =>
    array (
    ),
    'risk' => 'low',
    'capability' => 'view',
  ),
  71 =>
  array (
    'route' => 'HRD-Karyawan-CRUD',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\HRD\\Modules\\Identity\\Controllers\\IdentityController::create',
    'methods' =>
    array (
      0 => 'POST',
    ),
    'response' => 'json',
    'workspace' => 'hrd',
    'permission' => 'hrd.employee.manage',
    'status' => 'migrated',
    'module' => 'identity',
    'default_role_codes' =>
    array (
    ),
    'risk' => 'low',
    'capability' => 'update',
  ),
  72 =>
  array (
    'route' => 'HRD-Karyawan-Update',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\HRD\\Modules\\Identity\\Controllers\\IdentityController::update',
    'methods' =>
    array (
      0 => 'POST',
    ),
    'response' => 'json',
    'workspace' => 'hrd',
    'permission' => 'hrd.employee.manage',
    'status' => 'migrated',
    'module' => 'identity',
    'default_role_codes' =>
    array (
    ),
    'risk' => 'low',
    'capability' => 'update',
  ),
  73 =>
  array (
    'route' => 'HRD-Karyawan-Activate-Pending',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\HRD\\Modules\\Identity\\Controllers\\IdentityController::activatePending',
    'methods' =>
    array (
      0 => 'POST',
    ),
    'response' => 'json',
    'workspace' => 'hrd',
    'permission' => 'hrd.employee.manage',
    'status' => 'migrated',
    'module' => 'identity',
    'default_role_codes' =>
    array (
    ),
    'risk' => 'low',
    'capability' => 'update',
  ),
  74 =>
  array (
    'route' => 'HRD-Karyawan-Bulk-Status',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\HRD\\Modules\\Identity\\Controllers\\IdentityController::bulkStatus',
    'methods' =>
    array (
      0 => 'POST',
    ),
    'response' => 'json',
    'workspace' => 'hrd',
    'permission' => 'hrd.employee.manage',
    'status' => 'migrated',
    'module' => 'identity',
    'default_role_codes' =>
    array (
    ),
    'risk' => 'low',
    'capability' => 'view',
  ),
  75 =>
  array (
    'route' => 'HRD-Karyawan-Separate',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\HRD\\Modules\\Identity\\Controllers\\IdentityController::separate',
    'methods' =>
    array (
      0 => 'POST',
    ),
    'response' => 'json',
    'workspace' => 'hrd',
    'permission' => 'hrd.employee.manage',
    'status' => 'migrated',
    'module' => 'identity',
    'default_role_codes' =>
    array (
    ),
    'risk' => 'low',
    'capability' => 'view',
  ),
  76 =>
  array (
    'route' => 'HRD-Karyawan-Archive',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\HRD\\Modules\\Identity\\Controllers\\IdentityController::archive',
    'methods' =>
    array (
      0 => 'POST',
    ),
    'response' => 'json',
    'workspace' => 'hrd',
    'permission' => 'hrd.employee.manage',
    'status' => 'migrated',
    'module' => 'identity',
    'default_role_codes' =>
    array (
    ),
    'risk' => 'low',
    'capability' => 'view',
  ),
  77 =>
  array (
    'route' => 'HRD-Karyawan-Login-As',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\HRD\\Modules\\Identity\\Controllers\\IdentityController::loginAs',
    'methods' =>
    array (
      0 => 'POST',
    ),
    'response' => 'redirect',
    'workspace' => 'hrd',
    'permission' => 'hrd.employee.manage',
    'status' => 'migrated',
    'module' => 'identity',
    'default_role_codes' =>
    array (
    ),
    'risk' => 'low',
    'capability' => 'view',
  ),
  78 =>
  array (
    'route' => 'HRD-Identity-Employees',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\HRD\\Modules\\Identity\\Controllers\\IdentityController::Index',
    'methods' =>
    array (
      0 => 'GET',
    ),
    'response' => 'html',
    'workspace' => 'hrd',
    'permission' => 'hrd.employee.view',
    'status' => 'migrated',
    'module' => 'identity',
    'default_role_codes' =>
    array (
    ),
    'risk' => 'low',
    'capability' => 'view',
  ),
  79 =>
  array (
    'route' => 'HRD-Identity-Employees-Api',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\HRD\\Modules\\Identity\\Controllers\\IdentityController::IndexApi',
    'methods' =>
    array (
      0 => 'GET',
    ),
    'response' => 'json',
    'workspace' => 'hrd',
    'permission' => 'hrd.employee.view',
    'status' => 'migrated',
    'module' => 'identity',
    'default_role_codes' =>
    array (
    ),
    'risk' => 'low',
    'capability' => 'view',
  ),
  80 =>
  array (
    'route' => 'HRD-Identity-Link',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\HRD\\Modules\\Identity\\Controllers\\IdentityController::link',
    'methods' =>
    array (
      0 => 'POST',
    ),
    'response' => 'json',
    'workspace' => 'hrd',
    'permission' => 'hrd.employee.manage',
    'status' => 'migrated',
    'module' => 'identity',
    'default_role_codes' =>
    array (
    ),
    'risk' => 'low',
    'capability' => 'view',
  ),
  81 =>
  array (
    'route' => 'HRD-Identity-Roles',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\HRD\\Modules\\Identity\\Controllers\\IdentityController::assignRole',
    'methods' =>
    array (
      0 => 'POST',
    ),
    'response' => 'json',
    'workspace' => 'hrd',
    'permission' => 'hrd.role.manage',
    'status' => 'migrated',
    'module' => 'identity',
    'default_role_codes' =>
    array (
    ),
    'risk' => 'low',
    'capability' => 'view',
  ),
  82 =>
  array (
    'route' => 'HRD-Identity-Roles-Revoke',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\HRD\\Modules\\Identity\\Controllers\\IdentityController::revokeRole',
    'methods' =>
    array (
      0 => 'DELETE',
    ),
    'response' => 'json',
    'workspace' => 'hrd',
    'permission' => 'hrd.role.manage',
    'status' => 'migrated',
    'module' => 'identity',
    'default_role_codes' =>
    array (
    ),
    'risk' => 'low',
    'capability' => 'view',
  ),
  83 =>
  array (
    'route' => 'HRD-Leave',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\HRD\\Modules\\Leave\\Controllers\\LeaveController::Index',
    'methods' =>
    array (
      0 => 'GET',
    ),
    'response' => 'html',
    'workspace' => 'hrd',
    'permission' => 'hrd.leave.self',
    'status' => 'migrated',
    'module' => 'leave',
    'default_role_codes' =>
    array (
    ),
    'risk' => 'low',
    'capability' => 'view',
  ),
  84 =>
  array (
    'route' => 'HRD-Leave-Api',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\HRD\\Modules\\Leave\\Controllers\\LeaveController::StatusApi',
    'methods' =>
    array (
      0 => 'GET',
    ),
    'response' => 'json',
    'workspace' => 'hrd',
    'permission' => 'hrd.leave.self',
    'status' => 'migrated',
    'module' => 'leave',
    'default_role_codes' =>
    array (
    ),
    'risk' => 'low',
    'capability' => 'view',
  ),
  85 =>
  array (
    'route' => 'HRD-Leave-Preview-Api',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\HRD\\Modules\\Leave\\Controllers\\LeaveController::PreviewApi',
    'methods' =>
    array (
      0 => 'GET',
    ),
    'response' => 'json',
    'workspace' => 'hrd',
    'permission' => 'hrd.leave.self',
    'status' => 'migrated',
    'module' => 'leave',
    'default_role_codes' =>
    array (
    ),
    'risk' => 'low',
    'capability' => 'view',
  ),
  86 =>
  array (
    'route' => 'HRD-Leave-Submit',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\HRD\\Modules\\Leave\\Controllers\\LeaveController::Submit',
    'methods' =>
    array (
      0 => 'POST',
    ),
    'response' => 'json',
    'workspace' => 'hrd',
    'permission' => 'hrd.leave.self',
    'status' => 'migrated',
    'module' => 'leave',
    'default_role_codes' =>
    array (
    ),
    'risk' => 'low',
    'capability' => 'update',
  ),
  87 =>
  array (
    'route' => 'HRD-Leave-Update',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\HRD\\Modules\\Leave\\Controllers\\LeaveController::Update',
    'methods' =>
    array (
      0 => 'POST',
    ),
    'response' => 'json',
    'workspace' => 'hrd',
    'permission' => 'hrd.leave.self',
    'status' => 'migrated',
    'module' => 'leave',
    'default_role_codes' =>
    array (
    ),
    'risk' => 'low',
    'capability' => 'update',
  ),
  88 =>
  array (
    'route' => 'HRD-Leave-Cancel',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\HRD\\Modules\\Leave\\Controllers\\LeaveController::Cancel',
    'methods' =>
    array (
      0 => 'POST',
    ),
    'response' => 'json',
    'workspace' => 'hrd',
    'permission' => 'hrd.leave.self',
    'status' => 'migrated',
    'module' => 'leave',
    'default_role_codes' =>
    array (
    ),
    'risk' => 'low',
    'capability' => 'update',
  ),
  89 =>
  array (
    'route' => 'HRD-Permission-Submit',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\HRD\\Modules\\Leave\\Controllers\\LeaveController::PermissionSubmit',
    'methods' =>
    array (
      0 => 'POST',
    ),
    'response' => 'json',
    'workspace' => 'hrd',
    'permission' => 'hrd.permission.self',
    'status' => 'migrated',
    'module' => 'leave',
    'default_role_codes' =>
    array (
    ),
    'risk' => 'low',
    'capability' => 'update',
  ),
  90 =>
  array (
    'route' => 'HRD-Permission-Update',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\HRD\\Modules\\Leave\\Controllers\\LeaveController::PermissionUpdate',
    'methods' =>
    array (
      0 => 'POST',
    ),
    'response' => 'json',
    'workspace' => 'hrd',
    'permission' => 'hrd.permission.self',
    'status' => 'migrated',
    'module' => 'leave',
    'default_role_codes' =>
    array (
    ),
    'risk' => 'low',
    'capability' => 'update',
  ),
  91 =>
  array (
    'route' => 'HRD-Permission-Cancel',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\HRD\\Modules\\Leave\\Controllers\\LeaveController::PermissionCancel',
    'methods' =>
    array (
      0 => 'POST',
    ),
    'response' => 'json',
    'workspace' => 'hrd',
    'permission' => 'hrd.permission.self',
    'status' => 'migrated',
    'module' => 'leave',
    'default_role_codes' =>
    array (
    ),
    'risk' => 'low',
    'capability' => 'update',
  ),
  92 =>
  array (
    'route' => 'HRD-Leave-Management',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\HRD\\Modules\\Leave\\Controllers\\LeaveController::Management',
    'methods' =>
    array (
      0 => 'GET',
    ),
    'response' => 'html',
    'workspace' => 'hrd',
    'permission' => 'hrd.leave.manage',
    'status' => 'migrated',
    'module' => 'leave',
    'default_role_codes' =>
    array (
    ),
    'risk' => 'low',
    'capability' => 'view',
  ),
  93 =>
  array (
    'route' => 'HRD-Leave-Management-Api',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\HRD\\Modules\\Leave\\Controllers\\LeaveController::ManagementApi',
    'methods' =>
    array (
      0 => 'GET',
    ),
    'response' => 'json',
    'workspace' => 'hrd',
    'permission' => 'hrd.leave.manage',
    'status' => 'migrated',
    'module' => 'leave',
    'default_role_codes' =>
    array (
    ),
    'risk' => 'low',
    'capability' => 'view',
  ),
  94 =>
  array (
    'route' => 'HRD-Leave-Employee-Summary',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\HRD\\Modules\\Leave\\Controllers\\LeaveController::ManagementEmployeeSummary',
    'methods' =>
    array (
      0 => 'GET',
    ),
    'response' => 'json',
    'workspace' => 'hrd',
    'permission' => 'hrd.leave.manage',
    'status' => 'migrated',
    'module' => 'leave',
    'default_role_codes' =>
    array (
    ),
    'risk' => 'low',
    'capability' => 'view',
  ),
  95 =>
  array (
    'route' => 'HRD-Leave-Policy-Save',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\HRD\\Modules\\Leave\\Controllers\\LeaveController::PolicySave',
    'methods' =>
    array (
      0 => 'POST',
    ),
    'response' => 'json',
    'workspace' => 'hrd',
    'permission' => 'hrd.leave.manage',
    'status' => 'migrated',
    'module' => 'leave',
    'default_role_codes' =>
    array (
    ),
    'risk' => 'low',
    'capability' => 'update',
  ),
  96 =>
  array (
    'route' => 'HRD-Leave-Management-Decide',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\HRD\\Modules\\Leave\\Controllers\\LeaveController::ManagementDecide',
    'methods' =>
    array (
      0 => 'POST',
    ),
    'response' => 'json',
    'workspace' => 'hrd',
    'permission' => 'hrd.leave.manage',
    'status' => 'migrated',
    'module' => 'leave',
    'default_role_codes' =>
    array (
    ),
    'risk' => 'high',
    'capability' => 'approve',
  ),
  97 =>
  array (
    'route' => 'HRD-Leave-Management-Bulk-Decide',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\HRD\\Modules\\Leave\\Controllers\\LeaveController::ManagementBulkDecide',
    'methods' =>
    array (
      0 => 'POST',
    ),
    'response' => 'json',
    'workspace' => 'hrd',
    'permission' => 'hrd.leave.manage',
    'status' => 'migrated',
    'module' => 'leave',
    'default_role_codes' =>
    array (
    ),
    'risk' => 'high',
    'capability' => 'approve',
  ),
  98 =>
  array (
    'route' => 'HRD-Organisasi',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\HRD\\Modules\\MasterData\\Controllers\\MasterDataController::Index',
    'methods' =>
    array (
      0 => 'GET',
    ),
    'response' => 'html',
    'workspace' => 'hrd',
    'permission' => 'hrd.master.view',
    'status' => 'migrated',
    'module' => 'master-data',
    'default_role_codes' =>
    array (
    ),
    'risk' => 'low',
    'capability' => 'view',
  ),
  99 =>
  array (
    'route' => 'HRD-MasterData-Index',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\HRD\\Modules\\MasterData\\Controllers\\MasterDataController::Index',
    'methods' =>
    array (
      0 => 'GET',
    ),
    'response' => 'html',
    'workspace' => 'hrd',
    'permission' => 'hrd.master.view',
    'status' => 'migrated',
    'module' => 'master-data',
    'default_role_codes' =>
    array (
    ),
    'risk' => 'low',
    'capability' => 'view',
  ),
  100 =>
  array (
    'route' => 'HRD-Organisasi-Api',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\HRD\\Modules\\MasterData\\Controllers\\MasterDataController::IndexApi',
    'methods' =>
    array (
      0 => 'GET',
    ),
    'response' => 'json',
    'workspace' => 'hrd',
    'permission' => 'hrd.master.view',
    'status' => 'migrated',
    'module' => 'master-data',
    'default_role_codes' =>
    array (
    ),
    'risk' => 'low',
    'capability' => 'view',
  ),
  101 =>
  array (
    'route' => 'HRD-MasterData-Index-Api',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\HRD\\Modules\\MasterData\\Controllers\\MasterDataController::IndexApi',
    'methods' =>
    array (
      0 => 'GET',
    ),
    'response' => 'json',
    'workspace' => 'hrd',
    'permission' => 'hrd.master.view',
    'status' => 'migrated',
    'module' => 'master-data',
    'default_role_codes' =>
    array (
    ),
    'risk' => 'low',
    'capability' => 'view',
  ),
  102 =>
  array (
    'route' => 'HRD-Organisasi-Save',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\HRD\\Modules\\MasterData\\Controllers\\MasterDataController::save',
    'methods' =>
    array (
      0 => 'POST',
    ),
    'response' => 'json',
    'workspace' => 'hrd',
    'permission' => 'hrd.master.manage',
    'status' => 'migrated',
    'module' => 'master-data',
    'default_role_codes' =>
    array (
    ),
    'risk' => 'low',
    'capability' => 'update',
  ),
  103 =>
  array (
    'route' => 'HRD-MasterData-Department',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\HRD\\Modules\\MasterData\\Controllers\\MasterDataController::department',
    'methods' =>
    array (
      0 => 'POST',
    ),
    'response' => 'json',
    'workspace' => 'hrd',
    'permission' => 'hrd.master.manage',
    'status' => 'migrated',
    'module' => 'master-data',
    'default_role_codes' =>
    array (
    ),
    'risk' => 'low',
    'capability' => 'view',
  ),
  104 =>
  array (
    'route' => 'HRD-MasterData-Assignment',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\HRD\\Modules\\MasterData\\Controllers\\MasterDataController::assignment',
    'methods' =>
    array (
      0 => 'POST',
    ),
    'response' => 'json',
    'workspace' => 'hrd',
    'permission' => 'hrd.assignment.manage',
    'status' => 'migrated',
    'module' => 'master-data',
    'default_role_codes' =>
    array (
    ),
    'risk' => 'low',
    'capability' => 'view',
  ),
  105 =>
  array (
    'route' => 'HRD-Organisasi-Assignment',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\HRD\\Modules\\MasterData\\Controllers\\MasterDataController::assignment',
    'methods' =>
    array (
      0 => 'POST',
    ),
    'response' => 'json',
    'workspace' => 'hrd',
    'permission' => 'hrd.assignment.manage',
    'status' => 'migrated',
    'module' => 'master-data',
    'default_role_codes' =>
    array (
    ),
    'risk' => 'low',
    'capability' => 'view',
  ),
  106 =>
  array (
    'route' => 'HRD-Organisasi-Employee-Api',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\HRD\\Modules\\MasterData\\Controllers\\MasterDataController::employeeApi',
    'methods' =>
    array (
      0 => 'GET',
    ),
    'response' => 'json',
    'workspace' => 'hrd',
    'permission' => 'hrd.assignment.view',
    'status' => 'migrated',
    'module' => 'master-data',
    'default_role_codes' =>
    array (
    ),
    'risk' => 'low',
    'capability' => 'view',
  ),
  107 =>
  array (
    'route' => 'HRD-Organisasi-Archive',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\HRD\\Modules\\MasterData\\Controllers\\MasterDataController::archive',
    'methods' =>
    array (
      0 => 'POST',
    ),
    'response' => 'json',
    'workspace' => 'hrd',
    'permission' => 'hrd.master.manage',
    'status' => 'migrated',
    'module' => 'master-data',
    'default_role_codes' =>
    array (
    ),
    'risk' => 'low',
    'capability' => 'view',
  ),
  108 =>
  array (
    'route' => 'HRD-MasterData-Archive',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\HRD\\Modules\\MasterData\\Controllers\\MasterDataController::archive',
    'methods' =>
    array (
      0 => 'POST',
    ),
    'response' => 'json',
    'workspace' => 'hrd',
    'permission' => 'hrd.master.manage',
    'status' => 'migrated',
    'module' => 'master-data',
    'default_role_codes' =>
    array (
    ),
    'risk' => 'low',
    'capability' => 'view',
  ),
  109 =>
  array (
    'route' => 'HRD-Organisasi-Restore',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\HRD\\Modules\\MasterData\\Controllers\\MasterDataController::restore',
    'methods' =>
    array (
      0 => 'POST',
    ),
    'response' => 'json',
    'workspace' => 'hrd',
    'permission' => 'hrd.master.manage',
    'status' => 'migrated',
    'module' => 'master-data',
    'default_role_codes' =>
    array (
    ),
    'risk' => 'low',
    'capability' => 'restore',
  ),
  110 =>
  array (
    'route' => 'HRD-Overtime',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\HRD\\Modules\\Overtime\\Controllers\\OvertimeController::Index',
    'methods' =>
    array (
      0 => 'GET',
    ),
    'response' => 'html',
    'workspace' => 'hrd',
    'permission' => 'hrd.overtime.self',
    'status' => 'migrated',
    'module' => 'overtime',
    'default_role_codes' =>
    array (
    ),
    'risk' => 'low',
    'capability' => 'view',
  ),
  111 =>
  array (
    'route' => 'HRD-Overtime-Api',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\HRD\\Modules\\Overtime\\Controllers\\OvertimeController::StatusApi',
    'methods' =>
    array (
      0 => 'GET',
    ),
    'response' => 'json',
    'workspace' => 'hrd',
    'permission' => 'hrd.overtime.self',
    'status' => 'migrated',
    'module' => 'overtime',
    'default_role_codes' =>
    array (
    ),
    'risk' => 'low',
    'capability' => 'view',
  ),
  112 =>
  array (
    'route' => 'HRD-Overtime-Submit',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\HRD\\Modules\\Overtime\\Controllers\\OvertimeController::Submit',
    'methods' =>
    array (
      0 => 'POST',
    ),
    'response' => 'json',
    'workspace' => 'hrd',
    'permission' => 'hrd.overtime.self',
    'status' => 'migrated',
    'module' => 'overtime',
    'default_role_codes' =>
    array (
    ),
    'risk' => 'low',
    'capability' => 'update',
  ),
  113 =>
  array (
    'route' => 'HRD-Overtime-Update',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\HRD\\Modules\\Overtime\\Controllers\\OvertimeController::Update',
    'methods' =>
    array (
      0 => 'POST',
    ),
    'response' => 'json',
    'workspace' => 'hrd',
    'permission' => 'hrd.overtime.self',
    'status' => 'migrated',
    'module' => 'overtime',
    'default_role_codes' =>
    array (
    ),
    'risk' => 'low',
    'capability' => 'update',
  ),
  114 =>
  array (
    'route' => 'HRD-Overtime-Cancel',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\HRD\\Modules\\Overtime\\Controllers\\OvertimeController::Cancel',
    'methods' =>
    array (
      0 => 'POST',
    ),
    'response' => 'json',
    'workspace' => 'hrd',
    'permission' => 'hrd.overtime.self',
    'status' => 'migrated',
    'module' => 'overtime',
    'default_role_codes' =>
    array (
    ),
    'risk' => 'low',
    'capability' => 'update',
  ),
  115 =>
  array (
    'route' => 'HRD-Overtime-Order',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\HRD\\Modules\\Overtime\\Controllers\\OvertimeController::OrderRemoved',
    'methods' =>
    array (
      0 => 'POST',
    ),
    'response' => 'json',
    'workspace' => 'hrd',
    'permission' => 'hrd.overtime.manage',
    'status' => 'migrated',
    'module' => 'overtime',
    'default_role_codes' =>
    array (
    ),
    'risk' => 'low',
    'capability' => 'update',
  ),
  116 =>
  array (
    'route' => 'HRD-Overtime-Limit',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\HRD\\Modules\\Overtime\\Controllers\\OvertimeController::UpdateLimit',
    'methods' =>
    array (
      0 => 'POST',
    ),
    'response' => 'json',
    'workspace' => 'hrd',
    'permission' => 'hrd.overtime.rule.manage',
    'status' => 'migrated',
    'module' => 'overtime',
    'default_role_codes' =>
    array (
    ),
    'risk' => 'low',
    'capability' => 'update',
  ),
  117 =>
  array (
    'route' => 'HRD-Overtime-Justification-Save',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\HRD\\Modules\\Overtime\\Controllers\\OvertimeController::JustificationSave',
    'methods' =>
    array (
      0 => 'POST',
    ),
    'response' => 'json',
    'workspace' => 'hrd',
    'permission' => 'hrd.overtime.manage',
    'status' => 'migrated',
    'module' => 'overtime',
    'default_role_codes' =>
    array (
    ),
    'risk' => 'low',
    'capability' => 'update',
  ),
  118 =>
  array (
    'route' => 'HRD-Overtime-Justification-Toggle',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\HRD\\Modules\\Overtime\\Controllers\\OvertimeController::JustificationToggle',
    'methods' =>
    array (
      0 => 'POST',
    ),
    'response' => 'json',
    'workspace' => 'hrd',
    'permission' => 'hrd.overtime.manage',
    'status' => 'migrated',
    'module' => 'overtime',
    'default_role_codes' =>
    array (
    ),
    'risk' => 'low',
    'capability' => 'view',
  ),
  119 =>
  array (
    'route' => 'HRD-Overtime-Justification-Delete',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\HRD\\Modules\\Overtime\\Controllers\\OvertimeController::JustificationDelete',
    'methods' =>
    array (
      0 => 'POST',
    ),
    'response' => 'json',
    'workspace' => 'hrd',
    'permission' => 'hrd.overtime.manage',
    'status' => 'migrated',
    'module' => 'overtime',
    'default_role_codes' =>
    array (
    ),
    'risk' => 'high',
    'capability' => 'delete',
  ),
  120 =>
  array (
    'route' => 'HRD-Overtime-Management-Decide',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\HRD\\Modules\\Overtime\\Controllers\\OvertimeController::ManagementDecide',
    'methods' =>
    array (
      0 => 'POST',
    ),
    'response' => 'json',
    'workspace' => 'hrd',
    'permission' => 'hrd.overtime.manage',
    'status' => 'migrated',
    'module' => 'overtime',
    'default_role_codes' =>
    array (
    ),
    'risk' => 'high',
    'capability' => 'approve',
  ),
  121 =>
  array (
    'route' => 'HRD-Overtime-Management-Bulk-Decide',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\HRD\\Modules\\Overtime\\Controllers\\OvertimeController::ManagementBulkDecide',
    'methods' =>
    array (
      0 => 'POST',
    ),
    'response' => 'json',
    'workspace' => 'hrd',
    'permission' => 'hrd.overtime.manage',
    'status' => 'migrated',
    'module' => 'overtime',
    'default_role_codes' =>
    array (
    ),
    'risk' => 'high',
    'capability' => 'approve',
  ),
  122 =>
  array (
    'route' => 'HRD-Overtime-Employee-Summary',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\HRD\\Modules\\Overtime\\Controllers\\OvertimeController::ManagementEmployeeSummary',
    'methods' =>
    array (
      0 => 'GET',
    ),
    'response' => 'json',
    'workspace' => 'hrd',
    'permission' => 'hrd.overtime.manage',
    'status' => 'migrated',
    'module' => 'overtime',
    'default_role_codes' =>
    array (
    ),
    'risk' => 'low',
    'capability' => 'view',
  ),
  123 =>
  array (
    'route' => 'HRD-Overtime-Management-Data',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\HRD\\Modules\\Overtime\\Controllers\\OvertimeController::ManagementData',
    'methods' =>
    array (
      0 => 'GET',
    ),
    'response' => 'json',
    'workspace' => 'hrd',
    'permission' => 'hrd.overtime.manage',
    'status' => 'migrated',
    'module' => 'overtime',
    'default_role_codes' =>
    array (
    ),
    'risk' => 'low',
    'capability' => 'view',
  ),
  124 =>
  array (
    'route' => 'HRD-Overtime-Management-XLSX',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\HRD\\Modules\\Overtime\\Controllers\\OvertimeController::ManagementExcelExport',
    'methods' =>
    array (
      0 => 'GET',
    ),
    'response' => 'file',
    'workspace' => 'hrd',
    'permission' => 'hrd.overtime.manage',
    'status' => 'migrated',
    'module' => 'overtime',
    'default_role_codes' =>
    array (
    ),
    'risk' => 'medium',
    'capability' => 'export',
  ),
  125 =>
  array (
    'route' => 'HRD-Overtime-Management',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\HRD\\Modules\\Overtime\\Controllers\\OvertimeController::Recap',
    'methods' =>
    array (
      0 => 'GET',
    ),
    'response' => 'html',
    'workspace' => 'hrd',
    'permission' => 'hrd.overtime.manage',
    'status' => 'migrated',
    'module' => 'overtime',
    'default_role_codes' =>
    array (
    ),
    'risk' => 'low',
    'capability' => 'view',
  ),
  126 =>
  array (
    'route' => 'HRD-Overtime-Recap',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\HRD\\Modules\\Overtime\\Controllers\\OvertimeController::Recap',
    'methods' =>
    array (
      0 => 'GET',
    ),
    'response' => 'html',
    'workspace' => 'hrd',
    'permission' => 'hrd.overtime.manage',
    'status' => 'migrated',
    'module' => 'overtime',
    'default_role_codes' =>
    array (
    ),
    'risk' => 'low',
    'capability' => 'view',
  ),
  127 =>
  array (
    'route' => 'HRD-Overtime-Pdf',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\HRD\\Modules\\Overtime\\Controllers\\OvertimeController::Pdf',
    'methods' =>
    array (
      0 => 'GET',
    ),
    'response' => 'html',
    'workspace' => 'hrd',
    'permission' => 'hrd.overtime.view',
    'status' => 'migrated',
    'module' => 'overtime',
    'default_role_codes' =>
    array (
    ),
    'risk' => 'medium',
    'capability' => 'export',
  ),
  128 =>
  array (
    'route' => 'HRD-Overtime-Management-Pdf',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\HRD\\Modules\\Overtime\\Controllers\\OvertimeController::Pdf',
    'methods' =>
    array (
      0 => 'GET',
    ),
    'response' => 'html',
    'workspace' => 'hrd',
    'permission' => 'hrd.overtime.manage',
    'status' => 'migrated',
    'module' => 'overtime',
    'default_role_codes' =>
    array (
    ),
    'risk' => 'medium',
    'capability' => 'export',
  ),
  129 =>
  array (
    'route' => 'HRD-Payroll',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\HRD\\Modules\\Payroll\\Controllers\\PayrollController::Index',
    'methods' =>
    array (
      0 => 'GET',
    ),
    'response' => 'html',
    'workspace' => 'hrd',
    'permission' => 'hrd.payroll.prepare',
    'status' => 'migrated',
    'module' => 'payroll',
    'default_role_codes' =>
    array (
    ),
    'risk' => 'low',
    'capability' => 'view',
  ),
  130 =>
  array (
    'route' => 'HRD-Payroll-Period',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\HRD\\Modules\\Payroll\\Controllers\\PayrollController::CreatePeriod',
    'methods' =>
    array (
      0 => 'POST',
    ),
    'response' => 'json',
    'workspace' => 'hrd',
    'permission' => 'hrd.payroll.prepare',
    'status' => 'migrated',
    'module' => 'payroll',
    'default_role_codes' =>
    array (
    ),
    'risk' => 'low',
    'capability' => 'view',
  ),
  131 =>
  array (
    'route' => 'HRD-Payroll-Calculate',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\HRD\\Modules\\Payroll\\Controllers\\PayrollController::Calculate',
    'methods' =>
    array (
      0 => 'POST',
    ),
    'response' => 'json',
    'workspace' => 'hrd',
    'permission' => 'hrd.payroll.prepare',
    'status' => 'migrated',
    'module' => 'payroll',
    'default_role_codes' =>
    array (
    ),
    'risk' => 'low',
    'capability' => 'view',
  ),
  132 =>
  array (
    'route' => 'HRD-Payroll-Recalculate',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\HRD\\Modules\\Payroll\\Controllers\\PayrollController::Recalculate',
    'methods' =>
    array (
      0 => 'POST',
    ),
    'response' => 'json',
    'workspace' => 'hrd',
    'permission' => 'hrd.payroll.recalculate',
    'status' => 'migrated',
    'module' => 'payroll',
    'default_role_codes' =>
    array (
    ),
    'risk' => 'high',
    'capability' => 'update',
  ),
  133 =>
  array (
    'route' => 'HRD-Payroll-Zero-Confirm',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\HRD\\Modules\\Payroll\\Controllers\\PayrollController::ConfirmZeroQuantity',
    'methods' =>
    array (
      0 => 'POST',
    ),
    'response' => 'json',
    'workspace' => 'hrd',
    'permission' => 'hrd.payroll.zero.confirm',
    'status' => 'migrated',
    'module' => 'payroll',
    'default_role_codes' =>
    array (
    ),
    'risk' => 'high',
    'capability' => 'update',
  ),
  134 =>
  array (
    'route' => 'HRD-Payroll-Finalize',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\HRD\\Modules\\Payroll\\Controllers\\PayrollController::Finalize',
    'methods' =>
    array (
      0 => 'POST',
    ),
    'response' => 'json',
    'workspace' => 'hrd',
    'permission' => 'hrd.payroll.finalize',
    'status' => 'migrated',
    'module' => 'payroll',
    'default_role_codes' =>
    array (
    ),
    'risk' => 'low',
    'capability' => 'view',
  ),
  135 =>
  array (
    'route' => 'HRD-Payroll-Slip',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\HRD\\Modules\\Payroll\\Controllers\\PayrollController::SlipPage',
    'methods' =>
    array (
      0 => 'GET',
    ),
    'response' => 'html',
    'workspace' => 'hrd',
    'permission' => 'hrd.payroll.review',
    'status' => 'migrated',
    'module' => 'payroll',
    'default_role_codes' =>
    array (
    ),
    'risk' => 'low',
    'capability' => 'view',
  ),
  136 =>
  array (
    'route' => 'HRD-Payroll-My-Slips',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\HRD\\Modules\\Payroll\\Controllers\\PayrollController::MySlipsPage',
    'methods' =>
    array (
      0 => 'GET',
    ),
    'response' => 'html',
    'workspace' => 'hrd',
    'permission' => 'hrd.payroll.self',
    'status' => 'migrated',
    'module' => 'payroll',
    'default_role_codes' =>
    array (
    ),
    'risk' => 'low',
    'capability' => 'view',
  ),
  137 =>
  array (
    'route' => 'HRD-Payroll-My-Slip',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\HRD\\Modules\\Payroll\\Controllers\\PayrollController::MySlipPage',
    'methods' =>
    array (
      0 => 'GET',
    ),
    'response' => 'html',
    'workspace' => 'hrd',
    'permission' => 'hrd.payroll.self',
    'status' => 'migrated',
    'module' => 'payroll',
    'default_role_codes' =>
    array (
    ),
    'risk' => 'low',
    'capability' => 'view',
  ),
  138 =>
  array (
    'route' => 'HRD-Payroll-Review',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\HRD\\Modules\\Payroll\\Controllers\\PayrollController::ReviewPage',
    'methods' =>
    array (
      0 => 'GET',
    ),
    'response' => 'html',
    'workspace' => 'hrd',
    'permission' => 'hrd.payroll.review',
    'status' => 'migrated',
    'module' => 'payroll',
    'default_role_codes' =>
    array (
    ),
    'risk' => 'low',
    'capability' => 'view',
  ),
  139 =>
  array (
    'route' => 'HRD-Payroll-Review-Api',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\HRD\\Modules\\Payroll\\Controllers\\PayrollController::ReviewApi',
    'methods' =>
    array (
      0 => 'GET',
    ),
    'response' => 'json',
    'workspace' => 'hrd',
    'permission' => 'hrd.payroll.review',
    'status' => 'migrated',
    'module' => 'payroll',
    'default_role_codes' =>
    array (
    ),
    'risk' => 'low',
    'capability' => 'view',
  ),
  140 =>
  array (
    'route' => 'HRD-Payroll-Preview',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\HRD\\Modules\\Payroll\\Controllers\\PayrollController::Preview',
    'methods' =>
    array (
      0 => 'POST',
    ),
    'response' => 'json',
    'workspace' => 'hrd',
    'permission' => 'hrd.payroll.review',
    'status' => 'migrated',
    'module' => 'payroll',
    'default_role_codes' =>
    array (
    ),
    'risk' => 'low',
    'capability' => 'view',
  ),
  141 =>
  array (
    'route' => 'HRD-Payroll-Adjustment-Create',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\HRD\\Modules\\Payroll\\Controllers\\PayrollController::CreateAdjustment',
    'methods' =>
    array (
      0 => 'POST',
    ),
    'response' => 'json',
    'workspace' => 'hrd',
    'permission' => 'hrd.payroll.adjustment.one_period.create',
    'status' => 'migrated',
    'module' => 'payroll',
    'default_role_codes' =>
    array (
    ),
    'risk' => 'low',
    'capability' => 'create',
  ),
  142 =>
  array (
    'route' => 'HRD-Payroll-Adjustment-Review',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\HRD\\Modules\\Payroll\\Controllers\\PayrollController::ReviewAdjustment',
    'methods' =>
    array (
      0 => 'POST',
    ),
    'response' => 'json',
    'workspace' => 'hrd',
    'permission' => 'hrd.payroll.adjustment.review',
    'status' => 'migrated',
    'module' => 'payroll',
    'default_role_codes' =>
    array (
    ),
    'risk' => 'low',
    'capability' => 'view',
  ),
  143 =>
  array (
    'route' => 'HRD-Payroll-Review-Submit',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\HRD\\Modules\\Payroll\\Controllers\\PayrollController::SubmitApproval',
    'methods' =>
    array (
      0 => 'POST',
    ),
    'response' => 'json',
    'workspace' => 'hrd',
    'permission' => 'hrd.payroll.review',
    'status' => 'migrated',
    'module' => 'payroll',
    'default_role_codes' =>
    array (
    ),
    'risk' => 'low',
    'capability' => 'update',
  ),
  144 =>
  array (
    'route' => 'HRD-Payroll-Approval-Decision',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\HRD\\Modules\\Payroll\\Controllers\\PayrollController::ApprovalDecision',
    'methods' =>
    array (
      0 => 'POST',
    ),
    'response' => 'json',
    'workspace' => 'hrd',
    'permission' => 'hrd.payroll.approve',
    'status' => 'migrated',
    'module' => 'payroll',
    'default_role_codes' =>
    array (
    ),
    'risk' => 'high',
    'capability' => 'approve',
  ),
  145 =>
  array (
    'route' => 'HRD-Payroll-Policy',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\HRD\\Modules\\Payroll\\Controllers\\PayrollController::SavePolicy',
    'methods' =>
    array (
      0 => 'POST',
    ),
    'response' => 'json',
    'workspace' => 'hrd',
    'permission' => 'hrd.payroll.policy.manage',
    'status' => 'migrated',
    'module' => 'payroll',
    'default_role_codes' =>
    array (
    ),
    'risk' => 'low',
    'capability' => 'view',
  ),
  146 =>
  array (
    'route' => 'HRD-Payroll-Calendar',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\HRD\\Modules\\Payroll\\Controllers\\PayrollController::CalendarIndex',
    'methods' =>
    array (
      0 => 'GET',
    ),
    'response' => 'html',
    'workspace' => 'hrd',
    'permission' => 'hrd.payroll.prepare',
    'status' => 'migrated',
    'module' => 'payroll',
    'default_role_codes' =>
    array (
    ),
    'risk' => 'low',
    'capability' => 'view',
  ),
  147 =>
  array (
    'route' => 'HRD-Payroll-Calendar-Api',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\HRD\\Modules\\Payroll\\Controllers\\PayrollController::CalendarApi',
    'methods' =>
    array (
      0 => 'GET',
    ),
    'response' => 'json',
    'workspace' => 'hrd',
    'permission' => 'hrd.payroll.prepare',
    'status' => 'migrated',
    'module' => 'payroll',
    'default_role_codes' =>
    array (
    ),
    'risk' => 'low',
    'capability' => 'view',
  ),
  148 =>
  array (
    'route' => 'HRD-Payroll-Calendar-Sync',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\HRD\\Modules\\Payroll\\Controllers\\PayrollController::CalendarSync',
    'methods' =>
    array (
      0 => 'POST',
    ),
    'response' => 'json',
    'workspace' => 'hrd',
    'permission' => 'hrd.payroll.policy.manage',
    'status' => 'migrated',
    'module' => 'payroll',
    'default_role_codes' =>
    array (
    ),
    'risk' => 'low',
    'capability' => 'view',
  ),
  149 =>
  array (
    'route' => 'HRD-Payroll-Calendar-Override',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\HRD\\Modules\\Payroll\\Controllers\\PayrollController::CalendarOverride',
    'methods' =>
    array (
      0 => 'POST',
    ),
    'response' => 'json',
    'workspace' => 'hrd',
    'permission' => 'hrd.payroll.policy.manage',
    'status' => 'migrated',
    'module' => 'payroll',
    'default_role_codes' =>
    array (
    ),
    'risk' => 'low',
    'capability' => 'view',
  ),
  150 =>
  array (
    'route' => 'HRD-Payroll-Components',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\HRD\\Modules\\Payroll\\Components\\Controllers\\SalaryComponentController::Index',
    'methods' =>
    array (
      0 => 'GET',
    ),
    'response' => 'html',
    'workspace' => 'hrd',
    'permission' => 'hrd.payroll.component.view',
    'status' => 'migrated',
    'module' => 'payroll',
    'default_role_codes' =>
    array (
    ),
    'risk' => 'low',
    'capability' => 'view',
  ),
  151 =>
  array (
    'route' => 'HRD-Karyawan-Komponen-Gaji',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\HRD\\Modules\\Payroll\\Components\\Controllers\\SalaryComponentController::Index',
    'methods' =>
    array (
      0 => 'GET',
    ),
    'response' => 'html',
    'workspace' => 'hrd',
    'permission' => 'hrd.payroll.component.assign',
    'status' => 'migrated',
    'module' => 'payroll',
    'default_role_codes' =>
    array (
    ),
    'risk' => 'low',
    'capability' => 'view',
  ),
  152 =>
  array (
    'route' => 'HRD-Payroll-Components-Api',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\HRD\\Modules\\Payroll\\Components\\Controllers\\SalaryComponentController::IndexApi',
    'methods' =>
    array (
      0 => 'GET',
    ),
    'response' => 'json',
    'workspace' => 'hrd',
    'permission' => 'hrd.payroll.component.view',
    'status' => 'migrated',
    'module' => 'payroll',
    'default_role_codes' =>
    array (
    ),
    'risk' => 'low',
    'capability' => 'view',
  ),
  153 =>
  array (
    'route' => 'HRD-Karyawan-Komponen-Gaji-Api',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\HRD\\Modules\\Payroll\\Components\\Controllers\\SalaryComponentController::IndexApi',
    'methods' =>
    array (
      0 => 'GET',
    ),
    'response' => 'json',
    'workspace' => 'hrd',
    'permission' => 'hrd.payroll.component.assign',
    'status' => 'migrated',
    'module' => 'payroll',
    'default_role_codes' =>
    array (
    ),
    'risk' => 'low',
    'capability' => 'view',
  ),
  154 =>
  array (
    'route' => 'HRD-Payroll-Component-Options-Api',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\HRD\\Modules\\Payroll\\Components\\Controllers\\SalaryComponentController::OptionsApi',
    'methods' =>
    array (
      0 => 'GET',
    ),
    'response' => 'json',
    'workspace' => 'hrd',
    'permission' => 'hrd.payroll.component.view',
    'status' => 'migrated',
    'module' => 'payroll',
    'default_role_codes' =>
    array (
    ),
    'risk' => 'low',
    'capability' => 'view',
  ),
  155 =>
  array (
    'route' => 'HRD-Karyawan-Komponen-Gaji-Options-Api',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\HRD\\Modules\\Payroll\\Components\\Controllers\\SalaryComponentController::OptionsApi',
    'methods' =>
    array (
      0 => 'GET',
    ),
    'response' => 'json',
    'workspace' => 'hrd',
    'permission' => 'hrd.payroll.component.assign',
    'status' => 'migrated',
    'module' => 'payroll',
    'default_role_codes' =>
    array (
    ),
    'risk' => 'low',
    'capability' => 'view',
  ),
  156 =>
  array (
    'route' => 'HRD-Payroll-Component-CRUD',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\HRD\\Modules\\Payroll\\Components\\Controllers\\SalaryComponentController::SaveComponent',
    'methods' =>
    array (
      0 => 'POST',
    ),
    'response' => 'json',
    'workspace' => 'hrd',
    'permission' => 'hrd.payroll.component.manage',
    'status' => 'migrated',
    'module' => 'payroll',
    'default_role_codes' =>
    array (
    ),
    'risk' => 'low',
    'capability' => 'update',
  ),
  157 =>
  array (
    'route' => 'HRD-Payroll-Level-CRUD',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\HRD\\Modules\\Payroll\\Components\\Controllers\\SalaryComponentController::SaveLevel',
    'methods' =>
    array (
      0 => 'POST',
    ),
    'response' => 'json',
    'workspace' => 'hrd',
    'permission' => 'hrd.payroll.component.manage',
    'status' => 'migrated',
    'module' => 'payroll',
    'default_role_codes' =>
    array (
    ),
    'risk' => 'low',
    'capability' => 'update',
  ),
  158 =>
  array (
    'route' => 'HRD-Payroll-Component-Archive',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\HRD\\Modules\\Payroll\\Components\\Controllers\\SalaryComponentController::ArchiveComponent',
    'methods' =>
    array (
      0 => 'POST',
    ),
    'response' => 'json',
    'workspace' => 'hrd',
    'permission' => 'hrd.payroll.component.manage',
    'status' => 'migrated',
    'module' => 'payroll',
    'default_role_codes' =>
    array (
    ),
    'risk' => 'low',
    'capability' => 'view',
  ),
  159 =>
  array (
    'route' => 'HRD-Payroll-Component-Restore',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\HRD\\Modules\\Payroll\\Components\\Controllers\\SalaryComponentController::RestoreComponent',
    'methods' =>
    array (
      0 => 'POST',
    ),
    'response' => 'json',
    'workspace' => 'hrd',
    'permission' => 'hrd.payroll.component.manage',
    'status' => 'migrated',
    'module' => 'payroll',
    'default_role_codes' =>
    array (
    ),
    'risk' => 'low',
    'capability' => 'restore',
  ),
  160 =>
  array (
    'route' => 'HRD-Payroll-Component-Toggle-System',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\HRD\\Modules\\Payroll\\Components\\Controllers\\SalaryComponentController::ToggleSystemComponent',
    'methods' =>
    array (
      0 => 'POST',
    ),
    'response' => 'json',
    'workspace' => 'hrd',
    'permission' => 'hrd.payroll.component.manage',
    'status' => 'migrated',
    'module' => 'payroll',
    'default_role_codes' =>
    array (
    ),
    'risk' => 'low',
    'capability' => 'view',
  ),
  161 =>
  array (
    'route' => 'HRD-Payroll-Level-Archive',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\HRD\\Modules\\Payroll\\Components\\Controllers\\SalaryComponentController::ArchiveLevel',
    'methods' =>
    array (
      0 => 'POST',
    ),
    'response' => 'json',
    'workspace' => 'hrd',
    'permission' => 'hrd.payroll.component.manage',
    'status' => 'migrated',
    'module' => 'payroll',
    'default_role_codes' =>
    array (
    ),
    'risk' => 'low',
    'capability' => 'view',
  ),
  162 =>
  array (
    'route' => 'HRD-Payroll-Level-Restore',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\HRD\\Modules\\Payroll\\Components\\Controllers\\SalaryComponentController::RestoreLevel',
    'methods' =>
    array (
      0 => 'POST',
    ),
    'response' => 'json',
    'workspace' => 'hrd',
    'permission' => 'hrd.payroll.component.manage',
    'status' => 'migrated',
    'module' => 'payroll',
    'default_role_codes' =>
    array (
    ),
    'risk' => 'low',
    'capability' => 'restore',
  ),
  163 =>
  array (
    'route' => 'HRD-Payroll-Tax-Brackets-Api',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\HRD\\Modules\\Payroll\\Components\\Controllers\\SalaryComponentController::TaxBracketApi',
    'methods' =>
    array (
      0 => 'GET',
    ),
    'response' => 'json',
    'workspace' => 'hrd',
    'permission' => 'hrd.employee.manage',
    'status' => 'migrated',
    'module' => 'payroll',
    'default_role_codes' =>
    array (
    ),
    'risk' => 'low',
    'capability' => 'view',
  ),
  164 =>
  array (
    'route' => 'HRD-Payroll-Tax-Bracket-CRUD',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\HRD\\Modules\\Payroll\\Components\\Controllers\\SalaryComponentController::SaveTaxBracket',
    'methods' =>
    array (
      0 => 'POST',
    ),
    'response' => 'json',
    'workspace' => 'hrd',
    'permission' => 'hrd.payroll.tax.manage',
    'status' => 'migrated',
    'module' => 'payroll',
    'default_role_codes' =>
    array (
    ),
    'risk' => 'low',
    'capability' => 'update',
  ),
  165 =>
  array (
    'route' => 'HRD-Payroll-Tax-Bracket-Archive',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\HRD\\Modules\\Payroll\\Components\\Controllers\\SalaryComponentController::ArchiveTaxBracket',
    'methods' =>
    array (
      0 => 'POST',
    ),
    'response' => 'json',
    'workspace' => 'hrd',
    'permission' => 'hrd.payroll.tax.manage',
    'status' => 'migrated',
    'module' => 'payroll',
    'default_role_codes' =>
    array (
    ),
    'risk' => 'low',
    'capability' => 'view',
  ),
  166 =>
  array (
    'route' => 'HRD-Payroll-Employee-Compensation-Api',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\HRD\\Modules\\Payroll\\Components\\Assignment\\Controllers\\SalaryAssignmentController::EmployeeCompensationApi',
    'methods' =>
    array (
      0 => 'GET',
    ),
    'response' => 'json',
    'workspace' => 'hrd',
    'permission' => 'hrd.payroll.component.assign',
    'status' => 'migrated',
    'module' => 'payroll',
    'default_role_codes' =>
    array (
    ),
    'risk' => 'low',
    'capability' => 'view',
  ),
  167 =>
  array (
    'route' => 'HRD-Payroll-Employee-Options-Api',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\HRD\\Modules\\Payroll\\Components\\Assignment\\Controllers\\SalaryAssignmentController::EmployeeOptionsApi',
    'methods' =>
    array (
      0 => 'GET',
    ),
    'response' => 'json',
    'workspace' => 'hrd',
    'permission' => 'hrd.payroll.component.assign',
    'status' => 'migrated',
    'module' => 'payroll',
    'default_role_codes' =>
    array (
    ),
    'risk' => 'low',
    'capability' => 'view',
  ),
  168 =>
  array (
    'route' => 'HRD-Payroll-Employee-Overview-Api',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\HRD\\Modules\\Payroll\\Components\\Assignment\\Controllers\\SalaryAssignmentController::EmployeeOverviewApi',
    'methods' =>
    array (
      0 => 'GET',
    ),
    'response' => 'json',
    'workspace' => 'hrd',
    'permission' => 'hrd.payroll.component.assign',
    'status' => 'migrated',
    'module' => 'payroll',
    'default_role_codes' =>
    array (
    ),
    'risk' => 'low',
    'capability' => 'view',
  ),
  169 =>
  array (
    'route' => 'HRD-Payroll-Employee-Compensation-CRUD',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\HRD\\Modules\\Payroll\\Components\\Assignment\\Controllers\\SalaryAssignmentController::SaveEmployeeCompensation',
    'methods' =>
    array (
      0 => 'POST',
    ),
    'response' => 'json',
    'workspace' => 'hrd',
    'permission' => 'hrd.payroll.component.assign',
    'status' => 'migrated',
    'module' => 'payroll',
    'default_role_codes' =>
    array (
    ),
    'risk' => 'low',
    'capability' => 'update',
  ),
  170 =>
  array (
    'route' => 'HRD-Payroll-Employee-Compensation-Archive',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\HRD\\Modules\\Payroll\\Components\\Assignment\\Controllers\\SalaryAssignmentController::ArchiveEmployeeCompensation',
    'methods' =>
    array (
      0 => 'POST',
    ),
    'response' => 'json',
    'workspace' => 'hrd',
    'permission' => 'hrd.payroll.component.assign',
    'status' => 'migrated',
    'module' => 'payroll',
    'default_role_codes' =>
    array (
    ),
    'risk' => 'low',
    'capability' => 'view',
  ),
  171 =>
  array (
    'route' => 'HRD-Karyawan-Salary-Api',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\HRD\\Modules\\Payroll\\Components\\Assignment\\Controllers\\SalaryAssignmentController::EmployeeCompensationApi',
    'methods' =>
    array (
      0 => 'GET',
    ),
    'response' => 'json',
    'workspace' => 'hrd',
    'permission' => 'hrd.payroll.component.assign',
    'status' => 'migrated',
    'module' => 'payroll',
    'default_role_codes' =>
    array (
    ),
    'risk' => 'low',
    'capability' => 'view',
  ),
  172 =>
  array (
    'route' => 'HRD-Karyawan-Salary-Options-Api',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\HRD\\Modules\\Payroll\\Components\\Assignment\\Controllers\\SalaryAssignmentController::EmployeeOptionsApi',
    'methods' =>
    array (
      0 => 'GET',
    ),
    'response' => 'json',
    'workspace' => 'hrd',
    'permission' => 'hrd.payroll.component.assign',
    'status' => 'migrated',
    'module' => 'payroll',
    'default_role_codes' =>
    array (
    ),
    'risk' => 'low',
    'capability' => 'view',
  ),
  173 =>
  array (
    'route' => 'HRD-Karyawan-Salary-Overview-Api',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\HRD\\Modules\\Payroll\\Components\\Assignment\\Controllers\\SalaryAssignmentController::EmployeeOverviewApi',
    'methods' =>
    array (
      0 => 'GET',
    ),
    'response' => 'json',
    'workspace' => 'hrd',
    'permission' => 'hrd.payroll.component.assign',
    'status' => 'migrated',
    'module' => 'payroll',
    'default_role_codes' =>
    array (
    ),
    'risk' => 'low',
    'capability' => 'view',
  ),
  174 =>
  array (
    'route' => 'HRD-Karyawan-Salary-CRUD',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\HRD\\Modules\\Payroll\\Components\\Assignment\\Controllers\\SalaryAssignmentController::SaveEmployeeCompensation',
    'methods' =>
    array (
      0 => 'POST',
    ),
    'response' => 'json',
    'workspace' => 'hrd',
    'permission' => 'hrd.payroll.component.assign',
    'status' => 'migrated',
    'module' => 'payroll',
    'default_role_codes' =>
    array (
    ),
    'risk' => 'low',
    'capability' => 'update',
  ),
  175 =>
  array (
    'route' => 'HRD-Karyawan-Salary-Archive',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\HRD\\Modules\\Payroll\\Components\\Assignment\\Controllers\\SalaryAssignmentController::ArchiveEmployeeCompensation',
    'methods' =>
    array (
      0 => 'POST',
    ),
    'response' => 'json',
    'workspace' => 'hrd',
    'permission' => 'hrd.payroll.component.assign',
    'status' => 'migrated',
    'module' => 'payroll',
    'default_role_codes' =>
    array (
    ),
    'risk' => 'low',
    'capability' => 'view',
  ),
  176 =>
  array (
    'route' => 'HRD-Reporting',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\HRD\\Modules\\Reporting\\Controllers\\ReportingController::Index',
    'methods' =>
    array (
      0 => 'GET',
    ),
    'response' => 'html',
    'workspace' => 'hrd',
    'permission' => 'hrd.dashboard.view',
    'status' => 'migrated',
    'module' => 'reporting',
    'default_role_codes' =>
    array (
    ),
    'risk' => 'low',
    'capability' => 'view',
  ),
  177 =>
  array (
    'route' => 'HRD-Reporting-Attendance-Api',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\HRD\\Modules\\Reporting\\Controllers\\ReportingController::AttendanceApi',
    'methods' =>
    array (
      0 => 'GET',
    ),
    'response' => 'json',
    'workspace' => 'hrd',
    'permission' => 'hrd.report.attendance',
    'status' => 'migrated',
    'module' => 'reporting',
    'default_role_codes' =>
    array (
    ),
    'risk' => 'low',
    'capability' => 'view',
  ),
  178 =>
  array (
    'route' => 'HRD-Reporting-Attendance-XLSX',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\HRD\\Modules\\Reporting\\Controllers\\ReportingController::AttendanceExport',
    'methods' =>
    array (
      0 => 'GET',
    ),
    'response' => 'file',
    'workspace' => 'hrd',
    'permission' => 'hrd.report.export',
    'status' => 'migrated',
    'module' => 'reporting',
    'default_role_codes' =>
    array (
    ),
    'risk' => 'medium',
    'capability' => 'export',
  ),
  179 =>
  array (
    'route' => 'HRD-Approval',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\HRD\\Modules\\Workflow\\Controllers\\WorkflowController::Index',
    'methods' =>
    array (
      0 => 'GET',
    ),
    'response' => 'html',
    'workspace' => 'hrd',
    'permission' => 'hrd.approval.inbox',
    'status' => 'migrated',
    'module' => 'workflow',
    'default_role_codes' =>
    array (
    ),
    'risk' => 'high',
    'capability' => 'approve',
  ),
  180 =>
  array (
    'route' => 'HRD-Approval-Api',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\HRD\\Modules\\Workflow\\Controllers\\WorkflowController::InboxApi',
    'methods' =>
    array (
      0 => 'GET',
    ),
    'response' => 'json',
    'workspace' => 'hrd',
    'permission' => 'hrd.approval.inbox',
    'status' => 'migrated',
    'module' => 'workflow',
    'default_role_codes' =>
    array (
    ),
    'risk' => 'high',
    'capability' => 'approve',
  ),
  181 =>
  array (
    'route' => 'HRD-Approval-Detail-Api',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\HRD\\Modules\\Workflow\\Controllers\\WorkflowController::DetailApi',
    'methods' =>
    array (
      0 => 'GET',
    ),
    'response' => 'json',
    'workspace' => 'hrd',
    'permission' => 'hrd.approval.inbox',
    'status' => 'migrated',
    'module' => 'workflow',
    'default_role_codes' =>
    array (
    ),
    'risk' => 'high',
    'capability' => 'approve',
  ),
  182 =>
  array (
    'route' => 'HRD-Approval-Submit',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\HRD\\Modules\\Workflow\\Controllers\\WorkflowController::submit',
    'methods' =>
    array (
      0 => 'POST',
    ),
    'response' => 'json',
    'workspace' => 'hrd',
    'permission' => 'hrd.approval.decide',
    'status' => 'migrated',
    'module' => 'workflow',
    'default_role_codes' =>
    array (
    ),
    'risk' => 'high',
    'capability' => 'approve',
  ),
  183 =>
  array (
    'route' => 'HRD-Approval-Decide',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\HRD\\Modules\\Workflow\\Controllers\\WorkflowController::decide',
    'methods' =>
    array (
      0 => 'POST',
    ),
    'response' => 'json',
    'workspace' => 'hrd',
    'permission' => 'hrd.approval.decide',
    'status' => 'migrated',
    'module' => 'workflow',
    'default_role_codes' =>
    array (
    ),
    'risk' => 'high',
    'capability' => 'approve',
  ),
  184 =>
  array (
    'route' => 'HRD-Notifikasi',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\HRD\\Modules\\Workflow\\Controllers\\WorkflowController::NotificationsPage',
    'methods' =>
    array (
      0 => 'GET',
    ),
    'response' => 'html',
    'workspace' => 'hrd',
    'permission' => 'hrd.notification.view',
    'status' => 'migrated',
    'module' => 'workflow',
    'default_role_codes' =>
    array (
    ),
    'risk' => 'low',
    'capability' => 'view',
  ),
  185 =>
  array (
    'route' => 'HRD-Notifikasi-Api',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\HRD\\Modules\\Workflow\\Controllers\\WorkflowController::notificationsApi',
    'methods' =>
    array (
      0 => 'GET',
    ),
    'response' => 'json',
    'workspace' => 'hrd',
    'permission' => 'hrd.notification.view',
    'status' => 'migrated',
    'module' => 'workflow',
    'default_role_codes' =>
    array (
    ),
    'risk' => 'low',
    'capability' => 'view',
  ),
  186 =>
  array (
    'route' => 'HRD-Notifikasi-Read',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\HRD\\Modules\\Workflow\\Controllers\\WorkflowController::readNotification',
    'methods' =>
    array (
      0 => 'POST',
    ),
    'response' => 'json',
    'workspace' => 'hrd',
    'permission' => 'hrd.notification.view',
    'status' => 'migrated',
    'module' => 'workflow',
    'default_role_codes' =>
    array (
    ),
    'risk' => 'low',
    'capability' => 'view',
  ),
  187 =>
  array (
    'route' => 'HRD-Dashboard',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\HRD\\Modules\\Workspace\\Controllers\\WorkspaceController::Index',
    'methods' =>
    array (
      0 => 'GET',
    ),
    'response' => 'html',
    'workspace' => 'hrd',
    'permission' => 'hrd.workspace.access',
    'status' => 'migrated',
    'module' => 'workspace',
    'default_role_codes' =>
    array (
    ),
    'risk' => 'low',
    'capability' => 'view',
  ),
  188 =>
  array (
    'route' => 'Workspace-Switch',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\HRD\\Modules\\Workspace\\Controllers\\WorkspaceController::switchWorkspace',
    'methods' =>
    array (
      0 => 'POST',
    ),
    'response' => 'redirect',
    'workspace' => 'hrd',
    'permission' => 'hrd.workspace.access',
    'status' => 'migrated',
    'module' => 'workspace',
    'default_role_codes' =>
    array (
    ),
    'risk' => 'low',
    'capability' => 'view',
  ),
  189 =>
  array (
    'route' => 'HRD-Karyawan-Stop-Impersonation',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\HRD\\Modules\\Workspace\\Controllers\\WorkspaceController::stopImpersonation',
    'methods' =>
    array (
      0 => 'POST',
    ),
    'response' => 'redirect',
    'workspace' => 'hrd',
    'permission' => 'hrd.workspace.access',
    'status' => 'migrated',
    'module' => 'workspace',
    'default_role_codes' =>
    array (
    ),
    'risk' => 'low',
    'capability' => 'view',
  ),
  190 =>
  array (
    'route' => 'HRD-Payroll-Tax-Rules',
    'aliases' => array (),
    'handler' => 'app\\HRD\\Modules\\Payroll\\Tax\\Controllers\\TaxRuleController::Index',
    'methods' => array ('GET'),
    'response' => 'html',
    'workspace' => 'hrd',
    'permission' => 'hrd.payroll.tax.view',
    'status' => 'migrated',
    'module' => 'payroll',
    'default_role_codes' => array ('super_admin', 'payroll_admin', 'bendahara'),
    'risk' => 'low',
    'capability' => 'view',
  ),
  191 =>
  array (
    'route' => 'HRD-Payroll-Tax-Rules-Api',
    'aliases' => array (),
    'handler' => 'app\\HRD\\Modules\\Payroll\\Tax\\Controllers\\TaxRuleController::IndexApi',
    'methods' => array ('GET'),
    'response' => 'json',
    'workspace' => 'hrd',
    'permission' => 'hrd.payroll.tax.view',
    'status' => 'migrated',
    'module' => 'payroll',
    'default_role_codes' => array ('super_admin', 'payroll_admin', 'bendahara'),
    'risk' => 'low',
    'capability' => 'view',
  ),
  192 =>
  array (
    'route' => 'HRD-Payroll-Tax-Version-Save',
    'aliases' => array (),
    'handler' => 'app\\HRD\\Modules\\Payroll\\Tax\\Controllers\\TaxRuleController::SaveVersion',
    'methods' => array ('POST'),
    'response' => 'json',
    'workspace' => 'hrd',
    'permission' => 'hrd.payroll.tax.manage',
    'status' => 'migrated',
    'module' => 'payroll',
    'default_role_codes' => array ('super_admin', 'payroll_admin'),
    'risk' => 'medium',
    'capability' => 'update',
  ),
  193 =>
  array (
    'route' => 'HRD-Payroll-Tax-Version-Approve',
    'aliases' => array (),
    'handler' => 'app\\HRD\\Modules\\Payroll\\Tax\\Controllers\\TaxRuleController::ApproveVersion',
    'methods' => array ('POST'),
    'response' => 'json',
    'workspace' => 'hrd',
    'permission' => 'hrd.payroll.tax.approve',
    'status' => 'migrated',
    'module' => 'payroll',
    'default_role_codes' => array ('super_admin', 'bendahara'),
    'risk' => 'high',
    'capability' => 'approve',
  ),
  194 =>
  array (
    'route' => 'HRD-Payroll-Tax-Bracket-Save',
    'aliases' => array (),
    'handler' => 'app\\HRD\\Modules\\Payroll\\Tax\\Controllers\\TaxRuleController::SaveBracket',
    'methods' => array ('POST'),
    'response' => 'json',
    'workspace' => 'hrd',
    'permission' => 'hrd.payroll.tax.manage',
    'status' => 'migrated',
    'module' => 'payroll',
    'default_role_codes' => array ('super_admin', 'payroll_admin'),
    'risk' => 'medium',
    'capability' => 'update',
  ),
  195 =>
  array (
    'route' => 'HRD-Payroll-Tax-Bracket-Archive-Draft',
    'aliases' => array (),
    'handler' => 'app\\HRD\\Modules\\Payroll\\Tax\\Controllers\\TaxRuleController::ArchiveBracket',
    'methods' => array ('POST'),
    'response' => 'json',
    'workspace' => 'hrd',
    'permission' => 'hrd.payroll.tax.manage',
    'status' => 'migrated',
    'module' => 'payroll',
    'default_role_codes' => array ('super_admin', 'payroll_admin'),
    'risk' => 'medium',
    'capability' => 'archive',
  ),
  196 =>
  array (
    'route' => 'HRD-Payroll-Tax-Employees-Api',
    'aliases' => array (),
    'handler' => 'app\\HRD\\Modules\\Payroll\\Tax\\Controllers\\TaxRuleController::EmployeeStatusApi',
    'methods' => array ('GET'),
    'response' => 'json',
    'workspace' => 'hrd',
    'permission' => 'hrd.payroll.tax.manage',
    'status' => 'migrated',
    'module' => 'payroll',
    'default_role_codes' => array ('super_admin', 'payroll_admin'),
    'risk' => 'low',
    'capability' => 'view',
  ),
  197 =>
  array (
    'route' => 'HRD-Payroll-Tax-Employee-PTKP-Save',
    'aliases' => array (),
    'handler' => 'app\\HRD\\Modules\\Payroll\\Tax\\Controllers\\TaxRuleController::SaveEmployeePtkp',
    'methods' => array ('POST'),
    'response' => 'json',
    'workspace' => 'hrd',
    'permission' => 'hrd.payroll.tax.manage',
    'status' => 'migrated',
    'module' => 'payroll',
    'default_role_codes' => array ('super_admin', 'payroll_admin'),
    'risk' => 'medium',
    'capability' => 'update',
  ),
  198 =>
  array (
    'route' => 'HRD-Payroll-Work-Time-Correction-Create',
    'aliases' => array (),
    'handler' => 'app\\HRD\\Modules\\Payroll\\Controllers\\PayrollController::CreateWorkTimeCorrection',
    'methods' => array ('POST'),
    'response' => 'json',
    'workspace' => 'hrd',
    'permission' => 'hrd.payroll.correction.create',
    'status' => 'migrated',
    'module' => 'payroll',
    'default_role_codes' => array ('super_admin', 'payroll_admin', 'bendahara'),
    'risk' => 'high',
    'capability' => 'create',
  ),
  199 =>
  array (
    'route' => 'HRD-Payroll-Work-Time-Correction-Decide',
    'aliases' => array (),
    'handler' => 'app\\HRD\\Modules\\Payroll\\Controllers\\PayrollController::DecideWorkTimeCorrection',
    'methods' => array ('POST'),
    'response' => 'json',
    'workspace' => 'hrd',
    'permission' => 'hrd.payroll.correction.decide',
    'status' => 'migrated',
    'module' => 'payroll',
    'default_role_codes' => array ('super_admin', 'bendahara'),
    'risk' => 'high',
    'capability' => 'approve',
  ),
  200 =>
  array (
    'route' => 'HRD-Payroll-Payments',
    'aliases' => array (),
    'handler' => 'app\\HRD\\Modules\\Payroll\\Controllers\\PayrollController::PaymentsPage',
    'methods' => array ('GET'),
    'response' => 'html',
    'workspace' => 'hrd',
    'permission' => 'hrd.payroll.payment.view',
    'status' => 'migrated',
    'module' => 'payroll',
    'default_role_codes' => array ('super_admin', 'payroll_admin', 'bendahara', 'ketua', 'auditor'),
    'risk' => 'high',
    'capability' => 'view',
  ),
  201 =>
  array (
    'route' => 'HRD-Payroll-Payment-Record',
    'aliases' => array (),
    'handler' => 'app\\HRD\\Modules\\Payroll\\Controllers\\PayrollController::RecordPayment',
    'methods' => array ('POST'),
    'response' => 'json',
    'workspace' => 'hrd',
    'permission' => 'hrd.payroll.payment.record',
    'status' => 'migrated',
    'module' => 'payroll',
    'default_role_codes' => array ('bendahara'),
    'risk' => 'critical',
    'capability' => 'update',
  ),
  202 =>
  array (
    'route' => 'HRD-Payroll-Transfer-Export',
    'aliases' => array (),
    'handler' => 'app\\HRD\\Modules\\Payroll\\Controllers\\PayrollController::TransferExport',
    'methods' => array ('GET'),
    'response' => 'file',
    'workspace' => 'hrd',
    'permission' => 'hrd.payroll.payment.export',
    'status' => 'migrated',
    'module' => 'payroll',
    'default_role_codes' => array ('bendahara'),
    'risk' => 'critical',
    'capability' => 'export',
  ),
  203 =>
  array (
    'route' => 'HRD-Payroll-Payment-Proof',
    'aliases' => array (),
    'handler' => 'app\\HRD\\Modules\\Payroll\\Controllers\\PayrollController::PaymentProof',
    'methods' => array ('GET'),
    'response' => 'file',
    'workspace' => 'hrd',
    'permission' => 'hrd.payroll.payment.view',
    'status' => 'migrated',
    'module' => 'payroll',
    'default_role_codes' => array ('super_admin', 'payroll_admin', 'bendahara', 'ketua', 'auditor'),
    'risk' => 'high',
    'capability' => 'view',
  ),
  204 =>
  array (
    'route' => 'HRD-Payroll-Payment-Settlement-Record',
    'aliases' => array (),
    'handler' => 'app\\HRD\\Modules\\Payroll\\Controllers\\PayrollController::RecordPaymentSettlement',
    'methods' => array ('POST'),
    'response' => 'json',
    'workspace' => 'hrd',
    'permission' => 'hrd.payroll.payment.record',
    'status' => 'migrated',
    'module' => 'payroll',
    'default_role_codes' => array ('bendahara'),
    'risk' => 'critical',
    'capability' => 'update',
  ),
  205 =>
  array (
    'route' => 'HRD-Payroll-Payment-Settlement-Proof',
    'aliases' => array (),
    'handler' => 'app\\HRD\\Modules\\Payroll\\Controllers\\PayrollController::PaymentSettlementProof',
    'methods' => array ('GET'),
    'response' => 'file',
    'workspace' => 'hrd',
    'permission' => 'hrd.payroll.payment.view',
    'status' => 'migrated',
    'module' => 'payroll',
    'default_role_codes' => array ('super_admin', 'payroll_admin', 'bendahara', 'ketua', 'auditor'),
    'risk' => 'high',
    'capability' => 'view',
  ),
  206 =>
  array (
    'route' => 'HRD-Payroll-Release-Gate',
    'aliases' => array (),
    'handler' => 'app\\HRD\\Modules\\Payroll\\Controllers\\PayrollController::ReleaseGatePage',
    'methods' => array ('GET'),
    'response' => 'html',
    'workspace' => 'hrd',
    'permission' => 'hrd.payroll.release.view',
    'status' => 'migrated',
    'module' => 'payroll',
    'default_role_codes' => array (),
    'risk' => 'high',
    'capability' => 'view',
  ),
  207 =>
  array (
    'route' => 'HRD-Payroll-Release-Evidence',
    'aliases' => array (),
    'handler' => 'app\\HRD\\Modules\\Payroll\\Controllers\\PayrollController::RecordReleaseEvidence',
    'methods' => array ('POST'),
    'response' => 'json',
    'workspace' => 'hrd',
    'permission' => 'hrd.payroll.release.evidence.manage',
    'status' => 'migrated',
    'module' => 'payroll',
    'default_role_codes' => array (),
    'risk' => 'critical',
    'capability' => 'create',
  ),
  208 =>
  array (
    'route' => 'HRD-Payroll-Release-Accept',
    'aliases' => array (),
    'handler' => 'app\\HRD\\Modules\\Payroll\\Controllers\\PayrollController::AcceptReleaseGate',
    'methods' => array ('POST'),
    'response' => 'json',
    'workspace' => 'hrd',
    'permission' => 'hrd.payroll.release.accept',
    'status' => 'migrated',
    'module' => 'payroll',
    'default_role_codes' => array (),
    'risk' => 'critical',
    'capability' => 'update',
  ),
  209 =>
  array (
    'route' => 'HRD-Payroll-Release-Activate',
    'aliases' => array (),
    'handler' => 'app\\HRD\\Modules\\Payroll\\Controllers\\PayrollController::ActivateReleaseGate',
    'methods' => array ('POST'),
    'response' => 'json',
    'workspace' => 'hrd',
    'permission' => 'hrd.payroll.release.activate',
    'status' => 'migrated',
    'module' => 'payroll',
    'default_role_codes' => array (),
    'risk' => 'critical',
    'capability' => 'update',
  ),
  210 =>
  array (
    'route' => 'HRD-Leave-Types-Api',
    'aliases' => array (),
    'handler' => 'app\\HRD\\Modules\\Leave\\Controllers\\LeaveController::TypesApi',
    'methods' => array ('GET'),
    'response' => 'json',
    'workspace' => 'hrd',
    'permission' => 'hrd.leave.type.manage',
    'status' => 'migrated',
    'module' => 'leave',
    'default_role_codes' => array (),
    'risk' => 'medium',
    'capability' => 'view',
  ),
  211 =>
  array (
    'route' => 'HRD-Leave-Type-Save',
    'aliases' => array (),
    'handler' => 'app\\HRD\\Modules\\Leave\\Controllers\\LeaveController::TypeSave',
    'methods' => array ('POST'),
    'response' => 'json',
    'workspace' => 'hrd',
    'permission' => 'hrd.leave.type.manage',
    'status' => 'migrated',
    'module' => 'leave',
    'default_role_codes' => array (),
    'risk' => 'high',
    'capability' => 'update',
  ),
  212 =>
  array (
    'route' => 'HRD-Leave-Type-Toggle',
    'aliases' => array (),
    'handler' => 'app\\HRD\\Modules\\Leave\\Controllers\\LeaveController::TypeToggle',
    'methods' => array ('POST'),
    'response' => 'json',
    'workspace' => 'hrd',
    'permission' => 'hrd.leave.type.manage',
    'status' => 'migrated',
    'module' => 'leave',
    'default_role_codes' => array (),
    'risk' => 'high',
    'capability' => 'update',
  ),
  213 =>
  array (
    'route' => 'HRD-BusinessTrip-Reimbursements',
    'aliases' => array (),
    'handler' => 'app\\HRD\\Modules\\BusinessTrip\\Controllers\\BusinessTripVerificationController::ReimbursementsPage',
    'methods' => array ('GET'),
    'response' => 'html',
    'workspace' => 'hrd',
    'permission' => 'hrd.trip.reimbursement.view',
    'status' => 'migrated',
    'module' => 'business-trip',
    'default_role_codes' => array ('bendahara', 'ketua', 'auditor'),
    'risk' => 'medium',
    'capability' => 'view',
  ),
  214 =>
  array (
    'route' => 'HRD-BusinessTrip-Reimbursements-Api',
    'aliases' => array (),
    'handler' => 'app\\HRD\\Modules\\BusinessTrip\\Controllers\\BusinessTripVerificationController::ReimbursementsApi',
    'methods' => array ('GET'),
    'response' => 'json',
    'workspace' => 'hrd',
    'permission' => 'hrd.trip.reimbursement.view',
    'status' => 'migrated',
    'module' => 'business-trip',
    'default_role_codes' => array ('bendahara', 'ketua', 'auditor'),
    'risk' => 'medium',
    'capability' => 'view',
  ),
  215 =>
  array (
    'route' => 'HRD-BusinessTrip-Reimbursement-Pay',
    'aliases' => array (),
    'handler' => 'app\\HRD\\Modules\\BusinessTrip\\Controllers\\BusinessTripVerificationController::RecordReimbursementPayment',
    'methods' => array ('POST'),
    'response' => 'json',
    'workspace' => 'hrd',
    'permission' => 'hrd.trip.reimbursement.pay',
    'status' => 'migrated',
    'module' => 'business-trip',
    'default_role_codes' => array ('bendahara'),
    'risk' => 'high',
    'capability' => 'create',
  ),
  216 =>
  array (
    'route' => 'HRD-BusinessTrip-Reimbursement-Proof',
    'aliases' => array (),
    'handler' => 'app\\HRD\\Modules\\BusinessTrip\\Controllers\\BusinessTripVerificationController::ReimbursementProofDownload',
    'methods' => array ('GET'),
    'response' => 'file',
    'workspace' => 'hrd',
    'permission' => 'hrd.trip.reimbursement.view',
    'status' => 'migrated',
    'module' => 'business-trip',
    'default_role_codes' => array ('bendahara', 'ketua', 'auditor'),
    'risk' => 'medium',
    'capability' => 'export',
  ),
);
