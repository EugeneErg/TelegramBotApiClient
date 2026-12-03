<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\File;

use EugeneErg\TelegramBotApiClient\Domain\Shared\Duration;

/**
 * GIF or H.264/MPEG-4 AVC video without sound.
 */
final readonly class AnimationFile implements TelegramFile
{
    public function __construct(
        public MediaFile $file,
        public int $width,
        public int $height,
        public Duration $duration,
        public ?PhotoSize $thumbnail = null,
    ) {}

    public function info(): FileInfo
    {
        return $this->file->file;
    }
}
