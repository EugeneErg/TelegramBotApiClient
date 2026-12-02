<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\File;

/**
 * A file prepared for download (result of getFile). The download link stays valid for at least an hour.
 */
final readonly class StoredFile
{
    public function __construct(
        public FileInfo $file,
        public ?string $path,
    ) {}

    public function isDownloadable(): bool
    {
        return $this->path !== null;
    }
}
