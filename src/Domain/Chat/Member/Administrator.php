<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Chat\Member;

use EugeneErg\TelegramBotApiClient\Domain\User\User;

final readonly class Administrator extends ChatMember
{
    /**
     * @param bool $canBeEdited the bot can change the rights of this administrator
     */
    public function __construct(
        User $user,
        public AdministratorRights $rights,
        public bool $canBeEdited = false,
        public ?string $customTitle = null,
    ) {
        parent::__construct($user);
    }

    public function isPresent(): bool
    {
        return true;
    }
}
