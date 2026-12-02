<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Message\Content\Service;

use EugeneErg\TelegramBotApiClient\Domain\Chat\ChatId;

/**
 * The supergroup has been created from a group.
 */
final readonly class MigratedFromGroup implements ServiceEvent
{
    public function __construct(public ChatId $groupId) {}
}
