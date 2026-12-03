<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Infrastructure\Gateway;

use EugeneErg\TelegramBotApiClient\Application\Port\BusinessGateway;
use EugeneErg\TelegramBotApiClient\Domain\Business\AcceptedGifts;
use EugeneErg\TelegramBotApiClient\Domain\Business\BusinessConnection;
use EugeneErg\TelegramBotApiClient\Domain\Chat\ChatId;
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
use EugeneErg\TelegramBotApiClient\Infrastructure\Mapping\Inbound\BusinessMapper;
use EugeneErg\TelegramBotApiClient\Infrastructure\Mapping\Inbound\GiftMapper;
use EugeneErg\TelegramBotApiClient\Infrastructure\Mapping\Inbound\UserMapper;
use EugeneErg\TelegramBotApiClient\Infrastructure\Mapping\Outbound\FileMapper;
use EugeneErg\TelegramBotApiClient\Infrastructure\Mapping\Outbound\Flag;
use EugeneErg\TelegramBotApiClient\Infrastructure\Mapping\Outbound\StoryMapper;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Method as M;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\RawClientInterface;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Type as W;

/**
 * @internal
 */
final readonly class BusinessAdapter implements BusinessGateway
{
    public function __construct(
        private RawClientInterface $client,
        private BusinessMapper $business,
        private FileMapper $files,
        private GiftMapper $gifts,
        private StoryMapper $stories,
        private UserMapper $users,
    ) {}

    public function connection(BusinessConnectionId $connection): BusinessConnection
    {
        return $this->business->connection($this->client->call(new M\GetBusinessConnection($connection->value)));
    }

    public function markAsRead(BusinessConnectionId $connection, ChatId $chat, MessageId $message): void
    {
        $this->client->call(new M\ReadBusinessMessage($connection->value, $chat->value, $message->value));
    }

    public function deleteMessages(BusinessConnectionId $connection, array $messages): void
    {
        $this->client->call(new M\DeleteBusinessMessages($connection->value, array_map(static fn(MessageId $id): int => $id->value, $messages)));
    }

    public function setName(BusinessConnectionId $connection, string $firstName, ?string $lastName): void
    {
        $this->client->call(new M\SetBusinessAccountName($connection->value, $firstName, $lastName));
    }

    public function setUsername(BusinessConnectionId $connection, ?string $username): void
    {
        $this->client->call(new M\SetBusinessAccountUsername($connection->value, $username));
    }

    public function setBio(BusinessConnectionId $connection, ?string $bio): void
    {
        $this->client->call(new M\SetBusinessAccountBio($connection->value, $bio));
    }

    public function setProfilePhoto(BusinessConnectionId $connection, LocalFile $photo, bool $public): void
    {
        $this->client->call(new M\SetBusinessAccountProfilePhoto($connection->value, new W\InputProfilePhotoStatic($this->files->upload($photo)), Flag::orNull($public)));
    }

    public function setProfileAnimation(BusinessConnectionId $connection, LocalFile $animation, ?Duration $mainFrame, bool $public): void
    {
        $this->client->call(new M\SetBusinessAccountProfilePhoto(
            $connection->value,
            new W\InputProfilePhotoAnimated($this->files->upload($animation), $mainFrame === null ? null : (float) $mainFrame->seconds),
            Flag::orNull($public),
        ));
    }

    public function removeProfilePhoto(BusinessConnectionId $connection, bool $public): void
    {
        $this->client->call(new M\RemoveBusinessAccountProfilePhoto($connection->value, Flag::orNull($public)));
    }

    public function setGiftSettings(BusinessConnectionId $connection, bool $showGiftButton, AcceptedGifts $accepted): void
    {
        $this->client->call(new M\SetBusinessAccountGiftSettings($connection->value, $showGiftButton, new W\AcceptedGiftTypes(
            unlimitedGifts: $accepted->unlimited,
            limitedGifts: $accepted->limited,
            uniqueGifts: $accepted->unique,
            premiumSubscription: $accepted->premiumSubscription,
            giftsFromChannels: $accepted->fromChannels,
        )));
    }

    public function gifts(BusinessConnectionId $connection, GiftQuery $query, SavedFilter $saved): OwnedGifts
    {
        return $this->gifts->ownedGifts($this->client->call(new M\GetBusinessAccountGifts(...[
            'businessConnectionId' => $connection->value,
            ...GiftAdapter::saved($saved),
            ...GiftAdapter::query($query),
        ])));
    }

    public function convertGiftToStars(BusinessConnectionId $connection, OwnedGiftId $gift): void
    {
        $this->client->call(new M\ConvertGiftToStars($connection->value, $gift->value));
    }

    public function upgradeGift(BusinessConnectionId $connection, OwnedGiftId $gift, bool $keepOriginalDetails, ?int $stars): void
    {
        $this->client->call(new M\UpgradeGift($connection->value, $gift->value, Flag::orNull($keepOriginalDetails), $stars));
    }

    public function transferGift(BusinessConnectionId $connection, OwnedGiftId $gift, ChatId $newOwner, ?int $stars): void
    {
        $this->client->call(new M\TransferGift($connection->value, $gift->value, $newOwner->value, $stars));
    }

    public function deleteGift(BusinessConnectionId $connection, OwnedGiftId $gift): void
    {
        $this->client->call(new M\DeleteBusinessAccountGift($connection->value, $gift->value));
    }

    public function postStory(BusinessConnectionId $connection, NewStory $story, StoryPeriod $period, bool $keepOnPage, bool $protect): Story
    {
        return $this->story($this->client->call(new M\PostStory(...[
            'businessConnectionId' => $connection->value,
            'content' => $this->stories->media($story->media),
            'activePeriod' => $period->value,
            ...$this->stories->details($story),
            'postToChatPage' => Flag::orNull($keepOnPage),
            'protectContent' => Flag::orNull($protect),
        ])));
    }

    public function repostStory(BusinessConnectionId $connection, Story $story, StoryPeriod $period, bool $keepOnPage, bool $protect): Story
    {
        return $this->story($this->client->call(new M\RepostStory(
            businessConnectionId: $connection->value,
            fromChatId: $story->chat->id->value,
            fromStoryId: $story->id->value,
            activePeriod: $period->value,
            postToChatPage: Flag::orNull($keepOnPage),
            protectContent: Flag::orNull($protect),
        )));
    }

    public function editStory(BusinessConnectionId $connection, StoryId $story, NewStory $content): Story
    {
        return $this->story($this->client->call(new M\EditStory(...[
            'businessConnectionId' => $connection->value,
            'storyId' => $story->value,
            'content' => $this->stories->media($content->media),
            ...$this->stories->details($content),
        ])));
    }

    public function deleteStory(BusinessConnectionId $connection, StoryId $story): void
    {
        $this->client->call(new M\DeleteStory($connection->value, $story->value));
    }

    private function story(W\Story $story): Story
    {
        return new Story($this->users->chat($story->chat), new StoryId($story->id));
    }

    public function starBalance(BusinessConnectionId $connection): StarBalance
    {
        $amount = $this->client->call(new M\GetBusinessAccountStarBalance($connection->value));

        return new StarBalance($amount->amount, $amount->nanostarAmount ?? 0);
    }

    public function transferStars(BusinessConnectionId $connection, int $stars): void
    {
        $this->client->call(new M\TransferBusinessAccountStars($connection->value, $stars));
    }
}
