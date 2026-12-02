<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing;

use EugeneErg\TelegramBotApiClient\Domain\Message\LinkPreviewOptions;
use EugeneErg\TelegramBotApiClient\Domain\Text\MessageText;

final readonly class TextMessage implements OutgoingContent
{
    public function __construct(
        public MessageText $text,
        public ?LinkPreviewOptions $linkPreview = null,
    ) {}

    public static function plain(string $text): self
    {
        return new self(MessageText::plain($text));
    }

    public static function html(string $html): self
    {
        return new self(MessageText::html($html));
    }
}
