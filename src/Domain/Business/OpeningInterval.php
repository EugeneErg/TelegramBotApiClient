<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Business;

/**
 * An interval of a week when the business is open, in minutes from Monday 00:00 of its time zone.
 */
final readonly class OpeningInterval
{
    public function __construct(public int $openingMinute, public int $closingMinute) {}
}
