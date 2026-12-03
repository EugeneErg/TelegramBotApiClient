<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Chat\Invite;

enum JoinRequestDecision: string
{
    case Approve = 'approve';
    case Decline = 'decline';
    /** leave the decision to other administrators */
    case Queue = 'queue';
}
