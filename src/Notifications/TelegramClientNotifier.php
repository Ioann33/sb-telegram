<?php

namespace SecondBrain\Telegram\Notifications;

use Illuminate\Support\Facades\Cache;
use RuntimeException;
use SecondBrain\Core\Contracts\ClientNotifierInterface;
use SecondBrain\Core\Contracts\Identifiable;
use SecondBrain\Telegram\Contracts\TelegramRecipientInterface;
use SecondBrain\Core\DTOs\ClientMessageDTO;
use SecondBrain\Telegram\Clients\TelegramClient;

class TelegramClientNotifier implements ClientNotifierInterface
{
    private const INTERACTIVE_MESSAGE_KEY = 'telegram:interactive:message:';

    public function __construct(
        private readonly TelegramClient $telegramClient,
    ) {}

    public function notify(Identifiable $user, ClientMessageDTO $message): void
    {
        $chatId = $this->resolveChatId($user);

        $replyMarkup = null;

        if ($message->inlineButtons !== []) {
            $rows = array_chunk($message->inlineButtons, 3);
            $replyMarkup = [
                'inline_keyboard' => array_map(
                    fn (array $row): array => array_map(
                        fn (array $button): array => array_filter([
                            'text' => $button['text'],
                            'callback_data' => $button['callback_data'] ?? null,
                        ]),
                        $row,
                    ),
                    $rows,
                ),
            ];
        }

        if ($this->shouldEditInteractiveMessage($message)) {
            $messageId = $this->cachedInteractiveMessageId($user->getId());
            if ($messageId !== null) {
                try {
                    $this->telegramClient->editMessageText($chatId, $messageId, $message->text, $replyMarkup);

                    return;
                } catch (RuntimeException) {
                    Cache::forget($this->interactiveMessageKey($user->getId()));
                }
            }
        }

        $response = $this->telegramClient->sendMessage($chatId, $message->text, $replyMarkup);

        if ($this->shouldEditInteractiveMessage($message)) {
            $messageId = (int) data_get($response, 'result.message_id', 0);
            if ($messageId > 0) {
                Cache::put(
                    $this->interactiveMessageKey($user->getId()),
                    $messageId,
                    now()->addMinutes(30),
                );
            }
        } else {
            Cache::forget($this->interactiveMessageKey($user->getId()));
        }
    }

    private function resolveChatId(Identifiable $user): int|string
    {
        if ($user instanceof TelegramRecipientInterface) {
            return $user->getTelegramChatId();
        }

        throw new RuntimeException('Cannot resolve Telegram chat id for user '.$user->getId());
    }

    private function shouldEditInteractiveMessage(ClientMessageDTO $message): bool
    {
        return str_starts_with($message->text, 'P2P wizard (step ')
            || str_starts_with($message->text, 'Choose feature:')
            || str_starts_with($message->text, 'Available commands:')
            || str_starts_with($message->text, 'Trading module is not active yet.')
            || str_starts_with($message->text, 'B2B Binance Notifications:')
            || str_starts_with($message->text, 'P2P subscriptions:')
            || str_starts_with($message->text, 'P2P subscription wizard canceled.');
    }

    private function cachedInteractiveMessageId(int $userId): ?int
    {
        $messageId = (int) Cache::get($this->interactiveMessageKey($userId), 0);

        return $messageId > 0 ? $messageId : null;
    }

    private function interactiveMessageKey(int $userId): string
    {
        return self::INTERACTIVE_MESSAGE_KEY.$userId;
    }
}
