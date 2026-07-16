<?php

namespace SecondBrain\Telegram\Tests\Unit;

use SecondBrain\Core\Contracts\Identifiable;
use SecondBrain\Core\Contracts\UserActionHandlerInterface;
use SecondBrain\Core\Contracts\UserResolverInterface;
use SecondBrain\Core\DTOs\UserActionDTO;
use SecondBrain\Telegram\Clients\TelegramClient;
use SecondBrain\Telegram\Handlers\CallbackQueryHandler;
use Tests\TestCase;

class CallbackQueryHandlerTest extends TestCase
{
    public function test_p2p_delete_callback_deletes_source_message_when_action_is_handled(): void
    {
        $this->handleCallback(
            callbackData: 'trading:p2p:sub:5:delete',
            actionHandled: true,
            expectDeleteMessage: true,
        );
    }

    public function test_price_delete_callback_deletes_source_message_when_action_is_handled(): void
    {
        $this->handleCallback(
            callbackData: 'trading:price:sub:3:delete',
            actionHandled: true,
            expectDeleteMessage: true,
        );
    }

    public function test_p2p_snooze_callback_does_not_delete_source_message(): void
    {
        $this->handleCallback(
            callbackData: 'trading:p2p:sub:5:snooze:3',
            actionHandled: true,
            expectDeleteMessage: false,
        );
    }

    public function test_price_list_callback_does_not_delete_source_message(): void
    {
        $this->handleCallback(
            callbackData: 'trading:price:list',
            actionHandled: true,
            expectDeleteMessage: false,
        );
    }

    public function test_delete_callback_does_not_delete_source_message_when_action_is_not_handled(): void
    {
        $this->handleCallback(
            callbackData: 'trading:price:sub:3:delete',
            actionHandled: false,
            expectDeleteMessage: false,
        );
    }

    public function test_delete_callback_does_not_delete_source_message_without_message_id(): void
    {
        $this->handleCallback(
            callbackData: 'trading:price:sub:3:delete',
            actionHandled: true,
            expectDeleteMessage: false,
            messageId: 0,
        );
    }

    private function handleCallback(
        string $callbackData,
        bool $actionHandled,
        bool $expectDeleteMessage,
        int $chatId = 424242,
        int $messageId = 9001,
    ): void {
        $user = $this->user(77);

        $userResolver = $this->createMock(UserResolverInterface::class);
        $userResolver->expects($this->once())
            ->method('findOrCreateForProvider')
            ->with(
                'telegram',
                '424242',
                $this->callback(function (array $metadata) use ($chatId): bool {
                    return ($metadata['chat_id'] ?? null) === $chatId
                        && ($metadata['username'] ?? null) === 'tester';
                }),
            )
            ->willReturn($user);

        $userActionHandler = $this->createMock(UserActionHandlerInterface::class);
        $userActionHandler->expects($this->once())
            ->method('handle')
            ->with($this->callback(function (UserActionDTO $action) use ($user, $callbackData): bool {
                return $action->user === $user
                    && $action->action === $callbackData;
            }))
            ->willReturn($actionHandled);

        $telegramClient = $this->createMock(TelegramClient::class);
        $telegramClient->expects($this->once())
            ->method('answerCallbackQuery')
            ->with('callback-query-id');

        if ($expectDeleteMessage) {
            $telegramClient->expects($this->once())
                ->method('deleteMessage')
                ->with($chatId, $messageId);
        } else {
            $telegramClient->expects($this->never())->method('deleteMessage');
        }

        $handler = new CallbackQueryHandler(
            userResolver: $userResolver,
            userActionHandler: $userActionHandler,
            telegramClient: $telegramClient,
        );

        $handler->handle([
            'id' => 'callback-query-id',
            'data' => $callbackData,
            'from' => [
                'id' => 424242,
                'first_name' => 'Test',
                'username' => 'tester',
            ],
            'message' => [
                'message_id' => $messageId,
                'chat' => [
                    'id' => $chatId,
                    'type' => 'private',
                ],
            ],
        ]);
    }

    private function user(int $id): Identifiable
    {
        return new class($id) implements Identifiable
        {
            public function __construct(
                private readonly int $id,
            ) {}

            public function getId(): int
            {
                return $this->id;
            }
        };
    }
}
