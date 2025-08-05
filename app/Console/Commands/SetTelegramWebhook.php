<?php
namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Services\TelegramService;

class SetTelegramWebhook extends Command
{
    protected $signature = 'telegram:set-webhook {url?}';
    protected $description = 'Set Telegram webhook URL';

    public function handle(TelegramService $telegramService): int
    {
        $url = $this->argument('url') ?: config('telegram.webhook_url');

        if (!$url) {
            $this->error('Webhook URL is required. Please provide it as argument or set TELEGRAM_WEBHOOK_URL in .env');
            return 1;
        }

        $this->info("Setting webhook to: {$url}");

        $result = $telegramService->setWebhook($url);

        if ($result['ok'] ?? false) {
            $this->info('✅ Webhook set successfully!');
            $this->info('Description: ' . ($result['description'] ?? 'No description'));
            return 0;
        } else {
            $this->error('❌ Failed to set webhook');
            $this->error('Response: ' . json_encode($result));
            return 1;
        }
    }
}
