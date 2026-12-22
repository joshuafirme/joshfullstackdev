<?php

use App\Http\Controllers\Workspace\ApiController;
use App\Http\Middleware\WorkspaceDeviceAuthentication;
use Illuminate\Support\Facades\Route;

Route::prefix('workspace/v1')->name('workspace.api.')->group(function (): void {
    Route::post('/devices/register', [ApiController::class, 'register'])->middleware('throttle:workspace-pairing')->name('register');
    foreach (['devices/status' => ['get', 'status', 'projects:read'], 'devices/heartbeat' => ['post', 'heartbeat', 'projects:read'], 'devices/disconnect' => ['post', 'disconnect', 'projects:read'], 'projects' => ['get', 'projects', 'projects:read'], 'conversations/sync' => ['post', 'sync', 'sync:write'], 'conversations/batch' => ['post', 'sync', 'sync:write'], 'handoffs' => ['post', 'handoff', 'handoffs:write']] as $uri => [$method,$action,$ability]) {
        Route::$method('/'.$uri, [ApiController::class, $action])->middleware([WorkspaceDeviceAuthentication::class.':'.$ability, 'throttle:workspace-device'])->name(str_replace('/', '.', $uri));
    }
});
