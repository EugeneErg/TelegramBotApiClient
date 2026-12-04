<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Application;

use EugeneErg\TelegramBotApiClient\Application\Port\GiftGateway;
use EugeneErg\TelegramBotApiClient\Domain\Chat\Chat;
use EugeneErg\TelegramBotApiClient\Domain\Chat\ChatReference;
use EugeneErg\TelegramBotApiClient\Domain\Exception\TelegramExceptionInterface;
use EugeneErg\TelegramBotApiClient\Domain\Gift\Gift;
use EugeneErg\TelegramBotApiClient\Domain\Gift\GiftId;
use EugeneErg\TelegramBotApiClient\Domain\Gift\GiftQuery;
use EugeneErg\TelegramBotApiClient\Domain\Gift\OwnedGifts;
use EugeneErg\TelegramBotApiClient\Domain\Gift\PremiumPeriod;
use EugeneErg\TelegramBotApiClient\Domain\Gift\SavedFilter;
use EugeneErg\TelegramBotApiClient\Domain\Gift\UniqueGift;
use EugeneErg\TelegramBotApiClient\Domain\Text\MessageText;
use EugeneErg\TelegramBotApiClient\Domain\User\User;
use EugeneErg\TelegramBotApiClient\Domain\User\UserId;
use InvalidArgumentException;

/**
 * Gifts: $bot->gifts()->send($user, $gift). Gifts are paid from the bot's Telegram Stars balance.
 * A recipient is a user or a channel; a plain int is not accepted, as it could be either.
 */
final readonly class Gifts
{
    /**
     * @internal created by Telegram; use Telegram::bot() and the methods that return this object
     */
    public function __construct(private GiftGateway $gifts) {}

    /**
     * Gifts the bot can send.
     *
     *
     * @throws TelegramExceptionInterface
     *
     * @return list<Gift>
     */
    public function available(): array
    {
        return $this->gifts->available();
    }

    /**
     * @param MessageText|string|null $text 0-128 characters; only bold, italic, underline, strikethrough,
     *                                      spoiler, custom emoji and date-time formatting is kept
     * @param bool $payForUpgrade pay for the upgrade to a unique gift, so it is free for the receiver
     *
     * @throws TelegramExceptionInterface
     */
    public function send(User|UserId|Chat|ChatReference $to, Gift|GiftId $gift, MessageText|string|null $text = null, bool $payForUpgrade = false): void
    {
        $this->gifts->send(
            match (true) {
                $to instanceof User => $to->id,
                $to instanceof Chat => $to->id,
                default => $to,
            },
            $gift instanceof Gift ? $gift->id : $gift,
            self::text($text),
            $payForUpgrade,
        );
    }

    /**
     * Gifts a Telegram Premium subscription for its fixed price in Telegram Stars.
     *
     * @throws TelegramExceptionInterface
     */
    public function giftPremium(User|UserId $user, PremiumPeriod $period, MessageText|string|null $text = null): void
    {
        $this->gifts->giftPremium($user instanceof User ? $user->id : $user, $period, self::text($text));
    }

    /**
     * @throws TelegramExceptionInterface
     */
    public function ofUser(User|UserId $user, GiftQuery $query = new GiftQuery()): OwnedGifts
    {
        return $this->gifts->ofUser($user instanceof User ? $user->id : $user, $query);
    }

    /**
     * @throws TelegramExceptionInterface
     */
    public function ofChat(Chat|ChatReference $chat, GiftQuery $query = new GiftQuery(), SavedFilter $saved = SavedFilter::All): OwnedGifts
    {
        return $this->gifts->ofChat($chat instanceof Chat ? $chat->id : $chat, $query, $saved);
    }

    /**
     * @param string $name as in t.me/nft/<name>
     *
     * @throws TelegramExceptionInterface
     */
    public function unique(string $name): UniqueGift
    {
        if ($name === '') {
            throw new InvalidArgumentException('Unique gift name must not be empty.');
        }

        return $this->gifts->unique($name);
    }

    private static function text(MessageText|string|null $text): ?MessageText
    {
        if ($text === null) {
            return null;
        }

        $text = MessageText::of($text);

        if (mb_strlen($text->text) > 128) {
            throw new InvalidArgumentException('Gift text must be at most 128 characters.');
        }

        return $text;
    }
}
