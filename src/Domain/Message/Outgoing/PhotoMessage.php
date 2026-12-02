<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing;

use EugeneErg\TelegramBotApiClient\Domain\File\FileSource;
use EugeneErg\TelegramBotApiClient\Domain\Text\MessageText;

final readonly class PhotoMessage implements OutgoingContent, AlbumItem
{
    public function __construct(
        public FileSource $photo,
        public ?MessageText $caption = null,
        public bool $hasSpoiler = false,
        public bool $captionAboveMedia = false,
    ) {}
}
