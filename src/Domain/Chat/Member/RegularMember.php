<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Chat\Member;

use DateTimeImmutable;
use EugeneErg\TelegramBotApiClient\Domain\User\User;

/**
 * A member without special rights or restrictions.
 */
final readonly class RegularMember extends ChatMember
{
    /**
     * @param ?DateTimeImmutable $subscriptionExpiresAt for members who joined by a paid subscription link
     */
    public function __construct(
        User $user,
        public ?string $tag = null,
        public ?DateTimeImmutable $subscriptionExpiresAt = null,
    ) {
        parent::__construct($user);
    }

    public function isPresent(): bool
    {
        return true;
    }
}
