<?php

use App\Http\Controllers\Api\WorkOrderController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

Route::middleware('auth:sanctum')->name('api.')->group(function () {
    Route::apiResource('work-orders', WorkOrderController::class);
    Route::post('work-orders/{work_order}/analyze', [WorkOrderController::class, 'analyze'])->name('work-orders.analyze');
});
