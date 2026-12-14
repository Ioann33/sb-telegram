<?php

namespace SecondBrain\Telegram\Tests\Unit;

use SecondBrain\Core\Contracts\UserBlockGateInterface;
use SecondBrain\Core\Contracts\Identifiable;
use SecondBrain\Core\Contracts\UserActionHandlerInterface;
use SecondBrain\Core\Contracts\UserResolverInterface;
use SecondBrain\Telegram\Clients\TelegramClient;
use SecondBrain\Telegram\Handlers\CallbackQueryHandler;
use SecondBrain\Telegram\Tests\TestCase;

class CallbackQueryHandlerBlockedTest extends TestCase
{
    public function test_blocked_user_callback_is_answered_without_action_handling(): void
    {
        $user = $this->user(77);

        $userResolver = $this->createMock(UserResolverInterface::class);
        $userResolver->method('findOrCreateForProvider')->willReturn($user);

        $userActionHandler = $this->createMock(UserActionHandlerInterface::class);
        $userActionHandler->expects($this->never())->method('handle');

        $telegramClient = $this->createMock(TelegramClient::class);
        $telegramClient->expects($this->once())
            ->method('answerCallbackQuery')
            ->with('callback-query-id');
        $telegramClient->expects($this->never())->method('removeInlineKeyboard');
        $telegramClient->expects($this->never())->method('editMessageText');

        $blockGate = $this->createMock(UserBlockGateInterface::class);
        $blockGate->expects($this->once())
            ->method('rejectIfBlocked')
            ->with($user)
            ->willReturn(true);

        $handler = new CallbackQueryHandler(
            userResolver: $userResolver,
            userActionHandler: $userActionHandler,
            telegramClient: $telegramClient,
            userBlockGate: $blockGate,
        );

        $handler->handle([
            'id' => 'callback-query-id',
            'data' => 'app:menu:start',
            'from' => [
                'id' => 424242,
                'first_name' => 'Test',
            ],
            'message' => [
                'message_id' => 9001,
                'chat' => [
                    'id' => 424242,
                    'type' => 'private',
                ],
            ],
        ]);
    }

    public function test_active_user_passes_block_gate_and_handles_callback(): void
    {
        $user = $this->user(77);

        $userResolver = $this->createMock(UserResolverInterface::class);
        $userResolver->method('findOrCreateForProvider')->willReturn($user);

        $userActionHandler = $this->createMock(UserActionHandlerInterface::class);
        $userActionHandler->expects($this->once())
            ->method('handle')
            ->willReturn(false);

        $telegramClient = $this->createMock(TelegramClient::class);
        $telegramClient->expects($this->once())
            ->method('answerCallbackQuery')
            ->with('callback-query-id');

        $blockGate = $this->createMock(UserBlockGateInterface::class);
        $blockGate->expects($this->once())
            ->method('rejectIfBlocked')
            ->with($user)
            ->willReturn(false);

        $handler = new CallbackQueryHandler(
            userResolver: $userResolver,
            userActionHandler: $userActionHandler,
            telegramClient: $telegramClient,
            userBlockGate: $blockGate,
        );

        $handler->handle([
            'id' => 'callback-query-id',
            'data' => 'app:menu:start',
            'from' => [
                'id' => 424242,
                'first_name' => 'Test',
            ],
            'message' => [
                'message_id' => 9001,
                'chat' => [
                    'id' => 424242,
                    'type' => 'private',
                ],
            ],
        ]);
    }

    private function user(int $id): Identifiable
    {
        return new class($id) implements Identifiable
        {
            public function __construct(private readonly int $id) {}

            public function getId(): int
            {
                return $this->id;
            }
        };
    }
}
