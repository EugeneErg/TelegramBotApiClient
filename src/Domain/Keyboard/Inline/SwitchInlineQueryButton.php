<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Keyboard\Inline;

use EugeneErg\TelegramBotApiClient\Domain\Keyboard\ButtonStyle;
use EugeneErg\TelegramBotApiClient\Domain\Text\CustomEmojiId;

/**
 * Inserts the bot username and the query into the input field: of a chat the user picks,
 * or of the current chat.
 */
final readonly class SwitchInlineQueryButton extends InlineButton
{
    public function __construct(
        string $text,
        public string $query = '',
        public bool $currentChat = false,
        ?CustomEmojiId $icon = null,
        ?ButtonStyle $style = null,
        bool $disabled = false,
    ) {
        parent::__construct($text, $icon, $style, $disabled);
    }
}
