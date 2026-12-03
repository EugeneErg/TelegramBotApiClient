<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Passport;

use DateTimeImmutable;
use EugeneErg\TelegramBotApiClient\Domain\File\FileId;
use EugeneErg\TelegramBotApiClient\Domain\File\FileUniqueId;

/**
 * An encrypted file of a passport element; download it as any other file and decrypt it with the credentials.
 */
final readonly class PassportFile
{
    public function __construct(
        public FileId $id,
        public FileUniqueId $uniqueId,
        public int $size,
        public DateTimeImmutable $uploadedAt,
    ) {}
}
