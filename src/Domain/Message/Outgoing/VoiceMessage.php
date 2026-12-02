<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing;

use EugeneErg\TelegramBotApiClient\Domain\File\FileSource;
use EugeneErg\TelegramBotApiClient\Domain\Shared\Duration;
use EugeneErg\TelegramBotApiClient\Domain\Text\MessageText;

/**
 * Voice message: .OGG with OPUS, .MP3 or .M4A.
 */
final readonly class VoiceMessage implements OutgoingContent
{
    public function __construct(
        public FileSource $voice,
        public ?MessageText $caption = null,
        public ?Duration $duration = null,
    ) {}
}
