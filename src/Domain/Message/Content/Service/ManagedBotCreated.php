<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Message\Content\Service;

use EugeneErg\TelegramBotApiClient\Domain\User\User;

/**
 * The user created a bot that this bot manages; get its token with $bot->managedBot($created->bot)->token().
 */
final readonly class ManagedBotCreated implements ServiceEvent
{
    public function __construct(public User $bot) {}
}
