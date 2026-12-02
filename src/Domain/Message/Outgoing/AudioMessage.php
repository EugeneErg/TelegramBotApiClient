<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing;

use EugeneErg\TelegramBotApiClient\Domain\File\FileSource;
use EugeneErg\TelegramBotApiClient\Domain\File\LocalFile;
use EugeneErg\TelegramBotApiClient\Domain\Shared\Duration;
use EugeneErg\TelegramBotApiClient\Domain\Text\MessageText;

/**
 * Music in .MP3 or .M4A format, shown in the music player.
 */
final readonly class AudioMessage implements OutgoingContent, AlbumItem
{
    public function __construct(
        public FileSource $audio,
        public ?MessageText $caption = null,
        public ?Duration $duration = null,
        public ?string $performer = null,
        public ?string $title = null,
        public ?LocalFile $thumbnail = null,
    ) {}
}
