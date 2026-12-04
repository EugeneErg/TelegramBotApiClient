<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Application\Port;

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
use EugeneErg\TelegramBotApiClient\Domain\User\UserId;

/**
 * Gifts sent by the bot and owned by users and chats.
 *
 * @throws TelegramExceptionInterface from every method
 *
 * @internal
 */
interface GiftGateway
{
    /**
     * @return list<Gift>
     */
    public function available(): array;

    public function send(UserId|ChatReference $to, GiftId $gift, ?MessageText $text, bool $payForUpgrade): void;

    public function giftPremium(UserId $user, PremiumPeriod $period, ?MessageText $text): void;

    public function ofUser(UserId $user, GiftQuery $query): OwnedGifts;

    public function ofChat(ChatReference $chat, GiftQuery $query, SavedFilter $saved): OwnedGifts;

    public function unique(string $name): UniqueGift;
}
