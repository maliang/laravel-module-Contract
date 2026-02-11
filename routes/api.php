<?php

use Illuminate\Support\Facades\Route;
use Modules\Contract\Http\Controllers\Admin\ContractController;
use Modules\Contract\Http\Controllers\Admin\PaymentController;

/*
 *--------------------------------------------------------------------------
 * Contract Admin API Routes
 *--------------------------------------------------------------------------
 */

Route::prefix('api/admin/contract')->middleware(['auth:admin', \Lartrix\Middleware\Authenticate::class])->group(function () {
    // 合同管理
    Route::get('contracts', [ContractController::class, 'index']);
    Route::post('contracts', [ContractController::class, 'store']);
    Route::get('contracts/{id}', [ContractController::class, 'show']);
    Route::put('contracts/{id}', [ContractController::class, 'update']);
    Route::delete('contracts/{id}', [ContractController::class, 'destroy']);

    // 收付款管理
    Route::get('payments', [PaymentController::class, 'index']);
    Route::post('payments', [PaymentController::class, 'store']);
    Route::get('payments/{id}', [PaymentController::class, 'show']);
    Route::put('payments/{id}', [PaymentController::class, 'update']);
    Route::delete('payments/{id}', [PaymentController::class, 'destroy']);
    Route::post('payments/{id}/confirm', [PaymentController::class, 'confirm']);
});
