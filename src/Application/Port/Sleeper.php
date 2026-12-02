<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Application\Port;

use DateInterval;

/**
 * Waits, e.g. for Telegram flood control to expire. Replaceable in tests and in async runtimes.
 */
interface Sleeper
{
    public function sleep(DateInterval $interval): void;
}
