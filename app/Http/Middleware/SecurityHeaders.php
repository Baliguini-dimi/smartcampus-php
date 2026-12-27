<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class SecurityHeaders
{
    /**
     * Alpine evaluates its expressions, hence unsafe-eval. No inline script is allowed.
     * Inline styles stay for the height of the chart bars.
     */
    private const CSP = [
        "default-src 'self'",
        "script-src 'self' 'unsafe-eval'",
        "style-src 'self' 'unsafe-inline'",
        "font-src 'self' data:",
        "img-src 'self' data: blob:",
        "connect-src 'self'",
        "object-src 'none'",
        "base-uri 'self'",
        // Browsers also apply this to the redirect that follows a form: the payment page of a subscription.
        "form-action 'self' https://pay.jeko.africa https://checkout.paystack.com",
        "frame-ancestors 'self'",
    ];

    public function handle(Request $request, Closure $next)
    {
        $response = $next($request);
        $headers = $response->headers;

        $headers->set('X-Content-Type-Options', 'nosniff');
        $headers->set('X-Frame-Options', 'SAMEORIGIN');
        $headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=()');

        // The Vite dev server runs on another origin, so the policy is skipped locally.
        if (! app()->isLocal()) {
            $headers->set('Content-Security-Policy', implode('; ', self::CSP));
        }

        if ($request->isSecure()) {
            $headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        }

        return $response;
    }
}
