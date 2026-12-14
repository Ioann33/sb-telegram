<?php

namespace SecondBrain\Telegram\Tests\Unit;

use SecondBrain\Telegram\Support\TelegramFeatureMenu;
use SecondBrain\Telegram\Tests\TestCase;

class TelegramFeatureMenuTest extends TestCase
{
    public function test_greeting_uses_display_name_when_available(): void
    {
        $this->assertSame(
            "👋 Hello, Ioann!\n\nTrading and Binance P2P notifications — in one bot.\n\nChoose section 👇",
            TelegramFeatureMenu::greetingText('Ioann', 'en'),
        );
    }

    public function test_greeting_falls_back_without_display_name(): void
    {
        $this->assertSame(
            "👋 Hello!\n\nTrading and Binance P2P notifications — in one bot.\n\nChoose section 👇",
            TelegramFeatureMenu::greetingText(null, 'en'),
        );
    }

    public function test_greeting_uses_ukrainian_locale(): void
    {
        $this->assertSame(
            "👋 Вітаємо, Ioann!\n\nТрейдинг і P2P Binance сповіщення — в одному боті.\n\nОберіть розділ 👇",
            TelegramFeatureMenu::greetingText('Ioann', 'uk'),
        );
    }

    public function test_reply_keyboard_uses_feature_labels_from_actions_layout(): void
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

        $this->assertSame([
            ['📈 Trading', '💸 B2B'],
        ], TelegramFeatureMenu::replyKeyboardRows('en'));
    }

    public function test_action_for_label_resolves_feature_action(): void
    {
        config()->set('telegram.menu.features', [
            ['label' => '📈 Trading', 'action' => 'app:feature:trading'],
            ['label' => '💸 B2B', 'action' => 'app:feature:b2b'],
        ]);

        $this->assertSame('app:feature:trading', TelegramFeatureMenu::actionForLabel('📈 Trading', ['en']));
        $this->assertSame('app:feature:trading', TelegramFeatureMenu::actionForLabel('📈 Трейдинг', ['uk']));
        $this->assertNull(TelegramFeatureMenu::actionForLabel('Unknown', ['en']));
    }

    public function test_bot_commands_are_normalized_from_config(): void
    {
        config()->set('telegram.commands', [
            ['command' => '/start', 'description' => 'Open feature menu'],
            ['command' => 'help', 'description' => 'Show help'],
            ['command' => '', 'description' => 'Skip me'],
        ]);

        $this->assertSame([
            ['command' => 'start', 'description' => 'Open feature menu'],
            ['command' => 'help', 'description' => 'Show help'],
        ], TelegramFeatureMenu::botCommands());
    }
}
