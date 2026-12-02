<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Message\Content\Service;

use DateTimeImmutable;

/**
 * A video chat was scheduled.
 */
final readonly class VideoChatScheduled implements ServiceEvent
{
    public function __construct(
        public DateTimeImmutable $startsAt,
    ) {}
}
