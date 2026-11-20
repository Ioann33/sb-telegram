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
        $canEditInPlace = $this->shouldEditInPlace($message) && ! $message->forceNewMessage;

        if ($canEditInPlace) {
            $messageId = TelegramInteractiveMessageStore::get($userId);
            if ($messageId !== null && $this->tryEditInPlace($chatId, $messageId, $userId, $message, $replyMarkup)) {
                return;
            }
        }

        $response = $this->telegramClient->sendMessage(
            $chatId,
            $message->text,
            $replyMarkup,
            parseMode: $message->parseMode,
        );

        // A forced new interactive message becomes the target of later in-place edits.
        if ($canEditInPlace || ($message->forceNewMessage && $message->editInPlace)) {
            TelegramInteractiveMessageStore::remember(
                $userId,
                (int) data_get($response, 'result.message_id', 0),
            );
        }
    }

    public function syncReplyKeyboard(Identifiable $user, array $replyButtonRows, string $text): void
    {
        if ($replyButtonRows === []) {
            return;
        }

        $this->notify($user, new ClientMessageDTO(
            text: $text,
            replyButtons: $replyButtonRows,
            forceNewMessage: true,
        ));
    }

    private function tryEditInPlace(
        int|string $chatId,
        int $messageId,
        int $userId,
        ClientMessageDTO $message,
        ?array $replyMarkup,
    ): bool {
        try {
            $this->telegramClient->editMessageText($chatId, $messageId, $message->text, $replyMarkup, $message->parseMode);

            return true;
        } catch (RuntimeException $exception) {
            if ($this->isMessageNotModifiedError($exception)) {
                return true;
            }

            if ($message->replyButtons === [] || $replyMarkup === null) {
                TelegramInteractiveMessageStore::forget($userId);

                return false;
            }
        }

        try {
            $this->telegramClient->editMessageReplyMarkup($chatId, $messageId, $replyMarkup);
            $this->telegramClient->editMessageText($chatId, $messageId, $message->text, $replyMarkup, $message->parseMode);

            return true;
        } catch (RuntimeException $exception) {
            if ($this->isMessageNotModifiedError($exception)) {
                return true;
            }

            TelegramInteractiveMessageStore::forget($userId);

            return false;
        }
    }

    private function isMessageNotModifiedError(RuntimeException $exception): bool
    {
        return str_contains($exception->getMessage(), 'message is not modified');
    }

    private function buildReplyMarkup(ClientMessageDTO $message): ?array
    {
        if ($message->replyButtons !== []) {
            return $this->buildReplyKeyboardMarkup($message->replyButtons);
        }

        if ($message->inlineButtons === []) {
            return null;
        }

        $rows = $this->inlineButtonRows($message->inlineButtons);

        return [
            'inline_keyboard' => array_map(
                fn (array $row): array => array_map(
                    fn (array $button): array => $this->inlineButtonPayload($button),
                    $row,
                ),
                $rows,
            ),
        ];
    }

    private function inlineButtonRows(array $inlineButtons): array
    {
        if (isset($inlineButtons[0][0]) && is_array($inlineButtons[0][0])) {
            return $inlineButtons;
        }

        return array_chunk($inlineButtons, 3);
    }

    private function inlineButtonPayload(array $button): array
    {
        $payload = ['text' => $button['text']];

        if (isset($button['callback_data'])) {
            $payload['callback_data'] = $button['callback_data'];
        }

        if (isset($button['url'])) {
            $payload['url'] = $button['url'];
        }

        if (isset($button['copy_text']) && is_array($button['copy_text'])) {
            $payload['copy_text'] = $button['copy_text'];
        }

        return $payload;
    }

    private function buildReplyKeyboardMarkup(array $replyButtonRows): array
    {
        return [
            'keyboard' => array_map(
                static fn (array $row): array => array_map(
                    static fn (string $label): array => ['text' => $label],
                    $row,
                ),
                $replyButtonRows,
            ),
            'resize_keyboard' => true,
            'is_persistent' => true,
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

        foreach ((array) config('app.supported_locales', ['en']) as $locale) {
            $marker = (string) __('trading.menu.greeting_marker', [], (string) $locale);
            if ($marker !== '' && str_contains($message->text, $marker)) {
                return true;
            }
        }

        return str_contains($message->text, 'Choose section 👇')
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
