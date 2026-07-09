<?php

namespace SecondBrain\Telegram\Tests\Unit;

use SecondBrain\Core\Contracts\ClientNotifierInterface;
use SecondBrain\Core\Contracts\Identifiable;
use SecondBrain\Core\DTOs\UserActionDTO;
use SecondBrain\Telegram\Handlers\FeatureMenuActionHandler;
use Tests\TestCase;

class FeatureMenuActionHandlerTest extends TestCase
{
    public function test_start_menu_action_is_handled_and_notified(): void
    {
        $user = $this->user(101);
        $notifier = $this->createMock(ClientNotifierInterface::class);
        $handler = new FeatureMenuActionHandler($notifier);

        $notifier->expects($this->once())
            ->method('notify')
            ->with(
                $user,
                $this->callback(function ($message): bool {
                    return str_contains((string) $message->text, 'Choose feature:')
                        && (($message->inlineButtons[0]['callback_data'] ?? null) === 'app:feature:trading');
                }),
            );

        $this->assertTrue($handler->handle(new UserActionDTO(
            user: $user,
            action: 'app:menu:start',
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
