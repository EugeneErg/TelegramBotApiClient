<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Application\Port;

use DateTimeImmutable;
use EugeneErg\TelegramBotApiClient\Domain\Chat\ChatId;
use EugeneErg\TelegramBotApiClient\Domain\Chat\ChatReference;
use EugeneErg\TelegramBotApiClient\Domain\Chat\Invite\JoinRequestDecision;
use EugeneErg\TelegramBotApiClient\Domain\Chat\Invite\JoinRequestQueryId;
use EugeneErg\TelegramBotApiClient\Domain\Chat\Member\AdministratorRights;
use EugeneErg\TelegramBotApiClient\Domain\Chat\Member\ChatMember;
use EugeneErg\TelegramBotApiClient\Domain\Chat\Member\ChatPermissions;
use EugeneErg\TelegramBotApiClient\Domain\Exception\TelegramExceptionInterface;
use EugeneErg\TelegramBotApiClient\Domain\Message\MessageId;
use EugeneErg\TelegramBotApiClient\Domain\Shared\Url;
use EugeneErg\TelegramBotApiClient\Domain\User\UserId;

/**
 * Members of a chat: statuses, bans, restrictions, administrators, join requests.
 *
 * @throws TelegramExceptionInterface from every method
 *
 * @internal
 */
interface MemberGateway
{
    public function member(ChatReference $chat, UserId $user): ChatMember;

    /**
     * @return list<ChatMember>
     */
    public function administrators(ChatReference $chat, bool $includeBots): array;

    public function ban(ChatReference $chat, UserId $user, ?DateTimeImmutable $until, bool $deleteMessages): void;

    /**
     * @param bool $onlyIfBanned false also removes a present member from the chat
     */
    public function unban(ChatReference $chat, UserId $user, bool $onlyIfBanned): void;

    public function restrict(ChatReference $chat, UserId $user, ChatPermissions $permissions, ?DateTimeImmutable $until): void;

    public function promote(ChatReference $chat, UserId $user, AdministratorRights $rights): void;

    public function setAdministratorTitle(ChatReference $chat, UserId $user, string $title): void;

    public function setMemberTag(ChatReference $chat, UserId $user, ?string $tag): void;

    public function banSenderChat(ChatReference $chat, ChatId $sender): void;

    public function unbanSenderChat(ChatReference $chat, ChatId $sender): void;

    public function deleteReaction(ChatReference $chat, MessageId $message, UserId|ChatId $by): void;

    public function deleteAllReactions(ChatReference $chat, UserId|ChatId $by): void;

    public function approveJoinRequest(ChatReference $chat, UserId $user): void;

    public function declineJoinRequest(ChatReference $chat, UserId $user): void;

    /**
     * @throws TelegramExceptionInterface
     */
    public function answerJoinRequestQuery(JoinRequestQueryId $query, JoinRequestDecision $decision): void;

    /**
     * @throws TelegramExceptionInterface
     */
    public function showJoinRequestWebApp(JoinRequestQueryId $query, Url $url): void;
}
