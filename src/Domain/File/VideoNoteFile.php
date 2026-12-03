<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\File;

use EugeneErg\TelegramBotApiClient\Domain\Shared\Duration;

/**
 * Rounded square video message.
 */
final readonly class VideoNoteFile implements TelegramFile
{
    /**
     * @param int $length width and height (diameter) of the video
     */
    public function __construct(
        public FileInfo $file,
        public int $length,
        public Duration $duration,
        public ?PhotoSize $thumbnail = null,
    ) {}

    public function info(): FileInfo
    {
        return $this->file;
    }
}
