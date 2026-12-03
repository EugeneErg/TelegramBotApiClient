<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\File;

/**
 * Original file name and MIME type as sent by the sender.
 */
final readonly class MediaFile implements TelegramFile
{
    public function __construct(
        public FileInfo $file,
        public ?string $name = null,
        public ?string $mimeType = null,
    ) {}

    public function info(): FileInfo
    {
        return $this->file;
    }
}
