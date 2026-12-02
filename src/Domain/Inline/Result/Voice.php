<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Inline\Result;

use EugeneErg\TelegramBotApiClient\Domain\File\FileId;
use EugeneErg\TelegramBotApiClient\Domain\Inline\InlineResultId;
use EugeneErg\TelegramBotApiClient\Domain\Keyboard\Inline\InlineKeyboard;
use EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing\InlineMessageContent;
use EugeneErg\TelegramBotApiClient\Domain\Shared\Duration;
use EugeneErg\TelegramBotApiClient\Domain\Shared\Url;
use EugeneErg\TelegramBotApiClient\Domain\Text\MessageText;

/**
 * Sends a voice message, or the given content instead of it.
 */
final readonly class Voice extends InlineResult
{
    private function __construct(
        InlineResultId|string $id,
        public Url|FileId $voice,
        public string $title,
        public ?Duration $duration,
        public ?MessageText $caption,
        ?InlineKeyboard $keyboard,
        public ?InlineMessageContent $content,
    ) {
        parent::__construct(InlineResultId::of($id), $keyboard);
    }

    /**
     * @param Url|string $url OGG file encoded with OPUS, or MP3, or M4A
     */
    public static function fromUrl(
        InlineResultId|string $id,
        Url|string $url,
        string $title,
        ?Duration $duration = null,
        MessageText|string|null $caption = null,
        ?InlineKeyboard $keyboard = null,
        ?InlineMessageContent $content = null,
    ): self {
        return new self($id, Media::url($url), $title, $duration, Media::caption($caption), $keyboard, $content);
    }

    /**
     * A voice message already stored on Telegram servers.
     */
    public static function cached(
        InlineResultId|string $id,
        FileId $voice,
        string $title,
        MessageText|string|null $caption = null,
        ?InlineKeyboard $keyboard = null,
        ?InlineMessageContent $content = null,
    ): self {
        return new self($id, $voice, $title, null, Media::caption($caption), $keyboard, $content);
    }
}
