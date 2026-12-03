<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Message\Rich\Block;

/**
 * Label style of an ordered list item.
 */
enum ListLabelType: string
{
    case LowercaseLetters = 'a';
    case UppercaseLetters = 'A';
    case LowercaseRoman = 'i';
    case UppercaseRoman = 'I';
    case Numbers = '1';
}
