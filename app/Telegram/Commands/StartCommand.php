<?php
namespace App\Telegram\Commands;

use App\Models\User;
use App\Models\Conversation;

class StartCommand extends BaseCommand
{
    public function handle(User $user, Conversation $conversation, array $message): void
    {
        $welcomeText = "🤖 سلام {$user->display_name}!\n\n";
        $welcomeText .= "به ربات هوش مصنوعی خوش آمدید. من می‌توانم:\n\n";
        $welcomeText .= "✅ متن تولید کنم\n";
        $welcomeText .= "🎨 تصویر بسازم\n";
        $welcomeText .= "📊 داده‌ها را تحلیل کنم\n";
        $welcomeText .= "💬 با شما گفتگو کنم\n\n";
        $welcomeText .= "برای شروع، پیام خود را ارسال کنید یا از دستورات زیر استفاده کنید:\n\n";
        $welcomeText .= "/help - راهنمای کامل\n";
        $welcomeText .= "/ai - انتخاب سرویس هوش مصنوعی\n";
        $welcomeText .= "/image - تولید تصویر\n";
        $welcomeText .= "/settings - تنظیمات";

        $keyboard = [
            [
                ['text' => '🤖 انتخاب AI', 'callback_data' => 'show_ai_services'],
                ['text' => '🎨 تولید تصویر', 'callback_data' => 'generate_image']
            ],
            [
                ['text' => '⚙️ تنظیمات', 'callback_data' => 'settings:main'],
                ['text' => '📚 راهنما', 'callback_data' => 'show_help']
            ]
        ];

        $this->sendMessage($user->telegram_id, $welcomeText, [
            'reply_markup' => json_encode($this->createInlineKeyboard($keyboard))
        ]);

        // Update user activity
        $user->touch();
    }
}
