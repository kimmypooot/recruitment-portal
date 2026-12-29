<?php

use App\Http\Middleware\AddCspHeaders;
use App\Http\Middleware\EnsureAdminAccess;
use App\Http\Middleware\EnsureNoConflictOfInterest;
use App\Http\Middleware\EnsurePipelineStageAccessible;
use App\Http\Middleware\EnsureRole;
use App\Http\Middleware\ForceHttps;
use App\Http\Middleware\HandleInertiaRequests;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // After TrustProxies, or a TLS-terminating proxy causes an endless redirect.
        $middleware->append(ForceHttps::class);
        $middleware->append(AddCspHeaders::class);
        $middleware->appendToGroup('web', HandleInertiaRequests::class);

        // Called by IMIS server-to-server; the `sid` is its credential.
        $middleware->validateCsrfTokens(except: ['sso/logout']);

        $middleware->alias([
            'role' => EnsureRole::class,
            'admin-access' => EnsureAdminAccess::class,
            'pipeline-stage' => EnsurePipelineStageAccessible::class,
            'no-conflict' => EnsureNoConflictOfInterest::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Always JSON for api/*, and preserve Laravel's default
        // Accept-header-based detection for everything else — a couple of
        // public web.php routes (e.g. the background-investigation upload
        // form) are submitted via axios expecting JSON even though they
        // aren't under /api/*. Without the `|| $request->expectsJson()`
        // fallback, a validation failure there would render as an HTML
        // redirect instead of a JSON 422, which axios follows silently
        // (redirects are transparent to XHR) and the caller never sees
        // the error.
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        // Serve the CSC-branded Error.vue page for standard HTTP error
        // statuses on web (non-API) requests once debug mode is off, so
        // applicants hitting a 404/419/429/500/etc. in production see a
        // branded, actionable page instead of Laravel's default output.
        // Left alone when APP_DEBUG is on so local/staging debugging still
        // gets the full diagnostic page.
        $exceptions->respond(function (SymfonyResponse $response, Throwable $e, Request $request) {
            if (config('app.debug') || $request->is('api/*')) {
                return $response;
            }

            $status = $response->getStatusCode();

            if (! in_array($status, [400, 403, 404, 419, 429, 500, 503], true)) {
                return $response;
            }

            return Inertia::render('Error', ['status' => $status])
                ->toResponse($request)
                ->setStatusCode($status);
        });
    })->create();
