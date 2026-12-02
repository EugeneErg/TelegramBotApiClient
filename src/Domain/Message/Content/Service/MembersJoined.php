<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Message\Content\Service;

use EugeneErg\TelegramBotApiClient\Domain\User\User;
use InvalidArgumentException;

/**
 * New members were added to the group or joined it (the bot itself may be among them).
 */
final readonly class MembersJoined implements ServiceEvent
{
    /** @var non-empty-list<User> */
    public array $members;

    public function __construct(User ...$members)
    {
        if ($members === []) {
            throw new InvalidArgumentException('At least one member joins.');
        }

        $this->members = array_values($members);
    }
}
