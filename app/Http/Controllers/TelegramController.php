<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use App\Services\TelegramService;
use Illuminate\Support\Facades\Log;

class TelegramController extends Controller
{
    private TelegramService $telegramService;

    public function __construct(TelegramService $telegramService)
    {
        $this->telegramService = $telegramService;
    }

    /**
     * Handle incoming webhook from Telegram
     */
    public function webhook(Request $request): JsonResponse
    {
        try {
            $update = $request->all();

            Log::info('Telegram Webhook Received', [
                'update_id' => $update['update_id'] ?? null,
                'message_id' => $update['message']['message_id'] ?? null,
                'from_id' => $update['message']['from']['id'] ?? null
            ]);

            $this->telegramService->processUpdate($update);

            return response()->json(['status' => 'ok']);

        } catch (\Exception $e) {
            Log::error('Webhook Processing Error', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
                'request_data' => $request->all()
            ]);

            return response()->json(['status' => 'error'], 500);
        }
    }

    /**
     * Set webhook URL
     */
    public function setWebhook(Request $request): JsonResponse
    {
        $webhookUrl = $request->input('url', config('telegram.webhook_url'));

        if (!$webhookUrl) {
            return response()->json([
                'error' => 'Webhook URL is required'
            ], 400);
        }

        $result = $this->telegramService->setWebhook($webhookUrl);

        return response()->json([
            'success' => $result['ok'] ?? false,
            'description' => $result['description'] ?? null
        ]);
    }

    /**
     * Get webhook info
     */
    public function getWebhookInfo(): JsonResponse
    {
        $response = \Http::post("https://api.telegram.org/bot" . config('telegram.bot_token') . "/getWebhookInfo");

        return response()->json($response->json());
    }

    /**
     * Delete webhook
     */
    public function deleteWebhook(): JsonResponse
    {
        $response = \Http::post("https://api.telegram.org/bot" . config('telegram.bot_token') . "/deleteWebhook");

        return response()->json($response->json());
    }

    /**
     * Send test message
     */
    public function sendTestMessage(Request $request): JsonResponse
    {
        $chatId = $request->input('chat_id');
        $message = $request->input('message', 'تست پیام از ربات');

        if (!$chatId) {
            return response()->json(['error' => 'chat_id is required'], 400);
        }

        $result = $this->telegramService->sendMessage($chatId, $message);

        return response()->json($result);
    }

    /**
     * Get bot info
     */
    public function getBotInfo(): JsonResponse
    {
        $response = \Http::post("https://api.telegram.org/bot" . config('telegram.bot_token') . "/getMe");

        return response()->json($response->json());
    }

    /**
     * Bot statistics
     */
    public function getStats(): JsonResponse
    {
        $stats = [
            'total_users' => \App\Models\User::count(),
            'active_users_today' => \App\Models\User::whereDate('updated_at', today())->count(),
            'total_conversations' => \App\Models\Conversation::count(),
            'ai_requests_today' => \App\Models\AIRequest::whereDate('created_at', today())->count(),
            'ai_requests_by_service' => \App\Models\AIRequest::select('service_type')
                ->selectRaw('count(*) as count')
                ->groupBy('service_type')
                ->pluck('count', 'service_type'),
            'success_rate' => $this->calculateSuccessRate()
        ];

        return response()->json($stats);
    }

    /**
     * Calculate success rate for AI requests
     */
    private function calculateSuccessRate(): float
    {
        $total = \App\Models\AIRequest::count();

        if ($total === 0) {
            return 0;
        }

        $successful = \App\Models\AIRequest::where('status', 'completed')->count();

        return round(($successful / $total) * 100, 2);
    }
}
