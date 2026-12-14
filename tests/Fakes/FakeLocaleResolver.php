<?php

namespace SecondBrain\Telegram\Tests\Fakes;

use SecondBrain\Core\Contracts\Identifiable;
use SecondBrain\Core\Contracts\UserLocaleResolverInterface;

final class FakeLocaleResolver implements UserLocaleResolverInterface
{
    public function __construct(private readonly string $locale = 'en') {}

    public function forUser(int $userId): string
    {
        return $this->locale;
    }

    public function forRecipient(Identifiable $recipient): string
    {
        return $this->locale;
    }

    public function supportedLocales(): array
    {
        return [$this->locale];
    }
}
