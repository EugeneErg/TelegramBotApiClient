<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\File;

use EugeneErg\TelegramBotApiClient\Domain\Shared\Duration;

final readonly class VoiceFile implements TelegramFile
{
    public function __construct(
        public FileInfo $file,
        public Duration $duration,
        public ?string $mimeType = null,
    ) {}

    public function info(): FileInfo
    {
        return $this->file;
    }
}
