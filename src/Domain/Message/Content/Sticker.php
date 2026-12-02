<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Message\Content;

use EugeneErg\TelegramBotApiClient\Domain\File\StickerFile;

final readonly class Sticker implements MessageContent, Media
{
    public function __construct(public StickerFile $sticker) {}
}
