<?php

namespace SecondBrain\Telegram\Handlers;

use SecondBrain\Core\Contracts\ClientNotifierInterface;
use SecondBrain\Core\Contracts\StartMenuPresenterInterface;
use SecondBrain\Core\Contracts\UserActionHandlerInterface;
use SecondBrain\Core\Contracts\UserLocaleResolverInterface;
use SecondBrain\Core\DTOs\ClientMessageDTO;
use SecondBrain\Core\DTOs\UserActionDTO;
use SecondBrain\Telegram\Support\TelegramFeatureMenu;

class FeatureMenuActionHandler implements UserActionHandlerInterface
{
    public function __construct(
        private readonly ClientNotifierInterface $notifier,
        private readonly UserLocaleResolverInterface $localeResolver,
        private readonly ?StartMenuPresenterInterface $startMenuPresenter = null,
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
        if ($this->startMenuPresenter?->presentStartMenu($action) === true) {
            return true;
        }

        $locale = $this->locale($action);
        $delivery = $this->menuDeliveryFlags($action);

        $this->notifier->notify(
            $action->user,
            new ClientMessageDTO(
                text: TelegramFeatureMenu::greetingText($action->payload, $locale),
                replyButtons: TelegramFeatureMenu::replyKeyboardRows($locale),
                editInPlace: $delivery['editInPlace'],
                forceNewMessage: $delivery['forceNewMessage'],
            ),
        );

        return true;
    }

    private function showCommands(UserActionDTO $action): bool
    {
        $locale = $this->locale($action);

        $this->notifier->notify(
            $action->user,
            new ClientMessageDTO(
                text: (string) __('trading.menu.commands', [], $locale),
                inlineButtons: [
                    ['text' => __('trading.menu.open_menu', [], $locale), 'callback_data' => 'app:menu:start'],
                ],
            ),
        );

        return true;
    }

    private function showTradingMenu(UserActionDTO $action): bool
    {
        $locale = $this->locale($action);
        $delivery = $this->menuDeliveryFlags($action);

        $this->notifier->notify(
            $action->user,
            new ClientMessageDTO(
                text: (string) __('trading.menu.trading_intro', [], $locale),
                inlineButtons: [
                    ['text' => __('trading.menu.trading_market_alerts', [], $locale), 'callback_data' => 'trading:alerts:menu'],
                    ['text' => __('trading.menu.trading_fresh_snapshot', [], $locale), 'callback_data' => 'trading:snapshot:menu'],
                    ['text' => __('trading.menu.trading_price_alerts', [], $locale), 'callback_data' => 'trading:price:menu'],
                    ['text' => __('trading.menu.trading_stats', [], $locale), 'callback_data' => 'trading:stats:menu'],
                    ['text' => __('trading.menu.back', [], $locale), 'callback_data' => 'app:menu:start'],
                ],
                editInPlace: $delivery['editInPlace'],
                forceNewMessage: $delivery['forceNewMessage'],
            ),
        );

        return true;
    }

    private function showB2BMenu(UserActionDTO $action): bool
    {
        $locale = $this->locale($action);
        $delivery = $this->menuDeliveryFlags($action);

        $this->notifier->notify(
            $action->user,
            new ClientMessageDTO(
                text: (string) __('trading.menu.b2b_intro', [], $locale),
                inlineButtons: [
                    ['text' => __('trading.menu.b2b_create', [], $locale), 'callback_data' => 'trading:p2p:wizard:start'],
                    ['text' => __('trading.menu.b2b_my_notifications', [], $locale), 'callback_data' => 'trading:p2p:list'],
                    ['text' => __('trading.menu.back', [], $locale), 'callback_data' => 'app:menu:start'],
                ],
                editInPlace: $delivery['editInPlace'],
                forceNewMessage: $delivery['forceNewMessage'],
            ),
        );

        return true;
    }

    private function menuDeliveryFlags(UserActionDTO $action): array
    {
        $fromReplyKeyboard = $action->callback === null;

        return [
            'editInPlace' => ! $fromReplyKeyboard,
            'forceNewMessage' => $fromReplyKeyboard,
        ];
    }

    private function locale(UserActionDTO $action): string
    {
        return $this->localeResolver->forRecipient($action->user);
    }
}
