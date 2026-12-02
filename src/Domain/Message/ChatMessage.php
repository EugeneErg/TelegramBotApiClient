<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Message;

use EugeneErg\TelegramBotApiClient\Domain\Chat\ChatReference;

/**
 * Address of a message in a chat: what editing, deleting, forwarding and replying need.
 */
final readonly class ChatMessage
{
    public function __construct(
        public ChatReference $chat,
        public MessageId $messageId,
    ) {}
}
