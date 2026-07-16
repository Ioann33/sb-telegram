<?php

namespace SecondBrain\Telegram\Handlers;

use RuntimeException;
use SecondBrain\Core\Contracts\UserActionHandlerInterface;
use SecondBrain\Core\Contracts\UserResolverInterface;
use SecondBrain\Core\DTOs\UserActionDTO;
use SecondBrain\Telegram\Clients\TelegramClient;
use SecondBrain\Telegram\Support\TelegramInteractiveMessageStore;

class CallbackQueryHandler
{
    public function __construct(
        private readonly UserResolverInterface $userResolver,
        private readonly UserActionHandlerInterface $userActionHandler,
        private readonly TelegramClient $telegramClient,
    ) {}

    public function handle(array $callbackQuery): void
    {
        $callbackQueryId = (string) ($callbackQuery['id'] ?? '');
        $callbackData = trim((string) ($callbackQuery['data'] ?? ''));
        $from = is_array($callbackQuery['from'] ?? null) ? $callbackQuery['from'] : [];
        $chatId = (int) data_get($callbackQuery, 'message.chat.id');
        $messageId = (int) data_get($callbackQuery, 'message.message_id');
        $displayName = $this->displayName($from);

        if (empty($callbackQueryId) || empty($callbackData)) {
            return;
        }

        $externalId = (string) ($from['id'] ?? $chatId);

        if (empty($externalId)) {
            return;
        }

        $user = $this->userResolver->findOrCreateForProvider(
            provider: 'telegram',
            externalId: $externalId,
            metadata: [
                'chat_id' => $chatId > 0 ? $chatId : null,
                'username' => $from['username'] ?? null,
                'first_name' => $from['first_name'] ?? null,
                'last_name' => $from['last_name'] ?? null,
                'name' => $displayName,
            ],
        );

        if ($chatId > 0 && $messageId > 0 && TelegramInteractiveMessageStore::shouldSyncFromCallback($callbackData)) {
            TelegramInteractiveMessageStore::remember($user->getId(), $messageId);
        }

        $this->telegramClient->answerCallbackQuery($callbackQueryId);

        $handled = $this->userActionHandler->handle(new UserActionDTO(
            user: $user,
            action: $callbackData,
            payload: $callbackData === 'app:menu:start' ? $displayName : null,
        ));

        if ($handled && $this->shouldDeleteSourceMessage($callbackData) && $chatId > 0 && $messageId > 0) {
            try {
                $this->telegramClient->deleteMessage($chatId, $messageId);
            } catch (RuntimeException) {
                // Keep callback flow healthy even if message was already removed.
            }
        }
    }

    private function shouldDeleteSourceMessage(string $callbackData): bool
    {
        return preg_match('/^trading:(?:p2p|price):sub:\d+:delete$/', $callbackData) === 1;
    }

    private function displayName(array $from): ?string
    {
        $parts = array_filter([
            $from['first_name'] ?? null,
            $from['last_name'] ?? null,
        ]);

        if ($parts !== []) {
            return implode(' ', $parts);
        }

        return isset($from['username']) ? '@'.$from['username'] : null;
    }
}
