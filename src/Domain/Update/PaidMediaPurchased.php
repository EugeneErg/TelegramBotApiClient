<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Update;

use EugeneErg\TelegramBotApiClient\Domain\User\User;

/**
 * A user bought paid media with a non-empty payload sent by the bot in a non-channel chat.
 */
final readonly class PaidMediaPurchased implements UpdateEvent
{
    public function __construct(
        public User $from,
        public string $payload,
    ) {}
}
