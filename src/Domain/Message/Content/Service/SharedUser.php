<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Message\Content\Service;

use EugeneErg\TelegramBotApiClient\Domain\Chat\ChatUsername;
use EugeneErg\TelegramBotApiClient\Domain\File\PhotoSizes;
use EugeneErg\TelegramBotApiClient\Domain\User\UserId;

/**
 * A user chosen with {@see \EugeneErg\TelegramBotApiClient\Domain\Keyboard\Reply\RequestUsersButton}; the details
 * are present only if the button asked for them.
 */
final readonly class SharedUser
{
    public function __construct(
        public UserId $id,
        public ?string $firstName = null,
        public ?string $lastName = null,
        public ?ChatUsername $username = null,
        public ?PhotoSizes $photo = null,
    ) {}
}
