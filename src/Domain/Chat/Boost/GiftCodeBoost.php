<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Chat\Boost;

use EugeneErg\TelegramBotApiClient\Domain\User\User;

/**
 * The chat created a Telegram Premium gift code; boosts the chat 4 times for the subscription period.
 */
final readonly class GiftCodeBoost implements BoostSource
{
    public function __construct(public User $user) {}
}
