<?php

declare(strict_types=1);

use app\HRD\Modules\BusinessTrip\Controllers\BusinessTripController;

return ['name'=>'business-trip','workspace'=>'hrd','permissions'=>['hrd.trip.self','hrd.trip.view','hrd.trip.manage','hrd.trip.verify','hrd.trip.cost.view'],'routes'=>[
    'HRD-BusinessTrip'=>['class'=>BusinessTripController::class,'@'=>'Index','methods'=>['GET'],'permission'=>'hrd.trip.self','response'=>'html'],
    'HRD-BusinessTrip-Api'=>['class'=>BusinessTripController::class,'@'=>'StatusApi','methods'=>['GET'],'permission'=>'hrd.trip.self','response'=>'json'],
    'HRD-BusinessTrip-Submit'=>['class'=>BusinessTripController::class,'@'=>'Submit','methods'=>['POST'],'permission'=>'hrd.trip.self','response'=>'json'],
    'HRD-BusinessTrip-Cancel'=>['class'=>BusinessTripController::class,'@'=>'Cancel','methods'=>['POST'],'permission'=>'hrd.trip.self','response'=>'json'],
    'HRD-BusinessTrip-Settlement'=>['class'=>BusinessTripController::class,'@'=>'Settlement','methods'=>['POST'],'permission'=>'hrd.trip.self','response'=>'json'],
    'HRD-BusinessTrip-PrintSettlement'=>['class'=>BusinessTripController::class,'@'=>'PrintSettlement','methods'=>['GET'],'permission'=>'hrd.trip.self','response'=>'html'],
    'HRD-BusinessTrip-PrintSppd'=>['class'=>BusinessTripController::class,'@'=>'PrintSppd','methods'=>['GET'],'permission'=>'hrd.trip.self','response'=>'html'],
    'HRD-BusinessTrip-Verification-PrintSettlement'=>['class'=>BusinessTripController::class,'@'=>'PrintSettlement','methods'=>['GET'],'permission'=>'hrd.trip.verify','response'=>'html'],
    'HRD-BusinessTrip-Verification-PrintSppd'=>['class'=>BusinessTripController::class,'@'=>'PrintSppd','methods'=>['GET'],'permission'=>'hrd.trip.verify','response'=>'html'],
    'HRD-BusinessTrip-Verification'=>['class'=>\app\HRD\Modules\BusinessTrip\Controllers\BusinessTripVerificationController::class,'@'=>'Index','methods'=>['GET'],'permission'=>'hrd.trip.verify','response'=>'html'],
    'HRD-BusinessTrip-Verification-Verify'=>['class'=>\app\HRD\Modules\BusinessTrip\Controllers\BusinessTripVerificationController::class,'@'=>'Verify','methods'=>['POST'],'permission'=>'hrd.trip.verify','response'=>'json'],
    'HRD-BusinessTrip-ClaimCosts'=>['class'=>\app\HRD\Modules\BusinessTrip\Controllers\BusinessTripVerificationController::class,'@'=>'SaveClaimCosts','methods'=>['POST'],'permission'=>'hrd.trip.verify','response'=>'json'],
],'navigation'=>[
    ['label'=>'Perjalanan Dinas','route'=>'HRD-BusinessTrip','icon'=>'fa fa-route','permission'=>'hrd.trip.self','order'=>36],
    ['label'=>'Verifikasi Settlement','route'=>'HRD-BusinessTrip-Verification','icon'=>'fa fa-check-double','permission'=>'hrd.trip.verify','order'=>37]
]];
