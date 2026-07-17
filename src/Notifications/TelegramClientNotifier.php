<?php

namespace SecondBrain\Telegram\Notifications;

use RuntimeException;
use SecondBrain\Core\Contracts\ClientNotifierInterface;
use SecondBrain\Core\Contracts\Identifiable;
use SecondBrain\Telegram\Contracts\TelegramRecipientInterface;
use SecondBrain\Core\DTOs\ClientMessageDTO;
use SecondBrain\Telegram\Clients\TelegramClient;
use SecondBrain\Telegram\Support\TelegramInteractiveMessageStore;

class TelegramClientNotifier implements ClientNotifierInterface
{
    public function __construct(
        private readonly TelegramClient $telegramClient,
    ) {}

    public function notify(Identifiable $user, ClientMessageDTO $message): void
    {
        $chatId = $this->resolveChatId($user);
        $replyMarkup = $this->buildReplyMarkup($message);
        $userId = $user->getId();

        if ($this->shouldEditInPlace($message)) {
            $messageId = TelegramInteractiveMessageStore::get($userId);
            if ($messageId !== null && $this->tryEditInPlace($chatId, $messageId, $userId, $message, $replyMarkup)) {
                return;
            }
        }

        $response = $this->telegramClient->sendMessage($chatId, $message->text, $replyMarkup);

        if ($this->shouldEditInPlace($message)) {
            TelegramInteractiveMessageStore::remember(
                $userId,
                (int) data_get($response, 'result.message_id', 0),
            );
        }
    }

    private function tryEditInPlace(
        int|string $chatId,
        int $messageId,
        int $userId,
        ClientMessageDTO $message,
        ?array $replyMarkup,
    ): bool {
        try {
            $this->telegramClient->editMessageText($chatId, $messageId, $message->text, $replyMarkup);

            return true;
        } catch (RuntimeException) {
            if ($message->replyButtons === [] || $replyMarkup === null) {
                TelegramInteractiveMessageStore::forget($userId);

                return false;
            }
        }

        try {
            $this->telegramClient->editMessageReplyMarkup($chatId, $messageId, $replyMarkup);
            $this->telegramClient->editMessageText($chatId, $messageId, $message->text, $replyMarkup);

            return true;
        } catch (RuntimeException) {
            TelegramInteractiveMessageStore::forget($userId);

            return false;
        }
    }

    private function buildReplyMarkup(ClientMessageDTO $message): ?array
    {
        if ($message->replyButtons !== []) {
            return [
                'keyboard' => array_map(
                    static fn (array $row): array => array_map(
                        static fn (string $label): array => ['text' => $label],
                        $row,
                    ),
                    $message->replyButtons,
                ),
                'resize_keyboard' => true,
                'is_persistent' => true,
            ];
        }

        if ($message->inlineButtons === []) {
            return null;
        }

        $rows = array_chunk($message->inlineButtons, 3);

        return [
            'inline_keyboard' => array_map(
                fn (array $row): array => array_map(
                    fn (array $button): array => array_filter([
                        'text' => $button['text'],
                        'callback_data' => $button['callback_data'] ?? null,
                        'url' => $button['url'] ?? null,
                    ]),
                    $row,
                ),
                $rows,
            ),
        ];
    }

    private function resolveChatId(Identifiable $user): int|string
    {
        if ($user instanceof TelegramRecipientInterface) {
            return $user->getTelegramChatId();
        }

        throw new RuntimeException('Cannot resolve Telegram chat id for user '.$user->getId());
    }

    private function shouldEditInPlace(ClientMessageDTO $message): bool
    {
        if ($message->editInPlace) {
            return true;
        }

        return str_contains($message->text, 'Choose feature 👇')
            || str_starts_with($message->text, 'P2P wizard (step ')
            || str_starts_with($message->text, 'P2P wizard: confirm')
            || str_starts_with($message->text, 'Price alert wizard (step ')
            || str_starts_with($message->text, 'Price alert wizard: confirm')
            || str_starts_with($message->text, 'Candle close alert wizard (step ')
            || str_starts_with($message->text, 'Candle close alert wizard: confirm')
            || str_starts_with($message->text, '🔔 Price cross alerts')
            || str_starts_with($message->text, '📋 Price alerts:')
            || str_starts_with($message->text, 'Available commands:')
            || str_starts_with($message->text, '💸 B2B')
            || str_starts_with($message->text, '📋 P2P subscriptions:')
            || str_starts_with($message->text, 'P2P subscription wizard canceled.');
    }
}
