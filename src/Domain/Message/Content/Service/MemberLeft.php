<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Message\Content\Service;

use EugeneErg\TelegramBotApiClient\Domain\User\User;

/**
 * A member was removed from the group or left it (the bot itself may be the member).
 */
final readonly class MemberLeft implements ServiceEvent
{
    public function __construct(public User $member) {}
}
