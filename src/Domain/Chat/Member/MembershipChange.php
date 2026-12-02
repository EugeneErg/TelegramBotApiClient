<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Chat\Member;

use DateTimeImmutable;
use EugeneErg\TelegramBotApiClient\Domain\Chat\Chat;
use EugeneErg\TelegramBotApiClient\Domain\Chat\Invite\InviteLink;
use EugeneErg\TelegramBotApiClient\Domain\User\User;

/**
 * A member's status changed: joined, left, was promoted, restricted, banned...
 */
final readonly class MembershipChange
{
    /**
     * @param User $by who made the change (the member themselves when joining or leaving)
     * @param ?InviteLink $inviteLink the link used to join, if any
     * @param bool $viaFolderLink joined by a chat folder invite link
     */
    public function __construct(
        public Chat $chat,
        public User $by,
        public DateTimeImmutable $at,
        public ChatMember $old,
        public ChatMember $new,
        public ?InviteLink $inviteLink = null,
        public bool $viaJoinRequest = false,
        public bool $viaFolderLink = false,
    ) {}

    public function joined(): bool
    {
        return !$this->old->isPresent() && $this->new->isPresent();
    }

    public function left(): bool
    {
        return $this->old->isPresent() && !$this->new->isPresent();
    }
}
