<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Update;

use EugeneErg\TelegramBotApiClient\Domain\Chat\Boost\ChatBoost;
use EugeneErg\TelegramBotApiClient\Domain\Chat\Chat;

/**
 * A boost was added to or changed in a chat where the bot is an administrator.
 */
final readonly class ChatBoosted implements UpdateEvent
{
    public function __construct(
        public Chat $chat,
        public ChatBoost $boost,
    ) {}
}
