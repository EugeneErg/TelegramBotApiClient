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
 * Sends an MP3 file shown in the music player, or the given content instead of it.
 */
final readonly class Audio extends InlineResult
{
    private function __construct(
        InlineResultId|string $id,
        public Url|FileId $audio,
        public ?string $title,
        public ?string $performer,
        public ?Duration $duration,
        public ?MessageText $caption,
        ?InlineKeyboard $keyboard,
        public ?InlineMessageContent $content,
    ) {
        parent::__construct(InlineResultId::of($id), $keyboard);
    }

    /**
     * @param Url|string $url MP3 file
     */
    public static function fromUrl(
        InlineResultId|string $id,
        Url|string $url,
        string $title,
        ?string $performer = null,
        ?Duration $duration = null,
        MessageText|string|null $caption = null,
        ?InlineKeyboard $keyboard = null,
        ?InlineMessageContent $content = null,
    ): self {
        return new self($id, Media::url($url), $title, $performer, $duration, Media::caption($caption), $keyboard, $content);
    }

    /**
     * An audio already stored on Telegram servers; its title and performer are taken from the file.
     */
    public static function cached(
        InlineResultId|string $id,
        FileId $audio,
        MessageText|string|null $caption = null,
        ?InlineKeyboard $keyboard = null,
        ?InlineMessageContent $content = null,
    ): self {
        return new self($id, $audio, null, null, null, Media::caption($caption), $keyboard, $content);
    }
}
