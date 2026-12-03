<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing;

use EugeneErg\TelegramBotApiClient\Domain\Message\ChatMessage;
use EugeneErg\TelegramBotApiClient\Domain\Message\Ephemeral\EphemeralMessageId;
use EugeneErg\TelegramBotApiClient\Domain\Message\MessageId;
use EugeneErg\TelegramBotApiClient\Domain\Text\MessageText;

/**
 * The message to reply to: in the same chat ({@see MessageId}), in another chat ({@see ChatMessage})
 * or an incoming ephemeral message in the same chat ({@see EphemeralMessageId}; within 15 seconds, and the reply
 * must be ephemeral too).
 */
final readonly class ReplyTo
{
    public ?MessageText $quote;

    /**
     * @param bool $allowWithoutReply send the message even if the replied message is not found
     * @param ?MessageText $quote part of the replied message to quote; must match it exactly
     * @param ?int $quotePosition position of the quote in the replied message in UTF-16 code units
     */
    public function __construct(
        public MessageId|ChatMessage|EphemeralMessageId $message,
        public bool $allowWithoutReply = false,
        MessageText|string|null $quote = null,
        public ?int $quotePosition = null,
    ) {
        $this->quote = $quote === null ? null : MessageText::of($quote);
    }
}
