<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Message\Rich\Text;

enum TextStyle: string
{
    case Bold = 'bold';
    case Italic = 'italic';
    case Underline = 'underline';
    case Strikethrough = 'strikethrough';
    case Spoiler = 'spoiler';
    case Subscript = 'subscript';
    case Superscript = 'superscript';
    case Marked = 'marked';
    case Code = 'code';
}
