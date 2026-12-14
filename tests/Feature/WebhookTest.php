<?php

namespace SecondBrain\Telegram\Tests\Feature;

use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use SecondBrain\Core\Contracts\UserLocaleResolverInterface;
use SecondBrain\Core\Contracts\UserResolverInterface;
use SecondBrain\Telegram\Handlers\TextMessageHandler;
use SecondBrain\Telegram\TelegramServiceProvider;
use SecondBrain\Telegram\Tests\Fakes\FakeLocaleResolver;
use SecondBrain\Telegram\Tests\Fakes\FakeUserResolver;
use SecondBrain\Telegram\Tests\Fakes\RecordingActionHandler;
use SecondBrain\Telegram\Tests\TestCase;

/**
 * Full path: Telegram update → webhook route → handlers → application handler.
 * The application side (users, locale, action handler) is replaced by fakes.
 */
class WebhookTest extends TestCase
{
    private FakeUserResolver $users;

    private RecordingActionHandler $handler;

    protected function setUp(): void
    {
        parent::setUp();

        config()->set('telegram.bot_token', 'test-bot-token');
        config()->set('telegram.webhook_secret', '');

        Http::fake(['api.telegram.org/*' => Http::response(['ok' => true, 'result' => ['message_id' => 1]])]);

        $this->users = new FakeUserResolver;
        $this->handler = new RecordingActionHandler;

        $this->app->instance(UserResolverInterface::class, $this->users);
        $this->app->instance(UserLocaleResolverInterface::class, new FakeLocaleResolver('en'));
        $this->app->instance(RecordingActionHandler::class, $this->handler);
        $this->app->tag(RecordingActionHandler::class, [TelegramServiceProvider::USER_ACTION_HANDLERS_TAG]);
    }

    public function test_text_is_passed_to_the_application_with_the_resolved_user(): void
    {
        $this->handler->handles = [TextMessageHandler::TEXT_ACTION];

        $this->postJson('/telegram/webhook', $this->message('jobs in Tbilisi'))->assertOk();

        $this->assertSame('telegram', $this->users->resolved[0]['provider']);
        $this->assertSame('424242', $this->users->resolved[0]['externalId']);
        $this->assertSame([[TextMessageHandler::TEXT_ACTION, 'jobs in Tbilisi']], $this->handler->actions());
        Http::assertNothingSent();
    }

    public function test_unhandled_text_gets_the_invalid_input_reply(): void
    {
        $this->postJson('/telegram/webhook', $this->message('hello bot'))->assertOk();

        Http::assertSent(fn (Request $request): bool => str_contains($request->url(), '/sendMessage')
            && $request['text'] === "❌ I didn't understand that message."
            && (int) $request['chat_id'] === 424242);
    }

    public function test_configured_command_dispatches_its_action(): void
    {
        config()->set('telegram.commands', [
            ['command' => 'digest', 'action' => 'agent:digest', 'description' => 'Get a digest'],
        ]);
        $this->handler->handles = ['agent:digest'];

        $this->postJson('/telegram/webhook', $this->message('/digest georgia'))->assertOk();

        $this->assertSame([['agent:digest', 'georgia']], $this->handler->actions());
        Http::assertNothingSent();
    }

    public function test_button_press_dispatches_callback_data_and_answers_the_query(): void
    {
        $this->handler->handles = ['agent:task:12:view'];

        $this->postJson('/telegram/webhook', [
            'update_id' => 3,
            'callback_query' => [
                'id' => 'cb-1',
                'data' => 'agent:task:12:view',
                'from' => ['id' => 424242, 'first_name' => 'Test'],
                'message' => ['message_id' => 55, 'chat' => ['id' => 424242]],
            ],
        ])->assertOk();

        $this->assertSame([['agent:task:12:view', null]], $this->handler->actions());
        Http::assertSent(fn (Request $request): bool => str_contains($request->url(), '/answerCallbackQuery')
            && $request['callback_query_id'] === 'cb-1');
    }

    public function test_webhook_rejects_invalid_secret_token(): void
    {
        config()->set('telegram.webhook_secret', 'expected-secret');

        $this->postJson('/telegram/webhook', ['update_id' => 1])->assertForbidden();
    }

    public function test_webhook_accepts_valid_secret_token(): void
    {
        config()->set('telegram.webhook_secret', 'expected-secret');

        $this->postJson('/telegram/webhook', ['update_id' => 1], [
            'X-Telegram-Bot-Api-Secret-Token' => 'expected-secret',
        ])->assertOk();
    }

    public function test_webhook_ignores_non_text_updates(): void
    {
        $this->postJson('/telegram/webhook', [
            'message' => [
                'chat' => ['id' => 1001],
                'from' => ['id' => 2002],
            ],
        ])->assertOk();

        $this->assertSame([], $this->handler->actions());
        Http::assertNothingSent();
    }

    private function message(string $text): array
    {
        return [
            'update_id' => 1,
            'message' => [
                'message_id' => 10,
                'from' => ['id' => 424242, 'first_name' => 'Test', 'username' => 'tester'],
                'chat' => ['id' => 424242, 'type' => 'private'],
                'text' => $text,
            ],
        ];
    }
}
