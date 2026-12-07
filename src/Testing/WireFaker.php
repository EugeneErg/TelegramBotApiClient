<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Testing;

use EugeneErg\TelegramBotApiClient\Infrastructure\Serialization\Schema;
use EugeneErg\TelegramBotApiClient\Infrastructure\Serialization\Type\ListType;
use EugeneErg\TelegramBotApiClient\Infrastructure\Serialization\Type\NamedType;
use EugeneErg\TelegramBotApiClient\Infrastructure\Serialization\Type\ScalarType;
use EugeneErg\TelegramBotApiClient\Infrastructure\Serialization\Type\TypeRef;
use EugeneErg\TelegramBotApiClient\Infrastructure\Serialization\Type\UnionType;

/**
 * Builds Bot API objects in their wire form: what is given is kept, every other required field gets a plausible value.
 *
 * @internal
 */
final class WireFaker
{
    /**
     * Values Telegram would never send empty, so that the domain model accepts the object.
     */
    private const STRINGS = [
        'Chat.type' => 'private',
        'ChatFullInfo.type' => 'private',
        'User.first_name' => 'Test',
        'Sticker.type' => 'regular',
        'MessageEntity.type' => 'bold',
        'Poll.type' => 'regular',
        'StickerSet.sticker_type' => 'regular',
        'ReactionTypeEmoji.emoji' => '👍',
        'Dice.emoji' => '🎲',
        'SuggestedPostRefunded.reason' => 'post_deleted',
        'InlineKeyboardButton.callback_data' => 'data',
    ];

    private const INTS = [
        'Dice.value' => 1,
        'MessageEntity.length' => 1,
    ];

    /**
     * Strings the domain checks by meaning, wherever they occur.
     */
    private const NAMED_STRINGS = [
        'currency' => 'XTR',
        'text' => 'Text',
        'invoice_payload' => 'payload',
        'amount' => '1',
    ];

    /**
     * Optional fields of which Telegram always sends at least one, faked too.
     */
    private const ALSO_FILLED = [
        'CallbackQuery' => ['inline_message_id'],
        'PollAnswer' => ['user'],
        'MessageReactionUpdated' => ['user'],
        'SuggestedPostPaid' => ['star_amount'],
        'InlineKeyboardButton' => ['callback_data'],
    ];

    /**
     * Lists the domain never accepts empty, such as the sizes of a photo.
     */
    private const NON_EMPTY_LISTS = ['photo', 'options', 'chats', 'users', 'paid_media', 'message_ids', 'inline_keyboard'];

    private int $sequence = 0;

    public function __construct(private readonly Schema $schema) {}

    public function nextId(): int
    {
        return ++$this->sequence;
    }

    /**
     * @param array<array-key, mixed> $given
     *
     * @return array<array-key, mixed>
     */
    public function object(string $type, array $given = []): array
    {
        $union = $this->schema->union($type);

        if ($union !== null) {
            $discriminator = $given[$union->discriminator] ?? null;
            $variant = $discriminator === null ? null : $union->resolve($discriminator);

            if ($variant === null) {
                $key = array_key_first($union->variants);
                // @infection-ignore-all every union of the schema has variants
                $variant = $union->variants[$key] ?? $union->default ?? $type;
                $discriminator = $key;
            }

            return $this->object($variant, [$union->discriminator => $discriminator] + $given);
        }

        $result = [];

        foreach ($this->schema->fields($type) as $field) {
            if (array_key_exists($field->wireName, $given)) {
                $result[$field->wireName] = $this->merge($field->type, $given[$field->wireName]);
            } elseif ($field->required || in_array($field->wireName, self::ALSO_FILLED[$type] ?? [], true)) {
                $result[$field->wireName] = $this->default($field->type, $type . '.' . $field->wireName, $field->wireName);
            }
        }

        return $result + $given;
    }

    public function default(TypeRef $type, string $path = '', string $name = ''): mixed
    {
        return match (true) {
            $type instanceof ScalarType => match ($type) {
                ScalarType::Int => self::INTS[$path] ?? match (true) {
                    $name === 'date' => time(),
                    $name === 'id', str_ends_with($name, '_id') => $this->nextId(),
                    default => 0,
                },
                ScalarType::Float => 0.0,
                // @infection-ignore-all no path of STRINGS has a name of NAMED_STRINGS
                ScalarType::String => self::STRINGS[$path] ?? self::NAMED_STRINGS[$name] ?? match (true) {
                    $name === 'id', str_ends_with($name, '_id') => $name . '-' . $this->nextId(),
                    $name === 'url', str_ends_with($name, '_url') => 'https://example.com/' . $this->nextId(),
                    default => '',
                },
                ScalarType::Bool => false,
                ScalarType::True => true,
            },
            $type instanceof ListType => in_array($name, self::NON_EMPTY_LISTS, true) ? [$this->default($type->itemType, $path, $name)] : [],
            $type instanceof NamedType => $this->named($type->name, $path, $name),
            $type instanceof UnionType => $this->default($type->types[0], $path, $name),
        };
    }

    /**
     * A union that also comes as a plain value (rich text as a string) is faked as that value:
     * its object variants may nest the union itself without end.
     */
    private function named(string $type, string $path, string $name): mixed
    {
        $alternative = $this->schema->union($type)->alternatives[0] ?? null;

        return $alternative === null ? $this->object($type) : $this->default($alternative, $path, $name);
    }

    private function merge(TypeRef $type, mixed $given): mixed
    {
        if (!is_array($given)) {
            return $given;
        }

        if ($type instanceof ListType && array_is_list($given)) {
            return array_map(fn(mixed $item): mixed => $this->merge($type->itemType, $item), $given);
        }

        if ($type instanceof UnionType) {
            foreach ($type->types as $candidate) {
                if ($candidate instanceof NamedType || $candidate instanceof ListType) {
                    return $this->merge($candidate, $given);
                }
            }
        }

        return $type instanceof NamedType && !array_is_list($given) ? $this->object($type->name, $given) : $given;
    }
}
