<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Keyboard\Inline;

use EugeneErg\TelegramBotApiClient\Domain\Callback\CallbackData;
use EugeneErg\TelegramBotApiClient\Domain\Keyboard\ButtonStyle;
use EugeneErg\TelegramBotApiClient\Domain\Text\CustomEmojiId;

/**
 * Sends a callback query with the data to the bot.
 */
final readonly class CallbackButton extends InlineButton
{
    public CallbackData $data;

    public function __construct(
        string $text,
        CallbackData|string $data,
        ?CustomEmojiId $icon = null,
        ?ButtonStyle $style = null,
        bool $disabled = false,
    ) {
        $this->data = is_string($data) ? new CallbackData($data) : $data;

        parent::__construct($text, $icon, $style, $disabled);
    }
}
