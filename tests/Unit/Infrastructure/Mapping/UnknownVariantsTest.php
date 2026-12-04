<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Tests\Unit\Infrastructure\Mapping;

use Closure;
use EugeneErg\TelegramBotApiClient\Domain\Message\Content\UnsupportedContent;
use EugeneErg\TelegramBotApiClient\Infrastructure\Exception\MappingException;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Type as W;
use EugeneErg\TelegramBotApiClient\Tests\Double\Fixtures;
use EugeneErg\TelegramBotApiClient\Tests\Double\Mappers;
use EugeneErg\TelegramBotApiClient\Tests\Double\Wire;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * A variant newer than the bundled Bot API, where the domain model has no place for it,
 * fails with a message naming what came; it never passes for a known variant.
 */
final class UnknownVariantsTest extends TestCase
{
    /**
     * @return iterable<string, array{Closure(): mixed, string}>
     */
    public static function variants(): iterable
    {
        $chatInfo = static fn(array $shareTheme): mixed => Mappers::graph()->chats()->info(Wire::hydrate([
            'id' => 7, 'type' => 'private', 'accent_color_id' => 0, 'max_reaction_count' => 1,
            'accepted_gift_types' => ['unlimited_gifts' => true, 'limited_gifts' => true, 'unique_gifts' => true, 'premium_subscription' => true, 'gifts_from_channels' => true],
            'share_theme' => $shareTheme,
        ], W\ChatFullInfo::class));

        yield 'chat member status' => [
            static fn(): mixed => Mappers::graph()->chats()->member(Wire::hydrate(['status' => 'ghost', 'user' => Fixtures::user()], W\ChatMember::class)),
            'Unknown chat member status "ghost".',
        ];
        yield 'owned gift' => [
            static fn(): mixed => Mappers::graph()->gifts()->owned(Wire::hydrate(['type' => 'mystery'], W\OwnedGift::class)),
            'Unknown owned gift "mystery".',
        ];
        yield 'reaction' => [
            static fn(): mixed => Mappers::graph()->reactions()->reaction(Wire::hydrate(['type' => 'sparkle'], W\ReactionType::class)),
            'Unknown reaction "sparkle".',
        ];
        yield 'boost source' => [
            static fn(): mixed => Mappers::graph()->boosts()->boost(Wire::hydrate([
                'boost_id' => 'b', 'add_date' => 1_700_000_000, 'expiration_date' => 1_700_086_400, 'source' => ['source' => 'lottery'],
            ], W\ChatBoost::class)),
            'Unknown boost source "lottery".',
        ];
        yield 'share theme' => [
            static fn(): mixed => $chatInfo(['type' => 'aurora']),
            'Unknown share theme "aurora".',
        ];
        yield 'share theme emoji' => [
            static fn(): mixed => $chatInfo(['type' => 'emoji', 'emojis' => [['type' => 'sticker_set']]]),
            'Unknown emoji type "sticker_set".',
        ];
    }

    #[DataProvider('variants')]
    public function testUnknownVariantFailsWithItsName(Closure $map, string $message): void
    {
        $this->expectException(MappingException::class);
        $this->expectExceptionMessage($message);

        $map();
    }

    /**
     * @return iterable<string, array{array<string, mixed>}>
     */
    public static function backgrounds(): iterable
    {
        yield 'background type' => [['type' => 'hologram']];
        yield 'background fill' => [['type' => 'fill', 'fill' => ['type' => 'noise'], 'dark_theme_dimming' => 0]];
    }

    /**
     * @param array<string, mixed> $type
     */
    #[DataProvider('backgrounds')]
    public function testUnknownBackgroundKeepsTheMessage(array $type): void
    {
        $content = Mappers::messages()->message(Wire::hydrate(Fixtures::message(1, ['chat_background_set' => ['type' => $type]]), W\Message::class))->content;

        self::assertInstanceOf(UnsupportedContent::class, $content);
    }
}
