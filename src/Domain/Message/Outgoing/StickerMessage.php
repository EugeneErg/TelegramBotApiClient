<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing;

use EugeneErg\TelegramBotApiClient\Domain\File\FileSource;

final readonly class StickerMessage implements OutgoingContent, PollChoiceMedia
{
    /**
     * @param ?string $emoji emoji associated with a just uploaded sticker
     */
    public function __construct(
        public FileSource $sticker,
        public ?string $emoji = null,
    ) {}
}
