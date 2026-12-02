<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Message\Sender;

use EugeneErg\TelegramBotApiClient\Domain\User\User;

final readonly class UserSender implements Sender
{
    /**
     * @param ?User $businessBot the bot that actually sent the message on behalf of the business account
     */
    public function __construct(
        public User $user,
        public ?User $businessBot = null,
    ) {}
}
