<?php

namespace SecondBrain\Telegram\Handlers;

use Illuminate\Support\Facades\Log;
use SecondBrain\AI\Services\AIService;
use SecondBrain\Core\Contracts\Identifiable;
use SecondBrain\Core\Contracts\UserActionHandlerInterface;
use SecondBrain\Core\Contracts\UserResolverInterface;
use SecondBrain\Core\DTOs\MessageDTO;
use SecondBrain\Core\DTOs\UserActionDTO;
use SecondBrain\Telegram\Clients\TelegramClient;
use SecondBrain\Telegram\Support\TelegramFeatureMenu;

class TextMessageHandler
{
    public function __construct(
        private readonly UserResolverInterface $userResolver,
        private readonly UserActionHandlerInterface $userActionHandler,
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
        $displayName = $this->displayName($from);

        $user = $this->userResolver->findOrCreateForProvider(
            provider: 'telegram',
            externalId: (string) ($from['id'] ?? $chatId),
            metadata: [
                'chat_id' => $chatId,
                'username' => $from['username'] ?? null,
                'first_name' => $from['first_name'] ?? null,
                'last_name' => $from['last_name'] ?? null,
                'name' => $displayName,
            ],
        );

        if ($this->handleCommand($text, $user, $displayName)) {
            return;
        }

        if ($this->handleFeatureButton($text, $user)) {
            return;
        }

        if ($this->handleWizardInput($text, $user)) {
            return;
        }

        try {
            $reply = $this->aiService->chat(
                [new MessageDTO('user', $text)],
            );
        } catch (\Throwable $e) {
            Log::error('AI chat request failed for Telegram message.', [
                'chat_id' => $chatId,
                'exception' => $e,
            ]);

            $reply = 'Сервис временно недоступен. Попробуйте позже.';
        }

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

    private function handleCommand(string $text, Identifiable $user, ?string $displayName): bool
    {
        $normalized = trim($text);
        $commandToken = strtok($normalized, ' ');
        $command = mb_strtolower((string) $commandToken);

        return match ($command) {
            '/start', '/menu' => $this->userActionHandler->handle(new UserActionDTO(
                user: $user,
                action: 'app:menu:start',
                payload: $displayName,
            )),
            '/commands', '/help' => $this->userActionHandler->handle(new UserActionDTO(
                user: $user,
                action: 'app:menu:commands',
            )),
            '/trading' => $this->userActionHandler->handle(new UserActionDTO(
                user: $user,
                action: 'app:feature:trading',
            )),
            '/b2b' => $this->userActionHandler->handle(new UserActionDTO(
                user: $user,
                action: 'app:feature:b2b',
            )),
            '/p2p', '/p2p_sub' => $this->userActionHandler->handle(new UserActionDTO(
                user: $user,
                action: 'trading:p2p:wizard:start',
            )),
            '/p2p_list', '/p2p_subs' => $this->userActionHandler->handle(new UserActionDTO(
                user: $user,
                action: 'trading:p2p:list',
            )),
            '/price', '/price_alert' => $this->userActionHandler->handle(new UserActionDTO(
                user: $user,
                action: 'trading:price:menu',
            )),
            '/price_list', '/price_alerts' => $this->userActionHandler->handle(new UserActionDTO(
                user: $user,
                action: 'trading:price:list',
            )),
            default => false,
        };
    }

    private function handleFeatureButton(string $text, Identifiable $user): bool
    {
        $action = TelegramFeatureMenu::actionForLabel($text);

        if ($action === null) {
            return false;
        }

        return $this->userActionHandler->handle(new UserActionDTO(
            user: $user,
            action: $action,
        ));
    }

    private function handleWizardInput(string $text, Identifiable $user): bool
    {
        if ($this->userActionHandler->handle(new UserActionDTO(
            user: $user,
            action: 'trading:price:close:wizard:text-input',
            payload: $text,
        ))) {
            return true;
        }

        if ($this->userActionHandler->handle(new UserActionDTO(
            user: $user,
            action: 'trading:price:wizard:text-input',
            payload: $text,
        ))) {
            return true;
        }

        return $this->userActionHandler->handle(new UserActionDTO(
            user: $user,
            action: 'trading:p2p:wizard:text-input',
            payload: $text,
        ));
    }
}
