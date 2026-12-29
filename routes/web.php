<?php

use App\Http\Controllers\WorkOrderController;
use Illuminate\Support\Facades\Route;

Route::inertia('/', 'welcome')->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::inertia('dashboard', 'dashboard')->name('dashboard');
    Route::get('work-orders', [WorkOrderController::class, 'index'])->name('work-orders.index');
    Route::post('work-orders/{workOrder}/analyze', [WorkOrderController::class, 'analyze'])->name('work-orders.analyze');
    Route::post('work-orders/{workOrder}/appointment', [WorkOrderController::class, 'confirmAppointment'])->name('work-orders.appointment.confirm');
    Route::post('work-orders/{workOrder}/attachment', [WorkOrderController::class, 'storeAttachment'])->name('work-orders.attachment');
});

require __DIR__.'/settings.php';
