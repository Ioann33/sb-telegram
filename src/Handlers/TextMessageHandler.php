<?php

namespace SecondBrain\Telegram\Handlers;

use SecondBrain\Core\Contracts\Identifiable;
use SecondBrain\Core\Contracts\SupportChatMessageHandlerInterface;
use SecondBrain\Core\Contracts\SupportUserReplyHandlerInterface;
use SecondBrain\Core\Contracts\UserActionHandlerInterface;
use SecondBrain\Core\Contracts\UserBlockGateInterface;
use SecondBrain\Core\Contracts\UserLocaleResolverInterface;
use SecondBrain\Core\Contracts\UserResolverInterface;
use SecondBrain\Core\DTOs\UserActionDTO;
use SecondBrain\Telegram\Clients\TelegramClient;
use SecondBrain\Telegram\Support\TelegramBotCommands;

class TextMessageHandler
{
    /** Action dispatched for plain text that is not a configured command. */
    public const TEXT_ACTION = 'telegram:text';

    public function __construct(
        private readonly UserResolverInterface $userResolver,
        private readonly UserActionHandlerInterface $userActionHandler,
        private readonly UserLocaleResolverInterface $localeResolver,
        private readonly TelegramClient $telegramClient,
        private readonly ?UserBlockGateInterface $userBlockGate = null,
        private readonly ?SupportChatMessageHandlerInterface $supportChatMessageHandler = null,
        private readonly ?SupportUserReplyHandlerInterface $supportUserReplyHandler = null,
    ) {}

    public function handle(array $message): void
    {
        $text = trim((string) ($message['text'] ?? ''));

        if (empty($text)) {
            return;
        }

        if ($this->supportChatMessageHandler?->handle($message)) {
            return;
        }

        $chatId = (int) data_get($message, 'chat.id');
        $from = is_array($message['from'] ?? null) ? $message['from'] : [];
        $displayName = $this->displayName($from);

        $user = $this->userResolver->findOrCreateForProvider(
            provider: 'telegram',
            externalId: (string) ($from['id'] ?? $chatId),
            metadata: [
                'chat_id' => $chatId,
                'username' => $from['username'] ?? null,
                'first_name' => $from['first_name'] ?? null,
                'last_name' => $from['last_name'] ?? null,
                'language_code' => $from['language_code'] ?? null,
                'name' => $displayName,
            ],
        );

        if ($this->userBlockGate?->rejectIfBlocked($user)) {
            return;
        }

        if ($this->handleCommand($text, $user)) {
            return;
        }

        if ($this->supportUserReplyHandler?->handle($user, $message)) {
            return;
        }

        if ($this->userActionHandler->handle(new UserActionDTO(
            user: $user,
            action: self::TEXT_ACTION,
            payload: $text,
        ))) {
            return;
        }

        $locale = $this->localeResolver->forRecipient($user);
        $this->telegramClient->sendMessage(
            $chatId,
            (string) __('telegram::messages.invalid_input', [], $locale),
        );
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

    private function handleCommand(string $text, Identifiable $user): bool
    {
        if (! str_starts_with($text, '/')) {
            return false;
        }

        [$command, $arguments] = array_pad(explode(' ', $text, 2), 2, '');
        $action = TelegramBotCommands::actionFor($command);

        if ($action === null) {
            return false;
        }

        return $this->userActionHandler->handle(new UserActionDTO(
            user: $user,
            action: $action,
            payload: trim($arguments) !== '' ? trim($arguments) : null,
        ));
    }
}
