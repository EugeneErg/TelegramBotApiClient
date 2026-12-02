<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Keyboard\Reply;

enum PollKind: string
{
    case Regular = 'regular';
    case Quiz = 'quiz';
}
