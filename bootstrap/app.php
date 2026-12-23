<?php

use App\Http\Middleware\HandleInertiaRequests;
use App\Http\Middleware\SecurityHeaders;
use App\Http\Middleware\WorkspacePrivacy;
use App\Services\Workspace\Finance\ReturnLocation;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Middleware\TrustProxies;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(api: __DIR__.'/../routes/api.php', web: __DIR__.'/../routes/web.php', commands: __DIR__.'/../routes/console.php', health: '/up')
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->prepend([TrustProxies::class, WorkspacePrivacy::class]);
        $middleware->web(append: [SecurityHeaders::class, HandleInertiaRequests::class]);

        $middleware->redirectGuestsTo('/admin/login');
        $middleware->redirectUsersTo('/admin');
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->dontReportWhen(fn (Throwable $e) => request()->is('admin/workspace*', 'api/workspace/*'));
        $exceptions->render(function (Throwable $e, Request $request) {
            if (! $request->is('admin/workspace*', 'api/workspace/*')) {
                return null;
            }
            if ($e instanceof ValidationException) {
                if ($request->is('admin/workspace/finance', 'admin/workspace/finance/*')) {
                    return redirect(ReturnLocation::for($request))->withErrors($e->errors());
                }

                return $request->is('api/workspace/*') ? response()->json(['message' => 'Validation failed.', 'errors' => $e->errors()], 422) : back()->withErrors($e->errors());
            }
            if ($request->is('api/workspace/*')) {
                $status = $e instanceof HttpExceptionInterface ? $e->getStatusCode() : ($e instanceof ModelNotFoundException ? 404 : ($e instanceof AuthorizationException ? 403 : 500));
                if ($status >= 500) {
                    Log::error('Workspace request failed', ['exception_type' => get_class($e)]);
                }
                $message = match ($status) {
                    401 => 'Invalid device credentials.',403 => 'Workspace permission denied.',404 => 'Workspace record not found.',409 => 'Pairing, idempotency, or deleted-source conflict.',413 => 'Workspace payload exceeds 1 MiB.',426 => 'HTTPS required. Configure the trusted TLS proxy.',429 => 'Too many requests.',default => 'Workspace request failed.'
                };

                return response()->json(['message' => $message, 'errors' => (object) []], $status, $e instanceof HttpExceptionInterface ? $e->getHeaders() : []);
            }
            if (! $e instanceof HttpExceptionInterface && ! $e instanceof AuthenticationException && ! $e instanceof AuthorizationException && ! $e instanceof ModelNotFoundException) {
                Log::error('Workspace page failed', ['exception_type' => get_class($e)]);

                return response('The private workspace could not complete this request.', 500);
            }

            return null;
        });
        $exceptions->respond(function ($response) {
            if (request()->is('admin/workspace*', 'api/workspace/*')) {
                $response->headers->set('Cache-Control', 'private, no-store');
                $response->headers->set('X-Robots-Tag', 'noindex, nofollow');
                $response->headers->set('Referrer-Policy', 'no-referrer');
                $response->headers->set('X-Content-Type-Options', 'nosniff');
            }

            return $response;
        });
        $exceptions->shouldRenderJsonWhen(fn (Request $request) => $request->expectsJson());
    })->create();
