<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\File;

use EugeneErg\TelegramBotApiClient\Domain\Shared\Duration;
use EugeneErg\TelegramBotApiClient\Domain\Shared\Elements;

final readonly class VideoFile implements TelegramFile
{
    /**
     * @param list<VideoQuality> $qualities other encodings of the video
     */
    public function __construct(
        public MediaFile $file,
        public int $width,
        public int $height,
        public Duration $duration,
        public ?PhotoSize $thumbnail = null,
        public ?PhotoSizes $cover = null,
        public ?Duration $startTimestamp = null,
        public array $qualities = [],
    ) {
        Elements::check($qualities, 'Video file qualities', VideoQuality::class);
    }

    public function info(): FileInfo
    {
        return $this->file->file;
    }
}
