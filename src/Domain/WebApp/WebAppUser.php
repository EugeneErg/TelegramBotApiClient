<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\WebApp;

use EugeneErg\TelegramBotApiClient\Domain\Chat\ChatUsername;
use EugeneErg\TelegramBotApiClient\Domain\Shared\Url;
use EugeneErg\TelegramBotApiClient\Domain\User\UserId;

/**
 * A user as a Mini App receives them.
 */
final readonly class WebAppUser
{
    /**
     * @param ?Url $photoUrl only for Mini Apps launched from the attachment menu
     */
    public function __construct(
        public UserId $id,
        public string $firstName,
        public ?string $lastName = null,
        public ?ChatUsername $username = null,
        public ?string $languageCode = null,
        public bool $isBot = false,
        public bool $isPremium = false,
        public bool $addedToAttachmentMenu = false,
        public bool $allowsWriteToPm = false,
        public ?Url $photoUrl = null,
    ) {}
}
