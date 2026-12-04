<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Keyboard\Inline;

use EugeneErg\TelegramBotApiClient\Domain\Keyboard\ButtonStyle;
use EugeneErg\TelegramBotApiClient\Domain\Text\CustomEmojiId;
use InvalidArgumentException;

/**
 * A button of an inline keyboard. Each kind of button does exactly one thing.
 *
 * @phpstan-sealed CallbackButton|ChosenChatInlineQueryButton|CopyTextButton|GameButton|LoginButton|PayButton|SwitchInlineQueryButton|UnsupportedButton|UrlButton|WebAppButton
 */
abstract readonly class InlineButton
{
    /**
     * @param ?CustomEmojiId $icon custom emoji shown before the text
     * @param bool $disabled the button is shown but does nothing
     */
    public function __construct(
        public string $text,
        public ?CustomEmojiId $icon = null,
        public ?ButtonStyle $style = null,
        public bool $disabled = false,
    ) {
        if ($text === '') {
            throw new InvalidArgumentException('Button text must not be empty.');
        }
    }

    /**
     * Whether Telegram requires the button to be the first one in the first row.
     */
    public function mustBeFirst(): bool
    {
        return false;
    }
}
