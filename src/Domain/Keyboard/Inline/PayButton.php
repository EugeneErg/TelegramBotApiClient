<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Keyboard\Inline;

/**
 * Pays the invoice of the message. Must be the first button in the first row.
 * "⭐" and "XTR" in the text are replaced with a Telegram Star icon.
 */
final readonly class PayButton extends InlineButton
{
    public function mustBeFirst(): bool
    {
        return true;
    }
}
