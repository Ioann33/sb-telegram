<?php

namespace SecondBrain\Telegram\Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use SecondBrain\AI\Services\AIService;
use Tests\TestCase;

class WebhookTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config()->set('telegram.bot_token', 'test-bot-token');
        config()->set('telegram.webhook_secret', '');
    }

    public function test_text_message_creates_user_and_replies_via_telegram(): void
    {
        Http::fake([
            'api.telegram.org/*' => Http::response(['ok' => true, 'result' => []]),
        ]);

        $this->mock(AIService::class, function ($mock): void {
            $mock->shouldReceive('chat')
                ->once()
                ->andReturn('AI reply');
        });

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
                && $request['text'] === 'AI reply'
                && (int) $request['chat_id'] === 424242;
        });
    }

    public function test_text_message_replies_with_fallback_when_ai_request_fails(): void
    {
        Http::fake([
            'api.telegram.org/*' => Http::response(['ok' => true, 'result' => []]),
        ]);

        $this->mock(AIService::class, function ($mock): void {
            $mock->shouldReceive('chat')
                ->once()
                ->andThrow(new \RuntimeException('Gemini request failed: timeout'));
        });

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
                'text' => 'Hello bot',
            ],
        ];

        $this->postJson('/telegram/webhook', $payload)->assertOk();

        Http::assertSent(function ($request): bool {
            return str_contains($request->url(), 'sendMessage')
                && $request['text'] === 'Сервис временно недоступен. Попробуйте позже.'
                && (int) $request['chat_id'] === 424242;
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

        $this->mock(AIService::class, function ($mock): void {
            $mock->shouldNotReceive('chat');
        });

        $this->postJson('/telegram/webhook', [
            'message' => [
                'chat' => ['id' => 1001],
                'from' => ['id' => 2002],
            ],
        ])->assertOk();

        Http::assertNothingSent();
    }
}
