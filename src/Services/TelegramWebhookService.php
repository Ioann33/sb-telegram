<?php

namespace SecondBrain\Telegram\Services;

use SecondBrain\Telegram\Handlers\CallbackQueryHandler;
use SecondBrain\Telegram\Handlers\TextMessageHandler;

class TelegramWebhookService
{
    public function __construct(
        private readonly TextMessageHandler $textMessageHandler,
        private readonly CallbackQueryHandler $callbackQueryHandler,
    ) {}

    public function handle(array $update): void
    {
        $message = $update['message'] ?? $update['edited_message'] ?? null;

        match (true) {
            isset($update['callback_query']) && is_array($update['callback_query'])
                => $this->callbackQueryHandler->handle($update['callback_query']),

            is_array($message) && isset($message['text'])
                => $this->textMessageHandler->handle($message),

            default => null,
        };
    }
}
