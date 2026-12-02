<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Poll;

enum PollKind: string
{
    case Regular = 'regular';
    /** A poll with correct answers. */
    case Quiz = 'quiz';
}
