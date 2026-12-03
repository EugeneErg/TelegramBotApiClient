<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\File;

final readonly class DocumentFile implements TelegramFile
{
    public function __construct(
        public MediaFile $file,
        public ?PhotoSize $thumbnail = null,
    ) {}

    public function info(): FileInfo
    {
        return $this->file->file;
    }
}
