<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\File;

use EugeneErg\TelegramBotApiClient\Domain\Shared\Duration;

final readonly class VideoFile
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
    ) {}
}
