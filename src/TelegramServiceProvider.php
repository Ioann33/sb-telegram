<?php

namespace SecondBrain\Telegram;

use Illuminate\Support\ServiceProvider;
use SecondBrain\Core\Contracts\ClientNotifierInterface;
use SecondBrain\Core\Contracts\UserActionHandlerInterface;
use SecondBrain\Telegram\Clients\TelegramClient;
use SecondBrain\Telegram\Console\TelegramSetWebhookCommand;
use SecondBrain\Telegram\Handlers\CallbackQueryHandler;
use SecondBrain\Telegram\Handlers\NullUserActionHandler;
use SecondBrain\Telegram\Handlers\TextMessageHandler;
use SecondBrain\Telegram\Notifications\TelegramClientNotifier;
use SecondBrain\Telegram\Services\TelegramWebhookService;

class TelegramServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/telegram.php', 'telegram');

        $this->app->singleton(TelegramClient::class, function (): TelegramClient {
            return new TelegramClient(
                botToken: (string) config('telegram.bot_token', ''),
                baseUrl: (string) config('telegram.base_url', 'https://api.telegram.org'),
            );
        });

        $this->app->singleton(TelegramWebhookService::class);
        $this->app->singleton(TextMessageHandler::class);
        $this->app->singleton(CallbackQueryHandler::class);
        $this->app->singletonIf(UserActionHandlerInterface::class, NullUserActionHandler::class);

        $this->app->singleton(ClientNotifierInterface::class, TelegramClientNotifier::class);
    }

    public function boot(): void
    {
        $this->loadRoutesFrom(__DIR__.'/../routes/webhook.php');

        if ($this->app->runningInConsole()) {
            $this->commands([
                TelegramSetWebhookCommand::class,
            ]);
        }
    }
}
