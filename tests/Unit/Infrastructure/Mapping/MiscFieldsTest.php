<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Tests\Unit\Infrastructure\Mapping;

use EugeneErg\TelegramBotApiClient\Domain\Chat\ChatId;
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
use EugeneErg\TelegramBotApiClient\Domain\Update\SubscriptionChanged;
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
}
