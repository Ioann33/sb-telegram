<?php

namespace SecondBrain\Telegram\Handlers;

use SecondBrain\Telegram\Clients\TelegramClient;

class CallbackQueryHandler
{
    public function __construct(
        private readonly TelegramClient $telegramClient,
    ) {}

    public function handle(array $callbackQuery): void
    {
        $callbackQueryId = (string) ($callbackQuery['id'] ?? '');

        if (empty($callbackQueryId)) {
            return;
        }

        $this->telegramClient->answerCallbackQuery(
            $callbackQueryId,
            'Action routing will be wired in Sprint 4.',
        );
    }
}
