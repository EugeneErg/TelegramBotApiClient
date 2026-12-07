<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Tests\Unit\Infrastructure\Mapping;

use DateTimeInterface;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Type as W;
use EugeneErg\TelegramBotApiClient\Infrastructure\Serialization\Type\ListType;
use EugeneErg\TelegramBotApiClient\Infrastructure\Serialization\Type\NamedType;
use EugeneErg\TelegramBotApiClient\Testing\WireFaker;
use EugeneErg\TelegramBotApiClient\Tests\Double\Fixtures;
use EugeneErg\TelegramBotApiClient\Tests\Double\Mappers;
use EugeneErg\TelegramBotApiClient\Tests\Double\Wire;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use UnitEnum;

/**
 * An object that comes with only its required fields maps with every optional flag off:
 * a flag Telegram leaves out means "no", never "yes".
 */
final class MinimalTest extends TestCase
{
    /**
     * Message fields that describe the message rather than carry its content: such a message also gets text.
     */
    private const ATTRIBUTES = [
        'caption_entities', 'direct_messages_topic', 'entities', 'external_reply', 'from', 'guest_bot_caller_chat',
        'guest_bot_caller_user', 'link_preview_options', 'quote', 'receiver_user', 'reply_markup', 'reply_to_message',
        'reply_to_story', 'sender_business_bot', 'sender_chat', 'suggested_post_info', 'via_bot',
    ];

    private const FALLBACK = '/\\\\(Unsupported|Unknown)[A-Za-z]*$/';

    /**
     * Flags the event itself turns on.
     */
    private const ON_BY_EVENT = [
        'message gift_upgrade_sent' => ['update->event->message->content->upgradePurchased'],
    ];

    /**
     * @return iterable<string, array{array<array-key, mixed>, list<string>}>
     */
    public static function updates(): iterable
    {
        $schema = Wire::schema();

        foreach ($schema->fields('Update') as $field) {
            if ($field->type instanceof NamedType) {
                $value = (new WireFaker($schema))->object($field->type->name);
                $value += $field->type->name === 'Message' ? ['text' => 'hi'] : [];

                yield 'update ' . $field->wireName => [[$field->wireName => $value], []];
            }
        }

        $connection = (new WireFaker($schema))->object('BusinessConnection', ['rights' => []]);

        yield 'update business_connection with rights' => [['business_connection' => $connection], []];

        foreach ($schema->fields('Message') as $field) {
            $type = $field->type instanceof ListType ? $field->type->itemType : $field->type;

            if (!$field->required && $type instanceof NamedType && $schema->hasObject($type->name)) {
                $value = (new WireFaker($schema))->object($type->name);
                $value += $type->name === 'Message' ? ['text' => 'hi'] : [];

                yield 'message ' . $field->wireName => [
                    ['message' => Fixtures::message(1, [$field->wireName => $field->type instanceof ListType ? [$value] : $value] + (in_array($field->wireName, self::ATTRIBUTES, true) ? ['text' => 'hi'] : []))],
                    self::ON_BY_EVENT['message ' . $field->wireName] ?? [],
                ];
            }
        }
    }

    /**
     * @param array<array-key, mixed> $update
     * @param list<string> $on
     */
    #[DataProvider('updates')]
    public function testLeftOutFlagsAreOff(array $update, array $on): void
    {
        $mapped = Mappers::updates()->update(Wire::hydrate(['update_id' => 1] + $update, W\Update::class));

        self::assertSame([], array_values(array_filter(
            VariantsTest::classesIn($mapped),
            static fn(string $class): bool => preg_match(self::FALLBACK, $class) === 1,
        )), 'Required fields alone must be enough to map.');
        self::assertSame($on, self::flagsOn($mapped, 'update'));
    }

    /**
     * @return list<string>
     */
    private static function flagsOn(mixed $value, string $path): array
    {
        if (is_array($value)) {
            $on = [];

            foreach ($value as $key => $item) {
                $on = [...$on, ...($item instanceof UnitEnum ? [$path . '[' . $item->name . ']'] : self::flagsOn($item, $path . '[' . $key . ']'))];
            }

            return $on;
        }

        if (!is_object($value) || $value instanceof UnitEnum || $value instanceof DateTimeInterface) {
            return $value === true ? [$path] : [];
        }

        $on = [];

        foreach (get_object_vars($value) as $name => $property) {
            $on = [...$on, ...self::flagsOn($property, $path . '->' . $name)];
        }

        return $on;
    }

    public function testEventsCarriedByAPlainValueAreEachTheirOwn(): void
    {
        $events = [
            'new_chat_title' => 'Title',
            'delete_chat_photo' => true,
            'group_chat_created' => true,
            'supergroup_chat_created' => true,
            'channel_chat_created' => true,
            'migrate_to_chat_id' => -1_001,
            'migrate_from_chat_id' => -1_002,
            'connected_website' => 'example.com',
        ];
        $kinds = [];

        foreach ($events as $field => $value) {
            $kinds[$field] = Mappers::messages()->message(Wire::hydrate(Fixtures::message(1, [$field => $value]), W\Message::class))->content::class;
        }

        self::assertSame([], array_filter($kinds, static fn(string $class): bool => preg_match(self::FALLBACK, $class) === 1));
        self::assertSame(array_values(array_unique($kinds)), array_values($kinds));
    }
}
