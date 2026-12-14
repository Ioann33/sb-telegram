<?php

namespace SecondBrain\Telegram\Tests\Unit;

use SecondBrain\Core\Contracts\ClientNotifierInterface;
use SecondBrain\Core\Contracts\Identifiable;
use SecondBrain\Core\Contracts\UserLocaleResolverInterface;
use SecondBrain\Core\DTOs\CallbackContext;
use SecondBrain\Core\DTOs\UserActionDTO;
use SecondBrain\Telegram\Handlers\FeatureMenuActionHandler;
use SecondBrain\Telegram\Tests\TestCase;

class FeatureMenuActionHandlerTest extends TestCase
{
    public function test_start_menu_action_shows_greeting_and_reply_keyboard(): void
    {
        config()->set('telegram.menu', [
            'features' => [
                ['label' => '📈 Trading', 'action' => 'app:feature:trading'],
                ['label' => '💸 B2B', 'action' => 'app:feature:b2b'],
                ['label' => '⚙️ Settings', 'action' => 'app:settings:menu'],
            ],
            'keyboard' => [
                ['app:feature:trading', 'app:feature:b2b'],
                ['app:settings:menu'],
            ],
        ]);

        $localeResolver = $this->createMock(UserLocaleResolverInterface::class);
        $localeResolver->method('forRecipient')->willReturn('en');

        $user = $this->user(101);
        $notifier = $this->createMock(ClientNotifierInterface::class);
        $handler = new FeatureMenuActionHandler($notifier, $localeResolver);

        $notifier->expects($this->once())
            ->method('notify')
            ->with(
                $user,
                $this->callback(function ($message): bool {
                    return str_contains((string) $message->text, '👋 Hello, Ioann!')
                        && str_contains((string) $message->text, 'Choose section 👇')
                        && $message->inlineButtons === []
                        && $message->replyButtons === [['📈 Trading', '💸 B2B'], ['⚙️ Settings']]
                        && $message->editInPlace === false
                        && $message->forceNewMessage === true;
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
        $localeResolver = $this->createMock(UserLocaleResolverInterface::class);
        $localeResolver->method('forRecipient')->willReturn('en');

        $user = $this->user(103);
        $notifier = $this->createMock(ClientNotifierInterface::class);
        $handler = new FeatureMenuActionHandler($notifier, $localeResolver);

        $notifier->expects($this->once())
            ->method('notify')
            ->with(
                $user,
                $this->callback(function ($message): bool {
                    return str_contains((string) $message->text, '📈 Trading')
                        && str_contains((string) $message->text, 'trade lifecycle')
                        && (($message->inlineButtons[0]['callback_data'] ?? null) === 'trading:alerts:menu')
                        && (($message->inlineButtons[1]['callback_data'] ?? null) === 'trading:snapshot:menu')
                        && (($message->inlineButtons[2]['callback_data'] ?? null) === 'trading:price:menu')
                        && (($message->inlineButtons[3]['callback_data'] ?? null) === 'trading:stats:menu')
                        && (($message->inlineButtons[4]['callback_data'] ?? null) === 'app:menu:start')
                        && $message->editInPlace === false
                        && $message->forceNewMessage === true;
                }),
            );

        $this->assertTrue($handler->handle(new UserActionDTO(
            user: $user,
            action: 'app:feature:trading',
        )));
    }

    public function test_trading_menu_from_inline_callback_edits_in_place(): void
    {
        $localeResolver = $this->createMock(UserLocaleResolverInterface::class);
        $localeResolver->method('forRecipient')->willReturn('en');

        $user = $this->user(104);
        $notifier = $this->createMock(ClientNotifierInterface::class);
        $handler = new FeatureMenuActionHandler($notifier, $localeResolver);

        $notifier->expects($this->once())
            ->method('notify')
            ->with(
                $user,
                $this->callback(fn ($message): bool => $message->editInPlace === true
                    && $message->forceNewMessage === false),
            );

        $this->assertTrue($handler->handle(new UserActionDTO(
            user: $user,
            action: 'app:feature:trading',
            callback: new CallbackContext('cb-1', 101, 42),
        )));
    }

    public function test_unknown_action_is_not_handled(): void
    {
        $localeResolver = $this->createMock(UserLocaleResolverInterface::class);
        $localeResolver->method('forRecipient')->willReturn('en');

        $notifier = $this->createMock(ClientNotifierInterface::class);
        $notifier->expects($this->never())->method('notify');

        $handler = new FeatureMenuActionHandler($notifier, $localeResolver);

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
