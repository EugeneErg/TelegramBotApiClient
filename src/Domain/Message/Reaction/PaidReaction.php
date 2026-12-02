<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Message\Reaction;

/**
 * A paid reaction (a star); users only, bots cannot set it.
 */
final readonly class PaidReaction implements Reaction
{
    public function equals(Reaction $other): bool
    {
        return $other instanceof self;
    }
}
