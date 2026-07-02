<?php

namespace SecondBrain\Telegram\Handlers;

use SecondBrain\AI\Services\AIService;
use SecondBrain\Core\Contracts\UserResolverInterface;
use SecondBrain\Core\DTOs\MessageDTO;
use SecondBrain\Telegram\Clients\TelegramClient;

class TextMessageHandler
{
    public function __construct(
        private readonly UserResolverInterface $userResolver,
        private readonly AIService $aiService,
        private readonly TelegramClient $telegramClient,
    ) {}

    public function handle(array $message): void
    {
        $text = trim((string) ($message['text'] ?? ''));

        if (empty($text)) {
            return;
        }

        $chatId = (int) data_get($message, 'chat.id');
        $from = is_array($message['from'] ?? null) ? $message['from'] : [];

        $user = $this->userResolver->findOrCreateForProvider(
            provider: 'telegram',
            externalId: (string) ($from['id'] ?? $chatId),
            metadata: [
                'chat_id' => $chatId,
                'username' => $from['username'] ?? null,
                'first_name' => $from['first_name'] ?? null,
                'last_name' => $from['last_name'] ?? null,
                'name' => $this->displayName($from),
            ],
        );

        $reply = $this->aiService->chat(
            [new MessageDTO('user', $text)],
        );

        $this->telegramClient->sendMessage($chatId, $reply);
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
