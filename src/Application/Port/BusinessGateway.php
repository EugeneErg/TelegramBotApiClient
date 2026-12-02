<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Application\Port;

use EugeneErg\TelegramBotApiClient\Domain\Business\AcceptedGifts;
use EugeneErg\TelegramBotApiClient\Domain\Business\BusinessConnection;
use EugeneErg\TelegramBotApiClient\Domain\Chat\ChatId;
use EugeneErg\TelegramBotApiClient\Domain\Exception\TelegramExceptionInterface;
use EugeneErg\TelegramBotApiClient\Domain\File\LocalFile;
use EugeneErg\TelegramBotApiClient\Domain\Message\BusinessConnectionId;
use EugeneErg\TelegramBotApiClient\Domain\Message\MessageId;
use EugeneErg\TelegramBotApiClient\Domain\Payment\StarBalance;
use EugeneErg\TelegramBotApiClient\Domain\Shared\Duration;

/**
 * Managing a connected business account.
 *
 * @throws TelegramExceptionInterface from every method
 */
interface BusinessGateway
{
    public function connection(BusinessConnectionId $connection): BusinessConnection;

    public function markAsRead(BusinessConnectionId $connection, ChatId $chat, MessageId $message): void;

    /**
     * @param list<MessageId> $messages
     */
    public function deleteMessages(BusinessConnectionId $connection, array $messages): void;

    public function setName(BusinessConnectionId $connection, string $firstName, ?string $lastName): void;

    public function setUsername(BusinessConnectionId $connection, ?string $username): void;

    public function setBio(BusinessConnectionId $connection, ?string $bio): void;

    public function setProfilePhoto(BusinessConnectionId $connection, LocalFile $photo, bool $public): void;

    public function setProfileAnimation(BusinessConnectionId $connection, LocalFile $animation, ?Duration $mainFrame, bool $public): void;

    public function removeProfilePhoto(BusinessConnectionId $connection, bool $public): void;

    public function setGiftSettings(BusinessConnectionId $connection, bool $showGiftButton, AcceptedGifts $accepted): void;

    public function starBalance(BusinessConnectionId $connection): StarBalance;

    public function transferStars(BusinessConnectionId $connection, int $stars): void;
}
