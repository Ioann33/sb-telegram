<?php

namespace SecondBrain\Telegram\Console;

use Illuminate\Console\Command;
use SecondBrain\Telegram\Clients\TelegramClient;

class TelegramSetWebhookCommand extends Command
{
    protected $signature = 'telegram:set-webhook {url?}';

    protected $description = 'Register Telegram bot webhook URL';

    public function handle(TelegramClient $telegramClient): int
    {
        $url = $this->argument('url') ?? (string) config('telegram.webhook_url', '');

        if (empty($url)) {
            $baseUrl = rtrim((string) config('app.url', ''), '/');
            $url = $baseUrl.'/telegram/webhook';
        }

        $secret = (string) config('telegram.webhook_secret', '');
        $secret = empty($secret) ? null : $secret;

        try {
            $result = $telegramClient->setWebhook($url, $secret);
        } catch (\Throwable $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        }

        $this->info('Webhook set: '.$url);
        $this->line(json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));

        return self::SUCCESS;
    }
}
