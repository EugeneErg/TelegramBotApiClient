<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\File;

use EugeneErg\TelegramBotApiClient\Domain\Shared\Duration;

/**
 * A live photo: a short video ($file) with its static photo.
 */
final readonly class LivePhotoFile implements TelegramFile
{
    public function __construct(
        public MediaFile $file,
        public int $width,
        public int $height,
        public Duration $duration,
        public ?PhotoSizes $photo = null,
    ) {}

    public function info(): FileInfo
    {
        return $this->file->file;
    }
}
