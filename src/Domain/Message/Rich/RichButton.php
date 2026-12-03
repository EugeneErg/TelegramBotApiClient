<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Message\Rich;

use EugeneErg\TelegramBotApiClient\Domain\Keyboard\Inline\InlineButton;
use EugeneErg\TelegramBotApiClient\Domain\Message\Rich\Text\RichText;

/**
 * A button in a rich message. What it does is described by an inline keyboard button
 * (URL, callback, web app, inline query, copy text…) whose text is the plain text of $text;
 * a null action is a disabled button that does nothing.
 */
final readonly class RichButton
{
    public function __construct(
        public RichText $text,
        public ?InlineButton $action,
        public ?RichButtonStyle $style = null,
    ) {}

    public function isDisabled(): bool
    {
        return $this->action === null;
    }
}
