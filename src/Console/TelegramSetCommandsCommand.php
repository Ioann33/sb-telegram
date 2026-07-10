<?php

namespace SecondBrain\Telegram\Console;

use Illuminate\Console\Command;
use SecondBrain\Telegram\Clients\TelegramClient;
use SecondBrain\Telegram\Support\TelegramFeatureMenu;

class TelegramSetCommandsCommand extends Command
{
    protected $signature = 'telegram:set-commands';

    protected $description = 'Register Telegram bot commands in the Menu button';

    public function handle(TelegramClient $telegramClient): int
    {
        $commands = TelegramFeatureMenu::botCommands();

        if ($commands === []) {
            $this->error('No commands configured in telegram.commands.');

            return self::FAILURE;
        }

        try {
            $result = $telegramClient->setMyCommands($commands);
        } catch (\Throwable $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        }

        $this->info('Bot commands registered:');

        foreach ($commands as $command) {
            $this->line(sprintf('/%s — %s', $command['command'], $command['description']));
        }

        $this->line(json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));

        return self::SUCCESS;
    }
}
