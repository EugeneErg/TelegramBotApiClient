<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Tests\Unit\Infrastructure\Mapping;

use EugeneErg\TelegramBotApiClient\Domain\Message\Content\RichContent;
use EugeneErg\TelegramBotApiClient\Domain\Message\Rich\RichMessage;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Type as W;
use EugeneErg\TelegramBotApiClient\Tests\Double\Fixtures;
use EugeneErg\TelegramBotApiClient\Tests\Double\Mappers;
use EugeneErg\TelegramBotApiClient\Tests\Double\Wire;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * A rich message received from Telegram and sent back unchanged must reach Telegram
 * exactly as it came: every kind of text and block, every optional field, on both sides.
 */
final class RichRoundTripTest extends TestCase
{
    /**
     * @return iterable<string, array{list<mixed>, 1?: list<mixed>}>
     */
    public static function messages(): iterable
    {
        $text = static fn(string $type, array $extra = []): array => ['type' => $type, 'text' => 'x'] + $extra;
        $paragraph = static fn(array|string $text): array => ['type' => 'paragraph', 'text' => $text];

        yield 'styles' => [[$paragraph(array_map(
            static fn(string $style): array => $text($style),
            ['bold', 'italic', 'underline', 'strikethrough', 'spoiler', 'subscript', 'superscript', 'marked', 'code'],
        ))]];
        yield 'nested styles and plain parts' => [[$paragraph(['a ', $text('bold', ['text' => ['b ', $text('italic')]])])]];
        yield 'links' => [[$paragraph([
            $text('url', ['url' => 'https://example.com']),
            $text('email_address', ['email_address' => 'a@example.com']),
            $text('phone_number', ['phone_number' => '+10000000000']),
            $text('bank_card_number', ['bank_card_number' => '4111111111111111']),
            $text('ton_address', ['address' => 'EQ123']),
            $text('mention', ['username' => '@someone']),
            $text('hashtag', ['hashtag' => '#tag']),
            $text('cashtag', ['cashtag' => '$USD']),
            $text('bot_command', ['bot_command' => '/start']),
        ])]];
        yield 'special texts' => [[$paragraph([
            $text('text_mention', ['user' => Fixtures::user(7)]),
            ['type' => 'custom_emoji', 'custom_emoji_id' => '5368324170671202286', 'alternative_text' => '😀'],
            ['type' => 'mathematical_expression', 'expression' => 'x^2'],
            ['type' => 'anchor', 'name' => 'top'],
            $text('anchor_link', ['anchor_name' => 'top']),
            $text('reference', ['name' => 'note']),
            $text('reference_link', ['reference_name' => 'note']),
            $text('date_time', ['unix_time' => 1_700_000_000, 'date_time_format' => 'd']),
            ['type' => 'button', 'button' => ['text' => 'b', 'callback_data' => 'x']],
        ])]];
        yield 'simple blocks' => [[
            ['type' => 'heading', 'text' => 'h', 'size' => 3],
            ['type' => 'pre', 'text' => 'p', 'language' => 'php'],
            ['type' => 'pre', 'text' => 'p'],
            ['type' => 'footer', 'text' => 'f'],
            ['type' => 'divider'],
            ['type' => 'mathematical_expression', 'expression' => 'e'],
            ['type' => 'anchor', 'name' => 'n'],
        ]];
        yield 'quotes' => [[
            ['type' => 'blockquote', 'blocks' => [$paragraph('q')], 'credit' => 'c'],
            ['type' => 'blockquote', 'blocks' => [$paragraph('q')]],
            ['type' => 'expandable_blockquote', 'blocks' => [$paragraph('q')], 'credit' => 'c'],
            ['type' => 'expandable_blockquote', 'blocks' => [$paragraph('q')]],
            ['type' => 'pullquote', 'text' => 'q', 'credit' => 'c'],
            ['type' => 'pullquote', 'text' => 'q'],
        ]];
        yield 'details' => [[
            ['type' => 'details', 'summary' => 's', 'blocks' => [$paragraph('x')], 'is_open' => true],
            ['type' => 'details', 'summary' => 's', 'blocks' => [$paragraph('x')]],
        ]];
        yield 'tables' => [[
            ['type' => 'table', 'cells' => [
                [['text' => 'A', 'is_header' => true, 'colspan' => 2, 'rowspan' => 3, 'align' => 'center', 'valign' => 'middle'], ['align' => 'left', 'valign' => 'top']],
                [['text' => '1', 'align' => 'right', 'valign' => 'bottom']],
            ], 'is_bordered' => true, 'is_striped' => true, 'is_compact' => true, 'caption' => 'c'],
            ['type' => 'table', 'cells' => [[['text' => 'A', 'align' => 'left', 'valign' => 'top']]]],
        ]];
        yield 'maps' => [[
            ['type' => 'map', 'location' => ['latitude' => 55.75, 'longitude' => 37.62], 'zoom' => 12, 'width' => 600, 'height' => 300, 'caption' => ['text' => 'c', 'credit' => 'r']],
            ['type' => 'map', 'location' => ['latitude' => 1.5, 'longitude' => 2.5], 'zoom' => 1, 'width' => 2, 'height' => 3, 'caption' => ['text' => 'c']],
        ]];
        yield 'buttons' => [[['type' => 'buttons', 'buttons' => [
            ['text' => 'u', 'style' => 'link', 'url' => 'https://example.com'],
            ['text' => 'c', 'style' => 'primary', 'callback_data' => 'd'],
            ['text' => 'w', 'web_app' => ['url' => 'https://example.com/app']],
            ['text' => 'l', 'login_url' => ['url' => 'https://example.com/login', 'forward_text' => 'f', 'request_write_access' => true]],
            ['text' => 'l', 'login_url' => ['url' => 'https://example.com/login']],
            ['text' => 's', 'switch_inline_query' => 'q'],
            ['text' => 's', 'switch_inline_query_current_chat' => 'q'],
            ['text' => 's', 'switch_inline_query_chosen_chat' => ['query' => 'q', 'allow_user_chats' => true, 'allow_bot_chats' => true, 'allow_group_chats' => true, 'allow_channel_chats' => true]],
            ['text' => 's', 'switch_inline_query_chosen_chat' => ['query' => 'q']],
            ['text' => 't', 'copy_text' => ['text' => 'c']],
            ['text' => 'n', 'disabled' => []],
        ], 'align' => 'right']]];

        $file = static fn(string $id, array $extra = []): array => ['file_id' => $id, 'file_unique_id' => $id . 'u'] + $extra;
        $caption = ['text' => 'c', 'credit' => 'r'];

        yield 'media' => [
            [
                ['type' => 'photo', 'photo' => [Fixtures::photoSize('small', 90), Fixtures::photoSize('big', 800)], 'has_spoiler' => true, 'caption' => $caption],
                ['type' => 'video', 'video' => $file('v', ['width' => 1, 'height' => 1, 'duration' => 1]), 'has_spoiler' => true],
                ['type' => 'animation', 'animation' => $file('a', ['width' => 1, 'height' => 1, 'duration' => 1]), 'caption' => $caption],
                ['type' => 'audio', 'audio' => $file('m', ['duration' => 1]), 'caption' => $caption],
                ['type' => 'document', 'document' => $file('d'), 'caption' => $caption],
                ['type' => 'voice_note', 'voice_note' => $file('n', ['duration' => 1]), 'caption' => $caption],
                ['type' => 'collage', 'blocks' => [['type' => 'photo', 'photo' => [Fixtures::photoSize('p', 90)]]], 'caption' => $caption],
                ['type' => 'slideshow', 'blocks' => [['type' => 'photo', 'photo' => [Fixtures::photoSize('p', 90)]]]],
            ],
            [
                ['type' => 'photo', 'photo' => ['type' => 'photo', 'media' => 'big', 'has_spoiler' => true], 'caption' => $caption],
                ['type' => 'video', 'video' => ['type' => 'video', 'media' => 'v', 'has_spoiler' => true]],
                ['type' => 'animation', 'animation' => ['type' => 'animation', 'media' => 'a'], 'caption' => $caption],
                ['type' => 'audio', 'audio' => ['type' => 'audio', 'media' => 'm'], 'caption' => $caption],
                ['type' => 'document', 'document' => ['type' => 'document', 'media' => 'd'], 'caption' => $caption],
                ['type' => 'voice_note', 'voice_note' => ['type' => 'voice_note', 'media' => 'n'], 'caption' => $caption],
                ['type' => 'collage', 'blocks' => [['type' => 'photo', 'photo' => ['type' => 'photo', 'media' => 'p']]], 'caption' => $caption],
                ['type' => 'slideshow', 'blocks' => [['type' => 'photo', 'photo' => ['type' => 'photo', 'media' => 'p']]]],
            ],
        ];
    }

    /**
     * @param list<mixed> $received
     * @param list<mixed>|null $sent
     */
    #[DataProvider('messages')]
    public function testReceivedRichMessageIsSentBackAsItCame(array $received, ?array $sent = null): void
    {
        $message = Mappers::messages()->message(Wire::hydrate(Fixtures::message(1, ['rich_message' => ['blocks' => $received]]), W\Message::class));
        self::assertInstanceOf(RichContent::class, $message->content);

        $outgoing = Mappers::sendMethods()->richMessage(RichMessage::blocks($message->content->blocks));

        self::assertSame(self::json(['blocks' => $sent ?? $received]), self::json(Wire::normalize($outgoing)));
    }

    private static function json(mixed $value): mixed
    {
        return json_decode(json_encode($value, JSON_THROW_ON_ERROR), true, flags: JSON_THROW_ON_ERROR);
    }
}
