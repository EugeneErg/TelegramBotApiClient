<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Keyboard\Inline;

/**
 * Launches the game of the message. Must be the first button in the first row.
 */
final readonly class GameButton extends InlineButton
{
    public function mustBeFirst(): bool
    {
        return true;
    }
}
