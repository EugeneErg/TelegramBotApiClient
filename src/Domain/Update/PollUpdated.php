<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Update;

use EugeneErg\TelegramBotApiClient\Domain\Poll\Poll;

/**
 * The state of a poll changed. Bots receive this only for polls they sent and for stopped polls.
 */
final readonly class PollUpdated implements UpdateEvent
{
    public function __construct(public Poll $poll) {}
}
