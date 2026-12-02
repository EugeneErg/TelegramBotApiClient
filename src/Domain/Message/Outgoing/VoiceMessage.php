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
    public ?MessageText $caption;

    public function __construct(
        public FileSource $voice,
        MessageText|string|null $caption = null,
        public ?Duration $duration = null,
    ) {
        $this->caption = $caption === null ? null : MessageText::of($caption);
    }
}
