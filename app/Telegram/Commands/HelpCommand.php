<?php
namespace App\Telegram\Commands;

use App\Models\User;
use App\Models\Conversation;

class HelpCommand extends BaseCommand
{
    public function handle(User $user, Conversation $conversation, array $message): void
    {
        $helpText = "📚 راهنمای استفاده از ربات\n\n";
        $helpText .= "🔹 <b>دستورات اصلی:</b>\n";
        $helpText .= "/start - شروع مجدد ربات\n";
        $helpText .= "/help - نمایش این راهنما\n";
        $helpText .= "/ai - انتخاب سرویس هوش مصنوعی\n";
        $helpText .= "/image - تولید تصویر\n";
        $helpText .= "/settings - تنظیمات کاربری\n\n";

        $helpText .= "🔹 <b>نحوه استفاده:</b>\n";
        $helpText .= "• برای تولید متن: پیام خود را مستقیماً ارسال کنید\n";
        $helpText .= "• برای تولید تصویر: از کلمات کلیدی مثل 'تصویر' یا 'نقاشی' استفاده کنید\n";
        $helpText .= "• برای تحلیل تصویر: عکس خود را ارسال کنید\n\n";

        $helpText .= "🔹 <b>سرویس‌های موجود:</b>\n";
        $helpText .= "🤖 OpenAI (ChatGPT, DALL-E)\n";
        $helpText .= "🧠 Claude (Anthropic)\n";
        $helpText .= "💎 Gemini (Google)\n";
        $helpText .= "🎨 Stability AI\n\n";

        $helpText .= "🔹 <b>نکات مهم:</b>\n";
        $helpText .= "• پردازش ممکن است چند ثانیه طول بکشد\n";
        $helpText .= "• برای بهترین نتیجه، سوالات خود را واضح بپرسید\n";
        $helpText .= "• از /settings برای تغییر تنظیمات استفاده کنید\n\n";

        $helpText .= "❓ سوال دارید؟ فقط بپرسید!";

        $keyboard = [
            [
                ['text' => '🤖 انتخاب AI', 'callback_data' => 'show_ai_services'],
                ['text' => '⚙️ تنظیمات', 'callback_data' => 'settings:main']
            ]
        ];

        $this->sendMessage($user->telegram_id, $helpText, [
            'reply_markup' => json_encode($this->createInlineKeyboard($keyboard))
        ]);
    }
}
