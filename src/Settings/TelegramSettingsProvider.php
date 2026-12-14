<?php

namespace SecondBrain\Telegram\Settings;

use SecondBrain\Core\Contracts\SettingsDefinitionProviderInterface;
use SecondBrain\Core\Enums\SettingType;
use SecondBrain\Core\Support\SettingDefinition;

final class TelegramSettingsProvider implements SettingsDefinitionProviderInterface
{
    public function sections(): array
    {
        return [
            'telegram' => [
                'title' => 'Telegram',
                'description' => 'Bot credentials, webhook and support chat.',
                'group' => 'integrations',
            ],
        ];
    }

    public function definitions(): array
    {
        return [
            SettingDefinition::make(
                section: 'telegram',
                group: 'telegram',
                key: 'bot_token',
                configPath: 'telegram.bot_token',
                type: SettingType::Secret,
                label: 'Bot token',
                default: '',
                description: 'Token from @BotFather. The app uses it to send messages and call the Telegram Bot API. Stored encrypted; leave blank to keep the current value.'
            ),
            SettingDefinition::make(
                section: 'telegram',
                group: 'telegram',
                key: 'webhook_secret',
                configPath: 'telegram.webhook_secret',
                type: SettingType::Secret,
                label: 'Webhook secret',
                default: '',
                description: 'Shared secret Telegram sends in the secret-token header. Requests without this value are rejected so forged webhooks cannot reach the bot.'
            ),
            SettingDefinition::make(
                section: 'telegram',
                group: 'telegram',
                key: 'webhook_url',
                configPath: 'telegram.webhook_url',
                type: SettingType::String,
                label: 'Webhook URL',
                default: '',
                rules: ['nullable', 'url', 'max:2048'],
                description: 'Public HTTPS URL Telegram posts updates to. Must be reachable from the internet. Leave empty only if you are not using webhooks.'
            ),
            SettingDefinition::make(
                section: 'telegram',
                group: 'telegram',
                key: 'base_url',
                configPath: 'telegram.base_url',
                type: SettingType::String,
                label: 'API base URL',
                default: 'https://api.telegram.org',
                rules: ['required', 'url', 'max:2048'],
                description: 'Telegram Bot API host. Keep the official URL unless you proxy Bot API traffic through your own gateway.'
            ),
            SettingDefinition::make(
                section: 'telegram',
                group: 'telegram',
                key: 'support_chat_id',
                configPath: 'telegram.support_chat_id',
                type: SettingType::String,
                label: 'Support chat ID',
                default: '',
                rules: ['nullable', 'string', 'max:64'],
                description: 'Numeric chat or user ID that receives support requests from the bot. Empty disables forwarding to a support inbox.'
            ),
        ];
    }
}
