<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\File;

enum StickerKind: string
{
    case Regular = 'regular';
    case Mask = 'mask';
    case CustomEmoji = 'custom_emoji';
}
