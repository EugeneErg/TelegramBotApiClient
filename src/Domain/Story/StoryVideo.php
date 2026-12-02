<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Story;

use EugeneErg\TelegramBotApiClient\Domain\File\LocalFile;
use InvalidArgumentException;

/**
 * A 720x1280 video up to 60 seconds, streamable, H.265, keyframes at least every 2 seconds.
 */
final readonly class StoryVideo implements StoryMedia
{
    /**
     * @param ?float $duration in seconds, 0-60
     * @param ?float $coverAt moment of the frame used as the cover, in seconds
     * @param bool $animation a looped video without sound
     */
    public function __construct(
        public LocalFile $video,
        public ?float $duration = null,
        public ?float $coverAt = null,
        public bool $animation = false,
    ) {
        if ($duration !== null && ($duration < 0 || $duration > 60)) {
            throw new InvalidArgumentException('Story video lasts up to 60 seconds.');
        }
    }
}
