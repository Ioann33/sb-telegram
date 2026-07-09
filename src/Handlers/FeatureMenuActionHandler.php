<?php

namespace SecondBrain\Telegram\Handlers;

use SecondBrain\Core\Contracts\ClientNotifierInterface;
use SecondBrain\Core\Contracts\UserActionHandlerInterface;
use SecondBrain\Core\DTOs\ClientMessageDTO;
use SecondBrain\Core\DTOs\UserActionDTO;

class FeatureMenuActionHandler implements UserActionHandlerInterface
{
    public function __construct(
        private readonly ClientNotifierInterface $notifier,
    ) {}

    public function handle(UserActionDTO $action): bool
    {
        $value = trim($action->action);

        return match (true) {
            $value === 'app:menu:start' => $this->showStartMenu($action),
            $value === 'app:menu:commands' => $this->showCommands($action),
            $value === 'app:feature:trading' => $this->showTradingMenu($action),
            $value === 'app:feature:b2b' => $this->showB2BMenu($action),
            default => false,
        };
    }

    private function showStartMenu(UserActionDTO $action): bool
    {
        $this->notifier->notify(
            $action->user,
            new ClientMessageDTO(
                text: "Choose feature:\n1) Trading\n2) B2B",
                inlineButtons: [
                    ['text' => 'Trading', 'callback_data' => 'app:feature:trading'],
                    ['text' => 'B2B', 'callback_data' => 'app:feature:b2b'],
                    ['text' => 'Commands', 'callback_data' => 'app:menu:commands'],
                ],
            ),
        );

        return true;
    }

    private function showCommands(UserActionDTO $action): bool
    {
        $this->notifier->notify(
            $action->user,
            new ClientMessageDTO(
                text: "Available commands:\n/start or /menu - feature menu\n/trading - open Trading (stub)\n/b2b - open B2B Binance Notifications\n/p2p - create B2B Binance P2P notification\n/p2p_list - list B2B Binance notifications",
                inlineButtons: [
                    ['text' => 'Open Menu', 'callback_data' => 'app:menu:start'],
                ],
            ),
        );

        return true;
    }

    private function showTradingMenu(UserActionDTO $action): bool
    {
        $this->notifier->notify(
            $action->user,
            new ClientMessageDTO(
                text: "Trading module is not active yet.\nUse B2B Binance Notifications for now.\nYou will receive notifications about market activity when trade setups appear.",
                inlineButtons: [
                    ['text' => 'Open B2B', 'callback_data' => 'app:feature:b2b'],
                    ['text' => 'Back', 'callback_data' => 'app:menu:start'],
                ],
            ),
        );

        return true;
    }

    private function showB2BMenu(UserActionDTO $action): bool
    {
        $this->notifier->notify(
            $action->user,
            new ClientMessageDTO(
                text: "B2B Binance Notifications:\n- Binance P2P notification wizard\n- Subscription list (active/no_active)\n\nUse this module to configure Binance notifications.",
                inlineButtons: [
                    ['text' => 'Create Notification', 'callback_data' => 'trading:p2p:wizard:start'],
                    ['text' => 'My Notifications', 'callback_data' => 'trading:p2p:list'],
                    ['text' => 'Back', 'callback_data' => 'app:menu:start'],
                ],
            ),
        );

        return true;
    }
}
