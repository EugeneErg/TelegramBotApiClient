<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Tests\Unit\Testing;

use EugeneErg\TelegramBotApiClient\Infrastructure\Serialization\Type\ListType;
use EugeneErg\TelegramBotApiClient\Infrastructure\Serialization\Type\NamedType;
use EugeneErg\TelegramBotApiClient\Infrastructure\Serialization\Type\ScalarType;
use EugeneErg\TelegramBotApiClient\Infrastructure\Serialization\Type\UnionType;
use EugeneErg\TelegramBotApiClient\Testing\WireFaker;
use EugeneErg\TelegramBotApiClient\Tests\Double\Wire;
use PHPUnit\Framework\TestCase;

/**
 * The values WireFaker fills in: valid for the domain, unique where they identify something.
 */
final class WireFakerTest extends TestCase
{
    public function testIdsCountUpByOne(): void
    {
        $faker = new WireFaker(Wire::schema());

        self::assertSame(1, $faker->nextId());
        self::assertSame(2, $faker->nextId());
        self::assertSame(3, $faker->default(ScalarType::Int, 'Message.message_id', 'message_id'));
        self::assertSame('file_id-4', $faker->default(ScalarType::String, 'PhotoSize.file_id', 'file_id'));
        self::assertSame(5, $faker->default(ScalarType::Int, '', 'id'));
        self::assertSame('id-6', $faker->default(ScalarType::String, '', 'id'));
    }

    public function testScalarsAreTheirPlainestValidValue(): void
    {
        $faker = new WireFaker(Wire::schema());

        self::assertEqualsWithDelta(time(), $faker->default(ScalarType::Int, 'Message.date', 'date'), 5);
        self::assertSame(0, $faker->default(ScalarType::Int, 'Poll.total_voter_count', 'total_voter_count'));
        self::assertSame(1, $faker->default(ScalarType::Int, 'Dice.value', 'value'));
        self::assertSame(0.0, $faker->default(ScalarType::Float, 'Location.latitude', 'latitude'));
        self::assertFalse($faker->default(ScalarType::Bool, 'Poll.is_closed', 'is_closed'));
        self::assertTrue($faker->default(ScalarType::True, '', 'flag'));
        self::assertSame('', $faker->default(ScalarType::String, 'Chat.title', 'title'));
        self::assertSame('Text', $faker->default(ScalarType::String, 'PollOption.text', 'text'));
        self::assertSame('XTR', $faker->default(ScalarType::String, 'Invoice.currency', 'currency'));
        self::assertSame('private', $faker->default(ScalarType::String, 'Chat.type', 'type'));
        self::assertSame('https://example.com/1', $faker->default(ScalarType::String, 'InlineQueryResultPhoto.photo_url', 'photo_url'));
        self::assertSame('https://example.com/2', $faker->default(ScalarType::String, 'WebAppInfo.url', 'url'));
        self::assertFalse($faker->default(new UnionType(ScalarType::Bool, ScalarType::Int), '', ''));
    }

    public function testListsAreEmptyUnlessTheDomainNeedsAnItem(): void
    {
        $faker = new WireFaker(Wire::schema());

        self::assertSame([], $faker->default(new ListType(ScalarType::String), 'Giveaway.country_codes', 'country_codes'));
        self::assertSame(
            [['file_id' => 'file_id-1', 'file_unique_id' => 'file_unique_id-2', 'width' => 0, 'height' => 0]],
            $faker->default(new ListType(new NamedType('PhotoSize')), 'PaidMediaPhoto.photo', 'photo'),
        );
        $rows = $faker->default(new ListType(new ListType(new NamedType('InlineKeyboardButton'))), 'InlineKeyboardMarkup.inline_keyboard', 'inline_keyboard');
        self::assertIsArray($rows);
        self::assertCount(1, $rows);
        self::assertIsArray($rows[0]);
        self::assertCount(1, $rows[0]);
    }

    public function testObjectsGetTheirRequiredFieldsAndKeepWhatIsGiven(): void
    {
        $faker = new WireFaker(Wire::schema());
        $message = $faker->object('Message', ['text' => 'hi', 'custom' => 1]);

        self::assertSame(['message_id', 'date', 'chat', 'text', 'custom'], array_keys($message));
        self::assertSame(1, $message['message_id']);
        self::assertSame(['id' => 2, 'type' => 'private'], $message['chat']);
        $inline = $faker->object('CallbackQuery')['inline_message_id'] ?? null;
        self::assertIsString($inline);
        self::assertMatchesRegularExpression('/^inline_message_id-\d+$/', $inline);
    }

    public function testGivenNestedObjectsAndListsAreCompleted(): void
    {
        $faker = new WireFaker(Wire::schema());
        $poll = $faker->object('Poll', ['options' => [['text' => 'Yes'], 'kept as is']]);

        $options = $poll['options'];
        self::assertIsArray($options);
        self::assertIsArray($options[0]);
        self::assertSame('Yes', $options[0]['text']);
        self::assertArrayHasKey('persistent_id', $options[0]);
        self::assertSame('kept as is', $options[1]);
        self::assertSame(['a', 'b'], $faker->object('Giveaway', ['country_codes' => ['a', 'b']])['country_codes']);
        self::assertSame(['not', 'an object'], $faker->object('Message', ['chat' => ['not', 'an object']])['chat']);
        self::assertSame(['key' => ['id' => 1]], $faker->object('Giveaway', ['chats' => ['key' => ['id' => 1]]])['chats']);
    }

    public function testUnionsTakeTheGivenVariantOrTheFirstAndKeepAnUnknownOne(): void
    {
        $faker = new WireFaker(Wire::schema());

        self::assertSame('chat', $faker->object('MessageOrigin', ['type' => 'chat'])['type']);
        self::assertArrayHasKey('sender_chat', $faker->object('MessageOrigin', ['type' => 'chat']));
        self::assertSame(['type' => 'nonsense'], $faker->object('MessageOrigin', ['type' => 'nonsense']));
        self::assertSame('user', $faker->object('MessageOrigin')['type']);
        self::assertArrayHasKey('sender_user', $faker->object('MessageOrigin'));
    }
}
