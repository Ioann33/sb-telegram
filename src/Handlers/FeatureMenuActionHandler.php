<?php

namespace SecondBrain\Telegram\Handlers;

use SecondBrain\Core\Contracts\ClientNotifierInterface;
use SecondBrain\Core\Contracts\UserActionHandlerInterface;
use SecondBrain\Core\DTOs\ClientMessageDTO;
use SecondBrain\Core\DTOs\UserActionDTO;
use SecondBrain\Telegram\Support\TelegramFeatureMenu;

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
                text: TelegramFeatureMenu::greetingText($action->payload),
                replyButtons: TelegramFeatureMenu::replyKeyboardRows(),
                editInPlace: true,
            ),
        );

        return true;
    }

    private function showCommands(UserActionDTO $action): bool
    {
        $this->notifier->notify(
            $action->user,
            new ClientMessageDTO(
                text: "Available commands:\n/start or /menu - feature menu\n/trading - open Trading\n/b2b - open B2B Binance Notifications\n/p2p - create B2B Binance P2P notification\n/p2p_list - list B2B Binance notifications\n/price - create price cross alert\n/price_list - list price cross alerts",
                inlineButtons: [
                    ['text' => '🏠 Open Menu', 'callback_data' => 'app:menu:start'],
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
                text: "📈 Trading:\nSubscribe to timeframes to receive market analysis, trade recommendations, request a fresh BTC snapshot, or create price cross alerts.",
                inlineButtons: [
                    ['text' => '🔔 Market Alerts', 'callback_data' => 'trading:alerts:menu'],
                    ['text' => '📸 Fresh Snapshot', 'callback_data' => 'trading:snapshot:menu'],
                    ['text' => '🎯 Price Cross Alerts', 'callback_data' => 'trading:price:menu'],
                    ['text' => '◀️ Back', 'callback_data' => 'app:menu:start'],
                ],
                editInPlace: true,
            ),
        );

        return true;
    }

    private function showB2BMenu(UserActionDTO $action): bool
    {
        $this->notifier->notify(
            $action->user,
            new ClientMessageDTO(
                text: "💸 B2B Binance Notifications:\n- Binance P2P notification wizard\n- Subscription list (active/no_active)\n\nUse this module to configure Binance notifications.",
                inlineButtons: [
                    ['text' => '➕ Create Notification', 'callback_data' => 'trading:p2p:wizard:start'],
                    ['text' => '📋 My Notifications', 'callback_data' => 'trading:p2p:list'],
                    ['text' => '◀️ Back', 'callback_data' => 'app:menu:start'],
                ],
            ),
        );

        return true;
    }
}
