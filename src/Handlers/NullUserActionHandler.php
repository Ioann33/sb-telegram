<?php

namespace SecondBrain\Telegram\Handlers;

use SecondBrain\Core\Contracts\UserActionHandlerInterface;
use SecondBrain\Core\DTOs\UserActionDTO;

class NullUserActionHandler implements UserActionHandlerInterface
{
    public function handle(UserActionDTO $action): bool
    {
        return false;
    }
}
