<?php

use App\Http\Controllers\Workspace\ConversationController;
use App\Http\Controllers\Workspace\DeviceController;
use App\Http\Controllers\Workspace\RecordsController;
use App\Http\Controllers\Workspace\WorkspaceController;
use Illuminate\Support\Facades\Route;

Route::prefix('admin/workspace')->name('workspace.')->middleware(['auth', 'can:manage-workspace'])->group(function (): void {
    Route::get('/', [WorkspaceController::class, 'index'])->name('overview');
    Route::get('/instructions', [WorkspaceController::class, 'instructions'])->name('instructions');
    Route::get('/settings', [WorkspaceController::class, 'settings'])->name('settings');
    Route::put('/settings', [WorkspaceController::class, 'updateSettings'])->name('settings.update');
    Route::get('/sync-logs', [WorkspaceController::class, 'logs'])->name('logs');
    Route::get('/devices', [DeviceController::class, 'index'])->name('devices.index');
    Route::post('/devices/pair', [DeviceController::class, 'pair'])->middleware('throttle:10,1')->name('devices.pair');
    Route::put('/devices/{device}', [DeviceController::class, 'update'])->name('devices.update');
    Route::post('/devices/{device}/revoke', [DeviceController::class, 'revoke'])->name('devices.revoke');
    Route::post('/devices/{device}/rotate', [DeviceController::class, 'rotate'])->name('devices.rotate');
    Route::get('/conversations', [ConversationController::class, 'index'])->name('conversations.index');
    Route::get('/conversations/{conversation}/export', [ConversationController::class, 'export'])->name('conversations.export');
    Route::get('/conversations/{conversation}', [ConversationController::class, 'show'])->name('conversations.show');
    Route::put('/conversations/{conversation}', [ConversationController::class, 'update'])->name('conversations.update');
    Route::delete('/conversations/{conversation}', [ConversationController::class, 'destroy'])->name('conversations.destroy');
    Route::prefix('/records/{resource}')->whereIn('resource', ['projects', 'knowledge', 'handoffs', 'tasks'])->name('records.')->group(function (): void {
        Route::get('/', [RecordsController::class, 'index'])->name('index');
        Route::get('/create', [RecordsController::class, 'create'])->name('create');
        Route::post('/', [RecordsController::class, 'store'])->name('store');
        Route::get('/{id}/edit', [RecordsController::class, 'edit'])->whereNumber('id')->name('edit');
        Route::get('/{id}/export', [RecordsController::class, 'export'])->whereNumber('id')->name('export');
        Route::get('/{id}', [RecordsController::class, 'show'])->whereNumber('id')->name('show');
        Route::put('/{id}', [RecordsController::class, 'update'])->whereNumber('id')->name('update');
        Route::delete('/{id}', [RecordsController::class, 'destroy'])->whereNumber('id')->name('destroy');
    });
});
