<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Infrastructure\Serialization;

use WeakMap;

/**
 * Fields of hydrated objects that the bundled specification does not know: a newer Bot API sends
 * them, and they would otherwise be lost. Kept only as long as the object lives.
 *
 * @internal
 */
final class UnknownFields
{
    /** @var WeakMap<object, array<string, mixed>>|null */
    private static ?WeakMap $fields = null;

    /**
     * @return array<string, mixed>
     */
    public static function of(object $object): array
    {
        return self::$fields[$object] ?? [];
    }

    /**
     * @internal called by the hydrator
     *
     * @param array<string, mixed> $fields
     */
    public static function remember(object $object, array $fields): void
    {
        self::$fields ??= new WeakMap();
        self::$fields[$object] = $fields;
    }
}
