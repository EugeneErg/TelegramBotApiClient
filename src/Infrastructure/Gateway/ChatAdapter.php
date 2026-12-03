<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Infrastructure\Gateway;

use EugeneErg\TelegramBotApiClient\Application\Port\ChatGateway;
use EugeneErg\TelegramBotApiClient\Domain\Chat\ChatInfo;
use EugeneErg\TelegramBotApiClient\Domain\Chat\ChatReference;
use EugeneErg\TelegramBotApiClient\Domain\Chat\Invite\InviteLink;
use EugeneErg\TelegramBotApiClient\Domain\Chat\Invite\NewInviteLink;
use EugeneErg\TelegramBotApiClient\Domain\Chat\Member\ChatPermissions;
use EugeneErg\TelegramBotApiClient\Domain\File\LocalFile;
use EugeneErg\TelegramBotApiClient\Infrastructure\Mapping\Inbound;
use EugeneErg\TelegramBotApiClient\Infrastructure\Mapping\Outbound;
use EugeneErg\TelegramBotApiClient\Infrastructure\Mapping\Outbound\Flag;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Method as M;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\RawClientInterface;

/**
 * @internal
 */
final readonly class ChatAdapter implements ChatGateway
{
    /** The only subscription period Telegram supports. */
    private const MONTHLY_SUBSCRIPTION = 2592000;

    public function __construct(
        private RawClientInterface $client,
        private Inbound\ChatMapper $inbound,
        private Outbound\ChatMapper $outbound,
        private Outbound\UserMapper $users,
        private Outbound\FileMapper $files,
    ) {}

    public function info(ChatReference $chat): ChatInfo
    {
        return $this->inbound->info($this->client->call(new M\GetChat($this->users->chat($chat))));
    }

    public function memberCount(ChatReference $chat): int
    {
        return $this->client->call(new M\GetChatMemberCount($this->users->chat($chat)));
    }

    public function setPermissions(ChatReference $chat, ChatPermissions $permissions): void
    {
        $this->client->call(new M\SetChatPermissions($this->users->chat($chat), $this->outbound->permissions($permissions), true));
    }

    public function setPhoto(ChatReference $chat, LocalFile $photo): void
    {
        $this->client->call(new M\SetChatPhoto($this->users->chat($chat), $this->files->upload($photo)));
    }

    public function deletePhoto(ChatReference $chat): void
    {
        $this->client->call(new M\DeleteChatPhoto($this->users->chat($chat)));
    }

    public function setTitle(ChatReference $chat, string $title): void
    {
        $this->client->call(new M\SetChatTitle($this->users->chat($chat), $title));
    }

    public function setDescription(ChatReference $chat, ?string $description): void
    {
        $this->client->call(new M\SetChatDescription($this->users->chat($chat), $description));
    }

    public function setStickerSet(ChatReference $chat, string $name): void
    {
        $this->client->call(new M\SetChatStickerSet($this->users->chat($chat), $name));
    }

    public function deleteStickerSet(ChatReference $chat): void
    {
        $this->client->call(new M\DeleteChatStickerSet($this->users->chat($chat)));
    }

    public function unpinAllMessages(ChatReference $chat): void
    {
        $this->client->call(new M\UnpinAllChatMessages($this->users->chat($chat)));
    }

    public function leave(ChatReference $chat): void
    {
        $this->client->call(new M\LeaveChat($this->users->chat($chat)));
    }

    public function replacePrimaryInviteLink(ChatReference $chat): string
    {
        return $this->client->call(new M\ExportChatInviteLink($this->users->chat($chat)));
    }

    public function createInviteLink(ChatReference $chat, NewInviteLink $settings): InviteLink
    {
        return $this->inbound->inviteLink($this->client->call(new M\CreateChatInviteLink(
            chatId: $this->users->chat($chat),
            name: $settings->name,
            expireDate: $settings->expiresAt?->getTimestamp(),
            memberLimit: $settings->memberLimit,
            createsJoinRequest: Flag::orNull($settings->requiresApproval),
        )));
    }

    public function editInviteLink(ChatReference $chat, string $link, NewInviteLink $settings): InviteLink
    {
        return $this->inbound->inviteLink($this->client->call(new M\EditChatInviteLink(
            chatId: $this->users->chat($chat),
            inviteLink: $link,
            name: $settings->name,
            expireDate: $settings->expiresAt?->getTimestamp(),
            memberLimit: $settings->memberLimit,
            // Explicit, so that editing can also turn approval off.
            createsJoinRequest: $settings->requiresApproval,
        )));
    }

    public function createSubscriptionInviteLink(ChatReference $chat, int $starsPerMonth, ?string $name): InviteLink
    {
        return $this->inbound->inviteLink($this->client->call(new M\CreateChatSubscriptionInviteLink(
            chatId: $this->users->chat($chat),
            subscriptionPeriod: self::MONTHLY_SUBSCRIPTION,
            subscriptionPrice: $starsPerMonth,
            name: $name,
        )));
    }

    public function editSubscriptionInviteLink(ChatReference $chat, string $link, ?string $name): InviteLink
    {
        return $this->inbound->inviteLink($this->client->call(new M\EditChatSubscriptionInviteLink($this->users->chat($chat), $link, $name)));
    }

    public function revokeInviteLink(ChatReference $chat, string $link): InviteLink
    {
        return $this->inbound->inviteLink($this->client->call(new M\RevokeChatInviteLink($this->users->chat($chat), $link)));
    }
}
