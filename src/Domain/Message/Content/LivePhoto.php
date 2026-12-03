<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Message\Content;

use EugeneErg\TelegramBotApiClient\Domain\File\LivePhotoFile;
use EugeneErg\TelegramBotApiClient\Domain\Text\FormattedText;

final readonly class LivePhoto implements MessageContent, Media
{
    public function __construct(
        public LivePhotoFile $livePhoto,
        public ?FormattedText $caption = null,
        public bool $hasSpoiler = false,
        public bool $captionAboveMedia = false,
    ) {}
}
