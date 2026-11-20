<?php

namespace SecondBrain\Telegram\Clients;

use Illuminate\Support\Facades\Http;
use RuntimeException;

class TelegramClient
{
    public function __construct(
        private readonly string $botToken,
        private readonly string $baseUrl,
    ) {}

    public function sendMessage(
        int|string $chatId,
        string $text,
        ?array $replyMarkup = null,
        bool $disableNotification = false,
        ?string $parseMode = null,
    ): array {
        $payload = [
            'chat_id' => $chatId,
            'text' => $text,
        ];

        if ($parseMode !== null) {
            $payload['parse_mode'] = $parseMode;
        }

        if ($disableNotification) {
            $payload['disable_notification'] = true;
        }

        if (! empty($replyMarkup)) {
            $payload['reply_markup'] = $replyMarkup;
        }

        return $this->request('sendMessage', $payload);
    }

    public function answerCallbackQuery(string $callbackQueryId, ?string $text = null, bool $showAlert = false): array
    {
        $payload = ['callback_query_id' => $callbackQueryId];

        if (! empty($text)) {
            $payload['text'] = $text;
        }

        if ($showAlert) {
            $payload['show_alert'] = true;
        }

        try {
            return $this->request('answerCallbackQuery', $payload);
        } catch (RuntimeException $exception) {
            if ($this->isExpiredCallbackQueryError($exception)) {
                return ['ok' => false];
            }

            throw $exception;
        }
    }

    public function editMessageText(
        int|string $chatId,
        int $messageId,
        string $text,
        ?array $replyMarkup = null,
        ?string $parseMode = null,
    ): array {
        $payload = [
            'chat_id' => $chatId,
            'message_id' => $messageId,
            'text' => $text,
        ];

        if ($parseMode !== null) {
            $payload['parse_mode'] = $parseMode;
        }

        if (! empty($replyMarkup)) {
            $payload['reply_markup'] = $replyMarkup;
        }

        return $this->request('editMessageText', $payload);
    }

    public function removeInlineKeyboard(int|string $chatId, int $messageId): array
    {
        return $this->editMessageReplyMarkup($chatId, $messageId, ['inline_keyboard' => []]);
    }

    public function editMessageReplyMarkup(
        int|string $chatId,
        int $messageId,
        ?array $replyMarkup = null,
    ): array {
        $payload = [
            'chat_id' => $chatId,
            'message_id' => $messageId,
        ];

        if (! empty($replyMarkup)) {
            $payload['reply_markup'] = $replyMarkup;
        }

        return $this->request('editMessageReplyMarkup', $payload);
    }

    public function deleteMessage(int|string $chatId, int $messageId): array
    {
        return $this->request('deleteMessage', [
            'chat_id' => $chatId,
            'message_id' => $messageId,
        ]);
    }

    public function setWebhook(string $url, ?string $secretToken = null): array
    {
        $payload = ['url' => $url];

        if (! empty($secretToken)) {
            $payload['secret_token'] = $secretToken;
        }

        return $this->request('setWebhook', $payload);
    }

    /** @param  list<array{command: string, description: string}>  $commands */
    public function setMyCommands(array $commands): array
    {
        return $this->request('setMyCommands', [
            'commands' => $commands,
        ]);
    }

    private function request(string $method, array $payload): array
    {
        if (empty($this->botToken)) {
            throw new RuntimeException('TELEGRAM_BOT_TOKEN is not configured.');
        }

        $response = Http::post(
            "{$this->baseUrl}/bot{$this->botToken}/{$method}",
            $payload,
        );

        if (! $response->successful()) {
            throw new RuntimeException('Telegram API error: '.$response->body());
        }

        $body = $response->json();

        if (! is_array($body) || ($body['ok'] ?? false) !== true) {
            throw new RuntimeException('Telegram API error: '.$response->body());
        }

        return $body;
    }

    private function isExpiredCallbackQueryError(RuntimeException $exception): bool
    {
        return str_contains($exception->getMessage(), 'query is too old')
            || str_contains($exception->getMessage(), 'query ID is invalid');
    }
}
