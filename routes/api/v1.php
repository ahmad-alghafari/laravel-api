<?php

use App\Http\Controllers\Api\V1\AccessControl\PermissionController;
use App\Http\Controllers\Api\V1\AccessControl\RoleController;
use App\Http\Controllers\Api\V1\AccessControl\UserAccessController;
use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\StatusController;
use App\Http\Controllers\Api\V1\UserController;
use Illuminate\Support\Facades\Route;

Route::get('/status', StatusController::class)->name('status');

Route::prefix('auth')->name('auth.')->group(function (): void {
    Route::post('/register', [AuthController::class, 'register'])->name('register');
    Route::post('/login', [AuthController::class, 'login'])->name('login');
    Route::post('/verify-otp', [AuthController::class, 'verifyOtp'])->name('verify-otp');
    Route::post('/resend-otp', [AuthController::class, 'resendOtp'])->name('resend-otp');
    Route::post('/forgot-password', [AuthController::class, 'forgotPassword'])->name('forgot-password');
    Route::post('/reset-password', [AuthController::class, 'resetPassword'])->name('reset-password');

    Route::middleware('auth:sanctum')->group(function (): void {
        Route::get('/me', [AuthController::class, 'me'])->name('me');
        Route::post('/email/verification-notification', [AuthController::class, 'sendVerificationEmail'])
            ->middleware('throttle:6,1')
            ->name('verification.send');
        Route::post('/phone/send-otp', [AuthController::class, 'sendPhoneOtp'])->name('phone.send-otp');
        Route::post('/phone/verify-otp', [AuthController::class, 'verifyPhoneOtp'])->name('phone.verify-otp');
        Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
        Route::post('/logout-all', [AuthController::class, 'logoutAll'])->name('logout-all');
        Route::put('/change-password', [AuthController::class, 'changePassword'])->name('change-password');
        Route::delete('/delete-account', [AuthController::class, 'deleteAccount'])->name('delete-account');
    });
});

Route::prefix('admin')->name('admin.')->middleware('auth:sanctum')->group(function (): void {
    Route::get('/me/access', [UserAccessController::class, 'myAccess'])->name('me.access');

    Route::prefix('roles')->name('roles.')->group(function (): void {
        Route::get('/', [RoleController::class, 'index'])->middleware('permission:roles.view')->name('index');
        Route::post('/', [RoleController::class, 'store'])->middleware('permission:roles.create')->name('store');
        Route::get('/{role}', [RoleController::class, 'show'])->middleware('permission:roles.view')->name('show');
        Route::match(['put', 'patch'], '/{role}', [RoleController::class, 'update'])->middleware('permission:roles.update')->name('update');
        Route::delete('/{role}', [RoleController::class, 'destroy'])->middleware('permission:roles.delete')->name('destroy');
        Route::put('/{role}/permissions', [RoleController::class, 'syncPermissions'])->middleware('permission:roles.update')->name('permissions.sync');
    });

    Route::prefix('permissions')->name('permissions.')->group(function (): void {
        Route::get('/', [PermissionController::class, 'index'])->middleware('permission:permissions.view')->name('index');
        Route::post('/', [PermissionController::class, 'store'])->middleware('permission:permissions.create')->name('store');
        Route::get('/{permission}', [PermissionController::class, 'show'])->middleware('permission:permissions.view')->name('show');
        Route::match(['put', 'patch'], '/{permission}', [PermissionController::class, 'update'])->middleware('permission:permissions.update')->name('update');
        Route::delete('/{permission}', [PermissionController::class, 'destroy'])->middleware('permission:permissions.delete')->name('destroy');
    });

    Route::prefix('users')->name('users.')->group(function (): void {
        Route::get('/', [UserAccessController::class, 'index'])->middleware('permission:users.access.view')->name('index');
        Route::get('/{user}/access', [UserAccessController::class, 'show'])->middleware('permission:users.access.view')->name('access.show');

        Route::put('/{user}/roles', [UserAccessController::class, 'syncRoles'])->middleware('permission:users.roles.assign')->name('roles.sync');
        Route::post('/{user}/roles', [UserAccessController::class, 'assignRoles'])->middleware('permission:users.roles.assign')->name('roles.assign');
        Route::delete('/{user}/roles/{role}', [UserAccessController::class, 'revokeRole'])->middleware('permission:users.roles.assign')->name('roles.revoke');

        Route::put('/{user}/permissions', [UserAccessController::class, 'syncPermissions'])->middleware('permission:users.permissions.assign')->name('permissions.sync');
        Route::post('/{user}/permissions', [UserAccessController::class, 'givePermissions'])->middleware('permission:users.permissions.assign')->name('permissions.give');
        Route::delete('/{user}/permissions/{permission}', [UserAccessController::class, 'revokePermission'])->middleware('permission:users.permissions.assign')->name('permissions.revoke');
    });
});

Route::get('/user', [UserController::class, 'show'])
    ->middleware('auth:sanctum')
    ->name('user');
