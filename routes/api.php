<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\API\LoginController;
use App\Http\Controllers\API\VehicalController;

Route::get('/vehical-list', [VehicalController::class,'vehicalList'])->middleware('auth:sanctum');

Route::post('/vehical-map/{vehicalNo}', [VehicalController::class,'vehicalMap'])->middleware('auth:sanctum');
     
Route::get('/vehical-matrixview', [VehicalController::class,'matrixView'])->middleware('auth:sanctum');


Route::post('/route-playback/{imeiNo}', [VehicalController::class,'routePlayBack'])->middleware('auth:sanctum');

Route::post('/stopage/{imeiNo}', [VehicalController::class,'stopage'])->middleware('auth:sanctum');

Route::post('/over-speed/{imeiNo}', [VehicalController::class,'overSpeed'])->middleware('auth:sanctum');


Route::post('/login', [LoginController::class,'login']);
