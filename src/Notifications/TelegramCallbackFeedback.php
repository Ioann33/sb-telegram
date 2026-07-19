<?php

namespace SecondBrain\Telegram\Notifications;

use RuntimeException;
use SecondBrain\Core\Contracts\CallbackFeedbackInterface;
use SecondBrain\Core\DTOs\UserActionDTO;
use SecondBrain\Telegram\Clients\TelegramClient;

class TelegramCallbackFeedback implements CallbackFeedbackInterface
{
    public function __construct(
        private readonly TelegramClient $telegramClient,
    ) {}

    public function notifySessionExpired(UserActionDTO $action, string $text): void
    {
        $callback = $action->callback;

        if ($callback === null) {
            return;
        }

        $callback->toast = $text;
        $callback->toastAsAlert = true;

        if ($callback->chatId <= 0 || $callback->messageId <= 0) {
            return;
        }

        try {
            $this->telegramClient->removeInlineKeyboard($callback->chatId, $callback->messageId);
        } catch (RuntimeException $exception) {
            if (! str_contains($exception->getMessage(), 'message is not modified')) {
                throw $exception;
            }
        }
    }
}
