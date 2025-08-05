<?php
namespace App\Telegram\Commands;

use App\Services\TelegramService;
use App\Models\User;
use App\Models\Conversation;

abstract class BaseCommand
{
    protected TelegramService $telegramService;

    public function __construct(TelegramService $telegramService)
    {
        $this->telegramService = $telegramService;
    }

    abstract public function handle(User $user, Conversation $conversation, array $message): void;

    protected function sendMessage(string $chatId, string $text, array $options = []): array
    {
        return $this->telegramService->sendMessage($chatId, $text, $options);
    }

    protected function createInlineKeyboard(array $buttons): array
    {
        return ['inline_keyboard' => $buttons];
    }
}
