<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Shared;

use InvalidArgumentException;

/**
 * Checks the elements of arrays passed by users. PHP checks only that an argument is an array;
 * without this, a wrong element would fail later, far from the mistake, with an unclear error.
 */
final class Elements
{
    /**
     * @param array<mixed> $items
     * @param string $what what the array is, for the error message
     * @param class-string|'int'|'string'|'array' ...$types accepted types of an element
     *
     * @throws InvalidArgumentException naming the first wrong element
     */
    public static function check(array $items, string $what, string ...$types): void
    {
        foreach ($items as $key => $item) {
            foreach ($types as $type) {
                if (match ($type) {
                    'int' => is_int($item),
                    'string' => is_string($item),
                    'array' => is_array($item),
                    default => $item instanceof $type,
                }) {
                    continue 2;
                }
            }

            throw new InvalidArgumentException(sprintf(
                '%s: element [%s] must be %s, %s given.',
                $what,
                $key,
                implode(' or ', array_map(static fn(string $type): string => ltrim((string) strrchr('\\' . $type, '\\'), '\\'), $types)),
                get_debug_type($item),
            ));
        }
    }
}
