<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Payment;

use InvalidArgumentException;
use Stringable;

/**
 * A currency as Telegram names it: a three-letter ISO 4217 code, or XTR for Telegram Stars and TON for Toncoin.
 */
final readonly class Currency implements Stringable
{
    public function __construct(public string $code)
    {
        if (preg_match('/^[A-Z]{3}$/D', $code) !== 1) {
            throw new InvalidArgumentException(sprintf('A currency is three capital letters, got "%s".', $code));
        }
    }

    public function equals(self $other): bool
    {
        return $this->code === $other->code;
    }

    public function __toString(): string
    {
        return $this->code;
    }
}
