<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Message\Content\Service;

use EugeneErg\TelegramBotApiClient\Domain\Shared\Duration;

/**
 * A video chat ended.
 */
final readonly class VideoChatEnded implements ServiceEvent
{
    public function __construct(
        public Duration $duration,
    ) {}
}
