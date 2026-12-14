<?php

namespace SecondBrain\Telegram\Tests\Unit;

use SecondBrain\Core\Contracts\UserBlockGateInterface;
use SecondBrain\Core\Contracts\Identifiable;
use SecondBrain\Core\Contracts\UserActionHandlerInterface;
use SecondBrain\Core\Contracts\UserLocaleResolverInterface;
use SecondBrain\Core\Contracts\UserResolverInterface;
use SecondBrain\Telegram\Clients\TelegramClient;
use SecondBrain\Telegram\Handlers\TextMessageHandler;
use SecondBrain\Telegram\Tests\TestCase;

class TextMessageHandlerBlockedTest extends TestCase
{
    public function test_blocked_user_is_rejected_before_invalid_input_or_actions(): void
    {
        $user = $this->user(9);

        $userResolver = $this->createMock(UserResolverInterface::class);
        $userResolver->method('findOrCreateForProvider')->willReturn($user);

        $userActionHandler = $this->createMock(UserActionHandlerInterface::class);
        $userActionHandler->expects($this->never())->method('handle');

        $localeResolver = $this->createMock(UserLocaleResolverInterface::class);
        $localeResolver->expects($this->never())->method('forRecipient');

        $telegramClient = $this->createMock(TelegramClient::class);
        $telegramClient->expects($this->never())->method('sendMessage');

        $blockGate = $this->createMock(UserBlockGateInterface::class);
        $blockGate->expects($this->once())
            ->method('rejectIfBlocked')
            ->with($user)
            ->willReturn(true);

        $handler = new TextMessageHandler(
            userResolver: $userResolver,
            userActionHandler: $userActionHandler,
            localeResolver: $localeResolver,
            telegramClient: $telegramClient,
            userBlockGate: $blockGate,
        );

        $handler->handle([
            'text' => 'hello bot',
            'chat' => ['id' => 424242],
            'from' => ['id' => 424242, 'first_name' => 'Test'],
        ]);
    }

    public function test_active_user_passes_block_gate_and_receives_invalid_input(): void
    {
        $user = $this->user(9);

        $userResolver = $this->createMock(UserResolverInterface::class);
        $userResolver->method('findOrCreateForProvider')->willReturn($user);

        $userActionHandler = $this->createMock(UserActionHandlerInterface::class);
        $userActionHandler->method('handle')->willReturn(false);

        $localeResolver = $this->createMock(UserLocaleResolverInterface::class);
        $localeResolver->method('forRecipient')->willReturn('ru');

        $telegramClient = $this->createMock(TelegramClient::class);
        $telegramClient->expects($this->once())
            ->method('sendMessage')
            ->with(
                424242,
                __('trading.telegram.invalid_input', [], 'ru'),
            );

        $blockGate = $this->createMock(UserBlockGateInterface::class);
        $blockGate->expects($this->once())
            ->method('rejectIfBlocked')
            ->with($user)
            ->willReturn(false);

        $handler = new TextMessageHandler(
            userResolver: $userResolver,
            userActionHandler: $userActionHandler,
            localeResolver: $localeResolver,
            telegramClient: $telegramClient,
            userBlockGate: $blockGate,
        );

        $handler->handle([
            'text' => 'hello bot',
            'chat' => ['id' => 424242],
            'from' => ['id' => 424242, 'first_name' => 'Test'],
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
