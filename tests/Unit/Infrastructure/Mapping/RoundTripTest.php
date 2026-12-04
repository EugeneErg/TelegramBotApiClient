<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Tests\Unit\Infrastructure\Mapping;

use EugeneErg\TelegramBotApiClient\Domain\Message\Content;
use EugeneErg\TelegramBotApiClient\Domain\Text\MessageText;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Type as W;
use EugeneErg\TelegramBotApiClient\Tests\Double\Fixtures;
use EugeneErg\TelegramBotApiClient\Tests\Double\Mappers;
use EugeneErg\TelegramBotApiClient\Tests\Double\Wire;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * What the bot receives and sends back unchanged reaches Telegram exactly as it came:
 * text entities, inline keyboards and reactions of every kind, with every optional field.
 */
final class RoundTripTest extends TestCase
{
    public function testEntities(): void
    {
        $plain = ['mention', 'hashtag', 'cashtag', 'bot_command', 'url', 'email', 'phone_number', 'bank_card_number', 'ton_address',
            'bold', 'italic', 'underline', 'strikethrough', 'spoiler', 'blockquote', 'expandable_blockquote', 'code', 'pre'];
        $entities = array_map(static fn(string $type): array => ['type' => $type, 'offset' => 0, 'length' => 1], $plain);
        $entities[] = ['type' => 'pre', 'offset' => 1, 'length' => 2, 'language' => 'php'];
        $entities[] = ['type' => 'text_link', 'offset' => 1, 'length' => 2, 'url' => 'https://example.com'];
        $entities[] = ['type' => 'text_mention', 'offset' => 1, 'length' => 2, 'user' => Fixtures::user(7)];
        $entities[] = ['type' => 'custom_emoji', 'offset' => 1, 'length' => 2, 'custom_emoji_id' => '5368324170671202286'];
        $entities[] = ['type' => 'date_time', 'offset' => 1, 'length' => 2, 'unix_time' => 1_700_000_000, 'date_time_format' => 'wDT'];
        $entities[] = ['type' => 'date_time', 'offset' => 1, 'length' => 2, 'unix_time' => 1_700_000_000];
        $entities[] = ['type' => 'sparkle', 'offset' => 1, 'length' => 2];

        $message = Mappers::messages()->message(Wire::hydrate(Fixtures::message(1, ['text' => 'abc', 'entities' => $entities]), W\Message::class));
        self::assertInstanceOf(Content\Text::class, $message->content);

        $sent = Mappers::graph()->outTexts()->text(MessageText::formatted($message->content->text));

        self::assertSame('abc', $sent['text']);
        self::assertSame(self::json($entities), self::json(array_map(Wire::normalize(...), $sent['entities'] ?? [])));
    }

    /**
     * @return iterable<string, array{array<string, mixed>}>
     */
    public static function buttons(): iterable
    {
        $decorated = ['icon_custom_emoji_id' => '5368324170671202286', 'style' => 'danger'];

        yield 'url' => [['text' => 'b', 'url' => 'https://example.com']];
        yield 'callback' => [['text' => 'b', 'callback_data' => 'd']];
        yield 'web app' => [['text' => 'b', 'web_app' => ['url' => 'https://example.com/app']]];
        yield 'login' => [['text' => 'b', 'login_url' => ['url' => 'https://example.com/login', 'forward_text' => 'f', 'bot_username' => 'my_bot', 'request_write_access' => true]]];
        yield 'login, short' => [['text' => 'b', 'login_url' => ['url' => 'https://example.com/login']]];
        yield 'switch inline query' => [['text' => 'b', 'switch_inline_query' => 'q']];
        yield 'switch inline query here' => [['text' => 'b', 'switch_inline_query_current_chat' => 'q']];
        yield 'switch to chosen chat' => [['text' => 'b', 'switch_inline_query_chosen_chat' => ['query' => 'q', 'allow_user_chats' => true, 'allow_bot_chats' => true, 'allow_group_chats' => true, 'allow_channel_chats' => true]]];
        yield 'switch to chosen chat, short' => [['text' => 'b', 'switch_inline_query_chosen_chat' => ['query' => 'q']]];
        yield 'copy text' => [['text' => 'b', 'copy_text' => ['text' => 'c']]];
        yield 'game' => [['text' => 'b', 'callback_game' => []]];
        yield 'pay' => [['text' => 'b', 'pay' => true]];
        yield 'decorated' => [['text' => 'b'] + $decorated + ['callback_data' => 'd', 'disabled' => []]];
    }

    /**
     * @param array<string, mixed> $button
     */
    #[DataProvider('buttons')]
    public function testInlineButtons(array $button): void
    {
        $markup = ['inline_keyboard' => [[$button, ['text' => 'next', 'callback_data' => 'n']], [['text' => 'row', 'url' => 'https://example.com']]]];
        $message = Mappers::messages()->message(Wire::hydrate(Fixtures::message(1, ['text' => 'a', 'reply_markup' => $markup]), W\Message::class));
        self::assertNotNull($message->keyboard);

        self::assertSame(self::json($markup), self::json(Wire::normalize(Mappers::outKeyboards()->inlineKeyboard($message->keyboard))));
    }

    /**
     * @return iterable<string, array{array<string, mixed>}>
     */
    public static function reactions(): iterable
    {
        yield 'emoji' => [['type' => 'emoji', 'emoji' => '👍']];
        yield 'custom emoji' => [['type' => 'custom_emoji', 'custom_emoji_id' => '5368324170671202286']];
        yield 'paid' => [['type' => 'paid']];
    }

    /**
     * @param array<string, mixed> $reaction
     */
    #[DataProvider('reactions')]
    public function testReactions(array $reaction): void
    {
        $received = Mappers::graph()->reactions()->reaction(Wire::hydrate($reaction, W\ReactionType::class));

        self::assertSame($reaction, self::json(Wire::normalize(Mappers::graph()->outReactions()->reaction($received))));
    }

    private static function json(mixed $value): mixed
    {
        return json_decode(json_encode($value, JSON_THROW_ON_ERROR), true, flags: JSON_THROW_ON_ERROR);
    }
}
