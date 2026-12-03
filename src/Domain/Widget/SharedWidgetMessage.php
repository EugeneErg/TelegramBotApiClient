<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Widget;

use EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing\InlineMessageContent;
use EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing\OutgoingContent;
use EugeneErg\TelegramBotApiClient\Domain\Text\MessageText;

/**
 * A shared widget the bot created earlier, sent again; its public data is common to all its messages.
 */
final readonly class SharedWidgetMessage implements OutgoingContent, InlineMessageContent
{
    public ?string $chatData;

    public ?MessageText $caption;

    /**
     * @param ?string $chatData up to 1024 bytes, specific to this message
     */
    public function __construct(
        public WidgetId $widget,
        ?string $chatData = null,
        MessageText|string|null $caption = null,
        public bool $captionAboveMedia = false,
    ) {
        $this->chatData = WidgetData::check($chatData, 'Widget chat data');
        $this->caption = $caption === null ? null : MessageText::of($caption);
    }
}
