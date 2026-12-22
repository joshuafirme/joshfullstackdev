<?php

namespace App\Http\Middleware;

use App\Models\User;
use App\Models\Workspace\DeviceToken;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class WorkspaceDeviceAuthentication
{
    public function handle(Request $request, Closure $next, string $ability = 'projects:read'): Response
    {
        $raw = $request->bearerToken();
        abort_unless(is_string($raw) && strlen($raw) <= 200, 401, 'Invalid device credentials.');
        $token = DeviceToken::with('device')->where('token_hash', hash('sha256', $raw))->first();
        abort_unless($token && ! $token->revoked_at && $token->expires_at->isFuture() && $token->device?->sync_enabled, 401, 'Invalid device credentials.');
        abort_unless(User::whereKey($token->device->user_id)->where('is_admin', true)->exists(), 401, 'Device owner is no longer authorized.');
        abort_unless(in_array($ability, $token->abilities, true), 403, 'This credential cannot access this endpoint.');
        $request->attributes->set('workspace_device', $token->device);
        $request->attributes->set('workspace_token', $token);

        return $next($request);
    }
}
