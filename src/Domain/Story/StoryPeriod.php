<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Story;

/**
 * How long a story stays active before it is moved to the archive; Telegram allows only these.
 */
enum StoryPeriod: int
{
    case SixHours = 21600;
    case TwelveHours = 43200;
    case OneDay = 86400;
    case TwoDays = 172800;
}
