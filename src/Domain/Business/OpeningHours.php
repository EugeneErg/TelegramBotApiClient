<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Business;

use DateTimeZone;

final readonly class OpeningHours
{
    /**
     * @param list<OpeningInterval> $intervals
     */
    public function __construct(public DateTimeZone $timeZone, public array $intervals) {}
}
