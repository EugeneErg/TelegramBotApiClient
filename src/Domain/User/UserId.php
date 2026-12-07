<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\User;

use EugeneErg\TelegramBotApiClient\Domain\Shared\IntIdentifier;

/**
 * Unique identifier of a user or a bot.
 */
final readonly class UserId extends IntIdentifier
{
    /**
     * The id of a user given in any of the forms the API accepts.
     */
    public static function of(User|self|int $user): self
    {
        return match (true) {
            $user instanceof User => $user->id,
            $user instanceof self => $user,
            default => new self($user),
        };
    }
}
