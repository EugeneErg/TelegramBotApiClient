<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\File;

use EugeneErg\TelegramBotApiClient\Domain\Text\CustomEmojiId;

final readonly class StickerFile implements TelegramFile
{
    public function __construct(
        public FileInfo $file,
        public StickerKind $kind,
        public StickerFormat $format,
        public int $width,
        public int $height,
        public ?string $emoji = null,
        public ?string $setName = null,
        public ?PhotoSize $thumbnail = null,
        public ?FileInfo $premiumAnimation = null,
        public ?MaskPosition $maskPosition = null,
        public ?CustomEmojiId $customEmojiId = null,
        public bool $needsRepainting = false,
    ) {}

    public function info(): FileInfo
    {
        return $this->file;
    }
}
