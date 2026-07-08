<?php

namespace SecondBrain\Telegram\Handlers;

use SecondBrain\Core\Contracts\UserActionHandlerInterface;
use SecondBrain\Core\DTOs\UserActionDTO;

class CompositeUserActionHandler implements UserActionHandlerInterface
{
    public function __construct(
        private readonly iterable $handlers,
    ) {}

    public function handle(UserActionDTO $action): bool
    {
        foreach ($this->handlers as $handler) {
            if ($handler->handle($action)) {
                return true;
            }
        }

        return false;
    }
}
