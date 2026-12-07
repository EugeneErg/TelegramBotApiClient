<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Tests\Double;

use EugeneErg\TelegramBotApiClient\Infrastructure\Serialization\Hydrator;
use EugeneErg\TelegramBotApiClient\Infrastructure\Serialization\Normalizer;
use EugeneErg\TelegramBotApiClient\Infrastructure\Serialization\Schema;
use EugeneErg\TelegramBotApiClient\Infrastructure\Serialization\Type\NamedType;
use LogicException;

/**
 * Builds wire-level objects from arrays and back, as the HTTP layer does.
 */
final class Wire
{
    private static ?Schema $schema = null;

    /**
     * @template T of object
     *
     * @param array<array-key, mixed> $data
     * @param class-string<T> $class
     *
     * @return T
     */
    public static function hydrate(array $data, string $class): object
    {
        $position = strrpos($class, '\\');
        $name = $position === false ? $class : substr($class, $position + 1);
        $object = (new Hydrator(self::schema()))->hydrate($data, new NamedType($name));

        return $object instanceof $class ? $object : throw new LogicException('Unexpected ' . get_debug_type($object));
    }

    public static function normalize(object $object): mixed
    {
        return (new Normalizer(self::schema()))->normalize($object, null);
    }

    public static function schema(): Schema
    {
        return self::$schema ??= Schema::bundled();
    }
}
