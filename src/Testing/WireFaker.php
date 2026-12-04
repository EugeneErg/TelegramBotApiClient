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
    ];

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
                $variant = $union->variants[$key] ?? $union->default ?? $type;
                $discriminator = $key;
            }

            return $this->object($variant, [$union->discriminator => $discriminator] + $given);
        }

        $result = [];

        foreach ($this->schema->fields($type) as $field) {
            if (array_key_exists($field->wireName, $given)) {
                $result[$field->wireName] = $this->merge($field->type, $given[$field->wireName]);
            } elseif ($field->required) {
                $result[$field->wireName] = $this->default($field->type, $type . '.' . $field->wireName, $field->wireName);
            }
        }

        return $result + $given;
    }

    public function default(TypeRef $type, string $path = '', string $name = ''): mixed
    {
        return match (true) {
            $type instanceof ScalarType => match ($type) {
                ScalarType::Int => match (true) {
                    $name === 'date' => time(),
                    $name === 'id', str_ends_with($name, '_id') => $this->nextId(),
                    default => 0,
                },
                ScalarType::Float => 0.0,
                ScalarType::String => self::STRINGS[$path] ?? ($name === 'id' || str_ends_with($name, '_id') ? $name . '-' . $this->nextId() : ''),
                ScalarType::Bool => false,
                ScalarType::True => true,
            },
            $type instanceof ListType => [],
            $type instanceof NamedType => $this->object($type->name),
            $type instanceof UnionType => $this->default($type->types[0], $path, $name),
            default => null,
        };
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
