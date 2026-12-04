<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Application;

use EugeneErg\TelegramBotApiClient\Application\Port\BusinessGateway;
use EugeneErg\TelegramBotApiClient\Domain\Business\AcceptedGifts;
use EugeneErg\TelegramBotApiClient\Domain\Business\BusinessConnection;
use EugeneErg\TelegramBotApiClient\Domain\Chat\Chat;
use EugeneErg\TelegramBotApiClient\Domain\Chat\ChatId;
use EugeneErg\TelegramBotApiClient\Domain\Exception\TelegramExceptionInterface;
use EugeneErg\TelegramBotApiClient\Domain\File\LocalFile;
use EugeneErg\TelegramBotApiClient\Domain\Gift\GiftQuery;
use EugeneErg\TelegramBotApiClient\Domain\Gift\OwnedGift;
use EugeneErg\TelegramBotApiClient\Domain\Gift\OwnedGiftId;
use EugeneErg\TelegramBotApiClient\Domain\Gift\OwnedGifts;
use EugeneErg\TelegramBotApiClient\Domain\Gift\SavedFilter;
use EugeneErg\TelegramBotApiClient\Domain\Message\BusinessConnectionId;
use EugeneErg\TelegramBotApiClient\Domain\Message\Message;
use EugeneErg\TelegramBotApiClient\Domain\Message\MessageId;
use EugeneErg\TelegramBotApiClient\Domain\Payment\StarBalance;
use EugeneErg\TelegramBotApiClient\Domain\Shared\Duration;
use EugeneErg\TelegramBotApiClient\Domain\Shared\Elements;
use EugeneErg\TelegramBotApiClient\Domain\Story\NewStory;
use EugeneErg\TelegramBotApiClient\Domain\Story\Story;
use EugeneErg\TelegramBotApiClient\Domain\Story\StoryId;
use EugeneErg\TelegramBotApiClient\Domain\Story\StoryPeriod;
use InvalidArgumentException;

/**
 * Managing a business account the bot is connected to: $bot->business($connection)->setBio('...').
 * Each action needs the matching {@see \EugeneErg\TelegramBotApiClient\Domain\Business\BusinessRight}.
 * To send messages on behalf of the account, reply to its messages or use SendOptions::forBusinessConnection().
 */
final readonly class BusinessActions
{
    /**
     * @internal created by Telegram; use Telegram::bot() and the methods that return this object
     */
    public function __construct(
        public BusinessConnectionId $connection,
        private BusinessGateway $business,
    ) {}

    /**
     * @throws TelegramExceptionInterface
     */
    public function connection(): BusinessConnection
    {
        return $this->business->connection($this->connection);
    }

    /**
     * Marks an incoming message as read; the chat must have been active in the last 24 hours.
     *
     * @throws TelegramExceptionInterface
     */
    public function markAsRead(Message $message): void
    {
        $this->business->markAsRead($this->connection, $message->chat->id, $message->id);
    }

    /**
     * Deletes 1-100 messages of one chat.
     *
     * @param non-empty-list<MessageId|int> $messages
     *
     * @throws TelegramExceptionInterface
     */
    public function deleteMessages(array $messages): void
    {
        Elements::check($messages, 'Messages', MessageId::class, 'int');

        if ($messages === [] || count($messages) > 100) {
            throw new InvalidArgumentException('Pass 1-100 messages.');
        }

        $this->business->deleteMessages($this->connection, array_values(array_map(static fn(MessageId|int $id): MessageId => is_int($id) ? new MessageId($id) : $id, $messages)));
    }

    /**
     * @param string $firstName 1-64 characters
     * @param ?string $lastName 0-64 characters
     *
     * @throws TelegramExceptionInterface
     */
    public function setName(string $firstName, ?string $lastName = null): void
    {
        if ($firstName === '') {
            throw new InvalidArgumentException('First name must not be empty.');
        }

        self::maxLength($firstName, 64, 'First name');
        self::maxLength($lastName ?? '', 64, 'Last name');
        $this->business->setName($this->connection, $firstName, $lastName);
    }

    /**
     * @param ?string $username 0-32 characters; null removes the username
     *
     * @throws TelegramExceptionInterface
     */
    public function setUsername(?string $username): void
    {
        self::maxLength($username ?? '', 32, 'Username');
        $this->business->setUsername($this->connection, $username === null ? null : ltrim($username, '@'));
    }

    /**
     * @param ?string $bio 0-140 characters; null removes the bio
     *
     * @throws TelegramExceptionInterface
     */
    public function setBio(?string $bio): void
    {
        self::maxLength($bio ?? '', 140, 'Bio');
        $this->business->setBio($this->connection, $bio);
    }

    /**
     * @param bool $public the public photo, visible even when the main one is hidden by privacy settings
     *
     * @throws TelegramExceptionInterface
     */
    public function setProfilePhoto(LocalFile $photo, bool $public = false): void
    {
        $this->business->setProfilePhoto($this->connection, $photo, $public);
    }

    /**
     * @param LocalFile $animation MPEG4 video
     * @param ?Duration $mainFrame moment of the frame used as a static photo
     *
     * @throws TelegramExceptionInterface
     */
    public function setProfileAnimation(LocalFile $animation, ?Duration $mainFrame = null, bool $public = false): void
    {
        $this->business->setProfileAnimation($this->connection, $animation, $mainFrame, $public);
    }

    /**
     * @throws TelegramExceptionInterface
     */
    public function removeProfilePhoto(bool $public = false): void
    {
        $this->business->removeProfilePhoto($this->connection, $public);
    }

    /**
     * @param bool $showGiftButton always show the gift button in the input field
     *
     * @throws TelegramExceptionInterface
     */
    public function setGiftSettings(AcceptedGifts $accepted, bool $showGiftButton = false): void
    {
        $this->business->setGiftSettings($this->connection, $showGiftButton, $accepted);
    }

    /**
     * Gifts received by the business account.
     *
     * @throws TelegramExceptionInterface
     */
    public function gifts(GiftQuery $query = new GiftQuery(), SavedFilter $saved = SavedFilter::All): OwnedGifts
    {
        return $this->business->gifts($this->connection, $query, $saved);
    }

    /**
     * @throws TelegramExceptionInterface
     */
    public function convertGiftToStars(OwnedGift|OwnedGiftId $gift): void
    {
        $this->business->convertGiftToStars($this->connection, self::gift($gift));
    }

    /**
     * Upgrades a regular gift to a unique one.
     *
     * @param bool $keepOriginalDetails keep the text, sender and receiver of the original gift
     * @param ?int $stars stars paid from the account's balance; 0 when the upgrade is prepaid
     *
     * @throws TelegramExceptionInterface
     */
    public function upgradeGift(OwnedGift|OwnedGiftId $gift, bool $keepOriginalDetails = false, ?int $stars = null): void
    {
        $this->business->upgradeGift($this->connection, self::gift($gift), $keepOriginalDetails, $stars);
    }

    /**
     * Transfers a unique gift to a chat active in the last 24 hours.
     *
     * @param ?int $stars transfer price paid from the account's balance
     *
     * @throws TelegramExceptionInterface
     */
    public function transferGift(OwnedGift|OwnedGiftId $gift, Chat|ChatId $newOwner, ?int $stars = null): void
    {
        $this->business->transferGift($this->connection, self::gift($gift), $newOwner instanceof Chat ? $newOwner->id : $newOwner, $stars);
    }

    /**
     * @throws TelegramExceptionInterface
     */
    public function deleteGift(OwnedGift|OwnedGiftId $gift): void
    {
        $this->business->deleteGift($this->connection, self::gift($gift));
    }

    /**
     * Posts a story on behalf of the business account.
     *
     * @param bool $keepOnPage keep the story on the profile after it expires
     * @param bool $protect forbid forwarding and screenshots
     *
     * @throws TelegramExceptionInterface
     */
    public function postStory(NewStory $story, StoryPeriod $period = StoryPeriod::OneDay, bool $keepOnPage = false, bool $protect = false): Story
    {
        return $this->business->postStory($this->connection, $story, $period, $keepOnPage, $protect);
    }

    /**
     * Reposts a story of another chat managed by the bot.
     *
     * @throws TelegramExceptionInterface
     */
    public function repostStory(Story $story, StoryPeriod $period = StoryPeriod::OneDay, bool $keepOnPage = false, bool $protect = false): Story
    {
        return $this->business->repostStory($this->connection, $story, $period, $keepOnPage, $protect);
    }

    /**
     * Replaces the content of a story posted by the bot.
     *
     * @throws TelegramExceptionInterface
     */
    public function editStory(Story|StoryId $story, NewStory $content): Story
    {
        return $this->business->editStory($this->connection, $story instanceof Story ? $story->id : $story, $content);
    }

    /**
     * @throws TelegramExceptionInterface
     */
    public function deleteStory(Story|StoryId $story): void
    {
        $this->business->deleteStory($this->connection, $story instanceof Story ? $story->id : $story);
    }

    /**
     * @throws TelegramExceptionInterface
     */
    public function starBalance(): StarBalance
    {
        return $this->business->starBalance($this->connection);
    }

    /**
     * Transfers Telegram Stars from the business account to the bot.
     *
     * @param int $stars 1-10000
     *
     * @throws TelegramExceptionInterface
     */
    public function transferStarsToBot(int $stars): void
    {
        if ($stars < 1 || $stars > 10000) {
            throw new InvalidArgumentException('1-10000 Telegram Stars can be transferred at a time.');
        }

        $this->business->transferStars($this->connection, $stars);
    }

    private static function gift(OwnedGift|OwnedGiftId $gift): OwnedGiftId
    {
        return $gift instanceof OwnedGift
            ? $gift->id() ?? throw new InvalidArgumentException('Only gifts of business accounts the bot manages have an id.')
            : $gift;
    }

    private static function maxLength(string $value, int $max, string $what): void
    {
        if (mb_strlen($value) > $max) {
            throw new InvalidArgumentException(sprintf('%s must be at most %d characters.', $what, $max));
        }
    }
}
