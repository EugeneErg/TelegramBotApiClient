<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\File;

/**
 * Identifiers and size shared by all files received from Telegram.
 */
final readonly class FileInfo
{
    public function __construct(
        public FileId $id,
        public FileUniqueId $uniqueId,
        public ?int $size = null,
    ) {}
}
