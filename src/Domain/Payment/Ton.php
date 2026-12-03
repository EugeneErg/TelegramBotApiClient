<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Payment;

use Money\Currency;
use Money\Money;

/**
 * Toncoin, the currency "TON"; amounts are in nanotons (1 TON = 10^9 nanotons).
 */
final class Ton
{
    public const CURRENCY = 'TON';

    public static function nanotons(int $nanotons): Money
    {
        return new Money($nanotons, self::currency());
    }

    public static function currency(): Currency
    {
        return new Currency(self::CURRENCY);
    }

    public static function isTon(Money|Currency $value): bool
    {
        $currency = $value instanceof Money ? $value->getCurrency() : $value;

        return $currency->getCode() === self::CURRENCY;
    }
}
