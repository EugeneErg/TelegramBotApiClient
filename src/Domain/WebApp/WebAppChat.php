<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\WebApp;

use EugeneErg\TelegramBotApiClient\Domain\Chat\ChatId;
use EugeneErg\TelegramBotApiClient\Domain\Chat\ChatUsername;
use EugeneErg\TelegramBotApiClient\Domain\Shared\Url;

/**
 * The chat a Mini App was opened from via the attachment menu.
 */
final readonly class WebAppChat
{
    /**
     * @param ?WebAppChatType $type null for a kind of chat this version does not know
     */
    public function __construct(
        public ChatId $id,
        public ?WebAppChatType $type,
        public string $title,
        public ?ChatUsername $username = null,
        public ?Url $photoUrl = null,
    ) {}
}
