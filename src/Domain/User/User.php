<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\User;

use EugeneErg\TelegramBotApiClient\Domain\Chat\ChatUsername;

final readonly class User
{
    /**
     * @param ?string $languageCode IETF language tag of the user's language
     */
    public function __construct(
        public UserId $id,
        public string $firstName,
        public bool $isBot = false,
        public ?string $lastName = null,
        public ?ChatUsername $username = null,
        public ?string $languageCode = null,
        public bool $isPremium = false,
        public bool $addedToAttachmentMenu = false,
    ) {}

    public function fullName(): string
    {
        return trim($this->firstName . ' ' . ($this->lastName ?? ''));
    }
}
