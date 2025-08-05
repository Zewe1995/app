<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\TelegramController;

// Telegram webhook routes
Route::prefix('telegram')->group(function () {
    Route::post('/webhook', [TelegramController::class, 'webhook'])->name('telegram.webhook');
    Route::post('/set-webhook', [TelegramController::class, 'setWebhook'])->name('telegram.set-webhook');
    Route::get('/webhook-info', [TelegramController::class, 'getWebhookInfo'])->name('telegram.webhook-info');
    Route::post('/delete-webhook', [TelegramController::class, 'deleteWebhook'])->name('telegram.delete-webhook');
    Route::get('/bot-info', [TelegramController::class, 'getBotInfo'])->name('telegram.bot-info');
    Route::get('/stats', [TelegramController::class, 'getStats'])->name('telegram.stats');
    Route::post('/send-test', [TelegramController::class, 'sendTestMessage'])->name('telegram.send-test');
});

// Admin routes (protected)
Route::middleware(['auth:sanctum'])->prefix('admin')->group(function () {
    Route::get('/users', function () {
        return \App\Models\User::with(['conversations', 'aiRequests'])
            ->paginate(20);
    });

    Route::get('/conversations', function () {
        return \App\Models\Conversation::with(['user', 'aiRequests'])
            ->latest()
            ->paginate(20);
    });

    Route::get('/ai-requests', function () {
        return \App\Models\AIRequest::with(['user', 'conversation'])
            ->latest()
            ->paginate(20);
    });

    Route::get('/analytics', function () {
        return [
            'users_count' => \App\Models\User::count(),
            'active_users_today' => \App\Models\User::whereDate('updated_at', today())->count(),
            'conversations_today' => \App\Models\Conversation::whereDate('created_at', today())->count(),
            'ai_requests_today' => \App\Models\AIRequest::whereDate('created_at', today())->count(),
            'success_rate' => \App\Models\AIRequest::where('status', 'completed')->count() / max(\App\Models\AIRequest::count(), 1) * 100,
            'popular_services' => \App\Models\AIRequest::select('service_type')
                ->selectRaw('count(*) as count')
                ->groupBy('service_type')
                ->orderByDesc('count')
                ->get()
        ];
    });
});
