<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Vite;
use Symfony\Component\HttpFoundation\Response;

class SecurityHeaders
{
    /**
     * Route name patterns that receive the strict nonce-based CSP.
     *
     * @var array<int, string>
     */
    private const GUEST_ROUTE_PATTERNS = [
        'login',
        'password.*',
        'verification.resend.*',
        'support.track',
        'support.login-assistance',
    ];

    /**
     * Handle an incoming request.
     *
     * @param \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response) $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $isGuestAuthRoute = $request->routeIs(self::GUEST_ROUTE_PATTERNS);
        $nonce = null;

        if ($isGuestAuthRoute) {
            $nonce = base64_encode(random_bytes(16));
            Vite::useCspNonce($nonce);
        }

        /** @var Response $response */
        $response = $next($request);

        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('X-Frame-Options', 'DENY');
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');

        if ($isGuestAuthRoute && $nonce !== null) {
            $response->headers->set('Content-Security-Policy', $this->buildGuestCsp($nonce));
        } else {
            $response->headers->set('Content-Security-Policy', "frame-ancestors 'none'");
        }

        return $response;
    }

    private function buildGuestCsp(string $nonce): string
    {
        $isLocal = app()->environment('local');
        $devHttp = $isLocal ? ' http://localhost:5173 http://127.0.0.1:5173 http://192.168.6.131:5173' : '';
        $devWs = $isLocal ? ' ws://localhost:5173 ws://127.0.0.1:5173 ws://192.168.6.131:5173' : '';

        return implode('; ', [
            "default-src 'self'",
            "script-src 'self' 'nonce-{$nonce}'{$devHttp}",
            "style-src 'self' 'nonce-{$nonce}' https://fonts.googleapis.com{$devHttp}",
            "font-src 'self' https://fonts.gstatic.com data:",
            "img-src 'self' data:",
            "connect-src 'self'{$devHttp}{$devWs}",
            "base-uri 'self'",
            "form-action 'self'",
            "frame-ancestors 'none'",
        ]);
    }
}
