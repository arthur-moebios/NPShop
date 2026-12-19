<?php

use App\Http\Controllers\AuthApiController;
use App\Http\Controllers\DeviceCodeController;
use App\Http\Controllers\RetroRomSaveController;
use App\Http\Controllers\SaveUploadController;
use Illuminate\Support\Facades\Route;

Route::prefix('auth')->group(function () {
    Route::post('login', [AuthApiController::class, 'loginEmailPassword']);
    Route::post('device/start', [DeviceCodeController::class, 'start']);
    Route::post('device/poll', [DeviceCodeController::class, 'poll']);
    Route::post('device/status', [DeviceCodeController::class, 'status']);
    Route::post('device/check', [DeviceCodeController::class, 'status']);
    Route::post('device/deauthorize', [DeviceCodeController::class, 'selfDeauthorize'])
        ->middleware('throttle:20,1');
    Route::get('device/user-code-status', [DeviceCodeController::class, 'userCodeStatus'])
        ->name('device.user_code_status');
    Route::get('device/qrcode/{user_code}', [DeviceCodeController::class, 'qrcode'])
        ->where('user_code', '[A-Za-z0-9\-]+');
});

Route::prefix('hb')->middleware('hb.errors')->group(function () {
    Route::match(['put', 'post'], 'saves/upload', [SaveUploadController::class, 'upload']);
    Route::get('saves', [SaveUploadController::class, 'index']);
    Route::get('saves/latest', [SaveUploadController::class, 'downloadLatest']);
    Route::delete('saves/{id}', [SaveUploadController::class, 'destroy']);
    Route::get('saves/list', [SaveUploadController::class, 'listCloudBackups']);
    Route::get('saves/{id}/download', [SaveUploadController::class, 'downloadById']);

    Route::match(['put', 'post'], 'retro/saves/upload', [RetroRomSaveController::class, 'upload']);
    Route::get('retro/saves', [RetroRomSaveController::class, 'index']);
    Route::get('retro/saves/latest', [RetroRomSaveController::class, 'latest']);
    Route::get('retro/saves/{id}/download', [RetroRomSaveController::class, 'download']);
    Route::delete('retro/saves/{id}', [RetroRomSaveController::class, 'destroy']);

    Route::post('device/auth', [DeviceCodeController::class, 'validateDevice']);
});

Route::prefix('consoles')->group(function () {
    Route::post('auth', [DeviceCodeController::class, 'validateDevice']);
});
