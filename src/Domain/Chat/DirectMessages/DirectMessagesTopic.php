<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Chat\DirectMessages;

use EugeneErg\TelegramBotApiClient\Domain\User\User;

/**
 * The conversation with one user in a channel's direct messages chat; reply into it with
 * SendOptions::inDirectMessagesTopic() (Bot::reply() does it for you).
 */
final readonly class DirectMessagesTopic
{
    public function __construct(
        public DirectMessagesTopicId $id,
        public ?User $user = null,
    ) {}
}
