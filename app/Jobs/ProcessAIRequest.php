<?php

namespace App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use App\Models\User;
use App\Models\Conversation;
use App\Services\AIService;
use App\Services\TelegramService;

class ProcessAIRequest implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $timeout = 300; // 5 minutes
    public int $tries = 3;

    private User $user;
    private Conversation $conversation;
    private array $messageData;
    private string $serviceType;

    public function __construct(User $user, Conversation $conversation, array $messageData, string $serviceType = 'openai')
    {
        $this->user = $user;
        $this->conversation = $conversation;
        $this->messageData = $messageData;
        $this->serviceType = $serviceType;
    }

    public function handle(AIService $aiService, TelegramService $telegramService): void
    {
        try {
            // Update conversation last activity
            $this->conversation->update(['last_activity' => now()]);

            // Process AI request
            $aiRequest = $aiService->processRequest(
                $this->user,
                $this->conversation,
                $this->messageData,
                $this->serviceType
            );

            if ($aiRequest && $aiRequest->status === 'completed') {
                $this->sendSuccessResponse($telegramService, $aiRequest->output_data);
            } else {
                $this->sendErrorResponse($telegramService, 'خطا در پردازش درخواست');
            }

        } catch (\Exception $e) {
            \Log::error('AI Processing Job Failed', [
                'user_id' => $this->user->id,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            $this->sendErrorResponse($telegramService, 'متأسفانه خطایی رخ داده است. لطفاً دوباره تلاش کنید.');
        }
    }

    /**
     * Send successful AI response to user
     */
    private function sendSuccessResponse(TelegramService $telegramService, array $outputData): void
    {
        switch ($outputData['type']) {
            case 'text':
                $telegramService->sendMessage(
                    $this->user->telegram_id,
                    $outputData['content']
                );
                break;

            case 'image':
                if (isset($outputData['url'])) {
                    $telegramService->sendPhoto(
                        $this->user->telegram_id,
                        $outputData['url'],
                        'تصویر تولید شده توسط هوش مصنوعی'
                    );
                }
                break;

            case 'audio':
                // Handle audio response
                break;

            default:
                $telegramService->sendMessage(
                    $this->user->telegram_id,
                    'پاسخ دریافت شد اما قابل نمایش نیست.'
                );
        }
    }

    /**
     * Send error response to user
     */
    private function sendErrorResponse(TelegramService $telegramService, string $message): void
    {
        $telegramService->sendMessage($this->user->telegram_id, "❌ {$message}");
    }

    /**
     * Handle job failure
     */
    public function failed(\Throwable $exception): void
    {
        \Log::error('AI Processing Job Failed Permanently', [
            'user_id' => $this->user->id,
            'conversation_id' => $this->conversation->id,
            'exception' => $exception->getMessage()
        ]);

        // Optionally notify user about permanent failure
        $telegramService = app(TelegramService::class);
        $telegramService->sendMessage(
            $this->user->telegram_id,
            '❌ متأسفانه امکان پردازش درخواست شما وجود ندارد. لطفاً بعداً تلاش کنید.'
        );
    }
}
