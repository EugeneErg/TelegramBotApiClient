<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing;

use EugeneErg\TelegramBotApiClient\Domain\File\FileSource;
use EugeneErg\TelegramBotApiClient\Domain\Text\MessageText;

/**
 * A live photo: a video of up to 10 seconds and 10 MB together with its static photo.
 */
final readonly class LivePhotoMessage implements OutgoingContent, AlbumItem, PollMedia, PollChoiceMedia
{
    public ?MessageText $caption;

    public function __construct(
        public FileSource $video,
        public FileSource $photo,
        MessageText|string|null $caption = null,
        public bool $hasSpoiler = false,
        public bool $captionAboveMedia = false,
    ) {
        $this->caption = $caption === null ? null : MessageText::of($caption);
    }
}
