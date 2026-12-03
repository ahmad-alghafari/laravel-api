<?php

use App\Http\Controllers\Api\V1\AuthController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Standard Laravel Email Verification Signed Route
|--------------------------------------------------------------------------
*/
Route::get('/v1/auth/email/verify/{id}/{hash}', [AuthController::class, 'verifyEmail'])
    ->middleware(['api.version:v1', 'signed', 'throttle:6,1'])
    ->name('verification.verify');

/*
|--------------------------------------------------------------------------
| Versioned API Routes (URL Path Versioning: /api/v1/...)
|--------------------------------------------------------------------------
*/
Route::prefix('v1')
    ->name('api.v1.')
    ->middleware('api.version:v1')
    ->group(base_path('routes/api/v1.php'));

/*
|--------------------------------------------------------------------------
| Header-Based / Default API Routes (/api/...)
|--------------------------------------------------------------------------
| Clients can call /api/* with X-API-Version or Accept-Version headers
| (defaults to config('api.default_version')).
*/
Route::name('api.default.')
    ->middleware('api.version')
    ->group(base_path('routes/api/v1.php'));
