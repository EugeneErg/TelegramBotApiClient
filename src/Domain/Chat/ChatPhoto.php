<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Chat;

use EugeneErg\TelegramBotApiClient\Domain\File\FileId;
use EugeneErg\TelegramBotApiClient\Domain\File\FileUniqueId;

/**
 * Chat photo in two sizes; the file ids stay valid only while the photo is not changed.
 */
final readonly class ChatPhoto
{
    public function __construct(
        public FileId $small,
        public FileUniqueId $smallUniqueId,
        public FileId $big,
        public FileUniqueId $bigUniqueId,
    ) {}
}
