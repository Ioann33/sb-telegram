<?php

namespace SecondBrain\Telegram\Notifications;

use RuntimeException;
use SecondBrain\Core\Contracts\ClientNotifierInterface;
use SecondBrain\Core\Contracts\Identifiable;
use SecondBrain\Telegram\Contracts\TelegramRecipientInterface;
use SecondBrain\Core\DTOs\ClientMessageDTO;
use SecondBrain\Telegram\Clients\TelegramClient;

class TelegramClientNotifier implements ClientNotifierInterface
{
    public function __construct(
        private readonly TelegramClient $telegramClient,
    ) {}

    public function notify(Identifiable $user, ClientMessageDTO $message): void
    {
        $chatId = $this->resolveChatId($user);

        $replyMarkup = null;

        if ($message->inlineButtons !== []) {
            $replyMarkup = [
                'inline_keyboard' => [
                    array_map(
                        fn (array $button): array => array_filter([
                            'text' => $button['text'],
                            'callback_data' => $button['callback_data'] ?? null,
                        ]),
                        $message->inlineButtons,
                    ),
                ],
            ];
        }

        $this->telegramClient->sendMessage($chatId, $message->text, $replyMarkup);
    }

    private function resolveChatId(Identifiable $user): int|string
    {
        if ($user instanceof TelegramRecipientInterface) {
            return $user->getTelegramChatId();
        }

        throw new RuntimeException('Cannot resolve Telegram chat id for user '.$user->getId());
    }
}
