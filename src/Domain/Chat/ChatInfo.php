<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Chat;

use EugeneErg\TelegramBotApiClient\Domain\Chat\Member\ChatPermissions;
use EugeneErg\TelegramBotApiClient\Domain\Message\Message;
use EugeneErg\TelegramBotApiClient\Domain\Shared\Duration;

/**
 * Full information about a chat (Bot::chatInfo()). Settings that do not apply to the kind of chat are null or false.
 */
final readonly class ChatInfo
{
    /**
     * @param ?string $bio of the user in a private chat
     * @param ?string $primaryInviteLink of a group, supergroup or channel
     * @param ?ChatPermissions $permissions default permissions of members in groups and supergroups
     * @param ?Duration $slowModeDelay minimum delay between consecutive messages of a member
     * @param ?Duration $autoDeleteTime messages are deleted this long after sending
     * @param bool $protectedContent messages cannot be forwarded or saved
     * @param bool $joinToSendMessages users must join the supergroup to write in it
     * @param bool $joinByRequest users joining the supergroup must be approved
     * @param ?ChatId $linkedChat discussion group of the channel, or channel of the discussion group
     * @param bool $hiddenMembers non-administrators can only see bots and administrators
     * @param bool $visibleHistory new members see messages sent before they joined
     * @param list<ChatUsername> $activeUsernames all active usernames, the main one included
     */
    public function __construct(
        public Chat $chat,
        public int $maxReactionCount,
        public ?ChatPhoto $photo = null,
        public ?string $description = null,
        public ?string $bio = null,
        public ?string $primaryInviteLink = null,
        public ?Message $pinnedMessage = null,
        public ?ChatPermissions $permissions = null,
        public ?Duration $slowModeDelay = null,
        public ?Duration $autoDeleteTime = null,
        public bool $protectedContent = false,
        public bool $joinToSendMessages = false,
        public bool $joinByRequest = false,
        public ?ChatId $linkedChat = null,
        public ?ChatLocation $location = null,
        public ?string $stickerSetName = null,
        public bool $canSetStickerSet = false,
        public bool $hiddenMembers = false,
        public bool $visibleHistory = false,
        public bool $aggressiveAntiSpam = false,
        public array $activeUsernames = [],
    ) {}
}
