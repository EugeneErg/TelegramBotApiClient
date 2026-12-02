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
 * Sends a video, or the given content instead of it.
 */
final readonly class Video extends InlineResult
{
    /**
     * @param bool $embedded the URL is a page with an embedded player (e.g. YouTube), not an MP4 file
     */
    private function __construct(
        InlineResultId|string $id,
        public Url|FileId $video,
        public bool $embedded,
        public ?Url $thumbnail,
        public string $title,
        public ?string $description,
        public ?int $width,
        public ?int $height,
        public ?Duration $duration,
        public ?MessageText $caption,
        public bool $captionAboveMedia,
        ?InlineKeyboard $keyboard,
        public ?InlineMessageContent $content,
    ) {
        parent::__construct(InlineResultId::of($id), $keyboard);
    }

    /**
     * @param Url|string $url MP4 file
     */
    public static function fromUrl(
        InlineResultId|string $id,
        Url|string $url,
        Url|string $thumbnail,
        string $title,
        ?string $description = null,
        ?int $width = null,
        ?int $height = null,
        ?Duration $duration = null,
        MessageText|string|null $caption = null,
        bool $captionAboveMedia = false,
        ?InlineKeyboard $keyboard = null,
        ?InlineMessageContent $content = null,
    ): self {
        return new self($id, Media::url($url), false, Media::url($thumbnail), $title, $description, $width, $height, $duration, Media::caption($caption), $captionAboveMedia, $keyboard, $content);
    }

    /**
     * A page with an embedded video player (e.g. YouTube). Telegram cannot send such a video itself,
     * so the result sends the given content.
     */
    public static function embedded(
        InlineResultId|string $id,
        Url|string $page,
        Url|string $thumbnail,
        string $title,
        InlineMessageContent $content,
        ?string $description = null,
        ?int $width = null,
        ?int $height = null,
        ?Duration $duration = null,
        ?InlineKeyboard $keyboard = null,
    ): self {
        return new self($id, Media::url($page), true, Media::url($thumbnail), $title, $description, $width, $height, $duration, null, false, $keyboard, $content);
    }

    /**
     * A video already stored on Telegram servers.
     */
    public static function cached(
        InlineResultId|string $id,
        FileId $video,
        string $title,
        ?string $description = null,
        MessageText|string|null $caption = null,
        bool $captionAboveMedia = false,
        ?InlineKeyboard $keyboard = null,
        ?InlineMessageContent $content = null,
    ): self {
        return new self($id, $video, false, null, $title, $description, null, null, null, Media::caption($caption), $captionAboveMedia, $keyboard, $content);
    }
}
