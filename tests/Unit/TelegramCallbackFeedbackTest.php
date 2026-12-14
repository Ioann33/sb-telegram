<?php

namespace SecondBrain\Telegram\Tests\Unit;

use SecondBrain\Core\Contracts\Identifiable;
use SecondBrain\Core\DTOs\CallbackContext;
use SecondBrain\Core\DTOs\UserActionDTO;
use SecondBrain\Telegram\Clients\TelegramClient;
use SecondBrain\Telegram\Notifications\TelegramCallbackFeedback;
use SecondBrain\Telegram\Tests\TestCase;

class TelegramCallbackFeedbackTest extends TestCase
{
    public function test_notify_session_expired_sets_toast_and_removes_inline_keyboard(): void
    {
        $telegramClient = $this->createMock(TelegramClient::class);
        $telegramClient->expects($this->once())
            ->method('removeInlineKeyboard')
            ->with(424242, 9001);

        $feedback = new TelegramCallbackFeedback($telegramClient);
        $callback = new CallbackContext('callback-query-id', 424242, 9001);
        $action = new UserActionDTO(
            user: $this->user(1),
            action: 'trading:p2p:wizard:save',
            callback: $callback,
        );

        $feedback->notifySessionExpired($action, 'Session expired');

        $this->assertSame('Session expired', $callback->toast);
        $this->assertTrue($callback->toastAsAlert);
    }

    public function test_notify_session_expired_without_callback_context_is_no_op(): void
    {
        $telegramClient = $this->createMock(TelegramClient::class);
        $telegramClient->expects($this->never())->method('removeInlineKeyboard');

        $feedback = new TelegramCallbackFeedback($telegramClient);
        $feedback->notifySessionExpired(
            new UserActionDTO(
                user: $this->user(1),
                action: 'trading:p2p:wizard:save',
            ),
            'Session expired',
        );

        $this->assertTrue(true);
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
