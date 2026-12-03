<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Message\Rich;

/**
 * The markup a rich message is written in.
 */
enum RichFormat
{
    case Html;
    case Markdown;
    case Blocks;
}
