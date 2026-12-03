<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\File;

use EugeneErg\TelegramBotApiClient\Domain\Shared\Duration;

/**
 * Music file, treated by Telegram clients as a track.
 */
final readonly class AudioFile implements TelegramFile
{
    public function __construct(
        public MediaFile $file,
        public Duration $duration,
        public ?string $performer = null,
        public ?string $title = null,
        public ?PhotoSize $thumbnail = null,
    ) {}

    public function info(): FileInfo
    {
        return $this->file->file;
    }
}
