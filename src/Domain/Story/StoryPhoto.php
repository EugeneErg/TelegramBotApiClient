<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Story;

use EugeneErg\TelegramBotApiClient\Domain\File\LocalFile;

/**
 * A 1080x1920 photo.
 */
final readonly class StoryPhoto implements StoryMedia
{
    public function __construct(public LocalFile $photo) {}
}
