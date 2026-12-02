<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Gift;

/**
 * Telegram Premium subscriptions a bot can gift, with their fixed prices in Telegram Stars.
 */
enum PremiumPeriod: int
{
    case ThreeMonths = 3;
    case SixMonths = 6;
    case TwelveMonths = 12;

    public function stars(): int
    {
        return match ($this) {
            self::ThreeMonths => 1000,
            self::SixMonths => 1500,
            self::TwelveMonths => 2500,
        };
    }
}
