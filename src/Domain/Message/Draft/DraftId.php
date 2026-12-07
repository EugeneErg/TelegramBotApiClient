<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Message\Draft;

use InvalidArgumentException;

/**
 * Identifier of a streamed message draft, chosen by the bot. Updates of a draft with
 * the same identifier are animated; a stop request from the user carries it back.
 */
final readonly class DraftId
{
    public function __construct(public int $value)
    {
        if ($value === 0) {
            throw new InvalidArgumentException('A draft identifier must be non-zero.');
        }
    }

    public static function random(): self
    {
        // @infection-ignore-all the bounds of a random id cannot be observed
        return new self(random_int(1, PHP_INT_MAX));
    }

    public function equals(self $other): bool
    {
        return $this->value === $other->value;
    }
}
