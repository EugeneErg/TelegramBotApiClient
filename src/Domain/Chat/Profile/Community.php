<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Chat\Profile;

/**
 * A community a chat belongs to.
 */
final readonly class Community
{
    public function __construct(public int $id, public string $name) {}
}
