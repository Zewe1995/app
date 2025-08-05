<?php
namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class TelegramWebhookMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        // Verify Telegram webhook token (optional but recommended)
        $webhookToken = config('telegram.webhook_token');

        if ($webhookToken) {
            $providedToken = $request->header('X-Telegram-Bot-Api-Secret-Token');

            if ($providedToken !== $webhookToken) {
                return response()->json(['error' => 'Unauthorized'], 401);
            }
        }

        // Log webhook requests for debugging
        if (config('app.debug')) {
            \Log::info('Telegram Webhook Request', [
                'ip' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'content_type' => $request->header('Content-Type')
            ]);
        }

        return $next($request);
    }
}
