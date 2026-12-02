<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Chat\Invite;

use DateTimeImmutable;
use InvalidArgumentException;

/**
 * Settings of an additional invite link: who can join by it and until when.
 */
final readonly class NewInviteLink
{
    private function __construct(
        public ?string $name,
        public ?DateTimeImmutable $expiresAt,
        public ?int $memberLimit,
        public bool $requiresApproval,
    ) {
        if ($name !== null && mb_strlen($name) > 32) {
            throw new InvalidArgumentException('Invite link name must be at most 32 characters.');
        }

        if ($memberLimit !== null && ($memberLimit < 1 || $memberLimit > 99999)) {
            throw new InvalidArgumentException('Member limit must be 1-99999.');
        }
    }

    /**
     * Users join right away.
     *
     * @param ?int $memberLimit how many users can join by the link, 1-99999
     */
    public static function direct(?string $name = null, ?DateTimeImmutable $expiresAt = null, ?int $memberLimit = null): self
    {
        return new self($name, $expiresAt, $memberLimit, false);
    }

    /**
     * Users send a join request that administrators or the bot approve; see {@see JoinRequest}.
     */
    public static function requiringApproval(?string $name = null, ?DateTimeImmutable $expiresAt = null): self
    {
        return new self($name, $expiresAt, null, true);
    }
}
