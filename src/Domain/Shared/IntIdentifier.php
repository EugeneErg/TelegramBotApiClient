<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Shared;

/**
 * Base for numeric identifiers issued by Telegram.
 */
abstract readonly class IntIdentifier
{
    final public function __construct(public int $value) {}

    public function equals(self $other): bool
    {
        return $other instanceof static && $this->value === $other->value;
    }
}
