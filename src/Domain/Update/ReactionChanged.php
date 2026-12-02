<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Update;

use EugeneErg\TelegramBotApiClient\Domain\Message\Reaction\ReactionChange;

/**
 * A user changed their reactions. The bot must be an administrator and request "message_reaction" in allowed updates;
 * reactions of bots are not reported.
 */
final readonly class ReactionChanged implements UpdateEvent
{
    public function __construct(public ReactionChange $change) {}
}
