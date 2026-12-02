<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Chat\Boost;

use EugeneErg\TelegramBotApiClient\Domain\User\User;

/**
 * A Telegram Premium user boosted the chat.
 */
final readonly class PremiumBoost implements BoostSource
{
    public function __construct(public User $user) {}
}
