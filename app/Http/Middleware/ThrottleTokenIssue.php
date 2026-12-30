<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Cache\RateLimiter;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

class ThrottleTokenIssue
{
    private const MAX_ATTEMPTS = 5;

    private const DECAY_SECONDS = 60;

    public function __construct(private readonly RateLimiter $limiter) {}

    public function handle(Request $request, Closure $next): Response
    {
        $email = Str::lower(trim((string) $request->input('email')));
        $key = 'token-issue:'.hash('sha256', $email.'|'.$request->ip());

        if ($this->limiter->tooManyAttempts($key, self::MAX_ATTEMPTS)) {
            return response()->json([
                'message' => 'Limite de tentativas excedido.',
                'code' => 'rate_limited',
            ], 429, [
                'Retry-After' => (string) $this->limiter->availableIn($key),
                'X-RateLimit-Limit' => (string) self::MAX_ATTEMPTS,
                'X-RateLimit-Remaining' => '0',
            ]);
        }

        $this->limiter->hit($key, self::DECAY_SECONDS);
        $response = $next($request);
        $response->headers->set('X-RateLimit-Limit', (string) self::MAX_ATTEMPTS);
        $response->headers->set(
            'X-RateLimit-Remaining',
            (string) max(0, self::MAX_ATTEMPTS - $this->limiter->attempts($key))
        );

        return $response;
    }
}
