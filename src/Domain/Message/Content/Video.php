<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Message\Content;

use EugeneErg\TelegramBotApiClient\Domain\File\VideoFile;
use EugeneErg\TelegramBotApiClient\Domain\Text\FormattedText;

final readonly class Video implements MessageContent, Media
{
    public function __construct(
        public VideoFile $video,
        public ?FormattedText $caption = null,
        public bool $hasSpoiler = false,
        public bool $captionAboveMedia = false,
    ) {}
}
