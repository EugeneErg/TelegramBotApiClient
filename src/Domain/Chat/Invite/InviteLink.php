<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Chat\Invite;

use DateTimeImmutable;
use EugeneErg\TelegramBotApiClient\Domain\User\User;
use Stringable;

final readonly class InviteLink implements Stringable
{
    /**
     * @param string $link links created by other administrators come with the end replaced by "…"
     * @param bool $createsJoinRequest users joining by the link must be approved by administrators
     * @param ?int $pendingJoinRequests requests waiting for approval
     */
    public function __construct(
        public string $link,
        public User $creator,
        public bool $createsJoinRequest,
        public bool $isPrimary,
        public bool $isRevoked,
        public ?string $name = null,
        public ?DateTimeImmutable $expiresAt = null,
        public ?int $memberLimit = null,
        public ?int $pendingJoinRequests = null,
        public ?InviteSubscription $subscription = null,
    ) {}

    public function __toString(): string
    {
        return $this->link;
    }
}
