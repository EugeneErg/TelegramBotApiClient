<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Message;

use EugeneErg\TelegramBotApiClient\Domain\Chat\Chat;

/**
 * A message that was deleted or is otherwise inaccessible to the bot.
 */
final readonly class InaccessibleMessage implements MaybeInaccessibleMessage
{
    public function __construct(
        public Chat $chat,
        public MessageId $messageId,
    ) {}

    public function chat(): Chat
    {
        return $this->chat;
    }

    public function id(): MessageId
    {
        return $this->messageId;
    }

    public function reference(): ChatMessage
    {
        return new ChatMessage($this->chat->id, $this->messageId);
    }
}
