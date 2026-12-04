<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\ConsentFormController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\GirlController;
use App\Http\Controllers\Api\LocationController;
use App\Http\Controllers\Api\PasswordResetController;
use App\Http\Controllers\Api\RoleDemoController;
use App\Http\Controllers\Api\SchoolController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Public Authentication & Roles Endpoints
|--------------------------------------------------------------------------
*/
Route::prefix('auth')->group(function (): void {
    Route::post('/register', [AuthController::class, 'register'])->name('api.auth.register');
    Route::post('/login', [AuthController::class, 'login'])->name('api.auth.login');
    Route::post('/forgot-password', [PasswordResetController::class, 'forgotPassword'])->name('api.auth.forgot-password');
    Route::post('/reset-password', [PasswordResetController::class, 'resetPassword'])->name('api.auth.reset-password');
    Route::get('/roles', [AuthController::class, 'roles'])->name('api.auth.roles');
});

/*
|--------------------------------------------------------------------------
| Public Location Endpoints (Read-Only)
|--------------------------------------------------------------------------
| No token is required because locations are seeded reference data.
| GET /locations returns a filtered, paginated list; /options returns distinct
| hierarchy values for cascading dropdowns; /{location} uses implicit model
| binding. There are intentionally no create/update/delete location routes.
*/
Route::prefix('locations')->name('api.locations.')->group(function (): void {
    Route::get('/', [LocationController::class, 'index'])->name('index');
    Route::get('/options', [LocationController::class, 'options'])->name('options');
    Route::get('/{location}', [LocationController::class, 'show'])->name('show');
});

/*
|--------------------------------------------------------------------------
| Public School Endpoints (Read)
|--------------------------------------------------------------------------
| The school directory is public: clients may filter the list by hierarchy and
| is_partner, or fetch one school by ID. Writes are defined in the authenticated
| Admin/superadmin group below, not here.
*/
Route::prefix('schools')->name('api.schools.')->group(function (): void {
    Route::get('/', [SchoolController::class, 'index'])->name('index');
    Route::get('/{school}', [SchoolController::class, 'show'])->name('show');
});

/*
|--------------------------------------------------------------------------
| Authenticated User Endpoints (Sanctum)
|--------------------------------------------------------------------------
*/
Route::middleware('auth:sanctum')->group(function (): void {
    Route::get('/user', [AuthController::class, 'me'])->name('api.user');

    Route::prefix('auth')->group(function (): void {
        Route::get('/me', [AuthController::class, 'me'])->name('api.auth.me');
        Route::get('/champions', [AuthController::class, 'champions'])
            ->middleware('role:Admin,superadmin,moderator')->name('api.auth.champions');
        Route::post('/logout', [AuthController::class, 'logout'])->name('api.auth.logout');
    });

    /*
    |--------------------------------------------------------------------------
    | School Management (Admin / Superadmin)
    |--------------------------------------------------------------------------
    | A valid Sanctum token AND the Admin or superadmin role are required.
    | StoreSchoolRequest and UpdateSchoolRequest check name uniqueness inside
    | the county/sub-county and reject locations from a different hierarchy.
    | PUT and PATCH share one handler so partial and full updates behave alike.
    */
    Route::middleware('role:Admin,superadmin')->prefix('schools')->name('api.schools.')->group(function (): void {
        Route::post('/', [SchoolController::class, 'store'])->name('store');
        Route::match(['put', 'patch'], '/{school}', [SchoolController::class, 'update'])->name('update');
        Route::delete('/{school}', [SchoolController::class, 'destroy'])->name('destroy');
    });

    /*
    |--------------------------------------------------------------------------
    | Girls (Beneficiaries)
    |--------------------------------------------------------------------------
    | Every route in this group requires a Sanctum token.
    |
    | Read:   Moderator, Admin, Superadmin, OMDC, Sub-county DCS (all records)
    |         and Community Champion (actively assigned girls only).
    | Manage: Moderator, Admin, Superadmin (all records) and Community Champion
    |         (actively assigned girls only). OMDC and Sub-county DCS are read-only.
    |
    | Assign: Admin and superadmin only, via PATCH /girls/{girl}/champion.
    |
    | The role middleware decides which methods a role may call. GirlController
    | repeats those checks and additionally scopes champions by champion_id +
    | is_active, so access cannot be bypassed by guessing another girl's ID.
    */
    Route::prefix('girls')->name('api.girls.')->group(function (): void {
        Route::middleware('role:moderator,Admin,superadmin,comunity-champion,omdc,subcountydcs')->group(function (): void {
            Route::get('/', [GirlController::class, 'index'])->name('index');
            Route::get('/{girl}', [GirlController::class, 'show'])->name('show');
        });

        Route::middleware('role:moderator,Admin,superadmin,comunity-champion')->group(function (): void {
            Route::post('/', [GirlController::class, 'store'])->name('store');
            Route::match(['put', 'patch'], '/{girl}', [GirlController::class, 'update'])->name('update');
            Route::delete('/{girl}', [GirlController::class, 'destroy'])->name('destroy');
        });

        Route::middleware('role:Admin,superadmin')->group(function (): void {
            Route::patch('/{girl}/champion', [GirlController::class, 'assignChampion'])->name('assign-champion');
        });
    });

    /*
    |--------------------------------------------------------------------------
    | Consent Forms (Admin / Superadmin)
    |--------------------------------------------------------------------------
    | Full CRUD for private consent documents. Every response includes a
    | short-lived signed URL for downloading the file; the download route also
    | verifies that signature before streaming from the private disk.
    */
    Route::middleware('role:Admin,superadmin')
        ->prefix('consent-forms')
        ->name('api.consent-forms.')
        ->group(function (): void {
            Route::get('/', [ConsentFormController::class, 'index'])->name('index');
            Route::post('/', [ConsentFormController::class, 'store'])->name('store');
            Route::get('/{consentForm}', [ConsentFormController::class, 'show'])->name('show');
            Route::match(['put', 'patch'], '/{consentForm}', [ConsentFormController::class, 'update'])->name('update');
            Route::delete('/{consentForm}', [ConsentFormController::class, 'destroy'])->name('destroy');
            Route::get('/{consentForm}/download', [ConsentFormController::class, 'download'])
                ->middleware('signed')
                ->name('download');
        });

    /*
    |--------------------------------------------------------------------------
    | Dashboard Statistics (Monitoring Roles)
    |--------------------------------------------------------------------------
    | Admin, superadmin, M&E officer, OMDC and Sub-county DCS can read aggregate
    | programme statistics and download the same data as PDF reports. Community
    | champions and ordinary users are intentionally excluded: the dashboard
    | exposes programme-wide counts rather than their assigned beneficiary set.
    */
    Route::prefix('dashboard')
        ->name('api.dashboard.')
        ->group(function (): void {
            Route::middleware('role:Admin,superadmin,m&e officer,omdc,subcountydcs')->group(function (): void {
                Route::get('/statistics', [DashboardController::class, 'index'])->name('statistics');
                Route::get('/statistics/pdf', [DashboardController::class, 'download'])->name('statistics.download');
            });
        });

    /*
    |--------------------------------------------------------------------------
    | Role-Protected Endpoints (Demo / Verification)
    |--------------------------------------------------------------------------
    */
    Route::prefix('roles')->group(function (): void {
        Route::get('/admin-only', [RoleDemoController::class, 'adminOnly'])
            ->middleware('role:Admin,superadmin')
            ->name('api.roles.admin');

        Route::get('/moderator-only', [RoleDemoController::class, 'moderatorOnly'])
            ->middleware('role:moderator,Admin,superadmin')
            ->name('api.roles.moderator');

        Route::get('/community-champion-only', [RoleDemoController::class, 'communityChampionOnly'])
            ->middleware('role:comunity-champion,Admin,superadmin')
            ->name('api.roles.community-champion');

        Route::get('/subcountydcs-only', [RoleDemoController::class, 'subCountyDcsOnly'])
            ->middleware('role:subcountydcs,Admin,superadmin')
            ->name('api.roles.subcountydcs');

        Route::get('/me-officer-only', [RoleDemoController::class, 'meOfficerOnly'])
            ->middleware('role:m&e officer,Admin,superadmin')
            ->name('api.roles.me-officer');

        Route::get('/omdc-only', [RoleDemoController::class, 'omdcOnly'])
            ->middleware('role:omdc,Admin,superadmin')
            ->name('api.roles.omdc');
    });
});
