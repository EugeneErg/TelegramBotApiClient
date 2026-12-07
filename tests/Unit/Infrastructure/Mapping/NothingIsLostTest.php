<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Tests\Unit\Infrastructure\Mapping;

use Closure;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Type as W;
use EugeneErg\TelegramBotApiClient\Infrastructure\Serialization\Type\ListType;
use EugeneErg\TelegramBotApiClient\Infrastructure\Serialization\Type\NamedType;
use EugeneErg\TelegramBotApiClient\Infrastructure\Serialization\Type\ScalarType;
use EugeneErg\TelegramBotApiClient\Infrastructure\Serialization\Type\TypeRef;
use EugeneErg\TelegramBotApiClient\Testing\WireFaker;
use EugeneErg\TelegramBotApiClient\Tests\Double\Fixtures;
use EugeneErg\TelegramBotApiClient\Tests\Double\Mappers;
use EugeneErg\TelegramBotApiClient\Tests\Double\Wire;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Throwable;

/**
 * Every optional field Telegram sends reaches the model: adding it to an object changes what
 * the mapper returns. A field the mapper reads with a wrong name, ignores, or defaults wrongly
 * (`?? false` where it should be `?? true`) is reported by name. When the spec gains a field,
 * this test asks for it to be mapped or listed as not applicable.
 */
final class NothingIsLostTest extends TestCase
{
    private const STICKER = ['file_id' => 'f', 'file_unique_id' => 'u', 'type' => 'regular', 'width' => 1, 'height' => 1, 'is_animated' => false, 'is_video' => false];

    /**
     * @return iterable<string, array{string, array<string, mixed>, Closure(array<string, mixed>): mixed, array<string, mixed>, list<string>}>
     */
    public static function objects(): iterable
    {
        $graph = Mappers::graph();
        $gift = ['id' => 'g', 'sticker' => self::STICKER, 'star_count' => 5];
        $content = static fn(string $field): Closure => static fn(array $data): mixed => Mappers::messages()->message(
            self::hydrate(Fixtures::message(1, [$field => $data]), W\Message::class),
        )->content;
        $background = static fn(array $data): mixed => $content('chat_background_set')(['type' => $data]);
        $document = ['file_id' => 'd', 'file_unique_id' => 'du'];

        // [wire type, base object, mapping, values for fields a generic sample does not fit, fields with no meaning here]
        yield 'user' => ['User', Fixtures::user(), static fn(array $data): mixed => $graph->users()->user(self::hydrate($data, W\User::class)), ['username' => 'some_user'], []];
        yield 'chat info' => [
            'ChatFullInfo',
            [
                'id' => -100, 'type' => 'supergroup', 'title' => 't', 'accent_color_id' => 0, 'max_reaction_count' => 1,
                'accepted_gift_types' => ['unlimited_gifts' => false, 'limited_gifts' => false, 'unique_gifts' => false, 'premium_subscription' => false, 'gifts_from_channels' => false],
            ],
            static fn(array $data): mixed => $graph->chats()->info(self::hydrate($data, W\ChatFullInfo::class)),
            [
                'username' => 'some_group',
                'active_usernames' => ['some_group'],
                'business_opening_hours' => ['time_zone_name' => 'UTC', 'opening_hours' => [['opening_minute' => 0, 'closing_minute' => 60]]],
                'available_reactions' => [['type' => 'emoji', 'emoji' => '👍']],
                'ton_wallet_card' => ['address' => 'EQ', 'amount' => '1', 'stickers' => []],
            ],
            ['first_name', 'last_name'],
        ];
        yield 'business rights' => ['BusinessBotRights', [], static fn(array $data): mixed => $graph->business()->connection(self::hydrate(
            ['id' => 'c', 'user' => Fixtures::user(), 'user_chat_id' => 1, 'date' => 1, 'is_enabled' => true, 'rights' => $data],
            W\BusinessConnection::class,
        )), [], []];
        yield 'gift' => [
            'Gift', $gift, static fn(array $data): mixed => $graph->gifts()->gift(self::hydrate($data, W\Gift::class)),
            [],
            // a limit is a pair: checked below together
            ['total_count', 'remaining_count', 'personal_total_count', 'personal_remaining_count'],
        ];
        yield 'gift limits' => ['Gift', $gift + ['total_count' => 10, 'personal_total_count' => 2], static fn(array $data): mixed => $graph->gifts()->gift(self::hydrate($data, W\Gift::class)), [], self::allBut('Gift', 'remaining_count', 'personal_remaining_count')];
        yield 'owned gift' => ['OwnedGiftRegular', ['type' => 'regular', 'gift' => $gift, 'send_date' => 1], static fn(array $data): mixed => $graph->gifts()->owned(self::hydrate($data, W\OwnedGift::class)), [], ['entities']];
        yield 'owned gift with text' => ['OwnedGiftRegular', ['type' => 'regular', 'gift' => $gift, 'send_date' => 1, 'text' => 'hi'], static fn(array $data): mixed => $graph->gifts()->owned(self::hydrate($data, W\OwnedGift::class)), [], self::allBut('OwnedGiftRegular', 'entities')];
        yield 'unique gift' => ['UniqueGift', self::uniqueGift(), static fn(array $data): mixed => $graph->gifts()->unique(self::hydrate($data, W\UniqueGift::class)), [], []];
        yield 'owned unique gift' => ['OwnedGiftUnique', ['type' => 'unique', 'gift' => self::uniqueGift(), 'send_date' => 1], static fn(array $data): mixed => $graph->gifts()->owned(self::hydrate($data, W\OwnedGift::class)), [], []];
        yield 'gift received' => ['GiftInfo', ['gift' => $gift], static fn(array $data): mixed => $graph->gifts()->received(self::hydrate($data, W\GiftInfo::class), false), [], ['entities']];
        yield 'membership change' => [
            'ChatMemberUpdated',
            ['chat' => Fixtures::supergroup(), 'from' => Fixtures::user(), 'date' => 1, 'old_chat_member' => ['status' => 'left', 'user' => Fixtures::user(7)], 'new_chat_member' => ['status' => 'member', 'user' => Fixtures::user(7)]],
            static fn(array $data): mixed => $graph->chats()->membershipChange(self::hydrate($data, W\ChatMemberUpdated::class)),
            [], [],
        ];
        yield 'star transaction' => ['StarTransaction', ['id' => 't', 'amount' => 5, 'date' => 1], static fn(array $data): mixed => $graph->stars()->transaction(self::hydrate($data, W\StarTransaction::class)), [], []];
        yield 'giveaway' => ['Giveaway', ['chats' => [Fixtures::supergroup()], 'winners_selection_date' => 1, 'winner_count' => 1], $content('giveaway'), [], []];
        yield 'giveaway winners' => ['GiveawayWinners', ['chat' => Fixtures::supergroup(), 'giveaway_message_id' => 1, 'winners_selection_date' => 1, 'winner_count' => 1, 'winners' => [Fixtures::user()]], $content('giveaway_winners'), [], []];
        yield 'giveaway completed' => ['GiveawayCompleted', ['winner_count' => 1], $content('giveaway_completed'), [], []];
        yield 'checklist' => ['Checklist', ['title' => 't', 'tasks' => [['id' => 1, 'text' => 'x']]], $content('checklist'), [], ['title_entities']];
        yield 'write access' => ['WriteAccessAllowed', [], $content('write_access_allowed'), [], []];
        yield 'topic created' => ['ForumTopicCreated', ['name' => 'n', 'icon_color' => 1], $content('forum_topic_created'), [], []];
        yield 'wallpaper' => ['BackgroundTypeWallpaper', ['type' => 'wallpaper', 'document' => $document, 'dark_theme_dimming' => 0], $background, [], []];
        yield 'pattern' => ['BackgroundTypePattern', ['type' => 'pattern', 'document' => $document, 'fill' => ['type' => 'solid', 'color' => 1], 'intensity' => 1], $background, [], []];
        yield 'contact' => ['Contact', ['phone_number' => '+1', 'first_name' => 'A'], $content('contact'), [], []];
        yield 'link preview' => ['LinkPreviewOptions', [], static fn(array $data): mixed => Mappers::messages()->message(
            self::hydrate(Fixtures::message(1, ['text' => 'a', 'link_preview_options' => $data]), W\Message::class),
        ), [], []];
        yield 'quote' => ['TextQuote', ['text' => 'q', 'position' => 0], static fn(array $data): mixed => Mappers::messages()->message(
            self::hydrate(Fixtures::message(1, ['text' => 'a', 'reply_to_message' => Fixtures::message(2, ['text' => 'q']), 'quote' => $data]), W\Message::class),
        ), ['rich_texts' => [['type' => 'bold', 'text' => 'q']]], ['entities']];
        yield 'unique gift received' => ['UniqueGiftInfo', ['gift' => self::uniqueGift(), 'origin' => 'transfer'], static fn(array $data): mixed => $graph->gifts()->uniqueReceived(self::hydrate($data, W\UniqueGiftInfo::class)), [], ['entities', 'last_resale_currency', 'last_resale_amount']];
        yield 'unique gift resale' => ['UniqueGiftInfo', ['gift' => self::uniqueGift(), 'origin' => 'resale', 'last_resale_currency' => 'XTR'], static fn(array $data): mixed => $graph->gifts()->uniqueReceived(self::hydrate($data, W\UniqueGiftInfo::class)), [], self::allBut('UniqueGiftInfo', 'last_resale_amount')];
        yield 'sticker' => ['Sticker', self::STICKER, static fn(array $data): mixed => $graph->files()->sticker(self::hydrate($data, W\Sticker::class)), ['custom_emoji_id' => '5368324170671202286'], []];
        yield 'supergroup' => ['Chat', ['id' => -100, 'type' => 'supergroup', 'title' => 'G'], static fn(array $data): mixed => $graph->users()->chat(self::hydrate($data, W\Chat::class)), ['username' => 'some_group'], ['first_name', 'last_name']];
        $payment = ['currency' => 'XTR', 'total_amount' => 5, 'invoice_payload' => 'p', 'telegram_payment_charge_id' => 't', 'provider_payment_charge_id' => 'p', 'subscription_expiration_date' => 1_800_000_000];
        $successfulPayment = static fn(array $data): mixed => $graph->payments()->successfulPayment(self::hydrate($data, W\SuccessfulPayment::class));

        // is_first_recurring only means something in a subscription payment
        yield 'payment' => ['SuccessfulPayment', $payment, $successfulPayment, [], ['is_first_recurring']];
        yield 'subscription payment' => ['SuccessfulPayment', $payment + ['is_recurring' => true], $successfulPayment, [], self::allBut('SuccessfulPayment', 'is_first_recurring')];
        yield 'rich message' => ['RichMessage', ['blocks' => [['type' => 'divider']]], $content('rich_message'), [], []];
        yield 'rich video' => ['RichBlockVideo', ['type' => 'video', 'video' => ['file_id' => 'v', 'file_unique_id' => 'vu', 'width' => 1, 'height' => 1, 'duration' => 1]], static fn(array $data): mixed => $content('rich_message')(['blocks' => [$data]]), ['caption' => ['text' => 'c']], []];
        yield 'rich animation' => ['RichBlockAnimation', ['type' => 'animation', 'animation' => ['file_id' => 'v', 'file_unique_id' => 'vu', 'width' => 1, 'height' => 1, 'duration' => 1]], static fn(array $data): mixed => $content('rich_message')(['blocks' => [$data]]), ['caption' => ['text' => 'c']], []];

        $media = static fn(array $data): mixed => Mappers::messages()->message(self::hydrate($data, W\Message::class));
        $captioned = self::allBut('Message', 'caption', 'show_caption_above_media', 'has_media_spoiler');
        $video = ['file_id' => 'v', 'file_unique_id' => 'vu', 'width' => 1, 'height' => 1, 'duration' => 1];

        // the caption flags of each kind of media that has them
        yield 'photo' => ['Message', Fixtures::message(1, ['photo' => [Fixtures::photoSize('p', 90)]]), $media, [], $captioned];
        yield 'video' => ['Message', Fixtures::message(1, ['video' => $video]), $media, [], $captioned];
        yield 'animation' => ['Message', Fixtures::message(1, ['animation' => $video, 'document' => $video]), $media, [], $captioned];
        yield 'live photo' => ['Message', Fixtures::message(1, ['live_photo' => $video]), $media, [], $captioned];
        yield 'paid media' => ['Message', Fixtures::message(1, ['paid_media' => ['star_count' => 5, 'paid_media' => [['type' => 'preview']]]]), $media, [], [...$captioned, 'has_media_spoiler']];
    }

    /**
     * @param array<string, mixed> $base
     * @param Closure(array<string, mixed>): mixed $map
     * @param array<string, mixed> $values
     * @param list<string> $notApplicable
     */
    #[DataProvider('objects')]
    public function testEveryOptionalFieldReachesTheModel(string $type, array $base, Closure $map, array $values, array $notApplicable): void
    {
        $faker = new WireFaker(Wire::schema());
        $expected = serialize($map($base));
        $problems = [];

        foreach (Wire::schema()->fields($type) as $field) {
            if ($field->required || array_key_exists($field->wireName, $base) || in_array($field->wireName, $notApplicable, true)) {
                continue;
            }

            try {
                // compared by value: two mappings never return the same object
                $changed = serialize($map([$field->wireName => $values[$field->wireName] ?? self::sample($field->type, $faker)] + $base)) !== $expected;
            } catch (Throwable $exception) {
                $problems[] = sprintf('%s: %s %s', $field->wireName, $exception::class, $exception->getMessage());

                continue;
            }

            if (!$changed) {
                $problems[] = $field->wireName . ' is lost';
            }
        }

        self::assertSame([], $problems);
    }

    /**
     * @template T of object
     *
     * @param array<mixed> $data
     * @param class-string<T> $class
     *
     * @return T
     */
    private static function hydrate(array $data, string $class): object
    {
        $object = [];

        foreach ($data as $key => $value) {
            self::assertIsString($key);
            $object[$key] = $value;
        }

        return Wire::hydrate($object, $class);
    }

    private static function sample(TypeRef $type, WireFaker $faker): mixed
    {
        return match (true) {
            $type === ScalarType::Bool, $type === ScalarType::True => true,
            $type === ScalarType::Int => 7,
            $type === ScalarType::Float => 1.5,
            $type === ScalarType::String => 'x',
            $type instanceof NamedType => $faker->object($type->name),
            $type instanceof ListType => [self::sample($type->itemType, $faker)],
            default => null,
        };
    }

    /**
     * @return list<string> every field of the type except the given ones
     */
    private static function allBut(string $type, string ...$keep): array
    {
        $names = [];

        foreach (Wire::schema()->fields($type) as $field) {
            if (!in_array($field->wireName, $keep, true)) {
                $names[] = $field->wireName;
            }
        }

        return $names;
    }

    /**
     * @return array<string, mixed>
     */
    private static function uniqueGift(): array
    {
        return [
            'gift_id' => 'g', 'base_name' => 'b', 'name' => 'n', 'number' => 1,
            'model' => ['name' => 'm', 'sticker' => self::STICKER, 'rarity_per_mille' => 1],
            'symbol' => ['name' => 's', 'sticker' => self::STICKER, 'rarity_per_mille' => 1],
            'backdrop' => ['name' => 'b', 'colors' => ['center_color' => 1, 'edge_color' => 1, 'symbol_color' => 1, 'text_color' => 1], 'rarity_per_mille' => 1],
        ];
    }
}
