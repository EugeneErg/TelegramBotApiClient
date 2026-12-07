<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Message\Content\Service;

use EugeneErg\TelegramBotApiClient\Domain\Shared\Elements;

/**
 * The user chose users with a request button.
 */
final readonly class UsersShared implements ServiceEvent
{
    /**
     * @param int $requestId identifies the button
     * @param non-empty-list<SharedUser> $users
     */
    public function __construct(
        public int $requestId,
        public array $users,
    ) {
        Elements::check($users, 'Users shared users', SharedUser::class);
    }
}
