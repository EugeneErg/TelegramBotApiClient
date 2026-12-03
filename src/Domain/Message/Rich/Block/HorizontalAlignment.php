<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Message\Rich\Block;

enum HorizontalAlignment: string
{
    case Left = 'left';
    case Center = 'center';
    case Right = 'right';
}
