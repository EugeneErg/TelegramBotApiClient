<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Keyboard\Inline;

use EugeneErg\TelegramBotApiClient\Domain\Keyboard\ButtonStyle;
use EugeneErg\TelegramBotApiClient\Domain\Text\CustomEmojiId;
use InvalidArgumentException;

/**
 * Copies the text to the clipboard.
 */
final readonly class CopyTextButton extends InlineButton
{
    public function __construct(
        string $text,
        public string $textToCopy,
        ?CustomEmojiId $icon = null,
        ?ButtonStyle $style = null,
        bool $disabled = false,
    ) {
        $length = mb_strlen($textToCopy, 'UTF-8');

        if ($length < 1 || $length > 256) {
            throw new InvalidArgumentException('Text to copy must be 1-256 characters long.');
        }

        parent::__construct($text, $icon, $style, $disabled);
    }
}
