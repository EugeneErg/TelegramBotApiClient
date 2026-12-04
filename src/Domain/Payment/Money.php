<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Payment;

use InvalidArgumentException;

/**
 * An amount in the smallest units of its currency, as Telegram sends and expects it:
 * 1990 EUR is €19.90, 5 XTR is five Stars, 1000000000 TON is one Toncoin.
 *
 *     Money::of(1990, 'EUR')
 */
final readonly class Money
{
    public function __construct(public int $amount, public Currency $currency) {}

    public static function of(int $amount, Currency|string $currency): self
    {
        return new self($amount, $currency instanceof Currency ? $currency : new Currency($currency));
    }

    public function isPositive(): bool
    {
        return $this->amount > 0;
    }

    public function equals(self $other): bool
    {
        return $this->amount === $other->amount && $this->currency->equals($other->currency);
    }

    public function greaterThan(self $other): bool
    {
        return $this->amount > $this->comparable($other)->amount;
    }

    public function add(self $other): self
    {
        return new self($this->amount + $this->comparable($other)->amount, $this->currency);
    }

    private function comparable(self $other): self
    {
        if (!$this->currency->equals($other->currency)) {
            throw new InvalidArgumentException(sprintf('Cannot combine %s with %s.', $this->currency, $other->currency));
        }

        return $other;
    }
}
