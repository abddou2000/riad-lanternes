<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * En-têtes de sécurité sur toutes les pages (site + admin).
 */
final class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        /** @var Response $response */
        $response = $next($request);

        $h = $response->headers;
        $h->set('X-Content-Type-Options', 'nosniff');
        $h->set('X-Frame-Options', 'SAMEORIGIN');
        $h->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $h->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=(), payment=()');
        if ($request->isSecure()) {
            $h->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        }
        if ($request->is('reservation/*', 'reserver*', 'en/booking/*', 'en/book*', 'experience/*', 'en/experience-booking/*', 'admin*')) {
            $h->set('Cache-Control', 'no-store, private');
        }
        if ($request->is('reservation/*', 'en/booking/*', 'experience/*', 'en/experience-booking/*')) {
            $h->set('X-Robots-Tag', 'noindex, nofollow');
        }

        return $response;
    }
}
