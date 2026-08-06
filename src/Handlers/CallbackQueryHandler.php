<?php

namespace SecondBrain\Telegram\Handlers;

use SecondBrain\Core\Contracts\UserActionHandlerInterface;
use SecondBrain\Core\Contracts\UserBlockGateInterface;
use SecondBrain\Core\Contracts\UserResolverInterface;
use SecondBrain\Core\DTOs\CallbackContext;
use SecondBrain\Core\DTOs\UserActionDTO;
use SecondBrain\Telegram\Clients\TelegramClient;
use SecondBrain\Telegram\Support\TelegramInteractiveMessageStore;

class CallbackQueryHandler
{
    public function __construct(
        private readonly UserResolverInterface $userResolver,
        private readonly UserActionHandlerInterface $userActionHandler,
        private readonly TelegramClient $telegramClient,
        private readonly ?UserBlockGateInterface $userBlockGate = null,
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
                'language_code' => $from['language_code'] ?? null,
                'name' => $displayName,
            ],
        );

        if ($this->userBlockGate?->rejectIfBlocked($user)) {
            if ($callbackQueryId !== '') {
                $this->telegramClient->answerCallbackQuery($callbackQueryId);
            }

            return;
        }

        if ($chatId > 0 && $messageId > 0 && TelegramInteractiveMessageStore::shouldSyncFromCallback($callbackData)) {
            TelegramInteractiveMessageStore::remember($user->getId(), $messageId);
        }

        $callback = $callbackQueryId !== ''
            ? new CallbackContext($callbackQueryId, $chatId, $messageId)
            : null;

        $handled = $this->userActionHandler->handle(new UserActionDTO(
            user: $user,
            action: $callbackData,
            payload: $callbackData === 'app:menu:start' ? $displayName : null,
            callback: $callback,
        ));

        if ($callback !== null) {
            $this->telegramClient->answerCallbackQuery(
                $callback->queryId,
                $callback->toast,
                $callback->toastAsAlert,
            );
        }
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
