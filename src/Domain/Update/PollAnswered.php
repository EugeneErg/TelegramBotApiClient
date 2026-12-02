<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Update;

use EugeneErg\TelegramBotApiClient\Domain\Poll\PollAnswer;

/**
 * A user changed their vote in a non-anonymous poll sent by the bot.
 */
final readonly class PollAnswered implements UpdateEvent
{
    public function __construct(public PollAnswer $answer) {}
}
