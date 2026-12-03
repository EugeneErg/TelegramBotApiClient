<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Widget;

use EugeneErg\TelegramBotApiClient\Domain\Message\ChatMessage;
use EugeneErg\TelegramBotApiClient\Domain\Message\InlineMessageId;
use EugeneErg\TelegramBotApiClient\Domain\User\User;

/**
 * A query from a widget; answer within 15 seconds with Bot::answerWidgetQuery().
 * From a forwarded shared widget the message is unknown: $origin and $chatInstance are null.
 */
final readonly class WidgetQuery
{
    /**
     * @param string $data 1-64 bytes from the widget
     * @param ?string $chatType for inline messages: "sender", "private", "group", "supergroup" or "channel"
     */
    public function __construct(
        public WidgetQueryId $id,
        public User $from,
        public WidgetQueryKind $kind,
        public string $data,
        public ChatMessage|InlineMessageId|null $origin = null,
        public ?string $chatInstance = null,
        public ?string $chatType = null,
        public ?WidgetId $widget = null,
    ) {}
}
