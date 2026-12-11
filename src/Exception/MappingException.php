<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Exception;

use RuntimeException;
use Throwable;

/**
 * Data received from Telegram cannot be represented in the domain model.
 */
final class MappingException extends RuntimeException implements TelegramExceptionInterface
{
    public static function because(string $reason, ?Throwable $previous = null): self
    {
        return new self($reason, previous: $previous);
    }

    /**
     * A variant newer than this library version where the domain model has no place for it.
     */
    public static function unknown(string $what, int|string $kind): self
    {
        return new self(sprintf('Unknown %s "%s".', $what, $kind));
    }
}
