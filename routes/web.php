<?php

use App\Http\Controllers\Api\PurchaseRequestController;
use App\Http\Controllers\AuthController;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Support\Facades\Route;

Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login']);
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

Route::get('/', function () {
    return view('purchase-requests', [
        'currentUser' => auth()->user(),
    ]);
})->middleware('auth');

Route::prefix('api')
    ->middleware('auth')
    ->withoutMiddleware([VerifyCsrfToken::class])
    ->group(function () {
        Route::get('/users', [PurchaseRequestController::class, 'users']);
        Route::get('/audit-trails', [PurchaseRequestController::class, 'auditTrails']);
        Route::get('/purchase-requests', [PurchaseRequestController::class, 'index']);
        Route::post('/purchase-requests', [PurchaseRequestController::class, 'store']);
        Route::get('/purchase-requests/{purchaseRequest}', [PurchaseRequestController::class, 'show']);
        Route::put('/purchase-requests/{purchaseRequest}', [PurchaseRequestController::class, 'update']);
        Route::post('/purchase-requests/{purchaseRequest}/submit', [PurchaseRequestController::class, 'submit']);
        Route::post('/purchase-requests/{purchaseRequest}/approve', [PurchaseRequestController::class, 'approve']);
        Route::post('/purchase-requests/{purchaseRequest}/reject', [PurchaseRequestController::class, 'reject']);
    });
