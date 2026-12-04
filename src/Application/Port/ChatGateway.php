<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Application\Port;

use EugeneErg\TelegramBotApiClient\Domain\Chat\ChatInfo;
use EugeneErg\TelegramBotApiClient\Domain\Chat\ChatReference;
use EugeneErg\TelegramBotApiClient\Domain\Chat\Invite\InviteLink;
use EugeneErg\TelegramBotApiClient\Domain\Chat\Invite\NewInviteLink;
use EugeneErg\TelegramBotApiClient\Domain\Chat\Member\ChatPermissions;
use EugeneErg\TelegramBotApiClient\Domain\Exception\TelegramExceptionInterface;
use EugeneErg\TelegramBotApiClient\Domain\File\LocalFile;

/**
 * The chat itself: information, settings and invite links.
 *
 * @throws TelegramExceptionInterface from every method
 *
 * @internal
 */
interface ChatGateway
{
    public function info(ChatReference $chat): ChatInfo;

    public function memberCount(ChatReference $chat): int;

    public function setPermissions(ChatReference $chat, ChatPermissions $permissions): void;

    public function setPhoto(ChatReference $chat, LocalFile $photo): void;

    public function deletePhoto(ChatReference $chat): void;

    public function setTitle(ChatReference $chat, string $title): void;

    public function setDescription(ChatReference $chat, ?string $description): void;

    public function setStickerSet(ChatReference $chat, string $name): void;

    public function deleteStickerSet(ChatReference $chat): void;

    public function unpinAllMessages(ChatReference $chat): void;

    public function leave(ChatReference $chat): void;

    public function replacePrimaryInviteLink(ChatReference $chat): string;

    public function createInviteLink(ChatReference $chat, NewInviteLink $settings): InviteLink;

    public function editInviteLink(ChatReference $chat, string $link, NewInviteLink $settings): InviteLink;

    public function createSubscriptionInviteLink(ChatReference $chat, int $starsPerMonth, ?string $name): InviteLink;

    public function editSubscriptionInviteLink(ChatReference $chat, string $link, ?string $name): InviteLink;

    public function revokeInviteLink(ChatReference $chat, string $link): InviteLink;
}
