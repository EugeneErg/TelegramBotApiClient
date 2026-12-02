<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Payment;

use Money\Currency;
use Money\Money;

/**
 * Telegram Stars, the currency "XTR" for digital goods and services. One Star has no smaller units.
 */
final class Stars
{
    public const CURRENCY = 'XTR';

    public static function amount(int $stars): Money
    {
        return new Money($stars, self::currency());
    }

    public static function currency(): Currency
    {
        return new Currency(self::CURRENCY);
    }

    public static function isStars(Money|Currency $value): bool
    {
        $currency = $value instanceof Money ? $value->getCurrency() : $value;

        return $currency->getCode() === self::CURRENCY;
    }
}
