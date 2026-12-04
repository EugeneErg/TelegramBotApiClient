<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Application\Port;

use EugeneErg\TelegramBotApiClient\Domain\Business\AcceptedGifts;
use EugeneErg\TelegramBotApiClient\Domain\Business\BusinessConnection;
use EugeneErg\TelegramBotApiClient\Domain\Chat\ChatId;
use EugeneErg\TelegramBotApiClient\Domain\Exception\TelegramExceptionInterface;
use EugeneErg\TelegramBotApiClient\Domain\File\LocalFile;
use EugeneErg\TelegramBotApiClient\Domain\Gift\GiftQuery;
use EugeneErg\TelegramBotApiClient\Domain\Gift\OwnedGiftId;
use EugeneErg\TelegramBotApiClient\Domain\Gift\OwnedGifts;
use EugeneErg\TelegramBotApiClient\Domain\Gift\SavedFilter;
use EugeneErg\TelegramBotApiClient\Domain\Message\BusinessConnectionId;
use EugeneErg\TelegramBotApiClient\Domain\Message\MessageId;
use EugeneErg\TelegramBotApiClient\Domain\Payment\StarBalance;
use EugeneErg\TelegramBotApiClient\Domain\Shared\Duration;
use EugeneErg\TelegramBotApiClient\Domain\Story\NewStory;
use EugeneErg\TelegramBotApiClient\Domain\Story\Story;
use EugeneErg\TelegramBotApiClient\Domain\Story\StoryId;
use EugeneErg\TelegramBotApiClient\Domain\Story\StoryPeriod;

/**
 * Managing a connected business account.
 *
 * @throws TelegramExceptionInterface from every method
 *
 * @internal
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

    public function gifts(BusinessConnectionId $connection, GiftQuery $query, SavedFilter $saved): OwnedGifts;

    public function convertGiftToStars(BusinessConnectionId $connection, OwnedGiftId $gift): void;

    public function upgradeGift(BusinessConnectionId $connection, OwnedGiftId $gift, bool $keepOriginalDetails, ?int $stars): void;

    public function transferGift(BusinessConnectionId $connection, OwnedGiftId $gift, ChatId $newOwner, ?int $stars): void;

    public function deleteGift(BusinessConnectionId $connection, OwnedGiftId $gift): void;

    public function postStory(BusinessConnectionId $connection, NewStory $story, StoryPeriod $period, bool $keepOnPage, bool $protect): Story;

    public function repostStory(BusinessConnectionId $connection, Story $story, StoryPeriod $period, bool $keepOnPage, bool $protect): Story;

    public function editStory(BusinessConnectionId $connection, StoryId $story, NewStory $content): Story;

    public function deleteStory(BusinessConnectionId $connection, StoryId $story): void;

    public function starBalance(BusinessConnectionId $connection): StarBalance;

    public function transferStars(BusinessConnectionId $connection, int $stars): void;
}
