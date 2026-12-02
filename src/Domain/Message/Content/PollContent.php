<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Message\Content;

use EugeneErg\TelegramBotApiClient\Domain\Poll\Poll;

/**
 * A message with a poll or a quiz.
 */
final readonly class PollContent implements MessageContent
{
    public function __construct(public Poll $poll) {}
}
