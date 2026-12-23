<?php

use App\Http\Controllers\Workspace\Finance\BillingController;
use App\Http\Controllers\Workspace\Finance\ClientController;
use App\Http\Controllers\Workspace\Finance\ContractController;
use App\Http\Controllers\Workspace\Finance\DashboardController;
use App\Http\Controllers\Workspace\Finance\DocumentController;
use App\Http\Controllers\Workspace\Finance\ImportController;
use App\Http\Controllers\Workspace\Finance\PaymentController;
use App\Http\Controllers\Workspace\Finance\ReportController;
use Illuminate\Support\Facades\Route;

Route::prefix('admin/workspace/finance')->name('finance.')->middleware(['auth', 'can:manage-finance'])->group(function (): void {
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/projects/{project}', [DashboardController::class, 'project'])->name('projects.show');
    Route::put('/reminders', [DashboardController::class, 'reminders'])->name('reminders.update');
    Route::get('/reports', [ReportController::class, 'index'])->name('reports');
    Route::get('/imports', [ImportController::class, 'index'])->name('imports.index');
    Route::post('/imports', [ImportController::class, 'store'])->middleware('throttle:10,1')->name('imports.store');
    Route::get('/imports/{import}', [ImportController::class, 'show'])->name('imports.show');
    Route::post('/imports/{import}/map', [ImportController::class, 'map'])->name('imports.map');
    Route::post('/imports/{import}/confirm', [ImportController::class, 'confirm'])->middleware('throttle:10,1')->name('imports.confirm');
    Route::get('/documents/{document}', [DocumentController::class, 'show'])->name('documents.show');
    Route::post('/documents/{resource}/{id}', [DocumentController::class, 'store'])->whereIn('resource', ['contracts', 'billings', 'payments'])->whereNumber('id')->name('documents.store');
    foreach (['clients' => ClientController::class, 'contracts' => ContractController::class, 'billings' => BillingController::class] as $resource => $controller) {
        Route::get('/'.$resource, [$controller, 'index'])->name($resource.'.index');
        Route::get('/'.$resource.'/create', [$controller, 'create'])->name($resource.'.create');
        Route::post('/'.$resource, [$controller, 'store'])->name($resource.'.store');
        Route::get('/'.$resource.'/{id}/edit', [$controller, 'edit'])->whereNumber('id')->name($resource.'.edit');
        Route::get('/'.$resource.'/{id}', [$controller, 'show'])->whereNumber('id')->name($resource.'.show');
        Route::put('/'.$resource.'/{id}', [$controller, 'update'])->whereNumber('id')->name($resource.'.update');
        Route::delete('/'.$resource.'/{id}', [$controller, 'destroy'])->whereNumber('id')->name($resource.'.destroy');
    }
    Route::get('/payments', [PaymentController::class, 'index'])->name('payments.index');
    Route::get('/payments/create', [PaymentController::class, 'create'])->name('payments.create');
    Route::post('/payments', [PaymentController::class, 'store'])->name('payments.store');
    Route::get('/payments/{payment}', [PaymentController::class, 'show'])->name('payments.show');
    Route::put('/payments/{payment}/allocations', [PaymentController::class, 'allocate'])->name('payments.allocate');
    Route::post('/payments/{payment}/void', [PaymentController::class, 'void'])->name('payments.void');
});
