<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing;

use EugeneErg\TelegramBotApiClient\Domain\File\FileSource;
use EugeneErg\TelegramBotApiClient\Domain\File\LocalFile;
use EugeneErg\TelegramBotApiClient\Domain\Text\MessageText;

final readonly class DocumentMessage implements OutgoingContent, AlbumItem, PollMedia
{
    public ?MessageText $caption;

    /**
     * @param bool $disableContentTypeDetection keep uploaded files as documents even if they look like media
     */
    public function __construct(
        public FileSource $document,
        MessageText|string|null $caption = null,
        public ?LocalFile $thumbnail = null,
        public bool $disableContentTypeDetection = false,
    ) {
        $this->caption = $caption === null ? null : MessageText::of($caption);
    }
}
