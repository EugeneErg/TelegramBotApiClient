<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Update;

use EugeneErg\TelegramBotApiClient\Domain\Chat\Member\MembershipChange;

/**
 * The bot was added, removed, promoted, restricted or blocked by a user (my_chat_member).
 */
final readonly class BotMembershipChanged implements UpdateEvent
{
    public function __construct(public MembershipChange $change) {}
}
