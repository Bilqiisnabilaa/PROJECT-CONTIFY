<?php

use Illuminate\Support\Facades\Route;

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\PackageController;
use App\Http\Controllers\Api\OrderController;
use App\Http\Controllers\Api\PaymentController;
use App\Http\Controllers\Api\FreelancerController;
use App\Http\Controllers\Api\ClientController;
use App\Http\Controllers\Api\AdminRevisionController;


/*
|--------------------------------------------------------------------------
| PUBLIC API
|--------------------------------------------------------------------------
*/

Route::prefix('auth')->group(function () {

    Route::post('/register', [AuthController::class, 'register']);
    Route::post('/login', [AuthController::class, 'login']);

});

/*
|--------------------------------------------------------------------------
| PROTECTED API
|--------------------------------------------------------------------------
*/

Route::middleware('auth:sanctum')->group(function () {

    /*
    |--------------------------------------------------------------------------
    | AUTH
    |--------------------------------------------------------------------------
    */

    Route::get('/auth/me', [AuthController::class, 'me']);
    Route::post('/auth/logout', [AuthController::class, 'logout']);

    /*
    |--------------------------------------------------------------------------
    | PACKAGES
    |--------------------------------------------------------------------------
    */

    Route::apiResource('packages', PackageController::class);

    /*
    |--------------------------------------------------------------------------
    | ORDERS
    |--------------------------------------------------------------------------
    */

    Route::apiResource('orders', OrderController::class);

    /*
    |--------------------------------------------------------------------------
    | PAYMENT
    |--------------------------------------------------------------------------
    */

    // Melihat payment terakhir
    Route::get(
        '/orders/{order}/payment',
        [PaymentController::class, 'show']
    );

    // Membuat payment
    Route::post(
        '/orders/{order}/payment',
        [PaymentController::class, 'store']
    );

    // Upload bukti pembayaran
    Route::post(
        '/payments/{payment}/upload-proof',
        [PaymentController::class, 'uploadProof']
    );

    // Simulasi verifikasi pembayaran
    Route::post(
        '/payments/{payment}/verify',
        [PaymentController::class, 'verify']
    );

    /*
    |--------------------------------------------------------------------------
    | FREELANCER
    |--------------------------------------------------------------------------
    */

    // Job Board
    Route::get(
        '/freelancer/jobs',
        [FreelancerController::class, 'jobs']
    );

    // Ambil pekerjaan
    Route::post(
        '/freelancer/jobs/{order}/take',
        [FreelancerController::class, 'take']
    );

    // Daftar task freelancer
    Route::get(
        '/freelancer/tasks',
        [FreelancerController::class, 'tasks']
    );

    // Detail task
    Route::get(
        '/freelancer/tasks/{order}',
        [FreelancerController::class, 'showTask']
    );

    // Submit hasil pekerjaan
    Route::post(
        '/freelancer/tasks/{order}/submit',
        [FreelancerController::class, 'submit']
    );

    /*
|--------------------------------------------------------------------------
| CLIENT
|--------------------------------------------------------------------------
*/

    Route::get(
        '/client/orders/{order}',
        [ClientController::class, 'show']
    );

    Route::post(
        '/client/orders/{order}/revision',
        [ClientController::class, 'requestRevision']
    );

    Route::post(
        '/client/orders/{order}/approve',
        [ClientController::class, 'approve']
    );

    Route::prefix('admin')->group(function () {

        Route::get('/revisions', [
            AdminRevisionController::class,
            'index'
        ]);

        Route::post('/revisions/{revision}/forward', [
            AdminRevisionController::class,
            'forward'
        ]);

        Route::post('/revisions/{revision}/reject', [
            AdminRevisionController::class,
            'reject'
        ]);

    });
});