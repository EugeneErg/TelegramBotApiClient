<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Sticker;

use EugeneErg\TelegramBotApiClient\Domain\File\PhotoSize;
use EugeneErg\TelegramBotApiClient\Domain\File\StickerFile;
use EugeneErg\TelegramBotApiClient\Domain\File\StickerKind;

final readonly class StickerSet
{
    /**
     * @param list<StickerFile> $stickers
     */
    public function __construct(
        public StickerSetName $name,
        public string $title,
        public StickerKind $kind,
        public array $stickers,
        public ?PhotoSize $thumbnail = null,
    ) {}
}
