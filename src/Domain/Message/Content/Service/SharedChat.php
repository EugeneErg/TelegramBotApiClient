<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Message\Content\Service;

use EugeneErg\TelegramBotApiClient\Domain\Chat\ChatId;
use EugeneErg\TelegramBotApiClient\Domain\Chat\ChatUsername;
use EugeneErg\TelegramBotApiClient\Domain\File\PhotoSizes;

/**
 * A chat chosen with {@see \EugeneErg\TelegramBotApiClient\Domain\Keyboard\Reply\RequestChatButton}; the details
 * are present only if the button asked for them.
 */
final readonly class SharedChat
{
    public function __construct(
        public ChatId $id,
        public ?string $title = null,
        public ?ChatUsername $username = null,
        public ?PhotoSizes $photo = null,
    ) {}
}
