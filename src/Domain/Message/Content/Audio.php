<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Message\Content;

use EugeneErg\TelegramBotApiClient\Domain\File\AudioFile;
use EugeneErg\TelegramBotApiClient\Domain\Text\FormattedText;

final readonly class Audio implements MessageContent, Media
{
    public function __construct(
        public AudioFile $audio,
        public ?FormattedText $caption = null,
    ) {}
}
