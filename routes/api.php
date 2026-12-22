<?php

use App\Http\Controllers\Api\LicenseApiController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->middleware('api.key')->group(function () {
    Route::post('/licenses/validate', [LicenseApiController::class, 'validateKey']);
    Route::post('/licenses/activate', [LicenseApiController::class, 'activate']);
    Route::post('/licenses/deactivate', [LicenseApiController::class, 'deactivate']);
});
