<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Chat\Member;

use DateTimeImmutable;
use EugeneErg\TelegramBotApiClient\Domain\User\User;

/**
 * A user under restrictions; supergroups only. The restrictions remain even after the user leaves.
 */
final readonly class RestrictedMember extends ChatMember
{
    /**
     * @param ?DateTimeImmutable $until null when restricted forever
     */
    public function __construct(
        User $user,
        public ChatPermissions $permissions,
        public bool $isMember,
        public ?DateTimeImmutable $until = null,
        public ?string $tag = null,
    ) {
        parent::__construct($user);
    }

    public function isPresent(): bool
    {
        return $this->isMember;
    }
}
