<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\User;

final readonly class BotCapabilities
{
    public function __construct(
        public bool $canJoinGroups,
        public bool $canReadAllGroupMessages,
        public bool $supportsInlineQueries,
        public bool $needsInlineQueryLocation,
        public bool $supportsGuestQueries,
        public bool $supportsJoinRequestQueries,
        public bool $canConnectToBusiness,
        public bool $mainWebApp,
        public bool $topicsEnabled,
        public bool $allowsUsersToCreateTopics,
        public bool $topicSidebar,
        public bool $canManageBots,
    ) {}
}
