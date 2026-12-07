<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Tests\Unit\Infrastructure\Mapping;

use Closure;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Type as W;
use EugeneErg\TelegramBotApiClient\Testing\WireFaker;
use EugeneErg\TelegramBotApiClient\Tests\Double\Fixtures;
use EugeneErg\TelegramBotApiClient\Tests\Double\Mappers;
use EugeneErg\TelegramBotApiClient\Tests\Double\Wire;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Objects of which exactly one field is set: each field maps to its own kind, never to a fallback.
 */
final class OneOfTest extends TestCase
{
    private const FALLBACK = '/\\\\(Unsupported|Unknown)[A-Za-z]*$/';

    /**
     * @return iterable<string, array{array<string, mixed>, Closure(mixed): mixed}>
     */
    public static function objects(): iterable
    {
        $faker = new WireFaker(Wire::schema());
        $filled = static function (string $type, array $fields) use ($faker): array {
            $values = [];

            foreach (Wire::schema()->fields($type) as $field) {
                if (in_array($field->wireName, $fields, true)) {
                    $values[$field->wireName] = $faker->default($field->type, $type . '.' . $field->wireName, $field->wireName);
                }
            }

            return $values;
        };
        $message = static fn(array $extra): mixed => Mappers::messages()->message(Wire::hydrate($extra + Fixtures::message(), W\Message::class));

        yield 'poll media' => [
            $filled('PollMedia', ['animation', 'audio', 'document', 'link', 'live_photo', 'location', 'photo', 'sticker', 'venue', 'video']),
            static fn(mixed $value): mixed => Mappers::graph()->media()->pollMedia(Wire::hydrate(is_array($value) ? $value : [], W\PollMedia::class)),
        ];
        yield 'external reply content' => [
            $filled('ExternalReplyInfo', [
                'animation', 'audio', 'document', 'live_photo', 'paid_media', 'photo', 'sticker', 'story', 'video', 'video_note', 'voice', 'widget',
                'checklist', 'contact', 'dice', 'game', 'giveaway', 'giveaway_winners', 'invoice', 'location', 'poll', 'venue',
            ]),
            static fn(mixed $value): mixed => $message([
                'text' => 'hi',
                'external_reply' => (is_array($value) ? $value : []) + ['origin' => ['type' => 'hidden_user', 'date' => 1, 'sender_user_name' => 'Ann']],
            ])->reply?->external?->content,
        ];
        yield 'inline button action' => [
            [
                'url' => 'https://example.com',
                'callback_data' => 'data',
                'web_app' => ['url' => 'https://example.com/app'],
                'login_url' => ['url' => 'https://example.com/login'],
                'switch_inline_query' => 'q',
                'switch_inline_query_current_chat' => 'q',
                'switch_inline_query_chosen_chat' => ['query' => 'q', 'allow_user_chats' => true],
                'copy_text' => ['text' => 'copy'],
                'callback_game' => [],
                'pay' => true,
            ],
            static fn(mixed $value): mixed => $message([
                'text' => 'hi',
                'reply_markup' => ['inline_keyboard' => [[(is_array($value) ? $value : []) + ['text' => 'Go']]]],
            ])->keyboard?->rows[0][0] ?? null,
        ];
    }

    /**
     * @param array<string, mixed> $fields
     * @param Closure(mixed): mixed $map
     */
    #[DataProvider('objects')]
    public function testEachFieldIsItsOwnKind(array $fields, Closure $map): void
    {
        $kinds = [];

        foreach ($fields as $field => $value) {
            $mapped = $map([$field => $value]);
            self::assertIsObject($mapped, $field);
            self::assertDoesNotMatchRegularExpression(self::FALLBACK, $mapped::class, $field);
            $kinds[$field] = serialize($mapped);
        }

        self::assertSame(array_values(array_unique($kinds)), array_values($kinds));
    }
}
