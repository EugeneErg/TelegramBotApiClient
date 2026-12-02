<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Message\Content\Service;

use EugeneErg\TelegramBotApiClient\Domain\User\User;

/**
 * Ownership of the chat was transferred.
 */
final readonly class ChatOwnerChanged implements ServiceEvent
{
    public function __construct(
        public User $newOwner,
    ) {}
}
