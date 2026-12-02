<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Tests\Unit\Application;

use DateTimeImmutable;
use EugeneErg\TelegramBotApiClient\Domain\Chat\Boost\GiveawayBoost;
use EugeneErg\TelegramBotApiClient\Domain\Chat\Boost\PremiumBoost;
use EugeneErg\TelegramBotApiClient\Domain\Text\CustomEmojiId;
use EugeneErg\TelegramBotApiClient\Domain\Update;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Method as M;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Type as W;
use EugeneErg\TelegramBotApiClient\Tests\Double\FakeRawClient;
use EugeneErg\TelegramBotApiClient\Tests\Double\Fixtures;
use EugeneErg\TelegramBotApiClient\Tests\Double\Gateways;
use EugeneErg\TelegramBotApiClient\Tests\Double\Mappers;
use EugeneErg\TelegramBotApiClient\Tests\Double\Wire;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class UserActionsTest extends TestCase
{
    public function testProfilePhotos(): void
    {
        $client = new FakeRawClient(static fn(): W\UserProfilePhotos => Wire::hydrate(['total_count' => 3, 'photos' => [
            [['file_id' => 'p', 'file_unique_id' => 'u', 'width' => 160, 'height' => 160]],
        ]], W\UserProfilePhotos::class));

        $photos = Gateways::bot($client)->user(7)->profilePhotos(limit: 1);

        self::assertSame(3, $photos->total);
        self::assertCount(1, $photos->photos);
        self::assertEquals(new M\GetUserProfilePhotos(7, limit: 1), $client->lastCall());
    }

    public function testEmojiStatusAndVerification(): void
    {
        $client = new FakeRawClient(static fn(): bool => true);
        $bot = Gateways::bot($client);

        $bot->user(7)->setEmojiStatus(new CustomEmojiId('e1'), new DateTimeImmutable('@1700000000'));
        $bot->user(7)->setEmojiStatus(null);
        $bot->user(7)->verify('Сотрудник');
        $bot->chat(-1)->verify();
        $bot->user(7)->removeVerification();
        $bot->chat(-1)->removeVerification();

        self::assertEquals([
            new M\SetUserEmojiStatus(7, 'e1', 1700000000),
            new M\SetUserEmojiStatus(7, ''),
            new M\VerifyUser(7, 'Сотрудник'),
            new M\VerifyChat(-1),
            new M\RemoveUserVerification(7),
            new M\RemoveChatVerification(-1),
        ], $client->calls);
    }

    public function testBoosts(): void
    {
        $client = new FakeRawClient(static fn(): W\UserChatBoosts => Wire::hydrate(['boosts' => [
            ['boost_id' => 'b1', 'add_date' => 1700000000, 'expiration_date' => 1702592000, 'source' => ['source' => 'premium', 'user' => Fixtures::user()]],
        ]], W\UserChatBoosts::class));

        $boosts = Gateways::bot($client)->user(7)->boostsIn(-1);

        self::assertInstanceOf(PremiumBoost::class, $boosts[0]->source);
        self::assertEquals(new M\GetUserChatBoosts(-1, 7), $client->lastCall());

        $updates = Mappers::updates();
        $boosted = $updates->update(Wire::hydrate(['update_id' => 1, 'chat_boost' => [
            'chat' => ['id' => -1, 'type' => 'channel', 'title' => 'C'],
            'boost' => ['boost_id' => 'b2', 'add_date' => 1700000000, 'expiration_date' => 1702592000, 'source' => ['source' => 'giveaway', 'giveaway_message_id' => 5, 'is_unclaimed' => true]],
        ]], W\Update::class));
        self::assertInstanceOf(Update\ChatBoosted::class, $boosted->event);
        self::assertInstanceOf(GiveawayBoost::class, $boosted->event->boost->source);
        self::assertTrue($boosted->event->boost->source->unclaimed);

        $removed = $updates->update(Wire::hydrate(['update_id' => 2, 'removed_chat_boost' => [
            'chat' => ['id' => -1, 'type' => 'channel', 'title' => 'C'], 'boost_id' => 'b1', 'remove_date' => 1700000000,
            'source' => ['source' => 'gift_code', 'user' => Fixtures::user()],
        ]], W\Update::class));
        self::assertInstanceOf(Update\ChatBoostRemoved::class, $removed->event);
        self::assertSame('b1', $removed->event->removal->id->value);
    }

    public function testValidation(): void
    {
        $bot = Gateways::bot(new FakeRawClient(static fn(): bool => true));

        foreach ([
            static fn() => $bot->user(7)->verify(str_repeat('a', 71)),
            static fn() => $bot->user(7)->profilePhotos(limit: 0),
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
