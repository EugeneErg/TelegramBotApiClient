<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Keyboard\Inline;

use EugeneErg\TelegramBotApiClient\Domain\Keyboard\ButtonStyle;
use EugeneErg\TelegramBotApiClient\Domain\Text\CustomEmojiId;

/**
 * Lets the user pick a chat of the allowed kinds and inserts the bot username and the query there.
 */
final readonly class ChosenChatInlineQueryButton extends InlineButton
{
    public function __construct(
        string $text,
        public string $query = '',
        public bool $allowUsers = false,
        public bool $allowBots = false,
        public bool $allowGroups = false,
        public bool $allowChannels = false,
        ?CustomEmojiId $icon = null,
        ?ButtonStyle $style = null,
        bool $disabled = false,
    ) {
        parent::__construct($text, $icon, $style, $disabled);
    }
}
