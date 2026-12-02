<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing;

use EugeneErg\TelegramBotApiClient\Domain\File\FileId;
use EugeneErg\TelegramBotApiClient\Domain\File\LocalFile;
use EugeneErg\TelegramBotApiClient\Domain\Shared\Duration;

/**
 * Rounded square video. Telegram cannot download video notes by URL, hence no RemoteFile.
 */
final readonly class VideoNoteMessage implements OutgoingContent
{
    /**
     * @param ?int $length video width and height, i.e. diameter of the video message
     */
    public function __construct(
        public FileId|LocalFile $videoNote,
        public ?Duration $duration = null,
        public ?int $length = null,
        public ?LocalFile $thumbnail = null,
    ) {}
}
