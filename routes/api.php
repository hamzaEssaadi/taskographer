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
    Route::post('/tasks', [TaskController::class, 'store'])->name('api.tasks.store');
    Route::delete('/tasks/{task}', [TaskController::class, 'destroy'])->name('api.tasks.destroy');
    Route::patch('/tasks/{task}/status', [TaskController::class, 'updateStatus'])->name('api.tasks.status');
    Route::post('/tasks/{task}/report', [TaskReportController::class, 'store'])->name('api.tasks.report.store');
    Route::delete('/tasks/{task}/report/photos/{media}', [TaskReportController::class, 'destroyPhoto'])->name('api.tasks.report.photo.destroy');
    Route::delete('/tasks/{task}/report/audios/{media}', [TaskReportController::class, 'destroyAudio'])->name('api.tasks.report.audio.destroy');
});
