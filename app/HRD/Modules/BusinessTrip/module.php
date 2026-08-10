<?php

declare(strict_types=1);

use app\HRD\Modules\BusinessTrip\Controllers\BusinessTripController;

return ['name'=>'business-trip','workspace'=>'hrd','permissions'=>['hrd.trip.self','hrd.trip.view','hrd.trip.manage','hrd.trip.verify','hrd.trip.cost.view'],'routes'=>[
    'HRD-BusinessTrip'=>['class'=>BusinessTripController::class,'@'=>'Index','methods'=>['GET'],'permission'=>'hrd.trip.self','response'=>'html'],
    'HRD-BusinessTrip-Api'=>['class'=>BusinessTripController::class,'@'=>'StatusApi','methods'=>['GET'],'permission'=>'hrd.trip.self','response'=>'json'],
    'HRD-BusinessTrip-Submit'=>['class'=>BusinessTripController::class,'@'=>'Submit','methods'=>['POST'],'permission'=>'hrd.trip.self','response'=>'json'],
    'HRD-BusinessTrip-Cancel'=>['class'=>BusinessTripController::class,'@'=>'Cancel','methods'=>['POST'],'permission'=>'hrd.trip.self','response'=>'json'],
    'HRD-BusinessTrip-Settlement'=>['class'=>BusinessTripController::class,'@'=>'Settlement','methods'=>['POST'],'permission'=>'hrd.trip.self','response'=>'json'],
],'navigation'=>[['label'=>'Perjalanan Dinas','route'=>'HRD-BusinessTrip','icon'=>'fa fa-route','permission'=>'hrd.trip.self','order'=>36]]];
