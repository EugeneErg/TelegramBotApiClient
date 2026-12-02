<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Tests\Unit\Application;

use EugeneErg\TelegramBotApiClient\Domain\Chat\ChatId;
use EugeneErg\TelegramBotApiClient\Domain\Chat\ChatUsername;
use EugeneErg\TelegramBotApiClient\Domain\Gift\GiftId;
use EugeneErg\TelegramBotApiClient\Domain\Gift\GiftQuery;
use EugeneErg\TelegramBotApiClient\Domain\Gift\OwnedGiftId;
use EugeneErg\TelegramBotApiClient\Domain\Gift\OwnedRegularGift;
use EugeneErg\TelegramBotApiClient\Domain\Gift\OwnedUniqueGift;
use EugeneErg\TelegramBotApiClient\Domain\Gift\PremiumPeriod;
use EugeneErg\TelegramBotApiClient\Domain\Gift\SavedFilter;
use EugeneErg\TelegramBotApiClient\Domain\Message\BusinessConnectionId;
use EugeneErg\TelegramBotApiClient\Domain\Message\Content\Service\GiftReceived;
use EugeneErg\TelegramBotApiClient\Domain\Message\Content\Service\UniqueGiftReceived;
use EugeneErg\TelegramBotApiClient\Domain\User\UserId;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Method as M;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Type as W;
use EugeneErg\TelegramBotApiClient\Tests\Double\FakeRawClient;
use EugeneErg\TelegramBotApiClient\Tests\Double\Fixtures;
use EugeneErg\TelegramBotApiClient\Tests\Double\Gateways;
use EugeneErg\TelegramBotApiClient\Tests\Double\Mappers;
use EugeneErg\TelegramBotApiClient\Tests\Double\Wire;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class GiftsTest extends TestCase
{
    private const STICKER = ['file_id' => 's', 'file_unique_id' => 'su', 'type' => 'regular', 'width' => 1, 'height' => 1, 'is_animated' => false, 'is_video' => false];

    private const GIFT = ['id' => 'g1', 'sticker' => self::STICKER, 'star_count' => 50, 'upgrade_star_count' => 25, 'total_count' => 1000, 'remaining_count' => 10];

    private const UNIQUE = [
        'gift_id' => 'g1', 'base_name' => 'Cake', 'name' => 'Cake-42', 'number' => 42,
        'model' => ['name' => 'Choco', 'sticker' => self::STICKER, 'rarity_per_mille' => 15],
        'symbol' => ['name' => 'Star', 'sticker' => self::STICKER, 'rarity_per_mille' => 5],
        'backdrop' => ['name' => 'Night', 'colors' => ['center_color' => 1, 'edge_color' => 2, 'symbol_color' => 3, 'text_color' => 4], 'rarity_per_mille' => 20],
    ];

    public function testCatalogAndSending(): void
    {
        $client = new FakeRawClient(static fn(): W\Gifts => Wire::hydrate(['gifts' => [self::GIFT]], W\Gifts::class));
        $gifts = Gateways::bot($client)->gifts();

        $available = $gifts->available();
        self::assertSame(50, $available[0]->stars);
        self::assertSame(10, $available[0]->limit?->remaining);

        $client = new FakeRawClient(static fn(): bool => true);
        $gifts = Gateways::bot($client)->gifts();
        $gifts->send(new UserId(7), $available[0], 'С днём рождения', payForUpgrade: true);
        $gifts->send(new ChatUsername('@channel'), new GiftId('g1'));
        $gifts->giftPremium(new UserId(7), PremiumPeriod::SixMonths);

        self::assertEquals([
            new M\SendGift(userId: 7, giftId: 'g1', payForUpgrade: true, text: 'С днём рождения'),
            new M\SendGift(chatId: '@channel', giftId: 'g1'),
            new M\GiftPremiumSubscription(7, 6, 1500),
        ], $client->calls);
    }

    public function testOwnedGifts(): void
    {
        $client = new FakeRawClient(static fn(): W\OwnedGifts => Wire::hydrate(['total_count' => 2, 'next_offset' => 'n', 'gifts' => [
            ['type' => 'regular', 'gift' => self::GIFT, 'send_date' => 1700000000, 'sender_user' => Fixtures::user(), 'text' => 'Hi', 'can_be_upgraded' => true],
            ['type' => 'unique', 'gift' => self::UNIQUE, 'send_date' => 1700000000, 'owned_gift_id' => 'o1', 'can_be_transferred' => true, 'transfer_star_count' => 25],
        ]], W\OwnedGifts::class));
        $gifts = Gateways::bot($client)->gifts();

        $page = $gifts->ofChat(new ChatId(-1), new GiftQuery(unique: false, sortByPrice: true, limit: 10), SavedFilter::SavedOnly);

        self::assertSame(2, $page->total);
        self::assertSame('n', $page->nextOffset);
        self::assertInstanceOf(OwnedRegularGift::class, $page->gifts[0]);
        self::assertSame('Hi', $page->gifts[0]->text?->value);
        self::assertInstanceOf(OwnedUniqueGift::class, $page->gifts[1]);
        self::assertSame('Choco', $page->gifts[1]->gift->model->name);
        self::assertSame('o1', $page->gifts[1]->id()?->value);
        self::assertEquals(new M\GetChatGifts(-1, excludeUnsaved: true, excludeUnique: true, sortByPrice: true, limit: 10), $client->lastCall());

        $gifts->ofUser(new UserId(7), (new GiftQuery())->after('n'));
        self::assertEquals(new M\GetUserGifts(7, offset: 'n', limit: 100), $client->lastCall());
    }

    public function testBusinessGifts(): void
    {
        $client = new FakeRawClient(static fn(): bool => true);
        $business = Gateways::bot($client)->business(new BusinessConnectionId('bc'));

        $business->convertGiftToStars(new OwnedGiftId('o1'));
        $business->upgradeGift(new OwnedGiftId('o1'), keepOriginalDetails: true, stars: 0);
        $business->transferGift(new OwnedGiftId('o1'), new ChatId(42), 25);
        $business->deleteGift(new OwnedGiftId('o1'));

        self::assertEquals([
            new M\ConvertGiftToStars('bc', 'o1'),
            new M\UpgradeGift('bc', 'o1', true, 0),
            new M\TransferGift('bc', 'o1', 42, 25),
            new M\DeleteBusinessAccountGift('bc', 'o1'),
        ], $client->calls);
    }

    public function testServiceMessages(): void
    {
        $gift = Mappers::messages()->message(Wire::hydrate(Fixtures::message(1, ['gift' => ['gift' => self::GIFT, 'convert_star_count' => 40]]), W\Message::class))->content;
        self::assertInstanceOf(GiftReceived::class, $gift);
        self::assertSame(40, $gift->convertStars);
        self::assertFalse($gift->upgradePurchased);

        $upgrade = Mappers::messages()->message(Wire::hydrate(Fixtures::message(1, ['gift_upgrade_sent' => ['gift' => self::GIFT]]), W\Message::class))->content;
        self::assertInstanceOf(GiftReceived::class, $upgrade);
        self::assertTrue($upgrade->upgradePurchased);

        $unique = Mappers::messages()->message(Wire::hydrate(Fixtures::message(1, ['unique_gift' => ['gift' => self::UNIQUE, 'origin' => 'transfer']]), W\Message::class))->content;
        self::assertInstanceOf(UniqueGiftReceived::class, $unique);
        self::assertSame('Cake-42', $unique->gift->name);
        self::assertSame('transfer', $unique->origin);
    }

    public function testValidation(): void
    {
        $gifts = Gateways::bot(new FakeRawClient(static fn(): bool => true))->gifts();

        foreach ([
            static fn() => $gifts->send(new UserId(7), new GiftId('g1'), str_repeat('a', 129)),
            static fn() => new GiftQuery(limit: 101),
            static fn() => $gifts->unique(''),
        ] as $call) {
            try {
                $call();
                self::fail('Expected an exception.');
            } catch (InvalidArgumentException) {
                $this->addToAssertionCount(1);
            }
        }
    }
}
