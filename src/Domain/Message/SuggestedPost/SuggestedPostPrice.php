<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Message\SuggestedPost;

use EugeneErg\TelegramBotApiClient\Domain\Payment\Money;
use EugeneErg\TelegramBotApiClient\Domain\Payment\Stars;
use EugeneErg\TelegramBotApiClient\Domain\Payment\Ton;
use InvalidArgumentException;

/**
 * @internal checks a suggested post price: 5-100000 Stars or 0.01-10000 TON
 */
final class SuggestedPostPrice
{
    public static function check(Money $price): Money
    {
        $amount = $price->amount;

        if (Stars::isStars($price)) {
            if ($amount < 5 || $amount > 100_000) {
                throw new InvalidArgumentException('A suggested post price in Stars must be 5-100000.');
            }

            return $price;
        }

        if (Ton::isTon($price)) {
            if ($amount < 10_000_000 || $amount > 10_000_000_000_000) {
                throw new InvalidArgumentException('A suggested post price in TON must be 0.01-10000 TON (10000000-10000000000000 nanotons).');
            }

            return $price;
        }

        throw new InvalidArgumentException(sprintf('A suggested post is paid in Stars or TON, not %s.', $price->currency->code));
    }
}
