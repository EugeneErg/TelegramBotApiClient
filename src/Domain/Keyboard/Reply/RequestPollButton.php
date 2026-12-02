<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Keyboard\Reply;

use EugeneErg\TelegramBotApiClient\Domain\Keyboard\ButtonStyle;
use EugeneErg\TelegramBotApiClient\Domain\Text\CustomEmojiId;

/**
 * Asks the user to create a poll and send it to the bot. Private chats only.
 */
final readonly class RequestPollButton extends KeyboardButton
{
    /**
     * @param ?PollKind $kind restricts the kind of the poll; any kind by default
     */
    public function __construct(
        string $text,
        public ?PollKind $kind = null,
        ?CustomEmojiId $icon = null,
        ?ButtonStyle $style = null,
    ) {
        parent::__construct($text, $icon, $style);
    }
}
