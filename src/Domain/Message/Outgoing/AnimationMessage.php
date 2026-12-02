<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing;

use EugeneErg\TelegramBotApiClient\Domain\File\FileSource;
use EugeneErg\TelegramBotApiClient\Domain\File\LocalFile;
use EugeneErg\TelegramBotApiClient\Domain\Shared\Duration;
use EugeneErg\TelegramBotApiClient\Domain\Text\MessageText;

/**
 * GIF or H.264/MPEG-4 AVC video without sound.
 */
final readonly class AnimationMessage implements OutgoingContent, PollMedia, PollChoiceMedia
{
    public ?MessageText $caption;

    public function __construct(
        public FileSource $animation,
        MessageText|string|null $caption = null,
        public ?Duration $duration = null,
        public ?int $width = null,
        public ?int $height = null,
        public ?LocalFile $thumbnail = null,
        public bool $hasSpoiler = false,
        public bool $captionAboveMedia = false,
    ) {
        $this->caption = $caption === null ? null : MessageText::of($caption);
    }
}
