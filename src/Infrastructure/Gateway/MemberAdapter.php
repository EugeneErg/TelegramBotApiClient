<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Infrastructure\Gateway;

use DateTimeImmutable;
use EugeneErg\TelegramBotApiClient\Application\Port\MemberGateway;
use EugeneErg\TelegramBotApiClient\Domain\Chat\ChatId;
use EugeneErg\TelegramBotApiClient\Domain\Chat\ChatReference;
use EugeneErg\TelegramBotApiClient\Domain\Chat\Invite\JoinRequestDecision;
use EugeneErg\TelegramBotApiClient\Domain\Chat\Invite\JoinRequestQueryId;
use EugeneErg\TelegramBotApiClient\Domain\Chat\Member\AdministratorRights;
use EugeneErg\TelegramBotApiClient\Domain\Chat\Member\ChatMember;
use EugeneErg\TelegramBotApiClient\Domain\Chat\Member\ChatPermissions;
use EugeneErg\TelegramBotApiClient\Domain\Message\MessageId;
use EugeneErg\TelegramBotApiClient\Domain\Shared\Url;
use EugeneErg\TelegramBotApiClient\Domain\User\UserId;
use EugeneErg\TelegramBotApiClient\Infrastructure\Mapping\Inbound;
use EugeneErg\TelegramBotApiClient\Infrastructure\Mapping\Outbound;
use EugeneErg\TelegramBotApiClient\Infrastructure\Mapping\Outbound\Flag;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Method as M;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\RawClientInterface;

/**
 * @internal
 */
final readonly class MemberAdapter implements MemberGateway
{
    public function __construct(
        private RawClientInterface $client,
        private Inbound\ChatMapper $inbound,
        private Outbound\ChatMapper $outbound,
        private Outbound\UserMapper $users,
    ) {}

    public function member(ChatReference $chat, UserId $user): ChatMember
    {
        return $this->inbound->member($this->client->call(new M\GetChatMember($this->users->chat($chat), $user->value)));
    }

    public function administrators(ChatReference $chat, bool $includeBots): array
    {
        return array_map(
            $this->inbound->member(...),
            $this->client->call(new M\GetChatAdministrators($this->users->chat($chat), Flag::orNull($includeBots))),
        );
    }

    public function ban(ChatReference $chat, UserId $user, ?DateTimeImmutable $until, bool $deleteMessages): void
    {
        $this->client->call(new M\BanChatMember($this->users->chat($chat), $user->value, $until?->getTimestamp(), Flag::orNull($deleteMessages)));
    }

    public function unban(ChatReference $chat, UserId $user, bool $onlyIfBanned): void
    {
        $this->client->call(new M\UnbanChatMember($this->users->chat($chat), $user->value, Flag::orNull($onlyIfBanned)));
    }

    public function restrict(ChatReference $chat, UserId $user, ChatPermissions $permissions, ?DateTimeImmutable $until): void
    {
        $this->client->call(new M\RestrictChatMember(
            chatId: $this->users->chat($chat),
            userId: $user->value,
            permissions: $this->outbound->permissions($permissions),
            useIndependentChatPermissions: true,
            untilDate: $until?->getTimestamp(),
        ));
    }

    public function promote(ChatReference $chat, UserId $user, AdministratorRights $rights): void
    {
        $this->client->call(new M\PromoteChatMember(...[
            'chatId' => $this->users->chat($chat),
            'userId' => $user->value,
            ...$this->outbound->rights($rights),
        ]));
    }

    public function setAdministratorTitle(ChatReference $chat, UserId $user, string $title): void
    {
        $this->client->call(new M\SetChatAdministratorCustomTitle($this->users->chat($chat), $user->value, $title));
    }

    public function setMemberTag(ChatReference $chat, UserId $user, ?string $tag): void
    {
        $this->client->call(new M\SetChatMemberTag($this->users->chat($chat), $user->value, $tag));
    }

    public function banSenderChat(ChatReference $chat, ChatId $sender): void
    {
        $this->client->call(new M\BanChatSenderChat($this->users->chat($chat), $sender->value));
    }

    public function unbanSenderChat(ChatReference $chat, ChatId $sender): void
    {
        $this->client->call(new M\UnbanChatSenderChat($this->users->chat($chat), $sender->value));
    }

    public function deleteReaction(ChatReference $chat, MessageId $message, UserId|ChatId $by): void
    {
        $this->client->call(new M\DeleteMessageReaction(
            chatId: $this->users->chat($chat),
            messageId: $message->value,
            userId: $by instanceof UserId ? $by->value : null,
            actorChatId: $by instanceof ChatId ? $by->value : null,
        ));
    }

    public function deleteAllReactions(ChatReference $chat, UserId|ChatId $by): void
    {
        $this->client->call(new M\DeleteAllMessageReactions(
            chatId: $this->users->chat($chat),
            userId: $by instanceof UserId ? $by->value : null,
            actorChatId: $by instanceof ChatId ? $by->value : null,
        ));
    }

    public function answerJoinRequestQuery(JoinRequestQueryId $query, JoinRequestDecision $decision): void
    {
        $this->client->call(new M\AnswerChatJoinRequestQuery($query->value, $decision->value));
    }

    public function showJoinRequestWebApp(JoinRequestQueryId $query, Url $url): void
    {
        $this->client->call(new M\SendChatJoinRequestWebApp($query->value, $url->value));
    }

    public function approveJoinRequest(ChatReference $chat, UserId $user): void
    {
        $this->client->call(new M\ApproveChatJoinRequest($this->users->chat($chat), $user->value));
    }

    public function declineJoinRequest(ChatReference $chat, UserId $user): void
    {
        $this->client->call(new M\DeclineChatJoinRequest($this->users->chat($chat), $user->value));
    }
}
