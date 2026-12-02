<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Update;

use EugeneErg\TelegramBotApiClient\Domain\Chat\Member\MembershipChange;

/**
 * A member's status changed (chat_member). The bot must be an administrator and request "chat_member" in allowed updates.
 */
final readonly class MembershipChanged implements UpdateEvent
{
    public function __construct(public MembershipChange $change) {}
}
