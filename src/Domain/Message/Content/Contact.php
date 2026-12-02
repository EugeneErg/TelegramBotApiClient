<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Message\Content;

use EugeneErg\TelegramBotApiClient\Domain\User\UserId;

final readonly class Contact implements MessageContent
{
    /**
     * @param ?UserId $userId set if the contact is a Telegram user known to the bot
     * @param ?string $vcard additional data in the vCard format
     */
    public function __construct(
        public string $phoneNumber,
        public string $firstName,
        public ?string $lastName = null,
        public ?UserId $userId = null,
        public ?string $vcard = null,
    ) {}
}
