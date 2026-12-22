<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

class WorkspacePrivacy
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->is('admin/workspace*', 'api/workspace/*')) {
            return $next($request);
        }
        if ($request->is('admin/workspace*')) {
            Inertia::encryptHistory();
        }
        if ($request->is('api/workspace/*')) {
            abort_if(strlen($request->getContent()) > 1048576, 413, 'Workspace payload exceeds 1 MiB.');
            abort_if(app()->isProduction() && ! $request->isSecure(), 426, 'HTTPS is required. Configure your trusted TLS proxy.');
        }
        $response = $next($request);
        $response->headers->set('Cache-Control', 'private, no-store');
        $response->headers->set('X-Robots-Tag', 'noindex, nofollow');
        $response->headers->set('Referrer-Policy', 'no-referrer');
        $response->headers->set('X-Content-Type-Options', 'nosniff');

        return $response;
    }
}
