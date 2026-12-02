<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Tests\Double;

use DateInterval;
use EugeneErg\TelegramBotApiClient\Application\Port\Sleeper;
use EugeneErg\TelegramBotApiClient\Domain\Shared\Duration;

final class FakeSleeper implements Sleeper
{
    /** @var list<int> seconds */
    public array $slept = [];

    public function sleep(DateInterval $interval): void
    {
        $this->slept[] = Duration::fromInterval($interval)->seconds;
    }
}
