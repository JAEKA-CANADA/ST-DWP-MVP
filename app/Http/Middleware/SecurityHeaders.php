<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Defence in depth at the transport and browser layer.
 *
 * Content Security Policy helps prevent injected content from executing
 * scripts in the browser. Vite development-server permissions are enabled
 * only in the local environment.
 */
class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $isLocal = app()->environment('local');

        // Vite development server.
        $viteOrigin = 'http://127.0.0.1:5173';

        $scriptSrc = ["'self'"];
        $styleSrc = [
            "'self'",
            'https://fonts.googleapis.com',
        ];
        $connectSrc = ["'self'"];

        if ($isLocal) {
            // Permit Vite development scripts and stylesheet modules.
            $scriptSrc[] = $viteOrigin;
            $styleSrc[] = $viteOrigin;

            // Permit Vite's HTTP requests and WebSocket hot reload.
            $connectSrc[] = $viteOrigin;
            $connectSrc[] = 'ws://127.0.0.1:5173';
        }

        $csp = [
            "default-src 'self'",
            'script-src ' . implode(' ', $scriptSrc),
            'style-src ' . implode(' ', $styleSrc),
            "font-src 'self' https://fonts.gstatic.com",
            "img-src 'self' data:",
            'connect-src ' . implode(' ', $connectSrc),
            "form-action 'self'",
            "frame-ancestors 'none'",
            "base-uri 'self'",
        ];

        $response->headers->add([
            'X-Content-Type-Options' => 'nosniff',
            'X-Frame-Options' => 'DENY',
            'Referrer-Policy' => 'same-origin',
            'Permissions-Policy' => 'geolocation=(), microphone=(), camera=()',
            'Content-Security-Policy' => implode('; ', $csp),
        ]);

        if (app()->environment('production')) {
            $response->headers->set(
                'Strict-Transport-Security',
                'max-age=31536000; includeSubDomains'
            );
        }

        return $response;
    }
}
