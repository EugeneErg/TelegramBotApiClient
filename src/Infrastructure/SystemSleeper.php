<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Infrastructure;

use DateInterval;
use DateTimeImmutable;
use EugeneErg\TelegramBotApiClient\Application\Port\Sleeper;

final readonly class SystemSleeper implements Sleeper
{
    public function sleep(DateInterval $interval): void
    {
        $now = new DateTimeImmutable('@0');
        $microseconds = (int) (((float) $now->add($interval)->format('U.u') - (float) $now->format('U.u')) * 1_000_000);

        if ($microseconds > 0) {
            usleep($microseconds);
        }
    }
}
