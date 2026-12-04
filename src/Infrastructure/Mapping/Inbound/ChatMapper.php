<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Infrastructure\Mapping\Inbound;

use DateTimeImmutable;
use DateTimeZone;
use EugeneErg\TelegramBotApiClient\Domain\Business\AcceptedGifts;
use EugeneErg\TelegramBotApiClient\Domain\Business\BusinessIntro;
use EugeneErg\TelegramBotApiClient\Domain\Business\BusinessLocation;
use EugeneErg\TelegramBotApiClient\Domain\Business\BusinessProfile;
use EugeneErg\TelegramBotApiClient\Domain\Business\OpeningHours;
use EugeneErg\TelegramBotApiClient\Domain\Business\OpeningInterval;
use EugeneErg\TelegramBotApiClient\Domain\Chat\ChatId;
use EugeneErg\TelegramBotApiClient\Domain\Chat\ChatInfo;
use EugeneErg\TelegramBotApiClient\Domain\Chat\ChatLocation;
use EugeneErg\TelegramBotApiClient\Domain\Chat\ChatPhoto;
use EugeneErg\TelegramBotApiClient\Domain\Chat\ChatUsername;
use EugeneErg\TelegramBotApiClient\Domain\Chat\Invite\InviteLink;
use EugeneErg\TelegramBotApiClient\Domain\Chat\Invite\InviteSubscription;
use EugeneErg\TelegramBotApiClient\Domain\Chat\Invite\JoinRequest;
use EugeneErg\TelegramBotApiClient\Domain\Chat\Invite\JoinRequestQueryId;
use EugeneErg\TelegramBotApiClient\Domain\Chat\Member;
use EugeneErg\TelegramBotApiClient\Domain\Chat\Member\AdministratorRights;
use EugeneErg\TelegramBotApiClient\Domain\Chat\Member\AdminRight;
use EugeneErg\TelegramBotApiClient\Domain\Chat\Member\ChatPermission;
use EugeneErg\TelegramBotApiClient\Domain\Chat\Member\ChatPermissions;
use EugeneErg\TelegramBotApiClient\Domain\Chat\Profile\Birthdate;
use EugeneErg\TelegramBotApiClient\Domain\Chat\Profile\ChatAppearance;
use EugeneErg\TelegramBotApiClient\Domain\Chat\Profile\Community;
use EugeneErg\TelegramBotApiClient\Domain\Chat\Profile\UserRating;
use EugeneErg\TelegramBotApiClient\Domain\Chat\ShareTheme\EmojiShareTheme;
use EugeneErg\TelegramBotApiClient\Domain\Chat\ShareTheme\ShareTheme;
use EugeneErg\TelegramBotApiClient\Domain\Chat\ShareTheme\UniqueGiftShareTheme;
use EugeneErg\TelegramBotApiClient\Domain\File\FileId;
use EugeneErg\TelegramBotApiClient\Domain\File\FileUniqueId;
use EugeneErg\TelegramBotApiClient\Domain\Payment\Stars;
use EugeneErg\TelegramBotApiClient\Domain\Shared\Duration;
use EugeneErg\TelegramBotApiClient\Domain\Shared\GeoPoint;
use EugeneErg\TelegramBotApiClient\Domain\Text\CustomEmojiId;
use EugeneErg\TelegramBotApiClient\Domain\Widget\TonWallet;
use EugeneErg\TelegramBotApiClient\Infrastructure\Exception\MappingException;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Type as W;
use Exception;
use InvalidArgumentException;

/**
 * @internal
 */
final readonly class ChatMapper
{
    public function __construct(
        private UserMapper $users,
        private MessageMapper $messages,
        private FileMapper $files,
        private ReactionMapper $reactions,
        private GiftMapper $gifts,
    ) {}

    public function member(W\ChatMember $member): Member\ChatMember
    {
        return match (true) {
            $member instanceof W\ChatMemberOwner => new Member\Owner($this->users->user($member->user), $member->isAnonymous, $member->customTitle),
            $member instanceof W\ChatMemberAdministrator => new Member\Administrator(
                $this->users->user($member->user),
                self::rights($member),
                $member->canBeEdited,
                $member->customTitle,
            ),
            $member instanceof W\ChatMemberMember => new Member\RegularMember(
                $this->users->user($member->user),
                $member->tag,
                $member->untilDate === null ? null : UserMapper::date($member->untilDate),
            ),
            $member instanceof W\ChatMemberRestricted => new Member\RestrictedMember(
                $this->users->user($member->user),
                self::permissions($member),
                $member->isMember,
                self::until($member->untilDate),
                $member->tag,
            ),
            $member instanceof W\ChatMemberLeft => new Member\LeftMember($this->users->user($member->user)),
            $member instanceof W\ChatMemberBanned => new Member\BannedMember($this->users->user($member->user), self::until($member->untilDate)),
            $member instanceof W\UnknownChatMember => throw MappingException::unknown('chat member status', $member),
        };
    }

    public function membershipChange(W\ChatMemberUpdated $update): Member\MembershipChange
    {
        return new Member\MembershipChange(
            $this->users->chat($update->chat),
            $this->users->user($update->from),
            UserMapper::date($update->date),
            $this->member($update->oldChatMember),
            $this->member($update->newChatMember),
            $update->inviteLink === null ? null : $this->inviteLink($update->inviteLink),
            $update->viaJoinRequest ?? false,
            $update->viaChatFolderInviteLink ?? false,
        );
    }

    public function joinRequest(W\ChatJoinRequest $request): JoinRequest
    {
        return new JoinRequest(
            $this->users->chat($request->chat),
            $this->users->user($request->from),
            new ChatId($request->userChatId),
            UserMapper::date($request->date),
            $request->bio,
            $request->inviteLink === null ? null : $this->inviteLink($request->inviteLink),
            $request->queryId === null ? null : new JoinRequestQueryId($request->queryId),
        );
    }

    public function inviteLink(W\ChatInviteLink $link): InviteLink
    {
        return new InviteLink(
            $link->inviteLink,
            $this->users->user($link->creator),
            $link->createsJoinRequest,
            $link->isPrimary,
            $link->isRevoked,
            $link->name,
            $link->expireDate === null ? null : UserMapper::date($link->expireDate),
            $link->memberLimit,
            $link->pendingJoinRequestCount,
            $link->subscriptionPeriod === null || $link->subscriptionPrice === null
                ? null
                : new InviteSubscription(Duration::seconds($link->subscriptionPeriod), Stars::amount($link->subscriptionPrice)),
        );
    }

    public function info(W\ChatFullInfo $chat): ChatInfo
    {
        try {
            $usernames = array_map(static fn(string $username): ChatUsername => new ChatUsername($username), $chat->activeUsernames ?? []);
            $location = $chat->location === null ? null : new ChatLocation(new GeoPoint($chat->location->location->latitude, $chat->location->location->longitude), $chat->location->address);
            $appearance = $this->appearance($chat);
            $business = $this->business($chat);
            $birthdate = $chat->birthdate === null ? null : new Birthdate($chat->birthdate->day, $chat->birthdate->month, $chat->birthdate->year);
        } catch (InvalidArgumentException|Exception $exception) {
            throw MappingException::because('Invalid chat information.', $exception);
        }

        return new ChatInfo(
            chat: $this->users->chat(new W\Chat(
                id: $chat->id,
                type: $chat->type,
                title: $chat->title,
                username: $chat->username,
                firstName: $chat->firstName,
                lastName: $chat->lastName,
                isForum: $chat->isForum,
                isDirectMessages: $chat->isDirectMessages,
            )),
            maxReactionCount: $chat->maxReactionCount,
            photo: $chat->photo === null ? null : new ChatPhoto(
                new FileId($chat->photo->smallFileId),
                new FileUniqueId($chat->photo->smallFileUniqueId),
                new FileId($chat->photo->bigFileId),
                new FileUniqueId($chat->photo->bigFileUniqueId),
            ),
            description: $chat->description,
            bio: $chat->bio,
            primaryInviteLink: $chat->inviteLink,
            pinnedMessage: $chat->pinnedMessage === null ? null : $this->messages->message($chat->pinnedMessage),
            permissions: $chat->permissions === null ? null : self::permissions($chat->permissions),
            slowModeDelay: $chat->slowModeDelay === null ? null : Duration::seconds($chat->slowModeDelay),
            autoDeleteTime: $chat->messageAutoDeleteTime === null ? null : Duration::seconds($chat->messageAutoDeleteTime),
            protectedContent: $chat->hasProtectedContent ?? false,
            joinToSendMessages: $chat->joinToSendMessages ?? false,
            joinByRequest: $chat->joinByRequest ?? false,
            linkedChat: $chat->linkedChatId === null ? null : new ChatId($chat->linkedChatId),
            location: $location,
            stickerSetName: $chat->stickerSetName,
            canSetStickerSet: $chat->canSetStickerSet ?? false,
            hiddenMembers: $chat->hasHiddenMembers ?? false,
            visibleHistory: $chat->hasVisibleHistory ?? false,
            aggressiveAntiSpam: $chat->hasAggressiveAntiSpamEnabled ?? false,
            activeUsernames: array_values($usernames),
            appearance: $appearance,
            availableReactions: $chat->availableReactions === null ? null : array_map($this->reactions->reaction(...), $chat->availableReactions),
            birthdate: $birthdate,
            business: $business,
            personalChat: $chat->personalChat === null ? null : $this->users->chat($chat->personalChat),
            parentChat: $chat->parentChat === null ? null : $this->users->chat($chat->parentChat),
            privateForwards: $chat->hasPrivateForwards ?? false,
            restrictsVoiceAndVideo: $chat->hasRestrictedVoiceAndVideoMessages ?? false,
            acceptedGifts: new AcceptedGifts(
                $chat->acceptedGiftTypes->unlimitedGifts,
                $chat->acceptedGiftTypes->limitedGifts,
                $chat->acceptedGiftTypes->uniqueGifts,
                $chat->acceptedGiftTypes->premiumSubscription,
                $chat->acceptedGiftTypes->giftsFromChannels,
            ),
            canSendPaidMedia: $chat->canSendPaidMedia ?? false,
            unrestrictBoostCount: $chat->unrestrictBoostCount,
            customEmojiStickerSetName: $chat->customEmojiStickerSetName,
            rating: $chat->rating === null ? null : new UserRating($chat->rating->level, $chat->rating->rating, $chat->rating->currentLevelRating, $chat->rating->nextLevelRating),
            firstProfileAudio: $chat->firstProfileAudio === null ? null : $this->files->audio($chat->firstProfileAudio),
            paidMessagePrice: $chat->paidMessageStarCount === null ? null : Stars::amount($chat->paidMessageStarCount),
            guardBot: $chat->guardBot === null ? null : $this->users->user($chat->guardBot),
            community: $chat->community === null ? null : new Community($chat->community->id, $chat->community->name),
            tonWallet: $chat->tonWalletCard === null ? null : new TonWallet(
                $chat->tonWalletCard->address,
                is_numeric($chat->tonWalletCard->amount) ? $chat->tonWalletCard->amount : throw MappingException::because('Invalid TON wallet balance.'),
            ),
            shareTheme: $chat->shareTheme === null ? null : $this->shareTheme($chat->shareTheme),
        );
    }

    private function appearance(W\ChatFullInfo $chat): ChatAppearance
    {
        return new ChatAppearance(
            $chat->accentColorId,
            $chat->profileAccentColorId,
            $chat->backgroundCustomEmojiId === null ? null : new CustomEmojiId($chat->backgroundCustomEmojiId),
            $chat->profileBackgroundCustomEmojiId === null ? null : new CustomEmojiId($chat->profileBackgroundCustomEmojiId),
            $chat->emojiStatusCustomEmojiId === null ? null : new CustomEmojiId($chat->emojiStatusCustomEmojiId),
            $chat->emojiStatusExpirationDate === null ? null : UserMapper::date($chat->emojiStatusExpirationDate),
            $chat->uniqueGiftColors === null ? null : GiftMapper::colors($chat->uniqueGiftColors),
        );
    }

    /**
     * @throws Exception on an unknown time zone
     */
    private function business(W\ChatFullInfo $chat): ?BusinessProfile
    {
        if ($chat->businessIntro === null && $chat->businessLocation === null && $chat->businessOpeningHours === null) {
            return null;
        }

        $intro = $chat->businessIntro;
        $location = $chat->businessLocation;
        $hours = $chat->businessOpeningHours;

        return new BusinessProfile(
            $intro === null ? null : new BusinessIntro($intro->title, $intro->message, $intro->sticker === null ? null : $this->files->sticker($intro->sticker)),
            $location === null ? null : new BusinessLocation(
                $location->address,
                $location->location === null ? null : new GeoPoint($location->location->latitude, $location->location->longitude),
            ),
            $hours === null ? null : new OpeningHours(
                new DateTimeZone($hours->timeZoneName),
                array_values(array_map(
                    static fn(W\BusinessOpeningHoursInterval $interval): OpeningInterval => new OpeningInterval($interval->openingMinute, $interval->closingMinute),
                    $hours->openingHours,
                )),
            ),
        );
    }

    private function shareTheme(W\ChatShareTheme $theme): ShareTheme
    {
        return match (true) {
            $theme instanceof W\ChatShareThemeEmoji => new EmojiShareTheme(
                array_values(array_map(
                    static fn(W\EmojiType $emoji): string|CustomEmojiId => match (true) {
                        $emoji instanceof W\EmojiTypeEmoji => $emoji->emoji,
                        $emoji instanceof W\EmojiTypeCustomEmoji => new CustomEmojiId($emoji->customEmojiId),
                        $emoji instanceof W\UnknownEmojiType => throw MappingException::unknown('emoji type', $emoji),
                    },
                    $theme->emojis,
                )),
                $theme->backgroundBackdropId,
            ),
            $theme instanceof W\ChatShareThemeUniqueGift => new UniqueGiftShareTheme($this->gifts->unique($theme->gift)),
            $theme instanceof W\UnknownChatShareTheme => throw MappingException::unknown('share theme', $theme),
        };
    }

    private static function permissions(W\ChatPermissions|W\ChatMemberRestricted $raw): ChatPermissions
    {
        return ChatPermissions::of(...array_filter([
            $raw->canSendMessages === true ? ChatPermission::SendMessages : null,
            $raw->canSendAudios === true ? ChatPermission::SendAudios : null,
            $raw->canSendDocuments === true ? ChatPermission::SendDocuments : null,
            $raw->canSendPhotos === true ? ChatPermission::SendPhotos : null,
            $raw->canSendVideos === true ? ChatPermission::SendVideos : null,
            $raw->canSendVideoNotes === true ? ChatPermission::SendVideoNotes : null,
            $raw->canSendVoiceNotes === true ? ChatPermission::SendVoiceNotes : null,
            $raw->canSendPolls === true ? ChatPermission::SendPolls : null,
            $raw->canSendOtherMessages === true ? ChatPermission::SendOtherMessages : null,
            $raw->canAddWebPagePreviews === true ? ChatPermission::AddWebPagePreviews : null,
            $raw->canReactToMessages === true ? ChatPermission::ReactToMessages : null,
            $raw->canEditTag === true ? ChatPermission::EditTag : null,
            $raw->canChangeInfo === true ? ChatPermission::ChangeInfo : null,
            $raw->canInviteUsers === true ? ChatPermission::InviteUsers : null,
            $raw->canPinMessages === true ? ChatPermission::PinMessages : null,
            $raw->canManageTopics === true ? ChatPermission::ManageTopics : null,
        ]));
    }

    public static function rights(W\ChatMemberAdministrator|W\ChatAdministratorRights $raw): AdministratorRights
    {
        return AdministratorRights::of(...array_filter([
            $raw->canManageChat ? AdminRight::ManageChat : null,
            $raw->canDeleteMessages ? AdminRight::DeleteMessages : null,
            $raw->canManageVideoChats ? AdminRight::ManageVideoChats : null,
            $raw->canRestrictMembers ? AdminRight::RestrictMembers : null,
            $raw->canPromoteMembers ? AdminRight::PromoteMembers : null,
            $raw->canChangeInfo ? AdminRight::ChangeInfo : null,
            $raw->canInviteUsers ? AdminRight::InviteUsers : null,
            $raw->canPostStories ? AdminRight::PostStories : null,
            $raw->canEditStories ? AdminRight::EditStories : null,
            $raw->canDeleteStories ? AdminRight::DeleteStories : null,
            $raw->canPostMessages === true ? AdminRight::PostMessages : null,
            $raw->canEditMessages === true ? AdminRight::EditMessages : null,
            $raw->canPinMessages === true ? AdminRight::PinMessages : null,
            $raw->canManageTopics === true ? AdminRight::ManageTopics : null,
            $raw->canManageDirectMessages === true ? AdminRight::ManageDirectMessages : null,
            $raw->canManageTags === true ? AdminRight::ManageTags : null,
            $raw->canSendWelcomeMessages ? AdminRight::SendWelcomeMessages : null,
        ]))->anonymously($raw->isAnonymous);
    }

    /**
     * Telegram marks "forever" with 0.
     */
    private static function until(int $timestamp): ?DateTimeImmutable
    {
        return $timestamp === 0 ? null : UserMapper::date($timestamp);
    }
}
