<?php

use App\Http\Controllers\GoogleDriveController;
use App\Http\Controllers\OneDriveController;
use App\Http\Controllers\SaveController;
use App\Http\Controllers\SaveUploadController;
use App\Http\Controllers\DeviceWebController;
use App\Http\Controllers\SavesConsoleController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

require __DIR__ . '/auth.php';

Route::get('/', fn () => redirect()->route('save.index'))->name('home');

// Backward-compatible Google OAuth URLs still registered with the provider.
Route::get('/auth/google/redirect', [\App\Http\Controllers\Auth\SocialLoginController::class, 'redirectToLegacyGoogle'])
    ->name('social.google.legacy.redirect');
Route::get('/auth/google/callback', [\App\Http\Controllers\Auth\SocialLoginController::class, 'handleProviderCallback'])
    ->defaults('provider', 'google')
    ->name('social.google.legacy.callback');

Route::get('/login/{provider}/redirect', [\App\Http\Controllers\Auth\SocialLoginController::class, 'redirectToProvider'])
    ->where('provider', 'google|github|microsoft|twitch|discord')
    ->name('social.redirect');
Route::get('/login/{provider}/callback', [\App\Http\Controllers\Auth\SocialLoginController::class, 'handleProviderCallback'])
    ->where('provider', 'google|github|microsoft|twitch|discord')
    ->name('social.callback');

Route::middleware(['auth', 'XSS'])->group(function () {
    Route::get('/dashboard', [SaveController::class, 'index'])->name('dashboard');

    // Conta enxuta para a área de saves: mantém acesso ao perfil, privacidade e exclusão.
    Route::get('/conta', [UserController::class, 'savesProfile'])->name('profile');
    Route::patch('/conta', [UserController::class, 'updateSavesProfile'])->name('profile.update');
    Route::post('/conta/remover-integracoes', [UserController::class, 'erasePrivacy'])->name('privacy.erase');
    Route::delete('/conta', [UserController::class, 'destroyOwnAccount'])->name('account.delete');

    Route::get('/settings', [SettingsController::class, 'index'])->name('settings.index');
    Route::post('/settings/save-storage', [SettingsController::class, 'updateSaveStorageProvider'])
        ->name('settings.save-storage.update');

    Route::get('/devices', [SavesConsoleController::class, 'index'])->name('devices.index');
    Route::get('/devices/{id}/profile', [SavesConsoleController::class, 'editProfile'])
        ->whereNumber('id')->name('devices.profile.edit');
    Route::patch('/devices/{id}/profile', [SavesConsoleController::class, 'updateProfile'])
        ->whereNumber('id')->name('devices.profile.update');
    Route::delete('/devices/{id}', [SavesConsoleController::class, 'destroy'])
        ->whereNumber('id')->name('devices.destroy');
    Route::get('/device', [SavesConsoleController::class, 'pair'])->name('device.form');
    Route::post('/device', [DeviceWebController::class, 'approve'])->name('devices.approve');
    Route::get('/device/qrauth', [DeviceWebController::class, 'qrAuto'])->name('device.qrauth');

    Route::get('/save/perfil', [SaveController::class, 'profile'])->name('save.profile');
    Route::resource('save', SaveController::class)->only(['index', 'store', 'show', 'destroy']);
    Route::get('/save/{id}/download', [SaveController::class, 'download'])->name('save.download');
    Route::post('/save/verify-cloud', [SaveController::class, 'verifyCloudBackups'])->name('save.verify-cloud');
    Route::post('/save/verify-cloud/all', [SaveController::class, 'verifyCloudBackupsAll'])->name('save.verify-cloud.all');
    Route::delete('/save/verify-cloud/list', [SaveController::class, 'clearVerificationList'])->name('save.verify-cloud.clear');
    Route::get('/save-web/download', [SaveUploadController::class, 'download'])->name('save.downloadWeb');

    Route::post('/save-upload/smart', [SaveUploadController::class, 'uploadSmartWeb'])
        ->name('save.upload.smart.web');

    Route::get('/storage/google/connect', [GoogleDriveController::class, 'redirectToGoogle'])
        ->name('google.login');
    Route::get('/storage/google/callback', [GoogleDriveController::class, 'handleGoogleCallback'])
        ->name('google.callback');
    Route::post('/storage/google/disconnect', [GoogleDriveController::class, 'revokeGoogle'])
        ->name('google.revoke');
    Route::get('/storage/onedrive/connect', [OneDriveController::class, 'redirectToOneDrive'])
        ->name('onedrive.login');
    Route::get('/storage/onedrive/callback', [OneDriveController::class, 'handleOneDriveCallback'])
        ->name('onedrive.callback');
    Route::post('/auth/onedrive/disconnect', [OneDriveController::class, 'disconnectOneDrive'])
        ->name('onedrive.disconnect');
});
