<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Chat\Member;

/**
 * Not a member: left or was removed without a ban.
 */
final readonly class LeftMember extends ChatMember
{
    public function isPresent(): bool
    {
        return false;
    }
}
