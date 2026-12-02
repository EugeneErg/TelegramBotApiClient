<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\File;

enum StickerFormat: string
{
    case Static = 'static';
    case Animated = 'animated';
    case Video = 'video';
}
