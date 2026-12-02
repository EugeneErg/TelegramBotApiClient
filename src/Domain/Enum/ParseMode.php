<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Enum;

/**
 * @see https://core.telegram.org/bots/api#formatting-options
 */
enum ParseMode: string
{
    case MarkdownV2 = 'MarkdownV2';
    case Html = 'HTML';
    /** Legacy mode, kept for backward compatibility. */
    case Markdown = 'Markdown';
}
