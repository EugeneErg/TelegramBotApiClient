<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing;

use EugeneErg\TelegramBotApiClient\Domain\Inline\InlineMessageContent;
use EugeneErg\TelegramBotApiClient\Domain\Message\LinkPreviewOptions;
use EugeneErg\TelegramBotApiClient\Domain\Text\MessageText;

final readonly class TextMessage implements InlineMessageContent, OutgoingContent
{
    public MessageText $text;

    public function __construct(
        MessageText|string $text,
        public ?LinkPreviewOptions $linkPreview = null,
    ) {
        $this->text = MessageText::of($text);
    }

    public static function plain(string $text): self
    {
        return new self(MessageText::plain($text));
    }

    public static function html(string $html): self
    {
        return new self(MessageText::html($html));
    }
}
