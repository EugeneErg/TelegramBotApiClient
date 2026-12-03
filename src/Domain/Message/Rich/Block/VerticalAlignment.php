<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Message\Rich\Block;

enum VerticalAlignment: string
{
    case Top = 'top';
    case Middle = 'middle';
    case Bottom = 'bottom';
}
