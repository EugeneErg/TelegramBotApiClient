<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Message\Content\Service;

use EugeneErg\TelegramBotApiClient\Domain\Chat\ChatId;

/**
 * The group has been migrated to a supergroup; further messages go to the new chat.
 */
final readonly class MigratedToSupergroup implements ServiceEvent
{
    public function __construct(public ChatId $supergroupId) {}
}
