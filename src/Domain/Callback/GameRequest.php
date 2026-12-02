<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Callback;

/**
 * The user pressed a game button; answer with the game URL.
 */
final readonly class GameRequest implements CallbackPayload
{
    public function __construct(public string $gameShortName) {}
}
