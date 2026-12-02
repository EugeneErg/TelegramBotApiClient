<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Message\Content;

use EugeneErg\TelegramBotApiClient\Domain\File\AnimationFile;
use EugeneErg\TelegramBotApiClient\Domain\Text\FormattedText;

final readonly class Animation implements MessageContent, Media
{
    public function __construct(
        public AnimationFile $animation,
        public ?FormattedText $caption = null,
        public bool $hasSpoiler = false,
        public bool $captionAboveMedia = false,
    ) {}
}
