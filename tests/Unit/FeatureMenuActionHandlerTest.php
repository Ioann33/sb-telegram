<?php

namespace SecondBrain\Telegram\Tests\Unit;

use SecondBrain\Core\Contracts\ClientNotifierInterface;
use SecondBrain\Core\Contracts\Identifiable;
use SecondBrain\Core\DTOs\UserActionDTO;
use SecondBrain\Telegram\Handlers\FeatureMenuActionHandler;
use Tests\TestCase;

class FeatureMenuActionHandlerTest extends TestCase
{
    public function test_start_menu_action_shows_greeting_and_reply_keyboard(): void
    {
        config()->set('telegram.menu', [
            'features' => [
                ['label' => '📈 Trading', 'action' => 'app:feature:trading'],
                ['label' => '💸 B2B', 'action' => 'app:feature:b2b'],
            ],
            'keyboard' => [
                ['app:feature:trading', 'app:feature:b2b'],
            ],
        ]);

        $user = $this->user(101);
        $notifier = $this->createMock(ClientNotifierInterface::class);
        $handler = new FeatureMenuActionHandler($notifier);

        $notifier->expects($this->once())
            ->method('notify')
            ->with(
                $user,
                $this->callback(function ($message): bool {
                    return str_contains((string) $message->text, '👋 Hello, Ioann!')
                        && str_contains((string) $message->text, 'Choose feature 👇')
                        && $message->inlineButtons === []
                        && $message->replyButtons === [['📈 Trading', '💸 B2B']]
                        && $message->editInPlace === true;
                }),
            );

        $this->assertTrue($handler->handle(new UserActionDTO(
            user: $user,
            action: 'app:menu:start',
            payload: 'Ioann',
        )));
    }

    public function test_trading_menu_action_shows_snapshot_and_alert_buttons(): void
    {
        $user = $this->user(103);
        $notifier = $this->createMock(ClientNotifierInterface::class);
        $handler = new FeatureMenuActionHandler($notifier);

        $notifier->expects($this->once())
            ->method('notify')
            ->with(
                $user,
                $this->callback(function ($message): bool {
                    return str_contains((string) $message->text, '📈 Trading:')
                        && str_contains((string) $message->text, 'fresh BTC snapshot')
                        && (($message->inlineButtons[0]['callback_data'] ?? null) === 'trading:alerts:menu')
                        && (($message->inlineButtons[1]['callback_data'] ?? null) === 'trading:snapshot:menu')
                        && (($message->inlineButtons[2]['callback_data'] ?? null) === 'trading:price:menu')
                        && (($message->inlineButtons[3]['callback_data'] ?? null) === 'app:menu:start')
                        && $message->editInPlace === true;
                }),
            );

        $this->assertTrue($handler->handle(new UserActionDTO(
            user: $user,
            action: 'app:feature:trading',
        )));
    }

    public function test_unknown_action_is_not_handled(): void
    {
        $notifier = $this->createMock(ClientNotifierInterface::class);
        $notifier->expects($this->never())->method('notify');

        $handler = new FeatureMenuActionHandler($notifier);

        $this->assertFalse($handler->handle(new UserActionDTO(
            user: $this->user(102),
            action: 'app:menu:unknown',
        )));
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
