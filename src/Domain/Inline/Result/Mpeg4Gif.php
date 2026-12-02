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
 * Sends an animation (H.264/MPEG-4 AVC video without sound), or the given content instead of it.
 */
final readonly class Mpeg4Gif extends InlineResult
{
    private function __construct(
        InlineResultId|string $id,
        public Url|FileId $animation,
        public ?Url $thumbnail,
        public ?AnimationThumbnailFormat $thumbnailFormat,
        public ?int $width,
        public ?int $height,
        public ?Duration $duration,
        public ?string $title,
        public ?MessageText $caption,
        public bool $captionAboveMedia,
        ?InlineKeyboard $keyboard,
        public ?InlineMessageContent $content,
    ) {
        parent::__construct(InlineResultId::of($id), $keyboard);
    }

    /**
     * @param Url|string $url MP4 up to 1 MB
     * @param ?AnimationThumbnailFormat $thumbnailFormat JPEG by default
     */
    public static function fromUrl(
        InlineResultId|string $id,
        Url|string $url,
        Url|string $thumbnail,
        ?AnimationThumbnailFormat $thumbnailFormat = null,
        ?int $width = null,
        ?int $height = null,
        ?Duration $duration = null,
        ?string $title = null,
        MessageText|string|null $caption = null,
        bool $captionAboveMedia = false,
        ?InlineKeyboard $keyboard = null,
        ?InlineMessageContent $content = null,
    ): self {
        return new self($id, Media::url($url), Media::url($thumbnail), $thumbnailFormat, $width, $height, $duration, $title, Media::caption($caption), $captionAboveMedia, $keyboard, $content);
    }

    /**
     * An animation already stored on Telegram servers.
     */
    public static function cached(
        InlineResultId|string $id,
        FileId $animation,
        ?string $title = null,
        MessageText|string|null $caption = null,
        bool $captionAboveMedia = false,
        ?InlineKeyboard $keyboard = null,
        ?InlineMessageContent $content = null,
    ): self {
        return new self($id, $animation, null, null, null, null, null, $title, Media::caption($caption), $captionAboveMedia, $keyboard, $content);
    }
}
