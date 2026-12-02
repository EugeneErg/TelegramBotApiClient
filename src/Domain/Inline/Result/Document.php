<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Inline\Result;

use EugeneErg\TelegramBotApiClient\Domain\File\FileId;
use EugeneErg\TelegramBotApiClient\Domain\Inline\InlineResultId;
use EugeneErg\TelegramBotApiClient\Domain\Inline\Thumbnail;
use EugeneErg\TelegramBotApiClient\Domain\Keyboard\Inline\InlineKeyboard;
use EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing\InlineMessageContent;
use EugeneErg\TelegramBotApiClient\Domain\Shared\Url;
use EugeneErg\TelegramBotApiClient\Domain\Text\MessageText;

/**
 * Sends a file, or the given content instead of it.
 */
final readonly class Document extends InlineResult
{
    private function __construct(
        InlineResultId|string $id,
        public Url|FileId $document,
        public ?DocumentFormat $format,
        public string $title,
        public ?string $description,
        public ?Thumbnail $thumbnail,
        public ?MessageText $caption,
        ?InlineKeyboard $keyboard,
        public ?InlineMessageContent $content,
    ) {
        parent::__construct(InlineResultId::of($id), $keyboard);
    }

    /**
     * By URL Telegram sends only PDF and ZIP files; send other files by {@see cached()}.
     */
    public static function fromUrl(
        InlineResultId|string $id,
        Url|string $url,
        DocumentFormat $format,
        string $title,
        ?string $description = null,
        Thumbnail|Url|string|null $thumbnail = null,
        MessageText|string|null $caption = null,
        ?InlineKeyboard $keyboard = null,
        ?InlineMessageContent $content = null,
    ): self {
        return new self($id, Media::url($url), $format, $title, $description, $thumbnail === null ? null : Thumbnail::of($thumbnail), Media::caption($caption), $keyboard, $content);
    }

    /**
     * A file already stored on Telegram servers.
     */
    public static function cached(
        InlineResultId|string $id,
        FileId $document,
        string $title,
        ?string $description = null,
        MessageText|string|null $caption = null,
        ?InlineKeyboard $keyboard = null,
        ?InlineMessageContent $content = null,
    ): self {
        return new self($id, $document, null, $title, $description, null, Media::caption($caption), $keyboard, $content);
    }
}
