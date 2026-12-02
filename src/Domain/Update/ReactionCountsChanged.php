<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Update;

use EugeneErg\TelegramBotApiClient\Domain\Message\Reaction\ReactionCounts;

/**
 * Anonymous reactions to a message changed. The bot must be an administrator and request
 * "message_reaction_count" in allowed updates.
 */
final readonly class ReactionCountsChanged implements UpdateEvent
{
    public function __construct(public ReactionCounts $counts) {}
}
