<?php
namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpFoundation\Response;

class RateLimitMiddleware
{
    public function handle(Request $request, Closure $next, int $maxAttempts = 60, int $decayMinutes = 1): Response
    {
        $key = $this->resolveRequestSignature($request);
        $attempts = Cache::get($key, 0);

        if ($attempts >= $maxAttempts) {
            return response()->json([
                'error' => 'Rate limit exceeded. Please try again later.'
            ], 429);
        }

        Cache::put($key, $attempts + 1, now()->addMinutes($decayMinutes));

        return $next($request);
    }

    protected function resolveRequestSignature(Request $request): string
    {
        // Use Telegram user ID if available, otherwise fall back to IP
        $telegramData = $request->json();
        $userId = $telegramData['message']['from']['id'] ??
            $telegramData['callback_query']['from']['id'] ??
            $request->ip();

        return 'telegram_rate_limit:' . $userId;
    }
}
