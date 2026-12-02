<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Payment;

use InvalidArgumentException;
use Money\Money;

/**
 * A component of a price: the product itself, tax, discount (negative), delivery, ...
 */
final readonly class LabeledPrice
{
    public function __construct(
        public string $label,
        public Money $amount,
    ) {
        if ($label === '') {
            throw new InvalidArgumentException('Price label must not be empty.');
        }
    }
}
