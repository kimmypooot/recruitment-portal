<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AddCspHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $viteDevOrigins = '';

        if (app()->environment('local') && config('app.debug')) {
            $viteDevOrigins = ' http://127.0.0.1:5183 ws://127.0.0.1:5183';
        }

        // IMIS photos (users.google_avatar) of staff signed in from IMIS.
        $imisImages = config('services.imis.asset_origin') ? ' '.config('services.imis.asset_origin') : '';

        $csp = "default-src 'self'; "
            // The hash is the one-line boot timer in partials/imis-boot.blade.php.
            ."script-src 'self' 'sha256-iZIM6a67AJ+fW7v7scLTTliB915pt1uAIO4u80tGm50='{$viteDevOrigins}; "
            ."style-src 'self' 'unsafe-inline'{$viteDevOrigins}; "
            // Poppins is bundled; in dev Vite serves it, so its origin must be allowed here too.
            ."font-src 'self' data:{$viteDevOrigins}; "
            ."img-src 'self' data: blob: https://*.googleusercontent.com{$imisImages}; "
            // The in-page document viewer shows applicants' files from blob: URLs.
            ."frame-src 'self' blob:; "
            ."connect-src 'self'{$viteDevOrigins}; "
            ."form-action 'self'; "
            ."base-uri 'self'; "
            ."frame-ancestors 'none'; "
            ."object-src 'none'";

        $response->headers->set('Content-Security-Policy', $csp);
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('X-Frame-Options', 'DENY');
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=(), payment=()');

        if ($request->secure()) {
            $response->headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        }

        return $response;
    }
}
