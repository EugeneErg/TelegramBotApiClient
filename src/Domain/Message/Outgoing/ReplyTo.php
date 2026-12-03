<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing;

use EugeneErg\TelegramBotApiClient\Domain\Message\ChatMessage;
use EugeneErg\TelegramBotApiClient\Domain\Message\Content\ChecklistTaskId;
use EugeneErg\TelegramBotApiClient\Domain\Message\Ephemeral\EphemeralMessageId;
use EugeneErg\TelegramBotApiClient\Domain\Message\MessageId;
use EugeneErg\TelegramBotApiClient\Domain\Message\Rich\Text\RichText;
use EugeneErg\TelegramBotApiClient\Domain\Poll\PollOptionId;
use EugeneErg\TelegramBotApiClient\Domain\Text\MessageText;
use InvalidArgumentException;

/**
 * The message to reply to: in the same chat ({@see MessageId}), in another chat ({@see ChatMessage})
 * or an incoming ephemeral message in the same chat ({@see EphemeralMessageId}; within 15 seconds, and the reply
 * must be ephemeral too).
 */
final readonly class ReplyTo
{
    public MessageText|RichText|null $quote;

    /**
     * @param bool $allowWithoutReply send the message even if the replied message is not found
     * @param MessageText|RichText|string|null $quote part of the replied message to quote; must match it exactly.
     *                                                Use RichText when quoting a rich message
     * @param ?int $quotePosition position of the quote in the replied message in UTF-16 code units
     * @param ?ChecklistTaskId $checklistTask a task of the replied checklist
     * @param ?PollOptionId $pollOption an option of the replied poll
     */
    public function __construct(
        public MessageId|ChatMessage|EphemeralMessageId $message,
        public bool $allowWithoutReply = false,
        MessageText|RichText|string|null $quote = null,
        public ?int $quotePosition = null,
        public ?ChecklistTaskId $checklistTask = null,
        public ?PollOptionId $pollOption = null,
    ) {
        if ($checklistTask !== null && $pollOption !== null) {
            throw new InvalidArgumentException('A reply can point to a checklist task or a poll option, not both.');
        }

        $this->quote = $quote === null || $quote instanceof RichText ? $quote : MessageText::of($quote);
    }
}
