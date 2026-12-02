<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing;

use InvalidArgumentException;

/**
 * Sends a game registered in @BotFather. Its keyboard, if any, must be inline with a game button first;
 * without a keyboard Telegram adds a "Play" button.
 */
final readonly class GameMessage implements OutgoingContent
{
    public function __construct(public string $shortName)
    {
        if ($shortName === '') {
            throw new InvalidArgumentException('Game short name must not be empty.');
        }
    }
}
