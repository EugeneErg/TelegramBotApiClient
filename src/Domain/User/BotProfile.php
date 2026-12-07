<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\User;

use EugeneErg\TelegramBotApiClient\Domain\Chat\ChatUsername;
use EugeneErg\TelegramBotApiClient\Domain\Shared\Elements;

/**
 * The bot itself, with its settings (result of getMe).
 */
final readonly class BotProfile
{
    /**
     * @param list<ChatUsername> $activeUsernames all active usernames, if there are several
     */
    public function __construct(
        public UserId $id,
        public string $firstName,
        public ?ChatUsername $username,
        public BotCapabilities $capabilities,
        public array $activeUsernames = [],
        public ?string $inlineQueryPlaceholder = null,
    ) {
        Elements::check($activeUsernames, 'Bot profile active usernames', ChatUsername::class);
    }
}
