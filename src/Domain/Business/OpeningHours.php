<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Business;

use DateTimeZone;
use EugeneErg\TelegramBotApiClient\Domain\Shared\Elements;

final readonly class OpeningHours
{
    /**
     * @param list<OpeningInterval> $intervals
     */
    public function __construct(public DateTimeZone $timeZone, public array $intervals)
    {
        Elements::check($intervals, 'Opening hours intervals', OpeningInterval::class);
    }
}
