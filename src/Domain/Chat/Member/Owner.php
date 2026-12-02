<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Chat\Member;

use EugeneErg\TelegramBotApiClient\Domain\User\User;

final readonly class Owner extends ChatMember
{
    public function __construct(
        User $user,
        public bool $isAnonymous = false,
        public ?string $customTitle = null,
    ) {
        parent::__construct($user);
    }

    public function isPresent(): bool
    {
        return true;
    }
}
