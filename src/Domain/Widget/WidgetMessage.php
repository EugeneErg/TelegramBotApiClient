<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Widget;

use EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing\InlineMessageContent;
use EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing\OutgoingContent;
use EugeneErg\TelegramBotApiClient\Domain\Text\MessageText;
use InvalidArgumentException;

/**
 * A message with an HTML widget. In production widgets go only to private chats and are always protected.
 *
 *     $bot->send(new WidgetMessage('<button onclick="…">Нажми</button>', height: 120, allowQueries: true), $user);
 */
final readonly class WidgetMessage implements OutgoingContent, InlineMessageContent
{
    public string $html;

    public ?string $publicData;

    public ?string $chatData;

    public ?MessageText $caption;

    /**
     * @param string $html 1-32768 bytes, at most 4096 bytes after zlib compression
     * @param ?int $width logical pixels (clamped by the app to 200..bubble width); null fills the bubble
     * @param ?int $height logical pixels (clamped to 50-600); null for a flexible height
     * @param ?string $publicData up to 1024 bytes, the same in every message of a shared widget
     * @param ?string $chatData up to 1024 bytes, specific to this message
     * @param bool $allowQueries let the widget send queries to the bot (WidgetQueryReceived)
     * @param bool $shared create a shared widget that can be sent again by its WidgetId
     */
    public function __construct(
        string $html,
        public ?int $width = null,
        public ?int $height = null,
        ?string $publicData = null,
        ?string $chatData = null,
        MessageText|string|null $caption = null,
        public bool $captionAboveMedia = false,
        public bool $allowQueries = false,
        public bool $shared = false,
    ) {
        if (($width !== null && $width <= 0) || ($height !== null && $height <= 0)) {
            throw new InvalidArgumentException('Widget width and height must be positive.');
        }

        $this->html = WidgetData::html($html);
        $this->publicData = WidgetData::check($publicData, 'Widget public data');
        $this->chatData = WidgetData::check($chatData, 'Widget chat data');
        $this->caption = $caption === null ? null : MessageText::of($caption);
    }
}
