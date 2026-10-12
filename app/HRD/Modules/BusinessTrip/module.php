<?php

declare(strict_types=1);

use app\HRD\Modules\BusinessTrip\Controllers\BusinessTripController;
use app\HRD\Modules\BusinessTrip\Controllers\BusinessTripVerificationController;

return [
    'name' => 'business-trip',
    'workspace' => 'hrd',
    'permissions' => [
        'hrd.trip.self',
        'hrd.trip.view',
        'hrd.trip.manage',
        'hrd.trip.verify',
        'hrd.trip.cost.view',
        'hrd.trip.review',
        'hrd.trip.approve',
        'hrd.trip.expense.manage',
        'hrd.trip.comment',
    ],
    'routes' => [
        'HRD-BusinessTrip' => ['class' => BusinessTripController::class, '@' => 'Index', 'methods' => ['GET'], 'permission' => 'hrd.trip.self', 'response' => 'html'],
        'HRD-BusinessTrip-Api' => ['class' => BusinessTripController::class, '@' => 'StatusApi', 'methods' => ['GET'], 'permission' => 'hrd.trip.self', 'response' => 'json'],
        'HRD-BusinessTrip-Submit' => ['class' => BusinessTripController::class, '@' => 'Submit', 'methods' => ['POST'], 'permission' => 'hrd.trip.self', 'response' => 'json'],
        'HRD-BusinessTrip-Cancel' => ['class' => BusinessTripController::class, '@' => 'Cancel', 'methods' => ['POST'], 'permission' => 'hrd.trip.self', 'response' => 'json'],
        'HRD-BusinessTrip-Detail' => ['class' => BusinessTripController::class, '@' => 'DetailPage', 'methods' => ['GET'], 'permission' => 'hrd.trip.self', 'response' => 'html'],
        'HRD-BusinessTrip-Settlement' => ['class' => BusinessTripController::class, '@' => 'Settlement', 'methods' => ['POST'], 'permission' => 'hrd.trip.self', 'response' => 'json'],
        'HRD-BusinessTrip-Settlement-Detail' => ['class' => BusinessTripController::class, '@' => 'SettlementPage', 'methods' => ['GET'], 'permission' => 'hrd.trip.self', 'response' => 'html'],
        'HRD-BusinessTrip-PrintSettlement' => ['class' => BusinessTripController::class, '@' => 'PrintSettlement', 'methods' => ['GET'], 'permission' => 'hrd.trip.self', 'response' => 'html'],
        'HRD-BusinessTrip-PrintSppd' => ['class' => BusinessTripController::class, '@' => 'PrintSppd', 'methods' => ['GET'], 'permission' => 'hrd.trip.self', 'response' => 'html'],
        'HRD-BusinessTrip-Verification-PrintSettlement' => ['class' => BusinessTripController::class, '@' => 'PrintSettlement', 'methods' => ['GET'], 'permission' => 'hrd.trip.verify', 'response' => 'html'],
        'HRD-BusinessTrip-Verification-PrintSppd' => ['class' => BusinessTripController::class, '@' => 'PrintSppd', 'methods' => ['GET'], 'permission' => 'hrd.trip.verify', 'response' => 'html'],

        // Alias lama dipertahankan agar bookmark dan integrasi existing tetap bekerja.
        'HRD-BusinessTrip-Verification' => ['class' => BusinessTripVerificationController::class, '@' => 'Index', 'methods' => ['GET'], 'permission' => 'hrd.trip.review', 'response' => 'html'],
        'HRD-BusinessTrip-Verification-Verify' => ['class' => BusinessTripVerificationController::class, '@' => 'Verify', 'methods' => ['POST'], 'permission' => 'hrd.trip.approve', 'response' => 'json'],
        'HRD-BusinessTrip-Bulk-Approval' => ['class' => BusinessTripVerificationController::class, '@' => 'BulkApproval', 'methods' => ['POST'], 'permission' => 'hrd.trip.approve', 'response' => 'json'],
        'HRD-BusinessTrip-ClaimCosts' => ['class' => BusinessTripVerificationController::class, '@' => 'SaveClaimCosts', 'methods' => ['POST'], 'permission' => 'hrd.trip.expense.manage', 'response' => 'json'],

        'HRD-BusinessTrip-Management' => ['class' => BusinessTripVerificationController::class, '@' => 'Index', 'methods' => ['GET'], 'permission' => 'hrd.trip.review', 'response' => 'html'],
        'HRD-BusinessTrip-Management-Api' => ['class' => BusinessTripVerificationController::class, '@' => 'ManagementApi', 'methods' => ['GET'], 'permission' => 'hrd.trip.review', 'response' => 'json'],
        'HRD-BusinessTrip-Management-Detail' => ['class' => BusinessTripVerificationController::class, '@' => 'DetailPage', 'methods' => ['GET'], 'permission' => 'hrd.trip.review', 'response' => 'html'],
        'HRD-BusinessTrip-Management-Settlement' => ['class' => BusinessTripVerificationController::class, '@' => 'SettlementPage', 'methods' => ['GET'], 'permission' => 'hrd.trip.review', 'response' => 'html'],
        'HRD-BusinessTrip-Detail-Api' => ['class' => BusinessTripVerificationController::class, '@' => 'DetailApi', 'methods' => ['GET'], 'permission' => 'hrd.trip.review', 'response' => 'json'],
        'HRD-BusinessTrip-Itinerary-Save' => ['class' => BusinessTripVerificationController::class, '@' => 'SaveItinerary', 'methods' => ['POST'], 'permission' => 'hrd.trip.review', 'response' => 'json'],
        'HRD-BusinessTrip-Edit' => ['class' => BusinessTripVerificationController::class, '@' => 'EditTrip', 'methods' => ['POST'], 'permission' => 'hrd.trip.review', 'response' => 'json'],
        'HRD-BusinessTrip-Expense-Edit' => ['class' => BusinessTripVerificationController::class, '@' => 'EditExpenses', 'methods' => ['POST'], 'permission' => 'hrd.trip.review', 'response' => 'json'],
        'HRD-BusinessTrip-Comment' => ['class' => BusinessTripVerificationController::class, '@' => 'Comment', 'methods' => ['POST'], 'permission' => 'hrd.trip.comment', 'response' => 'json'],
        'HRD-BusinessTrip-Self-Comment' => ['class' => BusinessTripVerificationController::class, '@' => 'SelfComment', 'methods' => ['POST'], 'permission' => 'hrd.trip.self', 'response' => 'json'],
        'HRD-BusinessTrip-Default-Expense-Api' => ['class' => BusinessTripVerificationController::class, '@' => 'DefaultExpenseApi', 'methods' => ['GET'], 'permission' => 'hrd.trip.review', 'response' => 'json'],
        'HRD-BusinessTrip-Default-Expense-Save' => ['class' => BusinessTripVerificationController::class, '@' => 'SaveDefaultExpense', 'methods' => ['POST'], 'permission' => 'hrd.trip.expense.manage', 'response' => 'json'],
        'HRD-BusinessTrip-Default-Expense-Archive' => ['class' => BusinessTripVerificationController::class, '@' => 'ArchiveDefaultExpense', 'methods' => ['POST'], 'permission' => 'hrd.trip.expense.manage', 'response' => 'json'],
        'HRD-BusinessTrip-Default-Expense-Toggle' => ['class' => BusinessTripVerificationController::class, '@' => 'ToggleDefaultExpense', 'methods' => ['POST'], 'permission' => 'hrd.trip.expense.manage', 'response' => 'json'],
        'HRD-BusinessTrip-Document-Download' => ['class' => BusinessTripVerificationController::class, '@' => 'DocumentDownload', 'methods' => ['GET'], 'permission' => 'hrd.trip.self', 'response' => 'file'],
        'HRD-BusinessTrip-Management-Document-Download' => ['class' => BusinessTripVerificationController::class, '@' => 'ManagementDocumentDownload', 'methods' => ['GET'], 'permission' => 'hrd.trip.review', 'response' => 'file'],
    ],
    'navigation' => [
        ['label' => 'Perjalanan Dinas', 'route' => 'HRD-BusinessTrip', 'icon' => 'fa fa-route', 'permission' => 'hrd.trip.self', 'audience' => 'employee', 'order' => 36],
        ['label' => 'Management Dinas & Settlement', 'route' => 'HRD-BusinessTrip-Management', 'icon' => 'fa fa-clipboard-check', 'permission' => 'hrd.trip.review', 'order' => 37],
    ],
];
