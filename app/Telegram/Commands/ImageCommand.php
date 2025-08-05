<?php
namespace App\Telegram\Commands;

use App\Models\User;
use App\Models\Conversation;

class ImageCommand extends BaseCommand
{
    public function handle(User $user, Conversation $conversation, array $message): void
    {
        $text = "🎨 تولید تصویر با هوش مصنوعی\n\n";
        $text .= "توضیح تصویری که می‌خواهید را بنویسید:\n\n";
        $text .= "مثال‌ها:\n";
        $text .= "• یک گربه قرمز در باغ\n";
        $text .= "• منظره غروب در کوهستان\n";
        $text .= "• پرتره یک زن در سبک نقاشی\n";
        $text .= "• طراحی لوگو مدرن برای کافه\n\n";
        $text .= "💡 نکته: هر چه توضیح دقیق‌تر باشد، نتیجه بهتر خواهد بود.";

        // Set conversation context for image generation
        $conversation->addContext('expecting_image_prompt', true);
        $conversation->addContext('command_type', 'image_generation');

        $keyboard = [
            [['text' => '❌ انصراف', 'callback_data' => 'cancel_image_generation']]
        ];

        $this->sendMessage($user->telegram_id, $text, [
            'reply_markup' => json_encode($this->createInlineKeyboard($keyboard))
        ]);
    }
}
