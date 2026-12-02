<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Chat\Member;

use DateTimeImmutable;
use EugeneErg\TelegramBotApiClient\Domain\User\User;

/**
 * Banned: cannot return to the chat or view its messages.
 */
final readonly class BannedMember extends ChatMember
{
    /**
     * @param ?DateTimeImmutable $until null when banned forever
     */
    public function __construct(
        User $user,
        public ?DateTimeImmutable $until = null,
    ) {
        parent::__construct($user);
    }

    public function isPresent(): bool
    {
        return false;
    }
}
