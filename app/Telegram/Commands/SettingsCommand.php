<?php
namespace App\Telegram\Commands;

use App\Models\User;
use App\Models\Conversation;

class SettingsCommand extends BaseCommand
{
    public function handle(User $user, Conversation $conversation, array $message): void
    {
        $text = "⚙️ تنظیمات کاربری\n\n";
        $text .= "🔸 نام: {$user->display_name}\n";
        $text .= "🔸 زبان: " . $this->getLanguageName($user->language_code) . "\n";
        $text .= "🔸 سرویس پیش‌فرض: " . $this->getServiceName($user->preferred_ai_service) . "\n";
        $text .= "🔸 تاریخ عضویت: " . $user->created_at->format('Y/m/d') . "\n\n";
        $text .= "تنظیمات مورد نظر را انتخاب کنید:";

        $keyboard = [
            [
                ['text' => '🌐 تغییر زبان', 'callback_data' => 'settings:language'],
                ['text' => '🤖 سرویس پیش‌فرض', 'callback_data' => 'settings:ai_default']
            ],
            [
                ['text' => '📊 آمار استفاده', 'callback_data' => 'settings:stats'],
                ['text' => '🗑 پاک کردن تاریخچه', 'callback_data' => 'settings:clear_history']
            ]
        ];

        $this->sendMessage($user->telegram_id, $text, [
            'reply_markup' => json_encode($this->createInlineKeyboard($keyboard))
        ]);
    }

    private function getLanguageName(string $code): string
    {
        return match($code) {
            'fa' => 'فارسی',
            'en' => 'English',
            default => $code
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
