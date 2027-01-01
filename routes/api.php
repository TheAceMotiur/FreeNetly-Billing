<?php

use App\Http\Controllers\Api\LicenseApiController;
use App\Http\Controllers\Api\PanelReleaseController;
use App\Http\Controllers\Api\SupportBundleApiController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->middleware('throttle:60,1')->group(function () {
    Route::post('/licenses/validate', [LicenseApiController::class, 'validateKey']);
    Route::post('/licenses/activate', [LicenseApiController::class, 'activate'])->middleware('throttle:20,1');
    Route::post('/licenses/deactivate', [LicenseApiController::class, 'deactivate']);
    Route::post('/support-bundles', [SupportBundleApiController::class, 'store'])->middleware('throttle:20,1');

    Route::get('/panel/releases', [PanelReleaseController::class, 'releases']);
    Route::get('/panel/download/{tag}/checksum', [PanelReleaseController::class, 'checksum'])->where('tag', '[A-Za-z0-9._-]{1,40}');
    Route::get('/panel/download/{tag}', [PanelReleaseController::class, 'download'])->where('tag', '[A-Za-z0-9._-]{1,40}');
});
