<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\File;

/**
 * One of the encodings of a video: download or resend it by its FileInfo.
 */
final readonly class VideoQuality implements TelegramFile
{
    /**
     * @param string $codec e.g. "h264", "h265", "av01"
     */
    public function __construct(public FileInfo $file, public int $width, public int $height, public string $codec) {}

    public function info(): FileInfo
    {
        return $this->file;
    }
}
