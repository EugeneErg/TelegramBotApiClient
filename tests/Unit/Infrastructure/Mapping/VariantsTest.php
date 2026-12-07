<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Tests\Unit\Infrastructure\Mapping;

use Closure;
use DateTimeInterface;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Type as W;
use EugeneErg\TelegramBotApiClient\Testing\FakeTelegram;
use EugeneErg\TelegramBotApiClient\Testing\WireFaker;
use EugeneErg\TelegramBotApiClient\Tests\Double\Fixtures;
use EugeneErg\TelegramBotApiClient\Tests\Double\Mappers;
use EugeneErg\TelegramBotApiClient\Tests\Double\Wire;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Throwable;
use UnitEnum;

/**
 * Every variant of every incoming union the bundled Bot API knows has its own place in the domain:
 * none of them ends up as the "unknown" or "unsupported" fallback, and none maps the way a variant
 * the library has never heard of does.
 */
final class VariantsTest extends TestCase
{
    private const UNKNOWN = 'variant-from-the-future';

    /**
     * Variants the domain rightly keeps with unknown ones: a partner the Bot API itself calls "other",
     * and the default menu button, which a button kind this version does not know is shown as.
     */
    private const UNKNOWN_BY_DEFINITION = ['TransactionPartner other', 'MenuButton default'];

    /**
     * What the faker cannot guess: values the domain checks beyond their wire type.
     */
    private const GIVEN = [
        'RichBlock heading' => ['size' => 1],
        'RichBlock list' => ['items' => [['label' => '1', 'blocks' => []]]],
        'RichText button' => ['button' => ['text' => 'Go', 'url' => 'https://example.com']],
    ];

    private const FALLBACK = '/\\\\(Unsupported|Unknown|Other)[A-Za-z]*$/';

    /**
     * @return array<string, Closure(array<array-key, mixed>): mixed>
     */
    private static function containers(): array
    {
        $graph = Mappers::graph();
        $message = static fn(array $extra): mixed => Mappers::messages()->message(Wire::hydrate($extra + Fixtures::message(), W\Message::class));
        $chatInfo = static fn(array $theme): mixed => $graph->chats()->info(Wire::hydrate([
            'id' => 7, 'type' => 'private', 'accent_color_id' => 0, 'max_reaction_count' => 1,
            'accepted_gift_types' => ['unlimited_gifts' => true, 'limited_gifts' => true, 'unique_gifts' => true, 'premium_subscription' => true, 'gifts_from_channels' => true],
            'share_theme' => $theme,
        ], W\ChatFullInfo::class));

        return [
            'ChatMember' => static fn(array $v): mixed => $graph->chats()->member(Wire::hydrate($v, W\ChatMember::class)),
            'ReactionType' => static fn(array $v): mixed => $graph->reactions()->reaction(Wire::hydrate($v, W\ReactionType::class)),
            'OwnedGift' => static fn(array $v): mixed => $graph->gifts()->owned(Wire::hydrate($v, W\OwnedGift::class)),
            'TransactionPartner' => static fn(array $v): mixed => $graph->stars()->partner(Wire::hydrate($v, W\TransactionPartner::class)),
            'PaidMedia' => static fn(array $v): mixed => $graph->media()->paidMediaItem(Wire::hydrate($v, W\PaidMedia::class)),
            'MaybeInaccessibleMessage' => static fn(array $v): mixed => $graph->messages()->maybeInaccessible(Wire::hydrate($v, W\MaybeInaccessibleMessage::class)),
            'RevenueWithdrawalState' => static fn(array $v): mixed => $graph->stars()->partner(Wire::hydrate(['type' => 'fragment', 'withdrawal_state' => $v], W\TransactionPartner::class)),
            'ChatBoostSource' => static fn(array $v): mixed => $graph->boosts()->boost(Wire::hydrate([
                'boost_id' => 'b', 'add_date' => 1_700_000_000, 'expiration_date' => 1_700_086_400, 'source' => $v,
            ], W\ChatBoost::class)),
            'MessageOrigin' => static fn(array $v): mixed => $message(['forward_origin' => $v, 'text' => 'hi']),
            'BackgroundType' => static fn(array $v): mixed => $message(['chat_background_set' => ['type' => $v]]),
            'BackgroundFill' => static fn(array $v): mixed => $message(['chat_background_set' => ['type' => ['type' => 'fill', 'fill' => $v, 'dark_theme_dimming' => 0]]]),
            'ChatShareTheme' => static fn(array $v): mixed => $chatInfo($v),
            'EmojiType' => static fn(array $v): mixed => $chatInfo(['type' => 'emoji', 'emojis' => [$v]]),
            'RichBlock' => static fn(array $v): mixed => $message(['rich_message' => ['blocks' => [$v]]]),
            'RichText' => static fn(array $v): mixed => $message(['rich_message' => ['blocks' => [['type' => 'paragraph', 'text' => $v]]]]),
            'MenuButton' => static fn(array $v): mixed => (new FakeTelegram())->willReturn('getChatMenuButton', $v)->telegram()->bot()->settings()->menuButton(),
            'WidgetQueryType' => static fn(array $v): mixed => Mappers::updates()->update(Wire::hydrate(Fixtures::update(1, [
                'widget_query' => (new WireFaker(Wire::schema()))->object('WidgetQuery', ['from' => Fixtures::user(), 'type' => $v]),
            ]), W\Update::class)),
        ];
    }

    /**
     * @return iterable<string, array{string, int|string}>
     */
    public static function variants(): iterable
    {
        foreach (array_keys(self::containers()) as $union) {
            foreach (array_keys(Wire::schema()->union($union)->variants ?? []) as $variant) {
                yield $union . ' ' . $variant => [$union, $variant];
            }
        }
    }

    #[DataProvider('variants')]
    public function testKnownVariantHasItsOwnPlace(string $union, int|string $variant): void
    {
        $map = self::containers()[$union];
        $discriminator = Wire::schema()->union($union)->discriminator ?? 'type';
        $known = $map((new WireFaker(Wire::schema()))->object($union, [$discriminator => $variant] + (self::GIVEN[$union . ' ' . $variant] ?? [])));

        if (in_array($union . ' ' . $variant, self::UNKNOWN_BY_DEFINITION, true)) {
            self::assertIsObject($known);

            return;
        }

        self::assertSame([], array_values(array_filter(
            self::classesIn($known),
            static fn(string $class): bool => preg_match(self::FALLBACK, $class) === 1,
        )), sprintf('%s "%s" fell back to the unknown variant.', $union, $variant));

        try {
            $unknown = $map([$discriminator => self::UNKNOWN]);
        } catch (Throwable) {
            return;
        }

        self::assertNotSame(serialize($unknown), serialize($known), sprintf('%s "%s" maps like an unknown variant.', $union, $variant));
    }

    public function testEveryIncomingUnionIsCovered(): void
    {
        foreach (array_keys(self::containers()) as $union) {
            self::assertNotNull(Wire::schema()->union($union), $union);
        }
    }

    /**
     * @return list<string>
     */
    public static function classesIn(mixed $value): array
    {
        if (is_array($value)) {
            return array_merge([], ...array_map(self::classesIn(...), array_values($value)));
        }

        if (!is_object($value) || $value instanceof UnitEnum || $value instanceof DateTimeInterface) {
            return [];
        }

        return array_merge([$value::class], ...array_map(self::classesIn(...), array_values(get_object_vars($value))));
    }
}
