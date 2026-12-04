<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Tests\Double;

use DateInterval;
use EugeneErg\TelegramBotApiClient\Application\Port\Sleeper;
use Fiber;

/**
 * A sleeper the way an event loop waits: it suspends the calling fiber instead of the process.
 */
final class SuspendingSleeper implements Sleeper
{
    /** @var list<int> */
    public array $waits = [];

    public function sleep(DateInterval $interval): void
    {
        $this->waits[] = $interval->s;
        Fiber::suspend();
    }
}
