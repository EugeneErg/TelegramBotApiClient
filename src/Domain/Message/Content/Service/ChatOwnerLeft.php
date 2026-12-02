<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Message\Content\Service;

use EugeneErg\TelegramBotApiClient\Domain\User\User;

/**
 * The owner of the chat left it.
 */
final readonly class ChatOwnerLeft implements ServiceEvent
{
    /**
     * @param ?User $newOwner who became the owner, if anyone
     */
    public function __construct(
        public ?User $newOwner = null,
    ) {}
}
