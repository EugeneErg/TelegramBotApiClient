<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Update;

use EugeneErg\TelegramBotApiClient\Domain\Chat\Boost\BoostRemoval;

/**
 * A boost was removed from a chat where the bot is an administrator.
 */
final readonly class ChatBoostRemoved implements UpdateEvent
{
    public function __construct(public BoostRemoval $removal) {}
}
