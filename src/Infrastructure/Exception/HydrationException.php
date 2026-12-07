<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Infrastructure\Exception;

use EugeneErg\TelegramBotApiClient\Domain\Exception\TelegramExceptionInterface;
use RuntimeException;
use Throwable;

/**
 * Data received from Telegram does not match the expected Bot API type.
 */
final class HydrationException extends RuntimeException implements TelegramExceptionInterface
{
    public static function unexpectedValue(string $path, string $expected, mixed $value): self
    {
        return new self(sprintf('Unexpected value at %s: %s expected, %s given.', $path, $expected, get_debug_type($value)));
    }

    public static function missingField(string $path, string $field): self
    {
        return new self(sprintf('Required field "%s" is missing at %s.', $field, $path));
    }

    public static function unknownType(string $path, string $type): self
    {
        return new self(sprintf('Unknown type "%s" at %s.', $type, $path));
    }

    public static function unresolvableVariant(string $path, string $union): self
    {
        return new self(sprintf('Unable to determine the variant of %s at %s.', $union, $path));
    }

    public static function invalidJson(Throwable $previous): self
    {
        return new self('Invalid JSON: ' . $previous->getMessage(), previous: $previous);
    }

    public static function constructionFailed(string $path, string $class, Throwable $previous): self
    {
        return new self(sprintf('Unable to create %s at %s: %s', $class, $path, $previous->getMessage()), previous: $previous);
    }
}
