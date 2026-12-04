<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Application;

use DateTimeImmutable;
use EugeneErg\TelegramBotApiClient\Application\Port\ChatGateway;
use EugeneErg\TelegramBotApiClient\Application\Port\ForumGateway;
use EugeneErg\TelegramBotApiClient\Application\Port\MemberGateway;
use EugeneErg\TelegramBotApiClient\Application\Port\UserGateway;
use EugeneErg\TelegramBotApiClient\Domain\Chat\Chat;
use EugeneErg\TelegramBotApiClient\Domain\Chat\ChatId;
use EugeneErg\TelegramBotApiClient\Domain\Chat\ChatInfo;
use EugeneErg\TelegramBotApiClient\Domain\Chat\ChatReference;
use EugeneErg\TelegramBotApiClient\Domain\Chat\Forum\ForumTopic;
use EugeneErg\TelegramBotApiClient\Domain\Chat\Forum\TopicIconColor;
use EugeneErg\TelegramBotApiClient\Domain\Chat\Invite\InviteLink;
use EugeneErg\TelegramBotApiClient\Domain\Chat\Invite\NewInviteLink;
use EugeneErg\TelegramBotApiClient\Domain\Chat\Member\AdministratorRights;
use EugeneErg\TelegramBotApiClient\Domain\Chat\Member\ChatMember;
use EugeneErg\TelegramBotApiClient\Domain\Chat\Member\ChatPermissions;
use EugeneErg\TelegramBotApiClient\Domain\Exception\TelegramExceptionInterface;
use EugeneErg\TelegramBotApiClient\Domain\File\LocalFile;
use EugeneErg\TelegramBotApiClient\Domain\Message\MessageId;
use EugeneErg\TelegramBotApiClient\Domain\Message\MessageThreadId;
use EugeneErg\TelegramBotApiClient\Domain\Text\CustomEmojiId;
use EugeneErg\TelegramBotApiClient\Domain\Text\MessageText;
use EugeneErg\TelegramBotApiClient\Domain\User\User;
use EugeneErg\TelegramBotApiClient\Domain\User\UserId;
use InvalidArgumentException;

/**
 * Administration of one chat: $bot->chat($chatId)->ban($user). The bot must have the matching administrator rights.
 *
 * A user is given as a {@see User}, {@see UserId} or int user id. Dates of bans and restrictions:
 * less than 30 seconds or more than 366 days from now mean forever, as does null.
 */
final readonly class ChatActions
{
    /**
     * @internal created by Telegram; use Telegram::bot() and the methods that return this object
     */
    public function __construct(
        public ChatReference $chat,
        private ChatGateway $chats,
        private MemberGateway $members,
        private ForumGateway $forum,
        private UserGateway $users,
    ) {}

    /**
     * @throws TelegramExceptionInterface
     */
    public function info(): ChatInfo
    {
        return $this->chats->info($this->chat);
    }

    /**
     * @throws TelegramExceptionInterface
     */
    public function memberCount(): int
    {
        return $this->chats->memberCount($this->chat);
    }

    /**
     * @throws TelegramExceptionInterface
     */
    public function member(User|UserId|int $user): ChatMember
    {
        return $this->members->member($this->chat, self::user($user));
    }

    /**
     * The owner and administrators.
     *
     * @param bool $includeBots also other bots that are administrators (the bot itself is always included)
     *
     * @throws TelegramExceptionInterface
     *
     * @return list<ChatMember>
     */
    public function administrators(bool $includeBots = false): array
    {
        return $this->members->administrators($this->chat, $includeBots);
    }

    /**
     * Removes the user and forbids returning (by invite links too) until unbanned.
     *
     * @param bool $keepMessages basic groups only: keep the user's messages; supergroups and channels always delete them
     *
     * @throws TelegramExceptionInterface
     */
    public function ban(User|UserId|int $user, ?DateTimeImmutable $until = null, bool $keepMessages = false): void
    {
        $this->members->ban($this->chat, self::user($user), $until, !$keepMessages);
    }

    /**
     * Lifts a ban; the user can join again but is not added back. Does nothing to users who are not banned.
     *
     * @throws TelegramExceptionInterface
     */
    public function unban(User|UserId|int $user): void
    {
        $this->members->unban($this->chat, self::user($user), true);
    }

    /**
     * Removes the user from the chat without a ban: they can join again.
     *
     * @throws TelegramExceptionInterface
     */
    public function kick(User|UserId|int $user): void
    {
        $this->members->unban($this->chat, self::user($user), false);
    }

    /**
     * Supergroups only. The user gets exactly the given permissions; ChatPermissions::all() lifts the restrictions.
     *
     * @throws TelegramExceptionInterface
     */
    public function restrict(User|UserId|int $user, ChatPermissions $permissions, ?DateTimeImmutable $until = null): void
    {
        $this->members->restrict($this->chat, self::user($user), $permissions, $until);
    }

    /**
     * Makes the user an administrator with exactly the given rights (replacing previous ones).
     *
     * @throws TelegramExceptionInterface
     */
    public function promote(User|UserId|int $user, AdministratorRights $rights): void
    {
        if ($rights->isEmpty()) {
            throw new InvalidArgumentException('Promoting without rights demotes; call demote() to make it explicit.');
        }

        $this->members->promote($this->chat, self::user($user), $rights);
    }

    /**
     * Takes all administrator rights away.
     *
     * @throws TelegramExceptionInterface
     */
    public function demote(User|UserId|int $user): void
    {
        $this->members->promote($this->chat, self::user($user), AdministratorRights::none());
    }

    /**
     * Supergroups only; for administrators promoted by the bot.
     *
     * @param string $title 0-16 characters, no emoji; empty removes the title
     *
     * @throws TelegramExceptionInterface
     */
    public function setAdministratorTitle(User|UserId|int $user, string $title): void
    {
        self::maxLength($title, 16, 'Administrator title');
        $this->members->setAdministratorTitle($this->chat, self::user($user), $title);
    }

    /**
     * @param ?string $tag 0-16 characters, no emoji; null removes the tag
     *
     * @throws TelegramExceptionInterface
     */
    public function setMemberTag(User|UserId|int $user, ?string $tag): void
    {
        self::maxLength($tag ?? '', 16, 'Member tag');
        $this->members->setMemberTag($this->chat, self::user($user), $tag);
    }

    /**
     * Forbids a channel to post in this supergroup or channel on its behalf.
     *
     * @throws TelegramExceptionInterface
     */
    public function banSenderChat(Chat|ChatId|int $sender): void
    {
        $this->members->banSenderChat($this->chat, self::chatId($sender));
    }

    /**
     * @throws TelegramExceptionInterface
     */
    public function unbanSenderChat(Chat|ChatId|int $sender): void
    {
        $this->members->unbanSenderChat($this->chat, self::chatId($sender));
    }

    /**
     * Removes a reaction from a message; needs the right to delete messages.
     *
     * @param User|UserId|Chat|ChatId $by whose reaction: a user, or a chat for reactions on behalf of a chat
     *
     * @throws TelegramExceptionInterface
     */
    public function deleteReaction(MessageId|int $message, User|UserId|Chat|ChatId $by): void
    {
        $this->members->deleteReaction($this->chat, is_int($message) ? new MessageId($message) : $message, self::actor($by));
    }

    /**
     * Removes up to 10000 recent reactions of a user or chat; needs the right to delete messages.
     *
     * @throws TelegramExceptionInterface
     */
    public function deleteAllReactionsOf(User|UserId|Chat|ChatId $by): void
    {
        $this->members->deleteAllReactions($this->chat, self::actor($by));
    }

    /**
     * @throws TelegramExceptionInterface
     */
    public function approveJoinRequest(User|UserId|int $user): void
    {
        $this->members->approveJoinRequest($this->chat, self::user($user));
    }

    /**
     * @throws TelegramExceptionInterface
     */
    public function declineJoinRequest(User|UserId|int $user): void
    {
        $this->members->declineJoinRequest($this->chat, self::user($user));
    }

    /**
     * Default permissions of all members.
     *
     * @throws TelegramExceptionInterface
     */
    public function setPermissions(ChatPermissions $permissions): void
    {
        $this->chats->setPermissions($this->chat, $permissions);
    }

    /**
     * @throws TelegramExceptionInterface
     */
    public function setPhoto(LocalFile $photo): void
    {
        $this->chats->setPhoto($this->chat, $photo);
    }

    /**
     * @throws TelegramExceptionInterface
     */
    public function deletePhoto(): void
    {
        $this->chats->deletePhoto($this->chat);
    }

    /**
     * @param string $title 1-128 characters
     *
     * @throws TelegramExceptionInterface
     */
    public function setTitle(string $title): void
    {
        if ($title === '') {
            throw new InvalidArgumentException('Chat title must not be empty.');
        }

        self::maxLength($title, 128, 'Chat title');
        $this->chats->setTitle($this->chat, $title);
    }

    /**
     * @param ?string $description 0-255 characters; null removes the description
     *
     * @throws TelegramExceptionInterface
     */
    public function setDescription(?string $description): void
    {
        self::maxLength($description ?? '', 255, 'Chat description');
        $this->chats->setDescription($this->chat, $description);
    }

    /**
     * Supergroups only, if {@see ChatInfo::$canSetStickerSet}.
     *
     * @throws TelegramExceptionInterface
     */
    public function setStickerSet(string $name): void
    {
        $this->chats->setStickerSet($this->chat, $name);
    }

    /**
     * @throws TelegramExceptionInterface
     */
    public function deleteStickerSet(): void
    {
        $this->chats->deleteStickerSet($this->chat);
    }

    /**
     * @throws TelegramExceptionInterface
     */
    public function unpinAllMessages(): void
    {
        $this->chats->unpinAllMessages($this->chat);
    }

    /**
     * @throws TelegramExceptionInterface
     */
    public function leave(): void
    {
        $this->chats->leave($this->chat);
    }

    /**
     * Generates a new primary invite link; the previous one stops working.
     *
     * @throws TelegramExceptionInterface
     */
    public function replacePrimaryInviteLink(): string
    {
        return $this->chats->replacePrimaryInviteLink($this->chat);
    }

    /**
     * An additional invite link; it can be revoked separately.
     *
     * @throws TelegramExceptionInterface
     */
    public function createInviteLink(?NewInviteLink $settings = null): InviteLink
    {
        return $this->chats->createInviteLink($this->chat, $settings ?? NewInviteLink::direct());
    }

    /**
     * Replaces all settings of a link created by the bot.
     *
     * @throws TelegramExceptionInterface
     */
    public function editInviteLink(InviteLink|string $link, NewInviteLink $settings): InviteLink
    {
        return $this->chats->editInviteLink($this->chat, self::link($link), $settings);
    }

    /**
     * Channels only: membership for Telegram Stars, charged every 30 days (the only period Telegram supports).
     *
     * @param int $starsPerMonth 1-10000
     * @param ?string $name 0-32 characters
     *
     * @throws TelegramExceptionInterface
     */
    public function createSubscriptionInviteLink(int $starsPerMonth, ?string $name = null): InviteLink
    {
        if ($starsPerMonth < 1 || $starsPerMonth > 10000) {
            throw new InvalidArgumentException('Subscription price must be 1-10000 Telegram Stars.');
        }

        self::maxLength($name ?? '', 32, 'Invite link name');

        return $this->chats->createSubscriptionInviteLink($this->chat, $starsPerMonth, $name);
    }

    /**
     * Only the name of a subscription link can be changed.
     *
     * @throws TelegramExceptionInterface
     */
    public function renameSubscriptionInviteLink(InviteLink|string $link, ?string $name): InviteLink
    {
        self::maxLength($name ?? '', 32, 'Invite link name');

        return $this->chats->editSubscriptionInviteLink($this->chat, self::link($link), $name);
    }

    /**
     * The link stops working; revoking the primary link creates a new one.
     *
     * @throws TelegramExceptionInterface
     */
    public function revokeInviteLink(InviteLink|string $link): InviteLink
    {
        return $this->chats->revokeInviteLink($this->chat, self::link($link));
    }

    /**
     * Verifies the chat on behalf of the organization the bot represents.
     *
     * @param MessageText|string|null $description 0-70 characters, only text links; allowed for some organizations only
     *
     * @throws TelegramExceptionInterface
     */
    public function verify(MessageText|string|null $description = null): void
    {
        $this->users->verify($this->chat, Verification::description($description));
    }

    /**
     * @throws TelegramExceptionInterface
     */
    public function removeVerification(): void
    {
        $this->users->removeVerification($this->chat);
    }

    /**
     * Forum supergroups only; needs the right to manage topics.
     *
     * @param string $name 1-128 characters
     * @param ?CustomEmojiId $icon one of Bot::forumTopicIconStickers()
     *
     * @throws TelegramExceptionInterface
     */
    public function createTopic(string $name, ?TopicIconColor $color = null, ?CustomEmojiId $icon = null): ForumTopic
    {
        return $this->forum->create($this->chat, self::topicName($name), $color, $icon);
    }

    /**
     * @param ForumTopic|MessageThreadId|int|null $topic null for the General topic
     *
     * @throws TelegramExceptionInterface
     */
    public function renameTopic(ForumTopic|MessageThreadId|int|null $topic, string $name): void
    {
        $this->forum->rename($this->chat, self::topic($topic), self::topicName($name));
    }

    /**
     * @param ?CustomEmojiId $icon null removes the icon
     *
     * @throws TelegramExceptionInterface
     */
    public function setTopicIcon(ForumTopic|MessageThreadId|int $topic, ?CustomEmojiId $icon): void
    {
        $this->forum->setIcon($this->chat, self::requiredTopic($topic), $icon);
    }

    /**
     * Only administrators can write in a closed topic.
     *
     * @param ForumTopic|MessageThreadId|int|null $topic null for the General topic
     *
     * @throws TelegramExceptionInterface
     */
    public function closeTopic(ForumTopic|MessageThreadId|int|null $topic): void
    {
        $this->forum->close($this->chat, self::topic($topic));
    }

    /**
     * @param ForumTopic|MessageThreadId|int|null $topic null for the General topic
     *
     * @throws TelegramExceptionInterface
     */
    public function reopenTopic(ForumTopic|MessageThreadId|int|null $topic): void
    {
        $this->forum->reopen($this->chat, self::topic($topic));
    }

    /**
     * Deletes the topic with all its messages; the General topic cannot be deleted.
     *
     * @throws TelegramExceptionInterface
     */
    public function deleteTopic(ForumTopic|MessageThreadId|int $topic): void
    {
        $this->forum->delete($this->chat, self::requiredTopic($topic));
    }

    /**
     * @param ForumTopic|MessageThreadId|int|null $topic null for the General topic
     *
     * @throws TelegramExceptionInterface
     */
    public function unpinAllTopicMessages(ForumTopic|MessageThreadId|int|null $topic): void
    {
        $this->forum->unpinAll($this->chat, self::topic($topic));
    }

    /**
     * Hides the General topic; it is closed too if open.
     *
     * @throws TelegramExceptionInterface
     */
    public function hideGeneralTopic(): void
    {
        $this->forum->hideGeneral($this->chat);
    }

    /**
     * @throws TelegramExceptionInterface
     */
    public function unhideGeneralTopic(): void
    {
        $this->forum->unhideGeneral($this->chat);
    }

    private static function topic(ForumTopic|MessageThreadId|int|null $topic): ?MessageThreadId
    {
        return $topic === null ? null : self::requiredTopic($topic);
    }

    private static function requiredTopic(ForumTopic|MessageThreadId|int $topic): MessageThreadId
    {
        return match (true) {
            $topic instanceof ForumTopic => $topic->id,
            is_int($topic) => new MessageThreadId($topic),
            default => $topic,
        };
    }

    private static function topicName(string $name): string
    {
        if ($name === '') {
            throw new InvalidArgumentException('Topic name must not be empty.');
        }

        self::maxLength($name, 128, 'Topic name');

        return $name;
    }

    private static function user(User|UserId|int $user): UserId
    {
        return match (true) {
            $user instanceof User => $user->id,
            is_int($user) => new UserId($user),
            default => $user,
        };
    }

    private static function actor(User|UserId|Chat|ChatId $actor): UserId|ChatId
    {
        return match (true) {
            $actor instanceof User => $actor->id,
            $actor instanceof Chat => $actor->id,
            default => $actor,
        };
    }

    private static function chatId(Chat|ChatId|int $chat): ChatId
    {
        return match (true) {
            $chat instanceof Chat => $chat->id,
            is_int($chat) => new ChatId($chat),
            default => $chat,
        };
    }

    private static function link(InviteLink|string $link): string
    {
        $link = (string) $link;

        return $link !== '' ? $link : throw new InvalidArgumentException('Invite link must not be empty.');
    }

    private static function maxLength(string $value, int $max, string $what): void
    {
        if (mb_strlen($value) > $max) {
            throw new InvalidArgumentException(sprintf('%s must be at most %d characters.', $what, $max));
        }
    }
}
