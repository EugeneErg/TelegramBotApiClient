<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Chat;

/**
 * Numeric chat identifier. May exceed 32 bits (up to 52 significant bits).
 */
final readonly class ChatId implements ChatReference
{
    public function __construct(public int $value) {}

    public function equals(self $other): bool
    {
        return $this->value === $other->value;
    }
}
