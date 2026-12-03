<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Tests\Unit\Infrastructure\Mapping;

use EugeneErg\TelegramBotApiClient\Domain\Chat\ChatId;
use EugeneErg\TelegramBotApiClient\Domain\Chat\ShareTheme\EmojiShareTheme;
use EugeneErg\TelegramBotApiClient\Domain\Gift\GiftRarity;
use EugeneErg\TelegramBotApiClient\Domain\Message\ChatMessage;
use EugeneErg\TelegramBotApiClient\Domain\Message\Content\Service\UniqueGiftReceived;
use EugeneErg\TelegramBotApiClient\Domain\Message\Content\Video;
use EugeneErg\TelegramBotApiClient\Domain\Message\MessageId;
use EugeneErg\TelegramBotApiClient\Domain\Payment\StarBalance;
use EugeneErg\TelegramBotApiClient\Domain\Payment\SubscriptionState;
use EugeneErg\TelegramBotApiClient\Domain\Payment\Ton;
use EugeneErg\TelegramBotApiClient\Domain\Payment\Transaction\UserPartner;
use EugeneErg\TelegramBotApiClient\Domain\Shared\Duration;
use EugeneErg\TelegramBotApiClient\Domain\Text\CustomEmojiId;
use EugeneErg\TelegramBotApiClient\Domain\Update\SubscriptionChanged;
use EugeneErg\TelegramBotApiClient\Infrastructure\Exception\MappingException;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Method as M;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Method\MethodInterface;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Type as W;
use EugeneErg\TelegramBotApiClient\Tests\Double\FakeRawClient;
use EugeneErg\TelegramBotApiClient\Tests\Double\Fixtures;
use EugeneErg\TelegramBotApiClient\Tests\Double\Gateways;
use EugeneErg\TelegramBotApiClient\Tests\Double\Mappers;
use EugeneErg\TelegramBotApiClient\Tests\Double\Wire;
use PHPUnit\Framework\TestCase;

final class MiscFieldsTest extends TestCase
{
    private const STICKER = ['file_id' => 's', 'file_unique_id' => 'us', 'type' => 'regular', 'width' => 1, 'height' => 1, 'is_animated' => false, 'is_video' => false];

    public function testGiftDetails(): void
    {
        $gift = Mappers::graph()->gifts()->gift(Wire::hydrate([
            'id' => 'g1', 'sticker' => self::STICKER, 'star_count' => 50,
            'has_colors' => true, 'background' => ['center_color' => 1, 'edge_color' => 2, 'text_color' => 3], 'unique_gift_variant_count' => 12,
        ], W\Gift::class));
        self::assertTrue($gift->canCustomizeAppearance);
        self::assertSame(3, $gift->background?->text);
        self::assertSame(12, $gift->uniqueVariants);

        $received = Mappers::messages()->message(Wire::hydrate(Fixtures::message(1, ['unique_gift' => [
            'gift' => [
                'gift_id' => 'g1', 'base_name' => 'Cake', 'name' => 'Cake-42', 'number' => 42,
                'model' => ['name' => 'Choco', 'sticker' => self::STICKER, 'rarity_per_mille' => 15, 'rarity' => 'epic'],
                'symbol' => ['name' => 'Star', 'sticker' => self::STICKER, 'rarity_per_mille' => 5],
                'backdrop' => ['name' => 'Night', 'colors' => ['center_color' => 1, 'edge_color' => 2, 'symbol_color' => 3, 'text_color' => 4], 'rarity_per_mille' => 20],
                'colors' => ['model_custom_emoji_id' => 'm', 'symbol_custom_emoji_id' => 's', 'light_theme_main_color' => 10, 'light_theme_other_colors' => [11], 'dark_theme_main_color' => 20, 'dark_theme_other_colors' => [21, 22]],
            ],
            'origin' => 'resale',
            'last_resale_currency' => 'TON',
            'last_resale_amount' => 50_000_000,
        ]]), W\Message::class))->content;

        self::assertInstanceOf(UniqueGiftReceived::class, $received);
        self::assertSame(GiftRarity::Epic, $received->gift->model->rarity);
        self::assertSame([21, 22], $received->gift->colors?->darkOther);
        self::assertTrue(Ton::nanotons(50_000_000)->equals($received->lastResalePrice ?? Ton::nanotons(0)));
    }

    public function testVideoQualitiesAffiliateAndSubscription(): void
    {
        $video = Mappers::messages()->message(Wire::hydrate(Fixtures::message(1, ['video' => [
            'file_id' => 'v', 'file_unique_id' => 'uv', 'width' => 1920, 'height' => 1080, 'duration' => 10,
            'qualities' => [['file_id' => 'v720', 'file_unique_id' => 'u720', 'width' => 1280, 'height' => 720, 'codec' => 'h265']],
        ]]), W\Message::class))->content;
        self::assertInstanceOf(Video::class, $video);
        self::assertSame('h265', $video->video->qualities[0]->codec);
        self::assertSame('v720', $video->video->qualities[0]->file->id->value);

        $partner = Mappers::graph()->stars()->partner(Wire::hydrate([
            'type' => 'user', 'transaction_type' => 'invoice_payment', 'user' => Fixtures::user(),
            'affiliate' => ['affiliate_chat' => Fixtures::supergroup(), 'commission_per_mille' => 100, 'amount' => 5, 'nanostar_amount' => 10],
        ], W\TransactionPartner::class));
        self::assertInstanceOf(UserPartner::class, $partner);
        self::assertSame(100, $partner->affiliate?->commissionPerMille);
        self::assertEquals(new StarBalance(5, 10), $partner->affiliate->amount);

        $subscription = Mappers::updates()->update(Wire::hydrate(Fixtures::update(1, ['subscription' => [
            'user' => Fixtures::user(7), 'invoice_payload' => 'plan-pro', 'state' => 'failed',
        ]]), W\Update::class))->event;
        self::assertInstanceOf(SubscriptionChanged::class, $subscription);
        self::assertSame(SubscriptionState::Failed, $subscription->state);
        self::assertSame('plan-pro', $subscription->payload->value);
    }

    public function testVideoStartTimestampOnForwardAndCopy(): void
    {
        $client = new FakeRawClient(static fn(MethodInterface $method): mixed => $method instanceof M\CopyMessage
            ? new W\MessageId(9)
            : Wire::hydrate(Fixtures::message(1, ['text' => 'x']), W\Message::class));
        $bot = Gateways::bot($client);
        $source = new ChatMessage(new ChatId(1), new MessageId(2));

        $bot->forward($source, 42, videoStartAt: Duration::seconds(30));
        $forward = $client->lastCall();
        self::assertInstanceOf(M\ForwardMessage::class, $forward);
        self::assertSame(30, $forward->videoStartTimestamp);

        $bot->copy($source, 42, videoStartAt: Duration::minutes(1));
        $copy = $client->lastCall();
        self::assertInstanceOf(M\CopyMessage::class, $copy);
        self::assertSame(60, $copy->videoStartTimestamp);
    }

    public function testFullChatInfo(): void
    {
        $info = Mappers::graph()->chats()->info(Wire::hydrate([
            'id' => 7, 'type' => 'private', 'first_name' => 'Ann',
            'accent_color_id' => 3, 'max_reaction_count' => 11,
            'accepted_gift_types' => ['unlimited_gifts' => true, 'limited_gifts' => false, 'unique_gifts' => true, 'premium_subscription' => false, 'gifts_from_channels' => true],
            'profile_accent_color_id' => 5, 'background_custom_emoji_id' => 'bg', 'emoji_status_custom_emoji_id' => 'st', 'emoji_status_expiration_date' => 1_700_000_000,
            'birthdate' => ['day' => 29, 'month' => 2],
            'business_intro' => ['title' => 'Hi', 'sticker' => self::STICKER],
            'business_location' => ['address' => 'Main st', 'location' => ['latitude' => 1.5, 'longitude' => 2.5]],
            'business_opening_hours' => ['time_zone_name' => 'Europe/Berlin', 'opening_hours' => [['opening_minute' => 540, 'closing_minute' => 1080]]],
            'personal_chat' => ['id' => -1001, 'type' => 'channel', 'title' => 'Blog'],
            'available_reactions' => [['type' => 'emoji', 'emoji' => '👍']],
            'has_private_forwards' => true, 'can_send_paid_media' => true,
            'rating' => ['level' => 2, 'rating' => 150, 'current_level_rating' => 100, 'next_level_rating' => 300],
            'first_profile_audio' => ['file_id' => 'a', 'file_unique_id' => 'ua', 'duration' => 30],
            'paid_message_star_count' => 25,
            'guard_bot' => ['id' => 9, 'is_bot' => true, 'first_name' => 'Guard'],
            'community' => ['id' => 4, 'name' => 'Club'],
            'ton_wallet_card' => ['address' => 'EQ1', 'amount' => '1000', 'stickers' => []],
            'share_theme' => ['type' => 'emoji', 'emojis' => [['type' => 'emoji', 'emoji' => '🔥'], ['type' => 'custom_emoji', 'custom_emoji_id' => 'ce']], 'background_backdrop_id' => 2],
        ], W\ChatFullInfo::class));

        self::assertSame(5, $info->appearance?->profileAccentColorId);
        self::assertSame('st', $info->appearance->emojiStatus?->value);
        self::assertSame(1_700_000_000, $info->appearance->emojiStatusUntil?->getTimestamp());
        self::assertNull($info->birthdate?->year);
        self::assertSame(29, $info->birthdate?->day);
        self::assertSame('Hi', $info->business?->intro?->title);
        self::assertNotNull($info->business->intro->sticker);
        self::assertSame(2.5, $info->business->location?->point?->longitude);
        self::assertSame('Europe/Berlin', $info->business->openingHours?->timeZone->getName());
        self::assertSame(1080, $info->business->openingHours->intervals[0]->closingMinute);
        self::assertSame(-1001, $info->personalChat?->id->value);
        self::assertCount(1, $info->availableReactions ?? []);
        self::assertTrue($info->privateForwards);
        self::assertFalse($info->acceptedGifts?->limited);
        self::assertTrue($info->canSendPaidMedia);
        self::assertSame(300, $info->rating?->nextLevelRating);
        self::assertSame('a', $info->firstProfileAudio?->file->file->id->value);
        self::assertSame('25', $info->paidMessagePrice?->getAmount());
        self::assertSame('Guard', $info->guardBot?->firstName);
        self::assertSame('Club', $info->community?->name);
        self::assertSame('1000', $info->tonWallet?->balance);
        self::assertInstanceOf(EmojiShareTheme::class, $info->shareTheme);
        self::assertSame('🔥', $info->shareTheme->emojis[0]);
        self::assertInstanceOf(CustomEmojiId::class, $info->shareTheme->emojis[1]);
        self::assertSame(2, $info->shareTheme->backdropId);
    }

    public function testUnknownTimeZoneFailsFast(): void
    {
        $this->expectException(MappingException::class);
        Mappers::graph()->chats()->info(Wire::hydrate([
            'id' => 7, 'type' => 'private', 'accent_color_id' => 0, 'max_reaction_count' => 1,
            'accepted_gift_types' => ['unlimited_gifts' => true, 'limited_gifts' => true, 'unique_gifts' => true, 'premium_subscription' => true, 'gifts_from_channels' => true],
            'business_opening_hours' => ['time_zone_name' => 'Mars/Olympus', 'opening_hours' => []],
        ], W\ChatFullInfo::class));
    }
}
