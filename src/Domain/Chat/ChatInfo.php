<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Chat;

use EugeneErg\TelegramBotApiClient\Domain\Business\AcceptedGifts;
use EugeneErg\TelegramBotApiClient\Domain\Business\BusinessProfile;
use EugeneErg\TelegramBotApiClient\Domain\Chat\Member\ChatPermissions;
use EugeneErg\TelegramBotApiClient\Domain\Chat\Profile\Birthdate;
use EugeneErg\TelegramBotApiClient\Domain\Chat\Profile\ChatAppearance;
use EugeneErg\TelegramBotApiClient\Domain\Chat\Profile\Community;
use EugeneErg\TelegramBotApiClient\Domain\Chat\Profile\UserRating;
use EugeneErg\TelegramBotApiClient\Domain\Chat\ShareTheme\ShareTheme;
use EugeneErg\TelegramBotApiClient\Domain\File\AudioFile;
use EugeneErg\TelegramBotApiClient\Domain\Message\Message;
use EugeneErg\TelegramBotApiClient\Domain\Message\Reaction\Reaction;
use EugeneErg\TelegramBotApiClient\Domain\Payment\Money;
use EugeneErg\TelegramBotApiClient\Domain\Shared\Duration;
use EugeneErg\TelegramBotApiClient\Domain\Shared\Elements;
use EugeneErg\TelegramBotApiClient\Domain\User\User;
use EugeneErg\TelegramBotApiClient\Domain\Widget\TonWallet;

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
     * @param ?list<Reaction> $availableReactions null when every emoji reaction is allowed
     * @param ?Chat $personalChat for private chats: the user's personal channel
     * @param ?Chat $parentChat for direct messages chats: the channel
     * @param bool $privateForwards for private chats: links to the user work only in chats with them
     * @param bool $restrictsVoiceAndVideo for private chats: the user restricts voice and video notes
     * @param ?int $unrestrictBoostCount for supergroups: boosts a member needs to bypass slow mode and restrictions
     * @param ?string $customEmojiStickerSetName for supergroups: custom emoji everyone can use there
     * @param ?Money $paidMessagePrice in stars: what a regular member pays to send a message
     * @param ?User $guardBot the bot processing join requests; administrators only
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
        public ?ChatAppearance $appearance = null,
        public ?array $availableReactions = null,
        public ?Birthdate $birthdate = null,
        public ?BusinessProfile $business = null,
        public ?Chat $personalChat = null,
        public ?Chat $parentChat = null,
        public bool $privateForwards = false,
        public bool $restrictsVoiceAndVideo = false,
        public ?AcceptedGifts $acceptedGifts = null,
        public bool $canSendPaidMedia = false,
        public ?int $unrestrictBoostCount = null,
        public ?string $customEmojiStickerSetName = null,
        public ?UserRating $rating = null,
        public ?AudioFile $firstProfileAudio = null,
        public ?Money $paidMessagePrice = null,
        public ?User $guardBot = null,
        public ?Community $community = null,
        public ?TonWallet $tonWallet = null,
        public ?ShareTheme $shareTheme = null,
    ) {
        Elements::check($activeUsernames, 'Chat info active usernames', ChatUsername::class);
        Elements::check($availableReactions ?? [], 'Chat info available reactions', Reaction::class);
    }
}
