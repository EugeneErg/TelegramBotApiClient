<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Chat\Forum;

/**
 * Colors Telegram allows for forum topic icons.
 */
enum TopicIconColor: int
{
    case Blue = 0x6FB9F0;
    case Yellow = 0xFFD67E;
    case Violet = 0xCB86DB;
    case Green = 0x8EEE98;
    case Rose = 0xFF93B2;
    case Red = 0xFB6F5F;
}
