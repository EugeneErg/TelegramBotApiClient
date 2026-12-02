<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Message\Content;

use EugeneErg\TelegramBotApiClient\Domain\File\PhotoSizes;
use EugeneErg\TelegramBotApiClient\Domain\Text\FormattedText;

final readonly class Photo implements MessageContent, Media
{
    public function __construct(
        public PhotoSizes $sizes,
        public ?FormattedText $caption = null,
        public bool $hasSpoiler = false,
        public bool $captionAboveMedia = false,
    ) {}
}
