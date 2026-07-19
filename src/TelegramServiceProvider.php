<?php

namespace SecondBrain\Telegram;

use Illuminate\Support\ServiceProvider;
use SecondBrain\Core\Contracts\CallbackFeedbackInterface;
use SecondBrain\Core\Contracts\ClientNotifierInterface;
use SecondBrain\Core\Contracts\UserActionHandlerInterface;
use SecondBrain\Telegram\Clients\TelegramClient;
use SecondBrain\Telegram\Console\TelegramSetCommandsCommand;
use SecondBrain\Telegram\Console\TelegramSetWebhookCommand;
use SecondBrain\Telegram\Handlers\CallbackQueryHandler;
use SecondBrain\Telegram\Handlers\CompositeUserActionHandler;
use App\Telegram\Handlers\SettingsMenuActionHandler;
use SecondBrain\Telegram\Handlers\FeatureMenuActionHandler;
use SecondBrain\Telegram\Handlers\TextMessageHandler;
use SecondBrain\Telegram\Notifications\TelegramCallbackFeedback;
use SecondBrain\Telegram\Notifications\TelegramClientNotifier;
use SecondBrain\Telegram\Services\TelegramWebhookService;

class TelegramServiceProvider extends ServiceProvider
{
    private const USER_ACTION_HANDLERS_TAG = 'telegram.user-action-handlers';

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
        $this->app->singleton(FeatureMenuActionHandler::class);
        $this->app->singleton(SettingsMenuActionHandler::class);
        $this->app->singleton(CompositeUserActionHandler::class, function ($app): CompositeUserActionHandler {
            return new CompositeUserActionHandler(
                handlers: $app->tagged(self::USER_ACTION_HANDLERS_TAG),
            );
        });
        $this->app->singleton(UserActionHandlerInterface::class, CompositeUserActionHandler::class);
        $this->app->tag(FeatureMenuActionHandler::class, [self::USER_ACTION_HANDLERS_TAG]);
        $this->app->tag(SettingsMenuActionHandler::class, [self::USER_ACTION_HANDLERS_TAG]);

        $this->app->singleton(ClientNotifierInterface::class, TelegramClientNotifier::class);
        $this->app->singleton(CallbackFeedbackInterface::class, TelegramCallbackFeedback::class);
    }

    public function boot(): void
    {
        $this->loadRoutesFrom(__DIR__.'/../routes/webhook.php');

        if ($this->app->runningInConsole()) {
            $this->commands([
                TelegramSetWebhookCommand::class,
                TelegramSetCommandsCommand::class,
            ]);
        }
    }
}
