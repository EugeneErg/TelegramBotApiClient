<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Message;

use EugeneErg\TelegramBotApiClient\Domain\Message\Content\ChecklistTaskId;
use EugeneErg\TelegramBotApiClient\Domain\Poll\PollOptionId;
use EugeneErg\TelegramBotApiClient\Domain\Story\Story;

/**
 * What a message replies to: a message in the same chat (absent if it was deleted), one in another chat
 * or topic, or a story; optionally a quote, a checklist task or a poll option of it.
 */
final readonly class Reply
{
    public function __construct(
        public ?Message $message,
        public ?Quote $quote = null,
        public ?ExternalReply $external = null,
        public ?Story $story = null,
        public ?ChecklistTaskId $checklistTask = null,
        public ?PollOptionId $pollOption = null,
    ) {}
}
