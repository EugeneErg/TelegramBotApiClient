<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Message\Content\Service;

use EugeneErg\TelegramBotApiClient\Domain\User\User;

/**
 * Users were invited to a video chat.
 */
final readonly class VideoChatParticipantsInvited implements ServiceEvent
{
    /**
     * @param list<User> $users
     */
    public function __construct(
        public array $users,
    ) {}
}
