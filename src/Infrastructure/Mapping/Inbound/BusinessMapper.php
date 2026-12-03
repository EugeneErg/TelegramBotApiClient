<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Infrastructure\Mapping\Inbound;

use EugeneErg\TelegramBotApiClient\Domain\Business\BusinessConnection;
use EugeneErg\TelegramBotApiClient\Domain\Business\BusinessRight;
use EugeneErg\TelegramBotApiClient\Domain\Business\BusinessRights;
use EugeneErg\TelegramBotApiClient\Domain\Business\DeletedBusinessMessages;
use EugeneErg\TelegramBotApiClient\Domain\Chat\ChatId;
use EugeneErg\TelegramBotApiClient\Domain\Message\BusinessConnectionId;
use EugeneErg\TelegramBotApiClient\Domain\Message\MessageId;
use EugeneErg\TelegramBotApiClient\Infrastructure\Exception\MappingException;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Type as W;

/**
 * @internal
 */
final readonly class BusinessMapper
{
    public function __construct(private UserMapper $users) {}

    public function connection(W\BusinessConnection $connection): BusinessConnection
    {
        $raw = $connection->rights;

        return new BusinessConnection(
            new BusinessConnectionId($connection->id),
            $this->users->user($connection->user),
            new ChatId($connection->userChatId),
            UserMapper::date($connection->date),
            $raw === null ? new BusinessRights() : new BusinessRights(...array_filter([
                $raw->canReply === true ? BusinessRight::Reply : null,
                $raw->canReadMessages === true ? BusinessRight::ReadMessages : null,
                $raw->canDeleteSentMessages === true ? BusinessRight::DeleteSentMessages : null,
                $raw->canDeleteAllMessages === true ? BusinessRight::DeleteAllMessages : null,
                $raw->canEditName === true ? BusinessRight::EditName : null,
                $raw->canEditBio === true ? BusinessRight::EditBio : null,
                $raw->canEditProfilePhoto === true ? BusinessRight::EditProfilePhoto : null,
                $raw->canEditUsername === true ? BusinessRight::EditUsername : null,
                $raw->canChangeGiftSettings === true ? BusinessRight::ChangeGiftSettings : null,
                $raw->canViewGiftsAndStars === true ? BusinessRight::ViewGiftsAndStars : null,
                $raw->canConvertGiftsToStars === true ? BusinessRight::ConvertGiftsToStars : null,
                $raw->canTransferAndUpgradeGifts === true ? BusinessRight::TransferAndUpgradeGifts : null,
                $raw->canTransferStars === true ? BusinessRight::TransferStars : null,
                $raw->canManageStories === true ? BusinessRight::ManageStories : null,
            ])),
            $connection->isEnabled,
        );
    }

    public function deleted(W\BusinessMessagesDeleted $deleted): DeletedBusinessMessages
    {
        if ($deleted->messageIds === []) {
            throw MappingException::because('Deleted business messages come without ids.');
        }

        return new DeletedBusinessMessages(
            new BusinessConnectionId($deleted->businessConnectionId),
            $this->users->chat($deleted->chat),
            array_map(static fn(int $id): MessageId => new MessageId($id), $deleted->messageIds),
        );
    }
}
