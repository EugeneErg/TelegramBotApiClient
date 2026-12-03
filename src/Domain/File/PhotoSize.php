<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\File;

final readonly class PhotoSize implements TelegramFile
{
    public function __construct(
        public FileInfo $file,
        public int $width,
        public int $height,
    ) {}

    public function info(): FileInfo
    {
        return $this->file;
    }
}
