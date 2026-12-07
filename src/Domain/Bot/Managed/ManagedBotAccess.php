<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Bot\Managed;

use EugeneErg\TelegramBotApiClient\Domain\Shared\Elements;
use EugeneErg\TelegramBotApiClient\Domain\User\User;

/**
 * Who can use a managed bot: everyone, or only its owner and up to 10 more users.
 */
final readonly class ManagedBotAccess
{
    /**
     * @param list<User> $users who can use a restricted bot besides its owner
     */
    public function __construct(public bool $restricted, public array $users = [])
    {
        Elements::check($users, 'Managed bot access users', User::class);
    }
}
