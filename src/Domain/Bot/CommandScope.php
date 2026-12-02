<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Bot;

use EugeneErg\TelegramBotApiClient\Domain\Chat\ChatReference;
use EugeneErg\TelegramBotApiClient\Domain\User\UserId;

/**
 * Who sees a list of commands. For a user Telegram picks the most specific scope that has commands:
 * chat member, chat administrators, chat, all chat administrators, all group or all private chats, default.
 */
final readonly class CommandScope
{
    private function __construct(
        public CommandScopeKind $kind,
        public ?ChatReference $chat = null,
        public ?UserId $user = null,
    ) {}

    public static function default(): self
    {
        return new self(CommandScopeKind::Default);
    }

    public static function allPrivateChats(): self
    {
        return new self(CommandScopeKind::AllPrivateChats);
    }

    public static function allGroupChats(): self
    {
        return new self(CommandScopeKind::AllGroupChats);
    }

    public static function allChatAdministrators(): self
    {
        return new self(CommandScopeKind::AllChatAdministrators);
    }

    public static function chat(ChatReference $chat): self
    {
        return new self(CommandScopeKind::Chat, $chat);
    }

    public static function chatAdministrators(ChatReference $chat): self
    {
        return new self(CommandScopeKind::ChatAdministrators, $chat);
    }

    /**
     * One member of a group or supergroup.
     */
    public static function chatMember(ChatReference $chat, UserId $user): self
    {
        return new self(CommandScopeKind::ChatMember, $chat, $user);
    }
}
