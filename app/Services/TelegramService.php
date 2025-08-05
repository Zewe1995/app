<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use App\Models\User;
use App\Models\Conversation;

class TelegramService
{
    private string $botToken;
    private string $apiUrl;

    public function __construct()
    {
        $this->botToken = config('telegram.bot_token');
        $this->apiUrl = "https://api.telegram.org/bot{$this->botToken}/";
    }

    /**
     * Send message to Telegram
     */
    public function sendMessage(string $chatId, string $text, array $options = []): array
    {
        $params = array_merge([
            'chat_id' => $chatId,
            'text' => $text,
            'parse_mode' => 'HTML',
        ], $options);

        $response = Http::post($this->apiUrl . 'sendMessage', $params);

        if (!$response->successful()) {
            Log::error('Telegram API Error', [
                'chat_id' => $chatId,
                'response' => $response->body()
            ]);
        }

        return $response->json();
    }

    /**
     * Send photo to Telegram
     */
    public function sendPhoto(string $chatId, string $photo, string $caption = ''): array
    {
        $params = [
            'chat_id' => $chatId,
            'photo' => $photo,
            'caption' => $caption,
        ];

        $response = Http::post($this->apiUrl . 'sendPhoto', $params);
        return $response->json();
    }

    /**
     * Set webhook
     */
    public function setWebhook(string $url): array
    {
        $response = Http::post($this->apiUrl . 'setWebhook', [
            'url' => $url,
            'allowed_updates' => ['message', 'callback_query']
        ]);

        return $response->json();
    }

    /**
     * Process incoming update
     */
    public function processUpdate(array $update): void
    {
        if (isset($update['message'])) {
            $this->handleMessage($update['message']);
        } elseif (isset($update['callback_query'])) {
            $this->handleCallbackQuery($update['callback_query']);
        }
    }

    /**
     * Handle incoming message
     */
    private function handleMessage(array $message): void
    {
        $user = $this->getOrCreateUser($message['from']);
        $conversation = $this->getOrCreateConversation($user, $message);

        // Check if it's a command
        if (isset($message['entities']) && $message['entities'][0]['type'] === 'bot_command') {
            $this->handleCommand($user, $conversation, $message);
        } else {
            $this->handleRegularMessage($user, $conversation, $message);
        }
    }

    /**
     * Handle bot commands
     */
    private function handleCommand(User $user, Conversation $conversation, array $message): void
    {
        $command = strtolower(trim(explode(' ', $message['text'])[0]));

        $handlers = [
            '/start' => \App\Telegram\Commands\StartCommand::class,
            '/help' => \App\Telegram\Commands\HelpCommand::class,
            '/ai' => \App\Telegram\Commands\AICommand::class,
            '/image' => \App\Telegram\Commands\ImageCommand::class,
            '/settings' => \App\Telegram\Commands\SettingsCommand::class,
        ];

        if (isset($handlers[$command])) {
            $handler = new $handlers[$command]($this);
            $handler->handle($user, $conversation, $message);
        } else {
            $this->sendMessage($user->telegram_id, '❌ دستور نامعتبر است. از /help برای مشاهده دستورات استفاده کنید.');
        }
    }

    /**
     * Handle regular messages
     */
    private function handleRegularMessage(User $user, Conversation $conversation, array $message): void
    {
        // Queue AI processing job
        \App\Jobs\ProcessAIRequest::dispatch($user, $conversation, $message);

        // Send typing action
        $this->sendChatAction($user->telegram_id, 'typing');
    }

    /**
     * Send chat action (typing, uploading_photo, etc.)
     */
    public function sendChatAction(string $chatId, string $action): array
    {
        $response = Http::post($this->apiUrl . 'sendChatAction', [
            'chat_id' => $chatId,
            'action' => $action
        ]);

        return $response->json();
    }

    /**
     * Get or create user
     */
    private function getOrCreateUser(array $telegramUser): User
    {
        return User::updateOrCreate(
            ['telegram_id' => $telegramUser['id']],
            [
                'username' => $telegramUser['username'] ?? null,
                'first_name' => $telegramUser['first_name'] ?? null,
                'last_name' => $telegramUser['last_name'] ?? null,
                'language_code' => $telegramUser['language_code'] ?? 'fa',
            ]
        );
    }

    /**
     * Get or create conversation
     */
    private function getOrCreateConversation(User $user, array $message): Conversation
    {
        $sessionId = $message['chat']['id'] . '_' . date('Y-m-d');

        return Conversation::firstOrCreate(
            [
                'user_id' => $user->id,
                'session_id' => $sessionId,
            ],
            [
                'type' => 'general',
                'context' => [],
                'last_activity' => now(),
            ]
        );
    }

    /**
     * Handle callback queries (inline keyboard responses)
     */
    private function handleCallbackQuery(array $callbackQuery): void
    {
        $user = $this->getOrCreateUser($callbackQuery['from']);
        $data = $callbackQuery['data'];

        // Answer callback query
        Http::post($this->apiUrl . 'answerCallbackQuery', [
            'callback_query_id' => $callbackQuery['id']
        ]);

        // Process callback data
        $this->processCallbackData($user, $data, $callbackQuery);
    }

    /**
     * Process callback data
     */
    private function processCallbackData(User $user, string $data, array $callbackQuery): void
    {
        $parts = explode(':', $data);
        $action = $parts[0];

        switch ($action) {
            case 'ai_service':
                $service = $parts[1] ?? 'openai';
                $this->handleAIServiceSelection($user, $service, $callbackQuery);
                break;

            case 'settings':
                $setting = $parts[1] ?? 'main';
                $this->handleSettingsCallback($user, $setting, $callbackQuery);
                break;
        }
    }

    /**
     * Handle AI service selection
     */
    private function handleAIServiceSelection(User $user, string $service, array $callbackQuery): void
    {
        // Update user settings or conversation context
        $text = match($service) {
            'openai' => '🤖 سرویس OpenAI انتخاب شد. پیام خود را ارسال کنید.',
            'claude' => '🧠 سرویس Claude انتخاب شد. پیام خود را ارسال کنید.',
            'gemini' => '💎 سرویس Gemini انتخاب شد. پیام خود را ارسال کنید.',
            default => '❌ سرویس نامعتبر'
        };

        $this->sendMessage($user->telegram_id, $text);
    }

    /**
     * Handle settings callbacks
     */
    private function handleSettingsCallback(User $user, string $setting, array $callbackQuery): void
    {
        switch ($setting) {
            case 'language':
                $this->showLanguageOptions($user);
                break;
            case 'ai_default':
                $this->showAIServiceOptions($user);
                break;
        }
    }

    /**
     * Show language options
     */
    private function showLanguageOptions(User $user): void
    {
        $keyboard = [
            [
                ['text' => '🇮🇷 فارسی', 'callback_data' => 'lang:fa'],
                ['text' => '🇺🇸 English', 'callback_data' => 'lang:en']
            ]
        ];

        $this->sendMessage($user->telegram_id, 'زبان مورد نظر را انتخاب کنید:', [
            'reply_markup' => json_encode(['inline_keyboard' => $keyboard])
        ]);
    }

    /**
     * Show AI service options
     */
    private function showAIServiceOptions(User $user): void
    {
        $keyboard = [
            [
                ['text' => '🤖 OpenAI', 'callback_data' => 'ai_service:openai'],
                ['text' => '🧠 Claude', 'callback_data' => 'ai_service:claude']
            ],
            [
                ['text' => '💎 Gemini', 'callback_data' => 'ai_service:gemini'],
                ['text' => '🎨 Stability AI', 'callback_data' => 'ai_service:stability']
            ]
        ];

        $this->sendMessage($user->telegram_id, 'سرویس هوش مصنوعی مورد نظر را انتخاب کنید:', [
            'reply_markup' => json_encode(['inline_keyboard' => $keyboard])
        ]);
    }
}
