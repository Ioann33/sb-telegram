<?php

namespace SecondBrain\Telegram\Tests\Fakes;

use SecondBrain\Core\Contracts\Identifiable;
use SecondBrain\Core\Contracts\UserResolverInterface;

/** Stands in for the application's user storage. */
final class FakeUserResolver implements UserResolverInterface
{
    /** @var list<array{provider: string, externalId: string, metadata: ?array}> */
    public array $resolved = [];

    public function findOrCreateForProvider(string $provider, string $externalId, ?array $metadata = null): Identifiable
    {
        $this->resolved[] = compact('provider', 'externalId', 'metadata');

        return new FakeTelegramUser((int) $externalId, $metadata['chat_id'] ?? $externalId);
    }
}
