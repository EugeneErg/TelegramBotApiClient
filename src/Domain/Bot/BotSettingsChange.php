<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Bot;

/**
 * Settings to change, as in @BotFather; null leaves a setting unchanged.
 */
final readonly class BotSettingsChange
{
    /**
     * @param ?string $inlineQueryPlaceholder shown in the input field after the bot's username; empty restores the default
     * @param ?bool $canReadAllGroupMessages false enables privacy mode
     * @param ?bool $canConnectToBusiness allow connecting the bot to user accounts to manage them
     * @param ?bool $canManageBots allow creating other bots controlled by this bot
     * @param ?bool $supportsGuestQueries allow queries from chats the bot is not a member of
     * @param ?bool $supportsJoinRequestQueries allow assigning the bot to process join requests
     * @param ?bool $hasTopicsEnabled forum topics in private chats with the bot
     * @param ?bool $canCommunicateWithBots in groups, private chats and through business accounts
     */
    public function __construct(
        public ?bool $supportsInlineQueries = null,
        public ?string $inlineQueryPlaceholder = null,
        public ?bool $needsInlineQueryLocation = null,
        public ?InlineFeedback $inlineFeedback = null,
        public ?bool $canJoinGroups = null,
        public ?bool $canReadAllGroupMessages = null,
        public ?bool $canConnectToBusiness = null,
        public ?bool $canManageBots = null,
        public ?bool $supportsGuestQueries = null,
        public ?bool $supportsJoinRequestQueries = null,
        public ?bool $hasTopicsEnabled = null,
        public ?bool $allowsUsersToCreateTopics = null,
        public ?bool $hasTopicSidebar = null,
        public ?bool $canCommunicateWithBots = null,
        public ?CallbackQueryMode $callbackQueryMode = null,
    ) {}
}
