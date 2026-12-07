<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Tests\Unit\Infrastructure\Mapping;

use EugeneErg\TelegramBotApiClient\Domain\Bot\BotCommand;
use EugeneErg\TelegramBotApiClient\Domain\Callback\CallbackQueryId;
use EugeneErg\TelegramBotApiClient\Domain\Chat\Boost\GiveawayBoost;
use EugeneErg\TelegramBotApiClient\Domain\Chat\ChatId;
use EugeneErg\TelegramBotApiClient\Domain\Chat\Member\AdministratorRights;
use EugeneErg\TelegramBotApiClient\Domain\Chat\Member\AdminRight;
use EugeneErg\TelegramBotApiClient\Domain\Message\Ephemeral\Ephemeral;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Type as W;
use EugeneErg\TelegramBotApiClient\Testing\FakeTelegram;
use EugeneErg\TelegramBotApiClient\Testing\WireFaker;
use EugeneErg\TelegramBotApiClient\Tests\Double\Fixtures;
use EugeneErg\TelegramBotApiClient\Tests\Double\Mappers;
use EugeneErg\TelegramBotApiClient\Tests\Double\Wire;
use PHPUnit\Framework\TestCase;

/**
 * What Telegram leaves out, or sends empty, maps to "none": no flag, no icon, no cover, no subscription.
 */
final class AbsentValuesTest extends TestCase
{
    public function testGiveawayBoostIsClaimedUnlessSaidOtherwise(): void
    {
        $boost = static fn(array $source): mixed => Mappers::graph()->boosts()->boost(Wire::hydrate([
            'boost_id' => 'b', 'add_date' => 1, 'expiration_date' => 2,
            'source' => ['source' => 'giveaway', 'giveaway_message_id' => 5] + $source,
        ], W\ChatBoost::class))->source;

        $claimed = $boost([]);
        $unclaimed = $boost(['is_unclaimed' => true]);

        self::assertInstanceOf(GiveawayBoost::class, $claimed);
        self::assertFalse($claimed->unclaimed);
        self::assertInstanceOf(GiveawayBoost::class, $unclaimed);
        self::assertTrue($unclaimed->unclaimed);
    }

    public function testInviteSubscriptionNeedsBothPeriodAndPrice(): void
    {
        $link = static fn(array $subscription): mixed => Mappers::graph()->chats()->inviteLink(Wire::hydrate([
            'invite_link' => 'https://t.me/+abc', 'creator' => Fixtures::user(), 'creates_join_request' => false, 'is_primary' => false, 'is_revoked' => false,
        ] + $subscription, W\ChatInviteLink::class))->subscription;

        self::assertNotNull($link(['subscription_period' => 2_592_000, 'subscription_price' => 5]));
        self::assertNull($link(['subscription_period' => 2_592_000]));
        self::assertNull($link(['subscription_price' => 5]));
    }

    public function testChatWithoutBusinessFieldsHasNoBusinessProfile(): void
    {
        $info = static fn(array $extra): mixed => Mappers::graph()->chats()->info(Wire::hydrate([
            'id' => 7, 'type' => 'private', 'accent_color_id' => 0, 'max_reaction_count' => 1,
            'accepted_gift_types' => ['unlimited_gifts' => true, 'limited_gifts' => true, 'unique_gifts' => true, 'premium_subscription' => true, 'gifts_from_channels' => true],
        ] + $extra, W\ChatFullInfo::class))->business;

        self::assertNull($info([]));
        self::assertNotNull($info(['business_intro' => ['title' => 'Hi']]));
        self::assertNotNull($info(['business_location' => ['address' => 'Main st.']]));
        self::assertNotNull($info(['business_opening_hours' => ['time_zone_name' => 'UTC', 'opening_hours' => []]]));
    }

    public function testVideoWithAnEmptyCoverHasNone(): void
    {
        $video = static fn(array $cover): mixed => Mappers::graph()->files()->video(Wire::hydrate((new WireFaker(Wire::schema()))->object('Video', $cover), W\Video::class))->cover;

        self::assertNull($video([]));
        self::assertNull($video(['cover' => []]));
        self::assertNotNull($video(['cover' => [['file_id' => 'c', 'file_unique_id' => 'cu', 'width' => 1, 'height' => 1]]]));
    }

    public function testCreatedTopicWithoutIconOrImplicitName(): void
    {
        $fake = (new FakeTelegram())->willReturn('createForumTopic', ['name' => 'T', 'icon_color' => 7322096, 'message_thread_id' => 5, 'icon_custom_emoji_id' => '']);

        $topic = $fake->telegram()->bot()->chat(-100)->createTopic('T');

        self::assertNull($topic->icon);
        self::assertFalse($topic->nameImplicit);
    }

    public function testCommandsAreNotEphemeralUnlessSaid(): void
    {
        $fake = (new FakeTelegram())->willReturn('getMyCommands', [['command' => 'start', 'description' => 'Start']]);

        self::assertEquals([new BotCommand('start', 'Start')], $fake->telegram()->bot()->settings()->commands());
    }

    public function testProfileAudiosAreMapped(): void
    {
        $fake = (new FakeTelegram())->willReturn('getUserProfileAudios', ['total_count' => 1, 'audios' => [['file_id' => 'a', 'file_unique_id' => 'au', 'duration' => 3]]]);

        $audios = $fake->telegram()->bot()->user(7)->profileAudios();

        self::assertCount(1, $audios->audios);
        self::assertSame('a', $audios->audios[0]->file->file->id->value);
    }

    public function testFactoriesStartFromNo(): void
    {
        self::assertFalse(AdministratorRights::of(AdminRight::ManageChat)->anonymous);
        self::assertFalse(Ephemeral::answering(new CallbackQueryId('q'))->replaceCallbackMessage);
        self::assertTrue(Ephemeral::answering(new CallbackQueryId('q'), true)->replaceCallbackMessage);
        self::assertSame(-100, (new ChatId(-100))->value);
    }
}
