<?php

namespace SecondBrain\Telegram\Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use SecondBrain\Telegram\Tests\TestCase;

class WebhookTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config()->set('telegram.bot_token', 'test-bot-token');
        config()->set('telegram.webhook_secret', '');
    }

    public function test_text_message_creates_user_and_replies_with_invalid_input(): void
    {
        Http::fake([
            'api.telegram.org/*' => Http::response(['ok' => true, 'result' => []]),
        ]);

        $payload = [
            'update_id' => 1,
            'message' => [
                'message_id' => 10,
                'from' => [
                    'id' => 424242,
                    'first_name' => 'Test',
                    'username' => 'tester',
                ],
                'chat' => [
                    'id' => 424242,
                    'type' => 'private',
                ],
                'text' => 'Hello bot',
            ],
        ];

        $this->postJson('/telegram/webhook', $payload)->assertOk();

        $this->assertDatabaseHas('user_providers', [
            'provider' => 'telegram',
            'external_id' => '424242',
        ]);

        Http::assertSent(function ($request): bool {
            return str_contains($request->url(), 'sendMessage')
                && $request['text'] === __('trading.telegram.invalid_input', [], 'en')
                && (int) $request['chat_id'] === 424242;
        });
    }

    public function test_start_command_does_not_send_invalid_input(): void
    {
        Http::fake([
            'api.telegram.org/*' => Http::response(['ok' => true, 'result' => []]),
        ]);

        config()->set('telegram.menu', [
            'features' => [
                ['label' => '📈 Trading', 'action' => 'app:feature:trading'],
            ],
            'keyboard' => [
                ['app:feature:trading'],
            ],
        ]);

        $payload = [
            'update_id' => 2,
            'message' => [
                'message_id' => 11,
                'from' => [
                    'id' => 424242,
                    'first_name' => 'Test',
                    'username' => 'tester',
                ],
                'chat' => [
                    'id' => 424242,
                    'type' => 'private',
                ],
                'text' => '/start',
            ],
        ];

        $this->postJson('/telegram/webhook', $payload)->assertOk();

        Http::assertSent(function ($request): bool {
            return str_contains($request->url(), 'sendMessage')
                && $request['text'] !== __('trading.telegram.invalid_input', [], 'en');
        });
    }

    public function test_webhook_rejects_invalid_secret_token(): void
    {
        config()->set('telegram.webhook_secret', 'expected-secret');

        $this->postJson('/telegram/webhook', ['update_id' => 1])
            ->assertForbidden();
    }

    public function test_webhook_accepts_valid_secret_token(): void
    {
        Http::fake([
            'api.telegram.org/*' => Http::response(['ok' => true, 'result' => []]),
        ]);

        config()->set('telegram.webhook_secret', 'expected-secret');

        $this->postJson('/telegram/webhook', ['update_id' => 1], [
            'X-Telegram-Bot-Api-Secret-Token' => 'expected-secret',
        ])->assertOk();
    }

    public function test_webhook_ignores_non_text_updates(): void
    {
        Http::fake();

        $this->postJson('/telegram/webhook', [
            'message' => [
                'chat' => ['id' => 1001],
                'from' => ['id' => 2002],
            ],
        ])->assertOk();

        Http::assertNothingSent();
    }
}
