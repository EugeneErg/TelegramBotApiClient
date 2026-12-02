<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Business;

use DateTimeImmutable;
use EugeneErg\TelegramBotApiClient\Domain\Chat\ChatId;
use EugeneErg\TelegramBotApiClient\Domain\Message\BusinessConnectionId;
use EugeneErg\TelegramBotApiClient\Domain\User\User;

/**
 * The bot is connected to a business account and acts on its behalf.
 */
final readonly class BusinessConnection
{
    /**
     * @param User $user the owner of the business account
     * @param ChatId $userChat the private chat with the owner
     * @param bool $enabled false when the connection was disabled or deleted
     */
    public function __construct(
        public BusinessConnectionId $id,
        public User $user,
        public ChatId $userChat,
        public DateTimeImmutable $at,
        public BusinessRights $rights,
        public bool $enabled,
    ) {}

    public function allows(BusinessRight $right): bool
    {
        return $this->enabled && $this->rights->allows($right);
    }
}
