<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Infrastructure\Exception;

use EugeneErg\TelegramBotApiClient\Domain\Exception\TelegramExceptionInterface;
use RuntimeException;
use Throwable;

/**
 * A method or an object cannot be converted to a request payload.
 */
final class SerializationException extends RuntimeException implements TelegramExceptionInterface
{
    public static function unsupportedValue(string $path, mixed $value): self
    {
        return new self(sprintf('Value of type %s at %s cannot be serialized.', get_debug_type($value), $path));
    }

    public static function unknownMethod(string $method): self
    {
        return new self(sprintf('Method "%s" is not described in the schema.', $method));
    }

    public static function filesNotAllowed(string $path): self
    {
        return new self(sprintf('File uploads are not allowed here (%s).', $path));
    }

    public static function fromPrevious(string $message, Throwable $previous): self
    {
        return new self($message . ': ' . $previous->getMessage(), previous: $previous);
    }
}
