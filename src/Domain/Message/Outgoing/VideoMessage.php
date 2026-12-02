<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing;

use EugeneErg\TelegramBotApiClient\Domain\File\FileSource;
use EugeneErg\TelegramBotApiClient\Domain\File\LocalFile;
use EugeneErg\TelegramBotApiClient\Domain\Shared\Duration;
use EugeneErg\TelegramBotApiClient\Domain\Text\MessageText;

final readonly class VideoMessage implements OutgoingContent, AlbumItem, PollMedia, PollChoiceMedia
{
    public ?MessageText $caption;

    /**
     * @param ?LocalFile $thumbnail JPEG up to 200 kB and 320x320; thumbnails can only be uploaded
     * @param ?Duration $startAt start timestamp of the video in the message
     */
    public function __construct(
        public FileSource $video,
        MessageText|string|null $caption = null,
        public ?Duration $duration = null,
        public ?int $width = null,
        public ?int $height = null,
        public ?LocalFile $thumbnail = null,
        public ?FileSource $cover = null,
        public ?Duration $startAt = null,
        public bool $supportsStreaming = false,
        public bool $hasSpoiler = false,
        public bool $captionAboveMedia = false,
    ) {
        $this->caption = $caption === null ? null : MessageText::of($caption);
    }
}
