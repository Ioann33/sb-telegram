<?php

namespace SecondBrain\Telegram\Tests\Fakes;

use SecondBrain\Core\Contracts\UserActionHandlerInterface;
use SecondBrain\Core\DTOs\UserActionDTO;

/** Application-side handler: records every action, handles only the listed ones. */
final class RecordingActionHandler implements UserActionHandlerInterface
{
    /** @var list<UserActionDTO> */
    public array $received = [];

    /** @param list<string> $handles */
    public function __construct(public array $handles = []) {}

    public function handle(UserActionDTO $action): bool
    {
        $this->received[] = $action;

        return in_array($action->action, $this->handles, true);
    }

    /** @return list<array{0: string, 1: mixed}> */
    public function actions(): array
    {
        return array_map(fn (UserActionDTO $action): array => [$action->action, $action->payload], $this->received);
    }
}
