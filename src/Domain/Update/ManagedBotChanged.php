<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Update;

use EugeneErg\TelegramBotApiClient\Domain\User\User;

/**
 * A managed bot was created, or its token or owner changed.
 */
final readonly class ManagedBotChanged implements UpdateEvent
{
    public function __construct(public User $owner, public User $bot) {}
}
