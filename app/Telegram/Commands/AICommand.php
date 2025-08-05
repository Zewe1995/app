<?php
namespace App\Telegram\Commands;

use App\Models\User;
use App\Models\Conversation;
use App\Services\AIService;

class AICommand extends BaseCommand
{
    public function handle(User $user, Conversation $conversation, array $message): void
    {
        $aiService = app(AIService::class);
        $availableServices = $aiService->getAvailableServices();

        $text = "🤖 انتخاب سرویس هوش مصنوعی\n\n";
        $text .= "سرویس مورد نظر خود را انتخاب کنید:\n\n";

        $keyboard = [];
        $row = [];

        foreach ($availableServices as $service) {
            if ($aiService->isServiceAvailable($service)) {
                $emoji = $this->getServiceEmoji($service);
                $name = $this->getServiceName($service);

                $row[] = ['text' => "{$emoji} {$name}", 'callback_data' => "ai_service:{$service}"];

                if (count($row) === 2) {
                    $keyboard[] = $row;
                    $row = [];
                }
            }
        }

        if (!empty($row)) {
            $keyboard[] = $row;
        }

        // Add current service info
        $currentService = $user->preferred_ai_service;
        $text .= "🔸 سرویس فعلی: " . $this->getServiceName($currentService);

        $this->sendMessage($user->telegram_id, $text, [
            'reply_markup' => json_encode($this->createInlineKeyboard($keyboard))
        ]);
    }

    private function getServiceEmoji(string $service): string
    {
        return match($service) {
            'openai' => '🤖',
            'claude' => '🧠',
            'gemini' => '💎',
            'stability' => '🎨',
            default => '🔧'
        };
    }

    private function getServiceName(string $service): string
    {
        return match($service) {
            'openai' => 'OpenAI',
            'claude' => 'Claude',
            'gemini' => 'Gemini',
            'stability' => 'Stability AI',
            default => ucfirst($service)
        };
    }
}
