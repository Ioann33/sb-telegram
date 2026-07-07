<?php

namespace SecondBrain\Telegram\Handlers;

use SecondBrain\Core\Contracts\UserActionHandlerInterface;
use SecondBrain\Core\Contracts\UserResolverInterface;
use SecondBrain\Core\DTOs\UserActionDTO;
use SecondBrain\Telegram\Clients\TelegramClient;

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
            ],
        );

        $handled = $this->userActionHandler->handle(new UserActionDTO(
            user: $user,
            action: $callbackData,
        ));

        $this->telegramClient->answerCallbackQuery(
            $callbackQueryId,
            $handled ? 'Done.' : 'Action not supported yet.',
        );
    }
}
