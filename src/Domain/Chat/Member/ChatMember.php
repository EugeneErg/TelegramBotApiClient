<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Chat\Member;

use EugeneErg\TelegramBotApiClient\Domain\User\User;

/**
 * A user's status in a chat: {@see Owner}, {@see Administrator}, {@see RegularMember},
 * {@see RestrictedMember}, {@see LeftMember} or {@see BannedMember}.
 *
 * @phpstan-sealed Administrator|BannedMember|LeftMember|Owner|RegularMember|RestrictedMember
 */
abstract readonly class ChatMember
{
    public function __construct(public User $user) {}

    /**
     * Whether the user is currently in the chat.
     */
    abstract public function isPresent(): bool;
}
