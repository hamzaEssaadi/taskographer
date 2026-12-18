<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\TaskController;
use App\Http\Controllers\Api\TaskReportController;
use Illuminate\Support\Facades\Route;

Route::post('/login', [AuthController::class, 'store'])->name('api.login');

Route::middleware('api.authenticated')->group(function () {
    Route::get('/me', [AuthController::class, 'me'])->name('api.me');
    Route::post('/logout', [AuthController::class, 'destroy'])->name('api.logout');

    Route::get('/tasks', [TaskController::class, 'index'])->name('api.tasks.index');
    Route::patch('/tasks/{task}/status', [TaskController::class, 'updateStatus'])->name('api.tasks.status');
    Route::post('/tasks/{task}/report', [TaskReportController::class, 'store'])->name('api.tasks.report.store');
});
