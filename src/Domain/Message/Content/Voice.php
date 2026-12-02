<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Message\Content;

use EugeneErg\TelegramBotApiClient\Domain\File\VoiceFile;
use EugeneErg\TelegramBotApiClient\Domain\Text\FormattedText;

final readonly class Voice implements MessageContent
{
    public function __construct(
        public VoiceFile $voice,
        public ?FormattedText $caption = null,
    ) {}
}
