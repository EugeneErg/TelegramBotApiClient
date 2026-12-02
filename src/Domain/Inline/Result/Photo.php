<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Inline\Result;

use EugeneErg\TelegramBotApiClient\Domain\File\FileId;
use EugeneErg\TelegramBotApiClient\Domain\Inline\InlineResultId;
use EugeneErg\TelegramBotApiClient\Domain\Keyboard\Inline\InlineKeyboard;
use EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing\InlineMessageContent;
use EugeneErg\TelegramBotApiClient\Domain\Shared\Url;
use EugeneErg\TelegramBotApiClient\Domain\Text\MessageText;

/**
 * Sends a photo, or the given content instead of it.
 */
final readonly class Photo extends InlineResult
{
    private function __construct(
        InlineResultId|string $id,
        public Url|FileId $photo,
        public ?Url $thumbnail,
        public ?int $width,
        public ?int $height,
        public ?string $title,
        public ?string $description,
        public ?MessageText $caption,
        public bool $captionAboveMedia,
        ?InlineKeyboard $keyboard,
        public ?InlineMessageContent $content,
    ) {
        parent::__construct(InlineResultId::of($id), $keyboard);
    }

    /**
     * @param Url|string $url JPEG up to 5 MB
     */
    public static function fromUrl(
        InlineResultId|string $id,
        Url|string $url,
        Url|string $thumbnail,
        ?int $width = null,
        ?int $height = null,
        ?string $title = null,
        ?string $description = null,
        MessageText|string|null $caption = null,
        bool $captionAboveMedia = false,
        ?InlineKeyboard $keyboard = null,
        ?InlineMessageContent $content = null,
    ): self {
        return new self($id, Media::url($url), Media::url($thumbnail), $width, $height, $title, $description, Media::caption($caption), $captionAboveMedia, $keyboard, $content);
    }

    /**
     * A photo already stored on Telegram servers.
     */
    public static function cached(
        InlineResultId|string $id,
        FileId $photo,
        ?string $title = null,
        ?string $description = null,
        MessageText|string|null $caption = null,
        bool $captionAboveMedia = false,
        ?InlineKeyboard $keyboard = null,
        ?InlineMessageContent $content = null,
    ): self {
        return new self($id, $photo, null, null, null, $title, $description, Media::caption($caption), $captionAboveMedia, $keyboard, $content);
    }
}
