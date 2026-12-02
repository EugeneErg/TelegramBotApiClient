<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Shared;

use InvalidArgumentException;

/**
 * Base for opaque string identifiers issued by Telegram.
 */
abstract readonly class StringIdentifier
{
    final public function __construct(public string $value)
    {
        if ($value === '') {
            throw new InvalidArgumentException(sprintf('%s must not be empty.', static::class));
        }
    }

    public function equals(self $other): bool
    {
        return $other instanceof static && $this->value === $other->value;
    }
}
