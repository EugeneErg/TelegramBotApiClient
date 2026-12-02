<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Inline;

use InvalidArgumentException;

/**
 * Identifier the bot gives to a result; reported back in {@see ChosenInlineResult}. 1-64 bytes.
 */
final readonly class InlineResultId
{
    public function __construct(public string $value)
    {
        if ($value === '' || strlen($value) > 64) {
            throw new InvalidArgumentException('Inline result id must be 1-64 bytes.');
        }
    }

    public static function of(self|string $id): self
    {
        return is_string($id) ? new self($id) : $id;
    }

    public function equals(self $other): bool
    {
        return $this->value === $other->value;
    }
}
