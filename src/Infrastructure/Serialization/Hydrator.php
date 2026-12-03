<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Infrastructure\Serialization;

use Error;
use EugeneErg\TelegramBotApiClient\Infrastructure\Exception\HydrationException;
use EugeneErg\TelegramBotApiClient\Infrastructure\Serialization\Type\ListType;
use EugeneErg\TelegramBotApiClient\Infrastructure\Serialization\Type\NamedType;
use EugeneErg\TelegramBotApiClient\Infrastructure\Serialization\Type\ScalarType;
use EugeneErg\TelegramBotApiClient\Infrastructure\Serialization\Type\TypeRef;
use EugeneErg\TelegramBotApiClient\Infrastructure\Serialization\Type\UnionType;
use LogicException;

/**
 * Builds domain objects from decoded JSON (associative arrays) according to the schema.
 *
 * Fields that are not described in the schema do not break hydration, so responses of newer
 * Bot API versions remain readable; they are kept in {@see UnknownFields}, and unknown variants
 * of polymorphic types are kept as raw data.
 *
 * @internal
 */
final readonly class Hydrator
{
    public function __construct(private Schema $schema) {}

    /**
     * @throws HydrationException
     */
    public function hydrate(mixed $value, TypeRef $type, string $path = '$'): mixed
    {
        return match (true) {
            $type instanceof ScalarType => $this->hydrateScalar($value, $type, $path),
            $type instanceof ListType => $this->hydrateList($value, $type, $path),
            $type instanceof UnionType => $this->hydrateUnion($value, $type, $path),
            $type instanceof NamedType => $this->hydrateNamed($value, $type->name, $path),
            default => throw new LogicException(sprintf('Unsupported type reference %s.', $type::class)),
        };
    }

    private function hydrateScalar(mixed $value, ScalarType $type, string $path): mixed
    {
        if (!$type->accepts($value)) {
            throw HydrationException::unexpectedValue($path, $type->value, $value);
        }

        return $type === ScalarType::Float && is_int($value) ? (float) $value : $value;
    }

    /**
     * @return list<mixed>
     */
    private function hydrateList(mixed $value, ListType $type, string $path): array
    {
        if (!is_array($value) || !array_is_list($value)) {
            throw HydrationException::unexpectedValue($path, $type->describe(), $value);
        }

        $result = [];

        foreach ($value as $index => $item) {
            $result[] = $this->hydrate($item, $type->itemType, $path . '[' . $index . ']');
        }

        return $result;
    }

    private function hydrateUnion(mixed $value, UnionType $type, string $path): mixed
    {
        foreach ($type->types as $candidate) {
            try {
                return $this->hydrate($value, $candidate, $path);
            } catch (HydrationException) {
                continue;
            }
        }

        throw HydrationException::unexpectedValue($path, $type->describe(), $value);
    }

    /**
     * @return object|string|array<mixed>
     */
    private function hydrateNamed(mixed $value, string $name, string $path): object|string|array
    {
        $union = $this->schema->union($name);

        if ($union !== null) {
            return $this->hydrateVariant($value, $union, $path);
        }

        if ($this->schema->hasObject($name)) {
            return $this->hydrateObject($value, $name, $path);
        }

        throw HydrationException::unknownType($path, $name);
    }

    /**
     * @return object|string|array<mixed>
     */
    private function hydrateVariant(mixed $value, UnionDefinition $union, string $path): object|string|array
    {
        if (!$this->isObjectLike($value)) {
            foreach ($union->alternatives as $alternative) {
                try {
                    /** @var object|string|array<mixed> */
                    return $this->hydrate($value, $alternative, $path);
                } catch (HydrationException) {
                    continue;
                }
            }

            throw HydrationException::unexpectedValue($path, $union->name, $value);
        }

        /** @var array<string, mixed> $value */
        $discriminatorValue = $value[$union->discriminator] ?? null;
        $variant = $union->resolve($discriminatorValue);

        if ($variant === null) {
            throw HydrationException::unresolvableVariant($path, $union->name);
        }

        if ($variant === $union->fallback) {
            $class = $this->schema->classOf($variant);

            return $this->instantiate($class, [is_scalar($discriminatorValue) ? (string) $discriminatorValue : '', $value], $path);
        }

        return $this->hydrateNamed($value, $variant, $path);
    }

    private function hydrateObject(mixed $value, string $name, string $path): object
    {
        if (!$this->isObjectLike($value)) {
            throw HydrationException::unexpectedValue($path, $name, $value);
        }

        /** @var array<string, mixed> $value */
        $arguments = [];

        foreach ($this->schema->fields($name) as $field) {
            $fieldValue = $value[$field->wireName] ?? null;

            if ($fieldValue === null) {
                if ($field->required) {
                    throw HydrationException::missingField($path, $field->wireName);
                }

                continue;
            }

            $arguments[$field->property] = $this->hydrate($fieldValue, $field->type, $path . '.' . $field->wireName);
            unset($value[$field->wireName]);
        }

        $object = $this->instantiate($this->schema->classOf($name), $arguments, $path);

        if ($value !== []) {
            UnknownFields::remember($object, $value);
        }

        return $object;
    }

    /**
     * JSON objects are decoded to associative arrays; an empty object becomes an empty array.
     */
    private function isObjectLike(mixed $value): bool
    {
        return is_array($value) && ($value === [] || !array_is_list($value));
    }

    /**
     * @param class-string $class
     * @param array<mixed> $arguments
     */
    private function instantiate(string $class, array $arguments, string $path): object
    {
        try {
            return new $class(...$arguments);
        } catch (Error $error) {
            throw HydrationException::constructionFailed($path, $class, $error);
        }
    }
}
